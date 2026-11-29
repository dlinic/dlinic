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

    protected $attributes = [
        'invoice_type' => self::TYPE_SUBSCRIPTION,
    ];

    protected $fillable = [
        'clinic_id',
        'package_id',
        'feature_id',
        'invoice_type',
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
    ];

    protected $casts = [
        'feature_id' => 'integer',
        'months_count' => 'integer',
        'amount' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'gross_amount' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'starts_at' => 'date',
        'ends_at' => 'date',
        'auto_renew' => 'boolean',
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
}
