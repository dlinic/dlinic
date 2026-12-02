<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Models\PaymentWebhookLog;
use Modules\Payment\Models\PlatformPaymentGateway;
use Tests\TestCase;

class PlatformSubscriptionWebhookIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private const HMAC_SECRET = 'platform-sandbox-hmac-secret';

    private const INTEGRATION_ID = '731001';

    private array $providerTransactions = [];

    protected function setUp(): void
    {
        parent::setUp();

        PlatformPaymentGateway::create([
            'gateway_name' => 'paymob',
            'is_active' => true,
            'mode' => 'sandbox_test',
            'api_key' => 'platform-generic-key',
            'integration_id_card' => self::INTEGRATION_ID,
            'iframe_id' => '813001',
            'hmac_secret' => 'platform-generic-hmac',
            'currency' => 'EGP',
            'extra_settings' => [
                'sandbox_api_key' => 'platform-sandbox-key',
                'sandbox_integration_id_card' => self::INTEGRATION_ID,
                'sandbox_iframe_id' => '813001',
                'sandbox_hmac_secret' => self::HMAC_SECRET,
            ],
        ]);
    }

    public function test_authorization_only_event_does_not_settle_a_platform_billing(): void
    {
        $billing = $this->createBilling();
        $payload = $this->payload($billing, [
            'is_auth' => 'true',
            'is_standalone_payment' => 'false',
            'is_capture' => 'false',
        ]);

        $this->sendWebhook($payload)
            ->assertStatus(202)
            ->assertJsonPath('status', 'ignored_non_settlement');

        $this->assertSame('pending', $billing->fresh()->payment_status);
        $this->assertDatabaseHas('payment_webhook_logs', [
            'event_type' => 'SUBSCRIPTION_BILLING',
            'status' => 'ignored_non_settlement',
        ]);
    }

    public function test_amount_and_currency_mismatches_leave_platform_billing_unchanged(): void
    {
        foreach ([
            'amount' => ['amount_cents' => 9999],
            'currency' => ['currency' => 'USD'],
        ] as $case => $overrides) {
            $billing = $this->createBilling();
            $payload = $this->payload($billing, $overrides);

            $this->sendWebhook($payload)
                ->assertStatus(422)
                ->assertJsonPath('status', $case.'_mismatch');

            $this->assertSame('pending', $billing->fresh()->payment_status, "{$case} mismatch settled a platform invoice.");
        }
    }

    public function test_callback_from_another_platform_integration_is_rejected(): void
    {
        $billing = $this->createBilling();
        $payload = $this->payload($billing, ['integration_id' => '731999']);

        $this->sendWebhook($payload)->assertForbidden();
        $this->assertSame('pending', $billing->fresh()->payment_status);
    }

    public function test_valid_platform_settlement_is_exact_and_idempotent(): void
    {
        $billing = $this->createBilling();
        $payload = $this->payload($billing);

        $this->sendWebhook($payload)
            ->assertOk()
            ->assertJsonPath('status', 'success');
        $this->assertSame('paid', $billing->fresh()->payment_status);

        $this->sendWebhook($payload)
            ->assertOk()
            ->assertJsonPath('status', 'duplicate_ignored');
        $this->assertSame('paid', $billing->fresh()->payment_status);
        $this->assertSame(1, PaymentWebhookLog::where('transaction_id', $payload['obj']['id'])
            ->where('status', 'processed')
            ->count());
    }

    private function createBilling(): ClinicBilling
    {
        $clinic = Clinic::factory()->create();

        return ClinicBilling::create([
            'clinic_id' => $clinic->id,
            'amount' => 100.00,
            'gross_amount' => 100.00,
            'net_amount' => 100.00,
            'billing_cycle' => 'monthly',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'payment_status' => 'pending',
        ]);
    }

    private function payload(ClinicBilling $billing, array $overrides = []): array
    {
        $object = array_replace([
            'amount_cents' => 10000,
            'created_at' => now()->toIso8601String(),
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => 'PLATFORM-TXN-'.$billing->id,
            'integration_id' => self::INTEGRATION_ID,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => ['id' => (string) (900000 + $billing->id), 'merchant_order_id' => "billing:{$billing->clinic_id}:{$billing->id}"],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '1111',
            'source_data_sub_type' => 'Visa',
            'source_data_type' => 'card',
            'success' => 'true',
        ], $overrides);

        $this->providerTransactions[$object['id']] = $object;

        return ['obj' => $object, 'hmac' => $this->computeHmac($object)];
    }

    private function sendWebhook(array $payload)
    {
        \Illuminate\Support\Facades\Http::swap(new \Illuminate\Http\Client\Factory);
        \Illuminate\Support\Facades\Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => \Illuminate\Support\Facades\Http::response(['token' => 'inquiry-auth']),
            'https://accept.paymob.com/api/acceptance/transactions/*' => function ($request) use ($payload) {
                return \Illuminate\Support\Facades\Http::response($this->providerTransactions[$payload['obj']['id']]);
            },
        ]);
        $signature = $payload['hmac'];
        unset($payload['hmac']);

        return $this->postJson('/api/v1/billing/paymob/webhook', $payload + ['hmac' => $signature]);
    }

    private function computeHmac(array $data): string
    {
        $fields = [
            'amount_cents', 'created_at', 'currency', 'error_occured', 'has_parent_transaction',
            'id', 'integration_id', 'is_3d_secure', 'is_auth', 'is_capture', 'is_refunded',
            'is_standalone_payment', 'is_voided',
        ];
        $canonical = '';
        foreach ($fields as $field) {
            $canonical .= (string) ($data[$field] ?? '');
        }
        $canonical .= (string) ($data['order']['id'] ?? '');
        foreach (['owner', 'pending', 'source_data_pan', 'source_data_sub_type', 'source_data_type', 'success'] as $field) {
            $canonical .= (string) ($data[$field] ?? '');
        }

        return hash_hmac('sha512', $canonical, self::HMAC_SECRET);
    }
}
