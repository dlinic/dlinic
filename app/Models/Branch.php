<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    use HasFactory;

    protected $table = 'branches';

    protected $guarded = ['id'];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function staff()
    {
        return $this->belongsToMany(ClinicStaff::class, 'staff_branches', 'branch_id', 'staff_id');
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }

    public function scheduleExceptions()
    {
        return $this->hasMany(ScheduleException::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function waitlists()
    {
        return $this->hasMany(Waitlist::class);
    }

}
