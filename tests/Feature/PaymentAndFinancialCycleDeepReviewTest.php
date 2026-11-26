<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicPaymentGateway;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\PaymentWebhookLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Service;
use App\Services\Booking\AppointmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Payment\Services\PaymentManager;
use Modules\Payment\Services\PaymentStateMachine;
use Tests\TestCase;

class PaymentAndFinancialCycleDeepReviewTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;

    protected Clinic $clinicB;

    protected Branch $branchA;

    protected Branch $branchB;

    protected ClinicStaff $doctorA;

    protected ClinicStaff $doctorB;

    protected ClinicStaff $billingStaffA;

    protected ClinicStaff $unauthorizedStaffA;

    protected Patient $patientA;

    protected Patient $patientB;

    protected Service $serviceA;

    protected string $hmacSecretA = 'hmac_secret_clinic_a_secure_key_123';

    protected string $hmacSecretB = 'hmac_secret_clinic_b_secure_key_456';

    protected function setUp(): void
    {
        parent::setUp();

        // Clinic A
        $this->clinicA = Clinic::create([
            'name' => 'عيادة الشفاء التخصصية',
            'doctor_name' => 'د. خالد توفيق',
            'doctor_phone' => '01011112222',
            'primary_color' => '#0284c7',
            'slug' => 'shifaa-clinic',
            'status' => 'active',
        ]);

        // Clinic B (Tenant Isolation)
        $this->clinicB = Clinic::create([
            'name' => 'عيادة النور الطبية',
            'doctor_name' => 'د. طارق السعيد',
            'doctor_phone' => '01033334444',
            'primary_color' => '#10b981',
            'slug' => 'nour-clinic',
            'status' => 'active',
        ]);

        // Enable online-payments feature
        $feature = Feature::firstOrCreate(
            ['key' => 'online-payments'],
            ['name' => 'المدفوعات الإلكترونية', 'is_active' => true, 'price' => 400.00, 'price_type' => 'monthly']
        );

        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinicA->id, 'feature_id' => $feature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinicB->id, 'feature_id' => $feature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        // Branches
        $this->branchA = Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'فرع المهندسين',
            'address' => 'شارع جامعة الدول',
            'phone' => '01011112223',
            'is_active' => true,
        ]);
        $this->branchB = Branch::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'فرع مدينة نصر',
            'address' => 'شارع عباس العقاد',
            'phone' => '01033334445',
            'is_active' => true,
        ]);

        // Roles & Staff
        $doctorRoleA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طبيب معالج أ',
            'is_default' => true,
        ]);
        $this->doctorA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'role_id' => $doctorRoleA->id,
            'name' => 'د. خالد توفيق',
            'email' => 'dr_khaled@clinic-a.test',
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
            'branch_id' => $this->branchB->id,
            'role_id' => $doctorRoleB->id,
            'name' => 'د. طارق السعيد',
            'email' => 'dr_tarek@clinic-b.test',
            'phone' => '01033334444',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        // Paymob credentials are doctor-scoped; webhook ownership follows the exact merchant account.
        $gatewayA = ClinicPaymentGateway::updateOrCreate(
            ['clinic_id' => $this->clinicA->id, 'clinic_staff_id' => $this->doctorA->id, 'gateway_name' => 'paymob'],
            [
                'is_active' => true,
                'api_key' => 'test_api_key_a',
                'integration_id_card' => '1001',
                'hmac_secret' => $this->hmacSecretA,
                'currency' => 'EGP',
                'extra_settings' => [
                    'mode' => 'sandbox_test',
                    'sandbox_api_key' => 'test_api_key_a',
                    'sandbox_integration_id_card' => '1001',
                    'sandbox_iframe_id' => '5555',
                    'sandbox_hmac_secret' => $this->hmacSecretA,
                ],
            ]
        );
        $this->markSandboxGatewayVerified($gatewayA, 820001);

        $gatewayB = ClinicPaymentGateway::updateOrCreate(
            ['clinic_id' => $this->clinicB->id, 'clinic_staff_id' => $this->doctorB->id, 'gateway_name' => 'paymob'],
            [
                'is_active' => true,
                'api_key' => 'test_api_key_b',
                'integration_id_card' => '2002',
                'hmac_secret' => $this->hmacSecretB,
                'currency' => 'EGP',
                'extra_settings' => [
                    'mode' => 'sandbox_test',
                    'sandbox_api_key' => 'test_api_key_b',
                    'sandbox_integration_id_card' => '2002',
                    'sandbox_iframe_id' => '5556',
                    'sandbox_hmac_secret' => $this->hmacSecretB,
                ],
            ]
        );
        $this->markSandboxGatewayVerified($gatewayB, 820002);

        // Billing permission staff
        $manageBillingPerm = Permission::firstOrCreate(
            ['key' => 'manage_billing'],
            ['name' => 'إدارة الفواتير والمدفوعات', 'is_active' => true]
        );
        $viewPaymentsPerm = Permission::firstOrCreate(
            ['key' => 'view_payments'],
            ['name' => 'عرض السجلات والتقارير المالية', 'is_active' => true]
        );

        $billingRoleA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'محاسب العيادة',
            'is_default' => false,
        ]);
        $billingRoleA->permissions()->sync([$manageBillingPerm->id, $viewPaymentsPerm->id]);

        $this->billingStaffA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'role_id' => $billingRoleA->id,
            'name' => 'أحمد المحاسب',
            'email' => 'accountant@clinic-a.test',
            'phone' => '01055551111',
            'password' => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active' => true,
        ]);

        // View-only financial staff without manage_billing refund permission
        $viewOnlyRoleA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'مشاهد مالي فقط',
            'is_default' => false,
        ]);
        $viewOnlyRoleA->permissions()->sync([$viewPaymentsPerm->id]);

        $this->unauthorizedStaffA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'role_id' => $viewOnlyRoleA->id,
            'name' => 'سارة الاستقبال',
            'email' => 'reception@clinic-a.test',
            'phone' => '01055552222',
            'password' => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active' => true,
        ]);

        // Patients
        $this->patientA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'ياسر إبراهيم',
            'phone' => '01111223344',
            'is_active' => true,
        ]);
        $this->patientB = Patient::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'سامح كامل',
            'phone' => '01111223355',
            'is_active' => true,
        ]);

        // Services & Schedules
        $this->serviceA = Service::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'title' => 'كشف باطنة واستشارة',
            'price' => 300.00,
            'is_active' => true,
        ]);

        Schedule::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'day_of_week' => strtolower(now()->format('l')),
            'start_time' => '08:00:00',
            'end_time' => '22:00:00',
            'slot_duration' => 30,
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

    private function doctorCardAttemptMetadata(ClinicStaff $doctor): array
    {
        $gateway = app(PaymentManager::class)->forDoctor($doctor);
        $fingerprint = $gateway->doctorCheckoutFingerprint('card');
        $this->assertNotNull($fingerprint);

        return [
            'integration_id' => '1001',
            'gateway_mode' => 'sandbox_test',
            'doctor_checkout_fingerprint' => $fingerprint,
        ];
    }

    /**
     * Helper to compute valid Paymob HMAC
     */
    protected function computePaymobHmac(array $data, ?string $secret = null): string
    {
        $secret = $secret ?? $this->hmacSecretA;
        $string = ($data['amount_cents'] ?? '').
                  ($data['created_at'] ?? '').
                  ($data['currency'] ?? '').
                  ($data['error_occured'] ?? '').
                  ($data['has_parent_transaction'] ?? '').
                  ($data['id'] ?? '').
                  ($data['integration_id'] ?? '').
                  ($data['is_3d_secure'] ?? '').
                  ($data['is_auth'] ?? '').
                  ($data['is_capture'] ?? '').
                  ($data['is_refunded'] ?? '').
                  ($data['is_standalone_payment'] ?? '').
                  ($data['is_voided'] ?? '').
                  (is_array($data['order'] ?? null) ? ($data['order']['id'] ?? '') : ($data['order'] ?? '')).
                  ($data['owner'] ?? '').
                  ($data['pending'] ?? '').
                  ($data['source_data_pan'] ?? ($data['source_data']['pan'] ?? '')).
                  ($data['source_data_sub_type'] ?? ($data['source_data']['sub_type'] ?? '')).
                  ($data['source_data_type'] ?? ($data['source_data']['type'] ?? '')).
                  ($data['success'] ?? '');

        return hash_hmac('sha512', $string, $secret);
    }

    /**
     * Test 1: Forged HMAC Webhook is rejected fail-closed with HTTP 403.
     */
    public function test_forged_hmac_webhook_is_rejected_fail_closed_with_403(): void
    {
        $payload = [
            'amount_cents' => 30000,
            'created_at' => now()->toISOString(),
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => 9999991,
            'integration_id' => 1001,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => 'FORGED-ORDER-123'],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '1234',
            'source_data_sub_type' => 'MasterCard',
            'source_data_type' => 'card',
            'success' => 'true',
        ];

        // Tampered signature
        $forgedHmac = 'invalid_forged_sha512_hash_signature_value';

        $response = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinicA->id}/{$this->doctorA->id}?hmac={$forgedHmac}", [
            'obj' => $payload,
        ]);

        $response->assertStatus(403);

        // Webhook audit log records invalid_signature
        $log = PaymentWebhookLog::where('status', 'invalid_signature')
            ->where('clinic_id', $this->clinicA->id)
            ->first();

        $this->assertNotNull($log);
    }

    /**
     * Test 2: Missing Webhook HMAC query param is rejected with HTTP 400 or 403.
     */
    public function test_missing_webhook_hmac_is_rejected_with_400_or_403(): void
    {
        $payload = [
            'amount_cents' => 30000,
            'currency' => 'EGP',
            'id' => 9999992,
            'order' => ['id' => 'NO-HMAC-ORDER'],
            'success' => 'true',
        ];

        // Send without any ?hmac query parameter
        $response = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinicA->id}/{$this->doctorA->id}", [
            'obj' => $payload,
        ]);

        $this->assertTrue(in_array($response->status(), [400, 403], true));
    }

    /**
     * Test 3: Idempotent duplicate webhook acknowledges HTTP 200 without duplicate bookings or transactions.
     */
    public function test_idempotent_duplicate_webhook_acknowledges_200_without_duplication(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'pending',
            'payment_method' => 'online_paymob',
            'payment_status' => 'pending',
            'paid_amount' => 0.00,
            'remaining_amount' => 0.00,
            'payment_deadline_at' => now()->addMinutes(15),
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patientA->id,
            'amount' => 300.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paymob_order_id' => 'PMB-IDEMPOTENT-001',
            'gateway_response' => $this->doctorCardAttemptMetadata($this->doctorA),
            'status' => 'pending',
        ]);

        $payload = [
            'amount_cents' => 30000,
            'created_at' => '2026-10-01T10:00:00.000000',
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => 8887771,
            'integration_id' => 1001,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => 'PMB-IDEMPOTENT-001'],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '4111',
            'source_data_sub_type' => 'Visa',
            'source_data_type' => 'card',
            'success' => 'true',
        ];

        $hmac = $this->computePaymobHmac($payload);

        // First delivery: Confirms payment
        $firstResponse = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinicA->id}/{$this->doctorA->id}?hmac={$hmac}", [
            'obj' => $payload,
        ]);
        $firstResponse->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertEquals('paid', $payment->fresh()->status);
        $this->assertEquals('confirmed', $appointment->fresh()->status);
        $this->assertSame('300.00', $appointment->fresh()->paid_amount);
        $this->assertSame('0.00', $appointment->fresh()->remaining_amount);
        $this->assertEquals(1, Payment::where('appointment_id', $appointment->id)->count());

        // Second delivery (identical duplicate): Returns duplicate_ignored with 200 OK
        $secondResponse = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinicA->id}/{$this->doctorA->id}?hmac={$hmac}", [
            'obj' => $payload,
        ]);
        $secondResponse->assertOk()
            ->assertJsonPath('status', 'duplicate_ignored');

        // Verify count remains 1 payment and status unchanged
        $this->assertEquals(1, Payment::where('appointment_id', $appointment->id)->count());
        $this->assertEquals('paid', $payment->fresh()->status);
        $this->assertEquals('confirmed', $appointment->fresh()->status);
    }

    /**
     * Test 4: Amount mismatch is logged and rejected without mutating payment state.
     */
    public function test_amount_mismatch_webhook_is_rejected_and_leaves_appointment_pending(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'pending',
            'payment_method' => 'online_paymob',
            'payment_status' => 'pending',
            'paid_amount' => 300.00,
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patientA->id,
            'amount' => 300.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paymob_order_id' => 'PMB-AMT-MISMATCH-1',
            'gateway_response' => $this->doctorCardAttemptMetadata($this->doctorA),
            'status' => 'pending',
        ]);

        // Tampered payload sending 50 EGP instead of 300 EGP
        $payload = [
            'amount_cents' => 5000,
            'created_at' => '2026-10-01T11:00:00.000000',
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => 8887772,
            'integration_id' => 1001,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => 'PMB-AMT-MISMATCH-1'],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '4111',
            'source_data_sub_type' => 'Visa',
            'source_data_type' => 'card',
            'success' => 'true',
        ];

        $hmac = $this->computePaymobHmac($payload);

        $response = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinicA->id}/{$this->doctorA->id}?hmac={$hmac}", [
            'obj' => $payload,
        ]);

        $response->assertStatus(422);

        $this->assertEquals(PaymentStateMachine::STATUS_PENDING, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->transaction_id);
        $this->assertSame($this->doctorCardAttemptMetadata($this->doctorA), $payment->fresh()->gateway_response);
        $this->assertEquals('pending', $appointment->fresh()->status);
        $this->assertEquals('pending', $appointment->fresh()->payment_status);
    }

    /**
     * Test 5: Currency mismatch is logged and rejected without mutating payment state.
     */
    public function test_currency_mismatch_webhook_is_rejected_and_leaves_appointment_pending(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'pending',
            'payment_method' => 'online_paymob',
            'payment_status' => 'pending',
            'paid_amount' => 300.00,
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patientA->id,
            'amount' => 300.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paymob_order_id' => 'PMB-CURR-MISMATCH-1',
            'gateway_response' => $this->doctorCardAttemptMetadata($this->doctorA),
            'status' => 'pending',
        ]);

        // Currency is USD instead of expected EGP
        $payload = [
            'amount_cents' => 30000,
            'created_at' => '2026-10-01T12:00:00.000000',
            'currency' => 'USD',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => 8887773,
            'integration_id' => 1001,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => 'PMB-CURR-MISMATCH-1'],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '4111',
            'source_data_sub_type' => 'Visa',
            'source_data_type' => 'card',
            'success' => 'true',
        ];

        $hmac = $this->computePaymobHmac($payload);

        $response = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinicA->id}/{$this->doctorA->id}?hmac={$hmac}", [
            'obj' => $payload,
        ]);

        $response->assertStatus(422);

        $this->assertEquals(PaymentStateMachine::STATUS_PENDING, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->transaction_id);
        $this->assertSame($this->doctorCardAttemptMetadata($this->doctorA), $payment->fresh()->gateway_response);
        $this->assertEquals('pending', $appointment->fresh()->status);
        $this->assertEquals('pending', $appointment->fresh()->payment_status);
    }

    /**
     * Test 6: Terminal state locking - Refunded payment cannot be revived to paid by a late webhook.
     */
    public function test_terminal_state_locking_refunded_payment_cannot_transition_to_paid(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '13:00:00',
            'end_time' => '13:30:00',
            'status' => 'cancelled',
            'payment_method' => 'online_paymob',
            'payment_status' => 'refunded',
            'paid_amount' => 300.00,
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patientA->id,
            'amount' => 300.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paymob_order_id' => 'PMB-TERMINAL-LOCKED-1',
            'gateway_response' => $this->doctorCardAttemptMetadata($this->doctorA),
            'transaction_id' => 'TXN-TERMINAL-999',
            'status' => 'refunded',
            'refunded_amount' => 300.00,
            'refunded_at' => now(),
        ]);

        // Late-arriving success webhook for this refunded payment
        $payload = [
            'amount_cents' => 30000,
            'created_at' => '2026-10-01T13:00:00.000000',
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => 8887774,
            'integration_id' => 1001,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => 'PMB-TERMINAL-LOCKED-1'],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '4111',
            'source_data_sub_type' => 'Visa',
            'source_data_type' => 'card',
            'success' => 'true',
        ];

        $hmac = $this->computePaymobHmac($payload);

        $response = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinicA->id}/{$this->doctorA->id}?hmac={$hmac}", [
            'obj' => $payload,
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'out_of_order');

        // Status remains strictly refunded!
        $this->assertEquals('refunded', $payment->fresh()->status);
        $this->assertEquals('cancelled', $appointment->fresh()->status);
        $this->assertEquals('refunded', $appointment->fresh()->payment_status);
    }

    /**
     * Test 7: Zero unearned refunds - Cancelling an unpaid appointment never triggers online refund.
     */
    public function test_zero_unearned_refunds_cancelling_unpaid_appointment_does_not_refund(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => now()->addDays(2)->format('Y-m-d'),
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'pending',
            'payment_method' => 'online_paymob',
            'payment_status' => 'unpaid',
            'paid_amount' => 0.00,
        ]);

        $result = app(AppointmentService::class)
            ->cancelAppointment($appointment->id, $this->patientA, 'إلغاء حجز غير مسدد');

        $this->assertTrue($result['success']);
        $this->assertEquals('cancelled', $appointment->fresh()->status);
        // payment_status must NOT be set to refunded!
        $this->assertEquals('unpaid', $appointment->fresh()->payment_status);
        $this->assertEquals(0.00, (float) $appointment->fresh()->paid_amount);

        // Verify no Payment record was magically marked refunded
        $this->assertDatabaseMissing('payments', [
            'appointment_id' => $appointment->id,
            'status' => 'refunded',
        ]);
    }

    /**
     * Test 8: Cash vs Online cancellation refund distinction.
     * Cash cancellation instructs cash refund at reception without touching online gateway.
     */
    public function test_cash_appointment_cancellation_instructs_reception_refund_without_gateway_call(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => now()->addDays(2)->format('Y-m-d'),
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'status' => 'confirmed',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'paid_amount' => 300.00,
        ]);

        // Cancel cash appointment
        $result = app(AppointmentService::class)
            ->cancelAppointment($appointment->id, $this->patientA, 'إلغاء كشف نقدي');

        $this->assertTrue($result['success']);
        $this->assertEquals('cancelled', $appointment->fresh()->status);
        // Cash payment status remains paid until cashier hands cash back physically
        $this->assertEquals('paid', $appointment->fresh()->payment_status);
        // Result message instructs reception cash return
        $this->assertStringContainsString('رد المبلغ نقداً من استقبال العيادة', $result['message']);
    }

    /**
     * Test 9: Multi-tenant financial isolation - Clinic A staff cannot refund or view Clinic B payment.
     */
    public function test_multi_tenant_financial_isolation_clinic_a_cannot_refund_clinic_b_payment(): void
    {
        $appointmentB = Appointment::create([
            'clinic_id' => $this->clinicB->id,
            'branch_id' => $this->branchB->id,
            'patient_id' => $this->patientB->id,
            'clinic_staff_id' => $this->doctorB->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'paid_amount' => 450.00,
        ]);

        $paymentB = Payment::create([
            'clinic_id' => $this->clinicB->id,
            'appointment_id' => $appointmentB->id,
            'patient_id' => $this->patientB->id,
            'amount' => 450.00,
            'currency' => 'EGP',
            'transaction_id' => 'TXN-CLINIC-B-ISOLATION-450',
            'status' => 'paid',
            'gateway_name' => 'paymob',
            'paid_at' => now(),
        ]);

        // Doctor A (belongs to Clinic A) tries to issue a refund for Payment B (belongs to Clinic B)
        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_doctor_id' => $this->doctorA->id,
        ])->actingAs($this->doctorA, 'staff')
            ->postJson(route('mobile.doctor-admin.payments.refund', $paymentB->id), [
                'refund_reason' => 'محاولة استرداد عبر عيادة أخرى',
                'refund_amount' => 450.00,
            ]);

        // Must fail with 404 Not Found (tenant-isolated scope)
        $response->assertStatus(404);
        $this->assertEquals('paid', $paymentB->fresh()->status);
    }

    /**
     * Test 10: Staff without billing permissions cannot issue refund (HTTP 403).
     */
    public function test_staff_without_billing_permission_cannot_issue_refund(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'patient_id' => $this->patientA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'service_id' => $this->serviceA->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '17:00:00',
            'end_time' => '17:30:00',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'paid_amount' => 300.00,
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinicA->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patientA->id,
            'amount' => 300.00,
            'currency' => 'EGP',
            'transaction_id' => 'TXN-UNAUTHORIZED-STAFF-1',
            'status' => 'paid',
            'gateway_name' => 'paymob',
            'paid_at' => now(),
        ]);

        // Receptionist without manage_billing permission
        $response = $this->withSession([
            'active_clinic_id' => $this->clinicA->id,
            'active_staff_id' => $this->unauthorizedStaffA->id,
        ])->actingAs($this->unauthorizedStaffA, 'staff')
            ->postJson(route('mobile.doctor-admin.payments.refund', $payment->id), [
                'refund_reason' => 'محاولة غير مصرحة للاسترداد',
                'refund_amount' => 300.00,
            ]);

        $response->assertStatus(403);
        $response->assertJson([
            'success' => false,
            'message' => 'غير مصرح: ليس لديك الصلاحية لتنفيذ عمليات استرداد الأموال.',
        ]);

        $this->assertEquals('paid', $payment->fresh()->status);
    }
}
