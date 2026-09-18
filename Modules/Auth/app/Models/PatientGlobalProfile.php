<?php

namespace Modules\Auth\Models;

use App\Traits\BelongsToCentral;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Modules\Patient\Models\Patient;

class PatientGlobalProfile extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, BelongsToCentral;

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
