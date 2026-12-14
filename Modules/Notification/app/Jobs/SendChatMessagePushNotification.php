<?php

declare(strict_types=1);

namespace Modules\Notification\Jobs;

use Modules\Chat\Models\ChatConversation;
use Modules\Chat\Models\ChatMessage;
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

    public int $tries = 3;

    public array $backoff = [10, 30];

    public int $timeout = 60;

    public function __construct(
        public readonly int $conversationId,
        public readonly int $messageId,
        public readonly ?int $clinicId = null,
    ) {
        $this->onQueue(\App\Support\Queues::NOTIFICATIONS);
    }

    public function handle(PushNotificationService $push): void
    {
        $tenantManager = app(\App\Services\Tenancy\TenantManager::class);
        $previousTenant = $tenantManager->getTenant();
        $previousCentralBypass = $tenantManager->isCentralBypass();

        try {
            if ($this->clinicId) {
                $clinic = \App\Models\Clinic::find($this->clinicId);
                if ($clinic) {
                    $tenantManager->disableCentralBypass();
                    $tenantManager->setTenant($clinic);
                }
            }

            $conversation = ChatConversation::with(['patient', 'clinic'])->find($this->conversationId);
            $message = ChatMessage::find($this->messageId);

            if (! $conversation || ! $message) {
                return;
            }

            if (! $push->notifyNewMessage($conversation, $message)) {
                throw new \RuntimeException('Chat push notification was not accepted by the delivery service.');
            }
        } finally {
            $tenantManager->forget();
            if ($previousTenant) {
                $tenantManager->setTenant($previousTenant);
            }
            if ($previousCentralBypass) {
                $tenantManager->enableCentralBypass();
            }
        }
    }

    public function failed(\Throwable $exception): void
    {
        \Illuminate\Support\Facades\Log::error('Chat push notification exhausted its retry attempts.', [
            'clinic_id' => $this->clinicId,
            'conversation_id' => $this->conversationId,
            'message_id' => $this->messageId,
            'exception' => $exception->getMessage(),
        ]);
    }
}
