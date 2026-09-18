<?php

declare(strict_types=1);

namespace Tests\Unit;

use Carbon\Carbon;
use Modules\VideoCall\Services\VideoCallBookingService;
use Modules\VideoCall\Services\VideoCallScheduleService;
use Modules\VideoCall\Services\ClinicVideoSettingsService;
use Modules\VideoCall\Services\WebRtcSignalingService;
use App\Services\Payment\PaymobService;
use App\Services\PushNotificationService;
use App\Services\OtpSenderService;
use Tests\TestCase;

class VideoCallBookingTest extends TestCase
{
    protected VideoCallBookingService $bookingService;

    protected function setUp(): void
    {
        parent::setUp();

        $scheduleService = $this->createMock(VideoCallScheduleService::class);
        $settingsService = $this->createMock(ClinicVideoSettingsService::class);
        $signalingService = $this->createMock(WebRtcSignalingService::class);
        $paymobService = $this->createMock(PaymobService::class);
        $pushNotification = $this->createMock(PushNotificationService::class);
        $otpSender = $this->createMock(OtpSenderService::class);

        $this->bookingService = new VideoCallBookingService(
            $scheduleService,
            $settingsService,
            $signalingService,
            $paymobService,
            $pushNotification,
            $otpSender
        );
    }

    /**
     * Test: When approved between 12:00 PM and 11:59 PM, deadline is approved time + 3 hours.
     */
    public function test_payment_deadline_after_noon_adds_three_hours(): void
    {
        $approvedAt = Carbon::create(2026, 9, 18, 14, 30, 0); // 2:30 PM
        $deadline = $this->bookingService->calculatePaymentDeadline($approvedAt);

        $this->assertEquals('2026-09-18 17:30:00', $deadline->format('Y-m-d H:i:s'));
    }

    /**
     * Test: When approved at 12:00 PM exactly, deadline is 3:00 PM.
     */
    public function test_payment_deadline_at_noon_is_three_pm(): void
    {
        $approvedAt = Carbon::create(2026, 9, 18, 12, 0, 0); // 12:00 PM
        $deadline = $this->bookingService->calculatePaymentDeadline($approvedAt);

        $this->assertEquals('2026-09-18 15:00:00', $deadline->format('Y-m-d H:i:s'));
    }

    /**
     * Test: When approved between 12:00 AM (midnight) and 11:59 AM (morning),
     * countdown starts at 12:00 PM noon and deadline is 3:00 PM of that day.
     */
    public function test_payment_deadline_before_noon_starts_from_noon_until_three_pm(): void
    {
        $approvedAtNight = Carbon::create(2026, 9, 18, 2, 15, 0); // 2:15 AM
        $deadline = $this->bookingService->calculatePaymentDeadline($approvedAtNight);

        $this->assertEquals('2026-09-18 15:00:00', $deadline->format('Y-m-d H:i:s'));

        $approvedAtMorning = Carbon::create(2026, 9, 18, 9, 45, 0); // 9:45 AM
        $deadlineMorning = $this->bookingService->calculatePaymentDeadline($approvedAtMorning);

        $this->assertEquals('2026-09-18 15:00:00', $deadlineMorning->format('Y-m-d H:i:s'));
    }

    /**
     * Test: Room credentials generation gives secure random room_id and call_token.
     */
    public function test_room_credentials_generation(): void
    {
        $creds = $this->bookingService->generateRoomCredentials();

        $this->assertArrayHasKey('room_id', $creds);
        $this->assertArrayHasKey('call_token', $creds);
        $this->assertStringStartsWith('room_', $creds['room_id']);
        $this->assertEquals(32, strlen($creds['call_token']));
    }

    /**
     * Test: ICE servers include free public Google STUN servers.
     */
    public function test_ice_servers_include_google_stun(): void
    {
        $signaling = new WebRtcSignalingService();
        $servers = $signaling->getIceServers();

        $this->assertNotEmpty($servers);
        $hasGoogleStun = collect($servers)->contains(function ($item) {
            return str_contains($item['urls'] ?? '', 'stun.l.google.com');
        });

        $this->assertTrue($hasGoogleStun);
    }
}
