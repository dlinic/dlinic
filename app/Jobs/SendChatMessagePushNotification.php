<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Notification\Services\PushNotificationService;

class SendChatMessagePushNotification implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(
        public readonly int $conversationId,
        public readonly int $messageId,
        public readonly ?int $clinicId = null,
    ) {}

    public function handle(PushNotificationService $push): void
    {
        $tenantManager = app(\App\Services\Tenancy\TenantManager::class);
        $previousTenant = $tenantManager->getTenant();

        try {
            if ($this->clinicId) {
                $clinic = \App\Models\Clinic::find($this->clinicId);
                if ($clinic) {
                    $tenantManager->setTenant($clinic);
                }
            }

            $conversation = ChatConversation::with(['patient', 'clinic'])->find($this->conversationId);
            $message = ChatMessage::find($this->messageId);

            if (! $conversation || ! $message) {
                return;
            }

            $push->notifyNewMessage($conversation, $message);
        } finally {
            if ($previousTenant) {
                $tenantManager->setTenant($previousTenant);
            } else {
                $tenantManager->enableCentralBypass();
            }
        }
    }
}
