<?php

declare(strict_types=1);

namespace Modules\VideoCall\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class VideoCallSignalingEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     *
     * @param string $roomId      Room ID
     * @param string $type        'offer' | 'answer' | 'ice-candidate' | 'user-joined' | 'user-left' | 'call-ended'
     * @param array  $payload     SDP or ICE data
     * @param string $senderType  'doctor' | 'patient'
     * @param int    $senderId    Sender User ID
     */
    public function __construct(
        public string $roomId,
        public string $type,
        public array $payload,
        public string $senderType,
        public int $senderId
    ) {}

    /**
     * Broadcast channel for WebRTC signaling.
     *
     * Channel: presence-video-call.{roomId}
     */
    public function broadcastOn(): array
    {
        return [
            new PresenceChannel("video-call.{$this->roomId}"),
        ];
    }

    /**
     * Event name broadcasted to client.
     */
    public function broadcastAs(): string
    {
        return 'signal';
    }

    /**
     * Get the data that should be broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'room_id'     => $this->roomId,
            'type'        => $this->type,
            'payload'     => $this->payload,
            'sender_type' => $this->senderType,
            'sender_id'   => $this->senderId,
            'timestamp'   => now()->toISOString(),
        ];
    }
}
