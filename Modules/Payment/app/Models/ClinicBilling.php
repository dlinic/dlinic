<?php

namespace Modules\Payment\Models;

use App\Traits\BelongsToTenant;
use App\Models\Clinic;
use Modules\Clinic\Models\Package;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicBilling extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Payment\Database\Factories\ClinicBillingFactory::new();
    }

    use HasFactory, BelongsToTenant;

    protected $table = 'clinic_billing';

    protected $fillable = [
        'clinic_id',
        'package_id',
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
}
