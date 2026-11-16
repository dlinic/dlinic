<?php

namespace Modules\Clinic\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Clinic;
use Modules\Appointment\Models\Appointment;
use Modules\Appointment\Models\Schedule;
use Modules\Appointment\Models\ScheduleException;
use Modules\Appointment\Models\Service;
use Modules\ClinicVideo\Models\ClinicVideo;

class Branch extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Clinic\Database\Factories\BranchFactory::new();
    }

    use HasFactory, BelongsToTenant;

    protected $table = 'branches';

    protected $fillable = [
        'clinic_id',
        'name',
        'phone',
        'address',
        'google_maps_url',
        'latitude',
        'longitude',
        'status',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    /**
     * Relationship: Branch belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: Branch has many Staff members.
     */
    public function staff()
    {
        return $this->belongsToMany(ClinicStaff::class, 'staff_branches')->withTimestamps();
    }

    /**
     * Relationship: Branch has many Schedules.
     */
    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }

    /**
     * Relationship: Branch has many ScheduleExceptions.
     */
    public function scheduleExceptions()
    {
        return $this->hasMany(ScheduleException::class);
    }

    /**
     * Relationship: Branch has many Services.
     */
    public function services()
    {
        return $this->hasMany(Service::class);
    }

    /**
     * Relationship: Branch has many Appointments.
     */
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * Relationship: Branch has many ClinicVideos.
     */
    public function videos()
    {
        return $this->hasMany(ClinicVideo::class);
    }
}
