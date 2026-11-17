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
            ['is_enabled' => true, 'consultation_fee' => 350.00, 'duration_minutes' => 30, 'booking_mode' => 'auto_confirm']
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
        $response->assertSee('تحميل الروشتة (Download)');
    }
}
