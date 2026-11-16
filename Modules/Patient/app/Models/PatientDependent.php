<?php

declare(strict_types=1);

namespace Modules\Patient\Models;

use Modules\Patient\Models\Patient;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientDependent extends Model
{
    use BelongsToTenant;

    protected $table = 'patient_dependents';

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'name',
        'relationship',
        'age',
        'blood_type',
        'national_id',
        'medical_notes',
    ];

    protected $casts = [
        'age' => 'integer',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
