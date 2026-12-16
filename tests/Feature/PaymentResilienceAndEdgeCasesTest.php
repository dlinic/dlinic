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

        $doctorGateway = ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'test_api_key_resilience',
                'sandbox_secret_key' => 'egy_sk_test_resiliencefixture123',
                'sandbox_public_key' => 'egy_pk_test_resiliencefixture123',
                'sandbox_integration_id_card' => '1001',
                'verified_methods' => ['card'],
                'sandbox_iframe_id' => '9001',
                'sandbox_hmac_secret' => $this->hmacSecret,
            ],
        ]);
        $doctorGateway->refresh()->forceFill([
            'test_verified_at' => now(),
            'verified_credential_fingerprint' => $doctorGateway->currentCredentialFingerprint(),
            'verified_merchant_fingerprint' => hash_hmac(
                'sha256',
                'paymob-merchant-profile:6001',
                (string) config('app.key')
            ),
        ])->save();

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'كريم محمود',
            'phone' => '01234567890',
            'email' => 'patient@example.test',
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
            'gateway_response' => $this->doctorWebhookAttemptMetadata(),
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
        $firstResponse = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}/{$this->doctor->id}?hmac={$hmac}", [
            'obj' => $payload,
        ]);
        $firstResponse->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('transaction_id', '1234567');

        $this->assertEquals('paid', $payment->fresh()->status);
        $this->assertEquals('confirmed', $appointment->fresh()->status);

        // 2. Second webhook delivery (exact same transaction duplicate)
        $secondResponse = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}/{$this->doctor->id}?hmac={$hmac}", [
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
            'gateway_response' => $this->doctorWebhookAttemptMetadata(),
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

        $response = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}/{$this->doctor->id}?hmac={$hmac}", [
            'obj' => $payload,
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'out_of_order');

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
            'gateway_response' => $this->doctorWebhookAttemptMetadata(),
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

        $response = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}/{$this->doctor->id}?hmac={$hmac}", [
            'obj' => $payload,
        ]);

        $response->assertStatus(422);

        $this->assertSame(PaymentStateMachine::STATUS_PENDING, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->transaction_id);
        $this->assertSame($this->doctorWebhookAttemptMetadata(), $payment->fresh()->gateway_response);
        $this->assertEquals('pending', $appointment->fresh()->status);
        $this->assertEquals('pending', $appointment->fresh()->payment_status);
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
            'gateway_response' => $this->doctorWebhookAttemptMetadata(),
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

        $response = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}/{$this->doctor->id}?hmac={$hmac}", [
            'obj' => $payload,
        ]);

        $response->assertStatus(422);

        $this->assertSame(PaymentStateMachine::STATUS_PENDING, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->transaction_id);
        $this->assertSame($this->doctorWebhookAttemptMetadata(), $payment->fresh()->gateway_response);
        $this->assertEquals('pending', $appointment->fresh()->status);
        $this->assertEquals('pending', $appointment->fresh()->payment_status);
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

        $response = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}/{$this->doctor->id}?hmac=INVALID_FORGED_SIGNATURE", [
            'obj' => $payload,
        ]);

        $response->assertStatus(403);

        $log = PaymentWebhookLog::where('status', 'invalid_signature')->first();
        $this->assertNotNull($log);
    }

    public function test_webhook_rejects_array_hmac_without_throwing_or_changing_payment_state(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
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
            'paymob_order_id' => 'MALFORMED-HMAC-ORDER',
            'gateway_response' => ['integration_id' => 1001, 'gateway_mode' => 'sandbox_test'],
            'status' => 'pending',
        ]);

        $response = $this->postJson(
            "/api/v1/payments/paymob/webhook/{$this->clinic->id}/{$this->doctor->id}",
            [
                'hmac' => ['malformed-signature'],
                'obj' => [
                    'amount_cents' => 25000,
                    'currency' => 'EGP',
                    'id' => 12345,
                    'order' => ['id' => 'MALFORMED-HMAC-ORDER'],
                    'success' => 'true',
                ],
            ]
        );

        $response->assertStatus(403);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertNull($payment->fresh()->transaction_id);
        $this->assertSame('pending', $appointment->fresh()->payment_status);
        $this->assertDatabaseHas('payment_webhook_logs', [
            'clinic_id' => $this->clinic->id,
            'gateway_name' => 'paymob',
            'status' => 'invalid_signature',
        ]);
    }

    private function doctorWebhookAttemptMetadata(): array
    {
        return [
            'integration_id' => 1001,
            'gateway_mode' => 'sandbox_test',
            'doctor_checkout_fingerprint' => app(\Modules\Payment\Services\PaymentManager::class)
                ->forDoctor($this->doctor, 'paymob')->doctorCheckoutFingerprint('card'),
        ];
    }

    private function createWebhookPayment(string $orderId): array
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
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
            'paymob_order_id' => $orderId,
            'gateway_response' => $this->doctorWebhookAttemptMetadata(),
            'status' => 'pending',
        ]);

        return [$appointment, $payment];
    }

    private function validPaymobWebhookPayload(string $orderId, array $overrides = []): array
    {
        return array_replace([
            'amount_cents' => 25000,
            'created_at' => '2026-11-22T14:00:00.000000',
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => 'TX-'.str_replace('-', '', $orderId),
            'integration_id' => 1001,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => $orderId],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '1234',
            'source_data_sub_type' => 'Visa',
            'source_data_type' => 'card',
            'success' => 'true',
        ], $overrides);
    }

    private function sendSignedPaymobWebhook(array $payload)
    {
        $hmac = $this->computePaymobHmac($payload);

        return $this->postJson(
            "/api/v1/payments/paymob/webhook/{$this->clinic->id}/{$this->doctor->id}?hmac={$hmac}",
            ['obj' => $payload]
        );
    }

    private function sendSignedPaymobIntegrationWebhook(array $payload, int $routeIntegrationId)
    {
        $hmac = $this->computePaymobHmac($payload);

        return $this->postJson(
            "/api/v1/payments/paymob/webhook/{$this->clinic->id}/integration/{$routeIntegrationId}?hmac={$hmac}",
            ['obj' => $payload]
        );
    }

    public function test_non_settlement_paymob_events_never_mutate_payment_or_appointment(): void
    {
        $events = [
            'pending' => ['pending' => 'true'],
            'authorization_only' => ['is_auth' => 'true', 'is_standalone_payment' => 'false', 'is_capture' => 'false'],
            'voided' => ['is_voided' => 'true'],
            'refunded' => ['is_refunded' => 'true'],
            'not_captured' => ['is_standalone_payment' => 'false', 'is_capture' => 'false'],
        ];

        foreach ($events as $name => $overrides) {
            $orderId = 'NONSETTLE-'.$name;
            [$appointment, $payment] = $this->createWebhookPayment($orderId);
            $response = $this->sendSignedPaymobWebhook($this->validPaymobWebhookPayload($orderId, $overrides));

            $response->assertStatus(202)->assertJsonPath('status', 'ignored_non_settlement');
            $this->assertSame('pending', $payment->fresh()->status, "Payment changed for {$name} callback.");
            $this->assertNull($payment->fresh()->transaction_id, "Transaction was recorded for {$name} callback.");
            $this->assertSame('pending', $appointment->fresh()->payment_status, "Appointment changed for {$name} callback.");
        }
    }

    public function test_webhook_must_match_the_integration_used_to_create_the_payment(): void
    {
        [$appointment, $payment] = $this->createWebhookPayment('INTEGRATION-MISMATCH');
        $response = $this->sendSignedPaymobWebhook(
            $this->validPaymobWebhookPayload('INTEGRATION-MISMATCH', ['integration_id' => 2002])
        );

        $response->assertStatus(403);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertNull($payment->fresh()->transaction_id);
        $this->assertSame('pending', $appointment->fresh()->payment_status);
    }

    public function test_capture_after_deadline_cancellation_is_recorded_for_review(): void
    {
        // The payment deadline cancels the appointment right before the
        // patient's capture webhook arrives. The captured money must be
        // recorded for review (disputed) instead of silently dropped.
        $orderId = 'LATE-CAPTURE-CLOSED-APT';
        [$appointment, $payment] = $this->createWebhookPayment($orderId);

        $appointment->update([
            'status' => 'rejected',
            'payment_status' => 'pending',
        ]);

        $this->sendSignedPaymobWebhook($this->validPaymobWebhookPayload($orderId))
            ->assertOk()
            ->assertJsonPath('status', 'late_capture_review');

        $payment->refresh();
        $this->assertSame('disputed', $payment->status, 'A captured payment on a closed booking must be flagged for review.');
        $this->assertNotNull($payment->transaction_id);
        $this->assertSame(true, $payment->gateway_response['late_capture_review']['recovery_required'] ?? null);
    }

    public function test_successful_retry_after_definitive_failure_is_recorded_for_review(): void
    {
        $orderId = 'RETRY-AFTER-FAIL-01';
        [$appointment, $payment] = $this->createWebhookPayment($orderId);

        // Attempt T1: definitive decline -> payment failed, transaction T1 stored.
        $this->sendSignedPaymobWebhook(
            $this->validPaymobWebhookPayload($orderId, [
                'id' => 'TX-RETRY-FAIL-1',
                'success' => 'false',
                'error_occured' => 'true',
            ])
        )->assertOk();

        $payment->refresh();
        $this->assertSame('failed', $payment->status);
        $this->assertSame('TX-RETRY-FAIL-1', (string) $payment->transaction_id);

        // Attempt T2: the customer retries on the same order and succeeds.
        $this->sendSignedPaymobWebhook(
            $this->validPaymobWebhookPayload($orderId, [
                'id' => 'TX-RETRY-SUCCESS-2',
            ])
        )->assertOk()->assertJsonPath('status', 'late_capture_review');

        $payment->refresh();
        $this->assertSame('disputed', $payment->status, 'The captured retry must be flagged for review.');
        $this->assertSame('TX-RETRY-SUCCESS-2', (string) $payment->transaction_id);
        $this->assertTrue((bool) ($payment->gateway_response['late_capture_review']['recovery_required'] ?? false));

        // The booking itself is NOT auto-fulfilled from the reviewed capture.
        $this->assertSame('pending', $appointment->fresh()->payment_status);
    }

    public function test_integration_scoped_processed_callback_requires_the_signed_integration_to_match_the_route(): void
    {
        $orderId = 'INTEGRATION-ROUTE-MISMATCH';
        [$appointment, $payment] = $this->createWebhookPayment($orderId);

        $this->sendSignedPaymobIntegrationWebhook(
            $this->validPaymobWebhookPayload($orderId),
            2002
        )->assertForbidden();

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertNull($payment->fresh()->transaction_id);
        $this->assertSame('pending', $appointment->fresh()->payment_status);
        $this->assertSame(0, PaymentWebhookLog::where('clinic_id', $this->clinic->id)
            ->where('status', 'handled_success')
            ->count());
    }

    public function test_matching_integration_scoped_processed_callback_uses_the_bound_doctor_account(): void
    {
        $orderId = 'INTEGRATION-ROUTE-MATCH';
        [$appointment, $payment] = $this->createWebhookPayment($orderId);

        $this->sendSignedPaymobIntegrationWebhook(
            $this->validPaymobWebhookPayload($orderId),
            1001
        )->assertOk();

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $appointment->fresh()->payment_status);
        $this->assertNotNull($payment->fresh()->transaction_id);
    }

    public function test_integration_scoped_response_callback_is_signed_and_read_only(): void
    {
        $orderId = '867530901';
        [$appointment, $payment] = $this->createWebhookPayment($orderId);
        $query = $this->validPaymobWebhookPayload($orderId);
        $query['order'] = $orderId;
        $query['hmac'] = $this->computePaymobHmac($query);

        $response = $this->get('/api/v1/payments/paymob/response/'.$this->clinic->id.'/integration/1001?'.http_build_query($query));

        $response->assertRedirect();
        $this->assertStringContainsString($appointment->booking_code, (string) $response->headers->get('Location'));
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertNull($payment->fresh()->transaction_id);
        $this->assertSame('pending', $appointment->fresh()->payment_status);
    }

    public function test_browser_return_page_speaks_the_patients_app_language(): void
    {
        $orderId = '867530902';
        [$appointment] = $this->createWebhookPayment($orderId);
        $query = $this->validPaymobWebhookPayload($orderId);
        $query['order'] = $orderId;
        $query['hmac'] = $this->computePaymobHmac($query);
        $url = '/api/v1/payments/paymob/response/'.$this->clinic->id.'/'.$this->doctor->id.'?'.http_build_query($query);

        // Outside local/testing the system browser (no app headers) gets the return page.
        $this->app['env'] = 'production';
        try {
            $this->patient->forceFill(['locale' => 'ar'])->save();
            $this->get($url)->assertOk()
                ->assertSee('dir="rtl"', false)
                ->assertSee(trans('mobile.payment_return.open_app', [], 'ar'))
                ->assertSee($appointment->booking_code);

            $this->patient->forceFill(['locale' => 'en'])->save();
            $this->get($url)->assertOk()
                ->assertSee('dir="ltr"', false)
                ->assertSee('Back to the Dlinic app');
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_webhook_rejects_a_different_credential_generation_even_with_a_valid_signature(): void
    {
        $orderId = 'CREDENTIAL-GENERATION-MISMATCH';
        [$appointment, $payment] = $this->createWebhookPayment($orderId);
        $payment->update([
            'gateway_response' => array_merge($payment->gateway_response, [
                'doctor_checkout_fingerprint' => str_repeat('a', 64),
            ]),
        ]);

        $this->sendSignedPaymobWebhook($this->validPaymobWebhookPayload($orderId))->assertForbidden();

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertNull($payment->fresh()->transaction_id);
        $this->assertSame('pending', $appointment->fresh()->payment_status);
        $this->assertDatabaseHas('payment_webhook_logs', [
            'clinic_id' => $this->clinic->id,
            'status' => 'credential_mismatch',
        ]);
    }

    public function test_webhook_rejects_legacy_attempt_without_bound_credential_generation(): void
    {
        $orderId = 'UNBOUND-CREDENTIAL-GENERATION';
        [$appointment, $payment] = $this->createWebhookPayment($orderId);
        $metadata = $payment->gateway_response;
        unset($metadata['doctor_checkout_fingerprint']);
        $payment->update(['gateway_response' => $metadata]);

        $this->sendSignedPaymobWebhook($this->validPaymobWebhookPayload($orderId))->assertForbidden();

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertNull($payment->fresh()->transaction_id);
        $this->assertSame('pending', $appointment->fresh()->payment_status);
        $this->assertDatabaseHas('payment_webhook_logs', [
            'clinic_id' => $this->clinic->id,
            'status' => 'credential_mismatch',
        ]);
    }

    public function test_webhook_requires_transaction_id_and_integration_id(): void
    {
        foreach (['missing_transaction' => ['id'], 'missing_integration' => ['integration_id']] as $name => $keys) {
            $orderId = 'MISSING-'.$name;
            [$appointment, $payment] = $this->createWebhookPayment($orderId);
            $payload = $this->validPaymobWebhookPayload($orderId);
            foreach ($keys as $key) {
                unset($payload[$key]);
            }

            $this->sendSignedPaymobWebhook($payload)->assertStatus(422);
            $this->assertSame('pending', $payment->fresh()->status);
            $this->assertNull($payment->fresh()->transaction_id);
            $this->assertSame('pending', $appointment->fresh()->payment_status);
        }
    }

    public function test_incomplete_failure_callback_is_acknowledged_without_mutating_payment(): void
    {
        [$appointment, $payment] = $this->createWebhookPayment('INCOMPLETE-FAILURE');
        $payload = $this->validPaymobWebhookPayload('INCOMPLETE-FAILURE', [
            'success' => 'false',
            'error_occured' => 'false',
        ]);

        $this->sendSignedPaymobWebhook($payload)
            ->assertStatus(202)
            ->assertJsonPath('status', 'ignored_non_settlement');

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('pending', $appointment->fresh()->payment_status);
    }

    public function test_definitive_failure_callback_with_wrong_amount_or_currency_cannot_mutate_payment(): void
    {
        foreach ([
            'amount' => ['amount_cents' => 1],
            'currency' => ['currency' => 'USD'],
        ] as $case => $overrides) {
            $orderId = 'FAILURE-MISMATCH-'.$case;
            [$appointment, $payment] = $this->createWebhookPayment($orderId);
            $originalGatewayResponse = $payment->gateway_response;
            $payload = $this->validPaymobWebhookPayload($orderId, array_merge($overrides, [
                'success' => 'false',
                'error_occured' => 'true',
            ]));

            $this->sendSignedPaymobWebhook($payload)
                ->assertStatus(422)
                ->assertJsonPath('status', $case.'_mismatch');

            $this->assertSame('pending', $payment->fresh()->status, "{$case} mismatch changed payment state.");
            $this->assertNull($payment->fresh()->transaction_id, "{$case} mismatch recorded a transaction.");
            $this->assertSame($originalGatewayResponse, $payment->fresh()->gateway_response);
            $this->assertSame('pending', $appointment->fresh()->status);
            $this->assertSame('pending', $appointment->fresh()->payment_status);
        }
    }

    public function test_webhook_audit_payload_fully_redacts_signatures_and_personal_data(): void
    {
        $sanitized = PaymentWebhookLog::sanitizePayload([
            'hmac' => 'sensitive-hmac-value',
            'obj' => [
                'source_data' => ['pan' => '4111111111111111'],
                'payment_token' => 'sensitive-payment-token',
                'billing_data' => ['email' => 'patient@example.test', 'phone_number' => '+201000000000'],
                'order' => [
                    'id' => 123,
                    'shipping_data' => ['building' => '12', 'apartment' => '4'],
                    'customer' => ['building' => '7', 'floor' => '3', 'city' => 'Giza'],
                ],
                'public_customer_fingerprint' => 'fp-123',
                'merchant' => ['id' => 9, 'phones' => ['+201000000001'], 'emails' => ['clinic@example.test']],
                'data' => ['ip' => '41.1.2.3'],
                'redirect_url' => 'https://accept.paymob.com/unifiedcheckout/payment-status?payment_token=secret',
                'success' => true,
            ],
        ]);

        $this->assertSame('[REDACTED]', $sanitized['hmac']);
        $this->assertSame('[REDACTED]', $sanitized['obj']['source_data']['pan']);
        $this->assertSame('[REDACTED]', $sanitized['obj']['payment_token']);
        $this->assertSame('[REDACTED]', $sanitized['obj']['billing_data']);
        $this->assertSame('[REDACTED]', $sanitized['obj']['order']['shipping_data']);
        $this->assertSame('[REDACTED]', $sanitized['obj']['order']['customer']);
        $this->assertSame('[REDACTED]', $sanitized['obj']['public_customer_fingerprint']);
        $this->assertSame('[REDACTED]', $sanitized['obj']['merchant']['phones']);
        $this->assertSame('[REDACTED]', $sanitized['obj']['merchant']['emails']);
        $this->assertSame('[REDACTED]', $sanitized['obj']['data']['ip']);
        $this->assertSame('[REDACTED]', $sanitized['obj']['redirect_url']);
        $this->assertSame(9, $sanitized['obj']['merchant']['id']);
        // Fields the payment flow needs stay readable.
        $this->assertSame(123, $sanitized['obj']['order']['id']);
        $this->assertTrue($sanitized['obj']['success']);
    }

    /**
     * 6. Scenario 4 & 16: Double-Click protection & reusing active checkout session.
     */
    public function test_double_click_or_repeated_pay_reuses_active_session(): void
    {
        Http::fake(fn ($request) => str_ends_with($request->url(), '/v1/intention/')
            ? Http::response([
                'client_secret' => 'egy_csk_test_resiliencecheckout',
                'intention_order_id' => 999888,
                'id' => 'pi_test_resiliencecheckout',
                'payment_methods' => [[
                    'integration_id' => (int) $request['payment_methods'][0],
                    'live' => false,
                ]],
            ], 201)
            : Http::response([], 404));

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
            ->assertJsonPath('data.payment_token', 'egy_csk_test_resiliencecheckout');

        // Second click within seconds (e.g. impatient user or network lag)
        $secondCall = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/appointments/{$appointment->id}/pay", ['channel' => 'card']);

        $secondCall->assertOk()
            ->assertJsonPath('data.payment_token', 'egy_csk_test_resiliencecheckout')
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
            'paid_amount' => 0.00,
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
            'gateway_response' => [
                'integration_id' => 1001,
                'gateway_mode' => 'sandbox_test',
                'doctor_checkout_fingerprint' => app(\Modules\Payment\Services\PaymentManager::class)
                    ->forDoctor($this->doctor, 'paymob')->doctorCheckoutFingerprint('card'),
            ],
            'created_at' => Carbon::now()->subMinutes(10), // Created 10 mins ago
        ]);

        $inquiry = [
            'id' => 'TX-RECONCILE-555',
            'order' => ['id' => 'ORD-RECONCILE-555'],
            'integration_id' => 1001,
            'success' => true,
            'pending' => false,
            'is_auth' => false,
            'is_standalone_payment' => true,
            'is_voided' => false,
            'is_refunded' => false,
            'error_occured' => false,
            'amount_cents' => 25000,
            'currency' => 'EGP',
        ];
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'mock_token'], 200),
            'https://accept.paymob.com/api/acceptance/transactions/TX-RECONCILE-555*' => Http::sequence()
                ->push(array_replace($inquiry, ['amount_cents' => 24999]))
                ->push(array_diff_key($inquiry, ['currency' => true]))
                ->push($inquiry),
        ]);

        for ($invalidAttempt = 0; $invalidAttempt < 2; $invalidAttempt++) {
            $this->assertEquals(0, Artisan::call('payments:reconcile', [
                '--clinic' => $this->clinic->id,
                '--buffer' => 0,
            ]));
            $this->assertSame('pending', $payment->fresh()->status);
            $this->assertSame('pending', $appointment->fresh()->status);
        }

        $this->assertEquals(0, Artisan::call('payments:reconcile', [
            '--clinic' => $this->clinic->id,
            '--buffer' => 0,
        ]));

        // Payment must be reconciled to paid and appointment confirmed!
        $this->assertEquals('paid', $payment->fresh()->status);
        $this->assertEquals('confirmed', $appointment->fresh()->status);

        $log = PaymentWebhookLog::where('status', 'reconciled_paid')
            ->where('transaction_id', 'TX-RECONCILE-555')
            ->first();

        $this->assertNotNull($log);
    }

    /** Paymob's payment message never arrived: the payment has only the order number and is still found. */
    public function test_reconciliation_finds_a_payment_through_its_order_number(): void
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
            'paid_amount' => 0.00,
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
            'paymob_order_id' => '778899',
            'status' => 'pending',
            'gateway_response' => [
                'integration_id' => 1001,
                'gateway_mode' => 'sandbox_test',
                'doctor_checkout_fingerprint' => app(\Modules\Payment\Services\PaymentManager::class)
                    ->forDoctor($this->doctor, 'paymob')->doctorCheckoutFingerprint('card'),
            ],
            'created_at' => Carbon::now()->subMinutes(10),
        ]);

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'mock_token'], 200),
            'https://accept.paymob.com/api/ecommerce/orders/transaction_inquiry' => Http::response([
                'id' => 99001122,
                'order' => ['id' => 778899],
                'integration_id' => 1001,
                'success' => true,
                'pending' => false,
                'is_auth' => false,
                'is_standalone_payment' => true,
                'is_voided' => false,
                'is_refunded' => false,
                'error_occured' => false,
                'amount_cents' => 25000,
                'currency' => 'EGP',
            ]),
        ]);

        $this->assertEquals(0, Artisan::call('payments:reconcile', ['--clinic' => $this->clinic->id, '--buffer' => 0]));

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('99001122', (string) $payment->fresh()->transaction_id);
        $this->assertSame('confirmed', $appointment->fresh()->status);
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

        // Staff and patient are told once, only by the run that confirms the booking.
        $push = \Mockery::mock(\Modules\Notification\Services\PushNotificationService::class);
        $push->shouldReceive('notifyPaidAppointment')->once();
        $push->shouldNotReceive('notifyNewAppointment');
        $this->app->instance(\Modules\Notification\Services\PushNotificationService::class, $push);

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
            "/api/v1/payments/paymob/webhook/{$this->clinic->id}/{$this->doctor->id}?hmac={$hmac}",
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

    public function test_payment_status_is_scoped_to_the_assigned_doctor(): void
    {
        [$appointment, $payment] = $this->createWebhookPayment('paymob-order-audit');
        $otherDoctor = ClinicStaff::factory()->create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $this->doctor->role_id,
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);
        $abilities = ['clinic_id:'.$this->clinic->id];
        $path = "/api/v1/appointments/{$appointment->id}/payment-status";

        \Laravel\Sanctum\Sanctum::actingAs($otherDoctor, $abilities);
        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson($path)
            ->assertForbidden()
            ->assertJsonMissingPath('payment');

        \Laravel\Sanctum\Sanctum::actingAs($this->doctor, $abilities);
        $this->getJson($path)
            ->assertOk()
            ->assertJsonPath('payment.id', $payment->id);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_payment_gateways_fail_closed_without_webhook_secret(): void
    {
        $paymob = app(\Modules\Payment\Gateways\PaymobGateway::class)
            ->setCredentials(['hmac_secret' => 'mock_hmac_secret']);

        $this->assertFalse($paymob->verifyWebhook([], 'anything'));
        $this->expectException(\InvalidArgumentException::class);
        app(\Modules\Payment\Services\PaymentManager::class)->gateway('moyasar');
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

    public function test_moyasar_webhook_route_is_disabled(): void
    {
        $this->postJson("/api/v1/payments/moyasar/webhook/{$this->clinic->id}", [])
            ->assertNotFound();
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
