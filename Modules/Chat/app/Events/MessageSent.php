<?php

declare(strict_types=1);

namespace Modules\Chat\Events;

use Modules\Chat\Models\ChatConversation;
use Modules\Chat\Models\ChatMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public ChatConversation $conversation,
        public ChatMessage $message,
    ) {}

    /**
     * The channel this event broadcasts on.
     * Both the patient and any staff member in this clinic can subscribe.
     */
    public function broadcastOn(): array
    {
        return [
            // Per-conversation channel (patient + staff reading this chat)
            new PrivateChannel("clinic.{$this->conversation->clinic_id}.chat.{$this->conversation->id}"),

            // Clinic-wide inbox channel (to update unread badges for all staff)
            new PrivateChannel("clinic.{$this->conversation->clinic_id}.inbox"),
        ];
    }

    /**
     * Data sent to the client.
     */
    public function broadcastWith(): array
    {
        return [
            'message' => [
                'id' => $this->message->id,
                'chat_conversation_id' => $this->message->chat_conversation_id,
                'sender_type' => $this->message->sender_type,
                'sender_id' => $this->message->sender_id,
                'type' => $this->message->type ?? 'text',
                'message' => $this->message->message,
                'attachment_url' => $this->message->attachment_url,
                'attachment_available' => (bool) $this->message->attachment_available,
                'attachment_purged' => (bool) $this->message->attachment_purged,
                'saved_lab_report_id' => $this->message->saved_lab_report_id,
                'saved_prescription_id' => $this->message->saved_prescription_id,
                'file_name' => $this->message->file_name,
                'file_size' => $this->message->file_size,
                'file_size_bytes' => $this->message->file_size_bytes,
                'duration' => $this->message->duration,
                'is_read' => (bool) $this->message->is_read,
                'created_at' => $this->message->created_at?->toISOString(),
            ],
            'conversation' => [
                'id' => $this->conversation->id,
                'patient_id' => $this->conversation->patient_id,
                'clinic_id' => $this->conversation->clinic_id,
                'last_message_at' => $this->conversation->last_message_at?->toISOString(),
            ],
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }
}
