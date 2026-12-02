<?php

declare(strict_types=1);

namespace Modules\Payment\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicBillingRefundAttempt extends Model
{
    use BelongsToTenant;

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_VERIFYING = 'verifying';

    public const STATUS_SUCCEEDED = 'succeeded';

    public const STATUS_FAILED = 'failed';

    protected $table = 'clinic_billing_refund_attempts';

    protected $fillable = [
        'clinic_id',
        'clinic_billing_id',
        'gateway_name',
        'original_transaction_id',
        'idempotency_key',
        'amount',
        'currency',
        'reason',
        'prior_payment_status',
        'prior_refunded_amount',
        'status',
        'provider_refund_id',
        'platform_gateway_id',
        'initiated_by_id',
        'provider_response',
        'error_message',
        'requested_at',
        'last_checked_at',
        'resolved_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'prior_refunded_amount' => 'decimal:2',
        'provider_response' => 'array',
        'requested_at' => 'datetime',
        'last_checked_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function billing(): BelongsTo
    {
        return $this->belongsTo(ClinicBilling::class, 'clinic_billing_id');
    }

    public function isUnsettled(): bool
    {
        return in_array($this->status, [self::STATUS_PROCESSING, self::STATUS_VERIFYING], true);
    }
}
