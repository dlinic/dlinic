<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Modules\Appointment\Models\Schedule;
use Modules\Appointment\Services\AppointmentService;
use Modules\Payment\DTO\PaymentPayload;
use Modules\Payment\Gateways\PaymobGateway;
use Modules\Payment\Models\ClinicPaymentGateway;
use Tests\TestCase;

class PaymobEnvironmentProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Branch $branch;

    protected ClinicStaff $doctor;

    protected Patient $patient;

    protected Service $service;

    protected Appointment $appointment;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::today()->setTime(10, 0, 0));

        $this->clinic = Clinic::factory()->create([
            'status' => 'active',
            'name' => 'عيادة اختبار الحماية',
        ]);

        $onlinePaymentFeature = Feature::firstOrCreate(
            ['key' => 'online-payments'],
            ['name' => 'المدفوعات الإلكترونية', 'is_active' => true, 'price' => 400.00, 'price_type' => 'monthly']
        );

        ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $onlinePaymentFeature->id,
            'is_enabled' => true,
            'is_active' => true,
            'price' => 400.00,
        ]);

        $bookingFeature = Feature::firstOrCreate(
            ['key' => 'online-booking'],
            ['name' => 'الحجز الإلكتروني', 'is_active' => true, 'price' => 0.00, 'price_type' => 'monthly']
        );

        ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $bookingFeature->id,
            'is_enabled' => true,
            'is_active' => true,
            'price' => 0.00,
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع التجريبي',
            'address' => 'القاهرة',
            'phone' => '0222748901',
            'is_active' => true,
        ]);

        $doctorRole = Role::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'name' => 'طبيب معالج'],
            ['is_default' => true]
        );

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. حسام التجريبي',
            'phone' => '01099887711',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض تجريبي',
            'phone' => '01122334400',
            'email' => 'patient@example.test',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'title' => 'كشف أمان البوابة',
            'price' => 250.00,
            'is_active' => true,
        ]);

        $this->appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'branch_id' => $this->branch->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'pending',
            'payment_method' => 'card',
            'payment_status' => 'unpaid',
            'paid_amount' => 0.0,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Create a doctor-scoped Paymob record; test credentials are encrypted by the model. */
    private function createDoctorGateway(array $attributes = []): ClinicPaymentGateway
    {
        $settings = $attributes['extra_settings'] ?? [];
        if (is_array($settings) && ! empty($settings['mode']) && ! empty($settings['sandbox_api_key'])) {
            // Older test fixtures predate the provider's Intention API. Give
            // those fixtures deterministic fake Test keys without using env data.
            $suffix = substr(hash('sha256', (string) ($attributes['clinic_staff_id'] ?? $this->doctor->id)), 0, 24);
            $attributes['extra_settings'] = array_merge([
                'sandbox_secret_key' => 'egy_sk_test_'.$suffix,
                'sandbox_public_key' => 'egy_pk_test_'.$suffix,
            ], $settings);
        }

        return ClinicPaymentGateway::create(array_merge([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'api_key' => null,
            'integration_id_card' => null,
            'integration_id_wallet' => null,
            'iframe_id' => null,
            'hmac_secret' => null,
            'extra_settings' => [],
        ], $attributes));
    }

    /** Model a successful, operator-approved sandbox verification for a persisted account. */
    private function markSandboxGatewayVerified(ClinicPaymentGateway $gateway, int $merchantProfileId = 306): ClinicPaymentGateway
    {
        $gateway->refresh();
        $settings = $gateway->extra_settings ?? [];
        $settings['verified_methods'] = array_keys(array_filter([
            'card' => $settings['sandbox_integration_id_card'] ?? null,
            'wallet' => $settings['sandbox_integration_id_wallet'] ?? null,
            'cash' => $settings['sandbox_integration_id_cash'] ?? null,
        ], static fn ($id): bool => is_string($id) && $id !== ''));
        $gateway->forceFill([
            'extra_settings' => $settings,
            'test_verified_at' => now(),
            'verified_credential_fingerprint' => $gateway->currentCredentialFingerprint(),
            'verified_merchant_fingerprint' => hash_hmac(
                'sha256',
                'paymob-merchant-profile:'.$merchantProfileId,
                (string) config('app.key')
            ),
        ])->save();

        return $gateway->refresh();
    }

    /** Return a provider-shaped, unpaid Test Intention response for HTTP fakes. */
    private function intentionResponse(int|string $integrationId, int $orderId = 777001): array
    {
        return [
            'id' => 'pi_test_fixture',
            'client_secret' => 'egy_csk_test_fixtureclientsecret',
            'intention_order_id' => $orderId,
            'payment_methods' => [[
                'integration_id' => (int) $integrationId,
                'live' => false,
            ]],
        ];
    }

    public function test_clinic_callback_routes_resolve_the_doctor_from_card_wallet_and_cash_integrations(): void
    {
        $gateway = $this->createDoctorGateway([
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'doctor_sandbox_api_key',
                'sandbox_integration_id_card' => '4289101',
                'sandbox_integration_id_wallet' => '4289102',
                'sandbox_integration_id_cash' => '4289103',
                'sandbox_iframe_id' => '771122',
                'sandbox_hmac_secret' => 'doctor_sandbox_hmac_secret',
                'enabled_methods' => ['card', 'wallet', 'cash'],
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway);

        $processed = $this->postJson(route('payments.paymob.clinic-webhook-by-clinic', [
            'clinic_id' => $this->clinic->id,
        ]), [
            'obj' => ['integration_id' => '4289101'],
            'hmac' => 'invalid-signature',
        ]);

        // A 403 proves the integration was mapped to this doctor's account and
        // reached HMAC validation; an unmapped integration returns 404 instead.
        $processed->assertForbidden();

        $response = $this->get(route('payments.paymob.clinic-response-by-clinic', [
            'clinic_id' => $this->clinic->id,
        ]).'?integration_id=4289101&hmac=invalid-signature');

        $response->assertForbidden();

        $cashProcessed = $this->postJson(route('payments.paymob.clinic-webhook-by-clinic', [
            'clinic_id' => $this->clinic->id,
        ]), [
            'obj' => ['integration_id' => '4289103'],
            'hmac' => 'invalid-signature',
        ]);
        $cashProcessed->assertForbidden();
    }

    public function test_gateway_secrets_are_encrypted_at_rest_and_hidden_from_model_serialization(): void
    {
        $apiKey = 'doctor_sandbox_api_secret';
        $hmacSecret = 'doctor_sandbox_hmac_secret';
        $secretKey = 'egy_sk_test_encrypted_fixture';
        $publicKey = 'egy_pk_test_encrypted_fixture';
        $gateway = $this->createDoctorGateway([
            'api_key' => 'legacy_column_key',
            'hmac_secret' => 'legacy_column_hmac',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => $apiKey,
                'sandbox_secret_key' => $secretKey,
                'sandbox_public_key' => $publicKey,
                'sandbox_hmac_secret' => $hmacSecret,
            ],
        ]);

        $stored = DB::table('clinic_payment_gateways')->where('id', $gateway->id)->first();
        $this->assertNotSame($apiKey, $stored->extra_settings);
        $this->assertNotSame('legacy_column_key', $stored->api_key);
        $this->assertNotSame('legacy_column_hmac', $stored->hmac_secret);
        $this->assertSame($apiKey, $gateway->fresh()->extra_settings['sandbox_api_key']);
        $this->assertSame($hmacSecret, $gateway->fresh()->extra_settings['sandbox_hmac_secret']);
        $this->assertSame($secretKey, $gateway->fresh()->extra_settings['sandbox_secret_key']);
        $this->assertSame($publicKey, $gateway->fresh()->extra_settings['sandbox_public_key']);
        $this->assertStringNotContainsString($secretKey, $stored->extra_settings);
        $this->assertStringNotContainsString($publicKey, $stored->extra_settings);

        $serialized = $gateway->fresh()->toArray();
        $this->assertArrayNotHasKey('api_key', $serialized);
        $this->assertArrayNotHasKey('hmac_secret', $serialized);
        $this->assertArrayNotHasKey('extra_settings', $serialized);
        $this->assertStringNotContainsString($apiKey, json_encode($serialized, JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString($hmacSecret, json_encode($serialized, JSON_THROW_ON_ERROR));
    }

    public function test_plaintext_or_corrupt_gateway_secrets_fail_closed(): void
    {
        $gateway = $this->createDoctorGateway([
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'seeded_secret_that_should_be_ciphertext',
                'sandbox_integration_id_card' => 'test-integration',
                'sandbox_iframe_id' => 'test-iframe',
                'sandbox_hmac_secret' => 'seeded_hmac_that_should_be_ciphertext',
            ],
        ]);

        DB::table('clinic_payment_gateways')->where('id', $gateway->id)->update([
            'api_key' => 'legacy_plaintext_api_key',
            'hmac_secret' => 'legacy_plaintext_hmac_secret',
            'extra_settings' => json_encode([
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'legacy_plaintext_sandbox_key',
                'sandbox_integration_id_card' => 'test-integration',
                'sandbox_iframe_id' => 'test-iframe',
                'sandbox_hmac_secret' => 'legacy_plaintext_sandbox_hmac',
            ], JSON_THROW_ON_ERROR),
        ]);

        $loaded = $gateway->fresh();
        $this->assertNull($loaded->api_key);
        $this->assertNull($loaded->hmac_secret);
        $this->assertNull($loaded->extra_settings['sandbox_api_key']);
        $this->assertNull($loaded->extra_settings['sandbox_hmac_secret']);
        $this->assertFalse($loaded->isConfigured());
    }

    public function test_paymob_does_not_send_fabricated_or_incomplete_customer_billing_data(): void
    {
        Http::preventStrayRequests();

        $gateway = app(PaymobGateway::class)->setCredentials([
            'mode' => 'sandbox_test',
            'sandbox_api_key' => 'sandbox_api_key_for_test',
            'sandbox_integration_id_card' => 'sandbox_card_integration',
            'sandbox_iframe_id' => 'sandbox_iframe',
            'sandbox_hmac_secret' => 'sandbox_hmac_for_test',
        ]);

        $payload = new \Modules\Payment\DTO\PaymentPayload(
            amount: 250.00,
            currency: 'EGP',
            orderId: 'APPOINTMENT-TEST-1',
            clinicId: (int) $this->clinic->id,
            patientId: (int) $this->patient->id,
            appointmentId: (int) $this->appointment->id,
            customerName: 'مريض بلا بيانات فوترة',
            customerEmail: null,
            customerPhone: '',
            paymentMethodType: 'card',
        );

        $result = $gateway->initiatePayment($payload);

        $this->assertFalse($result->isSuccess);
        $this->assertStringContainsString('بيانات الفوترة', $result->message);
        Http::assertNothingSent();
    }

    public function test_appointment_confirmation_does_not_claim_payment_ready_without_real_billing_data(): void
    {
        Http::preventStrayRequests();
        $this->patient->update(['email' => null]);
        $this->appointment->update([
            'payment_method' => 'online_paymob',
            'payment_status' => 'unpaid',
            'deposit_amount' => 250.00,
            'paid_amount' => 0.00,
        ]);
        $gateway = $this->createDoctorGateway([
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'sandbox_api_key_for_test',
                'sandbox_integration_id_card' => 'sandbox_card_integration',
                'sandbox_iframe_id' => 'sandbox_iframe',
                'sandbox_hmac_secret' => 'sandbox_hmac_for_test',
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway);

        $result = app(AppointmentService::class)
            ->confirmAppointment($this->appointment->id, $this->doctor);

        $this->assertFalse($result['success']);
        $this->assertSame(502, $result['status_code']);
        $this->assertStringContainsString('تعذر تجهيز رابط الدفع', $result['message']);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame('pending', $this->appointment->fresh()->status);
        $this->assertSame('pending', $this->appointment->fresh()->payment_status);
        Http::assertNothingSent();
    }

    /**
     * Case 1: Actual default configuration (absence of PAYMOB_MODE in config/env)
     * must fail closed without making any HTTP requests or creating payments.
     */
    public function test_default_absence_of_paymob_mode_fails_closed_without_http(): void
    {
        Http::preventStrayRequests();

        // Verify that default config without explicit setting resolves mode to null
        $this->assertNull(config('services.paymob.mode'));

        $gateway = $this->createDoctorGateway([
            'clinic_id' => $this->clinic->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'api_key' => 'arbitrary_key',
            'integration_id_card' => '12345',
            'iframe_id' => '67890',
            'extra_settings' => [], // no mode specified
        ]);

        $service = app(AppointmentService::class);
        $result = $service->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        $this->assertFalse($result['success']);
        $this->assertSame(502, $result['status_code']);
        $this->assertStringContainsString('غير محدد أو غير صالح', $result['message']);
        $this->assertDatabaseCount('payments', 0);
    }

    /**
     * Case 2: Invalid or unrecognized mode fails closed without HTTP calls.
     */
    public function test_invalid_mode_value_fails_closed_without_http(): void
    {
        Http::preventStrayRequests();

        $this->createDoctorGateway([
            'clinic_id' => $this->clinic->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'api_key' => 'arbitrary_key',
            'integration_id_card' => '12345',
            'iframe_id' => '67890',
            'extra_settings' => [
                'mode' => 'invalid_unrecognized_mode',
            ],
        ]);

        $service = app(AppointmentService::class);
        $result = $service->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        $this->assertFalse($result['success']);
        $this->assertSame(502, $result['status_code']);
        $this->assertStringContainsString('غير محدد أو غير صالح', $result['message']);
        $this->assertDatabaseCount('payments', 0);
    }

    /**
     * Case 3: A doctor sandbox record cannot borrow credentials from a legacy clinic-wide row.
     */
    public function test_sandbox_mode_without_dedicated_credentials_fails_closed(): void
    {
        Http::preventStrayRequests();

        // Doctor record has sandbox mode but no dedicated sandbox credentials.
        $gateway = $this->createDoctorGateway([
            'extra_settings' => ['mode' => 'sandbox_test'],
        ]);

        // A legacy clinic-wide production credential must never be inherited.
        ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => null,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'api_key' => 'live_generic_clinic_key_123',
            'integration_id_card' => '1111',
            'iframe_id' => '2222',
            'hmac_secret' => 'live_generic_hmac_secret',
            'extra_settings' => [],
        ]);

        // Resolve gateway via PaymentManager (where mode and clinic credentials combine)
        $paymentManager = app(\Modules\Payment\Services\PaymentManager::class);
        $gateway = $paymentManager->forDoctor($this->doctor, 'paymob');

        $payload = new \Modules\Payment\DTO\PaymentPayload(
            amount: 100.0,
            currency: 'EGP',
            orderId: '99',
            clinicId: $this->clinic->id,
            patientId: $this->patient->id,
            appointmentId: $this->appointment->id,
            customerName: 'Test Patient',
            customerEmail: 'patient@myclinic.com',
            customerPhone: '+201000000000',
            paymentMethodType: 'card',
        );

        // 1. initiatePayment fails closed without HTTP
        $response = $gateway->initiatePayment($payload);
        $this->assertFalse($response->isSuccess);
        $this->assertFalse($response->isSuccess);

        // 2. testConnection fails closed without HTTP
        $testResult = $gateway->testConnection();
        $this->assertFalse($testResult['success']);
        $this->assertFalse($testResult['success']);

        // 3. refundPayment fails closed without HTTP
        $refundResult = $gateway->refundPayment('TX-999', 50.0);
        $this->assertFalse($refundResult['success']);
        $this->assertFalse($refundResult['success']);

        // 4. inquireTransaction fails closed without HTTP
        $inquireResult = $gateway->inquireTransaction('TX-999');
        $this->assertNull($inquireResult);

        // 5. verifyWebhook fails closed without borrowing live hmac
        $webhookValid = $gateway->verifyWebhook(['obj' => ['id' => 99]], 'dummy_sig');
        $this->assertFalse($webhookValid);

        // 6. AppointmentService initiation fails closed with zero payments
        $service = app(AppointmentService::class);
        $result = $service->initiatePatientPayment($this->appointment->id, $this->patient, 'card');
        $this->assertFalse($result['success']);
        $this->assertSame(502, $result['status_code']);
        $this->assertDatabaseCount('payments', 0);
        Http::assertNothingSent();
    }

    /**
     * Case 4: Sandbox mode with explicit sandbox credentials executes HTTP fakes and returns sandbox_test.
     */
    public function test_sandbox_mode_with_explicit_credentials_executes_fake_http(): void
    {
        $gateway = $this->createDoctorGateway([
            'clinic_id' => $this->clinic->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'api_key' => 'live_generic_key_should_not_be_used',
            'integration_id_card' => '99999',
            'iframe_id' => '99998',
            'extra_settings' => [
                'mode' => 'sandbox',
                'sandbox_api_key' => 'sbx_dedicated_api_key',
                'sandbox_integration_id_card' => '12345',
                'sandbox_iframe_id' => '67890',
                'sandbox_hmac_secret' => 'sandbox_webhook_secret',
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway);

        Http::fake(function (HttpRequest $request) {
            if (str_ends_with($request->url(), '/v1/intention/')) {
                return Http::response($this->intentionResponse($request['payment_methods'][0]), 201);
            }

            return Http::response([], 404);
        });

        $service = app(AppointmentService::class);
        $result = $service->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        $this->assertTrue($result['success']);
        $data = $result['data'];

        $this->assertSame('sandbox_test', $data['gateway_mode']);
        $this->assertTrue($data['is_sandbox']);
        $this->assertFalse($data['is_sandbox_mock']);
        $this->assertFalse($data['is_live']);
        $this->assertFalse($data['is_sandbox'] && $data['is_live']);
        $this->assertSame('https://eg.checkout.paymob.com/', parse_url($data['redirect_url'], PHP_URL_SCHEME).'://'.parse_url($data['redirect_url'], PHP_URL_HOST).'/');
        $attempt = Payment::where('appointment_id', $this->appointment->id)->sole();
        $this->assertSame('12345', (string) $attempt->attempt_integration_id);
        Http::assertSent(fn (HttpRequest $request): bool => str_ends_with($request->url(), '/v1/intention/')
            && $request->hasHeader('Authorization', 'Token egy_sk_test_'.substr(hash('sha256', (string) $this->doctor->id), 0, 24))
            && ! array_intersect(['notification_url', 'redirection_url', 'integration_processed_callback_url', 'integration_response_callback_url'], array_keys($request->data())));
    }

    public function test_card_wallet_and_paymob_cash_checkout_work_for_distinct_doctors_without_callback_urls(): void
    {
        $intentionRequests = [];
        $callbackFieldsSent = [];
        $providerOrderId = 880000;

        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) use (&$intentionRequests, &$callbackFieldsSent, &$providerOrderId) {
            $callbackFieldsSent = array_merge($callbackFieldsSent, array_intersect(
                [
                    'integration_processed_callback_url',
                    'integration_response_callback_url',
                    'notification_url',
                    'redirection_url',
                ],
                array_keys($request->data())
            ));

            if (str_ends_with($request->url(), '/v1/intention/')) {
                $providerOrderId++;
                $integrationId = (string) $request['payment_methods'][0];
                $intentionRequests[] = [
                    'integration_id' => $integrationId,
                    'authorization' => $request->headers()['Authorization'][0] ?? null,
                    'body' => $request->data(),
                ];

                return Http::response($this->intentionResponse($integrationId, $providerOrderId), 201);
            }

            return Http::response([], 404);
        });

        $scenarios = [
            ['doctor_account_id' => 41001, 'doctor_id' => 401, 'clinic_id' => 4, 'method' => 'card', 'integration_id' => '441001', 'api_key' => 'doctor_a_test_key', 'secret_key' => 'egy_sk_test_doctora', 'public_key' => 'egy_pk_test_doctora'],
            ['doctor_account_id' => 41001, 'doctor_id' => 401, 'clinic_id' => 4, 'method' => 'wallet', 'integration_id' => '441002', 'api_key' => 'doctor_a_test_key', 'secret_key' => 'egy_sk_test_doctora', 'public_key' => 'egy_pk_test_doctora'],
            ['doctor_account_id' => 41001, 'doctor_id' => 401, 'clinic_id' => 4, 'method' => 'cash', 'integration_id' => '441003', 'api_key' => 'doctor_a_test_key', 'secret_key' => 'egy_sk_test_doctora', 'public_key' => 'egy_pk_test_doctora'],
            ['doctor_account_id' => 51001, 'doctor_id' => 501, 'clinic_id' => 5, 'method' => 'card', 'integration_id' => '551001', 'api_key' => 'doctor_b_test_key', 'secret_key' => 'egy_sk_test_doctorb', 'public_key' => 'egy_pk_test_doctorb'],
            ['doctor_account_id' => 51001, 'doctor_id' => 501, 'clinic_id' => 5, 'method' => 'wallet', 'integration_id' => '551002', 'api_key' => 'doctor_b_test_key', 'secret_key' => 'egy_sk_test_doctorb', 'public_key' => 'egy_pk_test_doctorb'],
            ['doctor_account_id' => 51001, 'doctor_id' => 501, 'clinic_id' => 5, 'method' => 'cash', 'integration_id' => '551003', 'api_key' => 'doctor_b_test_key', 'secret_key' => 'egy_sk_test_doctorb', 'public_key' => 'egy_pk_test_doctorb'],
        ];

        foreach ($scenarios as $index => $scenario) {
            $extra = [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => $scenario['api_key'],
                'sandbox_secret_key' => $scenario['secret_key'],
                'sandbox_public_key' => $scenario['public_key'],
                'sandbox_integration_id_card' => $scenario['method'] === 'card' ? $scenario['integration_id'] : ($scenario['doctor_id'] === 401 ? '441001' : '551001'),
                'sandbox_integration_id_wallet' => $scenario['method'] === 'wallet' ? $scenario['integration_id'] : ($scenario['doctor_id'] === 401 ? '441002' : '551002'),
                'sandbox_integration_id_cash' => $scenario['method'] === 'cash' ? $scenario['integration_id'] : ($scenario['doctor_id'] === 401 ? '441003' : '551003'),
                'sandbox_iframe_id' => $scenario['doctor_id'] === 401 ? '441099' : '551099',
                'sandbox_hmac_secret' => $scenario['doctor_id'] === 401 ? 'doctor_a_test_hmac' : 'doctor_b_test_hmac',
                'enabled_methods' => ['card', 'wallet', 'cash'],
                'verified_methods' => ['card', 'wallet', 'cash'],
            ];

            $gateway = app(PaymobGateway::class)->setCredentials([
                'mode' => 'sandbox_test',
                'strict_credentials' => true,
                'doctor_account_id' => $scenario['doctor_account_id'],
                'doctor_id' => $scenario['doctor_id'],
                'clinic_id' => $scenario['clinic_id'],
                'enabled_methods' => ['card', 'wallet', 'cash'],
                'sandbox_api_key' => $scenario['api_key'],
                'sandbox_secret_key' => $scenario['secret_key'],
                'sandbox_public_key' => $scenario['public_key'],
                'sandbox_integration_id_card' => $extra['sandbox_integration_id_card'],
                'sandbox_integration_id_wallet' => $extra['sandbox_integration_id_wallet'],
                'sandbox_integration_id_cash' => $extra['sandbox_integration_id_cash'],
                'sandbox_iframe_id' => $extra['sandbox_iframe_id'],
                'sandbox_hmac_secret' => $extra['sandbox_hmac_secret'],
                'extra_settings' => $extra,
            ]);

            $result = $gateway->initiatePayment(new PaymentPayload(
                amount: 25.00,
                currency: 'EGP',
                orderId: 'sandbox-no-callback-'.$scenario['doctor_id'].'-'.$scenario['method'].'-'.$index,
                clinicId: $scenario['clinic_id'],
                customerName: 'Test Patient',
                customerEmail: 'patient@example.test',
                customerPhone: '+201000000001',
                paymentMethodType: $scenario['method'],
            ));

            $this->assertTrue($result->isSuccess, 'Sandbox checkout session should be created for '.$scenario['method'].'.');
            $this->assertSame($scenario['integration_id'], $result->rawData['integration_id']);
            $this->assertStringContainsString('clientSecret=', (string) $result->redirectUrl);
        }

        $this->assertSame(['441001', '441002', '441003', '551001', '551002', '551003'], array_column($intentionRequests, 'integration_id'));
        $this->assertSame([
            'Token egy_sk_test_doctora', 'Token egy_sk_test_doctora', 'Token egy_sk_test_doctora',
            'Token egy_sk_test_doctorb', 'Token egy_sk_test_doctorb', 'Token egy_sk_test_doctorb',
        ], array_column($intentionRequests, 'authorization'));
        $this->assertCount(6, $intentionRequests);
        $this->assertSame(['441001', '441002', '441003', '551001', '551002', '551003'], array_map(
            static fn (array $request): string => (string) $request['body']['payment_methods'][0],
            $intentionRequests
        ));
        $this->assertSame([], array_values(array_unique($callbackFieldsSent)));
    }

    public function test_paymob_cash_is_a_distinct_online_method_and_uses_the_doctors_cash_integration(): void
    {
        $gateway = $this->createDoctorGateway([
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'cash_channel_doctor_key',
                'sandbox_integration_id_cash' => '4289103',
                'sandbox_iframe_id' => '771122',
                'sandbox_hmac_secret' => 'cash_channel_doctor_hmac',
                'enabled_methods' => ['cash'],
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway);

        $availableMethods = app(\Modules\Payment\Services\PaymentManager::class)
            ->getAvailablePaymentMethods($this->clinic, $this->doctor);
        $offlineCash = collect($availableMethods)->firstWhere('id', 'cash');
        $paymobCash = collect($availableMethods)->firstWhere('id', 'paymob_cash');

        $this->assertSame('clinic', $offlineCash['provider']);
        $this->assertFalse($offlineCash['is_online']);
        $this->assertSame('paymob', $paymobCash['provider']);
        $this->assertTrue($paymobCash['is_online']);

        $callbackFieldsSent = [];
        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) use (&$callbackFieldsSent) {
            $callbackFieldsSent = array_merge($callbackFieldsSent, array_intersect(
                ['integration_processed_callback_url', 'integration_response_callback_url', 'notification_url', 'redirection_url'],
                array_keys($request->data())
            ));

            if (str_ends_with($request->url(), '/v1/intention/')) {
                $this->assertSame([4289103], $request['payment_methods']);

                return Http::response($this->intentionResponse(4289103, 880103), 201);
            }

            return Http::response([], 404);
        });

        $result = app(AppointmentService::class)
            ->initiatePatientPayment($this->appointment->id, $this->patient, 'paymob_cash');

        $this->assertTrue($result['success']);
        $payment = Payment::where('appointment_id', $this->appointment->id)->sole();
        $this->assertSame('paymob_cash', $payment->payment_method);
        $this->assertSame('4289103', (string) $payment->attempt_integration_id);
        $this->assertSame([], array_values(array_unique($callbackFieldsSent)));
    }

    public function test_mobile_booking_confirmation_and_checkout_accept_paymob_cash_without_callbacks(): void
    {
        $gateway = $this->createDoctorGateway([
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'mobile_cash_doctor_key',
                'sandbox_integration_id_card' => '4289101',
                'sandbox_integration_id_wallet' => '4289102',
                'sandbox_integration_id_cash' => '4289103',
                'sandbox_iframe_id' => '771122',
                'sandbox_hmac_secret' => 'mobile_cash_doctor_hmac',
                'enabled_methods' => ['card', 'wallet', 'cash'],
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway);

        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) {
            return str_ends_with($request->url(), '/v1/intention/')
                ? Http::response($this->intentionResponse($request['payment_methods'][0], 880104), 201)
                : Http::response([], 404);
        });

        $confirmed = $this->actingAs($this->patient, 'patient')->postJson('/mobile/booking/payment/confirm', [
            'appointment_id' => $this->appointment->id,
            'payment_method' => 'paymob_cash',
        ]);
        $confirmed->assertOk()->assertJsonPath('payment_method', 'paymob_cash');

        $token = $this->patient->createToken('paymob-cash-test', ['clinic:'.$this->clinic->id])->plainTextToken;
        $checkout = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/mobile/booking/paymob/initiate', [
                'appointment_id' => $this->appointment->id,
                'method' => 'paymob_cash',
            ]);

        $checkout->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('mode', 'sandbox_test')
            ->assertJsonPath('is_sandbox', true)
            ->assertJsonPath('is_live', false);

        $attempt = Payment::where('appointment_id', $this->appointment->id)->sole();
        $this->assertSame('paymob_cash', $attempt->payment_method);
        $this->assertSame('4289103', (string) $attempt->attempt_integration_id);
        Http::assertSent(fn (HttpRequest $request) => str_ends_with($request->url(), '/v1/intention/')
            && (int) $request['payment_methods'][0] === 4289103
            && ! array_key_exists('integration_processed_callback_url', $request->data())
            && ! array_key_exists('integration_response_callback_url', $request->data())
            && ! array_key_exists('notification_url', $request->data())
            && ! array_key_exists('redirection_url', $request->data()));
    }

    public function test_verified_paymob_cash_settlement_preserves_the_selected_cash_channel(): void
    {
        $payment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $this->appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 250.00,
            'currency' => 'EGP',
            'payment_method' => 'paymob_cash',
            'gateway_name' => 'paymob',
            'paymob_order_id' => '880105',
            'status' => 'pending',
            'gateway_response' => ['integration_id' => '4289103'],
        ]);

        $result = new \Modules\Payment\DTO\WebhookResult(
            isSuccess: true,
            transactionId: '991880105',
            gatewayOrderId: '880105',
            amount: 250.00,
            currency: 'EGP',
            paymentMethod: 'card', // Provider source_data may not identify the merchant's Cash integration.
            integrationId: '4289103',
            amountCents: 25000,
            hasExplicitSuccess: true,
            isPending: false,
            isAuth: false,
            isCapture: false,
            isStandalonePayment: true,
            isVoided: false,
            isRefunded: false,
            errorOccurred: false,
        );

        $status = \Modules\Payment\Services\PaymentStateMachine::settleCapturedPaymob(
            $payment,
            $this->appointment,
            $result,
            ['id' => '991880105'],
            'last_webhook',
        );

        $this->assertSame('processed', $status);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paymob_cash', $payment->fresh()->payment_method);
    }

    public function test_durable_payment_attempt_exists_before_paymob_order_creation(): void
    {
        $gateway = $this->createDoctorGateway([
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'preflight_doctor_api_key',
                'sandbox_integration_id_card' => '12345',
                'sandbox_iframe_id' => '67890',
                'sandbox_hmac_secret' => 'preflight_doctor_hmac',
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway);

        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) {
            $attempt = Payment::where('appointment_id', $this->appointment->id)->sole();
            $this->assertNotEmpty($attempt->attempt_reference);
            $this->assertSame($attempt->attempt_reference, $attempt->idempotency_token);
            $this->assertNull($attempt->paymob_order_id);
            $this->assertSame('initiating', $attempt->gateway_response['initiation_state']);

            if (str_ends_with($request->url(), '/v1/intention/')) {
                $this->assertSame($attempt->attempt_reference, (string) $request['special_reference']);
                $this->assertSame([12345], $request['payment_methods']);

                return Http::response($this->intentionResponse(12345, 777101), 201);
            }

            return Http::response([], 404);
        });

        $result = app(AppointmentService::class)
            ->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        $this->assertTrue($result['success']);
        $attempt = Payment::where('appointment_id', $this->appointment->id)->sole();
        $this->assertSame('ready', $attempt->gateway_response['initiation_state']);
        $this->assertSame((int) $gateway->id, (int) $attempt->doctor_gateway_id);
        $this->assertSame($attempt->gateway_response['doctor_checkout_fingerprint'], $attempt->credential_generation);
        $this->assertSame(25000, (int) $attempt->attempt_amount_minor_units);
        $this->assertSame('12345', $attempt->attempt_integration_id);
        $serializedAttempt = $attempt->toArray();
        $this->assertArrayNotHasKey('checkout_url', $serializedAttempt);
        $this->assertArrayNotHasKey('payment_token', $serializedAttempt);
        $this->assertArrayNotHasKey('attempt_reference', $serializedAttempt);
        $this->assertArrayNotHasKey('credential_generation', $serializedAttempt);
        $this->assertArrayNotHasKey('doctor_gateway_id', $serializedAttempt);
        Http::assertSentCount(1);
    }

    public function test_online_booking_uses_the_durable_doctor_payment_attempt_path(): void
    {
        $gateway = $this->createDoctorGateway([
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'booking_doctor_api_key',
                'sandbox_integration_id_card' => '12345',
                'sandbox_iframe_id' => '67890',
                'sandbox_hmac_secret' => 'booking_doctor_hmac',
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway);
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

        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) {
            if (str_ends_with($request->url(), '/v1/intention/')) {
                $attempt = Payment::where('clinic_id', $this->clinic->id)
                    ->where('patient_id', $this->patient->id)
                    ->sole();
                $this->assertNotEmpty($attempt->attempt_reference);
                $this->assertSame($attempt->attempt_reference, (string) $request['special_reference']);
                $this->assertSame([12345], $request['payment_methods']);
                $this->assertSame('initiating', $attempt->gateway_response['initiation_state']);

                return Http::response($this->intentionResponse(12345, 777301), 201);
            }

            return Http::response([], 404);
        });

        $result = app(AppointmentService::class)->bookAppointment([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '11:00',
            'end_time' => '11:30',
            'payment_method' => 'card',
            'idempotency_key' => 'paymob-durable-online-booking',
        ], $this->patient);

        $this->assertTrue($result['success']);
        $attempt = Payment::where('clinic_id', $this->clinic->id)
            ->where('appointment_id', $result['data']['id'])
            ->sole();
        $this->assertSame($attempt->attempt_reference, $attempt->idempotency_token);
        $this->assertSame('ready', $attempt->gateway_response['initiation_state']);
        $this->assertSame('egy_csk_test_fixtureclientsecret', $result['payment']['payment_token']);
        Http::assertSentCount(1);
    }

    public function test_ambiguous_paymob_order_timeout_keeps_attempt_and_blocks_duplicate_initiation(): void
    {
        $gateway = $this->createDoctorGateway([
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'timeout_doctor_api_key',
                'sandbox_integration_id_card' => '12345',
                'sandbox_iframe_id' => '67890',
                'sandbox_hmac_secret' => 'timeout_doctor_hmac',
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway);

        $orderRequestCount = 0;
        $inquiryRequestCount = 0;
        $inquiredMerchantReference = null;

        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) use (&$orderRequestCount, &$inquiryRequestCount, &$inquiredMerchantReference) {
            if (str_ends_with($request->url(), '/v1/intention/')) {
                $orderRequestCount++;
                throw new ConnectionException('simulated Paymob intention timeout');
            }
            if (str_ends_with($request->url(), '/auth/tokens')) {
                return Http::response(['token' => 'timeout-reconciliation-token'], 201);
            }
            if (str_ends_with($request->url(), '/ecommerce/orders/transaction_inquiry')) {
                $inquiryRequestCount++;
                $inquiredMerchantReference = $request['merchant_order_id'];

                return Http::response(['message' => 'transaction not found'], 404);
            }

            return Http::response([], 404);
        });

        $service = app(AppointmentService::class);
        $first = $service->initiatePatientPayment($this->appointment->id, $this->patient, 'card');
        $this->assertFalse($first['success']);
        $this->assertSame(503, $first['status_code']);

        $attempt = Payment::where('appointment_id', $this->appointment->id)->sole();
        $this->assertSame('pending', $attempt->status);
        $this->assertSame('unknown', $attempt->gateway_response['initiation_state']);
        $this->assertNotEmpty($attempt->attempt_reference);
        $this->assertNull($attempt->paymob_order_id);
        $this->assertNull($attempt->checkout_url);

        $second = $service->initiatePatientPayment($this->appointment->id, $this->patient, 'card');
        $this->assertFalse($second['success']);
        $this->assertSame(409, $second['status_code']);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(1, $orderRequestCount, 'The retry must not create another Paymob order.');
        $this->assertSame(1, $inquiryRequestCount, 'The retry must reconcile using the existing merchant reference.');
        $this->assertSame($attempt->attempt_reference, $inquiredMerchantReference);
        $this->assertSame('pending', $attempt->fresh()->status, 'No provider result must leave the attempt unresolved and block a new charge.');
    }

    public function test_ambiguous_paymob_initiation_recovers_a_capture_by_the_same_merchant_reference(): void
    {
        $gateway = $this->createDoctorGateway([
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'recovery_doctor_api_key',
                'sandbox_integration_id_card' => '12345',
                'sandbox_iframe_id' => '67890',
                'sandbox_hmac_secret' => 'recovery_doctor_hmac',
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway);

        $orderRequestCount = 0;
        $inquiryRequestCount = 0;
        $inquiredMerchantReference = null;
        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) use (&$orderRequestCount, &$inquiryRequestCount, &$inquiredMerchantReference) {
            if (str_ends_with($request->url(), '/v1/intention/')) {
                $orderRequestCount++;
                throw new ConnectionException('simulated Paymob intention response timeout');
            }
            if (str_ends_with($request->url(), '/auth/tokens')) {
                return Http::response(['token' => 'recovery-reconciliation-token'], 201);
            }
            if (str_ends_with($request->url(), '/ecommerce/orders/transaction_inquiry')) {
                $inquiryRequestCount++;
                $inquiredMerchantReference = $request['merchant_order_id'];
                $attempt = Payment::where('appointment_id', $this->appointment->id)->sole();

                return Http::response([
                    'id' => 880001,
                    'pending' => false,
                    'amount_cents' => 25000,
                    'success' => true,
                    'is_auth' => false,
                    'is_capture' => true,
                    'is_standalone_payment' => false,
                    'is_voided' => false,
                    'is_refunded' => false,
                    'error_occured' => false,
                    'integration_id' => 12345,
                    'order' => [
                        'id' => 777202,
                        'merchant_order_id' => $attempt->attempt_reference,
                    ],
                    'currency' => 'EGP',
                    'source_data' => ['type' => 'card'],
                ], 200);
            }

            return Http::response([], 404);
        });

        $service = app(AppointmentService::class);
        $first = $service->initiatePatientPayment($this->appointment->id, $this->patient, 'card');
        $this->assertFalse($first['success']);
        $this->assertSame(503, $first['status_code']);
        $attempt = Payment::where('appointment_id', $this->appointment->id)->sole();

        $retry = $service->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        $this->assertFalse($retry['success']);
        $this->assertSame(409, $retry['status_code']);
        $this->assertSame(1, $orderRequestCount, 'Recovery must not create another Paymob order.');
        $this->assertSame(1, $inquiryRequestCount);
        $this->assertSame($attempt->attempt_reference, $inquiredMerchantReference);
        $attempt->refresh();
        $this->assertSame('paid', $attempt->status);
        $this->assertSame('777202', (string) $attempt->paymob_order_id);
        $this->assertSame('880001', (string) $attempt->transaction_id);
        $this->assertSame('reconciled_paid', $attempt->gateway_response['initiation_state']);
        $this->assertSame('paid', $this->appointment->fresh()->payment_status);
        $this->assertSame(1, Payment::where('appointment_id', $this->appointment->id)->count());
    }

    public function test_merchant_order_inquiry_amount_mismatch_does_not_mutate_the_attempt(): void
    {
        $gateway = $this->createDoctorGateway([
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'mismatch_doctor_api_key',
                'sandbox_integration_id_card' => '12345',
                'sandbox_iframe_id' => '67890',
                'sandbox_hmac_secret' => 'mismatch_doctor_hmac',
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway);

        $orderRequestCount = 0;
        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) use (&$orderRequestCount) {
            if (str_ends_with($request->url(), '/v1/intention/')) {
                $orderRequestCount++;
                throw new ConnectionException('simulated Paymob intention response timeout');
            }
            if (str_ends_with($request->url(), '/ecommerce/orders/transaction_inquiry')) {
                $attempt = Payment::where('appointment_id', $this->appointment->id)->sole();

                return Http::response([
                    'id' => 880002,
                    'pending' => false,
                    'amount_cents' => 25001,
                    'success' => true,
                    'is_auth' => false,
                    'is_capture' => true,
                    'is_standalone_payment' => false,
                    'is_voided' => false,
                    'is_refunded' => false,
                    'error_occured' => false,
                    'integration_id' => 12345,
                    'order' => [
                        'id' => 777203,
                        'merchant_order_id' => $attempt->attempt_reference,
                    ],
                    'currency' => 'EGP',
                    'source_data' => ['type' => 'card'],
                ], 200);
            }

            return Http::response([], 404);
        });

        $service = app(AppointmentService::class);
        $service->initiatePatientPayment($this->appointment->id, $this->patient, 'card');
        $attempt = Payment::where('appointment_id', $this->appointment->id)->sole();
        $retry = $service->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        $this->assertFalse($retry['success']);
        $this->assertSame(409, $retry['status_code']);
        $this->assertSame(1, $orderRequestCount, 'An unverified inquiry must never trigger another provider order.');
        $this->assertSame('pending', $attempt->fresh()->status);
        $this->assertNull($attempt->fresh()->paymob_order_id);
        $this->assertNull($attempt->fresh()->transaction_id);
        $this->assertSame('unpaid', $this->appointment->fresh()->payment_status);
    }

    public function test_paymob_connection_check_rejects_an_unrecognized_sandbox_integration(): void
    {
        $gatewayConfig = $this->createDoctorGateway([
            'is_active' => false,
            'currency' => 'EGP',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'doctor_sandbox_api_key',
                'sandbox_integration_id_card' => '456789',
                'sandbox_iframe_id' => '67890',
                'sandbox_hmac_secret' => 'doctor_sandbox_hmac',
                'enabled_methods' => ['card'],
            ],
        ]);

        Http::fake([
            '*/v1/intention/' => Http::response(['detail' => 'integration is not available'], 404),
        ]);

        $result = app(\Modules\Payment\Services\PaymentManager::class)
            ->forDoctorConfiguration($gatewayConfig)
            ->testConnection();

        $this->assertFalse($result['success']);
        $this->assertFalse($result['integration_verified']);
        $this->assertArrayNotHasKey('payment_token', $result);
        Http::assertSentCount(1);
        Http::assertSent(fn (HttpRequest $request) => str_ends_with($request->url(), '/v1/intention/')
            && $request['payment_methods'] === [456789]
            && $request['currency'] === 'EGP'
            && ! array_intersect(['notification_url', 'redirection_url'], array_keys($request->data())));
    }

    public function test_paymob_connection_check_verifies_each_configured_channel_with_unpaid_intentions(): void
    {
        $gatewayConfig = $this->createDoctorGateway([
            'is_active' => false,
            'currency' => 'EGP',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'doctor_sandbox_api_key',
                'sandbox_integration_id_card' => '456701',
                'sandbox_integration_id_wallet' => '456702',
                'sandbox_hmac_secret' => 'doctor_sandbox_hmac',
                'enabled_methods' => ['card', 'wallet'],
            ],
        ]);
        $verifiedIntegrations = [];
        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) use (&$verifiedIntegrations, $gatewayConfig) {
            $this->assertSame('Token '.$gatewayConfig->extra_settings['sandbox_secret_key'], $request->headers()['Authorization'][0] ?? null);
            $this->assertSame('EGP', $request['currency']);
            $this->assertSame(100, (int) $request['amount']);
            $this->assertSame(100, (int) $request['items'][0]['amount']);
            $this->assertSame([], array_values(array_intersect(
                ['notification_url', 'redirection_url', 'integration_processed_callback_url', 'integration_response_callback_url'],
                array_keys($request->data())
            )));
            $integrationId = (string) $request['payment_methods'][0];
            $verifiedIntegrations[] = $integrationId;

            return Http::response($this->intentionResponse($integrationId, 778000 + count($verifiedIntegrations)), 201);
        });

        $result = app(\Modules\Payment\Services\PaymentManager::class)
            ->forDoctorConfiguration($gatewayConfig)
            ->testConnection();

        $this->assertTrue($result['success']);
        $this->assertTrue($result['integration_verified']);
        $this->assertSame(['card', 'wallet'], $result['verified_channels']);
        $this->assertSame(['456701', '456702'], $verifiedIntegrations);
        $this->assertArrayNotHasKey('payment_token', $result);
        Http::assertSentCount(2);
    }

    public function test_sandbox_key_text_never_switches_the_gateway_to_local_simulation(): void
    {
        $gateway = $this->createDoctorGateway([
            'clinic_id' => $this->clinic->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'cl4_sbx_mock_named_key',
                'sandbox_integration_id_card' => '12345',
                'sandbox_iframe_id' => '67890',
                'sandbox_hmac_secret' => 'sandbox_hmac_for_test',
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway);

        Http::fake(function (HttpRequest $request) {
            if (str_ends_with($request->url(), '/v1/intention/')) {
                return Http::response($this->intentionResponse($request['payment_methods'][0], 777002), 201);
            }

            return Http::response([], 404);
        });

        $result = app(AppointmentService::class)
            ->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        $this->assertTrue($result['success']);
        $this->assertSame('sandbox_test', $result['data']['gateway_mode']);
        $this->assertTrue($result['data']['is_sandbox']);
        $this->assertFalse($result['data']['is_sandbox_mock']);
        $this->assertSame('egy_csk_test_fixtureclientsecret', $result['data']['payment_token']);
        Http::assertSentCount(1);
    }

    public function test_sandbox_mode_without_dedicated_integration_id_fails_before_http(): void
    {
        Http::preventStrayRequests();
        config([
            'services.paymob.mode' => 'sandbox',
            'services.paymob.sandbox_api_key' => null,
            'services.paymob.sandbox_integration_id_card' => null,
        ]);

        $gateway = $this->createDoctorGateway([
            'clinic_id' => $this->clinic->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'api_key' => 'live_generic_key',
            'integration_id_card' => 'live_generic_integration',
            'iframe_id' => 'live_generic_iframe',
            'extra_settings' => [
                'mode' => 'sandbox',
                'sandbox_api_key' => 'dedicated_sandbox_key',
            ],
        ]);

        $result = app(AppointmentService::class)
            ->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        $this->assertFalse($result['success']);
        $this->assertSame(502, $result['status_code']);
        $this->assertDatabaseCount('payments', 0);
        Http::assertNothingSent();
    }

    public function test_sandbox_mode_without_dedicated_iframe_fails_before_http(): void
    {
        Http::preventStrayRequests();
        config([
            'services.paymob.mode' => 'sandbox',
            'services.paymob.sandbox_iframe_id' => null,
        ]);

        $gateway = $this->createDoctorGateway([
            'clinic_id' => $this->clinic->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'api_key' => 'live_generic_key',
            'integration_id_card' => 'live_generic_integration',
            'iframe_id' => 'live_generic_iframe',
            'extra_settings' => [
                'mode' => 'sandbox',
                'sandbox_api_key' => 'dedicated_sandbox_key',
                'sandbox_integration_id_card' => '424242',
                'sandbox_hmac_secret' => 'sandbox_iframe_omitted_hmac',
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway);
        Http::fake(fn (HttpRequest $request) => str_ends_with($request->url(), '/v1/intention/')
            ? Http::response($this->intentionResponse($request['payment_methods'][0]), 201)
            : Http::response([], 404));

        $result = app(AppointmentService::class)
            ->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        $this->assertTrue($result['success']);
        $this->assertSame('https://eg.checkout.paymob.com/', parse_url($result['data']['redirect_url'], PHP_URL_SCHEME).'://'.parse_url($result['data']['redirect_url'], PHP_URL_HOST).'/');
        Http::assertSentCount(1);
    }

    /**
     * Case 5: Live mode in non-production (testing/local/staging) MUST be blocked
     * before sending any HTTP requests, creating Payment records, or altering the appointment.
     */
    public function test_live_mode_rejected_in_non_production_without_http_or_db_changes(): void
    {
        Http::preventStrayRequests();

        $this->createDoctorGateway([
            'clinic_id' => $this->clinic->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'api_key' => 'live_secret_api_key_forbidden_in_test',
            'integration_id_card' => '999999',
            'iframe_id' => '111111',
            'hmac_secret' => 'super_secret_hmac',
            'extra_settings' => [
                'mode' => 'production',
            ],
        ]);

        $service = app(AppointmentService::class);
        $result = $service->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        // Must fail closed with 502
        $this->assertFalse($result['success']);
        $this->assertSame(502, $result['status_code']);
        $this->assertStringContainsString('غير محدد أو غير صالح', $result['message']);

        // Zero Payment records created
        $this->assertDatabaseCount('payments', 0);

        // Appointment remains unpaid
        $this->appointment->refresh();
        $this->assertSame('unpaid', $this->appointment->payment_status);
        $this->assertNull($this->appointment->payment_deadline_at);
    }

    /**
     * Case 6: Doctor payment routes remain Sandbox-only even if a production config is present.
     */
    public function test_production_mode_is_not_discovered_for_doctor_appointment_payments(): void
    {
        Http::preventStrayRequests();
        $this->app['env'] = 'production';

        $this->createDoctorGateway([
            'clinic_id' => $this->clinic->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'api_key' => 'prod_secret_key_888',
            'integration_id_card' => '55555',
            'iframe_id' => '99999',
            'hmac_secret' => 'prod_webhook_secret_888',
            'extra_settings' => [
                'mode' => 'production',
            ],
        ]);

        $service = app(AppointmentService::class);
        $result = $service->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        $this->assertFalse($result['success']);
        $this->assertSame(502, $result['status_code']);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame('unpaid', $this->appointment->fresh()->payment_status);
        Http::assertNothingSent();
    }

    /**
     * Historical simulation assertions are retained only as documentation and are not a test.
     */
    public function test_local_simulation_mode_is_rejected_without_network_or_payment_record(): void
    {
        Http::preventStrayRequests();
        $this->createDoctorGateway([
            'extra_settings' => ['mode' => 'sandbox_simulation'],
        ]);

        $result = app(AppointmentService::class)
            ->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        $this->assertFalse($result['success']);
        $this->assertSame(502, $result['status_code']);
        $this->assertDatabaseCount('payments', 0);
        Http::assertNothingSent();
    }

    /**
     * Case 8: Reusing a pending session created under production_live from sandbox/testing
     * MUST be rejected with HTTP 409 without leaking the checkout URL or token.
     */
    public function test_reusing_production_session_in_non_production_fails_closed_without_token_leak(): void
    {
        Http::preventStrayRequests();

        // 1. Existing payment created under production_live
        $secretProdToken = 'SECRET_LIVE_PAYMENT_TOKEN_999';
        $secretProdUrl = 'https://accept.paymob.com/live/iframes/888?payment_token='.$secretProdToken;

        Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $this->appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 250.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paymob_order_id' => 'PROD-ORDER-1234',
            'checkout_url' => $secretProdUrl,
            'payment_token' => $secretProdToken,
            'status' => 'pending',
            'gateway_response' => [
                'gateway_mode' => 'production_live',
                'environment' => 'production',
                'created_at' => now()->toIso8601String(),
            ],
        ]);

        $this->appointment->update([
            'payment_deadline_at' => now()->addHours(2),
            'payment_status' => 'pending',
        ]);

        // Current runtime is in sandbox_simulation
        $this->createDoctorGateway([
            'clinic_id' => $this->clinic->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'api_key' => 'mock_key',
            'integration_id_card' => '12345',
            'iframe_id' => '67890',
            'extra_settings' => [
                'mode' => 'mock',
            ],
        ]);

        $service = app(AppointmentService::class);
        $result = $service->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        // Must reject reuse with 409
        $this->assertFalse($result['success']);
        $this->assertSame(409, $result['status_code']);
        $this->assertStringContainsString('بيئة أو وضع مختلف', $result['message']);

        // Data MUST NOT leak token or url
        $this->assertArrayNotHasKey('data', $result);
    }

    /**
     * Case 9: Reusing an undocumented/legacy pending session without recorded mode
     * MUST be rejected with HTTP 409 without leaking URL or token.
     */
    public function test_reusing_undocumented_legacy_session_fails_closed_without_token_leak(): void
    {
        Http::preventStrayRequests();

        $legacyToken = 'LEGACY_UNVERIFIED_TOKEN';
        $legacyUrl = 'https://accept.paymob.com/legacy?token='.$legacyToken;

        Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $this->appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 250.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paymob_order_id' => 'LEGACY-ORDER-001',
            'checkout_url' => $legacyUrl,
            'payment_token' => $legacyToken,
            'status' => 'pending',
            'gateway_response' => null, // undocumented provenance
        ]);

        $this->appointment->update([
            'payment_deadline_at' => now()->addHours(2),
            'payment_status' => 'pending',
        ]);

        $this->createDoctorGateway([
            'clinic_id' => $this->clinic->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'api_key' => 'mock_key',
            'integration_id_card' => '12345',
            'iframe_id' => '67890',
            'extra_settings' => [
                'mode' => 'mock',
            ],
        ]);

        $service = app(AppointmentService::class);
        $result = $service->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        // Must reject reuse with 409
        $this->assertFalse($result['success']);
        $this->assertSame(409, $result['status_code']);
        $this->assertStringContainsString('غير موثقة', $result['message']);
        $this->assertArrayNotHasKey('data', $result);
    }

    /** Case 10: Mobile controller returns explicit Paymob sandbox flags. */
    public function test_booking_controller_preserves_consistent_mode_flags(): void
    {
        $gateway = $this->createDoctorGateway([
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'sandbox_test_key',
                'sandbox_integration_id_card' => '12345',
                'sandbox_iframe_id' => '67890',
                'sandbox_hmac_secret' => 'sandbox_test_hmac',
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway);

        Http::fake(fn (HttpRequest $request) => str_ends_with($request->url(), '/v1/intention/')
            ? Http::response($this->intentionResponse($request['payment_methods'][0], 777099), 201)
            : Http::response([], 404));

        $token = $this->patient->createToken('patient-token', ['clinic:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/mobile/booking/paymob/initiate', [
                'appointment_id' => $this->appointment->id,
                'method' => 'paymob_card',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('is_live', false)
            ->assertJsonPath('is_sandbox', true)
            ->assertJsonPath('is_sandbox_mock', false)
            ->assertJsonPath('mode', 'sandbox_test');

        $json = $response->json();
        $this->assertFalse($json['is_sandbox'] && $json['is_live']);
    }

    public function test_disabled_card_channel_cannot_start_checkout(): void
    {
        $this->createDoctorGateway([
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'test-doctor-api-key',
                'sandbox_integration_id_card' => '12345',
                'sandbox_iframe_id' => '67890',
                'sandbox_hmac_secret' => 'test-doctor-hmac',
                'enabled_methods' => [],
            ],
        ]);
        Http::preventStrayRequests();

        $result = app(AppointmentService::class)
            ->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        $this->assertFalse($result['success']);
        $this->assertDatabaseCount('payments', 0);
        Http::assertNothingSent();
    }

    public function test_doctor_checkout_always_uses_the_paymob_api_origin(): void
    {
        config(['services.paymob.base_url' => 'https://untrusted.example.test/api']);
        $account = $this->createDoctorGateway([
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'test-doctor-api-key',
                'sandbox_integration_id_card' => '12345',
                'sandbox_iframe_id' => '67890',
                'sandbox_hmac_secret' => 'test-doctor-hmac',
            ],
        ]);
        $this->markSandboxGatewayVerified($account);
        Http::preventStrayRequests();
        Http::fake(fn (HttpRequest $request) => str_ends_with($request->url(), '/v1/intention/')
            ? Http::response($this->intentionResponse($request['payment_methods'][0], 777099), 201)
            : Http::response([], 404));

        $result = app(AppointmentService::class)
            ->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        $this->assertTrue($result['success']);
        Http::assertSentCount(1);
        $payment = Payment::where('appointment_id', $this->appointment->id)->sole();

        $account->update(['extra_settings' => array_replace($account->extra_settings, [
            'sandbox_hmac_secret' => 'rotated-test-hmac',
        ])]);

        $retry = app(AppointmentService::class)
            ->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        $this->assertSame(409, $retry['status_code']);
        $this->assertArrayNotHasKey('data', $retry);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame($payment->paymob_order_id, $payment->fresh()->paymob_order_id);
        Http::assertSentCount(1);
    }

    /** Case 11: New appointment payments accept only Paymob channels. */
    public function test_moyasar_channel_is_rejected_without_network_or_payment_record(): void
    {
        Http::preventStrayRequests();

        $result = app(AppointmentService::class)
            ->initiatePatientPayment($this->appointment->id, $this->patient, 'moyasar_mada');

        $this->assertFalse($result['success']);
        $this->assertSame(422, $result['status_code']);
        $this->assertDatabaseCount('payments', 0);
        Http::assertNothingSent();
    }

    public function test_payment_method_confirmation_fails_closed_without_doctor_scoped_gateway(): void
    {
        $token = $this->patient->createToken('payment-confirmation-test', ['clinic:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/mobile/booking/payment/confirm', [
                'appointment_id' => $this->appointment->id,
                'payment_method' => 'card',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertSame('card', $this->appointment->fresh()->payment_method);
        $this->assertSame('unpaid', $this->appointment->fresh()->payment_status);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_clinic_level_paymob_gateway_cannot_enable_doctor_payment_method(): void
    {
        ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => null,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'clinic_level_sandbox_key',
                'sandbox_integration_id_card' => 'clinic-card-integration',
                'sandbox_iframe_id' => 'clinic-iframe',
                'sandbox_hmac_secret' => 'clinic-level-sandbox-hmac',
            ],
        ]);

        $token = $this->patient->createToken('clinic-fallback-test', ['clinic:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/mobile/booking/payment/confirm', [
                'appointment_id' => $this->appointment->id,
                'payment_method' => 'paymob_card',
            ]);

        $response->assertStatus(422)->assertJsonPath('success', false);
        $this->assertSame('unpaid', $this->appointment->fresh()->payment_status);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_payment_method_confirmation_normalizes_card_alias_for_configured_doctor(): void
    {
        $gateway = $this->createDoctorGateway([
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'doctor_sandbox_key',
                'sandbox_integration_id_card' => 'doctor-card-integration',
                'sandbox_iframe_id' => 'doctor-iframe',
                'sandbox_hmac_secret' => 'doctor-sandbox-hmac',
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway);

        $token = $this->patient->createToken('doctor-gateway-confirmation-test', ['clinic:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/mobile/booking/payment/confirm', [
                'appointment_id' => $this->appointment->id,
                'payment_method' => 'card',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('payment_method', 'paymob_card');

        $this->assertSame('paymob_card', $this->appointment->fresh()->payment_method);
        $this->assertSame('unpaid', $this->appointment->fresh()->payment_status);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_payment_screen_renders_paymob_card_alias_for_canonical_submit_flow(): void
    {
        $gateway = $this->createDoctorGateway([
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'doctor_sandbox_key',
                'sandbox_integration_id_card' => 'doctor-card-integration',
                'sandbox_iframe_id' => 'doctor-iframe',
                'sandbox_hmac_secret' => 'doctor-sandbox-hmac',
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway);

        $response = $this->actingAs($this->patient, 'patient')
            ->get('/mobile/booking/payment?appointment_id='.$this->appointment->id);

        $response->assertOk()
            ->assertSee('data-method-id="card"', false)
            ->assertSee("card: 'paymob_card'", false)
            ->assertSee("wallet: 'paymob_wallet'", false);
    }
    /** @var (callable(HttpRequest): mixed)|null */
    private $paymobInquiry = null;

    /** Leave one pending Paymob attempt whose initiation response was lost, as in production on 2026-12-07. */
    private function expiredBookingWithLostPaymobAttempt(): Payment
    {
        $gateway = $this->createDoctorGateway([
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'expiry_doctor_api_key',
                'sandbox_integration_id_card' => '12345',
                'sandbox_iframe_id' => '67890',
                'sandbox_hmac_secret' => 'expiry_doctor_hmac',
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway);

        // One fake for the whole test: Http::fake() callbacks stack, so a second fake
        // would never be reached. Paymob times out until a test sets an inquiry answer.
        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) {
            if (str_ends_with($request->url(), '/v1/intention/')) {
                throw new ConnectionException('simulated Paymob intention timeout');
            }
            if (str_ends_with($request->url(), '/auth/tokens')) {
                return Http::response(['token' => 'expiry-inquiry-token'], 201);
            }
            if (str_ends_with($request->url(), '/ecommerce/orders/transaction_inquiry') && $this->paymobInquiry) {
                return ($this->paymobInquiry)($request);
            }

            return Http::response([], 404);
        });
        app(AppointmentService::class)->initiatePatientPayment($this->appointment->id, $this->patient, 'card');

        $this->appointment->forceFill([
            'status' => 'confirmed',
            'payment_status' => 'pending',
            'payment_deadline_at' => now()->subMinutes(5),
        ])->save();

        return Payment::where('appointment_id', $this->appointment->id)->sole();
    }

    private function fakePaymobInquiry(callable $inquiry): void
    {
        $this->paymobInquiry = $inquiry;
    }

    public function test_expired_booking_paid_at_paymob_is_settled_instead_of_cancelled(): void
    {
        $attempt = $this->expiredBookingWithLostPaymobAttempt();
        $this->fakePaymobInquiry(fn () => Http::response([
            'id' => 880101,
            'pending' => false,
            'amount_cents' => 25000,
            'success' => true,
            'is_auth' => false,
            'is_capture' => true,
            'is_standalone_payment' => false,
            'is_voided' => false,
            'is_refunded' => false,
            'error_occured' => false,
            'integration_id' => 12345,
            'order' => ['id' => 777401, 'merchant_order_id' => $attempt->attempt_reference],
            'currency' => 'EGP',
            'source_data' => ['type' => 'card'],
        ], 200));

        $cancelled = app(AppointmentService::class)->cancelExpiredPaymentAppointments($this->clinic->id);

        $this->assertSame(0, $cancelled);
        $this->assertSame('paid', $attempt->fresh()->status);
        $this->assertSame('paid', $this->appointment->fresh()->payment_status);
        $this->assertNotSame('rejected', $this->appointment->fresh()->status);
    }

    public function test_expired_booking_is_held_while_paymob_gives_no_answer_within_the_grace_period(): void
    {
        $attempt = $this->expiredBookingWithLostPaymobAttempt();
        $this->fakePaymobInquiry(fn () => Http::response(['message' => 'transaction not found'], 404));

        $cancelled = app(AppointmentService::class)->cancelExpiredPaymentAppointments($this->clinic->id);

        $this->assertSame(0, $cancelled);
        $this->assertSame('confirmed', $this->appointment->fresh()->status);
        $this->assertSame('pending', $attempt->fresh()->status);
    }

    public function test_expired_booking_is_cancelled_once_the_grace_period_passes_without_a_paymob_answer(): void
    {
        $this->expiredBookingWithLostPaymobAttempt();
        $this->appointment->forceFill(['payment_deadline_at' => now()->subMinutes(61)])->save();
        $this->fakePaymobInquiry(fn () => Http::response(['message' => 'transaction not found'], 404));

        $cancelled = app(AppointmentService::class)->cancelExpiredPaymentAppointments($this->clinic->id);

        $this->assertSame(1, $cancelled);
        $this->assertSame('rejected', $this->appointment->fresh()->status);
    }

    public function test_expired_booking_without_any_paymob_attempt_is_cancelled_without_asking_paymob(): void
    {
        $this->appointment->forceFill([
            'status' => 'confirmed',
            'payment_status' => 'pending',
            'payment_deadline_at' => now()->subMinutes(5),
        ])->save();
        Http::preventStrayRequests();
        Http::fake();

        $cancelled = app(AppointmentService::class)->cancelExpiredPaymentAppointments($this->clinic->id);

        $this->assertSame(1, $cancelled);
        $this->assertSame('rejected', $this->appointment->fresh()->status);
        Http::assertNothingSent();
    }
}
