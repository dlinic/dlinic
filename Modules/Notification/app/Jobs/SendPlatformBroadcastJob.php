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
use Modules\Notification\Models\PlatformBroadcastDelivery;
use Modules\Notification\Services\PlatformBroadcastDeliveryService;
use Modules\Notification\Services\PlatformBroadcastService;

/**
 * Streams target FCM device tokens in bounded chunks and dispatches retryable batch jobs.
 */
class SendPlatformBroadcastJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const CHUNK_SIZE = 50;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public int $broadcastId,
    ) {
        $this->onQueue(\App\Support\Queues::NOTIFICATIONS);
    }

    public function handle(PlatformBroadcastService $broadcastService, TenantManager $tenantManager): void
    {
        $broadcast = DB::connection((new PlatformBroadcast)->getConnectionName())->transaction(function (): ?PlatformBroadcast {
            $broadcast = PlatformBroadcast::lockForUpdate()->find($this->broadcastId);
            if (! $broadcast || $broadcast->status === 'completed') {
                return null;
            }
            $metadata = $broadcast->metadata ?? [];
            if (($broadcast->status === 'processing' || ! empty($metadata['dispatched_batch_ids']))
                && ($metadata['delivery_ledger_version'] ?? null) !== 1
                && ! PlatformBroadcastDelivery::where('platform_broadcast_id', $broadcast->id)->exists()) {
                $metadata['legacy_delivery_unknown'] = true;
                $broadcast->update(['status' => 'failed', 'metadata' => $metadata]);

                return null;
            }
            $metadata['delivery_ledger_version'] = 1;
            $metadata['dispatched_at'] ??= now()->toIso8601String();
            $broadcast->update(['status' => 'processing', 'metadata' => $metadata]);

            return $broadcast;
        });
        if (! $broadcast) {
            return;
        }

        $existingMetadata = is_array($broadcast->metadata) ? $broadcast->metadata : [];
        $dispatchedBatchIds = is_array($existingMetadata['dispatched_batch_ids'] ?? null)
            ? $existingMetadata['dispatched_batch_ids']
            : [];

        $dispatchedAtIso = (string) ($existingMetadata['dispatched_at'] ?? now()->toIso8601String());
        $dispatchedBatches = 0;
        $totalUniqueTokens = 0;
        $succeededDatabases = [];
        $failedDatabases = [];

        $streamFromActiveDatabase = function (string $databaseLabel) use (
            $broadcast,
            $broadcastService,
            $dispatchedAtIso,
            &$dispatchedBatchIds,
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
                    $databaseLabel,
                    $dispatchedAtIso,
                    &$dispatchedBatchIds,
                    &$dispatchedBatches,
                    &$totalUniqueTokens
                ): void {
                    $batchTokens = [];

                    foreach ($rows as $row) {
                        $token = trim((string) $row->token);
                        if ($token === '') {
                            continue;
                        }

                        $batchTokens[] = $token;
                    }

                    if ($batchTokens === []) {
                        return;
                    }

                    $totalUniqueTokens += count($batchTokens);
                    $dispatchedBatches++;

                    $batchId = sha1($broadcast->id.'|'.$databaseLabel.'|'.implode(',', $batchTokens));
                    $dispatchedBatchIds[$batchId] = true;
                    // Durable outbox first. Retrying enumeration or changing chunk
                    // boundaries cannot create a second delivery for the same token.
                    app(PlatformBroadcastDeliveryService::class)->plan($broadcast->id, $batchId, $batchTokens);
                });
        };

        $isMultiDb = $tenantManager->isMultiDatabaseEnabled();

        if ($isMultiDb) {
            if ($broadcast->clinic_id) {
                $clinic = Clinic::find($broadcast->clinic_id);
                if ($clinic) {
                    $dbName = $clinic->getDatabaseName();
                    try {
                        $tenantManager->runInDatabase($dbName, fn () => $streamFromActiveDatabase($dbName));
                        $succeededDatabases[] = $dbName;
                    } catch (\Throwable $exception) {
                        $failedDatabases[$dbName] = $exception->getMessage();
                        Log::warning('Unable to stream broadcast tokens from clinic database.', [
                            'broadcast_id' => $broadcast->id,
                            'clinic_id' => $clinic->id,
                            'database' => $dbName,
                            'exception' => $exception->getMessage(),
                        ]);
                    }
                } else {
                    $failedDatabases['clinic:'.$broadcast->clinic_id] = 'Clinic not found';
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
                        $tenantManager->runInDatabase((string) $databaseName, fn () => $streamFromActiveDatabase((string) $databaseName));
                        $succeededDatabases[] = (string) $databaseName;
                    } catch (\Throwable $exception) {
                        $failedDatabases[(string) $databaseName] = $exception->getMessage();
                        Log::warning('Unable to stream broadcast tokens from tenant database.', [
                            'broadcast_id' => $broadcast->id,
                            'database' => $databaseName,
                            'exception' => $exception->getMessage(),
                        ]);
                    }
                }
            }
        } else {
            $defaultDb = $tenantManager->getDefaultTenantDatabaseName();
            $streamFromActiveDatabase($defaultDb);
            $succeededDatabases[] = $defaultDb;
        }

        $dispatchedBatches = PlatformBroadcastDelivery::query()->where('platform_broadcast_id', $broadcast->id)->distinct()->count('batch_id');
        $totalUniqueTokens = PlatformBroadcastDelivery::query()->where('platform_broadcast_id', $broadcast->id)->count();
        $connection = $broadcast->getConnectionName();
        DB::connection($connection)->transaction(function () use (
            $broadcast,
            $dispatchedBatches,
            $totalUniqueTokens,
            $dispatchedAtIso,
            $dispatchedBatchIds,
            $succeededDatabases,
            $failedDatabases
        ): void {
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
            $metadata['dispatched_at'] = $dispatchedAtIso;
            $metadata['dispatched_batch_ids'] = $dispatchedBatchIds;
            $metadata['succeeded_databases'] = array_values(array_unique($succeededDatabases));
            $metadata['failed_databases'] = $failedDatabases;
            $metadata['partial_coverage'] = $failedDatabases !== [];

            $locked->tokens_count = $totalUniqueTokens;
            $locked->metadata = $metadata;

            if ($dispatchedBatches === 0) {
                $locked->status = $failedDatabases !== []
                    ? ($succeededDatabases === [] ? 'failed' : 'partially_failed')
                    : 'completed';
            } elseif (($completed + $failed) >= $dispatchedBatches) {
                if ($failedDatabases !== []) {
                    $locked->status = ($completed > 0 || $succeededDatabases !== []) ? 'partially_failed' : 'failed';
                } else {
                    $locked->status = $failed === 0
                        ? 'completed'
                        : ($completed === 0 ? 'failed' : 'partially_failed');
                }
            }

            $locked->save();
        });

        // A crash before or after enqueue is recoverable: the outbox remains,
        // and duplicate jobs are suppressed by per-recipient sending claims.
        PlatformBroadcastDelivery::query()->where('platform_broadcast_id', $broadcast->id)
            ->select('batch_id')->distinct()->orderBy('batch_id')->chunk(100, function ($batches) use ($broadcast, $dispatchedAtIso): void {
                foreach ($batches as $batch) {
                    SendPlatformBroadcastChunkJob::dispatch($broadcast->id, [], $dispatchedAtIso, $batch->batch_id);
                }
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
