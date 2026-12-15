<?php

declare(strict_types=1);

namespace Modules\VideoCall\Services;

use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Modules\VideoCall\Events\VideoCallSignalingEvent;
use Modules\VideoCall\Models\VideoCall;

class WebRtcSignalingService
{
    /**
     * Return only the ICE configuration for an already authorized room.
     * STUN is free; TURN can be self-hosted with coturn and short-lived credentials.
     */
    /**
     * @param  string|null  $usageTag  Tags the relay credentials so the provider reports usage per
     *                                  doctor (for example c4-d10); no personal data.
     */
    public function getIceServers(bool $includeTurn = true, ?string $usageTag = null): array
    {
        $configuredStun = config('services.webrtc.stun_urls', ['stun:stun.l.google.com:19302']);
        $stunUrls = is_array($configuredStun) ? $configuredStun : [$configuredStun];
        $servers = array_map(static fn ($url) => ['urls' => $url], array_values(array_filter($stunUrls)));

        $configuredTurn = config('services.webrtc.turn_urls', []);
        $turnUrls = is_array($configuredTurn) ? $configuredTurn : [$configuredTurn];
        if (!$turnUrls && config('services.webrtc.turn_url')) {
            $turnUrls = [config('services.webrtc.turn_url')];
        }

        if ($includeTurn && ($cloudflare = $this->cloudflareTurnServers($usageTag)) !== []) {
            return array_merge($servers, $cloudflare);
        }

        if ($includeTurn && $turnUrls) {
            $turn = ['urls' => count($turnUrls) === 1 ? $turnUrls[0] : array_values($turnUrls)];
            $secret = config('services.webrtc.turn_secret');
            if ($secret) {
                $expires = time() + max(300, (int) config('services.webrtc.turn_ttl', 3600));
                $username = $expires . ':my-clinic';
                $turn['username'] = $username;
                $turn['credential'] = base64_encode(hash_hmac('sha1', $username, $secret, true));
            } elseif (config('services.webrtc.turn_username') && config('services.webrtc.turn_credential')) {
                $turn['username'] = config('services.webrtc.turn_username');
                $turn['credential'] = config('services.webrtc.turn_credential');
            }
            $servers[] = $turn;
        }

        return $servers;
    }

    /**
     * Short-lived TURN credentials from Cloudflare Realtime, asked for each time a participant
     * joins. Without a key, or if Cloudflare does not answer, the call goes on with STUN only.
     *
     * @return list<array<string, mixed>>
     */
    private function cloudflareTurnServers(?string $usageTag = null): array
    {
        $keyId = (string) config('services.webrtc.cloudflare_turn_key_id', '');
        $token = (string) config('services.webrtc.cloudflare_turn_api_token', '');
        if ($keyId === '' || $token === '') {
            return [];
        }
        // Cloudflare down: answer at once with the other ICE servers instead of waiting each call.
        if (\App\Support\CircuitBreaker::isOpen('cloudflare-turn')) {
            return [];
        }

        try {
            $response = \Illuminate\Support\Facades\Http::withToken($token)
                ->acceptJson()
                ->timeout(4)
                ->connectTimeout(2)
                ->post('https://rtc.live.cloudflare.com/v1/turn/keys/'.rawurlencode($keyId).'/credentials/generate-ice-servers', array_filter([
                    'ttl' => max(600, (int) config('services.webrtc.cloudflare_turn_ttl', 14400)),
                    // Up to 32 ASCII characters; groups usage in Cloudflare's TURN analytics.
                    'customIdentifier' => $usageTag !== null ? substr(preg_replace('/[^A-Za-z0-9_-]/', '', $usageTag), 0, 32) : null,
                ]));
            if (! $response->successful()) {
                \Illuminate\Support\Facades\Log::warning('[WebRTC] Cloudflare TURN refused', ['status' => $response->status()]);
                if ($response->serverError()) {
                    \App\Support\CircuitBreaker::recordFailure('cloudflare-turn');
                }

                return [];
            }
            \App\Support\CircuitBreaker::recordSuccess('cloudflare-turn');

            $iceServers = $response->json('iceServers');
            // The older endpoint answers with one object instead of a list.
            if (is_array($iceServers) && isset($iceServers['urls'])) {
                $iceServers = [$iceServers];
            }

            return collect(is_array($iceServers) ? $iceServers : [])
                ->filter(fn ($server) => is_array($server) && ! empty($server['username']) && ! empty($server['credential']))
                ->map(function (array $server): array {
                    // Browsers do not use port 53; trying it only slows the connection down.
                    $urls = array_values(array_filter(
                        (array) ($server['urls'] ?? []),
                        fn ($url) => is_string($url) && ! preg_match('/:53(\?|$)/', $url)
                    ));

                    return ['urls' => $urls, 'username' => $server['username'], 'credential' => $server['credential']];
                })
                ->filter(fn (array $server) => $server['urls'] !== [])
                ->values()
                ->all();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[WebRTC] Cloudflare TURN unreachable', ['error' => $e->getMessage()]);
            \App\Support\CircuitBreaker::recordFailure('cloudflare-turn');

            return [];
        }
    }

    /**
     * Dispatch signaling message (offer, answer, candidate) between peers.
     */
    public function sendSignal(VideoCall $videoCall, string $type, array $payload, $actingUser): array
    {
        $senderType = ($actingUser instanceof ClinicStaff) ? 'doctor' : 'patient';
        $senderId   = (int) $actingUser->id;

        $signal = \Modules\VideoCall\Models\VideoCallSignal::create([
            'clinic_id' => $videoCall->clinic_id,
            'video_call_id' => $videoCall->id,
            'sender_type' => $senderType,
            'sender_id' => $senderId,
            'type' => $type,
            'payload' => $payload,
        ]);

        // WebSockets are an optimization; persisted polling remains the fallback.
        try {
            broadcast(new VideoCallSignalingEvent(
                roomId: $videoCall->room_id,
                type: $type,
                payload: $payload,
                senderType: $senderType,
                senderId: $senderId
            ))->toOthers();
        } catch (\Throwable $exception) {
            report($exception);
        }

        return [
            'success' => true,
            'message' => 'Signal saved successfully',
            'signal_id' => $signal->id,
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
        \Illuminate\Support\Facades\DB::transaction(function () use ($videoCall, $actingUser) {
            $videoCall->update([
                'status'      => 'ended',
                'call_status' => 'completed',
                'ended_at'    => now(),
            ]);

            // Synchronize parent appointment status to completed
            if ($videoCall->appointment_id) {
                $appointment = $videoCall->appointment ?? \Modules\Appointment\Models\Appointment::find($videoCall->appointment_id);
                if ($appointment && ! in_array((string) $appointment->status, ['cancelled', 'rejected'], true)) {
                    $appointment->update(['status' => 'completed']);
                }
            }

            $senderType = ($actingUser instanceof ClinicStaff) ? 'doctor' : 'patient';
            \Modules\VideoCall\Models\VideoCallSignal::create([
                'clinic_id' => $videoCall->clinic_id,
                'video_call_id' => $videoCall->id,
                'sender_type' => $senderType,
                'sender_id' => (int) $actingUser->id,
                'type' => 'call-ended',
                'payload' => ['ended_by' => $senderType],
            ]);
        });

        $senderType = ($actingUser instanceof ClinicStaff) ? 'doctor' : 'patient';
        try {
            broadcast(new VideoCallSignalingEvent(
                roomId: $videoCall->room_id,
                type: 'call-ended',
                payload: ['ended_by' => $senderType],
                senderType: $senderType,
                senderId: (int) $actingUser->id
            ))->toOthers();
        } catch (\Throwable $exception) {
            report($exception);
        }

        return $videoCall;
    }
}
