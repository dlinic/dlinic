<?php

declare(strict_types=1);

namespace Modules\Payment\Gateways;

use Modules\Payment\Contracts\PaymentGatewayInterface;
use Modules\Payment\DTO\PaymentPayload;
use Modules\Payment\DTO\PaymentResponse;
use Modules\Payment\DTO\WebhookResult;

class CashGateway implements PaymentGatewayInterface
{
    protected array $credentials = [];

    public function getName(): string
    {
        return 'cash';
    }

    public function setCredentials(array $credentials): self
    {
        $this->credentials = $credentials;
        return $this;
    }

    public function initiatePayment(PaymentPayload $payload): PaymentResponse
    {
        return PaymentResponse::success(
            redirectUrl: null,
            paymentToken: null,
            gatewayOrderId: $payload->orderId,
            message: 'تم تأكيد اختيار الدفع كاش في مقر العيادة بنجاح.',
            rawData: ['method' => 'cash']
        );
    }

    public function verifyWebhook(array $payload, ?string $signature): bool
    {
        return true;
    }

    public function parseWebhookPayload(array $payload): WebhookResult
    {
        return WebhookResult::success(
            transactionId: 'CASH-' . uniqid(),
            gatewayOrderId: (string) ($payload['order_id'] ?? ''),
            amount: (float) ($payload['amount'] ?? 0.0),
            currency: 'EGP',
            paymentMethod: 'cash',
            rawPayload: $payload,
        );
    }

    public function testConnection(): array
    {
        return [
            'success' => true,
            'message' => 'طريقة الدفع كاش نشطة دائماً ولا تتطلب اتصالاً خارجياً.',
        ];
    }

    public function refundPayment(string $transactionId, float $amount, ?string $reason = null): array
    {
        return [
            'success'        => true,
            'transaction_id' => 'CASH-REFUND-' . uniqid(),
            'message'        => 'تم تسجيل استرداد المبلغ نقداً بنجاح.',
        ];
    }

    public function inquireTransaction(string $transactionId): ?array
    {
        return [
            'success'        => true,
            'transaction_id' => $transactionId,
            'status'         => 'paid',
        ];
    }
}
