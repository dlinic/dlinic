<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Patient extends Authenticatable
{
    use HasFactory, HasApiTokens;

    protected $table = 'patients';

    protected $guarded = ['id'];

    protected $hidden = [
        'remember_token',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function waitlists()
    {
        return $this->hasMany(Waitlist::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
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

    public function deviceTokens()
    {
        return $this->morphMany(DeviceToken::class, 'tokenable');
    }

}
