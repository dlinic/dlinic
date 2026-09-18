<?php

namespace Modules\Auth\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Patient\Models\Patient;
use Modules\Clinic\Models\ClinicStaff;

class PatientOtp extends Model
{
    use HasFactory;

    protected $table = 'patient_otps';

    protected $fillable = [
        'patient_id',
        'purpose',
        'staff_id',
        'phone',
        'code',
        'expires_at',
        'is_used',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'is_used' => 'boolean',
    ];

    /**
     * Relationship: PatientOtp belongs to Patient.
     */
    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * Relationship: PatientOtp belongs to ClinicStaff.
     */
    public function staff()
    {
        return $this->belongsTo(ClinicStaff::class, 'staff_id');
    }
}
