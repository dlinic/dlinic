<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Spatie\Permission\Traits\HasRoles;
use App\Traits\BelongsToCentral;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Crypt;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, BelongsToCentral, HasRoles;

    protected $guard_name = 'web';

    protected function getDefaultGuardName(): string
    {
        return 'web';
    }

    /**
     * The attributes that are mass assignable.
     *
     * Sensitive attributes such as is_super_admin, role assignments,
     * is_suspended, suspended_at, suspended_reason, two_factor_secret,
     * two_factor_recovery_codes, two_factor_confirmed_at, email_verified_at,
     * and remember_token are intentionally excluded to prevent privilege
     * escalation via mass assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'locale',
        'theme_mode',
    ];

    /**
     * Get the route key for the model (uses uuid instead of ID).
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            $user->security_version = \Illuminate\Support\Str::random(64);
            if (empty($user->uuid)) {
                $user->uuid = (string) \Illuminate\Support\Str::uuid();
            }
        });

        static::updating(function (User $user) {
            if ($user->isDirty(['password', 'is_suspended', 'is_super_admin', 'two_factor_secret', 'two_factor_confirmed_at'])) {
                // Persist revocation atomically with the sensitive attributes.
                $user->security_version = \Illuminate\Support\Str::random(64);
                $user->remember_token = \Illuminate\Support\Str::random(60);
            }
        });
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'security_version',
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at'       => 'datetime',
            'password'                => 'hashed',
            'is_super_admin'          => 'boolean',
            'is_suspended'            => 'boolean',
            'suspended_at'            => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Check if user is a platform super administrator.
     */
    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    public function adminRoleLabel(): string
    {
        return $this->roles->pluck('name')->map(fn ($name) => $name === \App\Support\AdminAccess::ROOT_ROLE ? __('admins.super_admin') : $name)->implode('، ') ?: __('admins.no_roles');
    }

    /**
     * Check whether TOTP two-factor authentication is active and confirmed.
     */
    public function hasTwoFactorEnabled(): bool
    {
        // Confirmation records enrollment; unreadable credentials must never disable it.
        return ($this->attributes['two_factor_confirmed_at'] ?? null) !== null;
    }

    public function requiresTwoFactorRecovery(): bool
    {
        return $this->hasTwoFactorEnabled() && $this->decryptedTwoFactorSecret() === null;
    }

    /**
     * Decrypt the stored TOTP secret failing closed if missing or corrupt.
     */
    public function decryptedTwoFactorSecret(): ?string
    {
        $raw = $this->attributes['two_factor_secret'] ?? null;
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        try {
            $decrypted = Crypt::decryptString($raw);

            return preg_match('/\A[A-Z2-7]{2,}\z/i', $decrypted) === 1 ? $decrypted : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Decrypt stored recovery code hashes failing closed if missing or corrupt.
     *
     * @return list<string>
     */
    public function decryptedRecoveryCodeHashes(): array
    {
        $raw = $this->attributes['two_factor_recovery_codes'] ?? null;
        if (! is_string($raw) || $raw === '') {
            return [];
        }

        try {
            $decoded = json_decode(Crypt::decryptString($raw), true, 512, JSON_THROW_ON_ERROR);

            return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Backward-compatible alias for is_suspended.
     */
    public function getSuspendedAttribute(): bool
    {
        return (bool) ($this->attributes['is_suspended'] ?? false);
    }

    public function setSuspendedAttribute($value): void
    {
        $this->attributes['is_suspended'] = (bool) $value;
        if ($value && empty($this->attributes['suspended_at'])) {
            $this->attributes['suspended_at'] = now();
        } elseif (!$value) {
            $this->attributes['suspended_at'] = null;
            $this->attributes['suspended_reason'] = null;
        }
    }

    public function getSuspendAttribute(): bool
    {
        return $this->getSuspendedAttribute();
    }

    public function setSuspendAttribute($value): void
    {
        $this->setSuspendedAttribute($value);
    }



    /**
     * Get the identifier that will be stored in the JWT token.
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return an array with custom claims to be added to the JWT token.
     */
    public function getJWTCustomClaims()
    {
        return [];
    }

    /**
     * Relationship: User (Master Admin) created multiple clinics.
     */
    public function clinics()
    {
        return $this->hasMany(Clinic::class);
    }

    /**
     * Relationship: Support tickets assigned to this support user.
     */
    public function assignedSupportTickets()
    {
        return $this->hasMany(SupportTicket::class, 'assigned_to');
    }
}
