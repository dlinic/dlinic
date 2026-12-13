<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingSuccessScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_success_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/booking/success');

        $response->assertOk();
        $response->assertSee('لا يوجد موعد محدد');
        $response->assertSee('افتح هذه الشاشة من حجز مؤكد داخل حسابك');
        $response->assertSee('العودة إلى الحجز');
        $response->assertDontSee('تم حجز موعدك بنجاح!');
        $response->assertDontSee('APT-2026-908');
    }

    public function test_ticket_shows_the_check_in_code_only_once_the_booking_is_approved(): void
    {
        $qr = 'data:image/png;base64,QR-SAMPLE';

        $this->blade('<x-mobile.booking.success.ticket-card :qrCode="$qr" :awaitingApproval="true" />', ['qr' => $qr])
            ->assertDontSee('QR-SAMPLE', false)
            ->assertSee(__('mobile.booking.success_comp.qr_after_approval'));

        $this->blade('<x-mobile.booking.success.ticket-card :qrCode="$qr" :awaitingApproval="false" />', ['qr' => $qr])
            ->assertSee('QR-SAMPLE', false)
            ->assertDontSee(__('mobile.booking.success_comp.qr_after_approval'));
    }
}
