<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Clinic extends Model
{
    use HasFactory;

    protected $table = 'clinics';

    protected $guarded = ['id'];

    public function branches()
    {
        return $this->hasMany(Branch::class);
    }

    public function staff()
    {
        return $this->hasMany(ClinicStaff::class);
    }

    public function patients()
    {
        return $this->hasMany(Patient::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function waitlists()
    {
        return $this->hasMany(Waitlist::class);
    }

    public function videos()
    {
        return $this->hasMany(ClinicVideo::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function billings()
    {
        return $this->hasMany(ClinicBilling::class);
    }

    public function chatConversations()
    {
        return $this->hasMany(ChatConversation::class);
    }

    public function videoCalls()
    {
        return $this->hasMany(VideoCall::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

}
