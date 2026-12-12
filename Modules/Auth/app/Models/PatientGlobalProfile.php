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
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Auth\Database\Factories\PatientGlobalProfileFactory::new();
    }

    use HasApiTokens, HasFactory, Notifiable, BelongsToCentral, \App\Models\Concerns\HasIdentityDocument;

    protected $table = 'patient_global_profiles';

    protected $fillable = [
        'phone',
        'name',
        'email',
        'password',
        'birth_date',
        'age',
        'gender',
        'terms_accepted_at',
        'phone_verified_at',
        'locale',
        'theme_mode',
    ];

    /** Family members this account manages. */
    public function familyMemberLinks()
    {
        return $this->hasMany(\App\Models\Family\PatientFamilyLink::class, 'guardian_profile_id');
    }

    /** Accounts managing this profile. */
    public function guardianLinks()
    {
        return $this->hasMany(\App\Models\Family\PatientFamilyLink::class, 'member_profile_id');
    }

    /** A profile added by the family that nobody has signed up to yet (no password to log in with). */
    public function isManagedOnly(): bool
    {
        return trim((string) $this->getRawOriginal('password')) === '';
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
        'birth_date' => 'date',
        'age' => 'integer',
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
