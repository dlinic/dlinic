<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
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
        $feature = Feature::firstOrCreate(
            ['key' => 'video-consultations'],
            ['name' => 'الاستشارات المرئية', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]
        );
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $clinic->id, 'feature_id' => $feature->id],
            ['is_enabled' => true, 'price' => 0]
        );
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
        $response->assertSee('authorized: false', false)->assertSee('roomId: null', false);
        $response->assertSee('p2pEncrypted: '.json_encode(__('mobile.telehealth.video.p2p_encrypted')), false);

        // 3. Header & PiP
        $response->assertSee('أنت');
        $response->assertSee(route('mobile.telehealth.chat'));

        // No camera/microphone controls are rendered without an authorized room.
        foreach (['toggleMicBtn', 'toggleCamBtn', 'endCallBtn', 'lobbyToggleMicBtn', 'lobbyToggleCamBtn', 'lobbyFlipCamBtn', 'lobbyJoinBtn'] as $control) {
            $response->assertDontSee('id="'.$control.'"', false);
        }
        $response->assertSee(__('mobile.telehealth.video.book_online_btn'));

        // 5. End call modal
        $response->assertSee('إنهاء مكالمة الاستشارة المرئية');
        $response->assertSee('تأكيد إنهاء الاستشارة');
        $response->assertSee('الاستمرار في المكالمة');
    }

    public function test_doctor_video_calls_screen_renders_successfully(): void
    {
        $clinic = Clinic::factory()->create();
        $doctor = ClinicStaff::factory()->create([
            'clinic_id' => $clinic->id,
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        $response = $this->actingAs($doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $clinic->id,
                'active_doctor_id' => $doctor->id,
            ])
            ->get('/mobile/doctor-admin/video-calls');

        $response->assertOk();
        $response->assertSee('مكالمات الفيديو الطبية');
        $response->assertSee('مكالمات اليوم المؤكدة');
        $response->assertSee('لا توجد مكالمات فيديو مجدولة لليوم');
        $response->assertDontSee('دخول الكشف وبدء الاتصال المرئي');
        $response->assertSee('/api/v1/video-calls');
    }
}
