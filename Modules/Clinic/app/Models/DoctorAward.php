<?php

namespace Modules\Clinic\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;

class DoctorAward extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'doctor_awards';

    protected $fillable = [
        'clinic_id',
        'clinic_staff_id',
        'title',
        'organization',
        'year',
    ];

    protected $casts = [
        'year' => 'integer',
    ];

    /**
     * Relationship: Award belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: Award belongs to Doctor (ClinicStaff).
     */
    public function doctor()
    {
        return $this->belongsTo(ClinicStaff::class, 'clinic_staff_id');
    }
}
