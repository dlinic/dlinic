<?php

declare(strict_types=1);

namespace Modules\VideoCall\Services;

use App\Models\ClinicStaff;
use App\Models\Patient;
use Modules\VideoCall\Events\VideoCallSignalingEvent;
use Modules\VideoCall\Models\VideoCall;

class WebRtcSignalingService
{
    /**
     * Get WebRTC ICE Servers configuration (STUN + TURN).
     * Google Public STUN servers are 100% free forever without any cost.
     */
    public function getIceServers(): array
    {
        $servers = [
            ['urls' => 'stun:stun.l.google.com:19302'],
            ['urls' => 'stun:stun1.l.google.com:19302'],
            ['urls' => 'stun:stun2.l.google.com:19302'],
            ['urls' => 'stun:stun3.l.google.com:19302'],
            ['urls' => 'stun:stun4.l.google.com:19302'],
        ];

        // Optional custom TURN credentials if provided in .env
        $turnUrl = config('services.webrtc.turn_url');
        if (!empty($turnUrl)) {
            $servers[] = [
                'urls'       => $turnUrl,
                'username'   => config('services.webrtc.turn_username', ''),
                'credential' => config('services.webrtc.turn_credential', ''),
            ];
        }

        return $servers;
    }

    /**
     * Dispatch signaling message (offer, answer, candidate) between peers.
     */
    public function sendSignal(VideoCall $videoCall, string $type, array $payload, $actingUser): array
    {
        $senderType = ($actingUser instanceof ClinicStaff) ? 'doctor' : 'patient';
        $senderId   = (int) $actingUser->id;

        // Broadcast event over Reverb
        broadcast(new VideoCallSignalingEvent(
            roomId: $videoCall->room_id,
            type: $type,
            payload: $payload,
            senderType: $senderType,
            senderId: $senderId
        ))->toOthers();

        return [
            'success' => true,
            'message' => 'Signal dispatched successfully',
        ];
    }

    /**
     * Start the call session (updates started_at).
     */
    public function startCallSession(VideoCall $videoCall): VideoCall
    {
        if (!$videoCall->started_at) {
            $videoCall->update([
                'status'     => 'ongoing',
                'started_at' => now(),
            ]);
        }

        return $videoCall;
    }

    /**
     * End call session (updates ended_at and status).
     */
    public function endCallSession(VideoCall $videoCall, $actingUser): VideoCall
    {
        $videoCall->update([
            'status'      => 'ended',
            'call_status' => 'completed',
            'ended_at'    => now(),
        ]);

        $senderType = ($actingUser instanceof ClinicStaff) ? 'doctor' : 'patient';
        broadcast(new VideoCallSignalingEvent(
            roomId: $videoCall->room_id,
            type: 'call-ended',
            payload: ['ended_by' => $senderType],
            senderType: $senderType,
            senderId: (int) $actingUser->id
        ))->toOthers();

        return $videoCall;
    }
}
