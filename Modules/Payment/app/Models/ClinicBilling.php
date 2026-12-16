<?php

namespace Modules\Payment\Models;

use App\Models\Clinic;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Clinic\Models\Feature;
use Modules\Clinic\Models\Package;

class ClinicBilling extends Model
{
    public const TYPE_SUBSCRIPTION = 'subscription';

    public const TYPE_ADDON = 'addon';

    public const CYCLE_MONTHLY = 'monthly';

    public const CYCLE_YEARLY = 'yearly';

    public const CYCLE_ONE_TIME = 'one_time';

    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Payment\Database\Factories\ClinicBillingFactory::new();
    }

    use BelongsToTenant, HasFactory;

    protected $table = 'clinic_billing';

    /**
     * A paid subscription that covers today brings back a clinic the platform stopped
     * when its previous subscription ended (once the save is committed).
     */
    protected static function booted(): void
    {
        static::saved(function (self $billing): void {
            if ($billing->feature_id || ($billing->invoice_type && $billing->invoice_type !== self::TYPE_SUBSCRIPTION)) {
                return;
            }
            $clinicId = (int) $billing->clinic_id;

            // Its money went back to the doctor in full: the clinic stops (unless still covered).
            if ($billing->payment_status === 'refunded' && $billing->wasChanged('payment_status')) {
                \Illuminate\Support\Facades\DB::connection($billing->getConnectionName())->afterCommit(
                    static fn () => app(\Modules\Payment\Services\SubscriptionLifecycleService::class)->suspendIfRefunded($clinicId)
                );

                return;
            }
            if ($billing->payment_status !== 'paid') {
                return;
            }
            \Illuminate\Support\Facades\DB::connection($billing->getConnectionName())->afterCommit(
                static fn () => app(\Modules\Payment\Services\SubscriptionLifecycleService::class)->reactivateIfRenewed($clinicId)
            );
        });
    }

    protected $attributes = [
        'invoice_type' => self::TYPE_SUBSCRIPTION,
    ];

    protected $fillable = [
        'clinic_id',
        'package_id',
        'feature_id',
        'invoice_type',
        'activation_mode',
        'renewed_from_billing_id',
        'amount',
        'billing_cycle',
        'starts_at',
        'ends_at',
        'auto_renew',
        'months_count',
        'discount_percent',
        'discount_amount',
        'gross_amount',
        'net_amount',
        'payment_status',
        'payment_method',
        'payment_reference',
        'paymob_transaction_id',
        'paymob_order_id',
        'refunded_amount',
        'refund_reason',
        'refunded_at',
        'refund_reference',
        'collection_reason',
        'activation_metadata',
        'collected_by',
        'initiated_by_staff_id',
        'collected_at',
    ];

    protected $casts = [
        'feature_id' => 'integer',
        'renewed_from_billing_id' => 'integer',
        'months_count' => 'integer',
        'amount' => 'decimal:2',
        'refunded_amount' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'gross_amount' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'starts_at' => 'date',
        'ends_at' => 'date',
        'auto_renew' => 'boolean',
        'collected_by' => 'integer',
        'initiated_by_staff_id' => 'integer',
        'activation_metadata' => 'array',
        'collected_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    /**
     * Scope query to recurring package subscription invoices only.
     */
    public function scopeSubscriptions($query)
    {
        return $query->where(function ($q): void {
            $q->where('invoice_type', self::TYPE_SUBSCRIPTION)
                ->orWhereNull('invoice_type');
        });
    }

    /**
     * Scope query to one-time add-on feature invoices only.
     */
    public function scopeAddons($query)
    {
        return $query->where('invoice_type', self::TYPE_ADDON);
    }

    /**
     * Determine whether this invoice is for a one-time add-on feature.
     */
    public function isAddon(): bool
    {
        return $this->invoice_type === self::TYPE_ADDON
            || $this->billing_cycle === self::CYCLE_ONE_TIME;
    }

    /**
     * Effective subscription end date, honoring post-KYC activation dates stored in activation_metadata
     * without mutating the immutable billing invoice dates.
     */
    public function effectiveEndsAt(): ?\Illuminate\Support\Carbon
    {
        $meta = is_array($this->activation_metadata ?? null) ? $this->activation_metadata : [];
        if (! empty($meta['effective_ends_at'])) {
            try {
                return \Illuminate\Support\Carbon::parse((string) $meta['effective_ends_at'])->startOfDay();
            } catch (\Throwable) {
            }
        }

        return $this->ends_at ? \Illuminate\Support\Carbon::parse($this->ends_at)->startOfDay() : null;
    }

    /**
     * Effective subscription start date, honoring post-KYC activation date when present.
     */
    public function effectiveStartsAt(): ?\Illuminate\Support\Carbon
    {
        $meta = is_array($this->activation_metadata ?? null) ? $this->activation_metadata : [];
        if (! empty($meta['activated_on'])) {
            try {
                return \Illuminate\Support\Carbon::parse((string) $meta['activated_on'])->startOfDay();
            } catch (\Throwable) {
            }
        }

        return $this->starts_at ? \Illuminate\Support\Carbon::parse($this->starts_at)->startOfDay() : null;
    }

    /**
     * Relationship: ClinicBilling belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: ClinicBilling belongs to Package.
     */
    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * Relationship: ClinicBilling belongs to Feature (for add-on invoices).
     */
    public function feature()
    {
        return $this->belongsTo(Feature::class);
    }

    /**
     * Relationship: Source invoice from which this renewal was created.
     */
    public function renewedFrom()
    {
        return $this->belongsTo(self::class, 'renewed_from_billing_id');
    }

    /**
     * Relationship: Renewal invoice created from this invoice.
     */
    public function renewal()
    {
        return $this->hasOne(self::class, 'renewed_from_billing_id');
    }

    /**
     * Relationship: Admin user who recorded manual collection.
     */
    public function collector()
    {
        return $this->belongsTo(\App\Models\User::class, 'collected_by');
    }
}
