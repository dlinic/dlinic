<?php

declare(strict_types=1);

namespace Modules\Payment\Services;

class PaymentStateMachine
{
    public const STATUS_PENDING            = 'pending';
    public const STATUS_PAID               = 'paid';
    public const STATUS_FAILED             = 'failed';
    public const STATUS_CANCELLED          = 'cancelled';
    public const STATUS_EXPIRED            = 'expired';
    public const STATUS_PARTIALLY_REFUNDED = 'partially_refunded';
    public const STATUS_REFUNDED           = 'refunded';
    public const STATUS_DISPUTED           = 'disputed';
    public const STATUS_AMOUNT_MISMATCH    = 'amount_mismatch';
    public const STATUS_CURRENCY_MISMATCH  = 'currency_mismatch';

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
        ],
        self::STATUS_FAILED => [
            self::STATUS_PENDING,
            self::STATUS_FAILED,
        ],
        self::STATUS_CANCELLED => [
            self::STATUS_PENDING,
            self::STATUS_CANCELLED,
        ],
        self::STATUS_EXPIRED => [
            self::STATUS_PENDING,
            self::STATUS_EXPIRED,
        ],
        self::STATUS_PAID => [
            self::STATUS_PARTIALLY_REFUNDED,
            self::STATUS_REFUNDED,
            self::STATUS_DISPUTED,
            self::STATUS_PAID, // Idempotent same-state
        ],
        self::STATUS_PARTIALLY_REFUNDED => [
            self::STATUS_PARTIALLY_REFUNDED,
            self::STATUS_REFUNDED,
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
}
