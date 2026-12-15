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
        $this->enableClinicFeatureKeys((int) $clinic->id, ['video-consultations']);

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

    public function test_doctor_opens_the_equipment_check_from_her_video_calls_screen(): void
    {
        [$clinic, $doctor] = $this->approvedDoctorWithVideo();
        $session = ['active_clinic_id' => $clinic->id, 'active_doctor_id' => $doctor->id];

        $this->actingAs($doctor, 'staff')->withSession($session)
            ->get('/mobile/doctor-admin/video-calls')
            ->assertOk()
            ->assertSee(route('mobile.doctor-admin.telehealth.pre-call-check'), false);

        // The patient-only page sent the doctor back to the dashboard.
        $this->actingAs($doctor, 'staff')->withSession($session)
            ->get('/mobile/doctor-admin/telehealth/pre-call-check')
            ->assertOk()
            ->assertSee(route('mobile.doctor-admin.video-calls'), false);
    }

    public function test_a_call_just_after_midnight_shows_once_its_room_opens(): void
    {
        [$clinic, $doctor] = $this->approvedDoctorWithVideo();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        $this->travelTo(now()->setTime(23, 30));
        $call = fn (string $time, string $name) => \Modules\VideoCall\Models\VideoCall::withoutGlobalScopes()->create([
            'clinic_id' => $clinic->id, 'clinic_staff_id' => $doctor->id, 'patient_id' => $patient->id,
            'patient_name' => $name, 'call_date' => today()->addDay()->toDateString(), 'start_time' => $time,
            'end_time' => $time, 'room_id' => 'room_'.$name, 'call_token' => 'token_'.$name, 'call_status' => 'confirmed',
        ]);
        $call('00:00:00', 'MIDNIGHTCALL');
        $call('01:00:00', 'LATERCALL');

        $this->actingAs($doctor, 'staff')
            ->withSession(['active_clinic_id' => $clinic->id, 'active_doctor_id' => $doctor->id])
            ->get('/mobile/doctor-admin/video-calls')
            ->assertOk()
            ->assertSee('MIDNIGHTCALL')
            ->assertDontSee('LATERCALL');
    }

    public function test_a_call_whose_time_passed_shows_as_over_without_a_join_button(): void
    {
        [$clinic, $doctor] = $this->approvedDoctorWithVideo();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        $this->travelTo(now()->setTime(12, 0));
        $call = fn (string $start, string $end, string $name) => \Modules\VideoCall\Models\VideoCall::withoutGlobalScopes()->create([
            'clinic_id' => $clinic->id, 'clinic_staff_id' => $doctor->id, 'patient_id' => $patient->id,
            'patient_name' => $name, 'call_date' => today()->toDateString(), 'start_time' => $start,
            'end_time' => $end, 'room_id' => 'room_'.$name, 'call_token' => 'token_'.$name, 'call_status' => 'confirmed',
        ]);
        $call('10:00:00', '10:20:00', 'PASTCALL');
        $call('12:30:00', '12:50:00', 'NEXTCALL');

        $response = $this->actingAs($doctor, 'staff')
            ->withSession(['active_clinic_id' => $clinic->id, 'active_doctor_id' => $doctor->id])
            ->get('/mobile/doctor-admin/video-calls')
            ->assertOk()
            ->assertSee('انتهى وقت الاستشارة');

        $this->assertStringNotContainsString('href="'.route('mobile.telehealth.video-call.room', 'room_PASTCALL').'"', $response->getContent());
        $this->assertStringContainsString('href="'.route('mobile.telehealth.video-call.room', 'room_NEXTCALL').'"', $response->getContent());
    }

    /** @return array{0: Clinic, 1: ClinicStaff} */
    private function approvedDoctorWithVideo(): array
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
        $doctor = ClinicStaff::factory()->create([
            'clinic_id' => $clinic->id,
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        return [$clinic, $doctor];
    }
}
