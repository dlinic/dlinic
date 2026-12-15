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

    /** A thrown error (nothing was sent) is retried once; failed devices get their own rounds below. */
    public int $tries = 2;

    /** How many rounds a device that failed gets in total. */
    public const MAX_ROUNDS = 3;

    /** @var list<int> */
    public array $backoff = [15, 60];

    /** One chunk of up to 500 devices; stays under the notifications worker's limits. */
    public int $timeout = 300;

    /**
     * @param  list<string>  $tokens
     * @param  array<string, string>  $data
     */
    public function __construct(
        public array $tokens,
        public string $title,
        public string $message,
        public array $data = [],
        public int $round = 1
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

        // Send once and only retry the devices that failed: a retry of the whole list
        // would give everyone who already got it the same notification again.
        $report = $pushService->sendWithReport($this->tokens, $this->title, $this->message, $this->data);
        $failed = array_values(array_unique(array_filter((array) ($report['failed_tokens'] ?? []))));
        if ($failed === []) {
            return;
        }

        if ($this->round >= self::MAX_ROUNDS) {
            Log::warning('Clinic broadcast: some devices still failed after every round.', ['failed' => count($failed)]);

            return;
        }

        static::dispatch($failed, $this->title, $this->message, $this->data, $this->round + 1)
            ->delay(now()->addSeconds($this->round === 1 ? 15 : 60));
    }
}
