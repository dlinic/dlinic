<?php

declare(strict_types=1);

namespace App\Services\Chat;

use App\Events\Chat\MessageSent;
use App\Events\Chat\MessagesRead;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\ClinicStaff;
use App\Models\Patient;

class ChatService
{
    public function __construct(
        private readonly PushNotificationService $push,
    ) {}

    // -------------------------------------------------------------------------
    // Conversations
    // -------------------------------------------------------------------------

    /**
     * Get or create the conversation between a patient and a clinic.
     * Safe to call multiple times — always returns the same record.
     */
    public function getOrCreateConversation(int $patientId, int $clinicId): ChatConversation
    {
        return ChatConversation::firstOrCreate(
            ['patient_id' => $patientId, 'clinic_id' => $clinicId],
            ['last_message_at' => null]
        );
    }

    /**
     * List conversations for the acting user (staff or patient).
     *
     * Staff   → all conversations for their clinic, latest first.
     * Patient → their own conversations across clinics.
     *
     * Returns paginated results with last message and unread count.
     */
    public function listConversations(ClinicStaff|Patient $user, int $perPage = 20): array
    {
        $query = ChatConversation::query()
            ->with(['patient:id,name,phone', 'staff:id,name'])
            ->withLastMessage()
            ->withUnreadCount($user)
            ->orderByDesc('last_message_at');

        if ($user instanceof ClinicStaff) {
            $query->where('clinic_id', $user->clinic_id);
        } else {
            $query->where('patient_id', $user->id);
        }

        $paginated = $query->paginate($perPage);

        return [
            'success' => true,
            'data'    => $paginated,
        ];
    }

    // -------------------------------------------------------------------------
    // Messages
    // -------------------------------------------------------------------------

    /**
     * Get paginated messages for a conversation.
     * Newest messages at the top (for infinite-scroll / reverse list).
     */
    public function getMessages(
        ChatConversation $conversation,
        int $perPage = 30
    ): array {
        $messages = ChatMessage::where('chat_conversation_id', $conversation->id)
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return [
            'success' => true,
            'data'    => $messages,
        ];
    }

    /**
     * Send a message in a conversation.
     *
     * Saves the message, updates last_message_at on the conversation,
     * broadcasts via WebSocket, and triggers push notification.
     */
    public function sendMessage(
        ChatConversation $conversation,
        ClinicStaff|Patient $sender,
        string $message
    ): array {
        [$senderType, $senderId] = $this->resolveSenderInfo($sender);

        // Update staff_id on conversation so we know who last handled it
        if ($sender instanceof ClinicStaff) {
            $conversation->clinic_staff_id = $sender->id;
        }

        $conversation->last_message_at = now();
        $conversation->save();

        $chatMessage = ChatMessage::create([
            'chat_conversation_id' => $conversation->id,
            'sender_type'          => $senderType,
            'sender_id'            => $senderId,
            'message'              => $message,
            'is_read'              => false,
        ]);

        // Broadcast real-time via WebSocket
        broadcast(new MessageSent($conversation, $chatMessage));

        // Send push notification (falls back to log if FCM not configured)
        $this->push->notifyNewMessage($conversation, $chatMessage);

        return [
            'success' => true,
            'data'    => $chatMessage,
        ];
    }

    /**
     * Mark all unread messages FROM the other party as read.
     * Broadcasts MessagesRead so the sender sees the "read" receipt instantly.
     */
    public function markAsRead(
        ChatConversation $conversation,
        ClinicStaff|Patient $reader
    ): void {
        [$readerType] = $this->resolveSenderInfo($reader);

        // The opposite sender_type is what we want to mark as read
        $otherSenderType = $readerType === 'patient' ? 'staff' : 'patient';

        $updated = ChatMessage::where('chat_conversation_id', $conversation->id)
            ->where('sender_type', $otherSenderType)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        if ($updated > 0) {
            broadcast(new MessagesRead($conversation->id, $readerType));
        }
    }

    // -------------------------------------------------------------------------
    // Authorization helpers
    // -------------------------------------------------------------------------

    /**
     * Check that the user is allowed to access this conversation.
     * Returns true if authorized, false otherwise.
     */
    public function canAccess(ChatConversation $conversation, ClinicStaff|Patient $user): bool
    {
        if ($user instanceof ClinicStaff) {
            return (int) $conversation->clinic_id === (int) $user->clinic_id;
        }

        return (int) $conversation->patient_id === (int) $user->id;
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Resolve sender_type string and sender_id from the acting user.
     *
     * @return array{0: string, 1: int}
     */
    private function resolveSenderInfo(ClinicStaff|Patient $user): array
    {
        if ($user instanceof ClinicStaff) {
            return ['staff', $user->id];
        }

        return ['patient', $user->id];
    }
}
