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
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Modules\Payment\Services\PaymentStateMachine;
use Tests\TestCase;

class PaymentResilienceAndEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Feature $onlinePaymentFeature;

    protected Branch $branch;

    protected ClinicStaff $doctor;

    protected Patient $patient;

    protected Service $service;

    protected string $hmacSecret = 'super_secret_resilience_hmac_999';

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::first() ?? Clinic::factory()->create();

        $this->onlinePaymentFeature = Feature::firstOrCreate(
            ['key' => 'online-payments'],
            ['name' => 'المدفوعات الإلكترونية', 'is_active' => true, 'price' => 400.00, 'price_type' => 'monthly']
        );

        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        ClinicPaymentGateway::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'gateway_name' => 'paymob'],
            [
                'is_active' => true,
                'api_key' => 'test_api_key_resilience',
                'integration_id_card' => '1001',
                'hmac_secret' => $this->hmacSecret,
            ]
        );

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع المرونة والتأمين',
            'address' => 'شارع التحرير',
            'phone' => '0222748901',
            'is_active' => true,
        ]);

        $doctorRole = Role::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'name' => 'طبيب استشاري'],
            ['is_default' => true]
        );

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. أحمد حازم',
            'phone' => '01011223344',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'كريم محمود',
            'phone' => '01234567890',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'title' => 'كشف استشاري قلب',
            'price' => 250.00,
            'is_active' => true,
        ]);

        Schedule::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => strtolower(now()->format('l')),
            'start_time' => '08:00:00',
            'end_time' => '22:00:00',
            'slot_duration' => 30,
            'is_active' => true,
        ]);
    }

    /**
     * Helper to compute valid Paymob HMAC
     */
    protected function computePaymobHmac(array $data): string
    {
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

        return hash_hmac('sha512', $string, $this->hmacSecret);
    }

    /**
     * 1. Scenario 6: Duplicate Webhook arrives twice.
     * Second webhook should be ignored idempotently with 200 duplicate_ignored.
     */
    public function test_duplicate_webhook_is_idempotently_ignored(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'pending',
            'payment_method' => 'online_paymob',
            'payment_status' => 'pending',
            'paid_amount' => 250.00,
            'payment_deadline_at' => now()->addMinutes(15),
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 250.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paymob_order_id' => 'PMB-DUP-100',
            'status' => 'pending',
        ]);

        $payload = [
            'amount_cents' => 25000,
            'created_at' => '2026-09-25T14:00:00.000000',
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => 1234567,
            'integration_id' => 1001,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => 'PMB-DUP-100'],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '1234',
            'source_data_sub_type' => 'Visa',
            'source_data_type' => 'card',
            'success' => 'true',
        ];

        $hmac = $this->computePaymobHmac($payload);

        // 1. First webhook delivery
        $firstResponse = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}?hmac={$hmac}", [
            'obj' => $payload,
        ]);

        $firstResponse->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('transaction_id', '1234567');

        $this->assertEquals('paid', $payment->fresh()->status);
        $this->assertEquals('confirmed', $appointment->fresh()->status);

        // 2. Second webhook delivery (exact same transaction duplicate)
        $secondResponse = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}?hmac={$hmac}", [
            'obj' => $payload,
        ]);

        $secondResponse->assertOk()
            ->assertJsonPath('status', 'duplicate_ignored');

        // Check audit log
        $duplicateLog = PaymentWebhookLog::where('status', 'duplicate_ignored')
            ->where('transaction_id', '1234567')
            ->first();

        $this->assertNotNull($duplicateLog);
    }

    /**
     * 2. Scenario 7: Out-of-Order Webhook.
     * A late-arriving failed webhook cannot overturn an already settled/paid payment.
     */
    public function test_out_of_order_failed_webhook_cannot_overturn_paid_payment(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'status' => 'confirmed',
            'payment_method' => 'online_paymob',
            'payment_status' => 'paid',
            'paid_amount' => 250.00,
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 250.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paymob_order_id' => 'PMB-ORDER-ALREADY-PAID',
            'transaction_id' => 'TX-ALREADY-PAID-999',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        // Simulated late-arriving failed transaction for the same order
        $payload = [
            'amount_cents' => 25000,
            'created_at' => '2026-09-25T13:59:00.000000',
            'currency' => 'EGP',
            'error_occured' => 'true',
            'has_parent_transaction' => 'false',
            'id' => 999111,
            'integration_id' => 1001,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => 'PMB-ORDER-ALREADY-PAID'],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '1234',
            'source_data_sub_type' => 'Visa',
            'source_data_type' => 'card',
            'success' => 'false',
        ];

        $hmac = $this->computePaymobHmac($payload);

        $response = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}?hmac={$hmac}", [
            'obj' => $payload,
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'handled_failure');

        // Status MUST stay paid! Not overturned to failed
        $this->assertEquals('paid', $payment->fresh()->status);
        $this->assertEquals('confirmed', $appointment->fresh()->status);
    }

    /**
     * 3. Scenario 20: Amount Mismatch / Tampering detection.
     */
    public function test_amount_mismatch_is_rejected_and_appointment_not_confirmed(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'status' => 'pending',
            'payment_method' => 'online_paymob',
            'payment_status' => 'pending',
            'paid_amount' => 250.00,
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 250.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paymob_order_id' => 'PMB-ORD-TAMPER',
            'status' => 'pending',
        ]);

        // Incoming webhook with tampered amount (10.00 EGP instead of 250.00 EGP)
        $payload = [
            'amount_cents' => 1000,
            'created_at' => '2026-09-25T14:00:00.000000',
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => 555666,
            'integration_id' => 1001,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => 'PMB-ORD-TAMPER'],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '1234',
            'source_data_sub_type' => 'Visa',
            'source_data_type' => 'card',
            'success' => 'true',
        ];

        $hmac = $this->computePaymobHmac($payload);

        $response = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}?hmac={$hmac}", [
            'obj' => $payload,
        ]);

        $response->assertStatus(422);

        $this->assertEquals(PaymentStateMachine::STATUS_AMOUNT_MISMATCH, $payment->fresh()->status);
        $this->assertEquals('pending', $appointment->fresh()->status);
    }

    /**
     * 4. Scenario 19: Currency Mismatch detection.
     */
    public function test_currency_mismatch_is_rejected(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '17:00:00',
            'end_time' => '17:30:00',
            'status' => 'pending',
            'payment_method' => 'online_paymob',
            'payment_status' => 'pending',
            'paid_amount' => 250.00,
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 250.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paymob_order_id' => 'PMB-ORD-CURRENCY',
            'status' => 'pending',
        ]);

        // Incoming webhook with USD currency instead of EGP
        $payload = [
            'amount_cents' => 25000,
            'created_at' => '2026-09-25T14:00:00.000000',
            'currency' => 'USD',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => 777888,
            'integration_id' => 1001,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => 'PMB-ORD-CURRENCY'],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '1234',
            'source_data_sub_type' => 'Visa',
            'source_data_type' => 'card',
            'success' => 'true',
        ];

        $hmac = $this->computePaymobHmac($payload);

        $response = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}?hmac={$hmac}", [
            'obj' => $payload,
        ]);

        $response->assertStatus(422);

        $this->assertEquals(PaymentStateMachine::STATUS_CURRENCY_MISMATCH, $payment->fresh()->status);
        $this->assertEquals('pending', $appointment->fresh()->status);
    }

    /**
     * 5. Scenario 18: Forged Webhook / Invalid HMAC is rejected with 403.
     */
    public function test_forged_webhook_with_invalid_hmac_is_rejected(): void
    {
        $payload = [
            'amount_cents' => 25000,
            'success' => 'true',
            'id' => 12345,
            'order' => ['id' => 'FORGED-ORD'],
        ];

        $response = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}?hmac=INVALID_FORGED_SIGNATURE", [
            'obj' => $payload,
        ]);

        $response->assertStatus(403);

        $log = PaymentWebhookLog::where('status', 'invalid_signature')->first();
        $this->assertNotNull($log);
    }

    /**
     * 6. Scenario 4 & 16: Double-Click protection & reusing active checkout session.
     */
    public function test_double_click_or_repeated_pay_reuses_active_session(): void
    {
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'mock_token'], 200),
            'https://accept.paymob.com/api/ecommerce/orders' => Http::response(['id' => 999888], 200),
            'https://accept.paymob.com/api/acceptance/payment_keys' => Http::response(['token' => 'mock_payment_key_xyz'], 200),
        ]);

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '18:00:00',
            'end_time' => '18:30:00',
            'status' => 'pending',
            'payment_method' => 'online_paymob',
            'payment_status' => 'pending',
            'paid_amount' => 250.00,
            'payment_deadline_at' => now()->addMinutes(15),
        ]);

        $token = $this->patient->createToken('patient-token')->plainTextToken;

        // First click
        $firstCall = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/appointments/{$appointment->id}/pay", ['channel' => 'card']);

        $firstCall->assertOk()
            ->assertJsonPath('data.payment_token', 'mock_payment_key_xyz');

        // Second click within seconds (e.g. impatient user or network lag)
        $secondCall = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/appointments/{$appointment->id}/pay", ['channel' => 'card']);

        $secondCall->assertOk()
            ->assertJsonPath('data.payment_token', 'mock_payment_key_xyz')
            ->assertJsonPath('message', 'تم استرجاع رابط السداد الحالي بنجاح.');

        // Verify only 1 payment was created in database
        $count = Payment::where('appointment_id', $appointment->id)->count();
        $this->assertEquals(1, $count);
    }

    /**
     * 7. Scenario 3: Idempotent Result Polling (Refresh proof).
     */
    public function test_payment_status_polling_is_read_only_and_idempotent(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '19:00:00',
            'end_time' => '19:30:00',
            'status' => 'confirmed',
            'payment_method' => 'online_paymob',
            'payment_status' => 'paid',
            'paid_amount' => 250.00,
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 250.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'transaction_id' => 'TX-100200',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $token = $this->patient->createToken('patient-token')->plainTextToken;

        // Poll multiple times (e.g. user refreshes result page 3 times)
        for ($i = 0; $i < 3; $i++) {
            $response = $this->withHeader('Authorization', "Bearer {$token}")
                ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
                ->getJson("/api/v1/appointments/{$appointment->id}/payment-status");

            $response->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('is_paid', true)
                ->assertJsonPath('payment_status', 'paid')
                ->assertJsonPath('payment.transaction_id', 'TX-100200');
        }

        // Verify no extra payment or state changes occurred
        $this->assertEquals(1, Payment::where('appointment_id', $appointment->id)->count());
    }

    /**
     * 8. Scenario 8 & 12: Automated Reconciliation command handles missed webhooks.
     */
    public function test_reconciliation_command_confirms_appointment_if_gateway_captured(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '20:00:00',
            'end_time' => '20:30:00',
            'status' => 'pending',
            'payment_method' => 'online_paymob',
            'payment_status' => 'pending',
            'paid_amount' => 250.00,
            'payment_deadline_at' => now()->addMinutes(15),
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 250.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'transaction_id' => 'TX-RECONCILE-555',
            'paymob_order_id' => 'ORD-RECONCILE-555',
            'status' => 'pending',
            'created_at' => Carbon::now()->subMinutes(10), // Created 10 mins ago
        ]);

        // Mock Paymob inquiry API returning success
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'mock_token'], 200),
            'https://accept.paymob.com/api/acceptance/transactions/TX-RECONCILE-555*' => Http::response([
                'id' => 'TX-RECONCILE-555',
                'success' => true,
                'amount_cents' => 25000,
                'currency' => 'EGP',
            ], 200),
        ]);

        $exitCode = Artisan::call('payments:reconcile', [
            '--clinic' => $this->clinic->id,
            '--buffer' => 0,
        ]);

        $this->assertEquals(0, $exitCode);

        // Payment must be reconciled to paid and appointment confirmed!
        $this->assertEquals('paid', $payment->fresh()->status);
        $this->assertEquals('confirmed', $appointment->fresh()->status);

        $log = PaymentWebhookLog::where('status', 'reconciled_paid')
            ->where('transaction_id', 'TX-RECONCILE-555')
            ->first();

        $this->assertNotNull($log);
    }

    /**
     * 9. Scenario 25 & 30: Decoupled Fulfillment Job is idempotent and safe against duplicate executions.
     */
    public function test_fulfillment_job_is_idempotent_and_safe_against_duplicate_execution(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '21:00:00',
            'end_time' => '21:30:00',
            'status' => 'pending',
            'payment_method' => 'online_paymob',
            'payment_status' => 'pending',
            'paid_amount' => 250.00,
            'payment_deadline_at' => now()->addMinutes(15),
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 250.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'transaction_id' => 'TX-JOB-12345',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        // First job execution
        \App\Jobs\FulfillAppointmentPaymentJob::dispatchSync($payment->id);

        $this->assertEquals('confirmed', $appointment->fresh()->status);
        $this->assertEquals('paid', $appointment->fresh()->payment_status);

        // Second duplicate job execution (worker retry or duplicate dispatch)
        \App\Jobs\FulfillAppointmentPaymentJob::dispatchSync($payment->id);

        // State remains cleanly confirmed and paid without exception
        $this->assertEquals('confirmed', $appointment->fresh()->status);
        $this->assertEquals('paid', $appointment->fresh()->payment_status);
    }

    public function test_signed_webhook_without_local_payment_is_rejected(): void
    {
        $payload = [
            'amount_cents' => 25000,
            'currency' => 'EGP',
            'id' => 445566,
            'order' => ['id' => 'UNKNOWN-LOCAL-ORDER'],
            'success' => 'true',
        ];
        $hmac = $this->computePaymobHmac($payload);

        $response = $this->postJson(
            "/api/v1/payments/paymob/webhook/{$this->clinic->id}?hmac={$hmac}",
            ['obj' => $payload]
        );

        $response->assertStatus(422);
    }

    public function test_payment_status_cannot_be_read_for_another_patient(): void
    {
        $otherPatient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض آخر',
            'phone' => '01000009999',
            'is_active' => true,
        ]);

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $otherPatient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '19:00:00',
            'end_time' => '19:30:00',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
        ]);
        $token = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/appointments/{$appointment->id}/payment-status")
            ->assertStatus(403);
    }

    public function test_payment_gateways_fail_closed_without_webhook_secret(): void
    {
        $paymob = app(\Modules\Payment\Gateways\PaymobGateway::class)
            ->setCredentials(['hmac_secret' => 'mock_hmac_secret']);
        $moyasar = app(\Modules\Payment\Gateways\MoyasarGateway::class)
            ->setCredentials(['hmac_secret' => null]);

        $this->assertFalse($paymob->verifyWebhook([], 'anything'));
        $this->assertFalse($moyasar->verifyWebhook(['id' => 'invoice', 'status' => 'paid'], 'anything'));
    }

    public function test_mobile_appointment_pages_do_not_resolve_foreign_or_guest_appointments(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
        ]);
        $appointment->update(['booking_code' => 'APT-SECURE-999']);

        $guest = $this->get('/mobile/booking/appointment-details?appointment_id='.$appointment->id);
        $guest->assertOk()->assertDontSee($this->patient->name);

        $otherPatient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض غير مصرح له',
            'phone' => '01000008888',
            'is_active' => true,
        ]);
        $otherToken = $otherPatient->createToken('mobile', ['clinic:'.$this->clinic->id])->plainTextToken;

        $foreign = $this->withHeader('Authorization', 'Bearer '.$otherToken)
            ->get('/mobile/booking/appointment-details?appointment_id='.$appointment->id);
        $foreign->assertOk()->assertDontSee($this->patient->name);
    }

    public function test_booking_success_page_is_read_only_and_never_marks_payment_paid(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
            'payment_method' => 'online_paymob',
            'payment_status' => 'pending',
            'paid_amount' => 0,
        ]);
        $token = $this->patient->createToken('mobile', ['clinic:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->get('/mobile/booking/success?appointment_id='.$appointment->id.'&payment_method=card');

        $response->assertOk()->assertSee('في انتظار تأكيد الدفع الإلكتروني');
        $this->assertSame('pending', $appointment->fresh()->payment_status);
        $this->assertSame(0.0, (float) $appointment->fresh()->paid_amount);
    }

    public function test_mobile_appointments_query_cannot_select_another_patient(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'confirmed',
        ]);
        $appointment->update(['booking_code' => 'APT-APPOINTMENTS-999']);

        $response = $this->get('/mobile/appointments?patient_id='.$this->patient->id);

        $response->assertOk()->assertDontSee($appointment->booking_code)->assertDontSee($this->patient->name);
    }

    public function test_guest_cannot_create_a_booking_without_an_authenticated_patient_or_staff(): void
    {
        $response = $this->postJson('/mobile/booking', [
            'branch_id' => (string) $this->branch->id,
            'service_id' => (string) $this->service->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'appointment_time' => '10:00 ص',
            'patient_name' => 'زائر غير موثق',
            'patient_phone' => '01012345678',
        ]);

        $response->assertStatus(401);
        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseMissing('patients', ['phone' => '01012345678']);
    }

    public function test_failed_online_refund_does_not_mark_payment_as_refunded(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'confirmed',
            'payment_method' => 'online_paymob',
            'payment_status' => 'paid',
            'paid_amount' => 250.00,
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 250.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'transaction_id' => 'TX-REFUND-FAIL-1',
            'status' => 'paid',
        ]);

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response([], 503),
        ]);

        $result = app(\App\Services\Booking\AppointmentService::class)
            ->cancelAppointment($appointment->id, $this->patient, 'اختبار فشل الاسترداد');

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('لم يكتمل', $result['message']);
        $this->assertSame('cancelled', $appointment->fresh()->status);
        $this->assertSame('paid', $appointment->fresh()->payment_status);
        $this->assertSame('paid', $payment->fresh()->status);
    }

    public function test_moyasar_webhook_cannot_resurrect_a_refunded_payment(): void
    {
        ClinicPaymentGateway::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'gateway_name' => 'moyasar'],
            [
                'is_active' => true,
                'api_key' => 'moyasar_test_key',
                'currency' => 'EGP',
                'hmac_secret' => 'moyasar_test_secret',
            ]
        );

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'status' => 'cancelled',
            'payment_method' => 'moyasar_creditcard',
            'payment_status' => 'refunded',
            'paid_amount' => 250.00,
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 250.00,
            'currency' => 'EGP',
            'payment_method' => 'creditcard',
            'gateway_name' => 'moyasar',
            'paymob_order_id' => 'MOY-REFUNDED-1',
            'transaction_id' => 'MOY-REFUNDED-TXN',
            'status' => 'refunded',
        ]);

        $response = $this->withHeader('X-Moyasar-Signature', 'moyasar_test_secret')
            ->postJson("/api/v1/payments/moyasar/webhook/{$this->clinic->id}", [
                'id' => 'MOY-LATE-TXN',
                'status' => 'paid',
                'amount' => 25000,
                'currency' => 'EGP',
                'metadata' => ['order_id' => 'MOY-REFUNDED-1'],
                'source' => ['type' => 'creditcard'],
            ]);

        $response->assertOk()->assertJsonPath('status', 'out_of_order_ignored');
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame('cancelled', $appointment->fresh()->status);
        $this->assertSame('refunded', $appointment->fresh()->payment_status);
    }

    public function test_concurrent_payment_initialization_is_rejected_while_another_request_holds_the_lock(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'status' => 'confirmed',
            'payment_method' => 'online_paymob',
            'payment_status' => 'pending',
            'paid_amount' => 0.00,
            'payment_deadline_at' => now()->addMinutes(15),
        ]);

        $lock = Cache::lock('appointment-payment-init:'.$this->clinic->id.':'.$appointment->id, 60);
        $this->assertTrue($lock->get());

        try {
            $token = $this->patient->createToken('patient-token')->plainTextToken;
            $response = $this->withHeader('Authorization', "Bearer {$token}")
                ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
                ->postJson("/api/v1/appointments/{$appointment->id}/pay", ['channel' => 'card']);

            $response->assertStatus(409);
            $this->assertDatabaseCount('payments', 0);
        } finally {
            $lock->release();
        }
    }
}
