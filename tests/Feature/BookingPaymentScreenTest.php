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
        $response->assertSee('الدفع النقدي المباشر');
        $response->assertSee('الدفع عند الوصول في مقر العيادة (كاش)');
        $response->assertSee('بطاقة بنكية وكروت ميزة');
        $response->assertSee('المحافظ الإلكترونية');
        $response->assertSee('submit-payment-btn');
        $response->assertSee('400');
    }
}
