<?php

namespace App\Jobs;

use App\Services\Tenancy\TenantManager;
use App\Support\Queues;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Notification\Services\PushNotificationService;

/**
 * Sends one push (already worded, tokens already chosen) to Firebase in the background, so a
 * booking, cancellation or queue call never waits for Firebase. Not retried: Firebase may have
 * delivered before an error, and a repeated push is worse than a missed one.
 */
class DeliverPushNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    /** @param  string[]  $tokens */
    public function __construct(
        public array $tokens,
        public string $title,
        public string $body,
        public array $data = [],
        public ?string $tokenDatabase = null,
    ) {
        $this->onQueue(Queues::NOTIFICATIONS);
    }

    public function handle(PushNotificationService $push, TenantManager $tenants): void
    {
        $send = fn () => $push->deliverNow($this->tokens, $this->title, $this->body, $this->data);

        // Expired device tokens are removed from the database the tokens were read from.
        if ($this->tokenDatabase && $tenants->isMultiDatabaseEnabled()) {
            $tenants->forEachDatabaseReadOnly(fn () => $send(), [$this->tokenDatabase]);

            return;
        }
        $send();
    }
}
