<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Services\Mobile\DoctorAdminHubService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Modules\Appointment\Services\QueueService;
use Modules\Patient\Models\QaQuestion;
use Tests\TestCase;

class DoctorAdminPatientReflectionVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected ClinicStaff $doctor;

    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::factory()->create();
        $this->branch = Branch::factory()->create([
            'clinic_id' => $this->clinic->id,
            'status' => 'active',
        ]);
        $this->doctor = ClinicStaff::factory()->create([
            'clinic_id' => $this->clinic->id,
            'name' => 'د. حسام الدين',
            'staff_type' => 'doctor',
            'password' => 'password123',
            'is_active' => true,
        ]);

        $this->actingAs($this->doctor, 'staff');

        session([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ]);

        try {
            app(\App\Services\Tenancy\TenantManager::class)->setTenant($this->clinic);
        } catch (\Throwable $e) {
        }

        $this->enableGatedFeaturesForExistingClinics();
    }

    /**
     * Test #4: Doctor profile avatar upload and cache invalidation.
     */
    public function test_doctor_profile_update_accepts_avatar_and_updates_staff(): void
    {
        $service = app(DoctorAdminHubService::class);

        $fakeAvatar = UploadedFile::fake()->image('doctor_avatar.jpg', 300, 300);

        $result = $service->updateClinicProfileData($this->clinic, [
            'doctor_name' => 'د. حسام الدين محدث',
            'phone' => '01012345678',
            'email' => 'doctor_new@clinic.com',
            'clinic_name' => $this->clinic->name,
        ], null, $fakeAvatar);

        $this->assertInstanceOf(Clinic::class, $result);
        $this->doctor->refresh();
        $this->assertEquals('د. حسام الدين محدث', $this->doctor->name);
        $this->assertNotNull($this->doctor->avatar);
    }

    /**
     * Test #5: Broadcast notifications create in-app notifications for infants as well as patients.
     */
    public function test_broadcast_creates_in_app_notifications_for_infants_and_patients(): void
    {
        $patient = Patient::factory()->create([
            'clinic_id' => $this->clinic->id,
            'gender' => 'female',
            'birth_date' => Carbon::today()->subMonths(6), // infant
        ]);

        $service = app(DoctorAdminHubService::class);

        $res = $service->sendBroadcast(
            'حملة تطعيم الرضع',
            'تطعيمات الشهر السادس متاحة بالعيادة.',
            'infants'
        );

        $this->assertTrue($res['success']);

        $notificationExists = DB::table('mobile_patient_notifications')
            ->where('patient_id', $patient->id)
            ->where('title', 'حملة تطعيم الرضع')
            ->exists();

        $this->assertTrue($notificationExists, 'Infant patient received in-app broadcast notification.');
    }

    /**
     * Test #5b: The external push fan-out for a broadcast is queued, not sent
     * synchronously inside the doctor's request (C1).
     */
    public function test_broadcast_dispatches_push_fanout_to_the_queue(): void
    {
        \Illuminate\Support\Facades\Queue::fake();

        $patient = Patient::factory()->create([
            'clinic_id' => $this->clinic->id,
        ]);

        \Modules\Notification\Models\DeviceToken::create([
            'tokenable_type' => \App\Models\Patient::class,
            'tokenable_id' => $patient->id,
            'token' => 'fcm-token-broadcast-test',
            'platform' => 'android',
        ]);

        $service = app(DoctorAdminHubService::class);
        $res = $service->sendBroadcast('إشعار بالطابور', 'نص الإشعار', 'patients');

        $this->assertTrue($res['success']);

        \Illuminate\Support\Facades\Queue::assertPushed(
            \App\Jobs\SendClinicBroadcastPushJob::class,
            fn (\App\Jobs\SendClinicBroadcastPushJob $job): bool => in_array('fcm-token-broadcast-test', $job->tokens, true)
        );

        // The in-app rows are still persisted in the same request.
        $this->assertTrue(DB::table('mobile_patient_notifications')
            ->where('patient_id', $patient->id)
            ->where('title', 'إشعار بالطابور')
            ->exists());
    }

    /**
     * Test #6: Doctor Q&A answer notifies asking patient via in-app notification.
     */
    public function test_doctor_qa_reply_creates_notification_for_asking_patient(): void
    {
        $patient = Patient::factory()->create([
            'clinic_id' => $this->clinic->id,
        ]);

        $question = QaQuestion::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patient->id,
            'doctor_id' => $this->doctor->id,
            'question' => 'هل هذا العرض يستدعي القلق؟',
            'status' => 'pending',
            'is_published' => false,
        ]);

        $service = app(DoctorAdminHubService::class);
        $service->setActiveDoctorContext($this->clinic, $this->doctor);
        $result = $service->replyQA($question->id, 'لا داعي للقلق، فقط استمر على العلاج.', false);

        $this->assertTrue($result['success']);

        $notif = DB::table('mobile_patient_notifications')
            ->where('patient_id', $patient->id)
            ->where('title', 'تم الرد على استفسارك الطبي')
            ->first();

        $this->assertNotNull($notif, 'Patient received notification for doctor QA answer.');
    }

    /**
     * Test #7: Queue Manager call & finish patient actions notify patient and update status.
     */
    public function test_queue_service_calls_patient_and_sends_notification(): void
    {
        $patient = Patient::factory()->create([
            'clinic_id' => $this->clinic->id,
        ]);

        $appointment = Appointment::factory()->create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'patient_id' => $patient->id,
            'appointment_date' => Carbon::today(),
            'start_time' => '10:00:00',
            'status' => 'confirmed',
            'queue_number' => 1,
            'queue_status' => 'checked_in', // arrived: only arrived patients are called
            'checked_in_at' => now(),
        ]);

        $queueService = app(QueueService::class);
        $result = $queueService->callNextPatient($this->doctor);

        $this->assertTrue($result['success']);
        $appointment->refresh();
        $this->assertEquals('in_consultation', $appointment->queue_status);

        // Verify patient received in-app turn arrival notification
        $turnNotif = DB::table('mobile_patient_notifications')
            ->where('patient_id', $patient->id)
            ->where('title', 'حان دورك الآن للكشف')
            ->first();

        $this->assertNotNull($turnNotif, 'Patient received turn arrived notification.');

        // Test finishing consultation
        $finishResult = $queueService->finishConsultation($this->doctor, $appointment->id);
        $this->assertTrue($finishResult['success']);
        $appointment->refresh();
        $this->assertEquals('completed', $appointment->queue_status);
    }

    /**
     * Test #7: Queue Tracker AJAX endpoint returns JSON response.
     */
    public function test_queue_tracker_ajax_returns_json(): void
    {
        app('auth')->forgetGuards();

        $patient = Patient::factory()->create([
            'clinic_id' => $this->clinic->id,
        ]);

        $appointment = Appointment::factory()->create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'patient_id' => $patient->id,
            'appointment_date' => Carbon::today(),
            'start_time' => '10:00:00',
            'status' => 'confirmed',
            'queue_number' => 1,
            'queue_status' => 'waiting',
        ]);

        $response = $this->actingAs($patient, 'patient')
            ->getJson("/mobile/booking/queue-tracker?appointment_id={$appointment->id}&ajax=1");

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'data' => [
                'id' => $appointment->id,
                'my_turn' => 1,
            ],
        ]);
    }
}
