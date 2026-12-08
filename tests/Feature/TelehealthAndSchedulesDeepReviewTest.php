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
use App\Services\Booking\AppointmentService;
use App\Services\Mobile\BookingService;
use App\Services\Schedule\SlotGenerationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\VideoCall\Models\ClinicVideoSetting;
use Modules\VideoCall\Models\VideoCall;
use Modules\VideoCall\Models\VideoCallSchedule;
use Modules\VideoCall\Services\VideoCallScheduleService;
use Tests\TestCase;

class TelehealthAndSchedulesDeepReviewTest extends TestCase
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

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/VideoCall/database/migrations/tenant']);

        $specialty = Specialty::create([
            'name' => 'طب الأطفال والجراحة العامة',
            'is_active' => true,
        ]);

        $this->clinicA = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء التخصصية',
            'doctor_name' => 'د. حسام الدين',
            'doctor_phone' => '01011110001',
            'primary_color' => '#0d9488',
            'slug' => 'shifa-clinic',
            'status' => 'active',
        ]);

        $this->clinicB = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة النور التخصصية',
            'doctor_name' => 'د. طارق محمود',
            'doctor_phone' => '01011110002',
            'primary_color' => '#1e3a8a',
            'slug' => 'nour-clinic',
            'status' => 'active',
        ]);

        $this->branchA = Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'فرع المهندسين',
            'phone' => '0233445566',
            'address' => 'شارع جامعة الدول',
            'status' => 'active',
        ]);

        $this->branchB = Branch::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'فرع مدينة نصر',
            'phone' => '0222334455',
            'address' => 'شارع عباس العقاد',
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
            'name' => 'د. حسام الدين',
            'phone' => '01011110001',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->doctorB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'role_id' => $roleDoctorB->id,
            'name' => 'د. طارق محمود',
            'phone' => '01011110002',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patientA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'مريض أ',
            'phone' => '01099991111',
            'password' => bcrypt('password123'),
            'gender' => 'male',
            'birth_date' => '1992-05-10',
            'is_active' => true,
        ]);

        $this->patientB = Patient::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'مريض ب',
            'phone' => '01099992222',
            'password' => bcrypt('password123'),
            'gender' => 'female',
            'birth_date' => '1995-08-20',
            'is_active' => true,
        ]);

        // Enable video feature for Clinic A & B
        $feature = Feature::firstOrCreate(
            ['key' => 'video-consultations'],
            ['name' => 'استشارات الفيديو الطبية', 'price' => 100, 'price_type' => 'monthly', 'is_active' => true]
        );

        ClinicFeature::create([
            'clinic_id' => $this->clinicA->id,
            'feature_id' => $feature->id,
            'is_enabled' => true,
            'price' => 100.00,
            'enabled_at' => now(),
        ]);

        ClinicFeature::create([
            'clinic_id' => $this->clinicB->id,
            'feature_id' => $feature->id,
            'is_enabled' => true,
            'price' => 100.00,
            'enabled_at' => now(),
        ]);

        ClinicVideoSetting::create([
            'clinic_id' => $this->clinicA->id,
            'is_enabled' => true,
            'consultation_fee' => 300.00,
            'booking_mode' => 'require_approval',
            'duration_minutes' => 30,
        ]);
    }

    /**
     * 1. فحص استقلالية جداول المواعيد: مواعيد العيادة الحضورية منفصلة تماماً عن مواعيد الاستشارات الأونلاين.
     */
    public function test_independent_schedules_isolation_in_clinic_vs_online(): void
    {
        // د. حسام يعمل في العيادة يوم الاثنين فقط (10:00 - 12:00)
        Schedule::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'day_of_week' => 'monday',
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        // د. حسام يقدم استشارات أونلاين يوم الثلاثاء فقط (14:00 - 16:00)
        VideoCallSchedule::create([
            'clinic_id' => $this->clinicA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'day_of_week' => 'tuesday',
            'start_time' => '14:00:00',
            'end_time' => '16:00:00',
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        $slotService = app(SlotGenerationService::class);
        $nextMonday = Carbon::now()->next(Carbon::MONDAY)->format('Y-m-d');
        $nextTuesday = Carbon::now()->next(Carbon::TUESDAY)->format('Y-m-d');

        // أ) يوم الاثنين: الكشف الحضوري متاح، بينما الاستشارة الأونلاين غير مجدولة
        $mondayInClinic = $slotService->generateSlots($this->branchA->id, $this->doctorA->id, $nextMonday, $this->clinicA->id, 'in_clinic');
        $this->assertTrue($mondayInClinic['success']);
        $this->assertNotEmpty($mondayInClinic['data']['morning']);

        $mondayOnline = $slotService->generateSlots($this->branchA->id, $this->doctorA->id, $nextMonday, $this->clinicA->id, 'video_call');
        $this->assertTrue($mondayOnline['success']);
        $this->assertEmpty($mondayOnline['data']['morning']);
        $this->assertEmpty($mondayOnline['data']['evening']);

        // ب) يوم الثلاثاء: الاستشارة الأونلاين متاحة، بينما الكشف الحضوري غير مجدول
        $tuesdayOnline = $slotService->generateSlots($this->branchA->id, $this->doctorA->id, $nextTuesday, $this->clinicA->id, 'video_call');
        $this->assertTrue($tuesdayOnline['success']);
        $this->assertNotEmpty($tuesdayOnline['data']['evening']);

        $tuesdayInClinic = $slotService->generateSlots($this->branchA->id, $this->doctorA->id, $nextTuesday, $this->clinicA->id, 'in_clinic');
        $this->assertTrue($tuesdayInClinic['success']);
        $this->assertEmpty($tuesdayInClinic['data']['morning']);
        $this->assertEmpty($tuesdayInClinic['data']['evening']);
    }

    /**
     * 2. فحص دعم عدة فترات عمل أونلاين في نفس اليوم (صباحية ومسائية) دون بتر أي شيفت.
     */
    public function test_multi_shift_online_schedules_generation(): void
    {
        // د. حسام لديه شيفت صباحي ومسائي أونلاين يوم الأربعاء
        VideoCallSchedule::create([
            'clinic_id' => $this->clinicA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'day_of_week' => 'wednesday',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        VideoCallSchedule::create([
            'clinic_id' => $this->clinicA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'day_of_week' => 'wednesday',
            'start_time' => '18:00:00',
            'end_time' => '20:00:00',
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        $nextWed = Carbon::now()->next(Carbon::WEDNESDAY)->format('Y-m-d');
        $bookingService = app(BookingService::class);
        $slots = $bookingService->getTimeSlots($nextWed, $this->branchA->id, $this->doctorA->id, 'video_call');

        $this->assertTrue($slots['is_time_slot_enabled']);
        // يجب أن يحتوي الصباح على مواعيد الشيفت الصباحي
        $this->assertCount(4, $slots['morning']); // 09:00, 09:30, 10:00, 10:30
        // ويجب أن يحتوي المساء على مواعيد الشيفت المسائي
        $this->assertCount(4, $slots['evening']); // 18:00, 18:30, 19:00, 19:30
    }

    /**
     * 3. منع التعارض التبادلي: حجز كشف في العيادة يمنع حجز استشارة فيديو في نفس الوقت لنفس الطبيب.
     */
    public function test_cross_clash_in_clinic_booking_blocks_online_slot_for_doctor(): void
    {
        VideoCallSchedule::create([
            'clinic_id' => $this->clinicA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'day_of_week' => 'thursday',
            'start_time' => '10:00:00',
            'end_time' => '13:00:00',
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        $nextThursday = Carbon::now()->next(Carbon::THURSDAY)->format('Y-m-d');

        // حجز كشف حضوري للطبيب من 10:30 إلى 11:00
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'appointment_date' => $nextThursday,
            'start_time' => '10:30:00',
            'end_time' => '11:00:00',
            'status' => 'confirmed',
            'consultation_type' => 'in_clinic',
        ]);

        // التحقق عبر VideoCallScheduleService
        $scheduleService = app(VideoCallScheduleService::class);
        $this->assertFalse(
            $scheduleService->isSlotAvailable($this->clinicA->id, $this->doctorA->id, $nextThursday, '10:30', '11:00')
        );
        $this->assertTrue(
            $scheduleService->isSlotAvailable($this->clinicA->id, $this->doctorA->id, $nextThursday, '10:00', '10:30')
        );

        // محاولة طلب حجز مكالمة فيديو في الوقت المحجوز كشف حضوري يجب أن تُرفض برمز 422
        $newAppt = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'appointment_date' => $nextThursday,
            'start_time' => '10:30:00',
            'end_time' => '11:00:00',
            'status' => 'pending',
            'consultation_type' => 'video_call',
        ]);

        Sanctum::actingAs($this->patientA, ['*']);
        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinicA->id])
            ->postJson('/api/v1/video-calls/request', [
                'appointment_id' => $newAppt->id,
                'clinic_id' => $this->clinicA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'call_date' => $nextThursday,
                'start_time' => '10:30',
                'end_time' => '11:00',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    /**
     * 4. منع التعارض التبادلي: حجز استشارة فيديو يمنع حجز موعد كشف حضوري لنفس الطبيب في نفس الوقت.
     */
    public function test_cross_clash_online_booking_blocks_in_clinic_slot_for_doctor(): void
    {
        Schedule::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'day_of_week' => 'friday',
            'start_time' => '14:00:00',
            'end_time' => '18:00:00',
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        $nextFriday = Carbon::now()->next(Carbon::FRIDAY)->format('Y-m-d');

        // وجود استشارة فيديو نشطة للطبيب من 15:00 إلى 15:30
        VideoCall::create([
            'clinic_id' => $this->clinicA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'patient_id' => $this->patientA->id,
            'room_id' => 'room_clash_'.uniqid(),
            'call_date' => $nextFriday,
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'status' => 'scheduled',
            'call_status' => 'confirmed',
        ]);

        // محاولة حجز كشف حضوري لنفس الطبيب في نفس الوقت عبر AppointmentService
        $apptService = app(AppointmentService::class);
        $result = $apptService->bookAppointment([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'patient_id' => $this->patientA->id,
            'service_id' => \Modules\Appointment\Models\Service::create([
                'clinic_id' => $this->clinicA->id,
                'branch_id' => $this->branchA->id,
                'title' => 'كشف',
                'price' => 200,
                'is_active' => true,
            ])->id,
            'appointment_date' => $nextFriday,
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'consultation_type' => 'in_clinic',
            'patient_name' => 'مريض أ',
            'patient_phone' => '01099991111',
            'booked_by_type' => 'patient',
        ], $this->patientA);

        $this->assertFalse($result['success']);
        $this->assertSame(422, $result['status_code']);
        $this->assertStringContainsString('تعارض', $result['message']);
    }

    /**
     * 5. رفض الحجز الأونلاين خارج جدول مواعيد الفيديو للطبيب.
     */
    public function test_rejection_of_online_booking_outside_of_doctor_online_schedule(): void
    {
        VideoCallSchedule::create([
            'clinic_id' => $this->clinicA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'day_of_week' => 'saturday',
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        $nextSaturday = Carbon::now()->next(Carbon::SATURDAY)->format('Y-m-d');
        $scheduleService = app(VideoCallScheduleService::class);

        // موعد يقع بعد نهاية ساعات العمل الأونلاين (14:00)
        $this->assertFalse(
            $scheduleService->isSlotAvailable($this->clinicA->id, $this->doctorA->id, $nextSaturday, '14:00', '14:30')
        );

        // موعد في يوم لا يقدم فيه الطبيب استشارات أونلاين (الأحد)
        $nextSunday = Carbon::now()->next(Carbon::SUNDAY)->format('Y-m-d');
        $this->assertFalse(
            $scheduleService->isSlotAvailable($this->clinicA->id, $this->doctorA->id, $nextSunday, '10:00', '10:30')
        );
    }

    /**
     * 6. حماية أمنية وتفويض صارم: منع المريض الغريب من استطلاع أو إرسال إشارات WebRTC لغرفة مريض آخر (IDOR Protection).
     */
    public function test_webrtc_signaling_idor_protection_foreign_patient_rejected(): void
    {
        $videoCall = VideoCall::create([
            'clinic_id' => $this->clinicA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'patient_id' => $this->patientA->id,
            'room_id' => 'room_secure_'.uniqid(),
            'call_token' => 'token_secret_123',
            'status' => 'ongoing',
            'call_status' => 'confirmed',
            'call_date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
        ]);

        // محاولة المريض ب (غير المصرح له) الدخول على غرفة المريض أ
        Sanctum::actingAs($this->patientB, ['*']);

        $bootstrapResponse = $this->withHeaders(['X-Clinic-ID' => $this->clinicA->id])
            ->postJson("/api/v1/video-calls/{$videoCall->id}/bootstrap");

        $this->assertTrue(in_array($bootstrapResponse->status(), [403, 404], true));

        $signalResponse = $this->withHeaders(['X-Clinic-ID' => $this->clinicA->id])
            ->postJson("/api/v1/video-calls/{$videoCall->id}/signal", [
                'type' => 'offer',
                'sdp' => 'dummy_sdp_payload',
            ]);

        $this->assertTrue(in_array($signalResponse->status(), [403, 404], true));
    }

    /**
     * 7. حماية أمنية: منع طبيب من عيادة أخرى من الوصول أو إرسال إشارات لمكالمة عيادة أخرى.
     */
    public function test_webrtc_cross_clinic_doctor_signaling_rejected(): void
    {
        $videoCall = VideoCall::create([
            'clinic_id' => $this->clinicA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'patient_id' => $this->patientA->id,
            'room_id' => 'room_clinic_a_'.uniqid(),
            'call_token' => 'token_secret_456',
            'status' => 'ongoing',
            'call_status' => 'confirmed',
            'call_date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
        ]);

        // د. طارق من العيادة ب يحاول الوصول لمكالمة العيادة أ
        Sanctum::actingAs($this->doctorB, ['*']);

        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinicA->id])
            ->postJson("/api/v1/video-calls/{$videoCall->id}/bootstrap");

        $this->assertTrue(in_array($response->status(), [403, 404], true));
    }

    /**
     * 8. إتمام دورة المكالمة بنجاح وإصدار روشتة إلكترونية مرتبطة بالاستشارة.
     */
    public function test_call_session_completion_and_electronic_prescription_issuance(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'consultation_type' => 'video_call',
            'appointment_date' => Carbon::now()->format('Y-m-d'),
            'start_time' => Carbon::now()->subMinutes(15)->format('H:i:s'),
            'end_time' => Carbon::now()->addMinutes(15)->format('H:i:s'),
            'status' => 'confirmed',
            'amount' => 300.00,
        ]);

        $videoCall = VideoCall::create([
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $appointment->id,
            'clinic_staff_id' => $this->doctorA->id,
            'patient_id' => $this->patientA->id,
            'room_id' => 'room_rx_deep_'.uniqid(),
            'status' => 'ongoing',
            'call_status' => 'confirmed',
            'call_date' => Carbon::today()->format('Y-m-d'),
            'start_time' => Carbon::now()->subMinutes(15)->format('H:i:s'),
            'end_time' => Carbon::now()->addMinutes(15)->format('H:i:s'),
        ]);

        // 1. الطبيب ينهي المكالمة
        Sanctum::actingAs($this->doctorA, ['*']);
        $endResponse = $this->withHeaders(['X-Clinic-ID' => $this->clinicA->id])
            ->postJson("/api/v1/video-calls/{$videoCall->id}/end");

        $endResponse->assertOk()->assertJsonPath('success', true);
        $videoCall->refresh();
        $this->assertSame('ended', $videoCall->status);
        $this->assertSame('completed', $videoCall->call_status);

        // 2. الطبيب يصدر روشتة طبية مرتبطة بالمكالمة
        $rxResponse = $this->actingAs($this->doctorA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorA->id,
            ])
            ->postJson(route('mobile.doctor-admin.video-calls.prescription', ['id' => $videoCall->id]), [
                'title' => 'متابعة استشارة عن بُعد - نزلة برد معوية',
                'recommendations' => 'تناول السوائل وتجنب الأطعمة الدهنية لمدة يومين.',
                'medications' => [
                    [
                        'name' => 'انتينال 200 مجم',
                        'dose' => 'كبسولة 3 مرات يومياً',
                        'instructions' => 'قبل الوجبات بنصف ساعة',
                    ],
                ],
                'is_refillable' => false,
            ]);

        $rxResponse->assertOk()->assertJsonPath('success', true);

        $this->assertDatabaseHas('prescriptions', [
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patientA->id,
            'title' => 'متابعة استشارة عن بُعد - نزلة برد معوية',
        ]);
    }
}
