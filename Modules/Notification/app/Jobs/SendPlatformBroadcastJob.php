<?php

declare(strict_types=1);

namespace Modules\Notification\Jobs;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Notification\Models\PlatformBroadcast;
use Modules\Notification\Services\PlatformBroadcastService;

/**
 * Streams target FCM device tokens in bounded chunks and dispatches retryable batch jobs.
 */
class SendPlatformBroadcastJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const CHUNK_SIZE = 200;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public int $broadcastId,
    ) {}

    public function handle(PlatformBroadcastService $broadcastService, TenantManager $tenantManager): void
    {
        $broadcast = PlatformBroadcast::find($this->broadcastId);
        if (! $broadcast) {
            return;
        }

        $broadcast->update(['status' => 'processing']);

        $dispatchedAtIso = now()->toIso8601String();
        $seenHashes = [];
        $dispatchedBatches = 0;
        $totalUniqueTokens = 0;

        $streamFromActiveDatabase = function () use (
            $broadcast,
            $broadcastService,
            $dispatchedAtIso,
            &$seenHashes,
            &$dispatchedBatches,
            &$totalUniqueTokens
        ): void {
            $query = $broadcastService->buildTargetTokensQuery(
                $broadcast->target_audience,
                $broadcast->platform,
                $broadcast->clinic_id
            );

            $query->whereNotNull('token')
                ->where('token', '!=', '')
                ->select(['id', 'token'])
                ->orderBy('id')
                ->chunkById(self::CHUNK_SIZE, function ($rows) use (
                    $broadcast,
                    $dispatchedAtIso,
                    &$seenHashes,
                    &$dispatchedBatches,
                    &$totalUniqueTokens
                ): void {
                    $batchTokens = [];

                    foreach ($rows as $row) {
                        $token = trim((string) $row->token);
                        if ($token === '') {
                            continue;
                        }

                        $hash = md5($token);
                        if (isset($seenHashes[$hash])) {
                            continue;
                        }

                        $seenHashes[$hash] = true;
                        $batchTokens[] = $token;
                    }

                    if ($batchTokens === []) {
                        return;
                    }

                    $totalUniqueTokens += count($batchTokens);
                    $dispatchedBatches++;

                    SendPlatformBroadcastChunkJob::dispatch(
                        $broadcast->id,
                        $batchTokens,
                        $dispatchedAtIso
                    );
                });
        };

        $isMultiDb = $tenantManager->isMultiDatabaseEnabled();

        if ($isMultiDb) {
            if ($broadcast->clinic_id) {
                $clinic = Clinic::find($broadcast->clinic_id);
                if ($clinic) {
                    $tenantManager->runInDatabase($clinic->getDatabaseName(), $streamFromActiveDatabase);
                }
            } else {
                $distinctDatabases = [];
                Clinic::query()
                    ->select(['id', 'database_name'])
                    ->orderBy('id')
                    ->chunkById(200, function ($clinics) use (&$distinctDatabases): void {
                        foreach ($clinics as $clinic) {
                            $dbName = $clinic->getDatabaseName();
                            if ($dbName !== '') {
                                $distinctDatabases[$dbName] = true;
                            }
                        }
                    });

                foreach (array_keys($distinctDatabases) as $databaseName) {
                    try {
                        $tenantManager->runInDatabase((string) $databaseName, $streamFromActiveDatabase);
                    } catch (\Throwable $exception) {
                        Log::warning('Unable to stream broadcast tokens from tenant database.', [
                            'broadcast_id' => $broadcast->id,
                            'database' => $databaseName,
                            'exception' => $exception->getMessage(),
                        ]);
                    }
                }
            }
        } else {
            $streamFromActiveDatabase();
        }

        $connection = $broadcast->getConnectionName();
        DB::connection($connection)->transaction(function () use ($broadcast, $dispatchedBatches, $totalUniqueTokens): void {
            /** @var PlatformBroadcast|null $locked */
            $locked = PlatformBroadcast::lockForUpdate()->find($broadcast->id);
            if (! $locked) {
                return;
            }

            $metadata = $locked->metadata ?? [];
            $completed = (int) ($metadata['completed_batches'] ?? 0);
            $failed = (int) ($metadata['failed_batches'] ?? 0);
            $metadata['total_batches'] = $dispatchedBatches;
            $metadata['completed_batches'] = $completed;
            $metadata['failed_batches'] = $failed;

            $locked->tokens_count = $totalUniqueTokens;
            $locked->metadata = $metadata;

            if ($dispatchedBatches === 0) {
                $locked->status = 'completed';
            } elseif (($completed + $failed) >= $dispatchedBatches) {
                $locked->status = $failed === 0
                    ? 'completed'
                    : ($completed === 0 ? 'failed' : 'partially_failed');
            }

            $locked->save();
        });
    }

    public function failed(?\Throwable $exception): void
    {
        Log::error('Platform broadcast coordinator job failed.', [
            'broadcast_id' => $this->broadcastId,
            'exception' => $exception?->getMessage(),
        ]);

        PlatformBroadcast::where('id', $this->broadcastId)->update(['status' => 'failed']);
    }
}
