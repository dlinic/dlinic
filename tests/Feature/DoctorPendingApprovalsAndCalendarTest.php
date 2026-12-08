<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoctorPendingApprovalsAndCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;
    protected Clinic $clinicB;
    protected ClinicStaff $doctorA;
    protected ClinicStaff $doctorB;
    protected ClinicStaff $staffWithPerm;
    protected Branch $branchA;
    protected Patient $patientA;
    protected Service $serviceA;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        $this->clinicA = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'مجمع الأمل الطبي',
            'doctor_name' => 'د. سارة أحمد',
            'doctor_phone' => '01000000001',
            'primary_color' => '#0284c7',
            'slug' => 'hope-clinic',
            'status' => 'active',
        ]);

        $this->clinicB = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء',
            'doctor_name' => 'د. حسام الدين',
            'doctor_phone' => '01000000002',
            'primary_color' => '#10b981',
            'slug' => 'shifa-clinic',
            'status' => 'active',
        ]);

        $this->branchA = Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '01000000003',
            'address' => 'القاهرة، المعادي',
            'is_active' => true,
        ]);

        $roleDoctorA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);

        $roleStaffA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'سكرتارية واستقبال',
            'is_default' => false,
        ]);

        $roleDoctorB = Role::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);

        $permManage = Permission::firstOrCreate(
            ['key' => 'manage_appointments'],
            ['name' => 'manage_appointments', 'description' => 'Manage appointments', 'is_active' => true]
        );
        $roleStaffA->permissions()->attach($permManage->id);

        $this->doctorA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'role_id' => $roleDoctorA->id,
            'name' => 'د. سارة أحمد',
            'email' => 'sara@example.com',
            'phone' => '01000000001',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->staffWithPerm = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'role_id' => $roleStaffA->id,
            'name' => 'مريم الاستقبال',
            'email' => 'mariam@example.com',
            'phone' => '01000000009',
            'password' => bcrypt('password123'),
            'staff_type' => 'secretary',
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->doctorB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'role_id' => $roleDoctorB->id,
            'name' => 'د. حسام الدين',
            'email' => 'hossam@example.com',
            'phone' => '01000000002',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->patientA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'أحمد إبراهيم الشناوي',
            'phone' => '01200000001',
            'password' => bcrypt('password123'),
        ]);

        $this->serviceA = Service::create([
            'clinic_id' => $this->clinicA->id,
            'title' => 'كشف واستشارة أطفال',
            'price' => 350.00,
            'duration_minutes' => 30,
            'is_active' => true,
        ]);
    }

    public function test_doctor_can_view_pending_approvals_screen(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '18:00:00',
            'end_time' => '18:30:00',
            'status' => 'pending',
            'consultation_type' => 'clinic',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'notes' => 'المريض يعاني من حرارة مرتفعة منذ يومين',
        ]);

        $response = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->get('/mobile/doctor-admin/pending-approvals');

        $response->assertStatus(200);
        $response->assertSee('اعتمادات الحجوزات المعلقة');
        $response->assertSee('أحمد إبراهيم الشناوي');
        $response->assertSee($appointment->booking_code);
        $response->assertSee('كشف واستشارة أطفال');
        $response->assertSee('المريض يعاني من حرارة مرتفعة');
    }

    public function test_staff_with_permission_can_view_pending_approvals_screen(): void
    {
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '18:00:00',
            'end_time' => '18:30:00',
            'status' => 'pending',
            'consultation_type' => 'clinic',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->staffWithPerm, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->get('/mobile/doctor-admin/pending-approvals');

        $response->assertStatus(200);
        $response->assertSee('اعتمادات الحجوزات المعلقة');
        $response->assertSee('أحمد إبراهيم الشناوي');
    }

    public function test_doctor_can_approve_pending_appointment(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '18:00:00',
            'end_time' => '18:30:00',
            'status' => 'pending',
            'consultation_type' => 'clinic',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson("/mobile/doctor-admin/appointments/{$appointment->id}/approve");

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertEquals('confirmed', $appointment->fresh()->status);
    }

    public function test_doctor_can_reject_pending_appointment_with_reason(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '18:00:00',
            'end_time' => '18:30:00',
            'status' => 'pending',
            'consultation_type' => 'clinic',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->postJson("/mobile/doctor-admin/appointments/{$appointment->id}/reject", [
                'reason' => 'الطبيب في مؤتمر علمي خارج العيادة',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $fresh = $appointment->fresh();
        $this->assertEquals('rejected', $fresh->status);
        $this->assertEquals('الطبيب في مؤتمر علمي خارج العيادة', $fresh->rejection_reason);
    }

    public function test_doctor_cannot_approve_or_reject_appointment_from_another_clinic(): void
    {
        $appointmentA = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '18:00:00',
            'end_time' => '18:30:00',
            'status' => 'pending',
            'consultation_type' => 'clinic',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->doctorB, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicB->id])
            ->postJson("/mobile/doctor-admin/appointments/{$appointmentA->id}/approve");

        $response->assertStatus(404);
        $this->assertEquals('pending', $appointmentA->fresh()->status);
    }

    public function test_doctor_can_view_clinic_calendar_and_future_appointments(): void
    {
        $futureDate = Carbon::today()->addDays(5)->toDateString();

        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => $futureDate,
            'start_time' => '19:00:00',
            'end_time' => '19:30:00',
            'status' => 'confirmed',
            'consultation_type' => 'clinic',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->get("/mobile/doctor-admin/calendar?date={$futureDate}");

        $response->assertStatus(200);
        $response->assertSee('رزنامة مواعيد العيادة');
        $response->assertSee('أحمد إبراهيم الشناوي');
        $response->assertSee('كشف واستشارة أطفال');
    }

    public function test_calendar_shows_staff_what_a_patient_paid_and_still_owes(): void
    {
        $date = Carbon::today()->addDays(4)->toDateString();
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => $date,
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'status' => 'confirmed',
            'consultation_type' => 'clinic',
            'payment_method' => 'paymob_card',
            'payment_status' => 'partial_paid',
            'paid_amount' => 150,
            'deposit_amount' => 150,
            'remaining_amount' => 150,
        ]);

        $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->get("/mobile/doctor-admin/calendar?date={$date}")
            ->assertOk()
            ->assertSee('دفع عربون 150 ج.م · متبقٍ عليه 150 ج.م', false);

        $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->getJson("/mobile/doctor-admin/calendar/events?date={$date}")
            ->assertOk()
            ->assertJsonFragment(['remaining_amount' => 150.0, 'payment_line' => 'دفع عربون 150 ج.م · متبقٍ عليه 150 ج.م']);

        // Once fully paid, the line says so.
        $appointment->update(['payment_status' => 'paid', 'paid_amount' => 300, 'remaining_amount' => 0]);
        $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->get("/mobile/doctor-admin/calendar?date={$date}")
            ->assertOk()
            ->assertSee('مدفوع بالكامل 300 ج.م', false);
    }

    public function test_doctor_can_query_calendar_day_events_via_ajax(): void
    {
        $targetDate = Carbon::today()->addDays(3)->toDateString();

        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => $targetDate,
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'status' => 'confirmed',
            'consultation_type' => 'clinic',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->getJson("/mobile/doctor-admin/calendar/events?date={$targetDate}");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'date' => $targetDate,
            'count' => 1,
        ]);
        $response->assertJsonFragment([
            'patient_name' => 'أحمد إبراهيم الشناوي',
            'status' => 'confirmed',
        ]);
    }

    public function test_doctor_dashboard_displays_pending_approvals_count_and_link(): void
    {
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '18:00:00',
            'end_time' => '18:30:00',
            'status' => 'pending',
            'consultation_type' => 'clinic',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->doctorA, 'staff')
            ->withSession(['active_clinic_id' => $this->clinicA->id])
            ->get('/mobile/doctor-admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('اعتمادات الحجوزات المعلقة');
        $response->assertSee('رزنامة مواعيد العيادة المستقبلية');
    }
}
