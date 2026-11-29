<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Traits\BelongsToCentral;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, BelongsToCentral;

    /**
     * The attributes that are mass assignable.
     *
     * Sensitive attributes such as is_super_admin, is_suspended, suspended_at,
     * suspended_reason, email_verified_at, and remember_token are intentionally
     * excluded to prevent privilege escalation via mass assignment.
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
            if (empty($user->uuid)) {
                $user->uuid = (string) \Illuminate\Support\Str::uuid();
            }
        });
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_super_admin'    => 'boolean',
            'is_suspended'      => 'boolean',
            'suspended_at'      => 'datetime',
        ];
    }

    /**
     * Check if user is a platform super administrator.
     */
    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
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
