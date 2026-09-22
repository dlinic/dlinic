<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class RescheduleCancelScreenTest extends TestCase
{
    /**
     * Test Reschedule or Cancel Appointment Screen Renders Successfully.
     */
    public function test_reschedule_cancel_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/booking/reschedule-cancel');

        $response->assertOk();
        $response->assertSee('تعديل أو إلغاء الموعد');
        $response->assertSee('إدارة وتغيير تفاصيل الحجز');
        $response->assertSee('د. أحمد خليل');
        $response->assertSee('كشف استشاري قلب وقسطرة');
        $response->assertSee('الخميس 19 أكتوبر 2026');
        $response->assertSee('04:30 م');
        $response->assertSee('يحق لك إعادة الجدولة أو الإلغاء مجاناً حتى ساعتين قبل موعد الكشف.');
        $response->assertSee('اختيار موعد وتاريخ جديد (إعادة جدولة)');
        $response->assertSee('تأكيد إلغاء الموعد نهائياً');
        $response->assertSee('تأكيد إلغاء موعد الكشف');
    }
}
