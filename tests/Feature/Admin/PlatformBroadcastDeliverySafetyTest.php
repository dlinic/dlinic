<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Notification\Jobs\SendPlatformBroadcastChunkJob;
use Modules\Notification\Models\PlatformBroadcast;
use Modules\Notification\Models\PlatformBroadcastDelivery;
use Modules\Notification\Services\PlatformBroadcastDeliveryService;
use Modules\Notification\Services\PushNotificationService;
use Tests\TestCase;

class PlatformBroadcastDeliverySafetyTest extends TestCase
{
    use RefreshDatabase;

    private function broadcast(): PlatformBroadcast
    {
        return PlatformBroadcast::create([
            'title' => 'Test broadcast', 'message' => 'Delivery safety', 'target_audience' => 'all',
            'platform' => 'all', 'status' => 'processing', 'metadata' => ['total_batches' => 2],
        ]);
    }

    public function test_overlapping_batches_and_cache_loss_do_not_resend_a_recipient(): void
    {
        $broadcast = $this->broadcast();
        $sent = [];
        $this->mock(PushNotificationService::class)->shouldReceive('sendWithReport')->twice()
            ->andReturnUsing(function (array $tokens, $title, $message, array $data) use (&$sent, $broadcast): array {
                $this->assertSame('platform_broadcast:'.$broadcast->id, $data['message_id']);
                array_push($sent, ...$tokens);

                return ['succeeded_tokens' => $tokens, 'failed_tokens' => []];
            });
        app()->call([new SendPlatformBroadcastChunkJob($broadcast->id, ['a', 'b'], now()->toIso8601String(), 'first'), 'handle']);
        \Illuminate\Support\Facades\Cache::flush();
        app()->call([new SendPlatformBroadcastChunkJob($broadcast->id, ['b', 'c'], now()->toIso8601String(), 'changed-boundary'), 'handle']);
        app()->call([new SendPlatformBroadcastChunkJob($broadcast->id, ['a', 'b'], now()->toIso8601String(), 'first'), 'handle']);
        $this->assertSame(['a', 'b', 'c'], $sent);
        $this->assertSame(3, PlatformBroadcastDelivery::where('status', 'sent')->count());
        $this->assertSame(3, $broadcast->fresh()->metadata['succeeded_tokens_count']);
    }

    public function test_crash_after_sending_claim_is_visible_as_unknown_and_never_automatically_resent(): void
    {
        $broadcast = $this->broadcast();
        $ledger = app(PlatformBroadcastDeliveryService::class);
        $ledger->plan($broadcast->id, 'crashed', ['accepted-before-crash']);
        $this->assertSame(['accepted-before-crash'], $ledger->claim($broadcast->id, 'crashed'));
        $this->mock(PushNotificationService::class)->shouldNotReceive('sendWithReport');
        $job = new SendPlatformBroadcastChunkJob($broadcast->id, ['accepted-before-crash'], now()->toIso8601String(), 'crashed');
        app()->call([$job, 'handle']); // A concurrent worker cannot take over the sending claim.
        $this->assertSame('sending', PlatformBroadcastDelivery::firstOrFail()->status);
        PlatformBroadcastDelivery::query()->update(['claimed_at' => now()->subMinutes(4)]);
        app()->call([$job, 'handle']);
        app()->call([$job, 'handle']);
        $this->assertSame('unknown', PlatformBroadcastDelivery::firstOrFail()->status);
        $this->assertSame(1, $broadcast->fresh()->metadata['unknown_tokens_count']);
        $this->assertSame(1, $broadcast->fresh()->metadata['failed_batches']);
    }

    public function test_transport_exception_does_not_become_a_retryable_failure(): void
    {
        $broadcast = $this->broadcast();
        $this->mock(PushNotificationService::class)->shouldReceive('sendWithReport')->once()
            ->andThrow(new \RuntimeException('Response lost after provider acceptance'));
        $job = new SendPlatformBroadcastChunkJob($broadcast->id, ['unknown-response'], now()->toIso8601String(), 'unknown');
        app()->call([$job, 'handle']);
        app()->call([$job, 'handle']);
        $this->assertSame('unknown', PlatformBroadcastDelivery::firstOrFail()->status);
        $this->assertSame(1, $broadcast->fresh()->metadata['failed_tokens_count']);
    }

    public function test_chunk_timeout_is_below_the_default_queue_retry_interval(): void
    {
        $job = new SendPlatformBroadcastChunkJob(1, [], now()->toIso8601String(), 'timeout');
        $this->assertLessThan(config('queue.connections.database.retry_after'), $job->timeout);
        $this->assertLessThan(config('queue.connections.redis.retry_after'), $job->timeout);
    }

    public function test_legacy_cache_successes_are_preserved_without_blindly_retrying_unknown_recipients(): void
    {
        $broadcast = $this->broadcast();
        \Illuminate\Support\Facades\Cache::put("platform_broadcast:{$broadcast->id}:batch:legacy:sent_tokens", [md5('previously-sent') => true]);
        $this->mock(PushNotificationService::class)->shouldNotReceive('sendWithReport');
        app()->call([new SendPlatformBroadcastChunkJob($broadcast->id, ['previously-sent', 'uncertain'], now()->toIso8601String(), 'legacy'), 'handle']);
        $this->assertSame(1, PlatformBroadcastDelivery::where('status', 'sent')->count());
        $this->assertSame(1, PlatformBroadcastDelivery::where('status', 'unknown')->count());
    }

    public function test_legacy_coordinator_without_delivery_evidence_does_not_rebroadcast(): void
    {
        $broadcast = $this->broadcast();
        \Illuminate\Support\Facades\Queue::fake();
        app()->call([new \Modules\Notification\Jobs\SendPlatformBroadcastJob($broadcast->id), 'handle']);
        \Illuminate\Support\Facades\Queue::assertNothingPushed();
        $this->assertSame('failed', $broadcast->fresh()->status);
        $this->assertTrue($broadcast->fresh()->metadata['legacy_delivery_unknown']);
    }

    public function test_push_service_attaches_device_deduplication_headers_from_message_id(): void
    {
        config([
            'services.fcm.project_id' => 'my-test-project',
            'services.fcm.client_email' => 'firebase-test@my-test-project.iam.gserviceaccount.com',
            'services.fcm.server_key' => null,
        ]);

        \Illuminate\Support\Facades\Http::fake([
            'https://fcm.googleapis.com/v1/projects/my-test-project/messages:send' => \Illuminate\Support\Facades\Http::response(['name' => 'projects/my-test-project/messages/1'], 200),
        ]);

        $pushService = $this->getMockBuilder(PushNotificationService::class)
            ->onlyMethods(['getAccessToken', 'getCredentials'])
            ->getMock();
        $pushService->method('getAccessToken')->willReturn('mock_token');
        $pushService->method('getCredentials')->willReturn([
            'project_id' => 'my-test-project',
            'client_email' => 'firebase-test@my-test-project.iam.gserviceaccount.com',
        ]);

        $report = $pushService->sendWithReport(
            ['device_token_dedup_1'],
            'Broadcast Title',
            'Broadcast Body',
            ['message_id' => 'platform_broadcast:42', 'type' => 'platform_broadcast']
        );

        $this->assertSame(['device_token_dedup_1'], $report['succeeded_tokens']);

        \Illuminate\Support\Facades\Http::assertSent(function ($request): bool {
            return $request['message']['data']['message_id'] === 'platform_broadcast:42'
                && $request['message']['android']['collapse_key'] === 'platform_broadcast:42'
                && $request['message']['android']['notification']['tag'] === 'platform_broadcast:42'
                && $request['message']['apns']['headers']['apns-collapse-id'] === 'platform_broadcast:42';
        });
    }
}
