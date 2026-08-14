<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicBilling extends Model
{
    use HasFactory;

    protected $table = 'clinic_billing';

    protected $fillable = [
        'clinic_id',
        'package_id',
        'amount',
        'billing_cycle',
        'starts_at',
        'ends_at',
        'auto_renew',
        'payment_status',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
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
