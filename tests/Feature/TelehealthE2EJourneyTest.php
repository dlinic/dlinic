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
use App\Services\Mobile\BookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\VideoCall\Events\VideoCallSignalingEvent;
use Modules\VideoCall\Models\ClinicVideoSetting;
use Modules\VideoCall\Models\VideoCall;
use Tests\TestCase;

class TelehealthE2EJourneyTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicWithVideo;

    protected Clinic $clinicWithoutVideo;

    protected Branch $branch;

    protected ClinicStaff $doctorStaff;

    protected Patient $patient;

    protected Feature $videoFeature;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/VideoCall/database/migrations/tenant']);

        $specialty = Specialty::create([
            'name' => 'طب الأطفال وحديثي الولادة',
            'is_active' => true,
        ]);

        // 1. عيادة مشتركة في ميزة استشارات الفيديو
        $this->clinicWithVideo = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'مجمع الأمل الطبي للأطفال',
            'doctor_name' => 'د. سارة أحمد حسن',
            'doctor_phone' => '01234567890',
            'primary_color' => '#0d9488',
            'slug' => 'elamal-pediatrics',
            'status' => 'active',
        ]);

        // 2. عيادة غير مشتركة في ميزة استشارات الفيديو
        $this->clinicWithoutVideo = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء',
            'doctor_name' => 'د. خالد عبد الرحمن',
            'doctor_phone' => '01112223334',
            'primary_color' => '#1e3a8a',
            'slug' => 'al-shifa',
            'status' => 'active',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '0225190000',
            'address' => 'شارع الثورة، مصر الجديدة، القاهرة',
            'status' => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'name' => 'طبيب',
            'slug' => 'doctor',
            'is_default' => true,
        ]);

        $this->doctorStaff = ClinicStaff::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. سارة أحمد حسن',
            'phone' => '01234567890',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'name' => 'محمد صابر',
            'phone' => '01099248764',
            'password' => bcrypt('mosaber305'),
            'gender' => 'male',
            'birth_date' => '1990-01-01',
            'is_active' => true,
        ]);

        $days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
        foreach ($days as $day) {
            Schedule::create([
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctorStaff->id,
                'day_of_week' => $day,
                'start_time' => '09:00:00',
                'end_time' => '23:00:00',
                'slot_duration' => 30,
                'is_active' => true,
            ]);
        }

        // The doctor's online hours: the same 09:00-23:00 every day, 30-minute calls.
        foreach ($days as $day) {
            \Illuminate\Support\Facades\DB::table('video_calls_schedules')->insert([
                'clinic_id' => $this->clinicWithVideo->id,
                'clinic_staff_id' => $this->doctorStaff->id,
                'day_of_week' => $day,
                'start_time' => '09:00:00',
                'end_time' => '23:00:00',
                'slot_duration' => 30,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // تفعيل الميزة للعيادة الأولى فقط
        $this->videoFeature = Feature::firstOrCreate(
            ['key' => 'video-consultations'],
            ['name' => 'استشارات الفيديو', 'price' => 100, 'price_type' => 'monthly', 'is_active' => true]
        );

        $bookingFeature = Feature::firstOrCreate(
            ['key' => 'online-booking'],
            ['name' => 'الحجز الإلكتروني المباشر', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]
        );

        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinicWithVideo->id, 'feature_id' => $this->videoFeature->id],
            ['is_enabled' => true, 'price' => 100, 'enabled_at' => now()]
        );

        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinicWithVideo->id, 'feature_id' => $bookingFeature->id],
            ['is_enabled' => true, 'price' => 0, 'enabled_at' => now()]
        );

        ClinicVideoSetting::updateOrCreate(
            ['clinic_id' => $this->clinicWithVideo->id],
            ['is_enabled' => true, 'consultation_fee' => 350.00, 'duration_minutes' => 30, 'booking_mode' => 'auto_confirm', 'change_window_days' => 0]
        );
    }

    /**
     * المسار الأول: التحقق الصارم من حارس الميزة (Feature Entitlement Gate)
     */
    public function test_feature_gate_enforcement_for_subscribed_vs_unsubscribed_clinics(): void
    {
        // العيادة المشتركة تفعل الميزة برمجياً
        $this->assertTrue($this->clinicWithVideo->hasVideoConsultationsEnabled());

        // العيادة غير المشتركة لا تفعل الميزة
        $this->assertFalse($this->clinicWithoutVideo->hasVideoConsultationsEnabled());

        // مريض العيادة غير المشتركة يدخل على صفحته الرئيسية
        $patientWithoutVideo = Patient::create([
            'clinic_id' => $this->clinicWithoutVideo->id,
            'name' => 'مريض عيادة الشفاء',
            'phone' => '01111112222',
            'password' => bcrypt('password123'),
            'gender' => 'male',
            'birth_date' => '1992-01-01',
            'is_active' => true,
        ]);

        $responseUnsub = $this->actingAs($patientWithoutVideo, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicWithoutVideo->id])
            ->get('/mobile/home?clinic_id='.$this->clinicWithoutVideo->id);
        $responseUnsub->assertOk();
        $responseUnsub->assertDontSee('استشارة فيديو أونلاين');

        // فحص الشاشة الرئيسية للعيادة المشتركة: تظهر بطاقة استشارة فيديو أونلاين
        $responseSub = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicWithVideo->id])
            ->get('/mobile/home?clinic_id='.$this->clinicWithVideo->id);
        $responseSub->assertOk();
        $responseSub->assertSee('استشارة فيديو أونلاين');
        $responseSub->assertSee('كشف أونلاين');
    }

    /**
     * المسار الثاني: معالج الحجز واختيار نوع الكشف (في العيادة vs أونلاين فيديو)
     */
    public function test_booking_wizard_allows_selecting_online_video_consultation(): void
    {
        Sanctum::actingAs($this->patient, [], 'patient');

        // دخول صفحة الحجز مع وسم visit_type=online
        $response = $this->withSession(['active_clinic_id' => $this->clinicWithVideo->id])
            ->get(route('mobile.booking', ['clinic_id' => $this->clinicWithVideo->id, 'visit_type' => 'online']));

        $response->assertOk();
        $response->assertSee('طريقة الكشف والاستشارة');
        $response->assertSee('كشف في العيادة');
        $response->assertSee('كشف أونلاين (فيديو)');
        $response->assertSee('data-type-id="video_call"', false);
        $response->assertSee('350'); // سعر استشارة الفيديو المحدد للطبيب
    }

    /**
     * المسار الثالث: تنفيذ حجز كامل لاستشارة فيديو وتوليد الغرفة والأدوار
     */
    public function test_complete_online_video_booking_journey_creates_appointment_and_video_room(): void
    {
        Sanctum::actingAs($this->patient, [], 'patient');

        $bookingService = app(BookingService::class);
        $result = $bookingService->processBooking([
            'clinic_id' => $this->clinicWithVideo->id,
            'branch_id' => $this->branch->id,
            'consultation_type' => 'video_call',
            'service_id' => 'telehealth',
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'appointment_time' => '06:00 م',
            'patient_name' => $this->patient->name,
            'patient_phone' => $this->patient->phone,
        ]);

        $this->assertTrue($result['success']);
        $this->assertNotNull($result['appointment_id']);

        // التحقق من قاعدة البيانات: نوع الكشف video_call وتوليد غرفة الاتصال
        $appointment = Appointment::find($result['appointment_id']);
        $this->assertNotNull($appointment);
        $this->assertSame('video_call', $appointment->consultation_type);

        // التحقق من إنشاء جلسة الفيديو وغرفة الاتصال المشفرة
        $videoCall = VideoCall::where('appointment_id', $appointment->id)->first();
        $this->assertNotNull($videoCall);
        $this->assertNotEmpty($videoCall->room_id);
        $this->assertSame($this->clinicWithVideo->id, $videoCall->clinic_id);
    }

    /**
     * المسار الرابع: شاشة المواعيد وبطاقة الاستشارة الأونلاين
     */
    public function test_appointments_list_displays_online_badge_and_join_cta(): void
    {
        Sanctum::actingAs($this->patient, [], 'patient');

        // حجز موعد فيديو
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'consultation_type' => 'video_call',
            'appointment_date' => Carbon::now()->format('Y-m-d'),
            'start_time' => Carbon::now()->addMinutes(10)->format('H:i:s'),
            'end_time' => Carbon::now()->addMinutes(40)->format('H:i:s'),
            'status' => 'confirmed',
            'amount' => 350.00,
        ]);

        $videoCall = VideoCall::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'appointment_id' => $appointment->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'patient_id' => $this->patient->id,
            'room_id' => 'room_e2e_'.uniqid(),
            'status' => 'scheduled',
            'call_status' => 'confirmed',
            'scheduled_start_at' => now()->addMinutes(10),
            'scheduled_end_at' => now()->addMinutes(40),
        ]);

        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicWithVideo->id])
            ->get('/mobile/appointments');

        $response->assertOk();
        $response->assertSee('كشف أونلاين');
        $response->assertSee('استشارة فيديو عن بُعد (عبر التطبيق)');
        $response->assertSee('دخول غرفة الاستشارة (فيديو)');
    }

    /**
     * المسار الخامس: شاشة فحص وتجهيز الكاميرا والمايك قبل الانضمام (Pre-Call Lobby)
     */
    public function test_pre_call_check_lobby_screen(): void
    {
        Sanctum::actingAs($this->patient, [], 'patient');

        $appointment = Appointment::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'consultation_type' => 'video_call',
            'appointment_date' => Carbon::now()->format('Y-m-d'),
            'start_time' => Carbon::now()->format('H:i:s'),
            'end_time' => Carbon::now()->addMinutes(30)->format('H:i:s'),
            'status' => 'confirmed',
            'amount' => 350.00,
        ]);

        $videoCall = VideoCall::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'appointment_id' => $appointment->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'patient_id' => $this->patient->id,
            'room_id' => 'room_precheck_'.uniqid(),
            'status' => 'scheduled',
            'call_status' => 'confirmed',
            'scheduled_start_at' => now(),
            'scheduled_end_at' => now()->addMinutes(30),
        ]);

        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicWithVideo->id])
            ->get('/mobile/telehealth/pre-call-check?appointment_id='.$appointment->id);

        $response->assertOk();
        $response->assertSee('فحص تجهيزات الاتصال');
        $response->assertSee('د. سارة أحمد حسن');
        $response->assertSee('btn-toggle-mic-preview');
        $response->assertSee('btn-toggle-cam-preview');
        $response->assertSee('دخول غرفة الاستشارة الطبية المباشرة');
    }

    /**
     * المسار السادس: دخول غرفة مكالمة الفيديو وتبادل الإشارات المشفرة (WebRTC Signaling)
     */
    public function test_video_call_room_and_p2p_signaling(): void
    {
        Event::fake([VideoCallSignalingEvent::class]);

        $appointment = Appointment::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'consultation_type' => 'video_call',
            'appointment_date' => Carbon::now()->format('Y-m-d'),
            'start_time' => Carbon::now()->subMinutes(5)->format('H:i:s'),
            'end_time' => Carbon::now()->addMinutes(25)->format('H:i:s'),
            'status' => 'confirmed',
            'amount' => 350.00,
        ]);

        $videoCall = VideoCall::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'appointment_id' => $appointment->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'patient_id' => $this->patient->id,
            'room_id' => 'room_signaling_'.uniqid(),
            'status' => 'ongoing',
            'call_status' => 'confirmed',
            'scheduled_start_at' => now()->subMinutes(5),
            'scheduled_end_at' => now()->addMinutes(25),
        ]);

        // دخول المريض للغرفة
        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicWithVideo->id])
            ->get('/mobile/telehealth/video-call?room_id='.$videoCall->room_id);

        $response->assertOk();
        $response->assertSee('د. سارة أحمد حسن');
        $response->assertSee('اتصال مشفر (P2P)');

        // إرسال إشارة WebRTC (Offer)
        Sanctum::actingAs($this->patient, ['*']);
        $signalResponse = $this->withHeaders(['X-Clinic-ID' => $this->clinicWithVideo->id])
            ->postJson('/api/v1/video-calls/'.$videoCall->id.'/signal', [
                'type' => 'offer',
                'payload' => ['sdp' => 'v=0\r\no=- 461173...'],
            ]);

        $signalResponse->assertOk()
            ->assertJsonPath('success', true);

        Event::assertDispatched(VideoCallSignalingEvent::class);
    }

    /**
     * المسار السابع: بوابة الاستشارات الطبية (Telehealth Hub) عند عدم وجود مكالمة نشطة
     */
    public function test_telehealth_portal_renders_clean_hub_without_broken_canvas(): void
    {
        // مريض بدون أي موعد فيديو نشط
        $freshPatient = Patient::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'name' => 'مريض تجريبي',
            'phone' => '01000000000',
            'password' => bcrypt('password123'),
            'gender' => 'male',
            'birth_date' => '1995-01-01',
            'is_active' => true,
        ]);

        $response = $this->actingAs($freshPatient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicWithVideo->id])
            ->get('/mobile/telehealth/video-call');

        $response->assertOk();
        // التأكد من عدم وجود رسائل الخطأ أو الكانفاس المكسور
        $response->assertDontSee('لا توجد مكالمة فيديو مرتبطة بهذا الموعد');
        $response->assertDontSee('لا يمكن تشغيل الكاميرا قبل وجود موعد فيديو مؤكد');
        // التأكد من ظهور البوابة الأنيقة مع زر حجز استشارة فيديو جديدة
        $response->assertSee('الاستشارات الطبية المرئية (فيديو)');
        $response->assertSee('حجز موعد كشف أونلاين جديد');
    }

    /**
     * المسار الثامن: دورة حياة الجلسة (بدء الكشف، إنهاؤه، والتحديث الذري لحالة الموعد)
     */
    public function test_call_session_lifecycle_from_start_to_end_and_appointment_completion(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'consultation_type' => 'video_call',
            'appointment_date' => Carbon::now()->format('Y-m-d'),
            'start_time' => Carbon::now()->subMinutes(2)->format('H:i:s'),
            'end_time' => Carbon::now()->addMinutes(28)->format('H:i:s'),
            'status' => 'confirmed',
            'amount' => 350.00,
        ]);

        $videoCall = VideoCall::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'appointment_id' => $appointment->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'patient_id' => $this->patient->id,
            'room_id' => 'room_lifecycle_'.uniqid(),
            'status' => 'scheduled',
            'call_status' => 'confirmed',
            'scheduled_start_at' => now()->subMinutes(2),
            'scheduled_end_at' => now()->addMinutes(28),
        ]);

        // 1. بدء جلسة المكالمة من قبل الطبيب
        Sanctum::actingAs($this->doctorStaff, ['*']);
        $startResponse = $this->withHeaders(['X-Clinic-ID' => $this->clinicWithVideo->id])
            ->postJson('/api/v1/video-calls/'.$videoCall->id.'/start');

        $startResponse->assertOk()
            ->assertJsonPath('success', true);

        $videoCall->refresh();
        $this->assertSame('ongoing', $videoCall->status);
        $this->assertNotNull($videoCall->started_at);

        // 2. إنهاء جلسة المكالمة
        $endResponse = $this->withHeaders(['X-Clinic-ID' => $this->clinicWithVideo->id])
            ->postJson('/api/v1/video-calls/'.$videoCall->id.'/end');

        $endResponse->assertOk()
            ->assertJsonPath('success', true);

        $videoCall->refresh();
        $appointment->refresh();

        // التحقق من الانتقال الذري للحالة إلى مكتمل
        $this->assertSame('ended', $videoCall->status);
        $this->assertSame('completed', $videoCall->call_status);
        $this->assertNotNull($videoCall->ended_at);
        $this->assertSame('completed', $appointment->status);
    }

    /**
     * المسار التاسع: قيام الطبيب بإصدار روشتة وتوصية طبية إلكترونية فور انتهاء المكالمة
     */
    public function test_doctor_issues_prescription_linked_to_video_consultation(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'consultation_type' => 'video_call',
            'appointment_date' => Carbon::now()->format('Y-m-d'),
            'start_time' => Carbon::now()->subMinutes(10)->format('H:i:s'),
            'end_time' => Carbon::now()->addMinutes(20)->format('H:i:s'),
            'status' => 'confirmed',
            'amount' => 350.00,
        ]);

        $videoCall = VideoCall::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'appointment_id' => $appointment->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'patient_id' => $this->patient->id,
            'room_id' => 'room_rx_'.uniqid(),
            'status' => 'ongoing',
            'call_status' => 'confirmed',
            'scheduled_start_at' => now()->subMinutes(10),
            'scheduled_end_at' => now()->addMinutes(20),
        ]);

        $response = $this->actingAs($this->doctorStaff, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicWithVideo->id,
                'active_doctor_id' => $this->doctorStaff->id,
            ])
            ->postJson(route('mobile.doctor-admin.video-calls.prescription', ['id' => $videoCall->id]), [
                'title' => 'التهاب حاد في الحلق والشعب الهوائية',
                'recommendations' => 'شرب السوائل الدافئة والراحة التامة لمدة 3 أيام مع فحص الحرارة يومياً.',
                'medications' => [
                    [
                        'name' => 'أوجمنتين 1 جم',
                        'dose' => 'قرص كل 12 ساعة بعد الأكل',
                        'instructions' => 'لمدة 7 أيام متواصلة',
                    ],
                    [
                        'name' => 'بنادول إكسترا',
                        'dose' => 'قرص عند اللزوم (أقصى جرعة 6 أقراص يومياً)',
                        'instructions' => 'لتسكين الألم وخفض الحرارة',
                    ],
                ],
                'is_refillable' => false,
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        // التحقق من إنشاء الروشتة وربطها بالمكالمة والموعد
        $this->assertDatabaseHas('prescriptions', [
            'clinic_id' => $this->clinicWithVideo->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctorStaff->id,
            'video_call_id' => $videoCall->id,
            'appointment_id' => $appointment->id,
            'title' => 'التهاب حاد في الحلق والشعب الهوائية',
        ]);

        $videoCall->refresh();
        $this->assertSame('completed', $videoCall->call_status);
    }

    /**
     * المسار العاشر: استعراض المريض للروشتة الإلكترونية والأدوية في أرشيف الروشتات
     */
    public function test_patient_views_post_call_prescription_in_prescriptions_archive(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'consultation_type' => 'video_call',
            'appointment_date' => Carbon::now()->format('Y-m-d'),
            'start_time' => Carbon::now()->format('H:i:s'),
            'end_time' => Carbon::now()->addMinutes(30)->format('H:i:s'),
            'status' => 'completed',
            'amount' => 350.00,
        ]);

        $videoCall = VideoCall::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'appointment_id' => $appointment->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'patient_id' => $this->patient->id,
            'room_id' => 'room_archive_'.uniqid(),
            'status' => 'ended',
            'call_status' => 'completed',
        ]);

        \Modules\Patient\Models\Prescription::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctorStaff->id,
            'appointment_id' => $appointment->id,
            'video_call_id' => $videoCall->id,
            'title' => 'متابعة ما بعد استشارة الفيديو',
            'prescription_date' => now()->toDateString(),
            'notes' => json_encode([
                'recommendations' => 'متابعة قياس ضغط الدم يومياً',
                'medications' => [
                    [
                        'name' => 'كونكور 5 مجم',
                        'dose' => 'قرص صباحاً على الريق',
                        'instructions' => 'يومياً بانتظام',
                    ],
                ],
                'source' => 'telehealth_video_call',
            ], JSON_UNESCAPED_UNICODE),
            'file_name' => 'prescription.pdf',
            'file_path' => 'prescriptions/test.pdf',
            'is_refillable' => false,
        ]);

        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicWithVideo->id])
            ->get(route('mobile.profile.prescriptions'));

        $response->assertOk();
        $response->assertSee('متابعة ما بعد استشارة الفيديو');
        $response->assertSee('د. سارة أحمد حسن');
        $response->assertSee('تحميل الروشتة');
    }

    /** Online hours that differ from the in-person hours: tomorrow 21:00-22:00, 15-minute calls; the clinic itself opens 09:00-12:00. */
    private function onlyEveningOnlineHoursTomorrow(): Carbon
    {
        $day = Carbon::tomorrow();
        $dayName = strtolower($day->format('l'));
        Schedule::query()->delete();
        Schedule::create([
            'branch_id' => $this->branch->id, 'clinic_staff_id' => $this->doctorStaff->id, 'day_of_week' => $dayName,
            'start_time' => '09:00:00', 'end_time' => '12:00:00', 'slot_duration' => 30, 'is_active' => true,
        ]);
        \Illuminate\Support\Facades\DB::table('video_calls_schedules')->delete();
        \Illuminate\Support\Facades\DB::table('video_calls_schedules')->insert([
            'clinic_id' => $this->clinicWithVideo->id, 'clinic_staff_id' => $this->doctorStaff->id, 'day_of_week' => $dayName,
            'start_time' => '21:00:00', 'end_time' => '22:00:00', 'slot_duration' => 15, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $day;
    }

    private function bookOnline(Carbon $day, string $time, array $extra = []): array
    {
        return app(\Modules\Appointment\Services\AppointmentService::class)->bookAppointment(array_merge([
            'clinic_id' => $this->clinicWithVideo->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'appointment_date' => $day->format('Y-m-d'),
            'start_time' => $time,
            'consultation_type' => 'video_call',
        ], $extra), $this->patient);
    }

    public function test_online_booking_follows_the_online_hours_not_the_clinic_hours(): void
    {
        $day = $this->onlyEveningOnlineHoursTomorrow();
        Sanctum::actingAs($this->patient, [], 'patient');

        $offered = app(BookingService::class)->getTimeSlots($day->format('Y-m-d'), $this->branch->id, $this->doctorStaff->id, 'video_call');
        $this->assertContains('21:15', array_column($offered['evening'], 'value'));

        $result = $this->bookOnline($day, '21:15');
        $this->assertTrue($result['success'], (string) ($result['message'] ?? ''));
        $appointment = Appointment::find($result['data']['id'] ?? $result['data']->id);
        $this->assertSame('21:30:00', (string) $appointment->end_time, 'one online slot is 15 minutes');

        $outside = $this->bookOnline($day, '10:00');
        $this->assertFalse($outside['success'], 'clinic hours are not online hours');
        $offGrid = $this->bookOnline($day, '21:20');
        $this->assertFalse($offGrid['success'], 'only the offered times');
    }

    public function test_online_booking_waiting_for_payment_is_priced_at_the_online_fee(): void
    {
        $day = $this->onlyEveningOnlineHoursTomorrow();
        $result = $this->bookOnline($day, '21:30', ['payment_method' => 'not_chosen']);
        $this->assertTrue($result['success'], (string) ($result['message'] ?? ''));
        $appointment = Appointment::find($result['data']['id'] ?? $result['data']->id);

        $this->assertSame(350.0, app(\Modules\Appointment\Services\AppointmentService::class)->bookingPrice($appointment));
    }

    public function test_online_booking_has_no_service_and_is_charged_the_online_fee(): void
    {
        $day = $this->onlyEveningOnlineHoursTomorrow();
        $service = \Modules\Appointment\Models\Service::create([
            'clinic_id' => $this->clinicWithVideo->id,
            'branch_id' => $this->branch->id,
            'title' => 'كشف قلب',
            'price' => 500,
            'is_active' => true,
        ]);

        // Even if a service is sent, an online consultation is one consultation at the online fee.
        $result = $this->bookOnline($day, '21:30', ['payment_method' => 'not_chosen', 'service_id' => $service->id]);
        $this->assertTrue($result['success'], (string) ($result['message'] ?? ''));
        $appointment = Appointment::find($result['data']['id'] ?? $result['data']->id);

        $this->assertNull($appointment->service_id);
        $this->assertSame(350.0, app(\Modules\Appointment\Services\AppointmentService::class)->bookingPrice($appointment));
    }

    public function test_cancelled_online_booking_ends_its_call_and_frees_the_time(): void
    {
        $day = $this->onlyEveningOnlineHoursTomorrow();
        $first = $this->bookOnline($day, '21:15');
        $id = $first['data']['id'] ?? $first['data']->id;
        $this->assertSame('confirmed', VideoCall::where('appointment_id', $id)->value('call_status'));

        $cancel = app(\Modules\Appointment\Services\AppointmentService::class)->cancelAppointment($id, $this->patient, 'test');
        $this->assertTrue($cancel['success'], (string) ($cancel['message'] ?? ''));
        $this->assertSame('cancelled', VideoCall::where('appointment_id', $id)->value('call_status'));

        $this->assertTrue($this->bookOnline($day, '21:15')['success'], 'the time is free again');
    }

    public function test_rescheduled_online_booking_moves_its_call(): void
    {
        $day = $this->onlyEveningOnlineHoursTomorrow();
        $first = $this->bookOnline($day, '21:00');
        $id = $first['data']['id'] ?? $first['data']->id;

        $moved = app(\Modules\Appointment\Services\AppointmentService::class)->rescheduleAppointment($id, [
            'appointment_date' => $day->format('Y-m-d'),
            'start_time' => '21:45',
        ], $this->patient);
        $this->assertTrue($moved['success'], (string) ($moved['message'] ?? ''));

        $call = VideoCall::where('appointment_id', $id)->first();
        $this->assertSame('21:45:00', (string) $call->start_time);
        $this->assertSame('22:00:00', (string) $call->end_time);
    }

    public function test_phone_online_booking_request_creates_the_call_at_the_online_price(): void
    {
        $day = $this->onlyEveningOnlineHoursTomorrow();
        $token = $this->patient->createToken('token', ['guard:patient', 'clinic:'.$this->clinicWithVideo->id])->plainTextToken;

        // What the booking screen sends: no doctor id, payment chosen on the next screen.
        $response = $this->withHeader('Authorization', 'Bearer '.$token)->withHeader('X-Clinic-ID', (string) $this->clinicWithVideo->id)->postJson('/api/v1/appointments', [
            'branch_id' => $this->branch->id,
            'appointment_date' => $day->format('Y-m-d'),
            'start_time' => '21:45',
            'service_id' => null,
            'consultation_type' => 'video_call',
            'payment_method' => 'not_chosen',
        ]);
        $response->assertSuccessful();

        $appointment = Appointment::where('patient_id', $this->patient->id)->latest('id')->firstOrFail();
        $this->assertSame('22:00:00', (string) $appointment->end_time);
        $this->assertSame((int) $this->doctorStaff->id, (int) $appointment->clinic_staff_id);
        $this->assertNotNull(VideoCall::where('appointment_id', $appointment->id)->value('room_id'));
        $this->assertSame(350.0, app(\Modules\Appointment\Services\AppointmentService::class)->bookingPrice($appointment));
    }

    private function saveOnlineWeek(array $schedules): \Illuminate\Testing\TestResponse
    {
        $token = $this->doctorStaff->createToken('t', ['guard:clinic_staff', 'clinic:'.$this->clinicWithVideo->id])->plainTextToken;

        return $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Clinic-ID', (string) $this->clinicWithVideo->id)
            ->postJson('/api/v1/video-calls/schedules', ['replace_week' => true, 'schedules' => $schedules]);
    }

    public function test_doctor_replaces_the_online_week_without_touching_branch_hours(): void
    {
        $branchRows = Schedule::count();

        $this->saveOnlineWeek([
            ['day_of_week' => 'saturday', 'start_time' => '10:00', 'end_time' => '12:00', 'slot_duration' => 20],
            ['day_of_week' => 'saturday', 'start_time' => '20:00', 'end_time' => '22:00', 'slot_duration' => 20],
        ])->assertOk()->assertJsonPath('success', true);

        $rows = \Illuminate\Support\Facades\DB::table('video_calls_schedules')->where('clinic_id', $this->clinicWithVideo->id)->orderBy('start_time')->get();
        $this->assertCount(2, $rows, 'every other day is closed');
        $this->assertSame(['10:00:00', '20:00:00'], $rows->pluck('start_time')->map(fn ($t) => (string) $t)->all());
        $this->assertSame($branchRows, Schedule::count(), 'branch hours are separate');

        $this->saveOnlineWeek([
            ['day_of_week' => 'sunday', 'start_time' => '10:00', 'end_time' => '12:00'],
            ['day_of_week' => 'sunday', 'start_time' => '11:00', 'end_time' => '13:00'],
        ])->assertStatus(422);
    }

    public function test_online_day_with_an_upcoming_online_booking_cannot_be_closed(): void
    {
        $day = $this->onlyEveningOnlineHoursTomorrow();
        $this->assertTrue($this->bookOnline($day, '21:00')['success']);

        $this->saveOnlineWeek([])->assertStatus(422);
        $this->assertSame(1, \Illuminate\Support\Facades\DB::table('video_calls_schedules')->count());
    }

    public function test_online_booking_follows_the_online_confirmation_mode(): void
    {
        $day = $this->onlyEveningOnlineHoursTomorrow();
        \App\Models\ClinicAppointmentSetting::updateOrCreate(['clinic_id' => $this->clinicWithVideo->id], ['requires_approval' => false]);
        ClinicVideoSetting::where('clinic_id', $this->clinicWithVideo->id)->update(['booking_mode' => 'require_approval', 'payment_window_hours' => 5]);

        $result = $this->bookOnline($day, '21:00', ['payment_method' => 'not_chosen']);
        $this->assertTrue($result['success'], (string) ($result['message'] ?? ''));
        $appointment = Appointment::find($result['data']['id'] ?? $result['data']->id);
        $this->assertSame('pending', $appointment->status);
        $this->assertNull($appointment->payment_deadline_at, 'waits for the clinic first');

        $approved = app(\Modules\Appointment\Services\AppointmentService::class)->confirmAppointment($appointment->id, $this->doctorStaff);
        $this->assertTrue($approved['success'], (string) ($approved['message'] ?? ''));
        $deadline = $appointment->fresh()->payment_deadline_at;
        $this->assertTrue($deadline->between(now()->addHours(5)->subMinute(), now()->addHours(5)->addMinute()), 'online payment window');
    }

    public function test_schedules_page_shows_the_online_hours_apart_from_the_branches(): void
    {
        $this->onlyEveningOnlineHoursTomorrow();
        $this->actingAs(\Modules\Clinic\Models\ClinicStaff::withoutGlobalScopes()->findOrFail($this->doctorStaff->id), 'staff');

        $page = $this->withHeader('X-Clinic-ID', (string) $this->clinicWithVideo->id)->get('/mobile/doctor-admin/schedules');
        $page->assertOk();
        $page->assertSee('مواعيد الاستشارات الأونلاين');
        $html = html_entity_decode($page->getContent());
        $this->assertStringContainsString('"start_time":"21:00","end_time":"22:00","slot_duration":15', $html);
    }

    public function test_online_consultation_has_no_deposit_and_no_follow_up_price(): void
    {
        $day = $this->onlyEveningOnlineHoursTomorrow();
        // In-person rules: a 100 deposit, and a 50 follow-up price after a recent visit.
        \App\Models\ClinicAppointmentSetting::updateOrCreate(['clinic_id' => $this->clinicWithVideo->id], [
            'deposit_type' => 'fixed', 'deposit_amount' => 100, 'followup_fee' => 50, 'followup_window_days' => 14,
        ]);
        Appointment::create([
            'clinic_id' => $this->clinicWithVideo->id, 'branch_id' => $this->branch->id, 'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctorStaff->id, 'appointment_date' => Carbon::yesterday()->format('Y-m-d'),
            'start_time' => '10:00:00', 'end_time' => '10:30:00', 'status' => 'completed', 'consultation_type' => 'in_clinic',
        ]);
        $result = $this->bookOnline($day, '21:00', ['payment_method' => 'not_chosen', 'is_followup' => true]);
        $this->assertTrue($result['success'], (string) ($result['message'] ?? ''));
        $appointment = Appointment::find($result['data']['id'] ?? $result['data']->id);

        $this->assertFalse((bool) $appointment->is_followup);
        $this->assertNull($appointment->deposit_amount);
        $this->assertSame(350.0, app(\Modules\Appointment\Services\AppointmentService::class)->bookingPrice($appointment));

        Sanctum::actingAs($this->patient, [], 'patient');
        $payment = app(\App\Services\Mobile\BookingFlowService::class)->getBookingPaymentData($this->clinicWithVideo->id, null, $appointment->id);
        $this->assertSame(350, $payment['pricing']['consultation_fee'] ?? null);
        $this->assertNull($payment['pricing']['online_deposit'] ?? null);
    }

    public function test_online_length_comes_from_the_online_settings(): void
    {
        $day = $this->onlyEveningOnlineHoursTomorrow(); // a 15-minute row, saved directly
        $setting = ClinicVideoSetting::where('clinic_id', $this->clinicWithVideo->id)->first();

        $setting->update(['duration_minutes' => 20]);
        $this->assertSame([20], \Illuminate\Support\Facades\DB::table('video_calls_schedules')->pluck('slot_duration')->map(fn ($v) => (int) $v)->unique()->values()->all());

        $result = $this->bookOnline($day, '21:20');
        $this->assertTrue($result['success'], (string) ($result['message'] ?? ''));
        $this->assertSame('21:40:00', (string) Appointment::find($result['data']['id'] ?? $result['data']->id)->end_time);

        // Saving the online week takes the settings length, whatever the page sent.
        $this->saveOnlineWeek([
            ['day_of_week' => strtolower($day->format('l')), 'start_time' => '21:00', 'end_time' => '22:00', 'slot_duration' => 45],
        ])->assertOk();
        $this->assertSame(20, (int) \Illuminate\Support\Facades\DB::table('video_calls_schedules')->value('slot_duration'));
    }

    public function test_online_bookings_stay_out_of_the_clinic_queue_reception_and_capacity(): void
    {
        $day = $this->onlyEveningOnlineHoursTomorrow();
        $dayName = strtolower($day->format('l'));
        // In-person: a capacity shift 21:00-22:00 for 1 patient, so it overlaps the online hours.
        Schedule::query()->delete();
        Schedule::create([
            'branch_id' => $this->branch->id, 'clinic_staff_id' => $this->doctorStaff->id, 'day_of_week' => $dayName,
            'start_time' => '21:00:00', 'end_time' => '22:00:00', 'slot_duration' => 30, 'capacity' => 1, 'is_active' => true,
        ]);
        \App\Models\ClinicAppointmentSetting::updateOrCreate(['clinic_id' => $this->clinicWithVideo->id], ['is_time_slot_enabled' => false]);

        $online = $this->bookOnline($day, '21:00');
        $this->assertTrue($online['success'], (string) ($online['message'] ?? ''));
        $onlineAppointment = Appointment::find($online['data']['id'] ?? $online['data']->id);
        $this->assertNull($onlineAppointment->fresh()->queue_number, 'no clinic queue number');

        // The in-person shift still has its one place.
        $slots = app(\Modules\Appointment\Services\SlotGenerationService::class)
            ->generateSlots($this->branch->id, $this->doctorStaff->id, $day->format('Y-m-d'));
        $shifts = $slots['data']['shifts'] ?? $slots['shifts'] ?? [];
        $this->assertSame(1, $shifts[0]['remaining_capacity'] ?? null, 'capacity counts in-person visits only');

        $inPerson = app(\Modules\Appointment\Services\AppointmentService::class)->bookAppointment([
            'clinic_id' => $this->clinicWithVideo->id, 'branch_id' => $this->branch->id, 'clinic_staff_id' => $this->doctorStaff->id,
            'patient_id' => $this->patient->id, 'appointment_date' => $day->format('Y-m-d'), 'start_time' => '21:00', 'consultation_type' => 'in_clinic',
        ], \Modules\Clinic\Models\ClinicStaff::find($this->doctorStaff->id));
        $this->assertTrue($inPerson['success'], (string) ($inPerson['message'] ?? ''));
        $inPersonId = $inPerson['data']['id'] ?? $inPerson['data']->id;
        $this->assertSame(1, (int) Appointment::find($inPersonId)->queue_number);

        // Reception queue for that day: only the in-person visit.
        $queue = app(\Modules\Appointment\Services\QueueService::class)
            ->getStaffQueue(\Modules\Clinic\Models\ClinicStaff::find($this->doctorStaff->id), ['date' => $day->format('Y-m-d')]);
        $this->assertSame([(int) $inPersonId], array_map('intval', array_column($queue['data'], 'id')));

        // Reception cannot check the online patient in.
        $checkIn = app(\Modules\Appointment\Services\QueueService::class)
            ->checkInPatient(\Modules\Clinic\Models\ClinicStaff::find($this->doctorStaff->id), $onlineAppointment->id);
        $this->assertFalse($checkIn['success']);
    }

    private function onlineService(): \Modules\Appointment\Services\AppointmentService
    {
        return app(\Modules\Appointment\Services\AppointmentService::class);
    }

    /** An approved online booking, held for the patient's payment (as the app books it). */
    private function approvedOnlineBooking(Carbon $day, string $time): Appointment
    {
        ClinicVideoSetting::where('clinic_id', $this->clinicWithVideo->id)->update(['booking_mode' => 'require_approval']);
        $result = $this->bookOnline($day, $time, ['payment_method' => 'not_chosen']);
        $this->assertTrue($result['success'], (string) ($result['message'] ?? ''));
        $appointment = Appointment::find($result['data']['id'] ?? $result['data']->id);
        $this->assertSame('awaiting_approval', $this->onlineService()->pendingStage($appointment));

        $approved = $this->onlineService()->confirmAppointment($appointment->id, \Modules\Clinic\Models\ClinicStaff::find($this->doctorStaff->id));
        $this->assertTrue($approved['success'], (string) ($approved['message'] ?? ''));
        $appointment->refresh();
        $this->assertSame('awaiting_payment', $this->onlineService()->pendingStage($appointment));

        return $appointment;
    }

    private function choosePayment(Appointment $appointment, string $method): \Illuminate\Testing\TestResponse
    {
        $this->mock(\Modules\Payment\Services\PaymentManager::class, fn ($mock) => $mock
            ->shouldReceive('getAvailablePaymentMethods')->andReturn([['id' => 'cash'], ['id' => 'card'], ['id' => 'wallet']]));

        return $this->actingAs($this->patient, 'patient')->postJson('/mobile/booking/payment/confirm', [
            'appointment_id' => $appointment->id,
            'payment_method' => $method,
        ]);
    }

    public function test_choosing_card_for_an_online_consultation_charges_the_online_fee_not_zero(): void
    {
        $appointment = $this->approvedOnlineBooking($this->onlyEveningOnlineHoursTomorrow(), '21:15');

        $this->choosePayment($appointment, 'paymob_card')->assertOk()->assertJsonPath('total', 350);
        $appointment->refresh();
        $this->assertSame('pending', $appointment->status, 'not confirmed before paying');
        $this->assertNotSame('paid', $appointment->payment_status);
    }

    public function test_online_consultation_paid_by_transfer_waits_for_the_clinic_to_confirm_the_money(): void
    {
        $appointment = $this->approvedOnlineBooking($this->onlyEveningOnlineHoursTomorrow(), '21:15');

        $this->choosePayment($appointment, 'cash')->assertOk();
        $appointment->refresh();
        $this->assertSame('pending', $appointment->status);
        $this->assertNull($appointment->payment_deadline_at, 'held, not auto-cancelled');
        $this->assertSame('awaiting_transfer', $this->onlineService()->pendingStage($appointment));

        $received = $this->onlineService()->confirmAppointment($appointment->id, \Modules\Clinic\Models\ClinicStaff::find($this->doctorStaff->id));
        $this->assertTrue($received['success'], (string) ($received['message'] ?? ''));
        $appointment->refresh();
        $this->assertSame('confirmed', $appointment->status);
        $this->assertSame('paid', $appointment->payment_status);
        $this->assertSame(350.0, (float) $appointment->paid_amount);
        $this->assertSame('confirmed', VideoCall::where('appointment_id', $appointment->id)->value('call_status'));
    }

    public function test_join_button_opens_one_hour_before_the_online_consultation(): void
    {
        $day = $this->onlyEveningOnlineHoursTomorrow();
        $appointment = Appointment::find($this->bookOnline($day, '21:15')['data']['id']);
        $this->assertSame($day->format('Y-m-d').' 20:15', $this->onlineService()->videoRoomOpensAt($appointment)->format('Y-m-d H:i'));

        $card = fn () => view('components.mobile.appointments.upcoming-card', ['apt' => [
            'id' => $appointment->id, 'status_key' => 'confirmed', 'consultation_type' => 'video_call',
            'video_call' => ['is_video_call' => true, 'room_id' => 'r1', 'status' => 'scheduled',
                'room_opens_at' => $this->onlineService()->videoRoomOpensAt($appointment)->toIso8601String()],
        ]])->render();
        Carbon::setTestNow($day->copy()->setTime(9, 0));
        $this->assertStringNotContainsString(__('mobile.appointments.enter_video_room'), $card());
        Carbon::setTestNow($day->copy()->setTime(20, 20));
        $this->assertStringContainsString(__('mobile.appointments.enter_video_room'), $card());
        Carbon::setTestNow();
    }

    public function test_online_reminders_go_the_day_before_and_that_morning(): void
    {
        $day = $this->onlyEveningOnlineHoursTomorrow();
        $appointment = Appointment::find($this->bookOnline($day, '21:15')['data']['id']);

        Carbon::setTestNow(Carbon::today()->setTime(10, 0));
        $this->assertSame(1, $this->onlineService()->sendUpcomingAppointmentReminders()['reminders_24h_sent']);

        Carbon::setTestNow($day->copy()->setTime(7, 0));
        $this->assertSame(0, $this->onlineService()->sendUpcomingAppointmentReminders()['reminders_2h_sent'], 'not before 8 am');
        Carbon::setTestNow($day->copy()->setTime(8, 5));
        $this->assertSame(1, $this->onlineService()->sendUpcomingAppointmentReminders()['reminders_2h_sent'], 'the morning reminder');
        Carbon::setTestNow($day->copy()->setTime(19, 30));
        $this->assertSame(0, $this->onlineService()->sendUpcomingAppointmentReminders()['reminders_2h_sent'], 'only once');
        Carbon::setTestNow();
        $this->assertNotNull($appointment->fresh()->attendance_reminder_2h_sent_at);
    }

    public function test_patient_may_move_or_cancel_an_online_consultation_only_within_the_clinic_days(): void
    {
        ClinicVideoSetting::where('clinic_id', $this->clinicWithVideo->id)->update(['change_window_days' => 2]);
        $day = $this->onlyEveningOnlineHoursTomorrow();
        $id = $this->bookOnline($day, '21:00')['data']['id'];

        $moved = $this->onlineService()->rescheduleAppointment($id, ['appointment_date' => $day->format('Y-m-d'), 'start_time' => '21:45'], $this->patient);
        $this->assertFalse($moved['success'], 'less than 2 days before');
        $this->assertFalse($this->onlineService()->cancelAppointment($id, $this->patient, 'test')['success']);
        $this->assertSame('confirmed', Appointment::find($id)->status);

        // The clinic can still move it.
        $byClinic = $this->onlineService()->rescheduleAppointment($id, ['appointment_date' => $day->format('Y-m-d'), 'start_time' => '21:45'], \Modules\Clinic\Models\ClinicStaff::find($this->doctorStaff->id));
        $this->assertTrue($byClinic['success'], (string) ($byClinic['message'] ?? ''));

        ClinicVideoSetting::where('clinic_id', $this->clinicWithVideo->id)->update(['change_window_days' => 1]);
        Carbon::setTestNow(Carbon::today()->setTime(9, 0));
        $this->assertTrue($this->onlineService()->patientCancellationIsWithinRefundWindow(Appointment::find($id)), 'cancelling in time is refunded');
        $cancel = $this->onlineService()->cancelAppointment($id, $this->patient, 'test');
        Carbon::setTestNow();
        $this->assertTrue($cancel['success'], (string) ($cancel['message'] ?? ''));
        $this->assertTrue($this->bookOnline($day, '21:45')['success'], 'the time is free again');
    }

    public function test_call_room_knows_when_the_consultation_ends_and_what_happens_then(): void
    {
        ClinicVideoSetting::where('clinic_id', $this->clinicWithVideo->id)->update(['on_time_up' => 'end']);
        $day = $this->onlyEveningOnlineHoursTomorrow();
        $appointment = Appointment::find($this->bookOnline($day, '21:15')['data']['id']);
        $call = VideoCall::where('appointment_id', $appointment->id)->firstOrFail();
        Carbon::setTestNow($day->copy()->setTime(20, 30)); // in the room's open hour

        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicWithVideo->id])
            ->get('/mobile/telehealth/video-call?room_id='.$call->room_id);
        $response->assertOk();
        $data = $response->viewData('data');
        $this->assertSame('end', $data['on_time_up'] ?? null);
        $this->assertSame($day->format('Y-m-d').' 21:30', Carbon::parse($data['scheduled_end_at'])->format('Y-m-d H:i'));
        Carbon::setTestNow();
    }

    private function roomData(VideoCall $call, Carbon $at): array
    {
        Carbon::setTestNow($at);
        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinicWithVideo->id])
            ->get('/mobile/telehealth/video-call?room_id='.$call->room_id);
        Carbon::setTestNow();
        $response->assertOk();

        return $response->viewData('data');
    }

    public function test_call_runs_over_by_the_set_minutes_only_when_no_booking_follows(): void
    {
        ClinicVideoSetting::where('clinic_id', $this->clinicWithVideo->id)->update(['on_time_up' => 'continue', 'extension_minutes' => 7]);
        $day = $this->onlyEveningOnlineHoursTomorrow();
        $first = Appointment::find($this->bookOnline($day, '21:00')['data']['id']);
        $call = VideoCall::where('appointment_id', $first->id)->firstOrFail();

        $data = $this->roomData($call, $day->copy()->setTime(20, 50));
        $this->assertSame('continue', $data['on_time_up']);
        $this->assertSame(7, $data['extension_minutes']);
        $this->assertFalse($data['next_booking_follows']);

        // Someone books the next slot: the call closes on time.
        $this->assertTrue($this->bookOnline($day, '21:15')['success']);
        $data = $this->roomData($call, $day->copy()->setTime(20, 50));
        $this->assertSame('end', $data['on_time_up']);
        $this->assertSame(0, $data['extension_minutes']);
        $this->assertTrue($data['next_booking_follows']);
    }

    public function test_patient_move_waits_for_the_clinic_when_online_bookings_need_approval(): void
    {
        ClinicVideoSetting::where('clinic_id', $this->clinicWithVideo->id)->update(['booking_mode' => 'require_approval']);
        $day = $this->onlyEveningOnlineHoursTomorrow();
        $staff = \Modules\Clinic\Models\ClinicStaff::find($this->doctorStaff->id);
        $booked = $this->bookOnline($day, '21:00', ['payment_method' => 'not_chosen']);
        $id = $booked['data']['id'];
        Appointment::whereKey($id)->update(['status' => 'confirmed', 'payment_status' => 'paid', 'payment_method' => 'card', 'paid_amount' => 350]);
        VideoCall::where('appointment_id', $id)->update(['call_status' => 'confirmed']);

        // Move, then the clinic approves.
        $moved = $this->onlineService()->rescheduleAppointment($id, ['appointment_date' => $day->format('Y-m-d'), 'start_time' => '21:30'], $this->patient);
        $this->assertTrue($moved['success'], (string) ($moved['message'] ?? ''));
        $appointment = Appointment::find($id);
        $this->assertSame('pending', $appointment->status);
        $this->assertSame('awaiting_move', $this->onlineService()->pendingStage($appointment));
        $this->assertSame('21:30:00', (string) $appointment->start_time);
        $this->assertSame('pending_approval', VideoCall::where('appointment_id', $id)->value('call_status'));
        $this->assertTrue($this->onlineService()->confirmAppointment($id, $staff)['success']);
        $appointment->refresh();
        $this->assertSame('rescheduled', $appointment->status);
        $this->assertNull($appointment->reschedule_requested_at);
        $this->assertSame('paid', $appointment->payment_status, 'still paid, not treated as a transfer or a new booking');
        $this->assertSame('confirmed', VideoCall::where('appointment_id', $id)->value('call_status'));

        // Move again, the clinic declines: back to the old time.
        Appointment::whereKey($id)->update(['status' => 'confirmed']);
        $this->assertTrue($this->onlineService()->rescheduleAppointment($id, ['appointment_date' => $day->format('Y-m-d'), 'start_time' => '21:45'], $this->patient)['success']);
        $declined = $this->onlineService()->rejectAppointment($id, $staff, 'busy');
        $this->assertTrue($declined['success'], (string) ($declined['message'] ?? ''));
        $appointment->refresh();
        $this->assertSame('confirmed', $appointment->status);
        $this->assertSame('21:30:00', (string) $appointment->start_time);
        $this->assertSame('21:30:00', (string) VideoCall::where('appointment_id', $id)->value('start_time'));
        $this->assertTrue($this->bookOnline($day, '21:45')['success'], 'the asked-for time is free again');
    }

    public function test_patient_move_is_direct_when_online_bookings_confirm_right_away(): void
    {
        $day = $this->onlyEveningOnlineHoursTomorrow();
        $id = $this->bookOnline($day, '21:00')['data']['id'];
        $moved = $this->onlineService()->rescheduleAppointment($id, ['appointment_date' => $day->format('Y-m-d'), 'start_time' => '21:30'], $this->patient);
        $this->assertTrue($moved['success']);
        $this->assertSame('rescheduled', Appointment::find($id)->status);
    }
}
