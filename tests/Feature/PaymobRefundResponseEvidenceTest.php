<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Modules\Payment\Gateways\PaymobGateway;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaymobRefundResponseEvidenceTest extends TestCase
{
    #[DataProvider('responses')]
    public function test_refund_requires_complete_evidence_for_this_request(array $response, string $outcome): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'fixture-auth']),
            'https://accept.paymob.com/api/acceptance/void_refund/refund' => Http::response($response),
        ]);
        $gateway = (new PaymobGateway)->setCredentials([
            'mode' => 'sandbox_test', 'sandbox_api_key' => 'fixture-api', 'sandbox_hmac_secret' => 'fixture-hmac',
            'sandbox_integration_id_card' => '158', 'sandbox_iframe_id' => '1', 'currency' => 'EGP',
        ]);

        $result = $gateway->refundPayment('574588', 10);
        $this->assertSame($outcome, $result['outcome']);
        $this->assertSame($outcome === 'succeeded', $result['success']);
        Http::assertSentCount(2);
    }

    public static function responses(): array
    {
        $valid = [
            'id' => 579305, 'parent_transaction' => 574588, 'amount_cents' => 1000, 'currency' => 'EGP',
            'is_refund' => true, 'success' => true, 'pending' => false, 'error_occured' => false,
        ];
        $cases = [
            'matching child refund' => [$valid, 'succeeded'],
            'success flag alone' => [['success' => true], 'unknown'],
            'explicit rejection' => [array_replace($valid, ['success' => false, 'error_occured' => true]), 'failed'],
        ];
        foreach (['id', 'pending', 'error_occured', 'parent_transaction', 'amount_cents', 'currency', 'is_refund'] as $missing) {
            $incomplete = $valid;
            unset($incomplete[$missing]);
            $cases['missing '.$missing] = [$incomplete, 'unknown'];
        }
        foreach ([
            'parent_transaction' => 999999, 'amount_cents' => 999, 'currency' => 'USD',
            'id' => 574588, 'pending' => 'true', 'error_occured' => true, 'is_refund' => false,
        ] as $field => $wrong) {
            $cases['mismatched '.$field] = [array_replace($valid, [$field => $wrong]), 'unknown'];
        }

        return $cases;
    }
}
