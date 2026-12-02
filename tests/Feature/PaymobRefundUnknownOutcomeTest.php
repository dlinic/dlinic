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
use App\Models\PaymentRefundAttempt;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Modules\Appointment\Services\AppointmentService;
use Modules\Payment\Services\PaymentStateMachine;
use Modules\Payment\Services\PaymobRefundService;
use Tests\TestCase;

class PaymobRefundUnknownOutcomeTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    private Branch $branch;

    private ClinicStaff $doctor;

    private Patient $patient;

    private Service $service;

    private ClinicPaymentGateway $gateway;

    private string $hmacSecret = 'test_paymob_hmac_secret_12345';

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::create([
            'name' => 'عيادة الاختبار المالي',
            'doctor_name' => 'د. أحمد سمير',
            'doctor_phone' => '01099887766',
            'primary_color' => '#0284c7',
            'slug' => 'refund-resilience-clinic',
            'status' => 'active',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '01099887767',
            'address' => 'القاهرة',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'clinic_id' => $this->clinic->id,
            'title' => 'كشف باطنة',
            'price' => 400.00,
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'محمود حسن',
            'phone' => '01011223344',
            'password' => bcrypt('password123'),
        ]);

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب',
            'is_default' => true,
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'role_id' => $role->id,
            'name' => 'د. أحمد سمير',
            'email' => 'dr_ahmed_refund@example.com',
            'phone' => '01099887766',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->gateway = ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $this->doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'currency' => 'EGP',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'test_sandbox_api_key_999',
                'sandbox_secret_key' => 'egy_sk_test_999',
                'sandbox_public_key' => 'egy_pk_test_999',
                'sandbox_hmac_secret' => $this->hmacSecret,
                'sandbox_integration_id_card' => '551100',
                'sandbox_integration_id_wallet' => '551101',
                'sandbox_iframe_id' => '551199',
                'verified_methods' => ['card', 'wallet'],
            ],
        ]);

        $this->gateway->refresh();
        $credentialFingerprint = $this->gateway->currentCredentialFingerprint();
        $this->gateway->forceFill([
            'test_verified_at' => now(),
            'verified_credential_fingerprint' => $credentialFingerprint,
            'verified_merchant_fingerprint' => hash_hmac(
                'sha256',
                'paymob-merchant-profile:990011',
                (string) config('app.key')
            ),
        ])->save();
        $this->gateway->refresh();
    }

    private function createPaidAppointmentAndPayment(string $txId = 'TXN-ORIG-1001', string $orderId = 'ORD-ORIG-1001'): array
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => Carbon::today()->addDay()->toDateString(),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'payment_method' => 'card',
            'paid_amount' => 400.00,
            'remaining_amount' => 0.00,
        ]);

        /** @var \Modules\Payment\Gateways\PaymobGateway $paymobGateway */
        $paymobGateway = app(\Modules\Payment\Services\PaymentManager::class)->forDoctor($this->doctor, 'paymob');
        $checkoutFingerprint = $paymobGateway->doctorCheckoutFingerprint('card', requireEnabled: false);

        $payment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'amount' => 400.00,
            'currency' => 'EGP',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'paymob_order_id' => $orderId,
            'transaction_id' => $txId,
            'status' => 'paid',
            'paid_at' => now(),
            'gateway_response' => [
                'integration_id' => '551100',
                'doctor_checkout_fingerprint' => $checkoutFingerprint,
            ],
        ]);

        $payment->forceFill([
            'doctor_gateway_id' => $this->gateway->id,
            'credential_generation' => $this->gateway->currentCredentialFingerprint(),
            'attempt_integration_id' => '551100',
        ])->save();

        return [$appointment, $payment];
    }

    public function test_refund_persists_attempt_before_calling_paymob_and_stores_provider_reference(): void
    {
        [$appointment, $payment] = $this->createPaidAppointmentAndPayment();

        $observedDuringHttpCall = [];

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'auth_tok_1'], 200),
            'https://accept.paymob.com/api/acceptance/void_refund/refund' => function () use ($payment, &$observedDuringHttpCall) {
                $freshPayment = Payment::withoutGlobalScopes()->whereKey($payment->id)->first();
                $attempt = PaymentRefundAttempt::withoutGlobalScopes()->where('payment_id', $payment->id)->first();

                $observedDuringHttpCall = [
                    'payment_status' => $freshPayment?->status,
                    'attempt_status' => $attempt?->status,
                    'original_tx_id' => $attempt?->original_transaction_id,
                ];

                return Http::response(\Tests\Support\PaymobRefundFixture::succeeded([
                    'transaction_id' => $payment->transaction_id, 'amount_cents' => 40000,
                ], 'REFUND-TXN-8801'), 200);
            },
        ]);

        $response = $this->withSession([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ])->actingAs($this->doctor, 'staff')
            ->postJson(route('mobile.doctor-admin.payments.refund', $payment->id), [
                'refund_reason' => 'طلب المريض إلغاء الحجز',
                'refund_amount' => 400.00,
            ]);

        $this->assertSame(200, $response->getStatusCode(), $response->getContent());
        $response->assertJson([
            'success' => true,
            'data' => [
                'payment_id' => $payment->id,
                'status' => 'refunded',
                'provider_refund_id' => 'REFUND-TXN-8801',
            ],
        ]);

        // Verify attempt and refund_verifying lock were committed BEFORE the HTTP request fired.
        $this->assertSame([
            'payment_status' => PaymentStateMachine::STATUS_REFUND_VERIFYING,
            'attempt_status' => PaymentRefundAttempt::STATUS_PROCESSING,
            'original_tx_id' => 'TXN-ORIG-1001',
        ], $observedDuringHttpCall);

        $payment->refresh();
        $this->assertSame('refunded', $payment->status);
        $this->assertSame('REFUND-TXN-8801', $payment->gateway_response['last_refund_reference'] ?? null);

        $attempt = PaymentRefundAttempt::withoutGlobalScopes()->where('payment_id', $payment->id)->first();
        $this->assertNotNull($attempt);
        $this->assertSame(PaymentRefundAttempt::STATUS_SUCCEEDED, $attempt->status);
        $this->assertSame('REFUND-TXN-8801', $attempt->provider_refund_id);
        $this->assertNotNull($attempt->resolved_at);
    }

    public function test_unknown_outcome_from_connection_drop_locks_payment_in_verifying_and_blocks_duplicate_refund_calls(): void
    {
        [$appointment, $payment] = $this->createPaidAppointmentAndPayment('TXN-DROP-1002', 'ORD-DROP-1002');

        $refundCalls = 0;

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'auth_tok_2'], 200),
            'https://accept.paymob.com/api/acceptance/void_refund/refund' => function () use (&$refundCalls): void {
                $refundCalls++;
                throw new ConnectionException('cURL error 28: Operation timed out after 10000 milliseconds');
            },
        ]);

        // 1. First attempt experiences network drop after request is sent
        $first = $this->withSession([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ])->actingAs($this->doctor, 'staff')
            ->postJson(route('mobile.doctor-admin.payments.refund', $payment->id), [
                'refund_reason' => 'استرداد عند انقطاع الشبكة',
                'refund_amount' => 400.00,
            ]);

        $first->assertStatus(409)->assertJson([
            'success' => false,
            'outcome_unknown' => true,
        ]);

        $payment->refresh();
        $this->assertSame(PaymentStateMachine::STATUS_REFUND_VERIFYING, $payment->status);
        $this->assertSame(1, $refundCalls);

        $attempt = PaymentRefundAttempt::withoutGlobalScopes()->where('payment_id', $payment->id)->first();
        $this->assertNotNull($attempt);
        $this->assertSame(PaymentRefundAttempt::STATUS_VERIFYING, $attempt->status);

        // 2. Retry via DoctorAdminHub must be blocked without calling Paymob
        $retryDoctor = $this->withSession([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ])->actingAs($this->doctor, 'staff')
            ->postJson(route('mobile.doctor-admin.payments.refund', $payment->id), [
                'refund_reason' => 'محاولة إعادة إرسال',
                'refund_amount' => 400.00,
            ]);

        $retryDoctor->assertStatus(409);
        $this->assertSame(1, $refundCalls, 'Paymob must NOT be called again while refund is verifying.');

        // 3. Retry via AppointmentService::refundAppointment must also be blocked without calling Paymob
        $retryAppt = app(AppointmentService::class)->refundAppointment($appointment->id, $this->doctor, 'gateway', 'محاولة من الموعد');
        $this->assertFalse($retryAppt['success']);
        $this->assertSame(409, $retryAppt['status_code']);
        $this->assertSame(1, $refundCalls, 'AppointmentService::refundAppointment must NOT send a duplicate request.');
    }

    public function test_admin_billing_refund_handles_unknown_outcome_and_blocks_retries(): void
    {
        [$appointment, $payment] = $this->createPaidAppointmentAndPayment('TXN-ADM-1007', 'ORD-ADM-1007');

        $refundCalls = 0;

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'auth_tok_adm'], 200),
            'https://accept.paymob.com/api/acceptance/void_refund/refund' => function () use (&$refundCalls) {
                $refundCalls++;

                return Http::response(['error' => 'upstream timeout'], 504);
            },
        ]);

        $admin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);

        // 1. First admin refund attempt hits 504 -> payment locked in refund_verifying
        $first = $this->actingAs($admin, 'web')
            ->post(route('admin.patient-payments.refund', $payment->id), [
                'clinic_id' => $this->clinic->id,
                'refund_reason' => 'محاولة من لوحة الأدمن',
                'refund_amount' => 400.00,
            ]);

        $first->assertRedirect();
        $this->assertSame(1, $refundCalls);
        $this->assertSame(PaymentStateMachine::STATUS_REFUND_VERIFYING, $payment->fresh()->status);

        // 2. Second admin refund attempt must be blocked without calling Paymob
        $second = $this->actingAs($admin, 'web')
            ->post(route('admin.patient-payments.refund', $payment->id), [
                'clinic_id' => $this->clinic->id,
                'refund_reason' => 'محاولة إعادة إرسال من لوحة الأدمن',
                'refund_amount' => 400.00,
            ]);

        $second->assertRedirect();
        $this->assertSame(1, $refundCalls, 'Admin refund must NOT send a duplicate request while verifying.');
        $this->assertSame(PaymentStateMachine::STATUS_REFUND_VERIFYING, $payment->fresh()->status);
    }

    public function test_definitive_gateway_4xx_rejection_restores_payment_to_paid_and_allows_retry(): void
    {
        [$appointment, $payment] = $this->createPaidAppointmentAndPayment('TXN-REJ-1003', 'ORD-REJ-1003');

        $callCount = 0;

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'auth_tok_3'], 200),
            'https://accept.paymob.com/api/acceptance/void_refund/refund' => function () use (&$callCount, $payment) {
                $callCount++;
                if ($callCount === 1) {
                    return Http::response(['success' => false, 'detail' => 'Invalid request'], 400);
                }

                return Http::response(\Tests\Support\PaymobRefundFixture::succeeded([
                    'transaction_id' => $payment->transaction_id, 'amount_cents' => 40000,
                ], 'REFUND-TXN-RETRY-OK'), 200);
            },
        ]);

        // 1. Definitive 400 rejection
        $first = $this->withSession([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ])->actingAs($this->doctor, 'staff')
            ->postJson(route('mobile.doctor-admin.payments.refund', $payment->id), [
                'refund_reason' => 'اختبار رفض نهائي',
                'refund_amount' => 400.00,
            ]);

        $first->assertStatus(422)->assertJson(['success' => false]);

        $payment->refresh();
        $this->assertSame('paid', $payment->status);

        $firstAttempt = PaymentRefundAttempt::withoutGlobalScopes()->where('payment_id', $payment->id)->first();
        $this->assertSame(PaymentRefundAttempt::STATUS_FAILED, $firstAttempt->status);

        // 2. Retry succeeds now that the prior attempt was definitively rejected
        $second = $this->withSession([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ])->actingAs($this->doctor, 'staff')
            ->postJson(route('mobile.doctor-admin.payments.refund', $payment->id), [
                'refund_reason' => 'إعادة المحاولة بعد الرفض النهائي',
                'refund_amount' => 400.00,
            ]);

        $second->assertStatus(200)->assertJson(['success' => true]);
        $payment->refresh();
        $this->assertSame('refunded', $payment->status);
        $this->assertSame(2, PaymentRefundAttempt::withoutGlobalScopes()->where('payment_id', $payment->id)->count());
    }

    public function test_reconcile_command_settles_verifying_refund_when_paymob_inquiry_confirms_refund(): void
    {
        [$appointment, $payment] = $this->createPaidAppointmentAndPayment('TXN-REC-1004', 'ORD-REC-1004');

        $dispute = PatientDispute::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'subject' => 'شكوى استرداد',
            'description' => 'طلب استرداد مبلغ الحجز',
            'status' => 'open',
        ]);

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'auth_tok_4'], 200),
            'https://accept.paymob.com/api/acceptance/void_refund/refund' => Http::response(['error' => 'gateway timeout'], 504),
            'https://accept.paymob.com/api/acceptance/transactions/TXN-REC-1004*' => Http::response([
                'id' => 'TXN-REC-1004',
                'order' => ['id' => 'ORD-REC-1004'],
                'integration_id' => 551100,
                'currency' => 'EGP',
                'amount_cents' => 40000,
                'is_refunded' => true,
                'is_voided' => false,
                'refunded_amount_cents' => 40000,
            ], 200),
        ]);

        // 1. Trigger refund -> 504 leaves it verifying
        $res = $this->withSession([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ])->actingAs($this->doctor, 'staff')
            ->postJson(route('mobile.doctor-admin.payments.refund', $payment->id), [
                'refund_reason' => 'استرداد مع 504',
                'refund_amount' => 400.00,
            ]);

        $res->assertStatus(409);
        $payment->refresh();
        $this->assertSame(PaymentStateMachine::STATUS_REFUND_VERIFYING, $payment->status);

        // 2. Run reconciliation command -> settles payment, appointment, attempt, and dispute
        $this->artisan('payments:reconcile', ['--clinic' => $this->clinic->id])
            ->assertExitCode(0);

        $payment->refresh();
        $appointment->refresh();
        $dispute->refresh();

        $this->assertSame('refunded', $payment->status);
        $this->assertEquals(400.00, (float) $payment->refunded_amount);
        $this->assertSame('refunded', $appointment->payment_status);
        $this->assertSame('cancelled', $appointment->status);
        $this->assertSame('resolved', $dispute->status);

        $attempt = PaymentRefundAttempt::withoutGlobalScopes()->where('payment_id', $payment->id)->first();
        $this->assertSame(PaymentRefundAttempt::STATUS_SUCCEEDED, $attempt->status);
    }

    public function test_reconcile_ignores_mismatched_inquiry_and_never_retries_an_unconfirmed_refund_on_a_timer(): void
    {
        [$appointment, $payment] = $this->createPaidAppointmentAndPayment('TXN-MIS-1005', 'ORD-MIS-1005');

        $attempt = PaymentRefundAttempt::create([
            'clinic_id' => $this->clinic->id,
            'payment_id' => $payment->id,
            'appointment_id' => $appointment->id,
            'gateway_name' => 'paymob',
            'original_transaction_id' => 'TXN-MIS-1005',
            'idempotency_key' => 'idem-mis-1005',
            'amount' => 400.00,
            'currency' => 'EGP',
            'reason' => 'اختبار ربط المعاملة',
            'prior_payment_status' => 'paid',
            'prior_refunded_amount' => 0.00,
            'status' => PaymentRefundAttempt::STATUS_VERIFYING,
            'doctor_gateway_id' => $this->gateway->id,
            'credential_generation' => $this->gateway->currentCredentialFingerprint(),
            'attempt_integration_id' => '551100',
            'context_type' => 'doctor_admin_refund',
            'requested_at' => now()->subMinutes(2),
        ]);
        $payment->update(['status' => PaymentStateMachine::STATUS_REFUND_VERIFYING]);

        $phase = 'mismatch';

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'auth_tok_5'], 200),
            'https://accept.paymob.com/api/acceptance/transactions/TXN-MIS-1005*' => function () use (&$phase) {
                if ($phase === 'mismatch') {
                    return Http::response([
                        'id' => 'TXN-MIS-1005',
                        'order' => ['id' => 'WRONG-ORDER-999'],
                        'integration_id' => 551100,
                        'currency' => 'EGP',
                        'is_refunded' => true,
                    ], 200);
                }

                return Http::response([
                    'id' => 'TXN-MIS-1005',
                    'order' => ['id' => 'ORD-MIS-1005'],
                    'integration_id' => 551100,
                    'currency' => 'EGP',
                    'is_refunded' => false,
                    'is_voided' => false,
                    'refunded_amount_cents' => 0,
                ], 200);
            },
        ]);

        // 1. Inquiry returns WRONG order_id -> must be skipped
        $outcome = app(PaymobRefundService::class)->reconcileAttempt($attempt, $attempt->getConnectionName(), 10);
        $this->assertSame('skipped', $outcome);
        $this->assertSame(PaymentStateMachine::STATUS_REFUND_VERIFYING, $payment->fresh()->status);

        // 2. Inquiry returns matching tx with is_refunded=false WITHIN grace window -> stays verifying
        $phase = 'unrefunded';
        $outcomeWithinGrace = app(PaymobRefundService::class)->reconcileAttempt($attempt->fresh(), $attempt->getConnectionName(), 10);
        $this->assertSame('still_verifying', $outcomeWithinGrace);
        $this->assertSame(PaymentStateMachine::STATUS_REFUND_VERIFYING, $payment->fresh()->status);

        // A delayed refund can still complete after the grace window. Balance absence is not rejection.
        $attempt->update(['requested_at' => now()->subMinutes(15)]);
        $outcomePastGrace = app(PaymobRefundService::class)->reconcileAttempt($attempt->fresh(), $attempt->getConnectionName(), 10);
        $this->assertSame('still_verifying', $outcomePastGrace);
        $this->assertSame(PaymentStateMachine::STATUS_REFUND_VERIFYING, $payment->fresh()->status);
        $this->assertSame(PaymentRefundAttempt::STATUS_VERIFYING, $attempt->fresh()->status);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('refundNotificationShapes')]
    public function test_signed_paymob_refund_webhook_settles_verifying_refund_attempt(bool $parentCallback): void
    {
        [$appointment, $payment] = $this->createPaidAppointmentAndPayment('TXN-WH-1006', 'ORD-WH-1006');

        $attempt = PaymentRefundAttempt::create([
            'clinic_id' => $this->clinic->id,
            'payment_id' => $payment->id,
            'appointment_id' => $appointment->id,
            'gateway_name' => 'paymob',
            'original_transaction_id' => 'TXN-WH-1006',
            'idempotency_key' => 'idem-wh-1006',
            'amount' => 400.00,
            'currency' => 'EGP',
            'reason' => 'تسوية عبر Webhook',
            'prior_payment_status' => 'paid',
            'prior_refunded_amount' => 0.00,
            'status' => PaymentRefundAttempt::STATUS_VERIFYING,
            'doctor_gateway_id' => $this->gateway->id,
            'credential_generation' => $this->gateway->currentCredentialFingerprint(),
            'attempt_integration_id' => '551100',
            'context_type' => 'doctor_admin_refund',
            'requested_at' => now(),
        ]);
        $payment->update(['status' => PaymentStateMachine::STATUS_REFUND_VERIFYING]);

        $obj = [
            'amount_cents' => 40000,
            'created_at' => $parentCallback ? now()->subDay()->toIso8601String() : now()->toIso8601String(),
            'currency' => 'EGP',
            'error_occured' => false,
            'has_parent_transaction' => ! $parentCallback,
            'id' => $parentCallback ? 'TXN-WH-1006' : 'REFUND-WH-TX-9901',
            'parent_transaction' => $parentCallback ? null : 'TXN-WH-1006',
            'integration_id' => 551100,
            'is_3d_secure' => false,
            'is_auth' => false,
            'is_capture' => false,
            'is_refunded' => $parentCallback,
            'is_refund' => ! $parentCallback,
            'is_standalone_payment' => $parentCallback,
            'is_voided' => false,
            'order' => ['id' => 'ORD-WH-1006'],
            'owner' => 1,
            'pending' => false,
            'source_data' => ['pan' => '4111', 'sub_type' => 'Visa', 'type' => 'card'],
            'success' => true,
            'refunded_amount_cents' => $parentCallback ? 40000 : null,
        ];

        $hmac = \Tests\Support\PaymobRefundFixture::hmac($obj, $this->hmacSecret);
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'clinic-refund-auth']),
            'https://accept.paymob.com/api/acceptance/transactions/*' => Http::response($obj),
        ]);

        $res = $this->postJson(
            "/api/v1/payments/paymob/webhook/{$this->clinic->id}/{$this->doctor->id}?hmac={$hmac}",
            ['obj' => $obj]
        );

        $res->assertStatus(200)->assertJson(['status' => 'refund_reconciled']);

        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame('refunded', $appointment->fresh()->payment_status);
        $this->assertSame('cancelled', $appointment->fresh()->status);

        $freshAttempt = $attempt->fresh();
        $this->assertSame(PaymentRefundAttempt::STATUS_SUCCEEDED, $freshAttempt->status);
        $this->assertSame($parentCallback ? null : 'REFUND-WH-TX-9901', $freshAttempt->provider_refund_id);
    }

    public static function refundNotificationShapes(): array
    {
        return ['child refund' => [false], 'updated original transaction' => [true]];
    }
}
