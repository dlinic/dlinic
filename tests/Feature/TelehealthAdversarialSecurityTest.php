<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\VideoCall\Models\ClinicVideoSetting;
use Modules\VideoCall\Models\VideoCall;
use Tests\TestCase;

class TelehealthAdversarialSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;

    protected Clinic $clinicB;

    protected Branch $branchA;

    protected Branch $branchB;

    protected ClinicStaff $doctorA;

    protected ClinicStaff $doctorB;

    protected Patient $patientA;

    protected Patient $patientB;

    protected VideoCall $videoCallA;

    protected Appointment $appointmentA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/VideoCall/database/migrations/tenant']);

        $specialty = Specialty::create([
            'name' => 'طب الأطفال والجراحة',
            'is_active' => true,
        ]);

        // Clinic A
        $this->clinicA = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الأمل الطبية',
            'doctor_name' => 'د. أحمد علي',
            'doctor_phone' => '01011112222',
            'primary_color' => '#0d9488',
            'slug' => 'hope-clinic',
            'status' => 'active',
        ]);

        // Clinic B
        $this->clinicB = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشروق الطبية',
            'doctor_name' => 'د. محمود حسن',
            'doctor_phone' => '01033334444',
            'primary_color' => '#1e3a8a',
            'slug' => 'sunrise-clinic',
            'status' => 'active',
        ]);

        $this->branchA = Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'الفرع الرئيسي أ',
            'phone' => '0225191111',
            'address' => 'القاهرة',
            'status' => 'active',
        ]);

        $this->branchB = Branch::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'الفرع الرئيسي ب',
            'phone' => '0225192222',
            'address' => 'الجيزة',
            'status' => 'active',
        ]);

        $roleDoctorA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طبيب أ',
            'slug' => 'doctor-a',
            'is_default' => true,
        ]);

        $roleDoctorB = Role::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'طبيب ب',
            'slug' => 'doctor-b',
            'is_default' => true,
        ]);

        $this->doctorA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $roleDoctorA->id,
            'name' => 'د. أحمد علي',
            'phone' => '01011112222',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        $this->doctorB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'role_id' => $roleDoctorB->id,
            'name' => 'د. محمود حسن',
            'phone' => '01033334444',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        $this->patientA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'مريض أ (المصرح له)',
            'phone' => '01099990001',
            'password' => bcrypt('password123'),
            'gender' => 'male',
            'birth_date' => '1990-01-01',
            'is_active' => true,
        ]);

        $this->patientB = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'مريض ب (المهاجم الداخلي)',
            'phone' => '01099990002',
            'password' => bcrypt('password123'),
            'gender' => 'male',
            'birth_date' => '1995-01-01',
            'is_active' => true,
        ]);

        $videoFeature = Feature::firstOrCreate(
            ['key' => 'video-consultations'],
            ['name' => 'استشارات الفيديو', 'price' => 100, 'price_type' => 'monthly', 'is_active' => true]
        );

        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinicA->id, 'feature_id' => $videoFeature->id],
            ['is_enabled' => true, 'price' => 100, 'enabled_at' => now()]
        );

        // Clinic B has video too, so the tests reach the clinic isolation checks themselves.
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinicB->id, 'feature_id' => $videoFeature->id],
            ['is_enabled' => true, 'price' => 100, 'enabled_at' => now()]
        );

        ClinicVideoSetting::updateOrCreate(
            ['clinic_id' => $this->clinicA->id],
            ['is_enabled' => true, 'consultation_fee' => 300.00, 'duration_minutes' => 30, 'booking_mode' => 'auto_confirm']
        );

        // إنشاء موعد ومكالمة فيديو مصرح بها للمريض أ مع الطبيب أ
        $this->appointmentA = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'consultation_type' => 'video_call',
            'appointment_date' => Carbon::now()->format('Y-m-d'),
            'start_time' => Carbon::now()->subMinutes(5)->format('H:i:s'),
            'end_time' => Carbon::now()->addMinutes(25)->format('H:i:s'),
            'status' => 'confirmed',
            'amount' => 300.00,
        ]);

        $this->videoCallA = VideoCall::create([
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $this->appointmentA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'patient_id' => $this->patientA->id,
            'room_id' => 'room_adversarial_sec_'.uniqid(),
            'status' => 'scheduled',
            'call_status' => 'confirmed',
            'scheduled_start_at' => now()->subMinutes(5),
            'scheduled_end_at' => now()->addMinutes(25),
        ]);
    }

    /**
     * اختبار 1: منع هجوم IDOR - مريض آخر يحاول عمل Bootstrap لغرفة ليست له
     */
    public function test_unauthorized_patient_cannot_bootstrap_another_patients_video_room(): void
    {
        Sanctum::actingAs($this->patientB, ['*']);

        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinicA->id])
            ->getJson('/api/v1/video-calls/bootstrap?room_id='.$this->videoCallA->room_id);

        $response->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    /**
     * اختبار 2: منع هجوم IDOR - مريض آخر يحاول إرسال إشارات WebRTC في مكالمة ليست له
     */
    public function test_unauthorized_patient_cannot_send_signal_to_another_patients_video_call(): void
    {
        Sanctum::actingAs($this->patientB, ['*']);

        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinicA->id])
            ->postJson('/api/v1/video-calls/'.$this->videoCallA->id.'/signal', [
                'type' => 'offer',
                'payload' => ['sdp' => 'v=0 malicious...'],
            ]);

        $response->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    /**
     * اختبار 3: منع هجوم IDOR - مريض آخر يحاول استراق أو قراءة إشارات المكالمة
     */
    public function test_unauthorized_patient_cannot_poll_signals_of_another_patients_video_call(): void
    {
        Sanctum::actingAs($this->patientB, ['*']);

        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinicA->id])
            ->getJson('/api/v1/video-calls/'.$this->videoCallA->id.'/signals');

        $response->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    /**
     * اختبار 4: عزل العيادات - طبيب من عيادة أخرى لا يمكنه الدخول أو إرسال إشارات لمكالمة عيادة أخرى
     */
    public function test_doctor_from_different_clinic_cannot_access_or_signal_call(): void
    {
        Sanctum::actingAs($this->doctorB, ['*']);

        // محاولة عمل bootstrap
        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinicB->id])
            ->getJson('/api/v1/video-calls/bootstrap?room_id='.$this->videoCallA->room_id);

        $response->assertStatus(404)
            ->assertJsonPath('success', false);

        // محاولة إرسال إشارة
        $signalResponse = $this->withHeaders(['X-Clinic-ID' => $this->clinicB->id])
            ->postJson('/api/v1/video-calls/'.$this->videoCallA->id.'/signal', [
                'type' => 'offer',
                'payload' => ['sdp' => 'v=0 cross clinic...'],
            ]);

        $signalResponse->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    /**
     * اختبار 5: حماية آلة الحالة (State-Machine) من التراجع بعد اكتمال المكالمة
     */
    public function test_cannot_reverse_completed_call_status_via_cancel_or_reschedule(): void
    {
        // إنهاء المكالمة أولاً
        $this->videoCallA->update([
            'status' => 'ended',
            'call_status' => 'completed',
            'ended_at' => now(),
        ]);
        $this->appointmentA->update(['status' => 'completed']);

        Sanctum::actingAs($this->patientA, ['*']);

        // 1. محاولة إلغاء مكالمة مكتملة بهدف استرداد المبلغ
        $cancelResponse = $this->withHeaders(['X-Clinic-ID' => $this->clinicA->id])
            ->postJson('/api/v1/video-calls/'.$this->videoCallA->id.'/cancel', [
                'reason' => 'أريد إلغاء المكالمة واسترداد أموالي بعد اكتمالها',
            ]);

        $cancelResponse->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->videoCallA->refresh();
        $this->assertSame('completed', $this->videoCallA->call_status);
        $this->assertSame('ended', $this->videoCallA->status);

        // 2. محاولة إعادة جدولة مكالمة مكتملة من قبل الطبيب
        Sanctum::actingAs($this->doctorA, ['*']);
        $rescheduleResponse = $this->withHeaders(['X-Clinic-ID' => $this->clinicA->id])
            ->postJson('/api/v1/video-calls/'.$this->videoCallA->id.'/reschedule', [
                'new_date' => Carbon::tomorrow()->format('Y-m-d'),
                'new_start_time' => '10:00:00',
            ]);

        $rescheduleResponse->assertStatus(422)
            ->assertJsonPath('success', false);

        // 3. محاولة بدء أو إرسال إشارات لمكالمة منتهية
        $signalResponse = $this->withHeaders(['X-Clinic-ID' => $this->clinicA->id])
            ->postJson('/api/v1/video-calls/'.$this->videoCallA->id.'/signal', [
                'type' => 'offer',
                'payload' => ['sdp' => 'v=0 test...'],
            ]);

        $signalResponse->assertStatus(404);

        $startResponse = $this->withHeaders(['X-Clinic-ID' => $this->clinicA->id])
            ->postJson('/api/v1/video-calls/'.$this->videoCallA->id.'/start');

        $startResponse->assertStatus(404);
    }

    /**
     * اختبار 6: حظر الطلبات غير المصادقة (Unauthenticated)
     */
    public function test_unauthenticated_request_to_video_call_endpoints_is_blocked(): void
    {
        $response = $this->getJson('/api/v1/video-calls/bootstrap?room_id='.$this->videoCallA->room_id);
        $response->assertStatus(401);

        $signalResponse = $this->postJson('/api/v1/video-calls/'.$this->videoCallA->id.'/signal', [
            'type' => 'offer',
            'payload' => ['sdp' => 'v=0'],
        ]);
        $signalResponse->assertStatus(401);
    }

    /**
     * Another patient of the same clinic cannot cancel someone else's call (or read it back).
     */
    public function test_another_patient_cannot_cancel_someone_elses_video_call(): void
    {
        Sanctum::actingAs($this->patientB, ['*']);

        $this->withHeaders(['X-Clinic-ID' => $this->clinicA->id])
            ->postJson('/api/v1/video-calls/'.$this->videoCallA->id.'/cancel', ['reason' => 'محاولة إلغاء مكالمة مريض آخر'])
            ->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('data');

        $this->assertSame('confirmed', $this->videoCallA->refresh()->call_status);
        $this->assertSame('confirmed', $this->appointmentA->refresh()->status);
    }

    /**
     * A staff member without the booking or call permission cannot cancel a call or see its details.
     */
    public function test_staff_without_call_permissions_cannot_cancel_or_view_a_call(): void
    {
        $role = Role::create(['clinic_id' => $this->clinicA->id, 'name' => 'تمريض', 'slug' => 'nurse-a', 'is_default' => false]);
        $nurse = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id, 'role_id' => $role->id, 'name' => 'ممرضة',
            'phone' => '01055556666', 'password' => bcrypt('password123'), 'staff_type' => 'nurse',
            'kyc_status' => 'approved', 'is_active' => true,
        ]);
        Sanctum::actingAs($nurse, ['*']);

        $this->withHeaders(['X-Clinic-ID' => $this->clinicA->id])
            ->getJson('/api/v1/video-calls/'.$this->videoCallA->id)
            ->assertStatus(404);
        $this->withHeaders(['X-Clinic-ID' => $this->clinicA->id])
            ->postJson('/api/v1/video-calls/'.$this->videoCallA->id.'/cancel', ['reason' => 'إلغاء بدون صلاحية'])
            ->assertStatus(404);

        $this->assertSame('confirmed', $this->videoCallA->refresh()->call_status);
    }
}
