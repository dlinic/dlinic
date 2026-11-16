<?php

namespace Modules\Appointment\Models;

use App\Traits\BelongsToTenant;
use App\Models\Clinic;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicCoupon extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'clinic_coupons';

    protected $fillable = [
        'clinic_id',
        'code',
        'discount_type',
        'discount_value',
        'start_date',
        'expires_at',
        'is_active',
        'max_uses',
        'used_count',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'start_date' => 'date',
        'expires_at' => 'date',
        'is_active' => 'boolean',
        'max_uses' => 'integer',
        'used_count' => 'integer',
    ];

    /**
     * Relationship: ClinicCoupon belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Check if coupon is currently valid.
     */
    public function isValid(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        if ($this->start_date && $this->start_date->isFuture()) {
            return false;
        }

        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return false;
        }

        return true;
    }
}
