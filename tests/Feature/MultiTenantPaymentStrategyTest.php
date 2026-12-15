<?php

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
use App\Models\Permission;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Modules\Appointment\Models\ClinicAppointmentSetting;
use Modules\Payment\Services\PaymentManager;
use Tests\TestCase;

class MultiTenantPaymentStrategyTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Feature $onlinePaymentFeature;

    protected Branch $branch;

    protected ClinicStaff $doctor;

    protected Patient $patient;

    protected Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.paymob.mode' => 'sandbox',
            'services.paymob.sandbox_api_key' => 'test_api_key_123',
        ]);

        \Carbon\Carbon::setTestNow(\Carbon\Carbon::today()->setTime(8, 0, 0));

        $this->clinic = Clinic::first() ?? Clinic::factory()->create();

        $this->onlinePaymentFeature = Feature::firstOrCreate(
            ['key' => 'online-payments'],
            ['name' => 'المدفوعات الإلكترونية', 'is_active' => true, 'price' => 400.00, 'price_type' => 'monthly']
        );

        $bookingFeature = Feature::firstOrCreate(
            ['key' => 'online-booking'],
            ['name' => 'الحجز الإلكتروني', 'is_active' => true, 'price' => 0.00, 'price_type' => 'monthly']
        );
        \App\Models\ClinicFeature::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $bookingFeature->id],
            ['price' => 0.00, 'is_enabled' => true, 'is_active' => true]
        );

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'address' => 'القاهرة - شارع التحرير',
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
            'name' => 'د. طارق الحكيم',
            'phone' => '01099887767',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'محمد علي',
            'phone' => '01122334455',
            'email' => 'patient@example.test',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'title' => 'كشف استشاري',
            'price' => 350.00,
            'is_active' => true,
        ]);

        // Schedule for today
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

        $this->enableGatedFeaturesForExistingClinics();
    }

    protected function tearDown(): void
    {
        \Carbon\Carbon::setTestNow();
        parent::tearDown();
    }

    private function markSandboxGatewayVerified(ClinicPaymentGateway $gateway, int $merchantProfileId): ClinicPaymentGateway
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

        return $gateway->fresh();
    }

    private function bindPaymentToDoctorGateway(Payment $payment, ClinicPaymentGateway $gateway, string $channel = 'card'): void
    {
        $settings = $gateway->extra_settings ?? [];
        $payment->forceFill([
            'payment_method' => $channel,
            'doctor_gateway_id' => $gateway->id,
            'credential_generation' => $gateway->checkoutFingerprintFor('card'),
            'attempt_integration_id' => $settings['sandbox_integration_id_'.$channel] ?? null,
        ])->save();
    }

    private function intentionResponse(int|string $integrationId, int $orderId): array
    {
        return [
            'client_secret' => 'egy_csk_test_multitenantcheckout',
            'intention_order_id' => $orderId,
            'id' => 'pi_test_'.str_pad((string) $orderId, 16, '0', STR_PAD_LEFT),
            'payment_methods' => [[
                'integration_id' => (int) $integrationId,
                'live' => false,
            ]],
        ];
    }

    public function test_captured_payment_refund_rejects_rotated_doctor_credentials_before_http(): void
    {
        $gateway = ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'currency' => 'EGP',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'original_refund_key',
                'sandbox_integration_id_card' => '432101',
                'sandbox_iframe_id' => '876501',
                'sandbox_hmac_secret' => 'original_refund_hmac',
            ],
        ]);
        $gateway = $this->markSandboxGatewayVerified($gateway, 1901);
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->toDateString(),
            'start_time' => '17:00:00',
            'end_time' => '17:30:00',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'paid_amount' => 350.00,
        ]);
        $payment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 350.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'transaction_id' => 'TXN-ROTATED-CREDENTIALS',
            'status' => 'paid',
        ]);
        $this->bindPaymentToDoctorGateway($payment, $gateway);

        $settings = $gateway->extra_settings;
        $settings['sandbox_api_key'] = 'rotated_refund_key';
        $gateway->update(['extra_settings' => $settings]);
        Http::preventStrayRequests();

        try {
            app(PaymentManager::class)->forCapturedDoctorPayment($payment->fresh(), $appointment);
            $this->fail('A refund must not use credentials rotated after the captured payment.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('تعذر مطابقة حساب الطبيب', $exception->getMessage());
        }

        Http::assertNothingSent();
    }

    /**
     * 1. Test: Clinic without online-payments feature only returns Cash as available method.
     */
    public function test_default_payment_methods_returns_only_cash_when_feature_disabled(): void
    {
        // Ensure clinic feature is disabled
        ClinicFeature::where('clinic_id', $this->clinic->id)
            ->where('feature_id', $this->onlinePaymentFeature->id)
            ->delete();

        $response = $this->getJson("/api/v1/clinics/{$this->clinic->id}/payment-methods");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', 'cash');
    }

    /**
     * 2. Test: Clinic with online-payments feature and active gateway returns Cash (default) + Card + Wallet.
     */
    public function test_returns_cash_and_only_the_doctors_own_paymob_methods(): void
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        $gatewayConfig = ClinicPaymentGateway::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'clinic_staff_id' => $this->doctor->id, 'gateway_name' => 'paymob'],
            [
                'is_active' => true,
                'extra_settings' => [
                    'mode' => 'sandbox_test',
                    'sandbox_api_key' => 'doctor_scoped_test_key',
                    'sandbox_integration_id_card' => '12345',
                    'sandbox_integration_id_wallet' => '12346',
                    'sandbox_iframe_id' => '67890',
                    'sandbox_hmac_secret' => 'doctor_scoped_hmac',
                ],
            ]
        );
        $doctorGateway = ClinicPaymentGateway::where('clinic_id', $this->clinic->id)
            ->where('clinic_staff_id', $this->doctor->id)
            ->where('gateway_name', 'paymob')
            ->firstOrFail();
        $this->markSandboxGatewayVerified($doctorGateway, 1101);

        $response = $this->getJson("/api/v1/clinics/{$this->clinic->id}/payment-methods?doctor_id={$this->doctor->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', 'cash')
            ->assertJsonPath('data.1.id', 'card')
            ->assertJsonPath('data.2.id', 'wallet');

        $doctorRole = Role::where('clinic_id', $this->clinic->id)->where('name', 'طبيب معالج')->firstOrFail();
        $secondDoctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. منى المستقلة',
            'phone' => '01099887755',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);
        $secondDoctorGateway = ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $secondDoctor->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'second_doctor_private_test_key',
                'sandbox_integration_id_wallet' => '22346',
                'sandbox_iframe_id' => '77890',
                'sandbox_hmac_secret' => 'second_doctor_private_hmac',
                'enabled_methods' => ['wallet'],
            ],
        ]);
        $this->markSandboxGatewayVerified($secondDoctorGateway, 1102);
        $secondDoctorMethods = $this->getJson("/api/v1/clinics/{$this->clinic->id}/payment-methods?doctor_id={$secondDoctor->id}");
        $secondDoctorMethods->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', 'cash')
            ->assertJsonPath('data.1.id', 'wallet');
        $this->assertSame('second_doctor_private_test_key', $secondDoctorGateway->fresh()->extra_settings['sandbox_api_key']);
        $this->assertStringNotContainsString(
            'second_doctor_private_test_key',
            (string) \Illuminate\Support\Facades\DB::table('clinic_payment_gateways')
                ->where('clinic_id', $this->clinic->id)
                ->where('clinic_staff_id', $secondDoctor->id)
                ->value('extra_settings')
        );

        ClinicPaymentGateway::where('clinic_id', $this->clinic->id)
            ->where('clinic_staff_id', $this->doctor->id)
            ->delete();
        ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'extra_settings' => ['mode' => 'sandbox_simulation'],
        ]);

        $withoutDoctorAccount = $this->getJson("/api/v1/clinics/{$this->clinic->id}/payment-methods?doctor_id={$this->doctor->id}");
        $withoutDoctorAccount->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', 'cash');
    }

    public function test_unverified_paymob_channels_are_hidden_and_cannot_be_enabled(): void
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );
        $gateway = ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'channel_gate_test_key',
                'sandbox_integration_id_card' => '4001',
                'sandbox_integration_id_wallet' => '4002',
                'sandbox_integration_id_cash' => '4003',
                'sandbox_iframe_id' => '4004',
                'sandbox_hmac_secret' => 'channel_gate_hmac',
                'enabled_methods' => ['card', 'wallet', 'cash'],
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway, 1199);
        $settings = $gateway->fresh()->extra_settings;
        $settings['verified_methods'] = ['card'];
        $gateway->update(['extra_settings' => $settings]);

        $available = app(\Modules\Payment\Services\PaymentManager::class)
            ->getAvailablePaymentMethods($this->clinic, $this->doctor);
        $this->assertSame(['cash', 'card'], array_column($available, 'id'));

        $this->actingAs($this->doctor)
            ->postJson('/api/v1/doctor/payment-gateways/toggle-method', [
                'method' => 'wallet',
                'enabled' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false);
        $this->assertSame(['card', 'wallet', 'cash'], $gateway->fresh()->enabled_methods);

        $settings['verified_methods'] = ['card', 'wallet'];
        $gateway->update(['extra_settings' => $settings]);
        $this->actingAs($this->doctor)
            ->postJson('/api/v1/doctor/payment-gateways/toggle-method', [
                'method' => 'wallet',
                'enabled' => true,
            ])
            ->assertOk();
        $available = app(\Modules\Payment\Services\PaymentManager::class)
            ->getAvailablePaymentMethods($this->clinic, $this->doctor);
        $this->assertSame(['cash', 'card', 'wallet'], array_column($available, 'id'));
    }

    public function test_payment_methods_the_doctor_switches_off_are_hidden_from_patients(): void
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );
        $gateway = ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'toggle_test_key',
                'sandbox_integration_id_card' => '5001',
                'sandbox_integration_id_wallet' => '5002',
                'sandbox_iframe_id' => '5004',
                'sandbox_hmac_secret' => 'toggle_test_hmac',
            ],
        ]);
        $this->markSandboxGatewayVerified($gateway, 1201);

        $manager = app(PaymentManager::class);
        $this->assertSame(['cash', 'card', 'wallet'], array_column($manager->getAvailablePaymentMethods($this->clinic, $this->doctor), 'id'));

        $this->setPaymentToggles(['card_enabled' => true, 'vodafone_cash_enabled' => false, 'cash_on_arrival_enabled' => false]);
        $this->assertSame(['card'], array_column($manager->getAvailablePaymentMethods($this->clinic, $this->doctor), 'id'));
        $this->assertFalse(\App\Support\ClinicPaymentToggles::allows((int) $this->clinic->id, 'cash'));

        $this->setPaymentToggles(['card_enabled' => false, 'vodafone_cash_enabled' => false, 'cash_on_arrival_enabled' => true]);
        $this->assertSame(['cash'], array_column($manager->getAvailablePaymentMethods($this->clinic, $this->doctor), 'id'));
    }

    private function setPaymentToggles(array $toggles): void
    {
        DB::table('clinic_settings')->updateOrInsert(
            ['clinic_id' => $this->clinic->id, 'key' => 'clinic_payment_methods'],
            ['value' => json_encode($toggles), 'updated_at' => now()]
        );
        \Illuminate\Support\Facades\Cache::forget('doctor_hub_c'.$this->clinic->id.'_clinic_payment_methods');
    }

    /**
     * 3. Test: Patient can book with default Cash method.
     */
    public function test_patient_can_book_appointment_with_default_cash_payment(): void
    {
        $token = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'patient_id' => $this->patient->id,
                'service_id' => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time' => '10:00',
                'end_time' => '10:30',
                'payment_method' => 'cash',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('payment.required', false)
            ->assertJsonPath('payment.method', 'cash');

        $this->assertDatabaseHas('appointments', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'status' => 'confirmed',
        ]);
    }

    /**
     * 4. Test: Booking with online payment fails if clinic does not have online-payments feature.
     */
    public function test_booking_with_online_payment_fails_if_clinic_lacks_feature(): void
    {
        ClinicFeature::where('clinic_id', $this->clinic->id)
            ->where('feature_id', $this->onlinePaymentFeature->id)
            ->delete();

        $token = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'patient_id' => $this->patient->id,
                'service_id' => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time' => '11:00',
                'end_time' => '11:30',
                'payment_method' => 'card',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    /**
     * 5. Test: Booking with online payment succeeds when clinic has feature, and initiates Paymob order.
     */
    public function test_booking_with_online_payment_succeeds_and_creates_pending_payment(): void
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        $gatewayConfig = ClinicPaymentGateway::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'clinic_staff_id' => $this->doctor->id, 'gateway_name' => 'paymob'],
            [
                'is_active' => true,
                'api_key' => 'test_api_key_123',
                'integration_id_card' => '1001',
                'integration_id_wallet' => '1002',
                'iframe_id' => '5555',
                'hmac_secret' => 'test_hmac_secret_456',
                'extra_settings' => [
                    'mode' => 'sandbox',
                    'sandbox_api_key' => 'test_api_key_123',
                    'sandbox_integration_id_card' => '1001',
                    'sandbox_integration_id_wallet' => '1002',
                    'sandbox_iframe_id' => '5555',
                    'sandbox_hmac_secret' => 'test_hmac_secret_456',
                ],
            ]
        );
        $onlineGateway = ClinicPaymentGateway::where('clinic_id', $this->clinic->id)
            ->where('clinic_staff_id', $this->doctor->id)
            ->where('gateway_name', 'paymob')
            ->firstOrFail();
        $this->markSandboxGatewayVerified($onlineGateway, 1103);

        // Fake the current doctor checkout flow: one Sandbox Intention, no charge.
        Http::fake(fn ($request) => str_ends_with($request->url(), '/v1/intention/')
            ? Http::response($this->intentionResponse($request['payment_methods'][0], 987654), 201)
            : Http::response([], 404));

        $token = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'patient_id' => $this->patient->id,
                'service_id' => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time' => '12:00',
                'end_time' => '12:30',
                'payment_method' => 'card',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('payment.required', true)
            ->assertJsonPath('payment.payment_token', 'egy_csk_test_multitenantcheckout');

        $this->assertDatabaseHas('appointments', [
            'clinic_id' => $this->clinic->id,
            'payment_method' => 'online_paymob',
            'payment_status' => 'pending',
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('payments', [
            'clinic_id' => $this->clinic->id,
            'paymob_order_id' => '987654',
            'status' => 'pending',
        ]);
    }

    /**
     * 6. Test: Paymob webhook confirms appointment and marks payment as paid with valid HMAC.
     */
    public function test_paymob_webhook_confirms_appointment_and_marks_payment_paid(): void
    {
        $this->runSignedPaymobWebhook(intentionFormat: false);
    }

    /**
     * Accounts on Paymob's newer dashboard post {"intention", "transaction", "hmac"}
     * to the integration callback URL; the same signed transaction must confirm.
     */
    public function test_paymob_intention_style_callback_confirms_appointment(): void
    {
        $this->runSignedPaymobWebhook(intentionFormat: true);
    }

    public function test_paymob_intention_style_callback_with_a_bad_signature_is_refused(): void
    {
        $this->runSignedPaymobWebhook(intentionFormat: true, tamperSignature: true);
    }

    private function runSignedPaymobWebhook(bool $intentionFormat, bool $tamperSignature = false): void
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        $hmacSecret = 'super_secret_hmac_123';

        ClinicPaymentGateway::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'clinic_staff_id' => $this->doctor->id, 'gateway_name' => 'paymob'],
            [
                'is_active' => true,
                'api_key' => 'test_api_key_123',
                'integration_id_card' => '1001',
                'hmac_secret' => $hmacSecret,
                'extra_settings' => [
                    'mode' => 'sandbox',
                    'sandbox_api_key' => 'test_api_key_123',
                    'sandbox_integration_id_card' => '1001',
                    'sandbox_iframe_id' => '5555',
                    'sandbox_hmac_secret' => $hmacSecret,
                ],
            ]
        );
        $gatewayConfig = ClinicPaymentGateway::where('clinic_id', $this->clinic->id)
            ->where('clinic_staff_id', $this->doctor->id)
            ->where('gateway_name', 'paymob')
            ->firstOrFail();
        $this->markSandboxGatewayVerified($gatewayConfig, 1104);
        $gatewayConfig->refresh();
        $gatewayConfig = ClinicPaymentGateway::where('clinic_id', $this->clinic->id)
            ->where('clinic_staff_id', $this->doctor->id)
            ->where('gateway_name', 'paymob')
            ->firstOrFail();
        $doctorGateway = app(PaymentManager::class)->forDoctorConfiguration($gatewayConfig);
        $this->assertInstanceOf(\Modules\Payment\Gateways\PaymobGateway::class, $doctorGateway);
        $checkoutFingerprint = $doctorGateway->doctorCheckoutFingerprint('card', requireEnabled: false);
        $this->assertNotNull($checkoutFingerprint);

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
            'paid_amount' => 350.00,
            'payment_deadline_at' => now()->addMinutes(15),
        ]);

        Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 350.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paymob_order_id' => 'PMB-ORD-777',
            'gateway_response' => [
                'integration_id' => 1001,
                'gateway_mode' => 'sandbox_test',
                'doctor_checkout_fingerprint' => $checkoutFingerprint,
            ],
            'status' => 'pending',
        ]);

        // Build valid Paymob Webhook payload
        $data = [
            'amount_cents' => 35000,
            'created_at' => '2026-09-24T12:00:00.000000',
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => 888999,
            'integration_id' => 1001,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => 'PMB-ORD-777'],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '2345',
            'source_data_sub_type' => 'MasterCard',
            'source_data_type' => 'card',
            'success' => 'true',
        ];

        $string = $data['amount_cents'].
                  $data['created_at'].
                  $data['currency'].
                  $data['error_occured'].
                  $data['has_parent_transaction'].
                  $data['id'].
                  $data['integration_id'].
                  $data['is_3d_secure'].
                  $data['is_auth'].
                  $data['is_capture'].
                  $data['is_refunded'].
                  $data['is_standalone_payment'].
                  $data['is_voided'].
                  $data['order']['id'].
                  $data['owner'].
                  $data['pending'].
                  $data['source_data_pan'].
                  $data['source_data_sub_type'].
                  $data['source_data_type'].
                  $data['success'];

        $hmac = hash_hmac('sha512', $string, $hmacSecret);

        // Paymob signs textual booleans but sends JSON booleans in Processed callbacks.
        $processedTransaction = array_map(fn ($value) => match ($value) {
            'true' => true,
            'false' => false,
            default => $value,
        }, $data);
        $processedTransaction['source_data'] = [
            'pan' => $data['source_data_pan'],
            'sub_type' => $data['source_data_sub_type'],
            'type' => $data['source_data_type'],
        ];
        unset($processedTransaction['source_data_pan'], $processedTransaction['source_data_sub_type'], $processedTransaction['source_data_type']);

        if ($tamperSignature) {
            $hmac = hash_hmac('sha512', $string, 'not-the-doctor-secret');
        }

        if ($intentionFormat) {
            $response = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}/integration/1001", [
                'paymob_request_id' => null,
                'intention' => [
                    'id' => 'pi_test_abc',
                    'status' => 'intended',
                    'payment_methods' => [['integration_id' => 1001, 'name' => 'card', 'live' => false]],
                    'object' => 'paymentintention',
                ],
                'hmac' => $hmac,
                'transaction' => $processedTransaction,
                'partner_digest' => null,
            ]);
        } else {
            $response = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}/{$this->doctor->id}?hmac={$hmac}", [
                'type' => 'TRANSACTION',
                'obj' => $processedTransaction,
            ]);
        }

        if ($tamperSignature) {
            $response->assertStatus(403);
            $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'payment_status' => 'pending']);

            return;
        }

        $response->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'confirmed',
            'payment_status' => 'paid',
        ]);

        $this->assertDatabaseHas('payments', [
            'paymob_order_id' => 'PMB-ORD-777',
            'transaction_id' => '888999',
            'status' => 'paid',
        ]);
    }

    /**
     * Reception's "cash received" button in the mobile panel: works after the visit too,
     * needs the appointments permission, and refuses a cancelled booking.
     */
    public function test_reception_cash_received_button_after_the_visit(): void
    {
        $managePerm = Permission::firstOrCreate(['key' => 'manage_appointments'], ['name' => 'إدارة المواعيد', 'is_active' => true]);
        $role = Role::create(['clinic_id' => $this->clinic->id, 'name' => 'استقبال', 'is_default' => false]);
        $role->permissions()->attach($managePerm->id);
        $secretary = ClinicStaff::create([
            'clinic_id' => $this->clinic->id, 'role_id' => $role->id, 'name' => 'سارة',
            'phone' => '01011223399', 'password' => bcrypt('password123'), 'staff_type' => 'secretary', 'is_active' => true,
        ]);
        $noPermRole = Role::create(['clinic_id' => $this->clinic->id, 'name' => 'ممرضة', 'is_default' => false]);
        $nurse = ClinicStaff::create([
            'clinic_id' => $this->clinic->id, 'role_id' => $noPermRole->id, 'name' => 'منى',
            'phone' => '01011223398', 'password' => bcrypt('password123'), 'staff_type' => 'nurse', 'is_active' => true,
        ]);
        $make = fn (string $status) => Appointment::create([
            'clinic_id' => $this->clinic->id, 'branch_id' => $this->branch->id, 'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id, 'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'), 'start_time' => '15:00:00', 'end_time' => '15:30:00',
            'status' => $status, 'queue_status' => $status === 'completed' ? 'completed' : 'waiting',
            'payment_method' => 'cash', 'payment_status' => 'unpaid',
        ]);
        $finished = $make('completed');
        $cancelled = $make('cancelled');

        $this->actingAs($nurse, 'staff')
            ->postJson("/mobile/doctor-admin/queue/{$finished->id}/cash-received")
            ->assertStatus(403);
        $this->assertSame('unpaid', $finished->fresh()->payment_status);

        $this->actingAs($secretary, 'staff')
            ->postJson("/mobile/doctor-admin/queue/{$finished->id}/cash-received")
            ->assertOk()->assertJsonPath('success', true);
        $this->assertSame('paid', $finished->fresh()->payment_status);
        $this->assertSame($secretary->id, (int) Payment::where('appointment_id', $finished->id)->where('gateway_name', 'cash')->value('collected_by'));

        $this->actingAs($secretary, 'staff')
            ->postJson("/mobile/doctor-admin/queue/{$cancelled->id}/cash-received")
            ->assertStatus(409);
    }

    /**
     * 7. Test: Staff can mark appointment as paid cash at reception.
     */
    public function test_staff_can_mark_appointment_as_paid_cash(): void
    {
        $managePerm = Permission::firstOrCreate(
            ['key' => 'manage_appointments'],
            ['name' => 'إدارة المواعيد', 'is_active' => true]
        );

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سكرتيرة الاستقبال',
            'is_default' => false,
        ]);
        $role->permissions()->attach($managePerm->id);

        $secretary = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'name' => 'سارة أحمد',
            'phone' => '01011223344',
            'password' => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active' => true,
        ]);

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
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'paid_amount' => 350.00,
        ]);

        $token = $secretary->createToken('staff-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/mark-paid-cash");

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
        ]);

        $this->assertDatabaseHas('payments', [
            'appointment_id' => $appointment->id,
            'payment_method' => 'cash',
            'status' => 'paid',
            'collected_by' => $secretary->id,
        ]);

        $duplicate = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/mark-paid-cash", ['amount' => 1]);

        $duplicate->assertOk();
        $this->assertSame(1, Payment::where('appointment_id', $appointment->id)->where('gateway_name', 'cash')->count());
        $this->assertSame(350.0, (float) Payment::where('appointment_id', $appointment->id)->where('gateway_name', 'cash')->value('amount'));
    }

    public function test_cash_collected_at_reception_is_the_price_after_the_coupon(): void
    {
        $managePerm = Permission::firstOrCreate(
            ['key' => 'manage_appointments'],
            ['name' => 'إدارة المواعيد', 'is_active' => true]
        );

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سكرتيرة الاستقبال',
            'is_default' => false,
        ]);
        $role->permissions()->attach($managePerm->id);

        $secretary = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'name' => 'سارة أحمد',
            'phone' => '01011223399',
            'password' => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active' => true,
        ]);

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
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'coupon_code' => 'SAVE10',
            'coupon_discount' => 35.00,
        ]);

        $token = $secretary->createToken('staff-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/mark-paid-cash");

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
        ]);

        $this->assertSame(315.0, (float) Payment::where('appointment_id', $appointment->id)->where('gateway_name', 'cash')->value('amount'));
    }

    /**
     * 8. Test: Super Admin must verify doctor Sandbox credentials before activating them.
     */
    public function test_admin_can_save_and_update_clinic_paymob_credentials(): void
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        $admin = User::factory()->rootAdmin()->create();

        $this->actingAs($admin)
            ->post(route('admin.clinics.payment-gateway.update', $this->clinic), [
                'gateway_name' => 'paymob',
                'clinic_staff_id' => $this->doctor->id,
                'mode' => 'production_live',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('mode');
        $this->assertSame(0, ClinicPaymentGateway::where('clinic_id', $this->clinic->id)
            ->where('clinic_staff_id', $this->doctor->id)
            ->count());

        $response = $this->actingAs($admin)
            ->post(route('admin.clinics.payment-gateway.update', $this->clinic), [
                'gateway_name' => 'paymob',
                'clinic_staff_id' => $this->doctor->id,
                'mode' => 'sandbox_test',
                'is_active' => 0,
                'sandbox_api_key' => 'sandbox_sec_key_xyz987',
                'sandbox_secret_key' => 'egy_sk_test_admincredential987',
                'sandbox_public_key' => 'egy_pk_test_admincredential987',
                'sandbox_integration_id_card' => '765432',
                'sandbox_integration_id_wallet' => '765433',
                'sandbox_integration_id_cash' => '765434',
                'sandbox_iframe_id' => '12345',
                'sandbox_hmac_secret' => 'hmac_secret_sandbox_999',
            ]);

        $response->assertRedirect();

        $gateway = ClinicPaymentGateway::where('clinic_id', $this->clinic->id)
            ->where('clinic_staff_id', $this->doctor->id)
            ->first();
        $this->assertNotNull($gateway);
        $this->assertFalse($gateway->is_active);
        $this->assertSame('sandbox_sec_key_xyz987', $gateway->extra_settings['sandbox_api_key']);
        $this->assertSame('765432', $gateway->extra_settings['sandbox_integration_id_card']);

        $probeIntegrationIds = [];
        Http::fake(function ($request) use (&$probeIntegrationIds) {
            if (! str_ends_with($request->url(), '/v1/intention/')) {
                return Http::response([], 404);
            }

            $integrationId = (int) $request['payment_methods'][0];
            $probeIntegrationIds[] = $integrationId;

            return Http::response($this->intentionResponse($integrationId, 7654321 + count($probeIntegrationIds)), 201);
        });
        $connectionResponse = $this->postJson(route('admin.clinics.payment-gateway.test', $this->clinic), [
            'gateway_name' => 'paymob',
            'clinic_staff_id' => $this->doctor->id,
        ]);
        $this->assertSame(200, $connectionResponse->status(), $connectionResponse->getContent());
        $connectionResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('integration_verified', true)
            ->assertJsonPath('verified_channels', ['card', 'wallet', 'cash'])
            ->assertJsonMissingPath('payment_token');
        Http::assertSentCount(3);
        $this->assertSame([765432, 765433, 765434], $probeIntegrationIds);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v1/intention/')
            && $request['amount'] === 100
            && $request['items'][0]['amount'] === 100
            && ! array_intersect(['notification_url', 'redirection_url'], array_keys($request->data())));

        $this->post(route('admin.clinics.payment-gateway.update', $this->clinic), [
            'gateway_name' => 'paymob',
            'clinic_staff_id' => $this->doctor->id,
            'mode' => 'sandbox_test',
            'is_active' => 1,
            'sandbox_api_key' => 'sandbox_sec_key_xyz987',
            'sandbox_secret_key' => 'egy_sk_test_admincredential987',
            'sandbox_public_key' => 'egy_pk_test_admincredential987',
            'sandbox_integration_id_card' => '765432',
            'sandbox_iframe_id' => '12345',
            'sandbox_hmac_secret' => 'hmac_secret_sandbox_999',
        ])->assertRedirect();

        $gateway->refresh();
        $this->assertTrue($gateway->is_active);
        $this->assertNotNull($gateway->test_verified_at);
        $this->assertSame(['card', 'wallet', 'cash'], $gateway->extra_settings['verified_methods']);
        $storedSettings = json_decode(
            (string) DB::table('clinic_payment_gateways')->where('id', $gateway->id)->value('extra_settings'),
            true,
            flags: JSON_THROW_ON_ERROR
        );
        $this->assertNotSame('sandbox_sec_key_xyz987', $storedSettings['sandbox_api_key']);
        $this->assertSame('sandbox_sec_key_xyz987', Crypt::decryptString($storedSettings['sandbox_api_key']));

        // Ensure clinic helper reports online payments enabled
        $this->assertTrue($this->clinic->fresh()->hasOnlinePaymentsEnabled());
    }

    public function test_admin_clinic_page_shows_each_paymob_callback_url_without_secrets(): void
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        $admin = User::factory()->rootAdmin()->create();

        ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => false,
            'currency' => 'EGP',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'write-only-api-key',
                'sandbox_hmac_secret' => 'write-only-hmac-secret',
                'sandbox_integration_id_card' => '765432',
                'sandbox_integration_id_wallet' => '765433',
                'sandbox_integration_id_cash' => '765434',
            ],
        ]);

        $response = $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath::class,
        ])->actingAs($admin)
            ->get(route('admin.clinics.show', ['clinic' => $this->clinic, 'doctor_id' => $this->doctor->id]));

        $response->assertOk()
            ->assertSee('Integration Processed Callback URL (POST)')
            ->assertSee('Integration Response Callback URL (GET)')
            ->assertSee(route('payments.paymob.clinic-webhook-by-integration', [
                'clinic_id' => $this->clinic->id,
                'integration_id' => 765432,
            ]), false)
            ->assertSee(route('payments.paymob.clinic-response-by-integration', [
                'clinic_id' => $this->clinic->id,
                'integration_id' => 765432,
            ]), false)
            ->assertSee(route('payments.paymob.clinic-webhook-by-integration', [
                'clinic_id' => $this->clinic->id,
                'integration_id' => 765433,
            ]), false)
            ->assertSee(route('payments.paymob.clinic-response-by-integration', [
                'clinic_id' => $this->clinic->id,
                'integration_id' => 765433,
            ]), false)
            ->assertSee(route('payments.paymob.clinic-webhook-by-integration', [
                'clinic_id' => $this->clinic->id,
                'integration_id' => 765434,
            ]), false)
            ->assertSee(route('payments.paymob.clinic-response-by-integration', [
                'clinic_id' => $this->clinic->id,
                'integration_id' => 765434,
            ]), false)
            ->assertDontSee('write-only-api-key')
            ->assertDontSee('write-only-hmac-secret');
    }

    public function test_invalid_admin_paymob_submission_does_not_flash_secret_fields_to_the_session(): void
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        $admin = User::factory()->rootAdmin()->create();

        $secretFields = [
            'api_key' => 'live-secret-must-not-be-flashed',
            'hmac_secret' => 'live-hmac-must-not-be-flashed',
            'sandbox_api_key' => 'sandbox-secret-must-not-be-flashed',
            'sandbox_hmac_secret' => 'sandbox-hmac-must-not-be-flashed',
        ];

        $this->from(route('admin.clinics.show', $this->clinic))
            ->actingAs($admin)
            ->post(route('admin.clinics.payment-gateway.update', $this->clinic), [
                'gateway_name' => 'paymob',
                'clinic_staff_id' => $this->doctor->id,
                'mode' => 'production_live',
                ...$secretFields,
            ])
            ->assertRedirect(route('admin.clinics.show', $this->clinic))
            ->assertSessionHasErrors('mode');

        $oldInput = session()->get('_old_input', []);
        foreach (array_keys($secretFields) as $secretField) {
            $this->assertArrayNotHasKey($secretField, $oldInput, "{$secretField} must never be stored in flashed validation input.");
        }
    }

    public function test_admin_does_not_verify_gateway_when_paymob_rejects_the_test_integration(): void
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        $admin = User::factory()->rootAdmin()->create();

        $this->actingAs($admin)
            ->post(route('admin.clinics.payment-gateway.update', $this->clinic), [
                'gateway_name' => 'paymob',
                'clinic_staff_id' => $this->doctor->id,
                'mode' => 'sandbox_test',
                'is_active' => false,
                'sandbox_api_key' => 'doctor_sandbox_api_key',
                'sandbox_secret_key' => 'egy_sk_test_rejectfixture456',
                'sandbox_public_key' => 'egy_pk_test_rejectfixture456',
                'sandbox_integration_id_card' => '456789',
                'sandbox_iframe_id' => '67890',
                'sandbox_hmac_secret' => 'doctor_sandbox_hmac',
            ])
            ->assertRedirect();

        $gateway = ClinicPaymentGateway::where('clinic_id', $this->clinic->id)
            ->where('clinic_staff_id', $this->doctor->id)
            ->where('gateway_name', 'paymob')
            ->firstOrFail();

        Http::fake(['*/v1/intention/' => Http::response(['detail' => 'invalid integration'], 404)]);

        $this->postJson(route('admin.clinics.payment-gateway.test', $this->clinic), [
            'gateway_name' => 'paymob',
            'clinic_staff_id' => $this->doctor->id,
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('integration_verified', false);

        $gateway->refresh();
        $this->assertNull($gateway->test_verified_at);
        $this->assertNull($gateway->verified_credential_fingerprint);
        Http::assertSentCount(1);
    }

    public function test_one_paymob_merchant_profile_cannot_be_verified_for_two_doctors(): void
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        $sharedSecretKey = 'egy_sk_test_sharedmerchant123456';
        $sharedPublicKey = 'egy_pk_test_sharedmerchant123456';
        $accountMaterial = hash('sha256', $sharedSecretKey.'|'.$sharedPublicKey);
        $merchantFingerprint = hash_hmac(
            'sha256',
            'paymob-merchant-credentials:'.$accountMaterial,
            (string) config('app.key')
        );
        $gatewayConfig = ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => false,
            'currency' => 'EGP',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'first_doctor_api_key',
                'sandbox_secret_key' => $sharedSecretKey,
                'sandbox_public_key' => $sharedPublicKey,
                'sandbox_integration_id_card' => '765438',
                'sandbox_iframe_id' => '12345',
                'sandbox_hmac_secret' => 'first_doctor_hmac',
            ],
            'verified_merchant_fingerprint' => $merchantFingerprint,
            'test_verified_at' => now(),
        ]);

        $secondDoctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $this->doctor->role_id,
            'name' => 'د. طبيب الحساب المكرر',
            'phone' => '01077770001',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);
        ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $secondDoctor->id,
            'gateway_name' => 'paymob',
            'is_active' => false,
            'currency' => 'EGP',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'second_doctor_api_key',
                'sandbox_secret_key' => $sharedSecretKey,
                'sandbox_public_key' => $sharedPublicKey,
                'sandbox_integration_id_card' => '765439',
                'sandbox_iframe_id' => '12345',
                'sandbox_hmac_secret' => 'second_doctor_hmac',
                'enabled_methods' => ['card'],
            ],
        ]);
        $admin = User::factory()->rootAdmin()->create();
        Http::fake(['*/v1/intention/' => Http::response(
            $this->intentionResponse(765439, 7654390),
            201
        )]);

        $gateway = ClinicPaymentGateway::where('clinic_staff_id', $secondDoctor->id)
            ->where('gateway_name', 'paymob')
            ->firstOrFail();
        $response = $this->actingAs($admin)->postJson(route('admin.clinics.payment-gateway.test', $this->clinic), [
            'gateway_name' => 'paymob',
            'clinic_staff_id' => $secondDoctor->id,
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonPath('integration_verified', false);
        $gateway->refresh();
        $this->assertFalse($gateway->is_active);
        $this->assertNull($gateway->test_verified_at);
        $this->assertNull($gateway->verified_merchant_fingerprint);
        $this->assertSame(1, ClinicPaymentGateway::where('verified_merchant_fingerprint', $merchantFingerprint)->count());
        Http::assertSentCount(1);
    }

    public function test_doctor_cannot_self_provision_or_activate_paymob_credentials(): void
    {
        $token = $this->doctor->createToken('doctor-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/doctor/payment-gateways', [
                'gateway_name' => 'paymob',
                'mode' => 'sandbox_test',
                'is_active' => true,
                'sandbox_api_key' => 'doctor-supplied-secret',
                'sandbox_integration_id_card' => '12345',
                'sandbox_iframe_id' => '67890',
                'sandbox_hmac_secret' => 'doctor-supplied-hmac',
            ])
            ->assertForbidden();

        $this->assertSame(0, ClinicPaymentGateway::where('clinic_id', $this->clinic->id)
            ->where('clinic_staff_id', $this->doctor->id)
            ->count());
    }

    public function test_doctor_gateway_read_api_is_self_scoped_and_never_returns_credentials(): void
    {
        $doctorRole = Role::where('clinic_id', $this->clinic->id)
            ->where('name', 'طبيب معالج')
            ->firstOrFail();
        $secondDoctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. حساب الدفع الثاني',
            'phone' => '01099887754',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $firstGateway = ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'first_doctor_sandbox_api_key',
                'sandbox_integration_id_card' => '123451',
                'sandbox_iframe_id' => '678901',
                'sandbox_hmac_secret' => 'first_doctor_sandbox_hmac',
            ],
        ]);
        $secondGateway = ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $secondDoctor->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'second_doctor_sandbox_api_key',
                'sandbox_integration_id_card' => '123452',
                'sandbox_iframe_id' => '678902',
                'sandbox_hmac_secret' => 'second_doctor_sandbox_hmac',
            ],
        ]);
        $this->markSandboxGatewayVerified($firstGateway, 2101);
        $this->markSandboxGatewayVerified($secondGateway, 2102);

        $this->assertNotSame(
            $firstGateway->fresh()->verified_merchant_fingerprint,
            $secondGateway->fresh()->verified_merchant_fingerprint,
            'Each doctor must be verified against a different merchant identity.'
        );

        $firstToken = $this->doctor->createToken('first-doctor-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;
        $firstResponse = $this->withHeader('Authorization', "Bearer {$firstToken}")
            ->getJson('/api/v1/doctor/payment-gateways');

        $firstResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'gateways')
            ->assertJsonPath('gateways.0.id', $firstGateway->id)
            ->assertJsonPath('gateways.0.is_configured', true)
            ->assertJsonMissingPath('gateways.0.api_key')
            ->assertJsonMissingPath('gateways.0.hmac_secret')
            ->assertJsonMissingPath('gateways.0.extra_settings');
        $firstBody = $firstResponse->getContent();
        $this->assertStringNotContainsString('first_doctor_sandbox_api_key', $firstBody);
        $this->assertStringNotContainsString('first_doctor_sandbox_hmac', $firstBody);
        $this->assertStringNotContainsString('second_doctor_sandbox_api_key', $firstBody);
        $this->assertStringNotContainsString('second_doctor_sandbox_hmac', $firstBody);

        // Simulate a fresh HTTP request after the authenticated actor changes.
        app('auth')->forgetGuards();
        $secondToken = $secondDoctor->createToken('second-doctor-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;
        $secondResponse = $this->withHeader('Authorization', "Bearer {$secondToken}")
            ->getJson('/api/v1/doctor/payment-gateways');

        $secondResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'gateways')
            ->assertJsonPath('gateways.0.id', $secondGateway->id)
            ->assertJsonPath('gateways.0.is_configured', true)
            ->assertJsonMissingPath('gateways.0.api_key')
            ->assertJsonMissingPath('gateways.0.hmac_secret')
            ->assertJsonMissingPath('gateways.0.extra_settings');
        $secondBody = $secondResponse->getContent();
        $this->assertStringNotContainsString('second_doctor_sandbox_api_key', $secondBody);
        $this->assertStringNotContainsString('second_doctor_sandbox_hmac', $secondBody);
        $this->assertStringNotContainsString('first_doctor_sandbox_api_key', $secondBody);
        $this->assertStringNotContainsString('first_doctor_sandbox_hmac', $secondBody);
    }

    public function test_doctor_production_credentials_are_never_discovered_for_the_android_sandbox_release(): void
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );
        $gatewayConfig = ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'api_key' => 'live_api_key',
            'integration_id_card' => '888001',
            'hmac_secret' => 'live_hmac_secret',
            'currency' => 'EGP',
            'extra_settings' => ['mode' => 'production_live'],
        ]);

        $methods = app(PaymentManager::class)
            ->getAvailablePaymentMethods($this->clinic, $this->doctor);

        $this->assertSame(['cash'], array_column($methods, 'id'));
        $gateway = app(PaymentManager::class)
            ->forDoctor($this->doctor, 'paymob');
        $this->assertNull($gateway->resolveMode());
    }

    /**
     * 9. Test: requires_approval setting holds cash appointment in pending until staff confirms.
     */
    public function test_requires_approval_setting_holds_cash_appointment_pending_until_staff_confirms(): void
    {
        // 1. Staff enables requires_approval in appointment settings
        $managerRole = Role::firstOrCreate(['clinic_id' => $this->clinic->id, 'name' => 'مدير العيادة']);
        $permSchedule = Permission::firstOrCreate(['key' => 'manage_branch_schedule'], ['name' => 'إدارة المواعيد والجدول', 'is_active' => true]);
        $permConfirm = Permission::firstOrCreate(['key' => 'confirm_appointments'], ['name' => 'تأكيد الحجوزات', 'is_active' => true]);
        $managerRole->permissions()->syncWithoutDetaching([$permSchedule->id, $permConfirm->id]);

        $manager = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $managerRole->id,
            'name' => 'مدير العيادة',
            'phone' => '01011223344',
            'password' => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active' => true,
        ]);

        $managerToken = $manager->createToken('manager-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $settingResponse = $this->withHeader('Authorization', "Bearer {$managerToken}")
            ->postJson('/api/v1/appointment-settings', [
                'requires_approval' => true,
            ]);

        $settingResponse->assertOk()
            ->assertJsonPath('data.requires_approval', true);

        // 2. Patient books appointment with Cash
        app('auth')->forgetGuards();
        $patientToken = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $bookResponse = $this->withHeader('Authorization', "Bearer {$patientToken}")
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'patient_id' => $this->patient->id,
                'service_id' => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time' => '14:00',
                'end_time' => '14:30',
                'payment_method' => 'cash',
            ]);

        $bookResponse->assertCreated()
            ->assertJsonPath('payment.pending_approval', true);

        $appointmentId = $bookResponse->json('data.id');
        $appointment = Appointment::find($appointmentId);
        $this->assertEquals('pending', $appointment->status);
        $this->assertEquals('unpaid', $appointment->payment_status);

        // 3. Staff confirms the appointment
        app('auth')->forgetGuards();
        $confirmResponse = $this->withHeader('Authorization', "Bearer {$managerToken}")
            ->postJson("/api/v1/appointments/{$appointmentId}/confirm");

        $confirmResponse->assertOk()
            ->assertJsonPath('data.status', 'مؤكد');

        $this->assertEquals('confirmed', $appointment->fresh()->status);
    }

    /**
     * 10. Test: requires_approval setting with online payment halts payment until staff approves.
     */
    public function test_requires_approval_with_online_payment_workflow(): void
    {
        // 1. Enable online payments feature and gateway
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        $gatewayConfig = ClinicPaymentGateway::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'clinic_staff_id' => $this->doctor->id, 'gateway_name' => 'paymob'],
            [
                'gateway_name' => 'paymob',
                'is_active' => true,
                'api_key' => 'test_api_key_12345',
                'integration_id_card' => '111222',
                'integration_id_wallet' => '333444',
                'iframe_id' => '555666',
                'hmac_secret' => 'test_hmac_secret_abc',
                'extra_settings' => [
                    'mode' => 'sandbox',
                    'sandbox_api_key' => 'test_api_key_12345',
                    'sandbox_integration_id_card' => '111222',
                    'sandbox_integration_id_wallet' => '333444',
                    'sandbox_iframe_id' => '555666',
                    'sandbox_hmac_secret' => 'test_hmac_secret_abc',
                ],
            ]
        );
        $this->markSandboxGatewayVerified($gatewayConfig, 1105);

        // Enable requires_approval setting
        \Modules\Appointment\Models\ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            ['requires_approval' => true]
        );

        // Mock Paymob HTTP endpoints
        Http::fake(fn ($request) => str_ends_with($request->url(), '/v1/intention/')
            ? Http::response($this->intentionResponse($request['payment_methods'][0], 999888), 201)
            : Http::response([], 404));

        // 2. Patient books appointment with online payment
        app('auth')->forgetGuards();
        $patientToken = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $bookResponse = $this->withHeader('Authorization', "Bearer {$patientToken}")
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'patient_id' => $this->patient->id,
                'service_id' => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time' => '16:00',
                'end_time' => '16:30',
                'payment_method' => 'online_paymob',
            ]);

        $bookResponse->assertCreated()
            ->assertJsonPath('payment.pending_approval', true)
            ->assertJsonPath('payment.required', false);

        $appointmentId = $bookResponse->json('data.id');
        $appointment = Appointment::find($appointmentId);
        $this->assertEquals('pending', $appointment->status);
        $this->assertEquals('unpaid', $appointment->payment_status);
        $this->assertNull($appointment->payment_deadline_at);

        // 3. Patient tries to pay BEFORE staff approval -> rejected
        $earlyPayResponse = $this->withHeader('Authorization', "Bearer {$patientToken}")
            ->postJson("/api/v1/appointments/{$appointmentId}/pay");

        $earlyPayResponse->assertStatus(400);

        // 4. Staff approves the appointment
        app('auth')->forgetGuards();
        $doctorToken = $this->doctor->createToken('doctor-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $confirmResponse = $this->withHeader('Authorization', "Bearer {$doctorToken}")
            ->postJson("/api/v1/appointments/{$appointmentId}/confirm");

        $confirmResponse->assertOk()
            ->assertJsonPath('payment.required', true)
            ->assertJsonStructure(['payment' => ['redirect_url', 'payment_token', 'deadline_at']]);

        $appointment->refresh();
        $this->assertEquals('pending', $appointment->payment_status);
        $this->assertNotNull($appointment->payment_deadline_at);
        $attempt = Payment::where('appointment_id', $appointmentId)->sole();
        $this->assertNotEmpty($attempt->attempt_reference);
        $this->assertSame($attempt->attempt_reference, $attempt->idempotency_token);
        Http::assertSentCount(1);

        // 5. Patient requests payment checkout details
        app('auth')->forgetGuards();
        $payResponse = $this->withHeader('Authorization', "Bearer {$patientToken}")
            ->postJson("/api/v1/appointments/{$appointmentId}/pay", ['channel' => 'card']);

        $payResponse->assertOk()
            ->assertJsonPath('data.channel', 'card')
            ->assertJsonStructure(['data' => ['redirect_url', 'payment_token']]);
        $this->assertSame(1, Payment::where('appointment_id', $appointmentId)->count());
        Http::assertSentCount(1);

        // 6. Paymob webhook confirms payment
        $objData = [
            'amount_cents' => 35000,
            'created_at' => '2026-09-24T18:00:00Z',
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => 777888999,
            'integration_id' => 111222,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => 999888],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '2345',
            'source_data_sub_type' => 'MasterCard',
            'source_data_type' => 'card',
            'success' => 'true',
        ];

        $string = $objData['amount_cents'].
                  $objData['created_at'].
                  $objData['currency'].
                  $objData['error_occured'].
                  $objData['has_parent_transaction'].
                  $objData['id'].
                  $objData['integration_id'].
                  $objData['is_3d_secure'].
                  $objData['is_auth'].
                  $objData['is_capture'].
                  $objData['is_refunded'].
                  $objData['is_standalone_payment'].
                  $objData['is_voided'].
                  $objData['order']['id'].
                  $objData['owner'].
                  $objData['pending'].
                  $objData['source_data_pan'].
                  $objData['source_data_sub_type'].
                  $objData['source_data_type'].
                  $objData['success'];

        $hmac = hash_hmac('sha512', $string, 'test_hmac_secret_abc');

        $webhookResponse = $this->postJson(
            "/api/v1/payments/paymob/webhook/{$this->clinic->id}/{$this->doctor->id}?hmac={$hmac}",
            [
                'obj' => $objData,
                'hmac' => $hmac,
            ]
        );

        $webhookResponse->assertOk();

        // 7. Appointment is now confirmed & paid!
        $appointment->refresh();
        $this->assertEquals('confirmed', $appointment->status);
        $this->assertEquals('paid', $appointment->payment_status);
        $this->assertEquals(350.00, (float) $appointment->paid_amount);
    }

    /**
     * 11. Test: Setting payment_timeout_hours via API is persisted properly.
     */
    public function test_appointment_setting_supports_payment_timeout_hours(): void
    {
        $managerRole = Role::firstOrCreate(['clinic_id' => $this->clinic->id, 'name' => 'مدير الإعدادات']);
        $permSchedule = Permission::firstOrCreate(['key' => 'manage_branch_schedule'], ['name' => 'إدارة المواعيد والجدول', 'is_active' => true]);
        $managerRole->permissions()->syncWithoutDetaching([$permSchedule->id]);

        $manager = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $managerRole->id,
            'name' => 'مدير العيادة 3',
            'phone' => '01099112233',
            'password' => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active' => true,
        ]);

        $managerToken = $manager->createToken('manager-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$managerToken}")
            ->postJson('/api/v1/appointment-settings', [
                'requires_approval' => true,
                'payment_timeout_hours' => 12,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.requires_approval', true)
            ->assertJsonPath('data.payment_timeout_hours', 12);

        $setting = \Modules\Appointment\Models\ClinicAppointmentSetting::where('clinic_id', $this->clinic->id)->first();
        $this->assertEquals(12, $setting->payment_timeout_hours);
    }

    /**
     * 12. Test: Expired online payment appointment is automatically cancelled and frees the time slot.
     */
    public function test_expired_payment_appointment_is_automatically_cancelled_and_slot_freed(): void
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        $gatewayConfig = ClinicPaymentGateway::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'clinic_staff_id' => $this->doctor->id, 'gateway_name' => 'paymob'],
            [
                'gateway_name' => 'paymob',
                'is_active' => true,
                'api_key' => 'test_api_key_12345',
                'integration_id_card' => '111222',
                'integration_id_wallet' => '333444',
                'iframe_id' => '555666',
                'hmac_secret' => 'test_hmac_secret_abc',
                'extra_settings' => [
                    'mode' => 'sandbox',
                    'sandbox_api_key' => 'test_api_key_12345',
                    'sandbox_integration_id_card' => '111222',
                    'sandbox_integration_id_wallet' => '333444',
                    'sandbox_iframe_id' => '555666',
                    'sandbox_hmac_secret' => 'test_hmac_secret_abc',
                ],
            ]
        );
        $this->markSandboxGatewayVerified($gatewayConfig, 1106);

        \Modules\Appointment\Models\ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            [
                'is_time_slot_enabled' => true,
                'requires_approval' => true,
                'payment_timeout_hours' => 10,
            ]
        );

        Http::fake(fn ($request) => str_ends_with($request->url(), '/v1/intention/')
            ? Http::response($this->intentionResponse($request['payment_methods'][0], 888111), 201)
            : Http::response([], 404));

        // 1. Patient 1 books 15:00
        app('auth')->forgetGuards();
        $patientToken = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $bookResponse = $this->withHeader('Authorization', "Bearer {$patientToken}")
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'patient_id' => $this->patient->id,
                'service_id' => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time' => '15:00',
                'end_time' => '15:30',
                'payment_method' => 'online_paymob',
            ]);

        $bookResponse->assertCreated();
        $appointmentId = $bookResponse->json('data.id');
        $appointment = Appointment::find($appointmentId);

        // 2. Doctor confirms -> sets 10 hours deadline
        app('auth')->forgetGuards();
        $doctorToken = $this->doctor->createToken('doctor-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $confirmResponse = $this->withHeader('Authorization', "Bearer {$doctorToken}")
            ->postJson("/api/v1/appointments/{$appointmentId}/confirm");

        $confirmResponse->assertOk();
        $appointment->refresh();
        $this->assertEquals('pending', $appointment->payment_status);
        $this->assertTrue(now()->addHours(9)->lessThan($appointment->payment_deadline_at));

        // 3. Simulate passage of 11 hours (deadline expired). Paymob has no transaction
        // for the open attempt, so the booking is only released after the one-hour grace.
        $appointment->update([
            'payment_deadline_at' => now()->subMinutes(70),
        ]);

        // 4. The scheduled job (every 5 minutes) releases it; booking itself no longer does.
        $this->artisan('appointments:cancel-expired-payments')->assertSuccessful();

        // 5. Patient 2 books the exact same slot at 15:00
        $patient2 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أحمد محمود',
            'phone' => '01223344556',
            'is_active' => true,
        ]);
        $patient2Token = $patient2->createToken('p2-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        app('auth')->forgetGuards();
        $book2Response = $this->withHeader('Authorization', "Bearer {$patient2Token}")
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'patient_id' => $patient2->id,
                'service_id' => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time' => '15:00',
                'end_time' => '15:30',
                'payment_method' => 'cash',
            ]);

        // Booking 2 succeeds because the expired appointment was cancelled and the slot was freed!
        $book2Response->assertCreated();

        // Check that patient 1 appointment was marked as rejected with proper reason
        $appointment->refresh();
        $this->assertEquals('rejected', $appointment->status);
        $this->assertStringContainsString('10 ساعات', $appointment->rejection_reason);
    }

    /**
     * 13. Test: Auto-detect free follow-up appointment within window.
     */
    public function test_followup_free_appointment_confirmed_without_payment(): void
    {
        // 1. Setup follow-up policy: 14 days window, 0 fee
        ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            [
                'followup_window_days' => 14,
                'followup_fee' => 0.00,
                'requires_approval' => false,
            ]
        );

        // 2. Patient had a completed visit 5 days ago
        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->subDays(5)->format('Y-m-d'),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'completed',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'paid_amount' => 350.00,
        ]);

        $token = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        // 3. Patient books follow-up appointment
        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'patient_id' => $this->patient->id,
                'service_id' => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time' => '10:00',
                'end_time' => '10:30',
                'payment_method' => 'online_paymob',
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('payment.required', false)
            ->assertJsonPath('payment.method', 'free_followup')
            ->assertJsonPath('payment.is_followup', true);

        $appointmentId = $response->json('data.id');
        $appointment = Appointment::find($appointmentId);

        $this->assertEquals('confirmed', $appointment->status);
        $this->assertEquals('paid', $appointment->payment_status);
        $this->assertEquals('free_followup', $appointment->payment_method);
        $this->assertTrue((bool) $appointment->is_followup);
        $this->assertEquals(0.00, (float) $appointment->paid_amount);
    }

    /**
     * 14. Test: Deposit / Partial Online Payment (20% online deposit, 80% clinic cash remainder).
     */
    public function test_deposit_online_payment_workflow(): void
    {
        // 1. Enable online payments feature & configure active gateway
        ClinicFeature::firstOrCreate([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->onlinePaymentFeature->id,
        ], ['is_active' => true, 'price' => 0.00]);

        $gatewayConfig = ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'gateway_name' => 'paymob',
            'api_key' => 'test_api_key_dep',
            'integration_id_card' => '2001',
            'integration_id_wallet' => '2002',
            'iframe_id' => '3001',
            'hmac_secret' => 'test_hmac_deposit_123',
            'currency' => 'EGP',
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox',
                'sandbox_api_key' => 'test_api_key_dep',
                'sandbox_integration_id_card' => '2001',
                'sandbox_integration_id_wallet' => '2002',
                'sandbox_iframe_id' => '3001',
                'sandbox_hmac_secret' => 'test_hmac_deposit_123',
            ],
        ]);
        $this->markSandboxGatewayVerified($gatewayConfig, 1107);

        // 2. Configure 20% deposit policy
        ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            [
                'requires_approval' => false,
                'deposit_type' => 'percentage',
                'deposit_amount' => 20.00, // 20%
            ]
        );

        // Mock Paymob HTTP endpoints
        Http::fake(fn ($request) => str_ends_with($request->url(), '/v1/intention/')
            ? Http::response($this->intentionResponse($request['payment_methods'][0], 765400100), 201)
            : Http::response([], 404));

        $token = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        // 3. Book appointment (Service is 350.00 -> 20% is 70.00)
        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'patient_id' => $this->patient->id,
                'service_id' => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time' => '12:00',
                'end_time' => '12:30',
                'payment_method' => 'card',
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('payment.required', true)
            ->assertJsonPath('payment.amount', 70)
            ->assertJsonPath('payment.deposit_amount', 70)
            ->assertJsonPath('payment.remaining_amount', 280);

        $appointmentId = $response->json('data.id');
        $appointment = Appointment::find($appointmentId);

        $this->assertEquals(70.00, (float) $appointment->deposit_amount);
        $this->assertEquals(280.00, (float) $appointment->remaining_amount);

        // 4. Simulate Paymob Webhook confirming 70.00 deposit
        $data = [
            'amount_cents' => 7000,
            'created_at' => now()->toIso8601String(),
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => 998877,
            'integration_id' => 2001,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => 765400100],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '2345',
            'source_data_sub_type' => 'MasterCard',
            'source_data_type' => 'card',
            'success' => 'true',
        ];

        $hmacString = $data['amount_cents'].$data['created_at'].$data['currency'].$data['error_occured'].$data['has_parent_transaction'].$data['id'].$data['integration_id'].$data['is_3d_secure'].$data['is_auth'].$data['is_capture'].$data['is_refunded'].$data['is_standalone_payment'].$data['is_voided'].$data['order']['id'].$data['owner'].$data['pending'].$data['source_data_pan'].$data['source_data_sub_type'].$data['source_data_type'].$data['success'];
        $hmac = hash_hmac('sha512', $hmacString, 'test_hmac_deposit_123');

        $webhookResponse = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}/{$this->doctor->id}?hmac={$hmac}", [
            'obj' => $data,
            'hmac' => $hmac,
        ]);

        $webhookResponse->assertOk();

        // 5. Appointment status is confirmed and payment_status is partial_paid
        $appointment->refresh();
        $this->assertEquals('confirmed', $appointment->status);
        $this->assertEquals('partial_paid', $appointment->payment_status);
        $this->assertEquals(70.00, (float) $appointment->paid_amount);
        $this->assertEquals(280.00, (float) $appointment->remaining_amount);
    }

    /**
     * 15. Test: Cash cancellation keeps the paid state until cash is actually returned.
     */
    public function test_cash_appointment_cancellation_keeps_refund_pending_until_cash_is_returned(): void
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
            'status' => 'confirmed',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'paid_amount' => 350.00,
        ]);

        $token = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/cancel", [
                'reason' => 'ظرف طارئ للمريض',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $appointment->refresh();
        $this->assertEquals('cancelled', $appointment->status);
        $this->assertEquals('paid', $appointment->payment_status);
        $response->assertJsonPath('message', 'تم إلغاء الموعد بنجاح. تم إلغاء الموعد، ويجب رد المبلغ نقداً من استقبال العيادة.');
    }

    /**
     * 16. Test: Online paid appointment cancellation triggers direct Paymob refund to patient card.
     */
    public function test_online_cancellation_refunds_directly_to_card_via_gateway(): void
    {
        ClinicFeature::firstOrCreate([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->onlinePaymentFeature->id,
        ], ['is_active' => true, 'price' => 0.00]);

        $gatewayConfig = ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'gateway_name' => 'paymob',
            'api_key' => 'test_api_key_cancel',
            'integration_id_card' => '2001',
            'integration_id_wallet' => '2002',
            'iframe_id' => '3001',
            'hmac_secret' => 'mock_hmac_secret',
            'currency' => 'EGP',
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox',
                'sandbox_api_key' => 'test_api_key_cancel',
                'sandbox_integration_id_card' => '2001',
                'sandbox_integration_id_wallet' => '2002',
                'sandbox_iframe_id' => '3001',
                'sandbox_hmac_secret' => 'mock_hmac_secret',
            ],
        ]);
        $this->markSandboxGatewayVerified($gatewayConfig, 1108);

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'status' => 'confirmed',
            'payment_method' => 'online_paymob',
            'payment_status' => 'paid',
            'paid_amount' => 350.00,
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 350.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'transaction_id' => 'TXN-CANCEL-123',
            'status' => 'paid',
        ]);
        $this->bindPaymentToDoctorGateway($payment, $gatewayConfig);
        $gatewayConfig->update(['is_active' => false]);
        $this->assertFalse($gatewayConfig->fresh()->isSandboxVerified());
        $this->assertTrue($gatewayConfig->fresh()->hasVerifiedSandboxCredentials());

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'auth_ref_token'], 200),
            'https://accept.paymob.com/api/acceptance/void_refund/refund' => fn ($request) => Http::response(
                \Tests\Support\PaymobRefundFixture::succeeded($request->data(), 'REF-999'), 200
            ),
        ]);

        $token = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/cancel", [
                'reason' => 'ظرف طارئ للمريض',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $appointment->refresh();
        $this->assertEquals('cancelled', $appointment->status);
        $this->assertEquals('refunded', $appointment->payment_status);

        $payment->refresh();
        $this->assertEquals('refunded', $payment->status);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/api/auth/tokens')
            && ($request['api_key'] ?? null) === 'test_api_key_cancel');
    }

    /**
     * 17. Test: Staff can refund appointment payment via gateway.
     */
    public function test_staff_can_refund_appointment_via_gateway(): void
    {
        $managePerm = Permission::firstOrCreate(
            ['key' => 'confirm_appointments'],
            ['name' => 'تأكيد وإدارة الحجوزات', 'is_active' => true]
        );

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سكرتيرة الاستقبال',
            'is_default' => false,
        ]);
        $role->permissions()->attach($managePerm->id);

        $secretary = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'name' => 'منى أحمد',
            'phone' => '01012348888',
            'password' => bcrypt('secret'),
            'staff_type' => 'secretary',
            'is_active' => true,
        ]);

        ClinicFeature::firstOrCreate([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->onlinePaymentFeature->id,
        ], ['is_active' => true, 'price' => 0.00]);

        $gatewayConfig = ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'gateway_name' => 'paymob',
            'api_key' => 'test_api_key_ref',
            'integration_id_card' => '2001',
            'integration_id_wallet' => '2002',
            'iframe_id' => '3001',
            'hmac_secret' => 'mock_hmac_secret',
            'currency' => 'EGP',
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox',
                'sandbox_api_key' => 'test_api_key_ref',
                'sandbox_integration_id_card' => '2001',
                'sandbox_integration_id_wallet' => '2002',
                'sandbox_iframe_id' => '3001',
                'sandbox_hmac_secret' => 'mock_hmac_secret',
            ],
        ]);
        $this->markSandboxGatewayVerified($gatewayConfig, 1109);

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
            'payment_method' => 'online_paymob',
            'payment_status' => 'paid',
            'paid_amount' => 350.00,
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 350.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'transaction_id' => 'TXN-999000',
            'status' => 'paid',
        ]);
        $this->bindPaymentToDoctorGateway($payment, $gatewayConfig);

        // Mock Paymob refund endpoints
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'auth_ref_token'], 200),
            'https://accept.paymob.com/api/acceptance/void_refund/refund' => fn ($request) => Http::response(
                \Tests\Support\PaymobRefundFixture::succeeded($request->data(), 'REF-12345'), 200
            ),
        ]);

        $token = $secretary->createToken('staff-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/refund", [
                'refund_type' => 'gateway',
                'reason' => 'طلب استرداد إلى الحساب البنكي',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.refund_type', 'gateway')
            ->assertJsonPath('data.refunded_amount', 350);

        $appointment->refresh();
        $this->assertEquals('refunded', $appointment->payment_status);
        $this->assertEquals('cancelled', $appointment->status);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/api/auth/tokens')
            && ($request['api_key'] ?? null) === 'test_api_key_ref');
    }

    /**
     * 18. Test: Rescheduling paid appointment preserves payment status and handles price difference.
     */
    public function test_rescheduling_paid_appointment_preserves_payment_and_handles_difference(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'confirmed',
            'payment_method' => 'online_paymob',
            'payment_status' => 'paid',
            'paid_amount' => 350.00,
        ]);

        // Higher price service (500.00)
        $expensiveService = Service::create([
            'clinic_id' => $this->clinic->id,
            'title' => 'جلسة علاجية مكثفة',
            'price' => 500.00,
            'is_active' => true,
        ]);

        Schedule::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => strtolower(now()->addDay()->format('l')),
            'start_time' => '08:00:00',
            'end_time' => '22:00:00',
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        $token = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/reschedule", [
                'appointment_date' => now()->addDay()->format('Y-m-d'),
                'start_time' => '12:00',
                'end_time' => '12:30',
                'service_id' => $expensiveService->id,
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $appointment->refresh();
        $this->assertEquals('rescheduled', $appointment->status);
        $this->assertEquals('partial_paid', $appointment->payment_status);
        $this->assertEquals(350.00, (float) $appointment->paid_amount);
        $this->assertEquals(150.00, (float) $appointment->remaining_amount);
    }

    private function scheduleDoctorTomorrow(): void
    {
        Schedule::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => strtolower(now()->addDay()->format('l')),
            'start_time' => '08:00:00',
            'end_time' => '22:00:00',
            'slot_duration' => 30,
            'is_active' => true,
        ]);
    }

    public function test_card_booking_with_a_deposit_charges_only_the_deposit_and_owes_the_rest(): void
    {
        ClinicFeature::firstOrCreate([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->onlinePaymentFeature->id,
        ], ['is_active' => true, 'price' => 0.00]);
        $gatewayConfig = ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'gateway_name' => 'paymob',
            'api_key' => 'test_api_key_deposit',
            'integration_id_card' => '2001',
            'iframe_id' => '3001',
            'hmac_secret' => 'test_hmac_deposit_123',
            'currency' => 'EGP',
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox',
                'sandbox_api_key' => 'test_api_key_deposit',
                'sandbox_integration_id_card' => '2001',
                'sandbox_iframe_id' => '3001',
                'sandbox_hmac_secret' => 'test_hmac_deposit_123',
            ],
        ]);
        $this->markSandboxGatewayVerified($gatewayConfig, 1110);
        ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            ['deposit_type' => 'percentage', 'deposit_amount' => 50]
        );

        // Service 350: the patient booked and is now choosing how to pay.
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'pending',
            'payment_method' => \Modules\Appointment\Services\AppointmentService::PAYMENT_METHOD_NOT_CHOSEN,
            'payment_status' => 'pending',
            'paid_amount' => 0,
            'payment_deadline_at' => now()->addHour(),
        ]);

        $intentionAmounts = [];
        Http::fake(function ($request) use (&$intentionAmounts) {
            if (str_ends_with($request->url(), '/v1/intention/')) {
                $intentionAmounts[] = (int) $request['amount'];

                return Http::response($this->intentionResponse($request['payment_methods'][0], 765400300 + count($intentionAmounts)), 201);
            }

            return Http::response([], 404);
        });
        $token = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        // The payment page tells the patient about the deposit.
        $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->get("/mobile/booking/payment?appointment_id={$appointment->id}")
            ->assertOk()
            ->assertSee('id="deposit-note"', false)
            ->assertSee('عربون 175 ج.م', false);

        // 1. Choosing card: only the 175 deposit is due now.
        $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/mobile/booking/payment/confirm', [
                'appointment_id' => $appointment->id,
                'payment_method' => 'paymob_card',
            ])
            ->assertOk()
            ->assertJsonPath('total', 175);
        $appointment->refresh();
        $this->assertEquals(175.0, (float) $appointment->deposit_amount);
        $this->assertEquals(175.0, (float) $appointment->remaining_amount);

        // 2. Paymob is asked for 175, not 350.
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/pay", ['channel' => 'card'])
            ->assertOk()
            ->assertJsonPath('data.amount', 175);
        $this->assertSame([17500], $intentionAmounts);

        // 3. Paymob confirms: the booking is confirmed with 175 still owed.
        $data = [
            'amount_cents' => 17500,
            'created_at' => now()->toIso8601String(),
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => 998901,
            'integration_id' => 2001,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => 765400301],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '2345',
            'source_data_sub_type' => 'MasterCard',
            'source_data_type' => 'card',
            'success' => 'true',
        ];
        $hmacString = $data['amount_cents'].$data['created_at'].$data['currency'].$data['error_occured'].$data['has_parent_transaction'].$data['id'].$data['integration_id'].$data['is_3d_secure'].$data['is_auth'].$data['is_capture'].$data['is_refunded'].$data['is_standalone_payment'].$data['is_voided'].$data['order']['id'].$data['owner'].$data['pending'].$data['source_data_pan'].$data['source_data_sub_type'].$data['source_data_type'].$data['success'];
        $hmac = hash_hmac('sha512', $hmacString, 'test_hmac_deposit_123');
        $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}/{$this->doctor->id}?hmac={$hmac}", ['obj' => $data, 'hmac' => $hmac])
            ->assertOk();

        $appointment->refresh();
        $this->assertSame('confirmed', $appointment->status);
        $this->assertSame('partial_paid', $appointment->payment_status);
        $this->assertEquals(175.0, (float) $appointment->paid_amount);
        $this->assertEquals(175.0, (float) $appointment->remaining_amount);

        // 4. The rest can be paid from the ticket: Paymob is asked for the other 175.
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/pay", ['channel' => 'card'])
            ->assertOk()
            ->assertJsonPath('data.amount', 175);
        $this->assertSame([17500, 17500], $intentionAmounts);
    }

    public function test_moving_a_booking_keeps_its_own_time_open_and_picked(): void
    {
        $this->scheduleDoctorTomorrow();
        $tomorrow = now()->addDay()->format('Y-m-d');
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => $tomorrow,
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'confirmed',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'paid_amount' => 0,
            'remaining_amount' => 0,
        ]);

        $token = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;
        $slotAt = function (array $json, string $time): ?array {
            $all = array_merge($json['data']['morning'] ?? [], $json['data']['evening'] ?? []);

            return collect($all)->firstWhere('value', $time);
        };

        // For everyone else the time is taken.
        $plain = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/mobile/booking/slots?date={$tomorrow}&branch_id={$this->branch->id}")
            ->assertOk()->json();
        $this->assertFalse($slotAt($plain, '14:00:00')['is_available']);

        // While this patient moves the booking, its own time stays open.
        $moving = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/mobile/booking/slots?date={$tomorrow}&branch_id={$this->branch->id}&reschedule_id={$appointment->id}")
            ->assertOk()->json();
        $this->assertTrue($slotAt($moving, '14:00:00')['is_available']);

        // The booking page starts on that time.
        $html = $this->withHeader('Authorization', "Bearer {$token}")
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->get("/mobile/booking?reschedule_id={$appointment->id}")
            ->assertOk()
            ->assertSee('data-reschedule-time="14:00:00"', false)
            ->getContent();
        $this->assertSame(1, preg_match('/<button[^>]*data-slot-id="14:00:00"[^>]*>/s', $html, $button));
        $this->assertStringNotContainsString('disabled', $button[0]);
        $this->assertStringContainsString('from-clinic-primary', $button[0]);

        // Keeping the same day and time is accepted.
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/reschedule", [
                'appointment_date' => $tomorrow,
                'start_time' => '14:00',
                'end_time' => '14:30',
            ])
            ->assertOk();
    }

    public function test_moving_a_coupon_booking_to_another_day_does_not_ask_for_the_discount_back(): void
    {
        // Service 350, coupon 40 off, patient paid 310.
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'confirmed',
            'payment_method' => 'online_paymob',
            'payment_status' => 'paid',
            'paid_amount' => 310.00,
            'remaining_amount' => 0,
        ]);
        $appointment->forceFill(['coupon_discount' => 40.00])->save();
        $this->scheduleDoctorTomorrow();

        $token = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/reschedule", [
                'appointment_date' => now()->addDay()->format('Y-m-d'),
                'start_time' => '13:00',
                'end_time' => '13:30',
            ])
            ->assertOk()
            ->assertJsonPath('financial_summary.remaining_amount', 0)
            ->assertJsonPath('financial_summary.refund_due', 0);

        $appointment->refresh();
        $this->assertSame('paid', $appointment->payment_status);
        $this->assertEquals(310.00, (float) $appointment->paid_amount);
        $this->assertEquals(0.0, (float) $appointment->remaining_amount);
    }

    public function test_moving_a_paid_booking_to_a_pricier_service_charges_only_the_difference_and_cancel_refunds_both(): void
    {
        ClinicFeature::firstOrCreate([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->onlinePaymentFeature->id,
        ], ['is_active' => true, 'price' => 0.00]);

        $gatewayConfig = ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'gateway_name' => 'paymob',
            'api_key' => 'test_api_key_balance',
            'integration_id_card' => '2001',
            'iframe_id' => '3001',
            'hmac_secret' => 'test_hmac_balance_123',
            'currency' => 'EGP',
            'is_active' => true,
            'extra_settings' => [
                'mode' => 'sandbox',
                'sandbox_api_key' => 'test_api_key_balance',
                'sandbox_integration_id_card' => '2001',
                'sandbox_iframe_id' => '3001',
                'sandbox_hmac_secret' => 'test_hmac_balance_123',
            ],
        ]);
        $gatewayConfig = $this->markSandboxGatewayVerified($gatewayConfig, 1109);

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'confirmed',
            'payment_method' => 'online_paymob',
            'payment_status' => 'paid',
            'paid_amount' => 350.00,
            'remaining_amount' => 0,
        ]);
        $original = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 350.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'transaction_id' => 'TXN-ORIGINAL-350',
            'status' => 'paid',
        ]);
        $this->bindPaymentToDoctorGateway($original, $gatewayConfig);

        $pricier = Service::create([
            'clinic_id' => $this->clinic->id,
            'title' => 'جلسة ليزر',
            'price' => 500.00,
            'is_active' => true,
        ]);
        $this->scheduleDoctorTomorrow();

        $intentionAmounts = [];
        $refundAmounts = [];
        Http::fake(function ($request) use (&$intentionAmounts, &$refundAmounts) {
            if (str_ends_with($request->url(), '/v1/intention/')) {
                $intentionAmounts[] = (int) $request['amount'];

                return Http::response($this->intentionResponse($request['payment_methods'][0], 765400200), 201);
            }
            if (str_ends_with($request->url(), '/api/auth/tokens')) {
                return Http::response(['token' => 'auth_ref_token'], 200);
            }
            if (str_ends_with($request->url(), '/void_refund/refund')) {
                $refundAmounts[] = (int) $request['amount_cents'];

                return Http::response(\Tests\Support\PaymobRefundFixture::succeeded($request->data(), 'REF-'.count($refundAmounts)), 200);
            }

            return Http::response([], 404);
        });

        $token = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        // 1. Move to the 500 service: 150 is owed.
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/reschedule", [
                'appointment_date' => now()->addDay()->format('Y-m-d'),
                'start_time' => '12:00',
                'end_time' => '12:30',
                'service_id' => $pricier->id,
            ])
            ->assertOk()
            ->assertJsonPath('financial_summary.remaining_amount', 150);

        // 2. Paying asks Paymob for the 150 difference, not the full 500.
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/pay", ['channel' => 'card'])
            ->assertOk()
            ->assertJsonPath('data.amount', 150);
        $this->assertSame([15000], $intentionAmounts);

        // 3. Paymob confirms the 150: the booking is fully paid at 500.
        $data = [
            'amount_cents' => 15000,
            'created_at' => now()->toIso8601String(),
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => 998878,
            'integration_id' => 2001,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => 765400200],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '2345',
            'source_data_sub_type' => 'MasterCard',
            'source_data_type' => 'card',
            'success' => 'true',
        ];
        $hmacString = $data['amount_cents'].$data['created_at'].$data['currency'].$data['error_occured'].$data['has_parent_transaction'].$data['id'].$data['integration_id'].$data['is_3d_secure'].$data['is_auth'].$data['is_capture'].$data['is_refunded'].$data['is_standalone_payment'].$data['is_voided'].$data['order']['id'].$data['owner'].$data['pending'].$data['source_data_pan'].$data['source_data_sub_type'].$data['source_data_type'].$data['success'];
        $hmac = hash_hmac('sha512', $hmacString, 'test_hmac_balance_123');
        $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}/{$this->doctor->id}?hmac={$hmac}", ['obj' => $data, 'hmac' => $hmac])
            ->assertOk();

        $appointment->refresh();
        $this->assertSame('paid', $appointment->payment_status);
        $this->assertEquals(500.00, (float) $appointment->paid_amount);
        $this->assertEquals(0.0, (float) $appointment->remaining_amount);

        // 4. Cancelling refunds both payments: 150 and the original 350.
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/cancel", ['reason' => 'ظرف طارئ'])
            ->assertOk();

        sort($refundAmounts);
        $this->assertSame([15000, 35000], $refundAmounts);
        $this->assertSame('refunded', $appointment->fresh()->payment_status);
        $this->assertSame(2, Payment::where('appointment_id', $appointment->id)->where('status', 'refunded')->count());
    }

    /**
     * 18.b Test: Rescheduling to a different branch with branch-specific service price and cash difference.
     */
    public function test_rescheduling_to_different_branch_with_branch_service_pricing(): void
    {
        // Second branch for same clinic
        $branch2 = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع المعادي',
            'phone' => '01000000099',
            'address' => 'شارع 9 المعادي',
            'is_active' => true,
        ]);

        // Branch 2 schedule for doctor
        Schedule::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $branch2->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => strtolower(now()->addDay()->format('l')),
            'start_time' => '08:00:00',
            'end_time' => '22:00:00',
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        // Branch 2 specific service with different price (e.g. 200 instead of 350)
        $branch2Service = Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $branch2->id,
            'title' => 'كشف استشاري فرع المعادي',
            'price' => 200.00,
            'is_active' => true,
        ]);

        // Existing paid cash appointment in branch 1 (350 EGP)
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'paid_amount' => 350.00,
            'remaining_amount' => 0.00,
        ]);

        $token = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        // Reschedule to branch 2 with branch 2 service (price 200) -> 150 EGP refund due in cash
        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/appointments/{$appointment->id}/reschedule", [
                'branch_id' => $branch2->id,
                'service_id' => $branch2Service->id,
                'appointment_date' => now()->addDay()->format('Y-m-d'),
                'start_time' => '14:00',
                'end_time' => '14:30',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('financial_summary.refund_due', 150)
            ->assertJsonPath('financial_summary.refund_type', 'cash');

        $appointment->refresh();
        $this->assertEquals($branch2->id, $appointment->branch_id);
        $this->assertEquals($branch2Service->id, $appointment->service_id);
        $this->assertEquals('rescheduled', $appointment->status);
        $this->assertEquals('paid', $appointment->payment_status);
        $this->assertEquals(200.00, (float) $appointment->paid_amount);
        $this->assertEquals(0.00, (float) $appointment->remaining_amount);
        $this->assertStringContainsString('مستحق استرداد نقدي للمريض: 150 ج.م', $appointment->notes);
    }

    /**
     * 19. Test: Payment deadline reminder notification command.
     */
    public function test_payment_deadline_reminder_command(): void
    {
        // Create pending payment appointment expiring in 1.5 hours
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
            'paid_amount' => 350.00,
            'payment_deadline_at' => now()->addMinutes(90),
        ]);

        $this->assertNull($appointment->payment_reminder_sent_at);

        $this->artisan('appointments:send-payment-reminders')
            ->assertSuccessful();

        $appointment->refresh();
        $this->assertNotNull($appointment->payment_reminder_sent_at);
    }

    /**
     * 21. Test: Patient with 3 repeated unpaid expired appointments is flagged for clinic approval.
     */
    public function test_repeated_unpaid_cancellations_flags_patient_for_approval(): void
    {
        $appointment = $this->bookAfterThreePaymentTimeouts(false);

        $this->assertEquals('pending', $appointment->status);
        $this->assertStringContainsString('تنبيه نظام', $appointment->notes);
    }

    /**
     * 21b. Bookings where the gateway declined the patient's card do not count as unpaid strikes.
     */
    public function test_declined_card_attempts_do_not_count_as_unpaid_strikes(): void
    {
        $appointment = $this->bookAfterThreePaymentTimeouts(true);

        $this->assertEquals('confirmed', $appointment->status);
        $this->assertStringNotContainsString('تنبيه نظام', (string) $appointment->notes);
    }

    private function bookAfterThreePaymentTimeouts(bool $cardWasDeclined): Appointment
    {
        // 1. Create 3 past appointments cancelled due to payment timeout
        for ($i = 0; $i < 3; $i++) {
            $expired = Appointment::create([
                'clinic_id' => $this->clinic->id,
                'branch_id' => $this->branch->id,
                'patient_id' => $this->patient->id,
                'clinic_staff_id' => $this->doctor->id,
                'service_id' => $this->service->id,
                'appointment_date' => now()->subDays($i + 1)->format('Y-m-d'),
                'start_time' => '10:00:00',
                'end_time' => '10:30:00',
                'status' => 'rejected',
                'payment_method' => 'online_paymob',
                'payment_status' => 'unpaid',
                'rejection_reason' => 'تم إلغاء الحجز لتجاوز مهلة السداد المحددة دون إتمام عملية الدفع.',
                'created_at' => now()->subDays($i + 1),
            ]);
            if ($cardWasDeclined) {
                Payment::create([
                    'clinic_id' => $this->clinic->id,
                    'appointment_id' => $expired->id,
                    'patient_id' => $this->patient->id,
                    'amount' => 350.00,
                    'currency' => 'EGP',
                    'payment_method' => 'card',
                    'gateway_name' => 'paymob',
                    'status' => 'failed',
                ]);
            }
        }

        // Clinic does not ordinarily require approval
        ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            ['requires_approval' => false]
        );

        $token = $this->patient->createToken('patient-token', ['clinic_id:'.$this->clinic->id])->plainTextToken;

        // 2. Patient attempts 4th booking
        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'patient_id' => $this->patient->id,
                'service_id' => $this->service->id,
                'appointment_date' => now()->format('Y-m-d'),
                'start_time' => '16:00',
                'end_time' => '16:30',
                'payment_method' => 'cash',
            ]);

        $response->assertCreated()->assertJsonPath('success', true);
        if (! $cardWasDeclined) {
            $response->assertJsonPath('payment.pending_approval', true);
        }

        return Appointment::findOrFail($response->json('data.id'));
    }

    private function adminPaymobForm(array $overrides = []): array
    {
        return array_merge([
            'gateway_name' => 'paymob',
            'clinic_staff_id' => $this->doctor->id,
            'mode' => 'sandbox_test',
            'is_active' => 0,
            'sandbox_api_key' => 'sandbox_api_key_admin_flow',
            'sandbox_secret_key' => 'egy_sk_test_adminflow123',
            'sandbox_public_key' => 'egy_pk_test_adminflow123',
            'sandbox_hmac_secret' => 'sandbox_hmac_admin_flow',
            'sandbox_integration_id_card' => '700001',
            'sandbox_integration_id_wallet' => '700002',
            'sandbox_integration_id_cash' => '700003',
        ], $overrides);
    }

    private function enableOnlinePayments(): User
    {
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $this->onlinePaymentFeature->id],
            ['is_enabled' => true, 'price' => 400.00]
        );

        return User::factory()->rootAdmin()->create();
    }

    public function test_admin_activation_request_before_testing_saves_keys_and_keeps_gateway_off(): void
    {
        $admin = $this->enableOnlinePayments();

        $this->actingAs($admin)
            ->from(route('admin.clinics.show', $this->clinic))
            ->post(route('admin.clinics.payment-gateway.update', $this->clinic), $this->adminPaymobForm(['is_active' => 1]))
            ->assertRedirect(route('admin.clinics.show', ['clinic' => $this->clinic, 'doctor_id' => $this->doctor->id]).'#payment-gateway')
            ->assertSessionHasNoErrors();

        $gateway = ClinicPaymentGateway::where('clinic_id', $this->clinic->id)
            ->where('clinic_staff_id', $this->doctor->id)
            ->firstOrFail();
        $this->assertFalse($gateway->is_active, 'An untested account must never go live.');
        $this->assertSame('egy_sk_test_adminflow123', $gateway->extra_settings['sandbox_secret_key'], 'Typed keys must not be lost.');
        $this->assertNull($gateway->test_verified_at);
    }

    public function test_admin_rejects_malformed_paymob_keys_and_ids_with_field_errors(): void
    {
        $admin = $this->enableOnlinePayments();

        $this->actingAs($admin)
            ->from(route('admin.clinics.show', $this->clinic))
            ->post(route('admin.clinics.payment-gateway.update', $this->clinic), $this->adminPaymobForm([
                'sandbox_secret_key' => 'egy_pk_test_swapped',
                'sandbox_public_key' => 'egy_pk_test_ok with space',
                'sandbox_integration_id_card' => 'card-12',
            ]))
            ->assertSessionHasErrors(['sandbox_secret_key', 'sandbox_public_key', 'sandbox_integration_id_card']);

        $this->assertSame(0, ClinicPaymentGateway::where('clinic_id', $this->clinic->id)->count());
    }

    public function test_admin_can_remove_a_channel_by_clearing_its_integration_id(): void
    {
        $admin = $this->enableOnlinePayments();
        $this->actingAs($admin)->post(route('admin.clinics.payment-gateway.update', $this->clinic), $this->adminPaymobForm());

        // The form re-submits the shown IDs; secrets are left blank (they keep their saved value).
        $this->actingAs($admin)->post(route('admin.clinics.payment-gateway.update', $this->clinic), $this->adminPaymobForm([
            'sandbox_api_key' => '',
            'sandbox_secret_key' => '',
            'sandbox_public_key' => '',
            'sandbox_hmac_secret' => '',
            'sandbox_integration_id_cash' => '',
        ]))->assertSessionHasNoErrors();

        $settings = ClinicPaymentGateway::where('clinic_id', $this->clinic->id)->firstOrFail()->extra_settings;
        $this->assertArrayNotHasKey('sandbox_integration_id_cash', $settings);
        $this->assertSame('700001', $settings['sandbox_integration_id_card']);
        $this->assertSame('egy_sk_test_adminflow123', $settings['sandbox_secret_key']);
        $this->assertSame('sandbox_hmac_admin_flow', $settings['sandbox_hmac_secret']);
    }

    public function test_connection_test_verifies_working_channels_when_one_channel_is_unavailable(): void
    {
        $admin = $this->enableOnlinePayments();
        $this->actingAs($admin)->post(route('admin.clinics.payment-gateway.update', $this->clinic), $this->adminPaymobForm());

        Http::fake(function ($request) {
            $integrationId = (int) $request['payment_methods'][0];

            return $integrationId === 700003
                ? Http::response(['detail' => 'integration is not available'], 404)
                : Http::response($this->intentionResponse($integrationId, 880000 + $integrationId), 201);
        });

        $this->postJson(route('admin.clinics.payment-gateway.test', $this->clinic), [
            'gateway_name' => 'paymob',
            'clinic_staff_id' => $this->doctor->id,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('verified_channels', ['card', 'wallet'])
            ->assertJsonPath('failed_channels', ['cash'])
            ->assertJsonMissingPath('merchant_ref');

        $gateway = ClinicPaymentGateway::where('clinic_id', $this->clinic->id)->firstOrFail();
        $this->assertSame(['card', 'wallet'], $gateway->extra_settings['verified_methods'], 'A failed channel must stay unusable.');

        $this->post(route('admin.clinics.payment-gateway.update', $this->clinic), $this->adminPaymobForm([
            'is_active' => 1,
            'sandbox_api_key' => '',
            'sandbox_secret_key' => '',
            'sandbox_public_key' => '',
            'sandbox_hmac_secret' => '',
        ]))->assertSessionHasNoErrors();

        $gateway->refresh();
        $this->assertTrue($gateway->is_active);
        $this->assertFalse($gateway->isMethodVerified('cash'));
    }

    public function test_resaving_a_live_verified_account_after_the_test_window_keeps_it_on(): void
    {
        $admin = $this->enableOnlinePayments();
        $this->actingAs($admin)->post(route('admin.clinics.payment-gateway.update', $this->clinic), $this->adminPaymobForm());
        Http::fake(fn ($request) => Http::response($this->intentionResponse((int) $request['payment_methods'][0], 990001), 201));
        $this->postJson(route('admin.clinics.payment-gateway.test', $this->clinic), [
            'gateway_name' => 'paymob',
            'clinic_staff_id' => $this->doctor->id,
        ])->assertOk();
        $unchangedSecrets = ['sandbox_api_key' => '', 'sandbox_secret_key' => '', 'sandbox_public_key' => '', 'sandbox_hmac_secret' => ''];
        $this->post(route('admin.clinics.payment-gateway.update', $this->clinic), $this->adminPaymobForm(['is_active' => 1] + $unchangedSecrets));
        $gateway = ClinicPaymentGateway::where('clinic_id', $this->clinic->id)->firstOrFail();
        $this->assertTrue($gateway->is_active);

        $this->travel(2)->hours();
        $this->post(route('admin.clinics.payment-gateway.update', $this->clinic), $this->adminPaymobForm(['is_active' => 1] + $unchangedSecrets))
            ->assertSessionHasNoErrors();
        $this->assertTrue($gateway->fresh()->is_active, 'Saving the page again must not switch off a working account.');

        // New keys always need a fresh test before they can go live.
        $this->post(route('admin.clinics.payment-gateway.update', $this->clinic), $this->adminPaymobForm([
            'is_active' => 1,
            'sandbox_secret_key' => 'egy_sk_test_rotated999',
        ]));
        $this->assertFalse($gateway->fresh()->is_active);
    }
}
