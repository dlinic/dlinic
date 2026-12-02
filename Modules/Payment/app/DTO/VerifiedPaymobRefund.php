<?php

declare(strict_types=1);

namespace Modules\Payment\DTO;

use Modules\Payment\Gateways\PaymobGateway;

/** Created only from Paymob's authenticated inquiry, not from extra callback fields. */
final class VerifiedPaymobRefund
{
    private function __construct(public readonly WebhookResult $event, public readonly array $data) {}

    public static function inquire(PaymobGateway $gateway, WebhookResult $callback): ?self
    {
        $inquiry = $gateway->inquireTransaction((string) $callback->transactionId);
        $data = is_array($inquiry) ? ($inquiry['obj'] ?? $inquiry) : null;
        if (! is_array($data)) {
            return null;
        }
        $event = $gateway->parseWebhookPayload($data);
        if (! $event->hasValidPaymobIdentity() || ! $event->isRefundNotification()
            || ! $event->isSuccess || $event->hasExplicitSuccess !== true
            || $event->isPending !== false || $event->errorOccurred !== false
            || $event->transactionId !== $callback->transactionId
            || $event->gatewayOrderId !== $callback->gatewayOrderId
            || $event->integrationId !== $callback->integrationId
            || $event->currency !== $callback->currency
            || $event->amountCents !== $callback->amountCents) {
            return null;
        }

        return new self($event, $data);
    }
}
