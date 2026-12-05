<?php

namespace Modules\Auth\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;

class PatientOtp extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Auth\Database\Factories\PatientOtpFactory::new();
    }

    use HasFactory;

    protected $table = 'patient_otps';

    protected $fillable = [
        'clinic_id',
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

    protected static function booted(): void
    {
        static::saved(static function (): void {
            \Modules\Auth\Services\Admin\SmsMonitorService::forgetMetricsCache();
        });

        static::deleted(static function (): void {
            \Modules\Auth\Services\Admin\SmsMonitorService::forgetMetricsCache();
        });
    }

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
