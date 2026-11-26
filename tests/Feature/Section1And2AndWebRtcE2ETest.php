<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\Appointment\Models\Appointment;
use Modules\VideoCall\Events\VideoCallSignalingEvent;
use Modules\VideoCall\Models\ClinicVideoSetting;
use Modules\VideoCall\Models\VideoCall;
use Tests\TestCase;

class Section1And2AndWebRtcE2ETest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Branch $branch;

    protected ClinicStaff $doctor;

    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        // Run tenant migrations for in-memory sqlite
        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/VideoCall/database/migrations/tenant']);

        $specialty = Specialty::create([
            'name' => 'أمراض القلب والقسطرة',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة د. أحمد خليل',
            'doctor_name' => 'د. أحمد خليل',
            'doctor_phone' => '01011112222',
            'primary_color' => '#059669',
            'slug' => 'dr-ahmed-khalil',
            'status' => 'active',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع المهندسين',
            'address' => 'شارع البطل أحمد عبد العزيز',
            'status' => 'active',
        ]);

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'Doctor',
            'slug' => 'doctor',
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'name' => 'د. أحمد خليل',
            'email' => 'doctor@clinic.com',
            'phone' => '01011112222',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'status' => 'active',
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'ياسر الشناوي',
            'phone' => '01122334455',
            'status' => 'active',
        ]);

        // Enable video consultation feature & settings
        $feat = Feature::firstOrCreate(
            ['key' => 'video-consultations'],
            [
                'name' => 'مكالمات الفيديو',
                'price' => 0.00,
                'price_type' => 'monthly',
                'description' => 'استشارات الفيديو المباشرة',
                'is_active' => true,
            ]
        );
        ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $feat->id,
            'is_enabled' => true,
            'price' => 0.00,
        ]);

        $onlineBooking = Feature::firstOrCreate(
            ['key' => 'online-booking'],
            ['name' => 'نظام الحجز المباشر', 'price' => 0.00, 'price_type' => 'monthly', 'is_active' => true]
        );
        ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $onlineBooking->id,
            'is_enabled' => true,
            'price' => 0.00,
        ]);

        ClinicVideoSetting::create([
            'clinic_id' => $this->clinic->id,
            'booking_mode' => 'require_approval',
            'consultation_fee' => 300.00,
            'duration_minutes' => 25,
            'payment_window_hours' => 2,
            'is_enabled' => true,
        ]);
    }

    /**
     * 1️⃣ اختبار شامل للقسم الأول: تدفق المريض (Patient Booking & Auth)
     */
    public function test_section_1_patient_flow_screens_and_booking(): void
    {
        // 1. شاشة الترحيب والدخول
        $response = $this->get('/mobile/auth-welcome');
        $response->assertOk();

        // 2. شاشة اختيار الطبيب والعيادة
        $response = $this->get('/mobile/choose-doctor');
        $response->assertOk();

        // 3. شاشة تسجيل الدخول
        $response = $this->get('/mobile/login');
        $response->assertOk();
        $response->assertSee('تسجيل الدخول');

        // 4. شاشة الحجز الرئيسية
        Sanctum::actingAs($this->patient, ['*']);
        $response = $this->get('/mobile/booking');
        $response->assertOk();
        $response->assertSee('حجز موعد كشف');

        // 5. إنشاء حجز موعد فعلي
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
            'payment_method' => 'cash',
            'payment_status' => 'pending',
            'consultation_type' => 'in_clinic',
        ]);
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id]);

        // 6. شاشة سداد وحجز الموعد
        $response = $this->get('/mobile/booking/payment?appointment_id='.$appointment->id);
        $response->assertOk();
        $response->assertSee('سداد وحجز الموعد');

        // 7. شاشة تأكيد ونجاح الحجز
        $response = $this->get('/mobile/booking/success?appointment_id='.$appointment->id);
        $response->assertOk();
        $response->assertSee('تأكيد الحجز');

        // 8. شاشة مواعيدي للمريض
        Sanctum::actingAs($this->patient, ['*']);
        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->get('/mobile/appointments');
        $response->assertOk();
    }

    /**
     * 2️⃣ اختبار شامل للقسم الثاني: لوحة تحكم الطبيب والعيادة (Doctor Admin Hub)
     */
    public function test_section_2_doctor_admin_hub_screens_and_actions(): void
    {
        Sanctum::actingAs($this->doctor, ['*']);

        // 1. لوحة معلومات الطبيب Dashboard
        $response = $this->get('/mobile/doctor-admin/dashboard');
        $response->assertOk();

        // 2. شاشة الجداول والمواعيد
        $response = $this->get('/mobile/doctor-admin/schedules');
        $response->assertOk();

        // 3. شاشة أسعار وخدمات العيادة
        $response = $this->get('/mobile/doctor-admin/services-pricing');
        $response->assertOk();

        // 4. شاشة مكالمات واستشارات الفيديو
        $response = $this->get('/mobile/doctor-admin/video-calls');
        $response->assertOk();
    }

    /**
     * 3️⃣ اختبار شامل لاستشارات الفيديو WebRTC: دورة المكالمة وتبادل الإشارات
     */
    public function test_webrtc_complete_consultation_cycle_and_signaling(): void
    {
        Event::fake([VideoCallSignalingEvent::class]);

        // 1. إنشاء موعد استشارة ومكالمة فيديو
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => now()->subMinutes(5)->format('H:i:s'),
            'end_time' => now()->addMinutes(25)->format('H:i:s'),
            'status' => 'confirmed',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'consultation_type' => 'video_call',
        ]);

        $videoCall = VideoCall::create([
            'appointment_id' => $appointment->id,
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'patient_name' => $this->patient->name,
            'call_date' => $appointment->appointment_date,
            'start_time' => $appointment->start_time,
            'end_time' => $appointment->end_time,
            'room_id' => 'room_webrtc_cycle_test',
            'call_token' => 'token_internal_test',
            'status' => 'scheduled',
            'call_status' => 'confirmed',
            'payment_status' => 'paid',
            'refund_status' => 'none',
        ]);

        // 2. التحقق من جلب خوادم ICE (STUN/TURN)
        Sanctum::actingAs($this->patient, ['*']);
        $iceRes = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->getJson('/api/v1/video-calls/ice-servers');
        $iceRes->assertOk()->assertJsonStructure(['ice_servers']);

        // 3. تهيئة الغرفة Bootstrap للمريض
        $patientBootstrap = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->getJson('/api/v1/video-calls/bootstrap?room_id='.$videoCall->room_id);
        $patientBootstrap->assertOk()
            ->assertJsonPath('data.call_id', $videoCall->id)
            ->assertJsonPath('data.role', 'patient');

        // 4. تهيئة الغرفة Bootstrap للطبيب
        Sanctum::actingAs($this->doctor, ['*']);
        $doctorBootstrap = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->getJson('/api/v1/video-calls/bootstrap?room_id='.$videoCall->room_id);
        $doctorBootstrap->assertOk()
            ->assertJsonPath('data.call_id', $videoCall->id)
            ->assertJsonPath('data.role', 'doctor');

        // 5. إرسال إشارة SDP Offer من المريض
        Sanctum::actingAs($this->patient, ['*']);
        $offerRes = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson('/api/v1/video-calls/'.$videoCall->id.'/signal', [
                'type' => 'offer',
                'payload' => ['sdp' => 'v=0\r\no=- 12345 2 IN IP4 127.0.0.1\r\ns=-\r\nt=0 0\r\n', 'type' => 'offer'],
            ]);
        $offerRes->assertOk()->assertJsonPath('success', true);

        Event::assertDispatched(VideoCallSignalingEvent::class, function ($event) use ($videoCall) {
            return $event->roomId === $videoCall->room_id && $event->type === 'offer';
        });

        // 6. إرسال إشارة SDP Answer من الطبيب
        Sanctum::actingAs($this->doctor, ['*']);
        $answerRes = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson('/api/v1/video-calls/'.$videoCall->id.'/signal', [
                'type' => 'answer',
                'payload' => ['sdp' => 'v=0\r\no=- 67890 2 IN IP4 127.0.0.1\r\ns=-\r\nt=0 0\r\n', 'type' => 'answer'],
            ]);
        $answerRes->assertOk()->assertJsonPath('success', true);

        // 7. تبادل ICE Candidate
        $candidateRes = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson('/api/v1/video-calls/'.$videoCall->id.'/signal', [
                'type' => 'ice-candidate',
                'payload' => ['candidate' => 'candidate:1 1 UDP 2130706431 192.168.1.1 50000 typ host', 'sdpMid' => '0', 'sdpMLineIndex' => 0],
            ]);
        $candidateRes->assertOk()->assertJsonPath('success', true);

        // 8. بدء الجلسة Start Call
        $startRes = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson('/api/v1/video-calls/'.$videoCall->id.'/start');
        $startRes->assertOk()->assertJsonPath('success', true);

        // 9. غرفة المكالمة متاحة للمريض أثناء المكالمة النشطة
        Sanctum::actingAs($this->patient, ['*']);
        $screenRes = $this->get('/mobile/telehealth/video-call/room/'.$videoCall->room_id);
        $screenRes->assertOk();
        $screenRes->assertSee('videoCallContainer');
        $screenRes->assertSee('toggleMicBtn');
        $screenRes->assertSee('toggleCamBtn');
        $screenRes->assertSee('endCallBtn');

        // 10. إنهاء المكالمة End Call
        Sanctum::actingAs($this->doctor, ['*']);
        $endRes = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson('/api/v1/video-calls/'.$videoCall->id.'/end');
        $endRes->assertOk()->assertJsonPath('success', true);

        // التحقق من تحديث حالة المكالمة في قاعدة البيانات
        $videoCall->refresh();
        $this->assertEquals('completed', $videoCall->call_status);
    }
}
