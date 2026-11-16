<?php

namespace Modules\ClinicVideo\Models;

use App\Models\Clinic;
use Modules\Patient\Models\Patient;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicVideoSave extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'clinic_video_saves';

    protected $fillable = [
        'clinic_id',
        'clinic_video_id',
        'patient_id',
    ];

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(ClinicVideo::class, 'clinic_video_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }
}
