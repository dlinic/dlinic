<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class VideoConsultationScreenTest extends TestCase
{
    /**
     * Test Video Consultation Screen renders successfully with all components.
     */
    public function test_video_consultation_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/telehealth/video-call');

        $response->assertOk();

        // 1. Title and Doctor info
        $response->assertSee('استشارة فيديو مباشرة');
        $response->assertSee('د. أحمد خليل');
        $response->assertSee('استشاري أمراض القلب والقسطرة');

        // 2. Waiting canvas & connection state
        $response->assertSee('بانتظار انضمام الطرف الآخر للمكالمة...');
        $response->assertSee('اتصال مشفر (P2P)');

        // 3. Header & PiP
        $response->assertSee('أنت');
        $response->assertSee(route('mobile.telehealth.chat'));

        // 4. Call controls dock
        $response->assertSee('toggleMicBtn');
        $response->assertSee('toggleCamBtn');
        $response->assertSee('endCallBtn');
        $response->assertSee('flipCamBtn');
        $response->assertSee('مكالمة استشارة طبية مباشرة ومشفرة بدون أي وسيط');

        // 5. End call modal
        $response->assertSee('إنهاء مكالمة الاستشارة المرئية');
        $response->assertSee('تأكيد إنهاء الاستشارة');
        $response->assertSee('الاستمرار في المكالمة');
    }

    public function test_doctor_video_calls_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/doctor-admin/video-calls');

        $response->assertOk();
        $response->assertSee('مكالمات الفيديو');
        $response->assertSee('مواعيد اليوم');
        $response->assertSee('دخول الكشف');
        $response->assertSee('/api/v1/video-calls');
    }

}
