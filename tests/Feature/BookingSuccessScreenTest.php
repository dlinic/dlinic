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
}
