<?php

namespace Modules\Appointment\Models;

use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicStaff;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class Schedule extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Appointment\Database\Factories\ScheduleFactory::new();
    }

    use HasFactory, BelongsToTenant;

    protected $table = 'schedules';

    protected $fillable = [
        'clinic_id',
        'branch_id',
        'clinic_staff_id',
        'day_of_week',
        'start_time',
        'end_time',
        'slot_duration',
        'capacity',
        'is_active',
    ];

    protected $casts = [
        'day_of_week' => 'string',
        'slot_duration' => 'integer',
        'capacity' => 'integer',
        'is_active' => 'boolean',
    ];

    protected $appends = [
        'day_name',
        'day_number',
    ];

    protected static function booted(): void
    {
        // A slot may not be shorter than any service offered in it (fixed-slot clinics only).
        static::saving(function (Schedule $schedule) {
            if ($schedule->isDirty(['slot_duration', 'is_active', 'branch_id'])) {
                \App\Support\ServiceSlotFit::guardSchedule($schedule);
            }
        });

        static::creating(function (Schedule $schedule) {
            if (empty($schedule->clinic_id)) {
                if ($schedule->branch_id) {
                    $schedule->clinic_id = Branch::withoutGlobalScopes()
                        ->where('id', $schedule->branch_id)
                        ->value('clinic_id');
                } elseif ($schedule->clinic_staff_id) {
                    $schedule->clinic_id = ClinicStaff::withoutGlobalScopes()
                        ->where('id', $schedule->clinic_staff_id)
                        ->value('clinic_id');
                }
            }
        });
    }

    public const DAYS_TO_NUM = [
        'sunday' => 1,
        'monday' => 2,
        'tuesday' => 3,
        'wednesday' => 4,
        'thursday' => 5,
        'friday' => 6,
        'saturday' => 7,
    ];

    /**
     * Get day name as lowercase string ('sunday', 'monday', etc.).
     */
    public function getDayNameAttribute(): ?string
    {
        return $this->day_of_week ? strtolower($this->day_of_week) : null;
    }

    /**
     * Get day number from 1 to 7 (1 = Sunday ... 7 = Saturday).
     */
    public function getDayNumberAttribute(): ?int
    {
        if (! $this->day_of_week) {
            return null;
        }

        $key = strtolower($this->day_of_week);

        return self::DAYS_TO_NUM[$key] ?? null;
    }

    /**
     * Relationship: Schedule belongs to Branch.
     */
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Relationship: Schedule belongs to ClinicStaff (doctor).
     */
    public function staff()
    {
        return $this->belongsTo(ClinicStaff::class, 'clinic_staff_id');
    }
}
