<?php

declare(strict_types=1);

namespace Modules\Patient\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class MedicationRefillRequest extends Model
{
    use BelongsToTenant;

    protected $table = 'medication_refill_requests';

    protected $fillable = ['clinic_id', 'patient_id', 'prescription_id', 'delivery_method', 'delivery_address', 'patient_note', 'status', 'reviewed_by', 'review_note', 'reviewed_at'];

    protected $casts = ['reviewed_at' => 'datetime'];

    public function prescription()
    {
        return $this->belongsTo(Prescription::class);
    }

    public function patient()
    {
        return $this->belongsTo(\Modules\Patient\Models\Patient::class)->withTrashed();
    }

    public function reviewedBy()
    {
        return $this->belongsTo(\Modules\Clinic\Models\ClinicStaff::class, 'reviewed_by');
    }
}
