<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Models;

use App\Models\Clinic;
use Modules\Patient\Models\Patient;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoryView extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'story_views';

    protected $fillable = [
        'clinic_id',
        'story_id',
        'patient_id',
        'ip_address',
        'user_agent',
    ];

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class, 'story_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }
}
