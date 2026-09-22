<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class BookingSuccessScreenTest extends TestCase
{
    public function test_booking_success_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/booking/success');

        $response->assertOk();
        $response->assertSee('تأكيد الحجز');
        $response->assertSee('تم اعتماد موعدك الطبي بنجاح');
        $response->assertSee('تم حجز موعدك بنجاح!');
        $response->assertSee('APT-2026-908');
        $response->assertSee('مؤكد رسمياً');
        $response->assertSee('عرض تفاصيل الموعد');
        $response->assertSee('إضافة للتقويم');
        $response->assertSee('العودة للرئيسية');
        $response->assertSee('الذهاب إلى سجل مواعيدي');
    }
}
