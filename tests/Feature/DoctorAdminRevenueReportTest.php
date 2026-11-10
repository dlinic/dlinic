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

class DoctorAdminRevenueReportTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;
    protected Clinic $clinicB;
    protected Branch $branchMain;
    protected Branch $branchBranch2;
    protected ClinicStaff $doctor;
    protected ClinicStaff $secretaryWithPermission;
    protected ClinicStaff $secretaryBilling;
    protected ClinicStaff $nurseWithoutPermission;
    protected ClinicStaff $inactiveStaff;
    protected Patient $patient;
    protected Service $serviceConsultation;
    protected Service $serviceProcedure;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinicA = Clinic::create([
            'name'          => 'عيادة الأمل التخصصية',
            'slug'          => 'hope-clinic',
            'status'        => 'active',
            'doctor_name'   => 'د. عمر الألفي',
            'doctor_phone'  => '01011112222',
            'currency'      => 'EGP',
            'primary_color' => '#0284c7',
        ]);

        $this->clinicB = Clinic::create([
            'name'          => 'عيادة النور',
            'slug'          => 'nour-clinic',
            'status'        => 'active',
            'doctor_name'   => 'د. حازم',
            'doctor_phone'  => '01099998888',
            'currency'      => 'EGP',
            'primary_color' => '#10b981',
        ]);

        $this->branchMain = Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name'      => 'الفرع الرئيسي - المعادي',
            'address'   => 'القاهرة - المعادي شارع 9',
            'phone'     => '01000000001',
            'status'    => 'active',
        ]);

        $this->branchBranch2 = Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name'      => 'فرع المهندسين',
            'address'   => 'الجيزة - المهندسين شارع جامعة الدول',
            'phone'     => '01000000002',
            'status'    => 'active',
        ]);

        // Permissions
        $viewPaymentsPerm = Permission::firstOrCreate(
            ['key' => 'view_payments'],
            ['name' => 'عرض السجلات والتقارير المالية', 'is_active' => true]
        );
        $manageBillingPerm = Permission::firstOrCreate(
            ['key' => 'manage_billing'],
            ['name' => 'إدارة الفواتير والمدفوعات', 'is_active' => true]
        );

        // Roles
        $doctorRole = Role::create([
            'clinic_id'  => $this->clinicA->id,
            'name'       => 'طبيب معالج',
            'is_default' => true,
        ]);

        $secRoleWithPerm = Role::create([
            'clinic_id'  => $this->clinicA->id,
            'name'       => 'سكرتارية مالية',
            'is_default' => false,
        ]);
        $secRoleWithPerm->permissions()->sync([$viewPaymentsPerm->id]);

        $secRoleBilling = Role::create([
            'clinic_id'  => $this->clinicA->id,
            'name'       => 'محاسب عيادة',
            'is_default' => false,
        ]);
        $secRoleBilling->permissions()->sync([$manageBillingPerm->id]);

        $nurseRole = Role::create([
            'clinic_id'  => $this->clinicA->id,
            'name'       => 'تمريض',
            'is_default' => false,
        ]);

        // Staff
        $this->doctor = ClinicStaff::create([
            'clinic_id'   => $this->clinicA->id,
            'branch_id'   => $this->branchMain->id,
            'role_id'     => $doctorRole->id,
            'name'        => 'د. عمر الألفي',
            'email'       => 'omar@clinic.test',
            'phone'       => '01011112222',
            'password'    => bcrypt('secret123'),
            'staff_type'  => 'doctor',
            'status'      => 'active',
            'is_active'   => true,
        ]);

        $this->secretaryWithPermission = ClinicStaff::create([
            'clinic_id'   => $this->clinicA->id,
            'branch_id'   => $this->branchMain->id,
            'role_id'     => $secRoleWithPerm->id,
            'name'        => 'سارة المحاسبة',
            'email'       => 'sara@clinic.test',
            'phone'       => '01022223333',
            'password'    => bcrypt('secret123'),
            'staff_type'  => 'secretary',
            'status'      => 'active',
            'is_active'   => true,
        ]);

        $this->secretaryBilling = ClinicStaff::create([
            'clinic_id'   => $this->clinicA->id,
            'branch_id'   => $this->branchMain->id,
            'role_id'     => $secRoleBilling->id,
            'name'        => 'أحمد كاشير',
            'email'       => 'ahmed@clinic.test',
            'phone'       => '01033334444',
            'password'    => bcrypt('secret123'),
            'staff_type'  => 'secretary',
            'status'      => 'active',
            'is_active'   => true,
        ]);

        $this->nurseWithoutPermission = ClinicStaff::create([
            'clinic_id'   => $this->clinicA->id,
            'branch_id'   => $this->branchMain->id,
            'role_id'     => $nurseRole->id,
            'name'        => 'نهى تمريض',
            'email'       => 'noha@clinic.test',
            'phone'       => '01044445555',
            'password'    => bcrypt('secret123'),
            'staff_type'  => 'nurse',
            'status'      => 'active',
            'is_active'   => true,
        ]);

        $this->inactiveStaff = ClinicStaff::create([
            'clinic_id'   => $this->clinicA->id,
            'branch_id'   => $this->branchMain->id,
            'role_id'     => $secRoleWithPerm->id,
            'name'        => 'موظف موقف',
            'email'       => 'inactive@clinic.test',
            'phone'       => '01055556666',
            'password'    => bcrypt('secret123'),
            'staff_type'  => 'secretary',
            'status'      => 'inactive',
            'is_active'   => false,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name'      => 'مريض تجريبي',
            'phone'     => '01066667777',
            'password'  => bcrypt('secret123'),
        ]);

        $this->serviceConsultation = Service::create([
            'clinic_id' => $this->clinicA->id,
            'title'     => 'كشف استشاري تخصصي',
            'price'     => 500.00,
            'is_active' => true,
        ]);

        $this->serviceProcedure = Service::create([
            'clinic_id' => $this->clinicA->id,
            'title'     => 'جلسة تنظيف وتلميع',
            'price'     => 300.00,
            'is_active' => true,
        ]);
    }

    public function test_doctor_can_view_revenue_report_with_real_database_aggregations(): void
    {
        // 1. Create appointments and payments in the current month
        $appt1 = Appointment::create([
            'clinic_id'        => $this->clinicA->id,
            'branch_id'        => $this->branchMain->id,
            'patient_id'       => $this->patient->id,
            'clinic_staff_id'  => $this->doctor->id,
            'service_id'       => $this->serviceConsultation->id,
            'appointment_date' => Carbon::now()->toDateString(),
            'start_time'       => '10:00:00',
            'end_time'         => '10:30:00',
            'status'           => 'confirmed',
        ]);

        Payment::forceCreate([
            'clinic_id'       => $this->clinicA->id,
            'appointment_id'  => $appt1->id,
            'patient_id'      => $this->patient->id,
            'amount'          => 500.00,
            'status'          => 'paid',
            'transaction_id'  => 'TXN-001',
            'paid_at'         => Carbon::now(),
            'created_at'      => Carbon::now(),
        ]);

        $appt2 = Appointment::create([
            'clinic_id'        => $this->clinicA->id,
            'branch_id'        => $this->branchBranch2->id,
            'patient_id'       => $this->patient->id,
            'clinic_staff_id'  => $this->doctor->id,
            'service_id'       => $this->serviceProcedure->id,
            'appointment_date' => Carbon::now()->toDateString(),
            'start_time'       => '11:00:00',
            'end_time'         => '11:30:00',
            'status'           => 'confirmed',
        ]);

        Payment::forceCreate([
            'clinic_id'       => $this->clinicA->id,
            'appointment_id'  => $appt2->id,
            'patient_id'      => $this->patient->id,
            'amount'          => 300.00,
            'status'          => 'paid',
            'transaction_id'  => 'TXN-002',
            'paid_at'         => Carbon::now(),
            'created_at'      => Carbon::now(),
        ]);

        // Pending payment
        Payment::forceCreate([
            'clinic_id'       => $this->clinicA->id,
            'appointment_id'  => $appt1->id,
            'patient_id'      => $this->patient->id,
            'amount'          => 150.00,
            'status'          => 'pending',
            'transaction_id'  => 'TXN-PENDING',
            'created_at'      => Carbon::now(),
        ]);

        $response = $this->withSession(['active_clinic_id' => $this->clinicA->id])
            ->actingAs($this->doctor, 'staff')
            ->get('/mobile/doctor-admin/revenue-report');

        $response->assertStatus(200);
        $response->assertViewIs('mobile.doctor-admin.revenue-report');
        $response->assertViewHas('data');

        $data = $response->viewData('data');

        // Total revenue: 500 + 300 = 800
        $this->assertEquals(800.0, $data['totals']['raw_revenue']);
        $this->assertStringContainsString('800', $data['totals']['revenue']);
        $this->assertEquals(150.0, $data['totals']['raw_pending']);
        $this->assertEquals(2, $data['totals']['appointments']);

        // Service breakdown verification
        $this->assertCount(2, $data['by_service']);
        $servicesMap = collect($data['by_service'])->keyBy('service');
        $this->assertTrue($servicesMap->has('كشف استشاري تخصصي'));
        $this->assertEquals(500.0, $servicesMap['كشف استشاري تخصصي']['raw_revenue']);
        $this->assertTrue($servicesMap->has('جلسة تنظيف وتلميع'));
        $this->assertEquals(300.0, $servicesMap['جلسة تنظيف وتلميع']['raw_revenue']);

        // Branch breakdown verification
        $branchesMap = collect($data['by_branch'])->keyBy('branch');
        $this->assertTrue($branchesMap->has('الفرع الرئيسي - المعادي'));
        $this->assertTrue($branchesMap->has('فرع المهندسين'));
        $this->assertEquals(63, (int) round($branchesMap['الفرع الرئيسي - المعادي']['pct'])); // 500/800 = 62.5% -> 63%
        $this->assertEquals(38, (int) round($branchesMap['فرع المهندسين']['pct'])); // 300/800 = 37.5% -> 38%
    }

    public function test_staff_with_view_payments_permission_can_access(): void
    {
        $response = $this->withSession(['active_clinic_id' => $this->clinicA->id])
            ->actingAs($this->secretaryWithPermission, 'staff')
            ->get('/mobile/doctor-admin/revenue-report');

        $response->assertStatus(200);
    }

    public function test_staff_with_manage_billing_permission_can_access(): void
    {
        $response = $this->withSession(['active_clinic_id' => $this->clinicA->id])
            ->actingAs($this->secretaryBilling, 'staff')
            ->get('/mobile/doctor-admin/revenue-report');

        $response->assertStatus(200);
    }

    public function test_staff_without_permission_is_forbidden(): void
    {
        $response = $this->withSession(['active_clinic_id' => $this->clinicA->id])
            ->actingAs($this->nurseWithoutPermission, 'staff')
            ->get('/mobile/doctor-admin/revenue-report');

        $response->assertStatus(403);
    }

    public function test_inactive_staff_is_forbidden(): void
    {
        $response = $this->withSession(['active_clinic_id' => $this->clinicA->id])
            ->actingAs($this->inactiveStaff, 'staff')
            ->get('/mobile/doctor-admin/revenue-report');

        $response->assertStatus(403);
    }

    public function test_staff_cannot_access_other_clinic_revenue_report(): void
    {
        $response = $this->withSession(['active_clinic_id' => $this->clinicB->id])
            ->withHeader('X-Clinic-ID', (string) $this->clinicB->id)
            ->actingAs($this->secretaryWithPermission, 'staff')
            ->get('/mobile/doctor-admin/revenue-report');

        $response->assertStatus(403);
    }

    public function test_patient_is_redirected_away(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/doctor-admin/revenue-report');

        $response->assertRedirect(route('mobile.home'));
    }

    public function test_period_filter_filters_payments_accurately(): void
    {
        // Payment today
        $apptToday = Appointment::create([
            'clinic_id'        => $this->clinicA->id,
            'branch_id'        => $this->branchMain->id,
            'patient_id'       => $this->patient->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time'       => '09:00:00',
            'end_time'         => '09:30:00',
            'status'           => 'confirmed',
        ]);
        Payment::forceCreate([
            'clinic_id'       => $this->clinicA->id,
            'appointment_id'  => $apptToday->id,
            'patient_id'      => $this->patient->id,
            'amount'          => 400.00,
            'status'          => 'paid',
            'transaction_id'  => 'TXN-TODAY',
            'created_at'      => Carbon::today()->setHour(10),
            'paid_at'         => Carbon::today()->setHour(10),
        ]);

        // Payment last month
        $apptLastMonth = Appointment::create([
            'clinic_id'        => $this->clinicA->id,
            'branch_id'        => $this->branchMain->id,
            'patient_id'       => $this->patient->id,
            'appointment_date' => Carbon::now()->subMonth()->toDateString(),
            'start_time'       => '09:00:00',
            'end_time'         => '09:30:00',
            'status'           => 'confirmed',
        ]);
        Payment::forceCreate([
            'clinic_id'       => $this->clinicA->id,
            'appointment_id'  => $apptLastMonth->id,
            'patient_id'      => $this->patient->id,
            'amount'          => 700.00,
            'status'          => 'paid',
            'transaction_id'  => 'TXN-LAST-MONTH',
            'created_at'      => Carbon::now()->subMonth()->startOfMonth()->addDays(5),
            'paid_at'         => Carbon::now()->subMonth()->startOfMonth()->addDays(5),
        ]);

        // Query today
        $respToday = $this->withSession(['active_clinic_id' => $this->clinicA->id])
            ->actingAs($this->doctor, 'staff')
            ->get('/mobile/doctor-admin/revenue-report?period=today');

        $respToday->assertStatus(200);
        $dataToday = $respToday->viewData('data');
        $this->assertEquals(400.0, $dataToday['totals']['raw_revenue']);

        // Query last month
        $respLastMonth = $this->withSession(['active_clinic_id' => $this->clinicA->id])
            ->actingAs($this->doctor, 'staff')
            ->get('/mobile/doctor-admin/revenue-report?period=last_month');

        $respLastMonth->assertStatus(200);
        $dataLastMonth = $respLastMonth->viewData('data');
        $this->assertEquals(700.0, $dataLastMonth['totals']['raw_revenue']);

        // Query all time
        $respAll = $this->withSession(['active_clinic_id' => $this->clinicA->id])
            ->actingAs($this->doctor, 'staff')
            ->get('/mobile/doctor-admin/revenue-report?period=all');

        $respAll->assertStatus(200);
        $dataAll = $respAll->viewData('data');
        $this->assertEquals(1100.0, $dataAll['totals']['raw_revenue']);
    }

    public function test_branch_filter_filters_payments_accurately(): void
    {
        $apptMain = Appointment::create([
            'clinic_id'        => $this->clinicA->id,
            'branch_id'        => $this->branchMain->id,
            'patient_id'       => $this->patient->id,
            'appointment_date' => Carbon::now()->toDateString(),
            'start_time'       => '09:00:00',
            'end_time'         => '09:30:00',
            'status'           => 'confirmed',
        ]);
        Payment::forceCreate([
            'clinic_id'       => $this->clinicA->id,
            'appointment_id'  => $apptMain->id,
            'patient_id'      => $this->patient->id,
            'amount'          => 600.00,
            'status'          => 'paid',
            'transaction_id'  => 'TXN-MAIN',
            'created_at'      => Carbon::now(),
            'paid_at'         => Carbon::now(),
        ]);

        $apptBr2 = Appointment::create([
            'clinic_id'        => $this->clinicA->id,
            'branch_id'        => $this->branchBranch2->id,
            'patient_id'       => $this->patient->id,
            'appointment_date' => Carbon::now()->toDateString(),
            'start_time'       => '09:00:00',
            'end_time'         => '09:30:00',
            'status'           => 'confirmed',
        ]);
        Payment::forceCreate([
            'clinic_id'       => $this->clinicA->id,
            'appointment_id'  => $apptBr2->id,
            'patient_id'      => $this->patient->id,
            'amount'          => 400.00,
            'status'          => 'paid',
            'transaction_id'  => 'TXN-BR2',
            'created_at'      => Carbon::now(),
            'paid_at'         => Carbon::now(),
        ]);

        // Filter by branch 2
        $response = $this->withSession(['active_clinic_id' => $this->clinicA->id])
            ->actingAs($this->doctor, 'staff')
            ->get('/mobile/doctor-admin/revenue-report?branch_id=' . $this->branchBranch2->id);

        $response->assertStatus(200);
        $data = $response->viewData('data');
        $this->assertEquals(400.0, $data['totals']['raw_revenue']);
        $this->assertCount(1, $data['by_branch']);
        $this->assertEquals('فرع المهندسين', $data['by_branch'][0]['branch']);
    }

    public function test_empty_clinic_returns_clean_zero_data_without_errors(): void
    {
        $roleB = Role::create([
            'clinic_id'  => $this->clinicB->id,
            'name'       => 'طبيب معالج',
            'is_default' => true,
        ]);

        $doctorB = ClinicStaff::create([
            'clinic_id'   => $this->clinicB->id,
            'role_id'     => $roleB->id,
            'name'        => 'د. حازم',
            'email'       => 'hazem@clinic.test',
            'phone'       => '01099998888',
            'password'    => bcrypt('secret123'),
            'staff_type'  => 'doctor',
            'status'      => 'active',
            'is_active'   => true,
        ]);

        $response = $this->withSession(['active_clinic_id' => $this->clinicB->id])
            ->actingAs($doctorB, 'staff')
            ->get('/mobile/doctor-admin/revenue-report');

        $response->assertStatus(200);
        $data = $response->viewData('data');

        $this->assertEquals(0.0, $data['totals']['raw_revenue']);
        $this->assertEquals(0, $data['totals']['appointments']);
        $this->assertEmpty($data['by_service']);
    }

    public function test_revenue_report_returns_json_when_requested_via_ajax(): void
    {
        $response = $this->withSession(['active_clinic_id' => $this->clinicA->id])
            ->actingAs($this->doctor, 'staff')
            ->getJson('/mobile/doctor-admin/revenue-report');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'period',
                    'totals' => [
                        'revenue',
                        'paid',
                        'pending',
                        'refunded',
                        'failed',
                        'appointments',
                    ],
                    'by_service',
                    'by_branch',
                ],
            ]);
    }
}
