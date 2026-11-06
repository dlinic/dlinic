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

    /**
     * Keep newly-created staff accounts active unless callers explicitly
     * disable them. This also keeps older tenant schemas with a nullable
     * is_active column aligned with the current model contract.
     */
    protected $attributes = [
        'is_active' => true,
    ];

    protected $fillable = [
        'clinic_id',
        'role_id',
        'staff_type',
        'name',
        'title',
        'specialty',
        'experience_years',
        'featured_certificate',
        'bio',
        'avatar',
        'phone',
        'email',
        'password',
        'is_active',
        'last_login_at',
        'locale',
        'theme_mode',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'experience_years' => 'integer',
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

    /**
     * Relationship: Doctor has many academic certificates.
     */
    public function certificates()
    {
        return $this->hasMany(\App\Models\DoctorCertificate::class, 'clinic_staff_id');
    }

    /**
     * Relationship: Doctor has many awards and honors.
     */
    public function awards()
    {
        return $this->hasMany(\App\Models\DoctorAward::class, 'clinic_staff_id');
    }

    /**
     * Accessor: Get avatar full URL or default placeholder.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        if ($this->avatar) {
            if (filter_var($this->avatar, FILTER_VALIDATE_URL)) {
                return $this->avatar;
            }
            return asset('storage/' . $this->avatar);
        }

        return asset('images/default-doctor.svg');
    }

    /**
     * Relationship: ClinicStaff (Doctor) has many LabReports.
     */
    public function labReports()
    {
        return $this->hasMany(\Modules\Patient\Models\LabReport::class, 'doctor_id');
    }

    /**
     * Relationship: ClinicStaff (Doctor) has many Prescriptions.
     */
    public function prescriptions()
    {
        return $this->hasMany(\Modules\Patient\Models\Prescription::class, 'doctor_id');
    }

    /**
     * Relationship: ClinicStaff has many payment gateway configurations.
     */
    public function paymentGateways(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\Modules\Payment\Models\ClinicPaymentGateway::class, 'clinic_staff_id');
    }

    /**
     * Relationship: ClinicStaff active payment gateway.
     */
    public function activePaymentGateway(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(\Modules\Payment\Models\ClinicPaymentGateway::class, 'clinic_staff_id')->where('is_active', true);
    }
}
