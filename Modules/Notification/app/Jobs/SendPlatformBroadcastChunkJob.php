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
use Modules\Notification\Services\PushNotificationService;

/**
 * Sends a single chunk of push tokens for a platform broadcast with automatic retries.
 */
class SendPlatformBroadcastChunkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    /**
     * @param  array<int, string>  $tokens
     */
    public function __construct(
        public int $broadcastId,
        public array $tokens,
        public string $dispatchedAtIso,
    ) {}

    public function handle(PushNotificationService $pushService, PlatformBroadcastService $broadcastService): void
    {
        $broadcast = PlatformBroadcast::find($this->broadcastId);
        if (! $broadcast) {
            return;
        }

        if ($this->tokens === []) {
            $broadcastService->recordBatchOutcome($this->broadcastId, true);

            return;
        }

        $sent = $pushService->send($this->tokens, $broadcast->title, $broadcast->message, [
            'type' => 'platform_broadcast',
            'broadcast_id' => (string) $broadcast->id,
            'target_audience' => $broadcast->target_audience,
            'created_at' => $this->dispatchedAtIso,
        ]);

        if (! $sent) {
            $isSyncQueue = ($this->job?->getConnectionName() ?? config('queue.default')) === 'sync';
            if (! $isSyncQueue && $this->attempts() < $this->tries) {
                throw new \RuntimeException("Platform broadcast chunk [{$this->broadcastId}] failed to send cleanly.");
            }

            $broadcastService->recordBatchOutcome($this->broadcastId, false);

            return;
        }

        $broadcastService->recordBatchOutcome($this->broadcastId, true);
    }

    public function failed(?\Throwable $exception): void
    {
        Log::error('Platform broadcast chunk job exhausted retries.', [
            'broadcast_id' => $this->broadcastId,
            'tokens_in_batch' => count($this->tokens),
            'exception' => $exception?->getMessage(),
        ]);

        app(PlatformBroadcastService::class)->recordBatchOutcome($this->broadcastId, false);
    }
}
