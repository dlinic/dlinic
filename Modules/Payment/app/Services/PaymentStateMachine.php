<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

use Modules\Appointment\Models\Appointment;
use Modules\Payment\DTO\WebhookResult;
use Modules\Payment\Models\Payment;

class PaymentStateMachine
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_PARTIALLY_REFUNDED = 'partially_refunded';

    public const STATUS_REFUND_VERIFYING = 'refund_verifying';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_DISPUTED = 'disputed';

    public const STATUS_AMOUNT_MISMATCH = 'amount_mismatch';

    public const STATUS_CURRENCY_MISMATCH = 'currency_mismatch';

    /**
     * Define valid state transitions.
     */
    protected static array $allowedTransitions = [
        self::STATUS_PENDING => [
            self::STATUS_PAID,
            self::STATUS_FAILED,
            self::STATUS_CANCELLED,
            self::STATUS_EXPIRED,
            self::STATUS_AMOUNT_MISMATCH,
            self::STATUS_CURRENCY_MISMATCH,
            self::STATUS_DISPUTED,
        ],
        self::STATUS_FAILED => [
            self::STATUS_PENDING,
            self::STATUS_FAILED,
            self::STATUS_DISPUTED,
        ],
        self::STATUS_CANCELLED => [
            self::STATUS_PENDING,
            self::STATUS_CANCELLED,
            self::STATUS_DISPUTED,
        ],
        self::STATUS_EXPIRED => [
            self::STATUS_PENDING,
            self::STATUS_EXPIRED,
            self::STATUS_DISPUTED,
        ],
        self::STATUS_PAID => [
            self::STATUS_PARTIALLY_REFUNDED,
            self::STATUS_REFUND_VERIFYING,
            self::STATUS_REFUNDED,
            self::STATUS_DISPUTED,
            self::STATUS_PAID, // Idempotent same-state
        ],
        self::STATUS_PARTIALLY_REFUNDED => [
            self::STATUS_PARTIALLY_REFUNDED,
            self::STATUS_REFUND_VERIFYING,
            self::STATUS_REFUNDED,
            self::STATUS_DISPUTED,
        ],
        self::STATUS_REFUND_VERIFYING => [
            self::STATUS_PAID,
            self::STATUS_PARTIALLY_REFUNDED,
            self::STATUS_REFUNDED,
            self::STATUS_REFUND_VERIFYING,
            self::STATUS_DISPUTED,
        ],
        self::STATUS_REFUNDED => [
            self::STATUS_REFUNDED, // Terminal idempotent
        ],
        self::STATUS_DISPUTED => [
            self::STATUS_PAID,
            self::STATUS_REFUNDED,
            self::STATUS_DISPUTED,
        ],
        self::STATUS_AMOUNT_MISMATCH => [
            self::STATUS_PAID,
            self::STATUS_REFUNDED,
        ],
        self::STATUS_CURRENCY_MISMATCH => [
            self::STATUS_REFUNDED,
        ],
    ];

    /**
     * Check if a state transition is legal.
     */
    public static function canTransition(?string $fromStatus, string $toStatus): bool
    {
        if (empty($fromStatus)) {
            return true; // Initial creation
        }

        if ($fromStatus === $toStatus) {
            return true; // Idempotent transition to same status
        }

        $allowed = self::$allowedTransitions[$fromStatus] ?? [];

        return in_array($toStatus, $allowed, true);
    }

    /**
     * Determine if a status represents a final settled payment.
     */
    public static function isSettled(string $status): bool
    {
        return in_array($status, [
            self::STATUS_PAID,
            self::STATUS_PARTIALLY_REFUNDED,
            self::STATUS_REFUNDED,
        ], true);
    }

    /** Record a verified capture from a superseded attempt without fulfilling its booking. */
    public static function recordLateCaptureForReview(
        Payment $payment,
        Appointment $appointment,
        WebhookResult $result,
        array $sanitizedPayload,
        string $metadataKey,
    ): string {
        if (! in_array($payment->status, [
            self::STATUS_PENDING,
            self::STATUS_FAILED,
            self::STATUS_CANCELLED,
            self::STATUS_EXPIRED,
            self::STATUS_DISPUTED,
        ], true)) {
            return 'out_of_order';
        }

        if (! $result->isSettlementEligible() || $payment->gateway_name !== 'paymob'
            || (int) $payment->appointment_id !== (int) $appointment->id
            || (int) $payment->clinic_id !== (int) $appointment->clinic_id
            || (int) $payment->patient_id !== (int) $appointment->patient_id
            || (string) $payment->paymob_order_id !== $result->gatewayOrderId
            || (string) ($payment->gateway_response['integration_id'] ?? '') !== $result->integrationId) {
            return 'attempt_mismatch';
        }

        // A definitive failure stores the declined attempt's transaction id on
        // the payment. Paymob allows the customer to retry on the same order,
        // so a later successful capture with a different transaction id is a
        // legitimate recovery that must be reviewed, not discarded.
        $transactionMismatch = $payment->transaction_id
            && (string) $payment->transaction_id !== $result->transactionId;

        $recoverableFailure = $transactionMismatch
            && in_array($payment->status, [
                self::STATUS_FAILED,
                self::STATUS_CANCELLED,
                self::STATUS_EXPIRED,
            ], true);

        if ($transactionMismatch && ! $recoverableFailure) {
            return 'attempt_mismatch';
        }

        if (strtoupper((string) $payment->currency) !== $result->currency) {
            return 'currency_mismatch';
        }

        if (self::amountToMinorUnits($payment->amount) !== $result->amountCents) {
            return 'amount_mismatch';
        }

        if ($payment->status === self::STATUS_DISPUTED
            && (string) $payment->transaction_id === $result->transactionId
            && ! empty($payment->gateway_response['late_capture_review'])) {
            return 'duplicate_ignored';
        }

        if (! in_array($payment->status, [self::STATUS_FAILED, self::STATUS_CANCELLED, self::STATUS_EXPIRED, self::STATUS_PENDING], true)
            || ! self::canTransition($payment->status, self::STATUS_DISPUTED)) {
            return 'out_of_order';
        }

        $metadata = $payment->gateway_response ?? [];
        $metadata[$metadataKey] = $sanitizedPayload;
        $metadata['late_capture_review'] = [
            'transaction_id' => $result->transactionId,
            'recorded_at' => now()->toIso8601String(),
            'recovery_required' => true,
            'booking_fulfilled' => false,
        ];

        $payment->update([
            'transaction_id' => $result->transactionId,
            'status' => self::STATUS_DISPUTED,
            'gateway_response' => $metadata,
        ]);

        return 'late_capture_review';
    }

    /** Settle a provider-confirmed capture while the caller holds both row locks. */
    public static function settleCapturedPaymob(
        Payment $payment,
        Appointment $appointment,
        WebhookResult $result,
        array $sanitizedPayload,
        string $metadataKey,
    ): string {
        if (! $result->isSettlementEligible() || $payment->gateway_name !== 'paymob'
            || (int) $payment->appointment_id !== (int) $appointment->id
            || (int) $payment->clinic_id !== (int) $appointment->clinic_id
            || (int) $payment->patient_id !== (int) $appointment->patient_id
            || (string) $payment->paymob_order_id !== $result->gatewayOrderId
            || (string) ($payment->gateway_response['integration_id'] ?? '') !== $result->integrationId
            || ($payment->transaction_id && (string) $payment->transaction_id !== $result->transactionId)) {
            return 'attempt_mismatch';
        }

        if (strtoupper((string) $payment->currency) !== $result->currency) {
            return 'currency_mismatch';
        }

        if (self::amountToMinorUnits($payment->amount) !== $result->amountCents) {
            return 'amount_mismatch';
        }

        if ($payment->status === self::STATUS_PAID) {
            return 'duplicate_ignored';
        }

        // A balance payment settles the difference owed on an already-paid
        // booking (e.g. moved to a pricier service); a booking payment settles
        // an unpaid one. Each is accepted only in its own state.
        $isBalance = (($payment->gateway_response['purpose'] ?? null) === 'balance');
        $owed = max(0.0, round((float) ($appointment->remaining_amount ?? 0), 2));
        $stateFits = $isBalance
            ? $appointment->payment_status === 'partial_paid' && $result->amount <= $owed + 0.009
            : ! in_array($appointment->payment_status, ['paid', 'partial_paid'], true);

        if (! self::canTransition($payment->status, self::STATUS_PAID)
            || in_array($appointment->status, ['rejected', 'cancelled', 'completed', 'no_show'], true)
            || ! $stateFits) {
            return 'out_of_order';
        }

        $payment->update([
            'transaction_id' => $result->transactionId,
            'status' => self::STATUS_PAID,
            'paid_at' => now(),
            // The local attempt is bound to the exact Paymob integration. Preserve
            // that selected channel (especially Paymob Cash/Kiosk), because the
            // provider callback's source_data type is not a reliable channel label.
            'payment_method' => match ($payment->payment_method) {
                'paymob_cash' => 'paymob_cash',
                'wallet', 'paymob_wallet' => 'wallet',
                'card', 'paymob_card' => 'card',
                default => $result->paymentMethod,
            },
            'gateway_response' => array_merge($payment->gateway_response ?? [], [$metadataKey => $sanitizedPayload]),
        ]);

        $remaining = $isBalance
            ? max(0.0, round($owed - $result->amount, 2))
            : $owed;
        $appointment->update([
            'status' => $isBalance ? $appointment->status : 'confirmed',
            'payment_status' => $remaining > 0 ? 'partial_paid' : 'paid',
            'paid_amount' => round((float) ($appointment->paid_amount ?? 0) + $result->amount, 2),
            'remaining_amount' => $remaining,
            'payment_method' => 'online_paymob',
        ]);
        $appointment->videoCall()?->update(['call_status' => 'confirmed', 'status' => 'scheduled']);

        return 'processed';
    }

    public static function amountToMinorUnits(mixed $amount): ?int
    {
        $value = trim((string) $amount);
        if (! preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,2})?$/', $value)) {
            return null;
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $minor = str_pad($fraction, 2, '0');

        return ((int) $whole * 100) + (int) substr($minor, 0, 2);
    }
}
