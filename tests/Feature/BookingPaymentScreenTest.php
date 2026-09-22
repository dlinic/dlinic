<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class BookingPaymentScreenTest extends TestCase
{
    public function test_booking_payment_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/booking/payment');

        $response->assertOk();
        $response->assertSee('سداد وحجز الموعد');
        $response->assertSee('اختر طريقة الدفع المناسبة');
        $response->assertSee('ملخص الموعد والخدمة');
        $response->assertSee('اختر طريقة السداد');
        $response->assertSee('بطاقة بنكية (فيزا / ماستركارد / ميزة)');
        $response->assertSee('محافظ إلكترونية (فودافون كاش / إنستاباي)');
        $response->assertSee('الدفع عند الوصول في مقر العيادة');
        $response->assertSee('submit-payment-btn');
        $response->assertSee('400');
    }
}
