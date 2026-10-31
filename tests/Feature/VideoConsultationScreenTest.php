<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VideoConsultationScreenTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test Video Consultation Screen renders successfully with all components.
     */
    public function test_video_consultation_screen_renders_successfully(): void
    {
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);

        $response = $this->actingAs($patient, 'patient')
            ->withSession(['active_clinic_id' => $clinic->id])
            ->get('/mobile/telehealth/video-call');

        $response->assertOk();

        // The screen must render a neutral state when no authenticated clinic
        // context or real video appointment exists; it must not invent a doctor
        // or start a fake call room.
        $response->assertSee('استشارة فيديو مباشرة');
        $response->assertSee('طبيب العيادة');
        $response->assertSee('الاستشارات الطبية المتخصصة');

        // 2. Neutral connection state
        $response->assertSee('لا توجد مكالمة فيديو مرتبطة بموعد مؤكد.');
        $response->assertSee('اتصال مشفر (P2P)');

        // 3. Header & PiP
        $response->assertSee('أنت');
        $response->assertSee(route('mobile.telehealth.chat'));

        // No camera/microphone controls are rendered without an authorized room.
        $response->assertDontSee('id="toggleMicBtn"');
        $response->assertDontSee('id="toggleCamBtn"');
        $response->assertDontSee('id="endCallBtn"');
        $response->assertSee('لا يمكن تشغيل الكاميرا قبل وجود موعد فيديو مؤكد.');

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
