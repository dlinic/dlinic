<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicPaymentGateway;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\PatientDispute;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DoctorAdminRefundManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;

    protected Clinic $clinicB;

    protected ClinicStaff $doctorA;

    protected ClinicStaff $doctorB;

    protected ClinicStaff $billingStaffA;

    protected ClinicStaff $viewOnlyStaffA;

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
            'slug' => 'hope-clinic-refund',
            'status' => 'active',
        ]);

        $this->clinicB = Clinic::create([
            'name' => 'عيادة السلام',
            'doctor_name' => 'د. محمود سامي',
            'doctor_phone' => '01033334444',
            'primary_color' => '#10b981',
            'slug' => 'salam-clinic-refund',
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
            'name' => 'فرع الدقي',
            'phone' => '01033334445',
            'address' => 'الجيزة، الدقي',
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
            'name' => 'سارة علي أحمد',
            'phone' => '01055556666',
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
            'email' => 'dr_khaled@example.com',
            'phone' => '01011112222',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $doctorRoleB = Role::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'طبيب معالج ب',
            'is_default' => true,
        ]);

        $this->doctorB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'role_id' => $doctorRoleB->id,
            'name' => 'د. محمود سامي',
            'email' => 'dr_mahmoud@example.com',
            'phone' => '01033334444',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        foreach ([
            [$this->clinicA, $this->doctorA, 'refund_sandbox_key_a', 'refund_sandbox_hmac_a', '810001'],
            [$this->clinicB, $this->doctorB, 'refund_sandbox_key_b', 'refund_sandbox_hmac_b', '810002'],
        ] as $index => [$clinic, $doctor, $apiKey, $hmac, $integrationId]) {
            $gateway = ClinicPaymentGateway::create([
                'clinic_id' => $clinic->id,
                'clinic_staff_id' => $doctor->id,
                'gateway_name' => 'paymob',
                'is_active' => true,
                'currency' => 'EGP',
                'extra_settings' => [
                    'mode' => 'sandbox_test',
                    'sandbox_api_key' => $apiKey,
                    'sandbox_integration_id_card' => $integrationId,
                    'sandbox_iframe_id' => '810099',
                    'sandbox_hmac_secret' => $hmac,
                ],
            ]);
            $this->markSandboxGatewayVerified($gateway, 810001 + $index);
        }

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'sandbox_refund_auth'], 200),
            'https://accept.paymob.com/api/acceptance/void_refund/refund' => fn ($request) => Http::response(
                \Tests\Support\PaymobRefundFixture::succeeded($request->data(), 'sandbox_refund_transaction'), 200
            ),
        ]);

        // Permissions setup
        $manageBillingPerm = Permission::firstOrCreate(
            ['key' => 'manage_billing'],
            ['name' => 'إدارة الفواتير والمدفوعات', 'is_active' => true]
        );
        $viewPaymentsPerm = Permission::firstOrCreate(
            ['key' => 'view_payments'],
            ['name' => 'عرض السجلات والتقارير المالية', 'is_active' => true]
        );

        $billingRole = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'مسؤول الحسابات',
            'is_default' => false,
        ]);
        $billingRole->permissions()->sync([$manageBillingPerm->id, $viewPaymentsPerm->id]);

        $this->billingStaffA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'role_id' => $billingRole->id,
            'name' => 'أ. حسام المحاسب',
            'email' => 'hossam_accountant@example.com',
            'phone' => '01122223333',
            'password' => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active' => true,
        ]);

        $viewOnlyRole = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'مشاهد مالي فقط',
            'is_default' => false,
        ]);
        $viewOnlyRole->permissions()->sync([$viewPaymentsPerm->id]);

        $this->viewOnlyStaffA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'role_id' => $viewOnlyRole->id,
            'name' => 'أ. مروة مشاهدة',
            'email' => 'marwa_viewer@example.com',
            'phone' => '01144445555',
            'password' => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active' => true,
        ]);
    }

    private function markSandboxGatewayVerified(ClinicPaymentGateway $gateway, int $merchantProfileId): void
    {
        $gateway->refresh();
        $settings = $gateway->extra_settings ?? [];
        $suffix = substr(hash('sha256', (string) $gateway->clinic_staff_id), 0, 24);
        $settings['sandbox_secret_key'] ??= 'egy_sk_test_'.$suffix;
        $settings['sandbox_public_key'] ??= 'egy_pk_test_'.$suffix;
        $settings['verified_methods'] = array_keys(array_filter([
            'card' => $settings['sandbox_integration_id_card'] ?? null,
            'wallet' => $settings['sandbox_integration_id_wallet'] ?? null,
            'cash' => $settings['sandbox_integration_id_cash'] ?? null,
        ], static fn ($id): bool => is_string($id) && $id !== ''));
        $gateway->forceFill(['extra_settings' => $settings])->save();
        $gateway->refresh();
        $settings = $gateway->extra_settings ?? [];
        $credentialFingerprint = $gateway->currentCredentialFingerprint();
        $this->assertNotNull($credentialFingerprint);

        $gateway->forceFill([
            'extra_settings' => $settings,
            'test_verified_at' => now(),
            'verified_credential_fingerprint' => $credentialFingerprint,
            'verified_merchant_fingerprint' => hash_hmac(
                'sha256',
                'paymob-merchant-profile:'.$merchantProfileId,
                (string) config('app.key')
            ),
        ])->save();
    }

    private function bindPaymentToDoctorGateway(Payment $payment, ClinicStaff $doctor, string $channel = 'card'): void
    {
        $gateway = ClinicPaymentGateway::where('clinic_id', $doctor->clinic_id)
            ->where('clinic_staff_id', $doctor->id)
            ->where('gateway_name', 'paymob')
            ->firstOrFail();
        $settings = $gateway->extra_settings ?? [];

        $payment->forceFill([
            'payment_method' => $channel,
            'doctor_gateway_id' => $gateway->id,
            'credential_generation' => $gateway->currentCredentialFingerprint(),
            'attempt_integration_id' => $settings['sandbox_integration_id_'.$channel] ?? null,
        ])->save();
    }

    public function test_doctor_sees_executive_refund_button_on_paid_payments(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
            'payment_status' => 'paid',
        ]);

        Payment::create([
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patientA->id,
            'amount' => 500.00,
            'currency' => 'EGP',
            'transaction_id' => 'TXN-PAYMOB-77001',
            'status' => 'paid',
            'gateway_name' => 'paymob',
            'paid_at' => Carbon::now(),
        ]);

        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->get(route('mobile.doctor-admin.payments'));

        $this->assertSame(200, $response->getStatusCode(), $response->getContent());
        $response->assertSee('إرجاع المبلغ لحساب المريض (Paymob)');
        $response->assertSee('محرك استرداد الأموال');
        $response->assertSee('صلاحية استرداد الأموال مفعلة');
    }

    public function test_view_only_staff_cannot_execute_refund(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
            'payment_status' => 'paid',
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patientA->id,
            'amount' => 500.00,
            'currency' => 'EGP',
            'transaction_id' => 'TXN-PAYMOB-77002',
            'status' => 'paid',
            'gateway_name' => 'paymob',
            'paid_at' => Carbon::now(),
        ]);
        $this->bindPaymentToDoctorGateway($payment, $this->doctorA);

        // 1. Staff without manage_billing can see payments screen but no refund button
        $pageResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_staff_id' => $this->viewOnlyStaffA->id,
        ])->actingAs($this->viewOnlyStaffA, 'staff')
            ->get(route('mobile.doctor-admin.payments'));

        $pageResponse->assertOk();
        $pageResponse->assertDontSee('إرجاع المبلغ لحساب المريض (Paymob)');

        // 2. Direct POST request gets 403 Forbidden
        $refundResponse = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_staff_id' => $this->viewOnlyStaffA->id,
        ])->actingAs($this->viewOnlyStaffA, 'staff')
            ->postJson(route('mobile.doctor-admin.payments.refund', $payment->id), [
                'refund_reason' => 'محاولة غير مصرحة للاسترداد',
            ]);

        $refundResponse->assertStatus(403);
        $refundResponse->assertJson([
            'success' => false,
            'message' => 'غير مصرح: ليس لديك الصلاحية لتنفيذ عمليات استرداد الأموال.',
        ]);
    }

    public function test_doctor_can_execute_full_refund_and_settle_appointment_and_dispute(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'paid_amount' => 500.00,
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patientA->id,
            'amount' => 500.00,
            'currency' => 'EGP',
            'transaction_id' => 'TXN-PAYMOB-FULL-101',
            'status' => 'paid',
            'gateway_name' => 'paymob',
            'paid_at' => Carbon::now(),
        ]);
        $this->bindPaymentToDoctorGateway($payment, $this->doctorA);

        $dispute = PatientDispute::create([
            'patient_id' => $this->patientA->id,
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $appointment->id,
            'dispute_type' => 'refund',
            'subject' => 'شكوى تأخير واسترداد',
            'description' => 'المريض يطلب استرداد المبلغ نظراً لظرف طارئ واعتذار الطبيب.',
            'status' => 'open',
            'priority' => 'high',
        ]);

        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->postJson(route('mobile.doctor-admin.payments.refund', $payment->id), [
                'refund_reason' => 'قبول شكوى المريض وتسوية المعاملة وإرجاع المبلغ لحسابه عبر Paymob',
                'refund_amount' => 500.00,
            ]);

        $this->assertSame(200, $response->getStatusCode(), $response->getContent());
        $response->assertJson([
            'success' => true,
            'data' => [
                'payment_id' => $payment->id,
                'status' => 'refunded',
                'refunded_amount' => 500.00,
                'is_full' => true,
            ],
        ]);

        // 1. Payment model updated
        $payment->refresh();
        $this->assertEquals('refunded', $payment->status);
        $this->assertEquals(500.00, (float) $payment->refunded_amount);
        $this->assertEquals('full', $payment->refund_type);
        $this->assertNotNull($payment->refunded_at);
        $this->assertStringContainsString('قبول شكوى المريض', $payment->refund_reason);

        // 2. Appointment cancelled and payment_status refunded
        $appointment->refresh();
        $this->assertEquals('cancelled', $appointment->status);
        $this->assertEquals('refunded', $appointment->payment_status);
        $this->assertEquals(0.00, (float) $appointment->paid_amount);

        // 3. Linked patient dispute automatically resolved
        $dispute->refresh();
        $this->assertEquals('resolved', $dispute->status);
        $this->assertNotNull($dispute->resolved_at);
        $this->assertStringContainsString('تم قبول شكوى المريض واسترداد المبلغ', (string) $dispute->admin_notes);
    }

    public function test_authorized_billing_staff_can_execute_partial_refund(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '13:00:00',
            'end_time' => '13:30:00',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'paid_amount' => 500.00,
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patientA->id,
            'amount' => 500.00,
            'currency' => 'EGP',
            'transaction_id' => 'TXN-PAYMOB-PARTIAL-102',
            'status' => 'paid',
            'gateway_name' => 'paymob',
            'paid_at' => Carbon::now(),
        ]);
        $this->bindPaymentToDoctorGateway($payment, $this->doctorA);

        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_staff_id' => $this->billingStaffA->id,
        ])->actingAs($this->billingStaffA, 'staff')
            ->postJson(route('mobile.doctor-admin.payments.refund', $payment->id), [
                'refund_reason' => 'استرداد جزئي بناءً على تسوية مادية',
                'refund_amount' => 200.00,
            ]);

        $this->assertSame(200, $response->getStatusCode(), $response->getContent());
        $response->assertJson([
            'success' => true,
            'data' => [
                'payment_id' => $payment->id,
                'status' => 'partially_refunded',
                'refunded_amount' => 200.00,
                'is_full' => false,
            ],
        ]);

        $payment->refresh();
        $this->assertEquals('partially_refunded', $payment->status);
        $this->assertEquals(200.00, (float) $payment->refunded_amount);
        $this->assertEquals('partial', $payment->refund_type);

        $appointment->refresh();
        $this->assertEquals('partial_paid', $appointment->payment_status);
        $this->assertEquals(300.00, (float) $appointment->paid_amount);
    }

    public function test_cannot_refund_payment_of_another_clinic_tenant_isolation(): void
    {
        $patientB = Patient::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'مريض عيادة السلام',
            'phone' => '01099998888',
            'password' => bcrypt('password123'),
        ]);

        $appointmentB = Appointment::create([
            'clinic_id' => $this->clinicB->id,
            'branch_id' => $this->branchB->id,
            'patient_id' => $patientB->id,
            'clinic_staff_id' => $this->doctorB->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'confirmed',
            'payment_status' => 'paid',
        ]);

        $paymentB = Payment::create([
            'clinic_id' => $this->clinicB->id,
            'appointment_id' => $appointmentB->id,
            'patient_id' => $patientB->id,
            'amount' => 600.00,
            'currency' => 'EGP',
            'transaction_id' => 'TXN-CLINIC-B-600',
            'status' => 'paid',
            'gateway_name' => 'paymob',
            'paid_at' => Carbon::now(),
        ]);

        // Doctor A tries to refund Clinic B payment
        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->postJson(route('mobile.doctor-admin.payments.refund', $paymentB->id), [
                'refund_reason' => 'محاولة اختراق عزل العيادات',
            ]);

        $response->assertStatus(404);
        $this->assertEquals('paid', $paymentB->fresh()->status);
    }

    public function test_automatic_paymob_refund_on_appointment_rejection_in_section_6(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'status' => 'pending',
            'payment_method' => 'card',
            'payment_status' => 'paid',
            'paid_amount' => 500.00,
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patientA->id,
            'amount' => 500.00,
            'currency' => 'EGP',
            'transaction_id' => 'TXN-PAYMOB-AUTO-REJECT-103',
            'status' => 'paid',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paid_at' => Carbon::now(),
        ]);
        $this->bindPaymentToDoctorGateway($payment, $this->doctorA);

        $dispute = PatientDispute::create([
            'patient_id' => $this->patientA->id,
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $appointment->id,
            'dispute_type' => 'refund',
            'subject' => 'شكوى عدم توفر الطبيب',
            'description' => 'المريض يشتكي من عدم التزام العيادة بالموعد.',
            'status' => 'open',
            'priority' => 'high',
        ]);

        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->postJson(route('mobile.doctor-admin.appointments.reject', $appointment->id), [
                'reason' => 'نعتذر لعدم تمكن الطبيب من استقبال الحالات لظرف طارئ وتم إرجاع المبلغ للبطاقة.',
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        // Appointment rejected and refunded
        $appointment->refresh();
        $this->assertEquals('rejected', $appointment->status);
        $this->assertEquals('refunded', $appointment->payment_status);

        // Payment record refunded
        $payment->refresh();
        $this->assertEquals('refunded', $payment->status);
        $this->assertEquals(500.00, (float) $payment->refunded_amount);
        $this->assertNotNull($payment->refunded_at);

        // Linked patient dispute automatically resolved
        $dispute->refresh();
        $this->assertEquals('resolved', $dispute->status);
        $this->assertNotNull($dispute->resolved_at);
    }
}
