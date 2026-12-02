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
        public readonly ?string $integrationId = null,
        public readonly ?int $amountCents = null,
        public readonly ?bool $hasExplicitSuccess = null,
        public readonly ?bool $isPending = null,
        public readonly ?bool $isAuth = null,
        public readonly ?bool $isCapture = null,
        public readonly ?bool $isStandalonePayment = null,
        public readonly ?bool $isVoided = null,
        public readonly ?bool $isRefunded = null,
        public readonly ?bool $errorOccurred = null,
        public readonly ?bool $isRefund = null,
        public readonly ?bool $isVoid = null,
    ) {}

    /** Routing hint only; unsigned child flags require an authenticated inquiry. */
    public function isRefundNotification(): bool
    {
        return $this->isRefunded === true || $this->isVoided === true
            || $this->isRefund === true || $this->isVoid === true;
    }

    public function hasValidPaymobIdentity(): bool
    {
        return ! empty($this->transactionId)
            && ! empty($this->gatewayOrderId)
            && is_string($this->integrationId)
            && ctype_digit($this->integrationId)
            && (int) $this->integrationId > 0
            && $this->amountCents !== null
            && $this->amountCents > 0
            && preg_match('/^[A-Z]{3}$/', strtoupper($this->currency)) === 1;
    }

    public function isSettlementEligible(): bool
    {
        return $this->isSuccess
            && $this->hasExplicitSuccess === true
            && $this->hasValidPaymobIdentity()
            && $this->isPending === false
            && $this->isAuth === false
            && $this->isVoided === false
            && $this->isRefunded === false
            && $this->isRefund !== true && $this->isVoid !== true
            && $this->errorOccurred === false
            && ($this->isStandalonePayment === true || $this->isCapture === true);
    }

    public function isDefinitiveFailure(): bool
    {
        return ! $this->isSuccess
            && $this->hasExplicitSuccess === true
            && $this->hasValidPaymobIdentity()
            && $this->isPending === false
            && $this->isAuth === false
            && $this->isVoided === false
            && $this->isRefunded === false
            && $this->isRefund !== true && $this->isVoid !== true
            && $this->errorOccurred === true;
    }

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

    public static function failure(
        string $errorMessage,
        array $rawPayload = [],
        ?string $transactionId = null,
        ?string $gatewayOrderId = null,
        float $amount = 0.0,
        string $currency = 'EGP',
        string $paymentMethod = 'card',
    ): self {
        return new self(
            isSuccess: false,
            transactionId: $transactionId,
            gatewayOrderId: $gatewayOrderId,
            amount: $amount,
            currency: $currency,
            paymentMethod: $paymentMethod,
            rawPayload: $rawPayload,
            errorMessage: $errorMessage,
        );
    }
}
