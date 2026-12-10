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
use App\Services\Mobile\DoctorAdminHubService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Payment\Services\PaymentStateMachine;
use Tests\TestCase;

class Section7FinanceAndDoctorWalletE2ETest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;
    protected Clinic $clinicB;
    protected ClinicStaff $doctorA;
    protected ClinicStaff $doctorB;
    protected ClinicStaff $secretaryA;
    protected Branch $branchA;
    protected Branch $branchB;
    protected Patient $patientA;
    protected Service $serviceA;
    protected Role $doctorRoleA;
    protected Role $secretaryRoleA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinicA = Clinic::create([
            'name' => 'عيادة الشروق التخصصية',
            'doctor_name' => 'د. حسام كمال',
            'doctor_phone' => '01011112222',
            'primary_color' => '#0284c7',
            'slug' => 'al-shorouk-clinic',
            'status' => 'active',
        ]);

        $this->clinicB = Clinic::create([
            'name' => 'عيادة النخيل المنفصلة',
            'doctor_name' => 'د. عماد فوزي',
            'doctor_phone' => '01033334444',
            'primary_color' => '#10b981',
            'slug' => 'al-nakheel-clinic',
            'status' => 'active',
        ]);

        $this->branchA = Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'الفرع الرئيسي - مصر الجديدة',
            'phone' => '0224110000',
            'address' => 'شارع الميرغني، مصر الجديدة',
            'status' => 'active',
        ]);

        $this->branchB = Branch::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'فرع مدينة نصر',
            'phone' => '0226770000',
            'address' => 'شارع عباس العقاد، مدينة نصر',
            'status' => 'active',
        ]);

        $this->serviceA = Service::create([
            'clinic_id' => $this->clinicA->id,
            'title' => 'كشف استشاري جلدية وتجميل',
            'price' => 400.00,
            'is_active' => true,
        ]);

        $this->patientA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'عمر سليم',
            'phone' => '01233445566',
            'gender' => 'male',
        ]);

        $this->doctorRoleA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طبيب استشاري',
            'is_default' => true,
        ]);

        $this->secretaryRoleA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'استقبال وحسابات',
            'is_default' => false,
        ]);

        $permManageAppointments = Permission::firstOrCreate(
            ['key' => 'manage_appointments'],
            ['name' => 'إدارة المواعيد', 'is_active' => true]
        );
        $permViewPayments = Permission::firstOrCreate(
            ['key' => 'view_payments'],
            ['name' => 'عرض المدفوعات والتقارير المالية', 'is_active' => true]
        );
        $permManageBilling = Permission::firstOrCreate(
            ['key' => 'manage_billing'],
            ['name' => 'إدارة الفواتير واسترداد الأموال', 'is_active' => true]
        );

        $this->doctorRoleA->permissions()->sync([
            $permManageAppointments->id,
            $permViewPayments->id,
            $permManageBilling->id,
        ]);
        $this->secretaryRoleA->permissions()->sync([
            $permManageAppointments->id,
            $permViewPayments->id,
        ]);

        $this->doctorA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'role_id' => $this->doctorRoleA->id,
            'name' => 'د. حسام كمال',
            'email' => 'dr.hossam@shorouk.test',
            'phone' => '01011112222',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->secretaryA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'role_id' => $this->secretaryRoleA->id,
            'name' => 'أمنية عادل',
            'email' => 'omnia@shorouk.test',
            'phone' => '01077778888',
            'password' => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active' => true,
        ]);

        $roleDoctorB = Role::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'طبيب',
            'is_default' => true,
        ]);

        $this->doctorB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'branch_id' => $this->branchB->id,
            'role_id' => $roleDoctorB->id,
            'name' => 'د. عماد فوزي',
            'email' => 'dr.emad@nakheel.test',
            'phone' => '01033334444',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        // Payment methods patients may use in Clinic A
        $service = app(DoctorAdminHubService::class);
        $service->saveClinicPaymentMethods([
            'card_enabled' => true,
            'vodafone_cash_enabled' => true,
            'instapay_enabled' => true,
            'cash_on_arrival_enabled' => true,
        ]);
    }

    public function test_online_payments_summary_totals(): void
    {
        // 1. Electronic Collections = 2500 EGP (Card + Wallet)
        Payment::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'appointment_id' => null,
            'amount' => 1500.00,
            'payment_method' => 'card',
            'status' => 'paid',
        ]);
        Payment::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'appointment_id' => null,
            'amount' => 1000.00,
            'payment_method' => 'wallet',
            'status' => 'completed',
        ]);

        // 2. In-clinic cash collection (counted apart from online payments)
        Payment::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'appointment_id' => null,
            'amount' => 800.00,
            'payment_method' => 'cash',
            'status' => 'paid',
        ]);

        // 3. Electronic Refund = 400 EGP
        Payment::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'appointment_id' => null,
            'amount' => 400.00,
            'refunded_amount' => 400.00,
            'payment_method' => 'card',
            'status' => 'refunded',
        ]);

        // Gross electronic 2500, refunded 400: net electronic 2100. Cash 800 is counted apart.

        $service = app(DoctorAdminHubService::class);
        $balance = $service->getElectronicBalanceData($this->clinicA->id);

        $this->assertEquals(2500.00, $balance['total_electronic_revenue']);
        $this->assertEquals(2100.00, $balance['net_electronic_revenue']);
        $this->assertEquals(800.00, $balance['total_cash_revenue']);
        // Nothing is held or withdrawn: online money goes straight to the doctor's Paymob account.
        $this->assertArrayNotHasKey('available_balance', $balance);
    }

    public function test_reception_can_mark_appointment_paid_cash(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'doctor_id' => $this->doctorA->id,
            'patient_id' => $this->patientA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'booking_code' => 'BK-CASH-REC',
            'status' => 'confirmed',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'paid_amount' => 0.00,
        ]);

        $token = $this->secretaryA->createToken('staff-token', [
            'guard:staff',
            'clinic:' . $this->clinicA->id,
        ])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/v1/appointments/{$appointment->id}/mark-paid-cash");

        $response->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        $appointment->refresh();
        $this->assertEquals('paid', $appointment->payment_status);
        $this->assertEquals(400.00, (float) $appointment->paid_amount);
    }

    public function test_terminal_payment_state_locking(): void
    {
        $this->assertFalse(PaymentStateMachine::canTransition(PaymentStateMachine::STATUS_REFUNDED, PaymentStateMachine::STATUS_PAID));
        $this->assertFalse(PaymentStateMachine::canTransition(PaymentStateMachine::STATUS_REFUNDED, PaymentStateMachine::STATUS_PENDING));
        $this->assertTrue(PaymentStateMachine::canTransition(PaymentStateMachine::STATUS_PAID, PaymentStateMachine::STATUS_REFUNDED));
    }

    public function test_zero_unearned_refunds_invariant(): void
    {
        $unpaidAppointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'doctor_id' => $this->doctorA->id,
            'patient_id' => $this->patientA->id,
            'appointment_date' => Carbon::today()->addDay()->format('Y-m-d'),
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'booking_code' => 'BK-NO-REF',
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'paid_amount' => 0.00,
        ]);

        $appointmentService = app(\App\Services\Booking\AppointmentService::class);
        $result = $appointmentService->cancelAppointment($unpaidAppointment->id, $this->patientA, 'طلب المريض الإلغاء');

        $this->assertTrue($result['success']);
        $this->assertFalse($result['refund_issued'] ?? false);

        // Online revenue stays 0
        $service = app(DoctorAdminHubService::class);
        $balance = $service->getElectronicBalanceData($this->clinicA->id);
        $this->assertEquals(0.00, $balance['net_electronic_revenue']);
    }
}
