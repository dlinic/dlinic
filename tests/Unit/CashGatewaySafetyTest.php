<?php

declare(strict_types=1);

namespace Tests\Unit;

use Modules\Payment\Gateways\CashGateway;
use Tests\TestCase;

class CashGatewaySafetyTest extends TestCase
{
    public function test_cash_gateway_does_not_accept_or_inquire_external_webhooks(): void
    {
        $gateway = new CashGateway;

        $this->assertFalse($gateway->verifyWebhook(['order_id' => 'order-1'], 'signature'));
        $this->assertFalse($gateway->parseWebhookPayload(['order_id' => 'order-1'])->isSuccess);
        $this->assertNull($gateway->inquireTransaction('cash-transaction-1'));
    }

    public function test_cash_refund_transaction_ids_are_unique_uuid_based_values(): void
    {
        $gateway = new CashGateway;

        $first = $gateway->refundPayment('cash-transaction-1', 100.0)['transaction_id'];
        $second = $gateway->refundPayment('cash-transaction-1', 100.0)['transaction_id'];

        $this->assertNotSame($first, $second);
        $this->assertMatchesRegularExpression(
            '/^CASH-REFUND-[0-9A-F-]{36}$/',
            $first
        );
    }
}
