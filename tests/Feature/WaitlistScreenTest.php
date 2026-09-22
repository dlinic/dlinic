<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class WaitlistScreenTest extends TestCase
{
    /**
     * Test Smart Waitlist Screen Renders Successfully.
     */
    public function test_waitlist_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/booking/waitlist');

        $response->assertOk();
        $response->assertSee('قائمة الانتظار الذكية');
        $response->assertSee('احجز دورك في حال إلغاء أي موعد شاغر');
        $response->assertSee('أنت مسجل في قائمة الانتظار الذكية');
        $response->assertSee('الموعد المطلوب');
        $response->assertSee('ترتيبك في قائمة الانتظار');
        $response->assertSee('#2');
        $response->assertSee('كيف تعمل قائمة الانتظار؟');
        $response->assertSee('إلغاء التسجيل في قائمة الانتظار');
        $response->assertSee('تأكيد إلغاء التسجيل؟');
    }
}
