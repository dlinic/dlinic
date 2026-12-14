<?php

declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Fan out a clinic broadcast to FCM outside the HTTP request.
 *
 * The synchronous send used to keep the doctor's request open for as long as
 * the external push provider took for every token batch.
 */
class SendClinicBroadcastPushJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [15, 60];

    /**
     * @param  list<string>  $tokens
     * @param  array<string, string>  $data
     */
    public function __construct(
        public array $tokens,
        public string $title,
        public string $message,
        public array $data = []
    ) {
        $this->onQueue(\App\Support\Queues::NOTIFICATIONS);
    }

    public function handle(): void
    {
        if ($this->tokens === []) {
            return;
        }

        $pushService = null;
        if (class_exists(\Modules\Notification\Services\PushNotificationService::class)) {
            $pushService = app(\Modules\Notification\Services\PushNotificationService::class);
        } elseif (class_exists(\App\Services\PushNotificationService::class)) {
            $pushService = app(\App\Services\PushNotificationService::class);
        }

        if (! $pushService) {
            Log::warning('No push notification service is available for a clinic broadcast.');

            return;
        }

        $pushService->send($this->tokens, $this->title, $this->message, $this->data);
    }
}
