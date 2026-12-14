<?php

declare(strict_types=1);

namespace Modules\Notification\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Modules\Notification\Models\PlatformBroadcast;
use Modules\Notification\Services\PlatformBroadcastService;
use Modules\Notification\Services\PlatformBroadcastDeliveryService;
use Modules\Notification\Services\PushNotificationService;

/**
 * Sends a single chunk of push tokens for a platform broadcast with automatic retries.
 */
class SendPlatformBroadcastChunkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    /**
     * @param  array<int, string>  $tokens
     */
    public function __construct(
        public int $broadcastId,
        public array $tokens,
        public string $dispatchedAtIso,
        public ?string $batchId = null,
    ) {
        $this->onQueue(\App\Support\Queues::NOTIFICATIONS);
    }

    public function handle(PushNotificationService $pushService, PlatformBroadcastService $broadcastService): void
    {
        $broadcast = PlatformBroadcast::find($this->broadcastId);
        if (! $broadcast) {
            return;
        }

        $batchKey = $this->resolveBatchKey();

        $deliveries = app(PlatformBroadcastDeliveryService::class);
        $deliveries->plan($this->broadcastId, $batchKey, $this->tokens);
        $pendingTokens = $deliveries->claim($this->broadcastId, $batchKey);
        if ($pendingTokens === null) {
            // Another worker owns the durable sending claim.
            if ($this->job) {
                $this->release(10);
            }
            return;
        }

        $payloadData = [
            'type' => 'platform_broadcast',
            'broadcast_id' => (string) $broadcast->id,
            'message_id' => 'platform_broadcast:'.$broadcast->id,
            'target_audience' => $broadcast->target_audience,
            'created_at' => $this->dispatchedAtIso,
        ];

        if ($pendingTokens !== []) {
            try {
                $report = $pushService->sendWithReport($pendingTokens, $broadcast->title, $broadcast->message, $payloadData);
            } catch (\Throwable $exception) {
                $report = [];
                Log::warning('Platform broadcast delivery outcome is unknown.', ['broadcast_id' => $this->broadcastId]);
            }
            $deliveries->complete($this->broadcastId, $batchKey, $pendingTokens, $report);
        }

        $counts = $deliveries->counts($this->broadcastId, $batchKey);
        $failedCount = $counts['failed'] + $counts['unknown'];
        if ($failedCount > 0) {
            $isSyncQueue = ($this->job?->getConnectionName() ?? config('queue.default')) === 'sync';
            if ($counts['failed'] > 0 && ! $isSyncQueue && $this->attempts() < $this->tries) {
                throw new \RuntimeException(
                    "Platform broadcast chunk [{$this->broadcastId}:{$batchKey}] failed for {$failedCount} token(s)."
                );
            }

            $broadcastService->recordBatchOutcome(
                $this->broadcastId,
                false,
                $batchKey,
                $counts['sent'],
                $failedCount,
                $counts['unknown']
            );

            return;
        }

        $broadcastService->recordBatchOutcome(
            $this->broadcastId,
            true,
            $batchKey,
            $counts['sent'],
            0
        );
    }

    public function failed(?\Throwable $exception): void
    {
        $batchKey = $this->resolveBatchKey();
        $deliveries = app(PlatformBroadcastDeliveryService::class);
        $deliveries->abandon($this->broadcastId, $batchKey);
        $counts = $deliveries->counts($this->broadcastId, $batchKey);
        $succeededCount = $counts['sent'];
        $failedCount = max($counts['failed'] + $counts['unknown'], count($this->tokens) - $succeededCount);

        Log::error('Platform broadcast chunk job exhausted retries.', [
            'broadcast_id' => $this->broadcastId,
            'batch_id' => $batchKey,
            'tokens_in_batch' => count($this->tokens),
            'succeeded_tokens' => $succeededCount,
            'failed_tokens' => $failedCount,
            'exception' => $exception?->getMessage(),
        ]);

        app(PlatformBroadcastService::class)->recordBatchOutcome(
            $this->broadcastId,
            false,
            $batchKey,
            $succeededCount,
            $failedCount,
            $counts['unknown']
        );
    }

    private function resolveBatchKey(): string
    {
        return $this->batchId ?? sha1($this->broadcastId.'|'.implode(',', $this->tokens));
    }
}
