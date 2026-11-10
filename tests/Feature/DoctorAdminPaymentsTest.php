<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoctorAdminPaymentsTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;
    protected Clinic $clinicB;
    protected ClinicStaff $doctorA;
    protected ClinicStaff $doctorB;
    protected ClinicStaff $secretaryA;
    protected ClinicStaff $nurseA;
    protected Branch $branchA;
    protected Branch $branchB;
    protected Patient $patientA;
    protected Service $serviceA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinicA = Clinic::create([
            'name' => 'عيادة الأمل التخصصية',
            'doctor_name' => 'د. خالد عبد الرحمن',
            'doctor_phone' => '01011112222',
            'primary_color' => '#0284c7',
            'slug' => 'hope-clinic-test',
            'status' => 'active',
        ]);

        $this->clinicB = Clinic::create([
            'name' => 'عيادة السلام',
            'doctor_name' => 'د. محمود سامي',
            'doctor_phone' => '01033334444',
            'primary_color' => '#10b981',
            'slug' => 'salam-clinic-test',
            'status' => 'active',
        ]);

        $this->branchA = Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'فرع المعادي الرئيسي',
            'phone' => '01011112223',
            'address' => 'القاهرة، المعادي',
            'is_active' => true,
        ]);

        $this->branchB = Branch::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'فرع المهندسين',
            'phone' => '01033334445',
            'address' => 'الجيزة، المهندسين',
            'is_active' => true,
        ]);

        $this->serviceA = Service::create([
            'clinic_id' => $this->clinicA->id,
            'title' => 'كشف استشاري قلب وقسطرة',
            'price' => 500.00,
            'is_active' => true,
        ]);

        $this->patientA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'يوسف إبراهيم',
            'phone' => '01222223333',
            'password' => bcrypt('password123'),
        ]);

        $doctorRoleA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طبيب معالج',
            'is_default' => true,
        ]);

        $this->doctorA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'role_id' => $doctorRoleA->id,
            'name' => 'د. خالد عبد الرحمن',
            'email' => 'khaled@example.com',
            'phone' => '01011112222',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $doctorRoleB = Role::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'طبيب معالج',
            'is_default' => true,
        ]);

        $this->doctorB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'branch_id' => $this->branchB->id,
            'role_id' => $doctorRoleB->id,
            'name' => 'د. محمود سامي',
            'email' => 'mahmoud@example.com',
            'phone' => '01033334444',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        // Permissions and roles for staff
        $viewPaymentsPerm = Permission::firstOrCreate(
            ['key' => 'view_payments'],
            ['name' => 'عرض السجلات والتقارير المالية', 'is_active' => true]
        );

        $secRole = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'سكرتارية',
            'is_default' => false,
        ]);
        $secRole->permissions()->sync([$viewPaymentsPerm->id]);

        $this->secretaryA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'role_id' => $secRole->id,
            'name' => 'أ. سارة الموظفة',
            'email' => 'sara_sec@example.com',
            'phone' => '01511112222',
            'password' => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active' => true,
        ]);

        $nurseRole = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'تمريض',
            'is_default' => false,
        ]);

        $this->nurseA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'role_id' => $nurseRole->id,
            'name' => 'ممرضة نهى',
            'email' => 'noha_nurse@example.com',
            'phone' => '01211112222',
            'password' => bcrypt('password123'),
            'staff_type' => 'nurse',
            'is_active' => true,
        ]);
    }

    public function test_doctor_can_view_payments_screen_with_real_database_records(): void
    {
        // 1. Create real appointments and payments for Clinic A
        $apt1 = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        $payment1 = Payment::create([
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $apt1->id,
            'patient_id' => $this->patientA->id,
            'amount' => 500.00,
            'currency' => 'EGP',
            'transaction_id' => 'TXN-REAL-1001',
            'status' => 'paid',
            'paid_at' => Carbon::now()->subHour(),
        ]);

        $apt2 = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
        ]);

        $payment2 = Payment::create([
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $apt2->id,
            'patient_id' => $this->patientA->id,
            'amount' => 300.00,
            'currency' => 'EGP',
            'transaction_id' => 'TXN-REAL-1002',
            'status' => 'refunded',
            'refunded_amount' => 300.00,
            'paid_at' => Carbon::now()->subHours(2),
        ]);

        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
        ->get(route('mobile.doctor-admin.payments'));

        $response->assertOk();

        // Must display the real payments and data
        $response->assertSee('TXN-REAL-1001');
        $response->assertSee('TXN-REAL-1002');
        $response->assertSee('يوسف إبراهيم');
        $response->assertSee('كشف استشاري قلب وقسطرة');
        $response->assertSee('فرع المعادي الرئيسي');
        $response->assertSee('500 ج.م');
        $response->assertSee('300 ج.م');

        // Verify summary values
        $response->assertSee('500'); // paid
        $response->assertSee('300'); // refunded

        // Must NOT see hardcoded mock data
        $response->assertDontSee('PAY-2026-0182');
        $response->assertDontSee('112,350');
        $response->assertDontSee('الطفل آدم أحمد (الأم: ندى)');
    }

    public function test_payments_are_isolated_between_clinics(): void
    {
        $patientB = Patient::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'مريض عيادة باء',
            'phone' => '01299998888',
            'password' => bcrypt('password123'),
        ]);

        $aptB = Appointment::create([
            'clinic_id' => $this->clinicB->id,
            'branch_id' => $this->branchB->id,
            'patient_id' => $patientB->id,
            'clinic_staff_id' => $this->doctorB->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'confirmed',
        ]);

        Payment::create([
            'clinic_id' => $this->clinicB->id,
            'appointment_id' => $aptB->id,
            'patient_id' => $patientB->id,
            'amount' => 9999.00,
            'currency' => 'EGP',
            'transaction_id' => 'TXN-CLINIC-B-9999',
            'status' => 'paid',
            'paid_at' => Carbon::now(),
        ]);

        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
        ->get(route('mobile.doctor-admin.payments'));

        $response->assertOk();
        $response->assertDontSee('TXN-CLINIC-B-9999');
        $response->assertDontSee('مريض عيادة باء');
        $response->assertDontSee('9,999');
    }

    public function test_authorized_staff_with_view_payments_permission_can_access(): void
    {
        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_staff_id' => $this->secretaryA->id,
        ])->actingAs($this->secretaryA, 'staff')
        ->get(route('mobile.doctor-admin.payments'));

        $response->assertOk();
    }

    public function test_unauthorized_staff_without_permission_is_forbidden_403(): void
    {
        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_staff_id' => $this->nurseA->id,
        ])->actingAs($this->nurseA, 'staff')
        ->get(route('mobile.doctor-admin.payments'));

        $response->assertStatus(403);
    }

    public function test_staff_from_another_clinic_cannot_access_foreign_clinic_payments(): void
    {
        // Secretary from Clinic A trying to access Clinic B
        $response = $this->withSession([
            'active_clinic_id' => $this->clinicB->id,
            'active_staff_id' => $this->secretaryA->id,
        ])->withHeader('X-Clinic-ID', (string) $this->clinicB->id)
        ->actingAs($this->secretaryA, 'staff')
        ->get(route('mobile.doctor-admin.payments'));

        $response->assertStatus(403);
    }

    public function test_empty_state_renders_cleanly_when_no_payments_exist(): void
    {
        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
        ->get(route('mobile.doctor-admin.payments'));

        $response->assertOk();
        $response->assertSee('لا توجد عمليات دفع مسجلة');
        $response->assertDontSee('PAY-2026-0182');
    }

    public function test_doctor_can_view_revenue_report_screen_with_real_database_records(): void
    {
        $apt1 = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        Payment::create([
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $apt1->id,
            'patient_id' => $this->patientA->id,
            'amount' => 750.00,
            'currency' => 'EGP',
            'transaction_id' => 'TXN-REV-750',
            'status' => 'paid',
            'paid_at' => Carbon::now(),
        ]);

        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
        ->get(route('mobile.doctor-admin.revenue-report'));

        $response->assertOk();
        $response->assertSee('تقرير الإيرادات');
        $response->assertSee('750 ج.م');
        $response->assertSee('كشف استشاري قلب وقسطرة');
        $response->assertDontSee('132,300');
    }
}
