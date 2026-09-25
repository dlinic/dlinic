<?php

declare(strict_types=1);

namespace Modules\Payment\DTO;

class PaymentResponse
{
    public function __construct(
        public readonly bool $isSuccess,
        public readonly ?string $redirectUrl = null,
        public readonly ?string $paymentToken = null,
        public readonly ?string $gatewayOrderId = null,
        public readonly string $message = '',
        public readonly array $rawData = [],
    ) {}

    public static function success(
        ?string $redirectUrl,
        ?string $paymentToken = null,
        ?string $gatewayOrderId = null,
        string $message = 'تم تجهيز رابط الدفع بنجاح',
        array $rawData = []
    ): self {
        return new self(
            isSuccess: true,
            redirectUrl: $redirectUrl,
            paymentToken: $paymentToken,
            gatewayOrderId: $gatewayOrderId,
            message: $message,
            rawData: $rawData,
        );
    }

    public static function failed(string $message, array $rawData = []): self
    {
        return new self(
            isSuccess: false,
            message: $message,
            rawData: $rawData,
        );
    }
}
