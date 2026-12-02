<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicBilling;
use App\Models\ClinicBillingRefundAttempt;
use App\Models\PlatformPaymentGateway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Modules\Payment\Services\PaymentStateMachine;
use Modules\Payment\Services\PlatformBillingRefundService;
use Tests\TestCase;

class PlatformBillingRefundTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Clinic $clinic;

    private PlatformPaymentGateway $platformGateway;

    private string $hmacSecret = 'platform_hmac_secret_987654';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        $this->clinic = Clinic::create([
            'name' => 'عيادة الاشتراك',
            'doctor_name' => 'د. طارق منصور',
            'doctor_phone' => '01044556677',
            'primary_color' => '#0284c7',
            'slug' => 'platform-refund-clinic',
            'status' => 'active',
        ]);

        $this->platformGateway = PlatformPaymentGateway::create([
            'gateway_name' => 'paymob',
            'is_active' => true,
            'mode' => 'sandbox_test',
            'api_key' => 'platform_generic_api_key',
            'integration_id_card' => '731009',
            'integration_id_wallet' => '731010',
            'iframe_id' => '731099',
            'hmac_secret' => $this->hmacSecret,
            'currency' => 'EGP',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'platform_sandbox_api_key',
                'sandbox_hmac_secret' => $this->hmacSecret,
                'sandbox_integration_id_card' => '731009',
                'sandbox_integration_id_wallet' => '731010',
                'sandbox_iframe_id' => '731099',
            ],
        ]);
    }

    private function createPaidBilling(string $txId = 'PLAT-TXN-5001', float $amount = 750.00): ClinicBilling
    {
        return ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
            'amount' => $amount,
            'gross_amount' => $amount,
            'net_amount' => $amount,
            'billing_cycle' => ClinicBilling::CYCLE_MONTHLY,
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'payment_status' => 'paid',
            'paymob_transaction_id' => $txId,
        ]);
    }

    public function test_provider_id_does_not_turn_failed_or_pending_refunds_into_success(): void
    {
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'test-auth'], 200),
            'https://accept.paymob.com/api/acceptance/void_refund/refund' => Http::sequence()
                ->push(['id' => 'REJECTED-REF', 'success' => false, 'pending' => false])
                ->push(['id' => 'UNKNOWN-REF'])
                ->push(['id' => 'PENDING-REF', 'success' => true, 'pending' => true]),
        ]);
        foreach ([
            [['id' => 'REJECTED-REF', 'success' => false], 422, 'paid'],
            [['id' => 'UNKNOWN-REF'], 409, 'refund_verifying'],
            [['id' => 'PENDING-REF', 'success' => true, 'pending' => true], 409, 'refund_verifying'],
        ] as $index => [$providerResponse, $status, $paymentStatus]) {
            $billing = $this->createPaidBilling('OUTCOME-'.$index);
            $this->actingAs($this->admin, 'web')->postJson(route('admin.subscriptions.refund', $billing->id), [
                'clinic_id' => $this->clinic->id,
                'refund_reason' => 'Provider outcome regression',
            ])->assertStatus($status);
            $this->assertSame($paymentStatus, $billing->fresh()->payment_status);
        }
    }

    public function test_partial_refund_replay_wrong_amount_and_old_event_cannot_settle_a_new_attempt(): void
    {
        $billing = $this->createPaidBilling('PARTIAL-ORIGINAL');
        $base = [
            'clinic_id' => $this->clinic->id, 'clinic_billing_id' => $billing->id,
            'original_transaction_id' => 'PARTIAL-ORIGINAL', 'amount' => 100,
            'currency' => 'EGP', 'prior_payment_status' => 'paid', 'prior_refunded_amount' => 0,
            'requested_at' => now()->subMinute(),
        ];
        ClinicBillingRefundAttempt::create($base + [
            'idempotency_key' => 'prior-refund', 'status' => 'succeeded', 'provider_refund_id' => 'PREVIOUS-REFUND',
        ]);
        $attempt = ClinicBillingRefundAttempt::create(array_replace($base, [
            'idempotency_key' => 'current-refund', 'status' => 'verifying',
            'prior_payment_status' => 'partially_refunded', 'prior_refunded_amount' => 100,
            'requested_at' => now(),
        ]));
        $billing->update(['payment_status' => 'refund_verifying', 'refunded_amount' => 100]);
        $service = app(PlatformBillingRefundService::class);
        $providerEvent = [];
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'refund-evidence-auth']),
            'https://accept.paymob.com/api/acceptance/transactions/*' => function () use (&$providerEvent) {
                return Http::response($providerEvent);
            },
        ]);

        foreach ([
            ['PREVIOUS-REFUND', 10000, now()->toIso8601String()],
            ['NEW-REFUND', 20000, now()->toIso8601String()],
            ['NEW-REFUND', 10000, now()->subMinute()->toIso8601String()],
        ] as [$transaction, $amount, $createdAt]) {
            $result = new \Modules\Payment\DTO\WebhookResult(
                isSuccess: true, transactionId: $transaction, gatewayOrderId: '999999',
                currency: 'EGP', integrationId: '731009', amountCents: $amount, hasExplicitSuccess: true,
                isPending: false, isRefunded: true, errorOccurred: false,
            );
            $providerEvent = [
                    'id' => $transaction, 'order' => ['id' => '999999'], 'integration_id' => 731009,
                    'amount_cents' => $amount, 'currency' => 'EGP', 'success' => true,
                    'pending' => false, 'error_occured' => false, 'is_refund' => true,
                    'parent_transaction' => 'PARTIAL-ORIGINAL', 'created_at' => $createdAt,
            ];
            $outcome = $service->settleFromPlatformWebhook($billing->fresh(), $result, [
                'obj' => ['parent_transaction' => 'PARTIAL-ORIGINAL', 'created_at' => $createdAt],
            ]);
            $this->assertSame('attempt_mismatch', $outcome);
            $this->assertSame('verifying', $attempt->fresh()->status);
            $this->assertEquals(100, $billing->fresh()->refunded_amount);
        }
    }

    public function test_real_parent_and_child_callback_shapes_settle_only_the_matching_partial_refund(): void
    {
        $providerEvent = [];
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'shape-auth']),
            'https://accept.paymob.com/api/acceptance/transactions/*' => function () use (&$providerEvent) {
                return Http::response($providerEvent);
            },
        ]);
        foreach ([false, true] as $parentCallback) {
            $original = $parentCallback ? 'PARENT-ORIGINAL' : 'CHILD-ORIGINAL';
            $billing = $this->createPaidBilling($original, 500);
            $attempt = ClinicBillingRefundAttempt::create([
                'clinic_id' => $this->clinic->id, 'clinic_billing_id' => $billing->id,
                'original_transaction_id' => $original, 'idempotency_key' => 'real-shape-'.$original,
                'amount' => 100, 'currency' => 'EGP', 'prior_payment_status' => 'paid',
                'prior_refunded_amount' => 0, 'status' => 'verifying', 'requested_at' => now(),
            ]);
            $billing->update(['payment_status' => 'refund_verifying']);
            $event = [
                'id' => $parentCallback ? $original : 'CHILD-REFUND',
                'parent_transaction' => $parentCallback ? null : $original,
                'order' => ['id' => '900000123', 'merchant_order_id' => 'billing:'.$this->clinic->id.':'.$billing->id],
                'created_at' => $parentCallback ? now()->subDay()->toIso8601String() : now()->toIso8601String(),
                'integration_id' => 731009, 'amount_cents' => $parentCallback ? 50000 : 10000,
                'currency' => 'EGP', 'success' => true, 'pending' => false, 'error_occured' => false,
                'is_auth' => false, 'is_capture' => false, 'is_standalone_payment' => $parentCallback,
                'has_parent_transaction' => ! $parentCallback, 'is_refunded' => $parentCallback,
                'is_refund' => ! $parentCallback, 'is_voided' => false,
                'refunded_amount_cents' => $parentCallback ? 10000 : null,
            ];
            $providerEvent = $event;
            $signature = \Tests\Support\PaymobRefundFixture::hmac($event, $this->hmacSecret);
            $this->postJson('/api/v1/billing/paymob/webhook?hmac='.$signature, ['obj' => $event])
                ->assertOk()->assertJsonPath('status', 'billing_refund_reconciled');
            $this->assertSame('partially_refunded', $billing->fresh()->payment_status);
            $this->assertEquals(100, $billing->fresh()->refunded_amount);
            $this->assertSame('succeeded', $attempt->fresh()->status);
            $this->postJson('/api/v1/billing/paymob/webhook?hmac='.$signature, ['obj' => $event])->assertOk();
            $this->assertEquals(100, $billing->fresh()->refunded_amount);
        }
    }

    public function test_all_manual_billing_mutations_reject_an_unsettled_refund_even_with_a_stale_model(): void
    {
        $billing = $this->createPaidBilling('LOCKED-ORIGINAL');
        ClinicBillingRefundAttempt::create([
            'clinic_id' => $this->clinic->id, 'clinic_billing_id' => $billing->id,
            'original_transaction_id' => 'LOCKED-ORIGINAL', 'idempotency_key' => 'locked-refund',
            'amount' => 100, 'currency' => 'EGP', 'prior_payment_status' => 'paid',
            'status' => 'verifying', 'requested_at' => now(),
        ]);
        $service = app(\Modules\Payment\Services\BillingService::class);
        foreach (['edit', 'delete', 'status'] as $mutation) {
            try {
                match ($mutation) {
                    'edit' => $service->updateSubscription($billing, ['starts_at' => now()->toDateString(), 'months_count' => 1, 'payment_status' => 'refunded']),
                    'delete' => $service->deleteSubscription($billing),
                    'status' => $service->updatePaymentStatus($billing, 'refunded'),
                };
                $this->fail('Manual mutation bypassed the refund ledger guard: '.$mutation);
            } catch (\Illuminate\Validation\ValidationException $exception) {
                $this->assertArrayHasKey('payment_status', $exception->errors());
            }
        }
        $this->assertSame('paid', $billing->fresh()->payment_status);
        $this->assertSame(1, ClinicBillingRefundAttempt::where('clinic_billing_id', $billing->id)->count());
    }

    public function test_platform_billing_refund_records_attempt_before_paymob_and_stores_reference(): void
    {
        $billing = $this->createPaidBilling('PLAT-TXN-5001', 750.00);
        $observed = [];

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'plat_auth_1'], 200),
            'https://accept.paymob.com/api/acceptance/void_refund/refund' => function () use ($billing, &$observed) {
                $fresh = ClinicBilling::withoutGlobalScopes()->whereKey($billing->id)->first();
                $attempt = ClinicBillingRefundAttempt::withoutGlobalScopes()->where('clinic_billing_id', $billing->id)->first();
                $observed = [
                    'billing_status' => $fresh?->payment_status,
                    'attempt_status' => $attempt?->status,
                    'original_tx_id' => $attempt?->original_transaction_id,
                ];

                return Http::response(\Tests\Support\PaymobRefundFixture::succeeded([
                    'transaction_id' => $billing->paymob_transaction_id, 'amount_cents' => 75000,
                ], 'PLAT-REF-9001'), 200);
            },
        ]);

        $res = $this->actingAs($this->admin, 'web')
            ->postJson(route('admin.subscriptions.refund', $billing->id), [
                'clinic_id' => $this->clinic->id,
                'refund_reason' => 'استرداد اشتراك العيادة',
                'refund_amount' => 750.00,
            ]);

        $res->assertStatus(200)->assertJson([
            'success' => true,
            'data' => [
                'billing_id' => $billing->id,
                'payment_status' => 'refunded',
                'provider_refund_id' => 'PLAT-REF-9001',
            ],
        ]);

        $this->assertSame([
            'billing_status' => PaymentStateMachine::STATUS_REFUND_VERIFYING,
            'attempt_status' => ClinicBillingRefundAttempt::STATUS_PROCESSING,
            'original_tx_id' => 'PLAT-TXN-5001',
        ], $observed);

        $billing->refresh();
        $this->assertSame('refunded', $billing->payment_status);
        $this->assertSame('PLAT-REF-9001', $billing->refund_reference);
    }

    public function test_platform_billing_refund_unknown_outcome_locks_and_blocks_retries_and_manual_status_override(): void
    {
        $billing = $this->createPaidBilling('PLAT-TXN-DROP-5002', 750.00);
        $refundCalls = 0;

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'plat_auth_2'], 200),
            'https://accept.paymob.com/api/acceptance/void_refund/refund' => function () use (&$refundCalls): void {
                $refundCalls++;
                throw new ConnectionException('Connection timed out');
            },
        ]);

        $first = $this->actingAs($this->admin, 'web')
            ->postJson(route('admin.subscriptions.refund', $billing->id), [
                'clinic_id' => $this->clinic->id,
                'refund_reason' => 'انقطاع الاتصال أثناء الاسترداد',
            ]);

        $first->assertStatus(409)->assertJson([
            'success' => false,
            'outcome_unknown' => true,
        ]);
        $this->assertSame(1, $refundCalls);
        $this->assertSame(PaymentStateMachine::STATUS_REFUND_VERIFYING, $billing->fresh()->payment_status);

        // Retry must be blocked without calling Paymob
        $retry = $this->actingAs($this->admin, 'web')
            ->postJson(route('admin.subscriptions.refund', $billing->id), [
                'clinic_id' => $this->clinic->id,
                'refund_reason' => 'إعادة إرسال غير مسموحة',
            ]);

        $retry->assertStatus(409);
        $this->assertSame(1, $refundCalls);

        // Manual status override must also be blocked while verifying
        $manualOverride = $this->actingAs($this->admin, 'web')
            ->postJson(route('admin.subscriptions.update-status', $billing->id), [
                'payment_status' => 'paid',
            ]);

        $manualOverride->assertStatus(409);
        $this->assertSame(PaymentStateMachine::STATUS_REFUND_VERIFYING, $billing->fresh()->payment_status);
    }

    public function test_platform_reconcile_command_and_webhook_settle_verifying_billing_refund(): void
    {
        $billing = $this->createPaidBilling('PLAT-TXN-REC-5003', 750.00);

        $attempt = ClinicBillingRefundAttempt::create([
            'clinic_id' => $this->clinic->id,
            'clinic_billing_id' => $billing->id,
            'gateway_name' => 'paymob',
            'original_transaction_id' => 'PLAT-TXN-REC-5003',
            'idempotency_key' => 'plat-idem-5003',
            'amount' => 750.00,
            'currency' => 'EGP',
            'reason' => 'تسوية فاتورة المنصة',
            'prior_payment_status' => 'paid',
            'prior_refunded_amount' => 0.00,
            'status' => ClinicBillingRefundAttempt::STATUS_VERIFYING,
            'platform_gateway_id' => $this->platformGateway->id,
            'requested_at' => now(),
        ]);
        $billing->update(['payment_status' => PaymentStateMachine::STATUS_REFUND_VERIFYING]);

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'plat_auth_3'], 200),
            'https://accept.paymob.com/api/acceptance/transactions/PLAT-TXN-REC-5003*' => Http::response([
                'id' => 'PLAT-TXN-REC-5003',
                'order' => ['id' => '900000123'],
                'integration_id' => 731009,
                'currency' => 'EGP',
                'is_refunded' => true,
                'refunded_amount_cents' => 75000,
            ], 200),
        ]);

        $this->artisan('payments:reconcile', ['--clinic' => $this->clinic->id])
            ->assertExitCode(0);

        $this->assertSame('refunded', $billing->fresh()->payment_status);
        $this->assertSame(ClinicBillingRefundAttempt::STATUS_SUCCEEDED, $attempt->fresh()->status);

        // Also verify signed platform refund webhook settles a verifying billing invoice
        $billing2 = $this->createPaidBilling('PLAT-TXN-WH-5004', 500.00);
        $attempt2 = ClinicBillingRefundAttempt::create([
            'clinic_id' => $this->clinic->id,
            'clinic_billing_id' => $billing2->id,
            'gateway_name' => 'paymob',
            'original_transaction_id' => 'PLAT-TXN-WH-5004',
            'idempotency_key' => 'plat-idem-5004',
            'amount' => 500.00,
            'currency' => 'EGP',
            'reason' => 'تسوية عبر ويب هوك المنصة',
            'prior_payment_status' => 'paid',
            'prior_refunded_amount' => 0.00,
            'status' => ClinicBillingRefundAttempt::STATUS_VERIFYING,
            'platform_gateway_id' => $this->platformGateway->id,
            'requested_at' => now(),
        ]);
        $billing2->update(['payment_status' => PaymentStateMachine::STATUS_REFUND_VERIFYING]);

        $obj = [
            'amount_cents' => 50000,
            'created_at' => now()->toIso8601String(),
            'currency' => 'EGP',
            'error_occured' => false,
            'has_parent_transaction' => true,
            'id' => 'PLAT-REF-WH-9004',
            'parent_transaction' => 'PLAT-TXN-WH-5004',
            'integration_id' => 731009,
            'is_3d_secure' => false,
            'is_auth' => false,
            'is_capture' => false,
            'is_refunded' => true,
            'is_standalone_payment' => false,
            'is_voided' => false,
            'order' => ['id' => '900000456'],
            'owner' => 1,
            'pending' => false,
            'source_data' => ['pan' => '1111', 'sub_type' => 'Visa', 'type' => 'card'],
            'success' => true,
        ];

        $concat = $obj['amount_cents']
            .$obj['created_at']
            .$obj['currency']
            .'false'
            .'true'
            .$obj['id']
            .$obj['integration_id']
            .'false'
            .'false'
            .'false'
            .'true'
            .'false'
            .'false'
            .$obj['order']['id']
            .$obj['owner']
            .'false'
            .$obj['source_data']['pan']
            .$obj['source_data']['sub_type']
            .$obj['source_data']['type']
            .'true';

        $hmac = hash_hmac('sha512', $concat, $this->hmacSecret);

        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'refund-inquiry-auth']),
            'https://accept.paymob.com/api/acceptance/transactions/PLAT-REF-WH-9004*' => Http::response($obj),
        ]);

        $wh = $this->postJson("/api/v1/billing/paymob/webhook?hmac={$hmac}", ['obj' => $obj]);
        $wh->assertStatus(200)->assertJson(['status' => 'billing_refund_reconciled']);

        $this->assertSame('refunded', $billing2->fresh()->payment_status);
        $this->assertSame('PLAT-REF-WH-9004', $billing2->fresh()->refund_reference);
        $this->assertSame(ClinicBillingRefundAttempt::STATUS_SUCCEEDED, $attempt2->fresh()->status);
    }
}
