<?php

namespace Modules\Appointment\Models;

use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicStaff;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;
use App\Traits\HasLocalizedAttributes;

class ScheduleException extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Appointment\Database\Factories\ScheduleExceptionFactory::new();
    }

    use HasFactory, BelongsToTenant, HasLocalizedAttributes;

    protected $table = 'schedule_exceptions';

    protected $fillable = [
        'clinic_id',
        'branch_id',
        'clinic_staff_id',
        'date',
        'is_closed',
        'start_time',
        'end_time',
        'capacity',
        'reason',
        'reason_en',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['reason'];

    protected $casts = [
        'date' => 'date',
        'is_closed' => 'boolean',
        'capacity' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (ScheduleException $exception) {
            if (empty($exception->clinic_id)) {
                if ($exception->branch_id) {
                    $exception->clinic_id = Branch::withoutGlobalScopes()
                        ->where('id', $exception->branch_id)
                        ->value('clinic_id');
                } elseif ($exception->clinic_staff_id) {
                    $exception->clinic_id = ClinicStaff::withoutGlobalScopes()
                        ->where('id', $exception->clinic_staff_id)
                        ->value('clinic_id');
                }
            }
        });
    }

    /**
     * Relationship: ScheduleException belongs to Branch.
     */
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Relationship: ScheduleException belongs to ClinicStaff.
     */
    public function staff()
    {
        return $this->belongsTo(ClinicStaff::class, 'clinic_staff_id');
    }
}
