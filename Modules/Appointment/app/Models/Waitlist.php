<?php

namespace Modules\Appointment\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Clinic;
use App\Models\Branch;
use App\Models\Patient;
use App\Models\Service;

class Waitlist extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'waitlist';

    protected $fillable = [
        'clinic_id',
        'branch_id',
        'patient_id',
        'service_id',
        'preferred_date',
        'status',
    ];

    protected $casts = [
        'preferred_date' => 'date',
    ];

    /**
     * Relationship: Waitlist belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: Waitlist belongs to Branch.
     */
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Relationship: Waitlist belongs to Patient.
     */
    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * Relationship: Waitlist belongs to Service.
     */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
