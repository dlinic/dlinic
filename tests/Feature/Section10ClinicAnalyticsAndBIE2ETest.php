<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Appointment\Models\Appointment;
use Modules\Appointment\Models\Service;
use Modules\Clinic\Models\StoreOrder;
use Tests\TestCase;

class Section10ClinicAnalyticsAndBIE2ETest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;
    protected Clinic $clinicB;
    protected ClinicStaff $doctorStaffA;
    protected ClinicStaff $doctorStaffB;
    protected ClinicStaff $secretaryStaffA;
    protected ClinicStaff $nurseStaffA;
    protected Patient $patientA;
    protected Patient $patientB;
    protected Branch $branchA1;
    protected Branch $branchA2;
    protected Service $serviceA;
    protected Role $secretaryRoleA;
    protected Role $nurseRoleA;
    protected Permission $permViewAnalytics;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Patient/database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Clinic/database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Appointment/database/migrations/tenant']);

        $specialty = Specialty::firstOrCreate(
            ['slug' => 'general-medicine'],
            ['name' => 'الطب العام والباطنة']
        );

        // 1. Clinics
        $this->clinicA = Clinic::factory()->create([
            'name' => 'عيادة الشفاء المركزية',
            'specialty_id' => $specialty->id,
        ]);

        $this->clinicB = Clinic::factory()->create([
            'name' => 'عيادة النور الخارجية',
            'specialty_id' => $specialty->id,
        ]);

        // 2. Branches
        $this->branchA1 = Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'فرع المهندسين',
            'address' => 'شارع جامعة الدول، المهندسين',
            'phone' => '0233445566',
            'is_active' => true,
        ]);

        $this->branchA2 = Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'فرع التجمع الخامس',
            'address' => 'شارع التسعين الشمالي، التجمع الخامس',
            'phone' => '0222334455',
            'is_active' => true,
        ]);

        // 3. Service
        $this->serviceA = Service::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA1->id,
            'title' => 'كشف استشاري تخصصي',
            'price' => 300.00,
            'estimated_duration' => '30',
            'is_active' => true,
        ]);

        // 4. Patients
        $userPatA = User::factory()->create(['name' => 'محمد أحمد الصابر', 'phone' => '01011112222']);
        $this->patientA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'user_id' => $userPatA->id,
            'name' => 'محمد أحمد الصابر',
            'phone' => '01011112222',
        ]);

        $userPatB = User::factory()->create(['name' => 'خالد إبراهيم', 'phone' => '01033334444']);
        $this->patientB = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'user_id' => $userPatB->id,
            'name' => 'خالد إبراهيم',
            'phone' => '01033334444',
        ]);

        // 5. Doctor Staff for Clinic A
        $docUserA = User::factory()->create(['name' => 'د. عاصم الشناوي', 'phone' => '01122334455']);
        $doctorRole = Role::firstOrCreate(['name' => 'طبيب معالج']);
        $this->doctorStaffA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'user_id' => $docUserA->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. عاصم الشناوي',
            'phone' => '01122334455',
            'email' => 'asem@alshifa.test',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        // 6. Doctor Staff for Clinic B
        $docUserB = User::factory()->create(['name' => 'د. كريم سليم', 'phone' => '01233445566']);
        $this->doctorStaffB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'user_id' => $docUserB->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. كريم سليم',
            'phone' => '01233445566',
            'email' => 'karim@alnoor.test',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        // 7. Secretary with Analytics Permission
        $this->permViewAnalytics = Permission::firstOrCreate(
            ['key' => 'view_analytics'],
            ['name' => 'عرض التقارير والتحليلات', 'module' => 'analytics', 'is_active' => true]
        );
        $this->secretaryRoleA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'سكرتارية تنفيذية مع صلاحية تحليلات',
        ]);
        $this->secretaryRoleA->permissions()->attach($this->permViewAnalytics->id);

        $secUser = User::factory()->create(['name' => 'مروة السكرتيرة', 'phone' => '01077778888']);
        $this->secretaryStaffA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'user_id' => $secUser->id,
            'role_id' => $this->secretaryRoleA->id,
            'name' => 'مروة السكرتيرة',
            'phone' => '01077778888',
            'email' => 'marwa@alshifa.test',
            'password' => bcrypt('password123'),
            'staff_type' => 'secretary',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        // 8. Nurse without Analytics Permission
        $this->nurseRoleA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'تمريض بدون تحليلات',
        ]);
        $nurseUser = User::factory()->create(['name' => 'سارة التمريض', 'phone' => '01099990000']);
        $this->nurseStaffA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'user_id' => $nurseUser->id,
            'role_id' => $this->nurseRoleA->id,
            'name' => 'سارة التمريض',
            'phone' => '01099990000',
            'email' => 'sara@alshifa.test',
            'password' => bcrypt('password123'),
            'staff_type' => 'nurse',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);
    }

    public function test_doctor_can_access_analytics_dashboard_view(): void
    {
        $response = $this->actingAs($this->doctorStaffA, 'staff')
            ->get(route('mobile.doctor-admin.analytics'));

        $response->assertOk();
        $response->assertViewIs('mobile.doctor-admin.analytics');
        $response->assertViewHas('data');
        $response->assertSee('لوحة التقارير والذكاء الإداري');
        $response->assertSee('الملخص التشغيلي');
    }

    public function test_staff_with_analytics_permission_can_access_dashboard(): void
    {
        $response = $this->actingAs($this->secretaryStaffA, 'staff')
            ->get(route('mobile.doctor-admin.analytics'));

        $response->assertOk();
        $response->assertViewIs('mobile.doctor-admin.analytics');
    }

    public function test_staff_without_analytics_permission_is_forbidden(): void
    {
        $response = $this->actingAs($this->nurseStaffA, 'staff')
            ->get(route('mobile.doctor-admin.analytics'));

        $response->assertForbidden();
    }

    public function test_tenant_isolation_doctor_cannot_view_foreign_clinic_analytics(): void
    {
        // Doctor B tries to access Clinic A with explicit X-Clinic-ID
        $response = $this->actingAs($this->doctorStaffB, 'staff')
            ->withHeaders(['X-Clinic-ID' => (string) $this->clinicA->id])
            ->get(route('mobile.doctor-admin.analytics'));

        // Strict tenant isolation blocks access to foreign clinic
        $response->assertForbidden();
    }

    public function test_operational_kpis_calculation_accuracy(): void
    {
        $today = Carbon::today()->toDateString();

        // 5 Completed
        for ($i = 0; $i < 5; $i++) {
            Appointment::create([
                'clinic_id' => $this->clinicA->id,
                'branch_id' => $this->branchA1->id,
                'patient_id' => $this->patientA->id,
                'clinic_staff_id' => $this->doctorStaffA->id,
                'service_id' => $this->serviceA->id,
                'appointment_date' => $today,
                'start_time' => '10:00',
                'end_time' => '10:30',
                'status' => 'completed',
                'payment_status' => 'paid',
                'paid_amount' => 300.00,
            ]);
        }

        // 2 Cancelled
        for ($i = 0; $i < 2; $i++) {
            Appointment::create([
                'clinic_id' => $this->clinicA->id,
                'branch_id' => $this->branchA1->id,
                'patient_id' => $this->patientB->id,
                'clinic_staff_id' => $this->doctorStaffA->id,
                'service_id' => $this->serviceA->id,
                'appointment_date' => $today,
                'start_time' => '11:00',
                'end_time' => '11:30',
                'status' => 'cancelled',
            ]);
        }

        // 1 No-Show
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA1->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorStaffA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => $today,
            'start_time' => '12:00',
            'end_time' => '12:30',
            'status' => 'no_show',
        ]);

        // 2 Confirmed
        for ($i = 0; $i < 2; $i++) {
            Appointment::create([
                'clinic_id' => $this->clinicA->id,
                'branch_id' => $this->branchA1->id,
                'patient_id' => $this->patientB->id,
                'clinic_staff_id' => $this->doctorStaffA->id,
                'service_id' => $this->serviceA->id,
                'appointment_date' => $today,
                'start_time' => '13:00',
                'end_time' => '13:30',
                'status' => 'confirmed',
            ]);
        }

        // Total = 10 appointments
        $response = $this->actingAs($this->doctorStaffA, 'staff')
            ->getJson(route('mobile.doctor-admin.analytics', ['period' => 'all']));

        $response->assertOk();
        $data = $response->json('data');

        $this->assertEquals(10, $data['kpis']['total_appointments']);
        $this->assertEquals(5, $data['kpis']['completed_count']);
        $this->assertEquals(50.0, $data['kpis']['completion_rate']);
        $this->assertEquals(2, $data['kpis']['cancelled_count']);
        $this->assertEquals(20.0, $data['kpis']['cancellation_rate']);
        $this->assertEquals(1, $data['kpis']['no_show_count']);
        $this->assertEquals(10.0, $data['kpis']['no_show_rate']);
    }

    public function test_peak_hours_distribution_correctly_buckets_appointments(): void
    {
        $today = Carbon::today()->toDateString();

        // Morning (09:00)
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA1->id,
            'patient_id' => $this->patientA->id,
            'appointment_date' => $today,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status' => 'completed',
        ]);

        // Afternoon (14:30)
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA1->id,
            'patient_id' => $this->patientA->id,
            'appointment_date' => $today,
            'start_time' => '14:30:00',
            'end_time' => '15:00:00',
            'status' => 'completed',
        ]);

        // Evening (18:15)
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA1->id,
            'patient_id' => $this->patientA->id,
            'appointment_date' => $today,
            'start_time' => '18:15:00',
            'end_time' => '18:45:00',
            'status' => 'completed',
        ]);

        // Night (21:00)
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA1->id,
            'patient_id' => $this->patientA->id,
            'appointment_date' => $today,
            'start_time' => '21:00:00',
            'end_time' => '21:30:00',
            'status' => 'completed',
        ]);

        $response = $this->actingAs($this->doctorStaffA, 'staff')
            ->getJson(route('mobile.doctor-admin.analytics', ['period' => 'all']));

        $response->assertOk();
        $slots = $response->json('data.peak_hours.slots');

        $this->assertEquals(1, $slots['morning']['count']);
        $this->assertEquals(1, $slots['afternoon']['count']);
        $this->assertEquals(1, $slots['evening']['count']);
        $this->assertEquals(1, $slots['night']['count']);
        $this->assertEquals(25.0, $slots['morning']['percentage']);
    }

    public function test_peak_days_distribution_groups_by_day_of_week(): void
    {
        // 2026-11-14 is Saturday
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA1->id,
            'patient_id' => $this->patientA->id,
            'appointment_date' => '2026-11-14',
            'start_time' => '10:00',
            'end_time' => '10:30',
            'status' => 'completed',
        ]);

        // 2026-11-16 is Monday
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA1->id,
            'patient_id' => $this->patientB->id,
            'appointment_date' => '2026-11-16',
            'start_time' => '11:00',
            'end_time' => '11:30',
            'status' => 'completed',
        ]);

        $response = $this->actingAs($this->doctorStaffA, 'staff')
            ->getJson(route('mobile.doctor-admin.analytics', ['period' => 'all']));

        $response->assertOk();
        $days = $response->json('data.peak_days.days');

        $this->assertEquals(1, $days['saturday']['count']);
        $this->assertEquals(1, $days['monday']['count']);
        $this->assertEquals(0, $days['friday']['count']);
    }

    public function test_patient_retention_accurately_distinguishes_new_vs_returning_patients(): void
    {
        $currentDate = Carbon::now()->startOfMonth()->addDays(5)->toDateString();
        $priorOldDate = Carbon::now()->subMonths(3)->toDateString();

        // Patient A had an old appointment 3 months ago (Returning patient)
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA1->id,
            'patient_id' => $this->patientA->id,
            'appointment_date' => $priorOldDate,
            'start_time' => '10:00',
            'end_time' => '10:30',
            'status' => 'completed',
        ]);

        // Patient A has an appointment this month
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA1->id,
            'patient_id' => $this->patientA->id,
            'appointment_date' => $currentDate,
            'start_time' => '11:00',
            'end_time' => '11:30',
            'status' => 'completed',
        ]);

        // Patient B has their first ever appointment this month (New patient)
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA1->id,
            'patient_id' => $this->patientB->id,
            'appointment_date' => $currentDate,
            'start_time' => '12:00',
            'end_time' => '12:30',
            'status' => 'completed',
        ]);

        $response = $this->actingAs($this->doctorStaffA, 'staff')
            ->getJson(route('mobile.doctor-admin.analytics', ['period' => 'this_month']));

        $response->assertOk();
        $retention = $response->json('data.patient_retention');

        $this->assertEquals(2, $retention['unique_patients']);
        $this->assertEquals(1, $retention['new_patients_count']);
        $this->assertEquals(50.0, $retention['new_patients_rate']);
        $this->assertEquals(1, $retention['returning_patients_count']);
        $this->assertEquals(50.0, $retention['returning_patients_rate']);
    }

    public function test_multi_channel_revenue_aggregates_clinic_telehealth_and_store_orders(): void
    {
        $today = Carbon::today()->toDateString();

        // 1. In-clinic consultation: 400.00
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA1->id,
            'patient_id' => $this->patientA->id,
            'consultation_type' => 'in_clinic',
            'appointment_date' => $today,
            'start_time' => '10:00',
            'end_time' => '10:30',
            'status' => 'completed',
            'payment_status' => 'paid',
            'paid_amount' => 400.00,
        ]);

        // 2. Telehealth consultation: 250.00
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA1->id,
            'patient_id' => $this->patientB->id,
            'consultation_type' => 'video',
            'appointment_date' => $today,
            'start_time' => '12:00',
            'end_time' => '12:30',
            'status' => 'completed',
            'payment_status' => 'paid',
            'paid_amount' => 250.00,
        ]);

        // 3. Clinic Store product order: 150.00
        StoreOrder::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'order_number' => 'ORD-TEST-1001',
            'customer_name' => 'محمد أحمد الصابر',
            'customer_phone' => '01011112222',
            'delivery_address' => 'شارع النصر، المعادي، القاهرة',
            'subtotal' => 120.00,
            'shipping' => 30.00,
            'total' => 150.00,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'status' => 'delivered',
        ]);

        $response = $this->actingAs($this->doctorStaffA, 'staff')
            ->getJson(route('mobile.doctor-admin.analytics', ['period' => 'all']));

        $response->assertOk();
        $rev = $response->json('data.revenue');

        $this->assertEquals(400.00, $rev['in_clinic_total']);
        $this->assertEquals(250.00, $rev['telehealth_total']);
        $this->assertEquals(650.00, $rev['appointments_total']);
        $this->assertEquals(150.00, $rev['store_total']);
        $this->assertEquals(800.00, $rev['gross_total']);
        $this->assertEquals(1, $rev['store_orders_count']);
    }

    public function test_branch_filter_isolates_branch_specific_analytics(): void
    {
        $today = Carbon::today()->toDateString();

        // 3 Appointments at Branch A1
        for ($i = 0; $i < 3; $i++) {
            Appointment::create([
                'clinic_id' => $this->clinicA->id,
                'branch_id' => $this->branchA1->id,
                'patient_id' => $this->patientA->id,
                'appointment_date' => $today,
                'start_time' => '10:00',
                'end_time' => '10:30',
                'status' => 'completed',
                'payment_status' => 'paid',
                'paid_amount' => 300.00,
            ]);
        }

        // 2 Appointments at Branch A2
        for ($i = 0; $i < 2; $i++) {
            Appointment::create([
                'clinic_id' => $this->clinicA->id,
                'branch_id' => $this->branchA2->id,
                'patient_id' => $this->patientB->id,
                'appointment_date' => $today,
                'start_time' => '14:00',
                'end_time' => '14:30',
                'status' => 'completed',
                'payment_status' => 'paid',
                'paid_amount' => 200.00,
            ]);
        }

        // Filter by Branch A1
        $response = $this->actingAs($this->doctorStaffA, 'staff')
            ->getJson(route('mobile.doctor-admin.analytics', [
                'branch_id' => $this->branchA1->id,
                'period' => 'all',
            ]));

        $response->assertOk();
        $data = $response->json('data');

        $this->assertEquals(3, $data['kpis']['total_appointments']);
        $this->assertEquals(900.00, $data['revenue']['in_clinic_total']);
    }

    public function test_custom_date_range_filters_accurately(): void
    {
        // Inside May 2026
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA1->id,
            'patient_id' => $this->patientA->id,
            'appointment_date' => '2026-05-15',
            'start_time' => '10:00',
            'end_time' => '10:30',
            'status' => 'completed',
        ]);

        // Outside May (June 2026)
        Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA1->id,
            'patient_id' => $this->patientA->id,
            'appointment_date' => '2026-06-15',
            'start_time' => '10:00',
            'end_time' => '10:30',
            'status' => 'completed',
        ]);

        $response = $this->actingAs($this->doctorStaffA, 'staff')
            ->getJson(route('mobile.doctor-admin.analytics', [
                'start_date' => '2026-05-01',
                'end_date'   => '2026-05-31',
            ]));

        $response->assertOk();
        $this->assertEquals(1, $response->json('data.kpis.total_appointments'));
    }

    public function test_json_api_response_schema(): void
    {
        $response = $this->actingAs($this->doctorStaffA, 'staff')
            ->getJson(route('mobile.doctor-admin.analytics'));

        $response->assertOk();
        $response->assertJsonStructure([
            'success',
            'data' => [
                'period',
                'selected_period',
                'kpis' => [
                    'total_appointments',
                    'completed_count',
                    'completion_rate',
                    'cancelled_count',
                    'cancellation_rate',
                    'no_show_count',
                    'no_show_rate',
                    'attendance_rate',
                    'telehealth_count',
                    'in_clinic_count',
                ],
                'peak_hours' => [
                    'slots' => [
                        'morning',
                        'afternoon',
                        'evening',
                        'night',
                    ],
                    'total_timed',
                    'busiest_slot_key',
                    'busiest_slot_label',
                ],
                'peak_days' => [
                    'days' => [
                        'saturday',
                        'sunday',
                        'monday',
                        'tuesday',
                        'wednesday',
                        'thursday',
                        'friday',
                    ],
                    'busiest_day_key',
                    'busiest_day_label',
                ],
                'patient_retention' => [
                    'unique_patients',
                    'new_patients_count',
                    'new_patients_rate',
                    'returning_patients_count',
                    'returning_patients_rate',
                ],
                'revenue' => [
                    'gross_total',
                    'gross_total_fmt',
                    'in_clinic_total',
                    'telehealth_total',
                    'store_total',
                ],
                'top_services',
                'branch_performance',
            ],
        ]);
    }
}
