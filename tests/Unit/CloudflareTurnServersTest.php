<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Http;
use Modules\VideoCall\Services\WebRtcSignalingService;
use Tests\TestCase;

class CloudflareTurnServersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.webrtc.stun_urls' => ['stun:stun.l.google.com:19302'],
            'services.webrtc.turn_urls' => [],
            'services.webrtc.cloudflare_turn_key_id' => 'key-123',
            'services.webrtc.cloudflare_turn_api_token' => 'token-abc',
        ]);
    }

    public function test_each_join_gets_cloudflare_turn_credentials_without_port_53(): void
    {
        Http::fake(['rtc.live.cloudflare.com/*' => Http::response(['iceServers' => [
            ['urls' => ['stun:stun.cloudflare.com:3478', 'stun:stun.cloudflare.com:53']],
            [
                'urls' => ['turn:turn.cloudflare.com:3478?transport=udp', 'turn:turn.cloudflare.com:53?transport=udp', 'turns:turn.cloudflare.com:443?transport=tcp'],
                'username' => 'u1',
                'credential' => 'c1',
            ],
        ]])]);

        $servers = app(WebRtcSignalingService::class)->getIceServers();

        $this->assertSame('stun:stun.l.google.com:19302', $servers[0]['urls']);
        $this->assertSame(['turn:turn.cloudflare.com:3478?transport=udp', 'turns:turn.cloudflare.com:443?transport=tcp'], $servers[1]['urls']);
        $this->assertSame('u1', $servers[1]['username']);
        $this->assertSame('c1', $servers[1]['credential']);
        Http::assertSent(fn ($request) => $request->url() === 'https://rtc.live.cloudflare.com/v1/turn/keys/key-123/credentials/generate-ice-servers'
            && $request->hasHeader('Authorization', 'Bearer token-abc'));
    }

    public function test_call_goes_on_with_stun_when_cloudflare_fails_or_turn_is_not_wanted(): void
    {
        Http::fake(['rtc.live.cloudflare.com/*' => Http::response([], 500)]);
        $this->assertSame([['urls' => 'stun:stun.l.google.com:19302']], app(WebRtcSignalingService::class)->getIceServers());

        // The public STUN-only endpoint never asks Cloudflare.
        Http::fake();
        $this->assertSame([['urls' => 'stun:stun.l.google.com:19302']], app(WebRtcSignalingService::class)->getIceServers(false));
        Http::assertNothingSent();
    }
}
