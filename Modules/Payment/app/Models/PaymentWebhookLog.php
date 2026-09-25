<?php

declare(strict_types=1);

namespace Modules\Payment\Models;

use App\Traits\BelongsToCentral;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentWebhookLog extends Model
{
    use HasFactory, BelongsToCentral;

    protected $table = 'payment_webhook_logs';

    protected $fillable = [
        'clinic_id',
        'gateway_name',
        'event_type',
        'transaction_id',
        'order_id',
        'status',
        'amount',
        'currency',
        'payload',
        'error_message',
        'ip_address',
    ];

    protected $casts = [
        'amount'  => 'decimal:2',
        'payload' => 'array',
    ];

    /**
     * Sanitize sensitive credit card details from incoming payload.
     */
    public static function sanitizePayload(array $payload): array
    {
        $sensitiveKeys = [
            'card_number', 'pan', 'card_num', 'cvv', 'cvn', 'cvc',
            'card_token', 'password', 'api_key', 'token', 'secret',
        ];

        array_walk_recursive($payload, function (&$value, $key) use ($sensitiveKeys) {
            if (in_array(strtolower((string) $key), $sensitiveKeys, true)) {
                if (is_string($value) && strlen($value) > 4) {
                    $value = str_repeat('*', strlen($value) - 4) . substr($value, -4);
                } else {
                    $value = '***REDACTED***';
                }
            }
        });

        return $payload;
    }

    /**
     * Record a webhook log entry safely.
     */
    public static function record(
        ?int $clinicId,
        string $gatewayName,
        string $eventType,
        string $status,
        ?string $transactionId = null,
        ?string $orderId = null,
        ?float $amount = null,
        ?string $currency = null,
        ?array $payload = null,
        ?string $errorMessage = null,
        ?string $ipAddress = null
    ): self {
        return self::create([
            'clinic_id'      => $clinicId,
            'gateway_name'   => $gatewayName,
            'event_type'     => $eventType,
            'status'         => $status,
            'transaction_id' => $transactionId,
            'order_id'       => $orderId,
            'amount'         => $amount,
            'currency'       => $currency,
            'payload'        => $payload ? self::sanitizePayload($payload) : null,
            'error_message'  => $errorMessage,
            'ip_address'     => $ipAddress,
        ]);
    }
}
