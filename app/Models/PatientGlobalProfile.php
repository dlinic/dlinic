<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PatientGlobalProfile extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'patient_global_profiles';

    protected $fillable = [
        'phone',
        'name',
        'email',
        'password',
        'age',
        'gender',
        'terms_accepted_at',
        'phone_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
        'terms_accepted_at' => 'datetime',
        'phone_verified_at' => 'datetime',
    ];

    /**
     * Relationship: PatientGlobalProfile has many Patient records (across different workspace clinics).
     */
    public function patients()
    {
        return $this->hasMany(Patient::class, 'global_profile_id');
    }
}
