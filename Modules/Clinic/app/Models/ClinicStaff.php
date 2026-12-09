<?php

namespace Modules\Clinic\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\BelongsToTenant;
use App\Traits\HasLocalizedAttributes;
use App\Models\Clinic;
use Modules\Appointment\Models\Appointment;
use Modules\Appointment\Models\Schedule;
use Modules\Appointment\Models\ScheduleException;
use Modules\Chat\Models\ChatConversation;
use Modules\Notification\Models\DeviceToken;
use Modules\Auth\Models\PatientOtp;

class ClinicStaff extends Authenticatable implements \Illuminate\Contracts\Translation\HasLocalePreference
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Clinic\Database\Factories\ClinicStaffFactory::new();
    }

    use HasApiTokens, HasFactory, Notifiable, BelongsToTenant, HasLocalizedAttributes;

    protected $table = 'clinic_staff';

    /**
     * Keep newly-created staff accounts active unless callers explicitly
     * disable them. This also keeps older tenant schemas with a nullable
     * is_active column aligned with the current model contract.
     */
    protected $attributes = [
        'is_active' => true,
        'kyc_status' => 'approved',
        'must_change_password' => false,
    ];

    protected static function booted(): void
    {
        static::saved(static function (ClinicStaff $staff): void {
            if ($staff->staff_type === 'doctor' || $staff->getOriginal('staff_type') === 'doctor') {
                \Modules\Clinic\Services\DoctorKycService::forgetStatsCache();
            }
        });

        static::deleted(static function (ClinicStaff $staff): void {
            if ($staff->staff_type === 'doctor') {
                \Modules\Clinic\Services\DoctorKycService::forgetStatsCache();
            }
        });
    }

    protected $fillable = [
        'clinic_id',
        'role_id',
        'staff_type',
        'name',
        'name_en',
        'title',
        'title_en',
        'specialty',
        'specialty_en',
        'experience_years',
        'featured_certificate',
        'featured_certificate_en',
        'memberships',
        'memberships_en',
        'bio',
        'bio_en',
        'avatar',
        'phone',
        'email',
        'password',
        'must_change_password',
        'password_changed_at',
        'is_active',
        'last_login_at',
        'locale',
        'theme_mode',
        'medical_syndicate_number',
        'syndicate_card_path',
        'medical_license_number',
        'medical_license_path',
        'facility_license_path',
        'kyc_status',
        'kyc_notes',
        'kyc_verified_at',
        'kyc_verified_by',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['name', 'title', 'specialty', 'featured_certificate', 'memberships', 'bio'];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'must_change_password' => 'boolean',
        'experience_years' => 'integer',
        'last_login_at' => 'datetime',
        'password_changed_at' => 'datetime',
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
        return $this->hasMany(Schedule::class, 'clinic_staff_id');
    }

    /**
     * Format staff working schedules into a human-readable Arabic string.
     */
    public function formatWorkingShift(): string
    {
        $schedules = $this->relationLoaded('schedules')
            ? $this->schedules->where('is_active', true)
            : $this->schedules()->where('is_active', true)->get();

        if ($schedules->isEmpty()) {
            if ($this->relationLoaded('branches') && $this->branches->isNotEmpty()) {
                $branchNames = $this->branches->pluck('name')->implode('، ');
                return 'حسب جدول الفروع (' . $branchNames . ')';
            }
            return 'مواعيد العمل: غير محددة';
        }

        $daysOrder = [
            'saturday'  => 1,
            'sunday'    => 2,
            'monday'    => 3,
            'tuesday'   => 4,
            'wednesday' => 5,
            'thursday'  => 6,
            'friday'    => 7,
        ];

        $daysArabic = [
            'saturday'  => 'السبت',
            'sunday'    => 'الأحد',
            'monday'    => 'الإثنين',
            'tuesday'   => 'الثلاثاء',
            'wednesday' => 'الأربعاء',
            'thursday'  => 'الخميس',
            'friday'    => 'الجمعة',
        ];

        $formatTimeArabic = function (?string $time): string {
            if (empty($time)) {
                return '';
            }
            try {
                $dt = \Carbon\Carbon::parse($time);
                $period = $dt->format('A') === 'AM' ? 'ص' : 'م';
                return $dt->format('h:i') . ' ' . $period;
            } catch (\Throwable $e) {
                return $time;
            }
        };

        $timeGroups = [];
        foreach ($schedules as $sched) {
            $dayKey = strtolower((string) $sched->day_of_week);
            $startFormatted = $formatTimeArabic($sched->start_time);
            $endFormatted = $formatTimeArabic($sched->end_time);
            $timeRange = $startFormatted . ' - ' . $endFormatted;

            $timeGroups[$timeRange][] = $dayKey;
        }

        $formattedParts = [];
        foreach ($timeGroups as $timeRange => $days) {
            $uniqueDays = array_values(array_unique($days));
            usort($uniqueDays, fn ($a, $b) => ($daysOrder[$a] ?? 99) <=> ($daysOrder[$b] ?? 99));

            if (count($uniqueDays) === 7) {
                $daysSummary = 'يومياً';
            } elseif (count($uniqueDays) === 6 && !in_array('friday', $uniqueDays, true)) {
                $daysSummary = 'السبت - الخميس';
            } elseif (count($uniqueDays) === 5 && !in_array('friday', $uniqueDays, true) && !in_array('saturday', $uniqueDays, true)) {
                $daysSummary = 'الأحد - الخميس';
            } else {
                $daysSummary = implode('، ', array_map(fn ($d) => $daysArabic[$d] ?? $d, $uniqueDays));
            }

            $formattedParts[] = $timeRange . ' (' . $daysSummary . ')';
        }

        return implode(' | ', $formattedParts);
    }

    /**
     * Accessor: formatted working shift.
     */
    public function getShiftAttribute(): string
    {
        return $this->formatWorkingShift();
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
    /**
     * Database notifications live in the central database, not the clinic one.
     */
    public function notifications()
    {
        return $this->morphMany(\App\Models\CentralDatabaseNotification::class, 'notifiable')->latest();
    }

    public function hasPermission(string $permissionKey): bool
    {
        if ($this->staff_type === 'doctor') {
            return true;
        }

        if (!$this->relationLoaded('role')) {
            // The staff record is authoritative for its own clinic, so the role is
            // read by that clinic_id even when the request resolved no tenant.
            $clinicId = $this->clinic_id;
            $this->load([
                'role' => fn ($query) => $query
                    ->withoutGlobalScope(\App\Scopes\TenantScope::class)
                    ->where('clinic_id', $clinicId),
                'role.permissions',
            ]);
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
            return \Modules\Clinic\Models\ClinicFeature::withoutGlobalScope(\App\Scopes\TenantScope::class)
                ->where('clinic_id', $this->clinic_id)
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
        return $this->hasMany(\Modules\Clinic\Models\DoctorCertificate::class, 'clinic_staff_id');
    }

    /**
     * Relationship: Doctor has many awards and honors.
     */
    public function awards()
    {
        return $this->hasMany(\Modules\Clinic\Models\DoctorAward::class, 'clinic_staff_id');
    }

    /**
     * Relationship: Doctor has many payout withdrawal requests.
     */
    public function payoutRequests()
    {
        return $this->hasMany(\Modules\Clinic\Models\DoctorPayoutRequest::class, 'clinic_staff_id');
    }

    /**
     * Accessor: Get avatar full URL or default placeholder.
     */
    public function getAvatarUrlAttribute(): string
    {
        if (! empty($this->avatar) && ! str_contains($this->avatar, 'default-doctor.svg')) {
            if (str_starts_with($this->avatar, 'http')) {
                return $this->avatar;
            }
            $cleanPath = ltrim($this->avatar, '/');
            $storageConfig = app(\App\Services\Storage\StorageConfigService::class);
            if ($storageConfig->publicDisk() === 'r2_public' && ! \Illuminate\Support\Facades\Storage::disk('public')->exists($cleanPath)) {
                return (string) $storageConfig->publicUrl($cleanPath, 'r2_public');
            }

            return asset($cleanPath);
        }

        if ($this->staff_type === 'doctor') {
            return asset('images/default-doctor.svg');
        }

        return asset('images/default-doctor.svg');
    }

    /**
     * Check if staff member is a doctor.
     */
    public function isDoctor(): bool
    {
        return $this->staff_type === 'doctor';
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

    /**
     * The language the app speaks to this staff member in (notifications, pushes).
     * Arabic unless the clinic allows English and the staff member chose it.
     */
    public function preferredLocale(): string
    {
        $multiLanguage = app(\Modules\Clinic\Services\ClinicFeatureService::class)->isMultiLanguageEnabled();

        return $multiLanguage && in_array($this->locale ?? null, ['ar', 'en'], true) ? $this->locale : 'ar';
    }
}
