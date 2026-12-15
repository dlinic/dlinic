<?php

declare(strict_types=1);

namespace Modules\Chat\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessagesRead implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $conversationId,
        public string $readerType,  // 'patient' | 'staff'
        public int $clinicId = 0,
    ) {}

    /**
     * Notify the other party that their messages have been read.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("clinic.{$this->clinicId}.chat.{$this->conversationId}"),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->conversationId,
            'read_by' => $this->readerType,
        ];
    }

    public function broadcastAs(): string
    {
        return 'messages.read';
    }
}
