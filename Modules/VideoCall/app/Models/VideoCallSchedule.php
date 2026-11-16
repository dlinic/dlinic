<?php

declare(strict_types=1);

namespace Modules\VideoCall\Models;

use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VideoCallSchedule extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'video_calls_schedules';

    protected $fillable = [
        'clinic_id',
        'clinic_staff_id',
        'day_of_week',
        'start_time',
        'end_time',
        'slot_duration',
        'is_active',
    ];

    protected $casts = [
        'day_of_week'   => 'string',
        'slot_duration' => 'integer',
        'is_active'     => 'boolean',
    ];

    protected $appends = [
        'day_name',
        'day_number',
    ];

    public const DAYS_TO_NUM = [
        'sunday'    => 1,
        'monday'    => 2,
        'tuesday'   => 3,
        'wednesday' => 4,
        'thursday'  => 5,
        'friday'    => 6,
        'saturday'  => 7,
    ];

    public function getDayNameAttribute(): ?string
    {
        return $this->day_of_week ? strtolower($this->day_of_week) : null;
    }

    public function getDayNumberAttribute(): ?int
    {
        if (!$this->day_of_week) {
            return null;
        }

        $key = strtolower($this->day_of_week);
        return self::DAYS_TO_NUM[$key] ?? null;
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function staff()
    {
        return $this->belongsTo(ClinicStaff::class, 'clinic_staff_id');
    }
}
