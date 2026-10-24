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
        $response->assertSee('لا يوجد موعد مرتبط بهذا الحساب');
        $response->assertSee('سجّل الدخول وافتح موعداً مؤكداً لعرض حالة الطابور');
        $response->assertDontSee('رقم دورك أنت');
    }
}
