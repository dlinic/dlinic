<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Branch;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\ClinicFeature;
use App\Models\Patient;
use App\Models\Role;
use Modules\Appointment\Models\Appointment;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\VideoCall\Models\ClinicVideoSetting;
use Modules\VideoCall\Models\VideoCall;
use Modules\VideoCall\Models\VideoCallSchedule;
use Tests\TestCase;

class VideoCallApiTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected ClinicStaff $doctor;
    protected Branch $branch;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        // Run tenant migrations for sqlite in-memory testing
        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/VideoCall/database/migrations/tenant']);

        $specialty = Specialty::create([
            'name' => 'طب عام',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name'         => 'عيادة الأمل للاستشارات',
            'doctor_name'  => 'د. أحمد خليل',
            'doctor_phone' => '01000000001',
            'primary_color'=> '#2563eb',
            'slug'         => 'alamal-clinic',
            'status'       => 'active',
        ]);

        // Enable video-consultations feature
        $feat = Feature::firstOrCreate(
            ['key' => 'video-consultations'],
            [
                'name'        => 'مكالمات الفيديو',
                'price'       => 0.00,
                'price_type'  => 'monthly',
                'description' => 'مكالمات الفيديو واستشارات Telehealth',
                'is_active'   => true,
            ]
        );
        ClinicFeature::create([
            'clinic_id'  => $this->clinic->id,
            'feature_id' => $feat->id,
            'is_enabled' => true,
            'price'      => 0.00,
        ]);

        // Create ClinicVideoSetting
        ClinicVideoSetting::create([
            'clinic_id'        => $this->clinic->id,
            'booking_mode'     => 'require_approval',
            'consultation_fee' => 250.00,
            'duration_minutes' => 30,
            'payment_window_hours' => 3,
            'is_enabled'       => true,
        ]);

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'Doctor',
            'slug'      => 'doctor',
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $role->id,
            'name'       => 'د. أحمد خليل',
            'email'      => 'doctor@example.com',
            'phone'      => '01000000002',
            'password'   => bcrypt('password123'),
            'staff_type' => 'doctor',
            'status'     => 'active',
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'محمد عبد الله',
            'phone'     => '01000000003',
            'status'    => 'active',
        ]);
        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'address' => 'شارع العيادة',
            'status' => 'active',
        ]);
    }

    /**
     * Test: Get ICE servers endpoint.
     */
    public function test_can_get_ice_servers(): void
    {
        Sanctum::actingAs($this->patient, ['*']);

        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->getJson('/api/v1/video-calls/ice-servers');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['ice_servers']);
    }

    /**
     * Test: Get clinic video settings.
     */
    public function test_staff_can_get_clinic_video_settings(): void
    {
        Sanctum::actingAs($this->doctor, ['*']);

        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->getJson('/api/v1/video-calls/settings');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.booking_mode', 'require_approval')
            ->assertJsonPath('data.consultation_fee', 250);
    }

    public function test_patient_cannot_read_or_change_staff_video_settings(): void
    {
        Sanctum::actingAs($this->patient, ['*']);
        $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->getJson('/api/v1/video-calls/settings')->assertForbidden()->assertJsonPath('error_code', 'STAFF_ONLY');
        $this->postJson('/api/v1/video-calls/settings', ['consultation_fee' => 1])->assertForbidden();
        $this->assertSame(250.0, (float) ClinicVideoSetting::where('clinic_id', $this->clinic->id)->value('consultation_fee'));
    }

    /**
     * Test: Staff can update clinic video settings.
     */
    public function test_staff_can_update_settings(): void
    {
        Sanctum::actingAs($this->doctor, ['*']);

        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson('/api/v1/video-calls/settings', [
                'booking_mode'     => 'auto_confirm',
                'consultation_fee' => 350.00,
                'duration_minutes' => 45,
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.booking_mode', 'auto_confirm')
            ->assertJsonPath('data.consultation_fee', 350)
            ->assertJsonPath('data.duration_minutes', 45);
    }

    /**
     * Test: Staff can save weekly schedules.
     */
    public function test_staff_can_save_and_retrieve_schedules(): void
    {
        Sanctum::actingAs($this->doctor, ['*']);

        $saveResponse = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson('/api/v1/video-calls/schedules', [
                'clinic_staff_id' => $this->doctor->id,
                'schedules'       => [
                    [
                        'day_of_week'   => 'sunday',
                        'start_time'    => '10:00',
                        'end_time'      => '14:00',
                        'slot_duration' => 30,
                        'is_active'     => true,
                    ],
                ],
            ]);

        $saveResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data');

        $getResponse = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->getJson('/api/v1/video-calls/schedules?clinic_staff_id=' . $this->doctor->id);

        $getResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data');
    }

    /**
     * Test: Patient can request booking.
     */
    public function test_patient_can_request_video_call_booking(): void
    {
        Sanctum::actingAs($this->patient, ['*']);

        // First set schedule
        VideoCallSchedule::create([
            'clinic_id'       => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week'     => 'sunday',
            'start_time'      => '09:00:00',
            'end_time'        => '15:00:00',
            'slot_duration'   => 30,
            'is_active'       => true,
        ]);

        // Next sunday
        $nextSunday = now()->next(\Carbon\Carbon::SUNDAY)->format('Y-m-d');

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $nextSunday,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'pending',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'consultation_type' => 'video_call',
        ]);
        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson('/api/v1/video-calls/request', [
                'appointment_id'  => $appointment->id,
                'clinic_id'       => $this->clinic->id,
                'clinic_staff_id' => $this->doctor->id,
                'call_date'       => $nextSunday,
                'start_time'      => '10:00',
                'end_time'        => '10:30',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.call_status', 'pending_approval')
            ->assertJsonStructure(['data' => ['appointment_id', 'room_id', 'call_url']])->assertJsonMissing(['data' => ['call_token']]);
    }

    /**
     * Test: Staff can directly book a video call and generate room immediately.
     */
    public function test_staff_can_directly_book_video_call(): void
    {
        Sanctum::actingAs($this->doctor, ['*']);

        $nextMonday = now()->next(\Carbon\Carbon::MONDAY)->format('Y-m-d');

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $nextMonday,
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'consultation_type' => 'video_call',
        ]);
        $response = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson('/api/v1/video-calls/staff-book', [
                'appointment_id' => $appointment->id,
                'patient_id' => $this->patient->id,
                'patient_name'  => 'مريض خارجي',
                'patient_phone' => '01122334455',
                'call_date'     => $nextMonday,
                'start_time'    => '11:00',
                'end_time'      => '11:30',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.call_status', 'confirmed')
            ->assertJsonPath('data.patient_name', 'محمد عبد الله');

        $this->assertNotEmpty($response->json('data.room_id'));
        $this->assertArrayNotHasKey('call_token', $response->json('data'));
    }

    /**
     * Test: Staff can approve, reject, reschedule booking.
     */
    public function test_staff_approve_and_reject_lifecycle(): void
    {
        $call = VideoCall::create([
            'clinic_id'           => $this->clinic->id,
            'clinic_staff_id'     => $this->doctor->id,
            'patient_id'          => $this->patient->id,
            'patient_name'        => $this->patient->name,
            'patient_phone'       => $this->patient->phone,
            'booked_by_type'      => 'patient',
            'booked_by_id'        => $this->patient->id,
            'call_date'           => now()->addDays(2)->format('Y-m-d'),
            'start_time'          => '12:00:00',
            'end_time'            => '12:30:00',
            'room_id'             => 'room_test123',
            'call_token'          => 'token_test123',
            'status'              => 'scheduled',
            'call_status'         => 'pending_approval',
            'payment_status'      => 'unpaid',
            'refund_status'       => 'none',
        ]);

        Sanctum::actingAs($this->doctor, ['*']);

        // 1. Approve
        $approveResponse = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson("/api/v1/video-calls/{$call->id}/approve");

        $approveResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.call_status', 'pending_payment');

        // Check payment deadline was calculated
        $this->assertNotNull($approveResponse->json('data.payment_deadline_at'));

        // 2. Reject another call
        $call2 = VideoCall::create([
            'clinic_id'           => $this->clinic->id,
            'clinic_staff_id'     => $this->doctor->id,
            'patient_id'          => $this->patient->id,
            'patient_name'        => $this->patient->name,
            'call_date'           => now()->addDays(3)->format('Y-m-d'),
            'start_time'          => '14:00:00',
            'end_time'            => '14:30:00',
            'room_id'             => 'room_test456',
            'call_token'          => 'token_test456',
            'call_status'         => 'pending_approval',
        ]);

        $rejectResponse = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->postJson("/api/v1/video-calls/{$call2->id}/reject", [
                'reason' => 'الطبيب في مؤتمر طبي بهذا التوقيت',
            ]);

        $rejectResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.call_status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'الطبيب في مؤتمر طبي بهذا التوقيت');
    }

    public function test_bootstrap_is_bound_to_the_appointment_participant(): void
    {
        $start = now()->subMinutes(2)->format('H:i:s');
        $end = now()->addMinutes(20)->format('H:i:s');
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => $start,
            'end_time' => $end,
            'status' => 'confirmed',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'consultation_type' => 'video_call',
        ]);
        $call = VideoCall::create([
            'appointment_id' => $appointment->id,
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'patient_name' => $this->patient->name,
            'call_date' => $appointment->appointment_date,
            'start_time' => $start,
            'end_time' => $end,
            'room_id' => 'room_authorized_test',
            'call_token' => 'secret_internal_token',
            'status' => 'scheduled',
            'call_status' => 'confirmed',
            'payment_status' => 'paid',
            'refund_status' => 'none',
        ]);

        Sanctum::actingAs($this->patient, ['*']);
        $allowed = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->getJson('/api/v1/video-calls/bootstrap?room_id=' . $call->room_id);

        $allowed->assertOk()
            ->assertJsonPath('data.call_id', $call->id)
            ->assertJsonPath('data.role', 'patient')
            ->assertJsonMissingPath('data.call_token');

        $otherPatient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض آخر',
            'phone' => '01000000009',
            'status' => 'active',
        ]);
        Sanctum::actingAs($otherPatient, ['*']);
        $denied = $this->withHeaders(['X-Clinic-ID' => $this->clinic->id])
            ->getJson('/api/v1/video-calls/bootstrap?room_id=' . $call->room_id);

        $denied->assertNotFound();
    }
}
