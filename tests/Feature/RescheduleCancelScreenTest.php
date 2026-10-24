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
        $response->assertSee('لا يوجد موعد محدد');
        $response->assertSee('لا يمكن تعديل أو إلغاء موعد قبل فتح موعد مرتبط بحسابك');
        $response->assertDontSee('اختيار موعد وتاريخ جديد (إعادة جدولة)');
        $response->assertDontSee('تأكيد إلغاء الموعد نهائياً');
    }
}
