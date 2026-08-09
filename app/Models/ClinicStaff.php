<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class ClinicStaff extends Authenticatable
{
    use HasFactory, HasApiTokens;

    protected $table = 'clinic_staff';

    protected $guarded = ['id'];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'permissions' => 'array',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function branches()
    {
        return $this->belongsToMany(Branch::class, 'staff_branches', 'staff_id', 'branch_id');
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class, 'staff_id');
    }

    public function scheduleExceptions()
    {
        return $this->hasMany(ScheduleException::class, 'staff_id');
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'staff_id');
    }

    public function waitlists()
    {
        return $this->hasMany(Waitlist::class, 'staff_id');
    }

    public function videos()
    {
        return $this->hasMany(ClinicVideo::class, 'uploaded_by');
    }

    public function chatConversations()
    {
        return $this->hasMany(ChatConversation::class, 'staff_id');
    }

    public function videoCalls()
    {
        return $this->hasMany(VideoCall::class, 'staff_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'staff_id');
    }

}
