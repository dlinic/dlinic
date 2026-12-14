<?php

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
use App\Services\Mobile\BookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\VideoCall\Events\VideoCallSignalingEvent;
use Modules\VideoCall\Models\VideoCall;
use Tests\TestCase;

class MobileVideoCallTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Branch $branch;

    protected ClinicStaff $doctorStaff;

    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        // Run tenant & module migrations for sqlite in-memory testing
        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/VideoCall/database/migrations/tenant']);

        $specialty = Specialty::create([
            'name' => 'أمراض القلب والأوعية الدموية',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'مركز النخبة للقلب',
            'doctor_name' => 'د. حسام الألفي',
            'doctor_phone' => '01012349999',
            'primary_color' => '#1e3a8a',
            'slug' => 'elite-cardio',
            'status' => 'active',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع المعادي الرئيسي',
            'phone' => '0225190000',
            'address' => 'شارع النصر، المعادي، القاهرة',
            'status' => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب',
            'slug' => 'doctor',
            'is_default' => true,
        ]);

        $this->doctorStaff = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. حسام الألفي',
            'phone' => '01012349999',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'محمود كمال',
            'phone' => '01099887766',
            'password' => bcrypt('password123'),
            'gender' => 'male',
            'birth_date' => '1988-06-15',
            'is_active' => true,
        ]);

        $days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
        foreach ($days as $day) {
            Schedule::create([
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctorStaff->id,
                'day_of_week' => $day,
                'start_time' => '08:00:00',
                'end_time' => '23:00:00',
                'slot_duration' => 30,
                'is_active' => true,
            ]);
            // The doctor's online hours (kept apart from the branch hours): the same times.
            \Illuminate\Support\Facades\DB::table('video_calls_schedules')->insert([
                'clinic_id' => $this->clinic->id,
                'clinic_staff_id' => $this->doctorStaff->id,
                'day_of_week' => $day,
                'start_time' => '08:00:00',
                'end_time' => '23:00:00',
                'slot_duration' => 30,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $videoFeature = Feature::firstOrCreate(
            ['key' => 'video-consultations'],
            ['name' => 'استشارات الفيديو', 'price' => 100, 'price_type' => 'monthly', 'is_active' => true]
        );
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $videoFeature->id],
            ['is_enabled' => true, 'price' => 100, 'enabled_at' => now()]
        );
        // Patient chat is gated by the medical-chat feature.
        $chatFeature = Feature::firstOrCreate(['key' => 'medical-chat'], ['name' => 'المحادثة الطبية', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]);
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $chatFeature->id],
            ['is_enabled' => true, 'price' => 0, 'enabled_at' => now()]
        );
        $bookingFeature = Feature::firstOrCreate(
            ['key' => 'online-booking'],
            ['name' => 'الحجز الإلكتروني', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]
        );
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $bookingFeature->id],
            ['is_enabled' => true, 'price' => 0, 'enabled_at' => now()]
        );
        \Modules\VideoCall\Models\ClinicVideoSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            ['is_enabled' => true, 'consultation_fee' => 300, 'duration_minutes' => 30, 'booking_mode' => 'auto_confirm']
        );
    }

    /**
     * 1. اختبار الدخول الموحد للطرفين (طبيب ومريض) من نفس مسار التحقق
     */
    public function test_unified_login_identifies_and_authenticates_doctor_vs_patient(): void
    {
        // الطرف الأول: رقم الطبيب -> النظام يتعرف عليه كـ staff ويسجل دخوله
        $staffCheck = $this->postJson('/api/v1/auth/check-phone', [
            'phone' => '01012349999',
            'clinic_id' => $this->clinic->id,
        ]);
        $staffCheck->assertOk()
            ->assertJsonPath('user_type', 'unknown')
            ->assertJsonPath('requires_authentication', true);

        $staffLogin = $this->postJson('/api/v1/auth/staff-login', [
            'phone' => '01012349999',
            'password' => 'password123',
            'clinic_id' => $this->clinic->id,
        ]);
        $staffLogin->assertOk()
            ->assertJsonPath('guard', 'staff')
            ->assertJsonStructure(['token', 'user']);

        // الطرف الثاني: رقم المريض -> النظام يتعرف عليه كـ patient ويسجل دخوله
        $patientCheck = $this->postJson('/api/v1/auth/check-phone', [
            'phone' => '01099887766',
            'clinic_id' => $this->clinic->id,
        ]);
        $patientCheck->assertOk()
            ->assertJsonPath('user_type', 'unknown')
            ->assertJsonPath('requires_authentication', true);

        $patientLogin = $this->postJson('/api/v1/auth/patient-login', [
            'phone' => '01099887766',
            'password' => 'password123',
            'clinic_id' => $this->clinic->id,
        ]);
        $patientLogin->assertOk()
            ->assertJsonPath('guard', 'patient')
            ->assertJsonStructure(['token', 'user']);
    }

    /**
     * 2. اختبار حجز الاستشارة أونلاين وتوليد الغرفة والتوكن
     */
    public function test_patient_can_book_online_telehealth_consultation_and_generate_video_room(): void
    {
        Sanctum::actingAs($this->patient, [], 'patient');

        $bookingService = app(BookingService::class);
        $result = $bookingService->processBooking([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'service_id' => 'telehealth',
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'appointment_time' => '05:30 م',
            'patient_name' => $this->patient->name,
            'patient_phone' => $this->patient->phone,
        ]);

        $this->assertTrue($result['success']);
        $this->assertNotNull($result['appointment_id']);

        $appointment = Appointment::find($result['appointment_id']);
        $this->assertNotNull($appointment);
        $this->assertSame('video_call', (string) $appointment->consultation_type);

        $videoCall = VideoCall::where('appointment_id', $appointment->id)->first();
        $this->assertNotNull($videoCall);
        $this->assertNotEmpty($videoCall->room_id);
        $this->assertNotEmpty($videoCall->call_token);
        $this->assertSame('confirmed', $videoCall->call_status);
        $this->assertSame((int) $this->patient->id, (int) $videoCall->patient_id);
    }

    /**
     * 3. اختبار الطرفين معاً في نفس الغرفة (طبيب + مريض) وتبادل الإشارات WebRTC
     */
    public function test_doctor_and_patient_two_party_video_conference_session_and_signaling(): void
    {
        Event::fake([VideoCallSignalingEvent::class]);

        // موعد نشط في الوقت الحالي للمكالمة
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctorStaff->id,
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
            'clinic_staff_id' => $this->doctorStaff->id,
            'patient_id' => $this->patient->id,
            'patient_name' => $this->patient->name,
            'call_date' => $appointment->appointment_date,
            'start_time' => $appointment->start_time,
            'end_time' => $appointment->end_time,
            'room_id' => 'room_two_party_live_test',
            'call_token' => 'token_live_mutual_32chars',
            'status' => 'scheduled',
            'call_status' => 'confirmed',
            'payment_status' => 'paid',
            'refund_status' => 'none',
        ]);

        // أ) دخول المريض: يتحقق من الغرفة ويحصل على صلاحية role: patient
        Sanctum::actingAs($this->patient, ['*']);
        $patientBootstrap = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->getJson('/api/v1/video-calls/bootstrap?room_id='.$videoCall->room_id);

        $patientBootstrap->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.call_id', $videoCall->id)
            ->assertJsonPath('data.role', 'patient')
            ->assertJsonPath('data.offer_creator', false);

        // ب) دخول الطبيب: يتحقق من الغرفة ويحصل على صلاحية role: doctor و offer_creator: true
        Sanctum::actingAs($this->doctorStaff, ['*']);
        $doctorBootstrap = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->getJson('/api/v1/video-calls/bootstrap?room_id='.$videoCall->room_id);

        $doctorBootstrap->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.call_id', $videoCall->id)
            ->assertJsonPath('data.role', 'doctor')
            ->assertJsonPath('data.offer_creator', true);

        // ج) الطبيب يُرسل إشارة SDP Offer للغرفة
        $offerRes = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson('/api/v1/video-calls/'.$videoCall->id.'/signal', [
                'type' => 'offer',
                'payload' => ['sdp' => 'v=0\r\no=- 11111 2 IN IP4 127.0.0.1\r\ns=-\r\nt=0 0\r\n', 'type' => 'offer'],
            ]);
        $offerRes->assertOk()->assertJsonPath('success', true);

        Event::assertDispatched(VideoCallSignalingEvent::class, function ($event) use ($videoCall) {
            return $event->roomId === $videoCall->room_id && $event->type === 'offer';
        });

        // د) المريض يستقبل العرض ويرد بـ SDP Answer
        Sanctum::actingAs($this->patient, ['*']);
        // The offer reaches the patient whole: without its type the browser cannot read it.
        $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->getJson('/api/v1/video-calls/'.$videoCall->id.'/signals?after_id=0')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'offer')
            ->assertJsonPath('data.0.payload.type', 'offer');
        $answerRes = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson('/api/v1/video-calls/'.$videoCall->id.'/signal', [
                'type' => 'answer',
                'payload' => ['sdp' => 'v=0\r\no=- 22222 2 IN IP4 127.0.0.1\r\ns=-\r\nt=0 0\r\n', 'type' => 'answer'],
            ]);
        $answerRes->assertOk()->assertJsonPath('success', true);

        // هـ) تبادل مرشحات الاتصال ICE Candidates
        $candidateRes = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson('/api/v1/video-calls/'.$videoCall->id.'/signal', [
                'type' => 'ice-candidate',
                'payload' => ['candidate' => 'candidate:1 1 UDP 2130706431 192.168.1.1 50000 typ host', 'sdpMid' => '0', 'sdpMLineIndex' => 0],
            ]);
        $candidateRes->assertOk()->assertJsonPath('success', true);

        // و) بدء المكالمة الفعلي (Start Call)
        Sanctum::actingAs($this->doctorStaff, ['*']);
        $startRes = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson('/api/v1/video-calls/'.$videoCall->id.'/start');
        $startRes->assertOk();

        $videoCall->refresh();
        $this->assertSame('ongoing', $videoCall->status);
        $this->assertNotNull($videoCall->started_at);

        // ز) إنهاء المكالمة بنجاح (End Call)
        $endRes = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson('/api/v1/video-calls/'.$videoCall->id.'/end');
        $endRes->assertOk();

        $videoCall->refresh();
        $this->assertSame('completed', $videoCall->call_status);
        $this->assertNotNull($videoCall->ended_at);
    }

    /**
     * 4. اختبار عناصر التحكم البصرية في شاشة الموبايل
     */
    public function test_patient_can_open_video_call_room_with_correct_dynamic_doctor_and_controls(): void
    {
        Sanctum::actingAs($this->patient, [], 'patient');
        $this->actingAs($this->patient, 'patient');

        $bookingService = app(BookingService::class);
        $booking = $bookingService->processBooking([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'service_id' => 'telehealth',
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'appointment_time' => '05:30 م',
            'patient_name' => $this->patient->name,
            'patient_phone' => $this->patient->phone,
        ]);

        $videoCall = VideoCall::where('appointment_id', $booking['appointment_id'])->first();
        $videoCall->appointment->update([
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => now()->subMinutes(5)->format('H:i:s'),
            'end_time' => now()->addMinutes(25)->format('H:i:s'),
        ]);

        $response = $this->withSession(['active_clinic_id' => $this->clinic->id])
            ->get(route('mobile.telehealth.video-call', ['room_id' => $videoCall->room_id]));

        $response->assertStatus(200);
        $response->assertSee('د. حسام الألفي');
        $response->assertSee('toggleMicBtn');
        $response->assertSee('toggleCamBtn');
        $response->assertSee('flipCamBtn');
        $response->assertSee('endCallBtn');
        $response->assertSee($videoCall->room_id);
        // The room polls with the server's after_id, reads only the other side's signals and uses the server's ICE servers.
        $response->assertSee('?after_id=', false);
        $response->assertDontSee('?last_id=', false);
        $response->assertSee('signal.sender_type === config.userRole', false);
        $response->assertSee('iceServers: Array.isArray(result.data.ice_servers)', false);
    }

    /**
     * 5. اختبار الشاشات الطبية المساعدة
     */
    public function test_telehealth_screens_load_with_dynamic_clinic_context(): void
    {
        Sanctum::actingAs($this->patient, [], 'patient');
        $this->actingAs($this->patient, 'patient');

        $chatResponse = $this->withSession(['active_clinic_id' => $this->clinic->id])
            ->get(route('mobile.telehealth.chat'));
        $chatResponse->assertStatus(200);
        $chatResponse->assertSee('د. حسام الألفي');

        $audioResponse = $this->withSession(['active_clinic_id' => $this->clinic->id])
            ->get(route('mobile.telehealth.audio-call'));
        $audioResponse->assertStatus(200);
        $audioResponse->assertSee('د. حسام الألفي');

        $preCallResponse = $this->withSession(['active_clinic_id' => $this->clinic->id])
            ->get(route('mobile.telehealth.pre-call-check'));
        $preCallResponse->assertStatus(200);
        $preCallResponse->assertSee('د. حسام الألفي');
    }

    /**
     * 6. اختبار إظهار خيار الكشف الأونلاين في شاشة الحجز عند تفعيل الميزة
     */
    public function test_booking_wizard_renders_consultation_type_selection_when_video_enabled(): void
    {
        Sanctum::actingAs($this->patient, [], 'patient');
        $this->actingAs($this->patient, 'patient');

        $response = $this->withSession(['active_clinic_id' => $this->clinic->id])
            ->get(route('mobile.booking', ['visit_type' => 'online']));

        $response->assertStatus(200);
        $response->assertSee('طريقة الكشف والاستشارة');
        $response->assertSee('كشف في العيادة');
        $response->assertSee('كشف أونلاين (فيديو)');
        $response->assertSee('data-type-id="video_call"', false);
    }

    /**
     * 7. اختبار رفض حجز استشارة فيديو عندما تكون الميزة غير مفعلة للعيادة
     */
    public function test_booking_rejects_online_consultation_when_video_feature_disabled(): void
    {
        Sanctum::actingAs($this->patient, [], 'patient');

        // تعطيل الميزة للعيادة
        \Modules\VideoCall\Models\ClinicVideoSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            ['is_enabled' => false]
        );

        $bookingService = app(BookingService::class);
        $result = $bookingService->processBooking([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'consultation_type' => 'video_call',
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'appointment_time' => '05:30 م',
            'patient_name' => $this->patient->name,
            'patient_phone' => $this->patient->phone,
        ]);

        $this->assertFalse($result['success']);
        $this->assertSame(422, $result['status_code']);
        $this->assertStringContainsString('غير مفعلة', $result['message']);
    }

    /**
     * 8. اختبار عرض شاشة الاستشارات بدون اتصال كبوابة حجز ومواعيد راقية
     */
    public function test_telehealth_portal_renders_clean_booking_invitation_when_no_active_call(): void
    {
        Sanctum::actingAs($this->patient, [], 'patient');
        $this->actingAs($this->patient, 'patient');

        $response = $this->withSession(['active_clinic_id' => $this->clinic->id])
            ->get(route('mobile.telehealth.video-call'));

        $response->assertStatus(200);
        $response->assertSee('الاستشارات الطبية أونلاين');
        $response->assertSee('حجز موعد كشف أونلاين جديد');
        $response->assertSee('عرض كافة المواعيد والحجوزات');
        $response->assertDontSee('يرجى السماح بالوصول إلى الكاميرا');
        $response->assertDontSee('waiting-canvas');
    }

    /**
     * 9. اختبار عرض الموعد القادم في شاشة الاستشارات الأونلاين
     */
    public function test_paying_or_refunding_the_booking_updates_the_calls_payment_status(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'consultation_type' => 'video_call',
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '17:00:00',
            'end_time' => '17:20:00',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
        ]);
        $call = app(\Modules\VideoCall\Services\VideoCallBookingService::class)->createForAppointment($appointment);
        $this->assertSame('unpaid', $call->fresh()->payment_status);

        $appointment->update(['payment_status' => 'paid']);
        $this->assertSame('paid', $call->fresh()->payment_status);

        $appointment->update(['payment_status' => 'refunded']);
        $this->assertSame('refunded', $call->fresh()->payment_status);
    }

    public function test_telehealth_portal_displays_upcoming_scheduled_video_appointment(): void
    {
        Sanctum::actingAs($this->patient, [], 'patient');
        $this->actingAs($this->patient, 'patient');

        // إنشاء موعد فيديو قادم للمريض
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'consultation_type' => 'video_call',
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'status' => 'confirmed',
            'payment_status' => 'paid',
        ]);

        app(\Modules\VideoCall\Services\VideoCallBookingService::class)->createForAppointment($appointment);

        $response = $this->withSession(['active_clinic_id' => $this->clinic->id])
            ->get(route('mobile.telehealth.video-call'));

        $response->assertStatus(200);
        $response->assertSee('موعد استشارة فيديو قادم');
        $response->assertSee($appointment->booking_code);
        $response->assertSee('د. حسام الألفي');
    }
}
