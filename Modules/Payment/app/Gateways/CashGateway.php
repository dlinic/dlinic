<?php

declare(strict_types=1);

namespace Modules\Payment\Gateways;

use Illuminate\Support\Str;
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
        // Cash is confirmed by the authenticated staff collection endpoint;
        // it has no external webhook that can be trusted here.
        return false;
    }

    public function parseWebhookPayload(array $payload): WebhookResult
    {
        return WebhookResult::failure(
            'بوابة الدفع النقدي لا تدعم تأكيد الدفع عبر Webhook.',
            $payload,
        );
    }

    public function testConnection(): array
    {
        return [
            'success' => true,
            'message' => __('طريقة الدفع كاش نشطة دائماً ولا تتطلب اتصالاً خارجياً.'),
        ];
    }

    public function refundPayment(string $transactionId, float $amount, ?string $reason = null): array
    {
        return [
            'success' => true,
            'transaction_id' => 'CASH-REFUND-'.Str::upper((string) Str::uuid()),
            'message' => __('تم تسجيل استرداد المبلغ نقداً بنجاح.'),
        ];
    }

    public function inquireTransaction(string $transactionId): ?array
    {
        // Cash status is recorded by the staff collection flow and cannot be
        // verified by an external gateway inquiry.
        return null;
    }
}
