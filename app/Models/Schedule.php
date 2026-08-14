<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    use HasFactory;

    protected $table = 'schedules';

    protected $fillable = [
        'branch_id',
        'clinic_staff_id',
        'day_of_week',
        'start_time',
        'end_time',
        'slot_duration',
        'is_active',
    ];

    protected $casts = [
        'day_of_week' => 'integer',
        'slot_duration' => 'integer',
        'is_active' => 'boolean',
    ];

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
