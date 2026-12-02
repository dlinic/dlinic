<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Modules\Payment\DTO\VerifiedPaymobRefund;
use Modules\Payment\DTO\WebhookResult;

final class RefundEvidence
{
    public static function matchesVerified(Model $attempt, VerifiedPaymobRefund $notification): bool
    {
        $event = $notification->event;
        if (strtoupper($event->currency) !== strtoupper((string) $attempt->currency)) {
            return false;
        }
        if ($event->transactionId === (string) $attempt->original_transaction_id) {
            // Parent callbacks carry the original amount/date, not the amount/date
            // of this attempt. Only the authenticated cumulative refund is evidence.
            return self::refundedTotalMatches($attempt, $notification->data['refunded_amount_cents'] ?? null);
        }
        $parent = $notification->data['parent_transaction'] ?? null;
        if (is_array($parent)) {
            $parent = $parent['id'] ?? null;
        }

        return (is_int($parent) || is_string($parent)) && (string) $parent === (string) $attempt->original_transaction_id
            && self::matchesWebhook($attempt, $event, $notification->data);
    }

    public static function refundedTotalMatches(Model $attempt, mixed $total): bool
    {
        $expected = (int) round(((float) $attempt->prior_refunded_amount + (float) $attempt->amount) * 100);

        return $expected > 0 && (is_int($total) || (is_string($total) && ctype_digit($total)))
            && (int) $total === $expected;
    }

    /** A signed, successful child transaction must belong to this particular attempt. */
    public static function matchesWebhook(Model $attempt, WebhookResult $result, array $payload): bool
    {
        if (! $result->isSuccess || $result->hasExplicitSuccess !== true
            || $result->isPending !== false || $result->errorOccurred !== false
            || ! $result->transactionId || $result->transactionId === (string) $attempt->original_transaction_id
            || $result->amountCents !== (int) round((float) $attempt->amount * 100)
            || strtoupper($result->currency) !== strtoupper((string) $attempt->currency)) {
            return false;
        }

        if ($attempt->provider_refund_id && $attempt->provider_refund_id !== $result->transactionId) {
            return false;
        }

        // A delayed or replayed callback from a previous partial refund cannot settle the next one.
        $createdAt = data_get($payload, 'obj.created_at') ?? ($payload['created_at'] ?? null);
        try {
            if (! is_string($createdAt) || ! $attempt->requested_at
                || Carbon::parse($createdAt)->lt($attempt->requested_at->copy()->startOfSecond())) {
                return false;
            }
        } catch (\Throwable) {
            return false;
        }

        return ! $attempt->newQueryWithoutScopes()
            ->where('original_transaction_id', $attempt->original_transaction_id)
            ->where('provider_refund_id', $result->transactionId)
            ->whereKeyNot($attempt->getKey())
            ->exists();
    }
}
