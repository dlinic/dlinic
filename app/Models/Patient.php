<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Patient extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'patients';

    protected $fillable = [
        'clinic_id',
        'name',
        'phone',
        'phone_verified_at',
        'date_of_birth',
        'gender',
        'address',
        'medical_history',
        'allergies',
    ];

    protected $hidden = [
        'remember_token',
    ];

    protected $casts = [
        'phone_verified_at' => 'datetime',
        'date_of_birth' => 'date',
    ];

    /**
     * Relationship: Patient belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}
