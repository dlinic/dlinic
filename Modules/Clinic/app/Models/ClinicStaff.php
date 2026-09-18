<?php

namespace Modules\Clinic\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\BelongsToTenant;
use App\Models\Clinic;
use App\Models\Appointment;
use App\Models\Schedule;
use Modules\Appointment\Models\ScheduleException;
use Modules\Chat\Models\ChatConversation;
use Modules\Notification\Models\DeviceToken;
use Modules\Auth\Models\PatientOtp;

class ClinicStaff extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, BelongsToTenant;

    protected $table = 'clinic_staff';

    protected $fillable = [
        'clinic_id',
        'role_id',
        'staff_type',
        'name',
        'phone',
        'email',
        'password',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_login_at' => 'datetime',
        'password' => 'hashed',
    ];

    /**
     * Relationship: ClinicStaff belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: ClinicStaff belongs to Role.
     */
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Relationship: ClinicStaff belongs to many Branches.
     */
    public function branches()
    {
        return $this->belongsToMany(Branch::class, 'staff_branches')->withTimestamps();
    }

    /**
     * Relationship: ClinicStaff has many Schedules.
     */
    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }

    /**
     * Relationship: ClinicStaff has many ScheduleExceptions.
     */
    public function scheduleExceptions()
    {
        return $this->hasMany(ScheduleException::class);
    }

    /**
     * Relationship: ClinicStaff (as doctor) has many Appointments.
     */
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * Relationship: ClinicStaff has many ChatConversations.
     */
    public function chatConversations()
    {
        return $this->hasMany(ChatConversation::class);
    }

    /**
     * Relationship: ClinicStaff has many DeviceTokens.
     */
    public function deviceTokens()
    {
        return $this->morphMany(DeviceToken::class, 'tokenable');
    }

    /**
     * Relationship: ClinicStaff has many PatientOtps (for password resets).
     */
    public function otps()
    {
        return $this->hasMany(PatientOtp::class, 'staff_id');
    }

    /**
     * Check if the staff member has a specific permission.
     * Doctors have all permissions.
     */
    public function hasPermission(string $permissionKey): bool
    {
        if ($this->staff_type === 'doctor') {
            return true;
        }

        if (!$this->relationLoaded('role')) {
            $this->load('role.permissions');
        }

        if (!$this->role) {
            return false;
        }

        $permission = $this->role->permissions
            ->where('is_active', true)
            ->where('key', $permissionKey)
            ->first();

        if (!$permission) {
            return false;
        }

        if ($permission->feature_id !== null) {
            return \App\Models\ClinicFeature::where('clinic_id', $this->clinic_id)
                ->where('feature_id', $permission->feature_id)
                ->where('is_enabled', true)
                ->exists();
        }

        return true;
    }
}
