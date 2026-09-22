<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class QueueTrackerScreenTest extends TestCase
{
    /**
     * Test Realtime Queue Tracker Screen Renders Successfully.
     */
    public function test_queue_tracker_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/booking/queue-tracker');

        $response->assertOk();
        $response->assertSee('شاشة الطابور اللحظي');
        $response->assertSee('متابعة دورك الحي في استراحة العيادة');
        $response->assertSee('طابور الكشف نشط ومباشر');
        $response->assertSee('الدور الحالي بالكشف');
        $response->assertSee('رقم دورك أنت');
        $response->assertSee('الوقت المتوقع لدخولك');
        $response->assertSee('مكان الكشف');
        $response->assertSee('حالة الطبيب');
        $response->assertSee('تنبيه ذكي واهتزاز صوتي');
        $response->assertSee('سجل الطابور المباشر اليوم');
        $response->assertSee('تحديث شاشة الدور الآن');
        $response->assertSee('عرض تذكرتي');
        $response->assertSee('مساعدة الاستقبال');
    }
}
