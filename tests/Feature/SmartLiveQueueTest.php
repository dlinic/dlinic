<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicAppointmentSetting;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmartLiveQueueTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected ClinicStaff $doctor;

    protected ClinicStaff $receptionist;

    protected Branch $branch;

    protected Service $service;

    protected Patient $patient1;

    protected Patient $patient2;

    protected Patient $patient3;

    protected string $doctorToken;

    protected string $receptionistToken;

    protected string $patient1Token;

    protected string $patient2Token;

    protected string $patient3Token;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::now()->startOfDay()->setTime(9, 0));

        $specialty = Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة النور التخصصية',
            'doctor_name' => 'د. محمد علي',
            'doctor_phone' => '01099887766',
            'primary_color' => '#0d9488',
            'slug' => 'al-nour',
            'status' => 'active',
        ]);

        $onlineBooking = Feature::firstOrCreate(
            ['key' => 'online-booking'],
            ['name' => 'الحجز الإلكتروني', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]
        );
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $onlineBooking->id],
            ['is_enabled' => true, 'price' => 0, 'enabled_at' => now()]
        );

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '022334455',
            'address' => 'شارع التحرير، الدقي',
            'status' => 'active',
        ]);

        $this->service = Service::create([
            'clinic_id' => $this->clinic->id,
            'title' => 'كشف أطفال استشاري',
            'price' => 300.00,
            'is_active' => true,
        ]);

        $manageApptPerm = Permission::create([
            'key' => 'manage_appointments',
            'name' => 'إدارة المواعيد',
            'is_active' => true,
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);
        $doctorRole->permissions()->sync([$manageApptPerm->id]);

        $receptionRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'موظف استقبال',
            'is_default' => false,
        ]);
        $receptionRole->permissions()->sync([$manageApptPerm->id]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'staff_type' => 'doctor',
            'name' => 'د. محمد علي',
            'phone' => '01099887766',
            'password' => bcrypt('Password123'),
            'is_active' => true,
        ]);

        $this->receptionist = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $receptionRole->id,
            'staff_type' => 'secretary',
            'name' => 'أحمد سكرتير',
            'phone' => '01011223344',
            'password' => bcrypt('Password123'),
            'is_active' => true,
        ]);

        $this->patient1 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'كريم محمود',
            'phone' => '01111111111',
            'password' => bcrypt('Secret123'),
            'phone_verified_at' => now(),
        ]);

        $this->patient2 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريم خالد',
            'phone' => '01222222222',
            'password' => bcrypt('Secret123'),
            'phone_verified_at' => now(),
        ]);

        $this->patient3 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'يوسف إبراهيم',
            'phone' => '01333333333',
            'password' => bcrypt('Secret123'),
            'phone_verified_at' => now(),
        ]);

        // Tokens
        $this->doctorToken = $this->doctor->createToken('doctor-token', ['guard:clinic_staff', 'clinic:'.$this->clinic->id])->plainTextToken;
        $this->receptionistToken = $this->receptionist->createToken('reception-token', ['guard:clinic_staff', 'clinic:'.$this->clinic->id])->plainTextToken;
        $this->patient1Token = $this->patient1->createToken('token', ['guard:patient', 'clinic:'.$this->clinic->id])->plainTextToken;
        $this->patient2Token = $this->patient2->createToken('token', ['guard:patient', 'clinic:'.$this->clinic->id])->plainTextToken;
        $this->patient3Token = $this->patient3->createToken('token', ['guard:patient', 'clinic:'.$this->clinic->id])->plainTextToken;

        // Set Open Queue / Capacity Mode (is_time_slot_enabled = 0)
        ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            [
                'is_time_slot_enabled' => false,
                'booking_window_days' => 14,
                'requires_approval' => false,
            ]
        );

        // Schedule for today
        $dayName = strtolower(Carbon::today()->format('l'));
        Schedule::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => $dayName,
            'start_time' => '16:00:00',
            'end_time' => '22:00:00',
            'slot_duration' => 15,
            'capacity' => 30,
            'is_active' => true,
        ]);

        // This test is about the screens, not the paid-feature locks.
        $this->enableGatedFeaturesForExistingClinics();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_booking_in_capacity_mode_assigns_sequential_queue_numbers_and_policy_notice()
    {
        $today = Carbon::today()->toDateString();

        // 1. Patient 1 books via App
        $res1 = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'service_id' => $this->service->id,
                'appointment_date' => $today,
                'start_time' => '16:00',
                'payment_method' => 'cash',
            ]);

        $res1->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'queue_number' => 1,
                    'queue_status' => 'waiting',
                    'shift_start_time' => '16:00:00',
                    'arrival_policy_notice' => 'يرجى التواجد بالعيادة قبل موعد دورك بـ 3 حالات على الأقل لضمان عدم تأجيل كشفك.',
                ],
            ]);

        // 2. Patient 2 books via App
        $res2 = $this->withHeader('Authorization', 'Bearer '.$this->patient2Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'service_id' => $this->service->id,
                'appointment_date' => $today,
                'start_time' => '16:00',
                'payment_method' => 'cash',
            ]);

        $res2->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'queue_number' => 2,
                    'queue_status' => 'waiting',
                ],
            ]);

        // 3. Receptionist books for Patient 3 (Walk-in / Phone)
        $this->app['auth']->forgetGuards();
        $res3 = $this->withHeader('Authorization', 'Bearer '.$this->receptionistToken)
            ->postJson('/api/v1/staff/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'patient_id' => $this->patient3->id,
                'service_id' => $this->service->id,
                'appointment_date' => $today,
                'start_time' => '16:00',
                'payment_method' => 'cash',
            ]);

        $res3->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'queue_number' => 3,
                    'queue_status' => 'waiting',
                ],
            ]);
    }

    public function test_patient_can_track_live_queue_from_home()
    {
        $today = Carbon::today()->toDateString();

        // Create appointments for Patient 1 and Patient 2
        $apt1 = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => $today,
            'start_time' => '16:00:00',
            'end_time' => '22:00:00',
            'status' => 'confirmed',
            'queue_number' => 1,
            'queue_status' => 'waiting',
            'payment_method' => 'cash',
        ]);

        $apt2 = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient2->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => $today,
            'start_time' => '16:00:00',
            'end_time' => '22:00:00',
            'status' => 'confirmed',
            'queue_number' => 2,
            'queue_status' => 'waiting',
            'payment_method' => 'cash',
        ]);

        // Patient 2 tracks queue
        $res = $this->withHeader('Authorization', 'Bearer '.$this->patient2Token)
            ->getJson('/api/v1/patient/queue-tracker');

        $res->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'appointment_id' => $apt2->id,
                    'my_turn' => 2,
                    'current_turn' => 0,
                    'remaining_patients' => 1,
                    'queue_status' => 'waiting',
                    'is_checked_in' => false,
                    'estimated_wait_time' => '15 دقيقة',
                ],
            ]);
    }

    public function test_staff_queue_dashboard_and_summary()
    {
        $today = Carbon::today()->toDateString();

        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => $today,
            'start_time' => '16:00:00',
            'end_time' => '22:00:00',
            'status' => 'confirmed',
            'queue_number' => 1,
            'queue_status' => 'waiting',
        ]);

        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient2->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => $today,
            'start_time' => '16:00:00',
            'end_time' => '22:00:00',
            'status' => 'confirmed',
            'queue_number' => 2,
            'queue_status' => 'waiting',
        ]);

        // Staff views queue
        $res = $this->withHeader('Authorization', 'Bearer '.$this->receptionistToken)
            ->getJson('/api/v1/staff/queue');

        $res->assertStatus(200)
            ->assertJson([
                'success' => true,
                'summary' => [
                    'total_booked' => 2,
                    'checked_in_count' => 0,
                    'waiting_count' => 2,
                    'completed_count' => 0,
                ],
            ]);

        $this->assertCount(2, $res->json('data'));
    }

    public function test_reception_can_check_in_patient()
    {
        $today = Carbon::today()->toDateString();

        $apt = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => $today,
            'start_time' => '16:00:00',
            'end_time' => '22:00:00',
            'status' => 'confirmed',
            'queue_number' => 1,
            'queue_status' => 'waiting',
        ]);

        $res = $this->withHeader('Authorization', 'Bearer '.$this->receptionistToken)
            ->postJson("/api/v1/staff/queue/{$apt->id}/check-in");

        $res->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'appointment_id' => $apt->id,
                    'queue_number' => 1,
                    'queue_status' => 'checked_in',
                ],
            ]);

        $this->assertDatabaseHas('appointments', [
            'id' => $apt->id,
            'queue_status' => 'checked_in',
        ]);
        $this->assertNotNull($apt->fresh()->checked_in_at);
    }

    public function test_doctor_or_staff_can_advance_queue_with_next_patient()
    {
        $today = Carbon::today()->toDateString();

        // Patient 1 (Checked in)
        $apt1 = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => $today,
            'start_time' => '16:00:00',
            'end_time' => '22:00:00',
            'status' => 'confirmed',
            'queue_number' => 1,
            'queue_status' => 'checked_in',
            'checked_in_at' => now(),
        ]);

        // Patient 2 (Waiting)
        $apt2 = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient2->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => $today,
            'start_time' => '16:00:00',
            'end_time' => '22:00:00',
            'status' => 'confirmed',
            'queue_number' => 2,
            'queue_status' => 'waiting',
        ]);

        // 1. Doctor calls next -> Patient 1 enters
        $res1 = $this->withHeader('Authorization', 'Bearer '.$this->doctorToken)
            ->postJson('/api/v1/staff/queue/next');

        $res1->assertStatus(200)
            ->assertJson([
                'success' => true,
                'current_patient' => [
                    'id' => $apt1->id,
                    'queue_number' => 1,
                ],
            ]);

        $this->assertEquals('in_consultation', $apt1->fresh()->queue_status);
        $this->assertNotNull($apt1->fresh()->called_in_at);

        // Patient 2 has not arrived: not called (nobody else here yet).
        $notHere = $this->withHeader('Authorization', 'Bearer '.$this->doctorToken)
            ->postJson('/api/v1/staff/queue/next');
        $notHere->assertStatus(200)->assertJson(['success' => true, 'current_patient' => null]);
        $this->assertStringContainsString('سجّل وصول', (string) $notHere->json('message'));
        $this->assertEquals('waiting', $apt2->fresh()->queue_status);
        $this->assertEquals('completed', $apt1->fresh()->queue_status);
        // (put patient 1 back in the room for the rest of the scenario)
        $apt1->update(['queue_status' => 'in_consultation', 'status' => 'confirmed', 'served_at' => null]);
        $apt2->update(['queue_status' => 'checked_in', 'checked_in_at' => now()]);

        // 2. Doctor calls next again -> Patient 1 is completed, Patient 2 (now arrived) enters
        $res2 = $this->withHeader('Authorization', 'Bearer '.$this->doctorToken)
            ->postJson('/api/v1/staff/queue/next');

        $res2->assertStatus(200)
            ->assertJson([
                'success' => true,
                'current_patient' => [
                    'id' => $apt2->id,
                    'queue_number' => 2,
                ],
                'completed_patient' => [
                    'id' => $apt1->id,
                    'queue_number' => 1,
                ],
            ]);

        $this->assertEquals('completed', $apt1->fresh()->queue_status);
        $this->assertEquals('completed', $apt1->fresh()->status);
        $this->assertNotNull($apt1->fresh()->served_at);
        $this->assertEquals('in_consultation', $apt2->fresh()->queue_status);
    }

    public function test_staff_can_hold_and_recall_late_patient()
    {
        $today = Carbon::today()->toDateString();

        $apt = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => $today,
            'start_time' => '16:00:00',
            'end_time' => '22:00:00',
            'status' => 'confirmed',
            'queue_number' => 1,
            'queue_status' => 'waiting',
        ]);

        // Hold patient
        $holdRes = $this->withHeader('Authorization', 'Bearer '.$this->receptionistToken)
            ->postJson("/api/v1/staff/queue/{$apt->id}/hold");

        $holdRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'queue_status' => 'on_hold',
                ],
            ]);
        $this->assertEquals('on_hold', $apt->fresh()->queue_status);

        // Recall patient when arrived
        $recallRes = $this->withHeader('Authorization', 'Bearer '.$this->receptionistToken)
            ->postJson("/api/v1/staff/queue/{$apt->id}/recall");

        $recallRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'queue_status' => 'checked_in',
                ],
            ]);
        $this->assertEquals('checked_in', $apt->fresh()->queue_status);
        $this->assertNotNull($apt->fresh()->checked_in_at);
    }

    public function test_emergency_call_specific_patient()
    {
        $today = Carbon::today()->toDateString();

        $apt1 = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => $today,
            'start_time' => '16:00:00',
            'end_time' => '22:00:00',
            'status' => 'confirmed',
            'queue_number' => 1,
            'queue_status' => 'in_consultation',
        ]);

        $aptEmergency = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient3->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => $today,
            'start_time' => '16:00:00',
            'end_time' => '22:00:00',
            'status' => 'confirmed',
            'queue_number' => 5,
            'queue_status' => 'waiting',
        ]);

        // Not arrived yet: cannot be called in.
        $this->withHeader('Authorization', 'Bearer '.$this->doctorToken)
            ->postJson("/api/v1/staff/queue/{$aptEmergency->id}/call")
            ->assertStatus(422)->assertJson(['code' => 'NOT_ARRIVED']);
        $this->assertEquals('in_consultation', $apt1->fresh()->queue_status);

        $aptEmergency->update(['queue_status' => 'checked_in', 'checked_in_at' => now()]);
        $res = $this->withHeader('Authorization', 'Bearer '.$this->doctorToken)
            ->postJson("/api/v1/staff/queue/{$aptEmergency->id}/call");

        $res->assertStatus(200)
            ->assertJson([
                'success' => true,
                'current_patient' => [
                    'id' => $aptEmergency->id,
                    'queue_number' => 5,
                ],
                'completed_patient' => [
                    'id' => $apt1->id,
                    'queue_number' => 1,
                ],
            ]);

        $this->assertEquals('completed', $apt1->fresh()->queue_status);
        $this->assertEquals('in_consultation', $aptEmergency->fresh()->queue_status);
    }

    public function test_x_clinic_id_header_is_respected_for_patient_and_staff()
    {
        $today = Carbon::today()->toDateString();

        $apt = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => $today,
            'start_time' => '16:00:00',
            'end_time' => '22:00:00',
            'status' => 'confirmed',
            'queue_number' => 1,
            'queue_status' => 'waiting',
        ]);

        // 1. Patient requests with X-Clinic-ID header
        $patientRes = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->patient1Token,
            'X-Clinic-ID' => (string) $this->clinic->id,
        ])->getJson('/api/v1/patient/queue-tracker');

        $patientRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'appointment_id' => $apt->id,
                    'my_turn' => 1,
                ],
            ]);

        // 2. Staff requests with X-Clinic-ID header
        $this->app['auth']->forgetGuards();
        $staffRes = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->receptionistToken,
            'X-Clinic-ID' => (string) $this->clinic->id,
        ])->getJson('/api/v1/staff/queue');

        $staffRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'summary' => [
                    'total_booked' => 1,
                ],
            ]);
    }
}
