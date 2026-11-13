<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\DoctorPayoutRequest;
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

        // Pre-configure payout destination accounts for Clinic A
        $service = app(DoctorAdminHubService::class);
        $service->saveClinicPaymentMethods([
            'card_enabled' => true,
            'vodafone_cash_enabled' => true,
            'instapay_enabled' => true,
            'cash_on_arrival_enabled' => true,
            'payout_bank_name' => 'بنك مصر',
            'payout_account_holder' => 'عيادة الشروق التخصصية',
            'payout_iban' => 'EG990002000100000098765432101',
            'payout_wallet_phone' => '01011112222',
            'payout_instapay_ipa' => 'shorouk@instapay',
        ]);
    }

    public function test_doctor_wallet_electronic_balance_computation(): void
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

        // 2. In-Clinic Cash collection (should not increment electronic payout wallet)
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

        // 4. Settled Withdrawal = 600 EGP
        DoctorPayoutRequest::create([
            'clinic_id' => $this->clinicA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'requested_amount' => 600.00,
            'payout_method' => 'bank_transfer',
            'account_details' => ['iban' => 'EG123'],
            'status' => 'completed',
        ]);

        // 5. Pending Withdrawal = 300 EGP
        DoctorPayoutRequest::create([
            'clinic_id' => $this->clinicA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'requested_amount' => 300.00,
            'payout_method' => 'mobile_wallet',
            'account_details' => ['wallet_phone' => '01011112222'],
            'status' => 'pending',
        ]);

        // Calculations:
        // Gross Electronic = 2500
        // Refunded = 400 -> Net Electronic = 2100
        // Total Settled (600) + Total Pending (300) = 900
        // Available Balance = 2100 - 900 = 1200 EGP

        $service = app(DoctorAdminHubService::class);
        $balance = $service->getElectronicBalanceData($this->clinicA->id);

        $this->assertEquals(2100.00, $balance['net_electronic_revenue']);
        $this->assertEquals(600.00, $balance['total_withdrawn']);
        $this->assertEquals(300.00, $balance['total_pending']);
        $this->assertEquals(1200.00, $balance['available_balance']);
    }

    public function test_minimum_withdrawal_threshold_enforced(): void
    {
        // Give clinic 1000 EGP electronic revenue
        Payment::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'amount' => 1000.00,
            'payment_method' => 'card',
            'status' => 'paid',
        ]);

        $response = $this->actingAs($this->doctorA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorA->id,
            ])
            ->postJson(route('mobile.doctor-admin.payout-requests.store'), [
                'amount' => 30, // below 50 minimum
                'payout_method' => 'bank_transfer',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $this->assertEquals(0, DoctorPayoutRequest::where('clinic_id', $this->clinicA->id)->count());
    }

    public function test_overdraft_protection_rejects_requests_exceeding_available_balance(): void
    {
        // 500 EGP available
        Payment::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'amount' => 500.00,
            'payment_method' => 'card',
            'status' => 'paid',
        ]);

        // Attempt withdrawing 700 EGP
        $response = $this->actingAs($this->doctorA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorA->id,
            ])
            ->postJson(route('mobile.doctor-admin.payout-requests.store'), [
                'amount' => 700,
                'payout_method' => 'bank_transfer',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $this->assertEquals(0, DoctorPayoutRequest::where('clinic_id', $this->clinicA->id)->count());
    }

    public function test_doctor_can_submit_valid_payout_requests_via_different_channels(): void
    {
        Payment::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'amount' => 2000.00,
            'payment_method' => 'card',
            'status' => 'paid',
        ]);

        // 1. Bank Transfer
        $resBank = $this->actingAs($this->doctorA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorA->id,
            ])
            ->postJson(route('mobile.doctor-admin.payout-requests.store'), [
                'amount' => 300,
                'payout_method' => 'bank_transfer',
                'doctor_note' => 'تحويل بنكي دوري',
            ]);

        $resBank->assertStatus(201)
            ->assertJson(['success' => true]);

        // 2. Mobile Wallet
        $resWallet = $this->actingAs($this->doctorA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorA->id,
            ])
            ->postJson(route('mobile.doctor-admin.payout-requests.store'), [
                'amount' => 200,
                'payout_method' => 'mobile_wallet',
            ]);

        $resWallet->assertStatus(201)
            ->assertJson(['success' => true]);

        // 3. InstaPay
        $resInstapay = $this->actingAs($this->doctorA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorA->id,
            ])
            ->postJson(route('mobile.doctor-admin.payout-requests.store'), [
                'amount' => 250,
                'payout_method' => 'instapay',
            ]);

        $resInstapay->assertStatus(201)
            ->assertJson(['success' => true]);

        $this->assertEquals(3, DoctorPayoutRequest::where('clinic_id', $this->clinicA->id)->count());
    }

    public function test_doctor_can_cancel_pending_payout_request_and_restore_wallet_balance(): void
    {
        Payment::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'amount' => 1000.00,
            'payment_method' => 'card',
            'status' => 'paid',
        ]);

        $payout = DoctorPayoutRequest::create([
            'clinic_id' => $this->clinicA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'requested_amount' => 400.00,
            'payout_method' => 'bank_transfer',
            'account_details' => ['iban' => 'EG123'],
            'status' => 'pending',
        ]);

        $service = app(DoctorAdminHubService::class);

        // Before cancellation, available balance is 600 EGP
        $balanceBefore = $service->getElectronicBalanceData($this->clinicA->id);
        $this->assertEquals(600.00, $balanceBefore['available_balance']);

        // Doctor cancels request
        $response = $this->actingAs($this->doctorA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorA->id,
            ])
            ->postJson(route('mobile.doctor-admin.payout-requests.cancel', ['id' => $payout->id]));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'تم إلغاء طلب السحب بنجاح واستعادة الرصيد للمحفظة.',
            ]);

        $this->assertEquals('cancelled', $payout->fresh()->status);

        // After cancellation, available balance restored to 1000 EGP
        $balanceAfter = $service->getElectronicBalanceData($this->clinicA->id);
        $this->assertEquals(1000.00, $balanceAfter['available_balance']);
    }

    public function test_immutable_terminal_states_cannot_cancel_approved_or_rejected_payout(): void
    {
        $approvedPayout = DoctorPayoutRequest::create([
            'clinic_id' => $this->clinicA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'requested_amount' => 500.00,
            'payout_method' => 'bank_transfer',
            'account_details' => ['iban' => 'EG123'],
            'status' => 'completed',
        ]);

        $response = $this->actingAs($this->doctorA, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicA->id,
                'active_doctor_id' => $this->doctorA->id,
            ])
            ->postJson(route('mobile.doctor-admin.payout-requests.cancel', ['id' => $approvedPayout->id]));

        $response->assertStatus(404);
        $this->assertEquals('completed', $approvedPayout->fresh()->status);
    }

    public function test_finance_can_approve_payout_request_with_transaction_reference(): void
    {
        $payout = DoctorPayoutRequest::create([
            'clinic_id' => $this->clinicA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'requested_amount' => 450.00,
            'payout_method' => 'bank_transfer',
            'account_details' => ['iban' => 'EG123'],
            'status' => 'pending',
        ]);

        $service = app(DoctorAdminHubService::class);
        $result = $service->processPayoutRequest($payout->id, 'approve', [
            'transaction_reference' => 'NBE-REF-99887766',
            'admin_note' => 'تم التحويل من حساب البنك الأهلي',
        ], 'الإدارة المالية المركزية');

        $this->assertTrue($result['success']);
        $payout->refresh();

        $this->assertEquals('completed', $payout->status);
        $this->assertEquals('NBE-REF-99887766', $payout->transaction_reference);
        $this->assertEquals('الإدارة المالية المركزية', $payout->processed_by);
        $this->assertNotNull($payout->processed_at);

        // Immutability: Cannot re-process completed payout
        $retryResult = $service->processPayoutRequest($payout->id, 'reject');
        $this->assertFalse($retryResult['success']);
        $this->assertEquals(422, $retryResult['status_code']);
    }

    public function test_finance_can_reject_payout_request_and_amount_is_restored_to_wallet(): void
    {
        Payment::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'amount' => 1000.00,
            'payment_method' => 'card',
            'status' => 'paid',
        ]);

        $payout = DoctorPayoutRequest::create([
            'clinic_id' => $this->clinicA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'requested_amount' => 500.00,
            'payout_method' => 'mobile_wallet',
            'account_details' => ['wallet_phone' => '01011112222'],
            'status' => 'pending',
        ]);

        $service = app(DoctorAdminHubService::class);
        $this->assertEquals(500.00, $service->getElectronicBalanceData($this->clinicA->id)['available_balance']);

        $result = $service->processPayoutRequest($payout->id, 'reject', [
            'admin_note' => 'رقم المحفظة غير مسجل في خدمة فودافون كاش',
        ], 'مسؤول الحسابات');

        $this->assertTrue($result['success']);
        $payout->refresh();

        $this->assertEquals('rejected', $payout->status);
        $this->assertEquals('مسؤول الحسابات', $payout->processed_by);
        $this->assertStringContainsString('غير مسجل', $payout->admin_note);

        // Amount restored
        $this->assertEquals(1000.00, $service->getElectronicBalanceData($this->clinicA->id)['available_balance']);
    }

    public function test_multi_tenant_financial_and_payout_idor_isolation(): void
    {
        $payoutClinicA = DoctorPayoutRequest::create([
            'clinic_id' => $this->clinicA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'requested_amount' => 350.00,
            'payout_method' => 'bank_transfer',
            'account_details' => ['iban' => 'EG123'],
            'status' => 'pending',
        ]);

        // Doctor B from Clinic B attempts to cancel Clinic A's payout
        $response = $this->actingAs($this->doctorB, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicB->id,
                'active_doctor_id' => $this->doctorB->id,
            ])
            ->postJson(route('mobile.doctor-admin.payout-requests.cancel', ['id' => $payoutClinicA->id]));

        $response->assertStatus(404);
        $this->assertEquals('pending', $payoutClinicA->fresh()->status);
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

        // Wallet balance remains 0
        $service = app(DoctorAdminHubService::class);
        $balance = $service->getElectronicBalanceData($this->clinicA->id);
        $this->assertEquals(0.00, $balance['net_electronic_revenue']);
        $this->assertEquals(0.00, $balance['available_balance']);
    }
}
