<?php

declare(strict_types=1);

namespace Modules\Payment\DTO;

class WebhookResult
{
    public function __construct(
        public readonly bool $isSuccess,
        public readonly ?string $transactionId = null,
        public readonly ?string $gatewayOrderId = null,
        public readonly float $amount = 0.0,
        public readonly string $currency = 'EGP',
        public readonly string $paymentMethod = 'card',
        public readonly array $rawPayload = [],
        public readonly ?string $errorMessage = null,
    ) {}

    public static function success(
        string $transactionId,
        string $gatewayOrderId,
        float $amount,
        string $currency = 'EGP',
        string $paymentMethod = 'card',
        array $rawPayload = []
    ): self {
        return new self(
            isSuccess: true,
            transactionId: $transactionId,
            gatewayOrderId: $gatewayOrderId,
            amount: $amount,
            currency: $currency,
            paymentMethod: $paymentMethod,
            rawPayload: $rawPayload,
        );
    }

    public static function failure(string $errorMessage, array $rawPayload = []): self
    {
        return new self(
            isSuccess: false,
            rawPayload: $rawPayload,
            errorMessage: $errorMessage,
        );
    }
}
