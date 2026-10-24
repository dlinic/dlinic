<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingPaymentScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_payment_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/booking/payment');

        $response->assertOk();
        $response->assertSee('سداد وحجز الموعد');
        $response->assertSee('اختر طريقة الدفع المناسبة');
        $response->assertSee('ملخص الموعد والخدمة');
        $response->assertSee('لا يوجد موعد محدد');
        $response->assertSee('لا توجد خدمة محددة');
        $response->assertDontSee('بطاقة بنكية وكروت ميزة');
        $response->assertDontSee('المحافظ الإلكترونية');
        $response->assertSee('submit-payment-btn');
        $response->assertSee('disabled');
    }
}
