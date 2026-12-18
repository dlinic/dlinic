<?php

namespace App\Models;

use App\Traits\BelongsToCentral;
use App\Traits\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Appointment\Models\ClinicCoupon;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;
use Modules\Clinic\Models\Package;
use Modules\Clinic\Models\Specialty;
use Modules\Payment\Models\ClinicBilling;

class Clinic extends Model
{
    use BelongsToCentral, HasFactory, HasLocalizedAttributes, \App\Traits\GeneratesUniqueSlug;

    protected function slugFallback(): string { return 'clinic'; }

    protected $table = 'clinics';

    protected $guarded = ['id', 'deletion_manifest'];

    protected $hidden = ['deletion_manifest'];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['name', 'doctor_name', 'description'];

    /**
     * Get the physical database name for this clinic.
     */
    public function getDatabaseName(): string
    {
        if (! empty($this->database_name)) {
            return $this->database_name;
        }

        return config('tenancy.default_tenant_database', 'dlinic_app');
    }

    protected $casts = [
        'starts_at' => 'date',
        'ends_at' => 'date',
        'archived_at' => 'datetime',
        'subscription_suspended_at' => 'datetime',
        'write_frozen_at' => 'datetime',
        'deletion_manifest' => 'array',
        'is_trial' => 'boolean',
        'trial_started_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'trial_expired_at' => 'datetime',
        'trial_converted_at' => 'datetime',
        'trial_archive_warned_at' => 'datetime',
        'trial_purge_warned_at' => 'datetime',
        'awaiting_kyc_activation' => 'boolean',
        'awaiting_kyc_billing_id' => 'integer',
    ];

    public function isTrial(): bool
    {
        return (bool) ($this->is_trial ?? false);
    }

    public function isAwaitingKycActivation(): bool
    {
        return (bool) ($this->awaiting_kyc_activation ?? false);
    }

    public function isExpiredTrial(): bool
    {
        if (! $this->isTrial()) {
            return false;
        }

        if ($this->trial_expired_at !== null) {
            return true;
        }

        if ($this->trial_ends_at === null) {
            return false;
        }

        return $this->trial_ends_at->copy()->startOfDay()->lte(now()->startOfDay());
    }

    public function isActiveTrial(): bool
    {
        return $this->isTrial()
            && ! $this->isAwaitingKycActivation()
            && $this->status === 'active'
            && ! $this->isExpiredTrial();
    }

    public function trialDayNumber(): ?int
    {
        if (! $this->isTrial() || $this->trial_started_at === null) {
            return null;
        }

        $start = $this->trial_started_at->copy()->startOfDay();
        $today = now()->startOfDay();

        return max(1, (int) $start->diffInDays($today, false) + 1);
    }

    public function trialDaysRemaining(): ?int
    {
        if (! $this->isTrial() || $this->trial_ends_at === null) {
            return null;
        }

        $today = now()->startOfDay();
        $end = $this->trial_ends_at->copy()->startOfDay();

        return max(0, (int) $today->diffInDays($end, false));
    }

    /**
     * Trial clinics and clinics awaiting KYC activation after payment are strictly hidden from patients.
     */
    public function isHiddenFromPatients(): bool
    {
        return $this->isTrial() || $this->isAwaitingKycActivation();
    }

    public function scopeVisibleToPatients($query)
    {
        return $query
            ->where(function ($q): void {
                $q->where('is_trial', false)->orWhereNull('is_trial');
            })
            ->where(function ($q): void {
                $q->where('awaiting_kyc_activation', false)->orWhereNull('awaiting_kyc_activation');
            });
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * Archived and closed: by an admin, not an ended free trial the system archived after 90 days
     * (that one comes back when the doctor subscribes).
     */
    public function isArchivedByAdmin(): bool
    {
        return $this->archived_at !== null && $this->archive_reason !== 'trial_expired';
    }

    public function isWriteFrozen(): bool
    {
        return $this->write_frozen_at !== null;
    }

    public function databaseMigrations()
    {
        return $this->hasMany(ClinicDatabaseMigration::class);
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeMatchingWorkspaceCode($query, string $code)
    {
        $variants = array_values(array_unique([$code, mb_strtoupper($code), mb_strtolower($code)]));
        return $query->where(function ($query) use ($variants, $code): void {
            $query->whereIn('workspace_short_code', $variants)
                ->orWhereRaw('LOWER(workspace_short_code) = ?', [mb_strtolower($code)]);
        });
    }

    /**
     * Auto-generate slug on model creating event.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($clinic) {
            if (empty($clinic->slug)) {
                $clinic->generateSlug('clinic');
            }

            if ($clinic->app_type === 'workspace') {
                if (empty($clinic->workspace_qr_token)) {
                    $clinic->workspace_qr_token = Str::random(64);
                }
                if (empty($clinic->workspace_short_code)) {
                    do {
                        $shortCode = strtoupper(Str::random(6));
                    } while (static::where('workspace_short_code', $shortCode)->exists());
                    $clinic->workspace_short_code = $shortCode;
                }
            }
        });
    }

    /**
     * Helper: Get Doctor Owner staff member.
     */
    public function doctorOwner()
    {
        return $this->staff()
            ->withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->where('clinic_id', $this->id)
            ->where('staff_type', 'doctor')
            ->orderBy('id')
            ->first();
    }

    /**
     * Relationship: Get active subscription / billing (excludes add-on invoices).
     */
    public function activeSubscription()
    {
        return $this->hasOne(ClinicBilling::class)
            ->ofMany(['id' => 'max'], function ($query): void {
                $query->where(function ($q): void {
                    $q->where('invoice_type', ClinicBilling::TYPE_SUBSCRIPTION)
                        ->orWhereNull('invoice_type');
                });
            });
    }

    /**
     * Helper: Get active current package (preferring the latest paid subscription).
     */
    public function currentPackage()
    {
        $paidSubscription = ClinicBilling::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->subscriptions()
            ->where('clinic_id', $this->id)
            ->where('payment_status', 'paid')
            ->with('package')
            ->orderByDesc('ends_at')
            ->orderByDesc('id')
            ->first();

        if ($paidSubscription && $paidSubscription->package) {
            return $paidSubscription->package;
        }

        $activeSub = $this->activeSubscription()
            ->withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->first();

        return $activeSub ? $activeSub->package : null;
    }

    /**
     * Collect all operational, financial, and historical records that prevent hard-deleting the clinic.
     *
     * @return array<string, array{label: string, count: int}>
     */
    public function getDeletionBlockers(): array
    {
        $checks = [
            'appointments' => [
                'label' => 'مواعيد وحجوزات',
                'model' => Appointment::class,
                'with_trashed' => false,
            ],
            'patients' => [
                'label' => 'سجلات مرضى (بما فيها المحذوفة منطقياً)',
                'model' => Patient::class,
                'with_trashed' => true,
            ],
            'billings' => [
                'label' => 'فواتير واشتراكات مالية',
                'model' => ClinicBilling::class,
                'with_trashed' => false,
            ],
            'payments' => [
                'label' => 'معاملات دفع مالية',
                'model' => \Modules\Payment\Models\Payment::class,
                'with_trashed' => false,
            ],
            'support_tickets' => [
                'label' => 'تذاكر دعم وشكاوى',
                'model' => SupportTicket::class,
                'with_trashed' => false,
            ],
            'patient_disputes' => [
                'label' => 'نزاعات وشكاوى مرضى',
                'model' => \Modules\Patient\Models\PatientDispute::class,
                'with_trashed' => false,
            ],
            'prescriptions' => [
                'label' => 'وصفات طبية',
                'model' => \Modules\Patient\Models\Prescription::class,
                'with_trashed' => false,
            ],
            'lab_reports' => [
                'label' => 'تقارير وتحاليل طبية',
                'model' => \Modules\Patient\Models\LabReport::class,
                'with_trashed' => false,
            ],
            'reviews' => [
                'label' => 'تقييمات ومراجعات',
                'model' => Review::class,
                'with_trashed' => false,
            ],
            'conversations' => [
                'label' => 'محادثات طبية',
                'model' => ChatConversation::class,
                'with_trashed' => false,
            ],
            'video_calls' => [
                'label' => 'مكالمات فيديو',
                'model' => \Modules\VideoCall\Models\VideoCall::class,
                'with_trashed' => false,
            ],
            'doctor_payout_requests' => [
                'label' => 'طلبات سحب مستحقات',
                'model' => \Modules\Clinic\Models\DoctorPayoutRequest::class,
                'with_trashed' => false,
            ],
        ];

        $blockers = [];

        foreach ($checks as $key => $meta) {
            $modelClass = $meta['model'];
            /** @var Model $instance */
            $instance = new $modelClass();
            $connection = $instance->getConnectionName();
            $table = $instance->getTable();

            if (! \App\Support\SchemaCache::hasTable($table, $connection)) {
                continue;
            }

            $query = $modelClass::withoutGlobalScopes()->where('clinic_id', $this->id);
            if ($meta['with_trashed'] && method_exists($query, 'withTrashed')) {
                $query->withTrashed();
            }

            $count = (int) $query->count();
            if ($count > 0) {
                $blockers[$key] = [
                    'label' => __($meta['label']),
                    'count' => $count,
                ];
            }
        }

        return $blockers;
    }

    /**
     * Helper: Check if clinic has active or historical operational/financial data.
     */
    public function hasOperationalData(): bool
    {
        return $this->getDeletionBlockers() !== [];
    }

    /**
     * Relationship: Clinic belongs to Master Admin User.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relationship: Clinic belongs to Specialty.
     */
    public function specialty()
    {
        return $this->belongsTo(Specialty::class);
    }

    /**
     * Relationship: Clinic belongs to many Features.
     */
    public function features()
    {
        return $this->belongsToMany(Feature::class, 'clinic_features')
            ->withPivot(['is_enabled', 'is_active', 'price', 'enabled_at', 'disabled_at'])
            ->withTimestamps();
    }

    /**
     * Relationship: Clinic has many ClinicFeatures.
     */
    public function clinicFeatures()
    {
        return $this->hasMany(ClinicFeature::class);
    }

    /**
     * Relationship: Clinic has one payment gateway config (e.g. Paymob).
     */
    public function paymentGateway()
    {
        return $this->hasOne(ClinicPaymentGateway::class);
    }

    /**
     * Relationship: Clinic has many doctor-scoped payment gateway configs.
     */
    public function paymentGateways()
    {
        return $this->hasMany(ClinicPaymentGateway::class);
    }

    /**
     * Relationship: Clinic has many ClinicCoupons.
     */
    public function coupons()
    {
        return $this->hasMany(ClinicCoupon::class);
    }

    /**
     * Sign-in address of the clinic web dashboard ({slug}.{portal domain}/login), or null when
     * the clinic does not have the feature. The scheme and port follow the current request.
     */
    public function webDashboardUrl(): ?string
    {
        $domain = trim((string) config('tenancy.web_portal_domain', ''));
        if ($domain === '' || blank($this->slug) || ! $this->hasFeature('clinic-web-dashboard')) {
            return null;
        }

        $request = request();
        $port = (int) $request->getPort();
        $portSuffix = $port && ! in_array($port, [80, 443], true) ? ':'.$port : '';

        return $request->getScheme().'://'.$this->slug.'.'.$domain.$portSuffix.'/login';
    }

    /**
     * Check if a specific feature is enabled and active for the clinic.
     */
    public function hasFeature(string $featureKey): bool
    {
        $aliases = [
            'telehealth' => 'video-consultations',
            'store' => 'clinic-store',
            'chat' => 'medical-chat',
            'queue' => 'smart-queue',
        ];

        $lookupKey = $aliases[$featureKey] ?? $featureKey;

        if ($lookupKey === 'clinic-store') {
            // The clinic store was removed from the product.
            return false;
        }

        $feature = Feature::where('key', $lookupKey)->first();
        if (! $feature && isset($aliases[$featureKey])) {
            $feature = Feature::where('key', $featureKey)->first();
        }

        if (! $feature) {
            $flipped = array_search($featureKey, $aliases, true);
            if ($flipped) {
                $feature = Feature::where('key', $flipped)->first();
            }
        }

        if (! $feature) {
            return false;
        }

        // Trial preview: show all active platform features without writing rows to clinic_features.
        if ($this->isTrial() && ! $this->isAwaitingKycActivation()) {
            return (bool) ($feature->is_active ?? true);
        }

        $query = $this->clinicFeatures()
            ->where('feature_id', $feature->id)
            ->where('is_enabled', true);

        if (\App\Support\SchemaCache::hasColumn('clinic_features', 'is_active', (new ClinicFeature())->getConnectionName())) {
            $query->where('is_active', true);
        }

        return $query->exists();
    }

    /**
     * Check whether the clinic has enabled online payments as a feature.
     * Actual payment availability is resolved per doctor from that doctor's own gateway record.
     */
    public function hasOnlinePaymentsEnabled(): bool
    {
        try {
            return $this->hasFeature('online-payments');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Check if video consultations (telehealth) feature is enabled for the clinic.
     */
    public function hasVideoConsultationsEnabled(): bool
    {
        try {
            if ($this->isTrial() && ! $this->isAwaitingKycActivation()) {
                return $this->hasFeature('video-consultations');
            }

            // Models route to their own database (video settings and clinic features
            // live in the tenant one, the feature catalogue in the central one), so this
            // gives the same answer whether or not a clinic is set for the request.

            // 1. The clinic's own video settings must exist and be switched on.
            if (! \App\Support\TableCheck::exists('clinic_video_settings')) {
                return false;
            }
            $setting = \Modules\VideoCall\Models\ClinicVideoSetting::withoutGlobalScopes()
                ->where('clinic_id', $this->id)
                ->first();
            if (! $setting || ! (bool) $setting->is_enabled) {
                return false;
            }

            // 2. The clinic must have the video feature in its plan.
            if (\App\Support\TableCheck::exists('features') && \App\Support\TableCheck::exists('clinic_features')) {
                $featureId = \Modules\Clinic\Models\Feature::query()->where('key', 'video-consultations')->value('id');
                if ($featureId) {
                    $q = \Modules\Clinic\Models\ClinicFeature::withoutGlobalScopes()
                        ->where('clinic_id', $this->id)
                        ->where('feature_id', $featureId)
                        ->where('is_enabled', true);

                    $model = new \Modules\Clinic\Models\ClinicFeature;
                    if (\Illuminate\Support\Facades\Schema::connection($model->getConnectionName())->hasColumn($model->getTable(), 'is_active')) {
                        $q->where('is_active', true);
                    }

                    return $q->exists();
                }
            }

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Relationship: Clinic has many ClinicBillings.
     */
    public function billings()
    {
        return $this->hasMany(ClinicBilling::class);
    }

    /**
     * Relationship: Clinic has one ClinicApp build config.
     */
    public function app()
    {
        return $this->hasOne(ClinicApp::class);
    }

    /**
     * Alias for app relationship to maintain backward compatibility.
     */
    public function appConfig()
    {
        return $this->app();
    }

    /**
     * Relationship: Clinic has many Branches.
     */
    public function branches()
    {
        return $this->hasMany(Branch::class);
    }

    /**
     * Relationship: Clinic has many Services.
     */
    public function services()
    {
        return $this->hasMany(Service::class);
    }

    /**
     * Relationship: Clinic has many Roles.
     */
    public function roles()
    {
        return $this->hasMany(Role::class);
    }

    /**
     * Relationship: Clinic has many ClinicStaff members.
     */
    public function staff()
    {
        return $this->hasMany(ClinicStaff::class);
    }

    /**
     * Relationship: Clinic has many Patients.
     */
    public function patients()
    {
        return $this->hasMany(Patient::class);
    }

    /**
     * Relationship: Clinic has many Appointments.
     */
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * Relationship: Clinic has one Appointment Setting.
     */
    public function appointmentSetting()
    {
        return $this->hasOne(\Modules\Appointment\Models\ClinicAppointmentSetting::class);
    }

    /**
     * Relationship: Clinic has many ClinicVideos.
     */
    public function videos()
    {
        return $this->hasMany(ClinicVideo::class);
    }

    /**
     * Relationship: Clinic has many ChatConversations.
     */
    public function conversations()
    {
        return $this->hasMany(ChatConversation::class);
    }

    /**
     * Relationship: Clinic has many Reviews.
     */
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Relationship: Clinic has many ActivityLogs.
     */
    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Relationship: Clinic has many SupportTickets.
     */
    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class);
    }

    /**
     * Relationship: Clinic has many ClinicPolicies.
     */
    public function policies()
    {
        return $this->hasMany(\Modules\Clinic\Models\ClinicPolicy::class);
    }

    /**
     * Relationship: Clinic has one Terms and Conditions policy.
     */
    public function termsPolicy()
    {
        return $this->hasOne(\Modules\Clinic\Models\ClinicPolicy::class)
            ->where('type', \Modules\Clinic\Models\ClinicPolicy::TYPE_TERMS);
    }

    /**
     * Relationship: Clinic has one Privacy Policy.
     */
    public function privacyPolicy()
    {
        return $this->hasOne(\Modules\Clinic\Models\ClinicPolicy::class)
            ->where('type', \Modules\Clinic\Models\ClinicPolicy::TYPE_PRIVACY);
    }

    /**
     * Relationship: Clinic has one Refund Policy.
     */
    public function refundPolicy()
    {
        return $this->hasOne(\Modules\Clinic\Models\ClinicPolicy::class)
            ->where('type', \Modules\Clinic\Models\ClinicPolicy::TYPE_REFUND);
    }

    /**
     * Relationship: Clinic has one Contact Us record.
     */
    public function contactUsPolicy()
    {
        return $this->hasOne(\Modules\Clinic\Models\ClinicPolicy::class)
            ->where('type', \Modules\Clinic\Models\ClinicPolicy::TYPE_CONTACT);
    }

    /**
     * Relationship: Clinic has one About Us record.
     */
    public function aboutUsPolicy()
    {
        return $this->hasOne(\Modules\Clinic\Models\ClinicPolicy::class)
            ->where('type', \Modules\Clinic\Models\ClinicPolicy::TYPE_ABOUT);
    }

    /**
     * Relationship: Clinic has many Prescriptions.
     */
    public function prescriptions()
    {
        return $this->hasMany(\Modules\Patient\Models\Prescription::class, 'clinic_id');
    }

    /**
     * Get the resolved public URL for the clinic logo.
     */
    public function getLogoUrlAttribute(): ?string
    {
        if (empty($this->logo)) {
            return null;
        }

        if (filter_var($this->logo, FILTER_VALIDATE_URL)) {
            return $this->logo;
        }

        $cleanPath = ltrim($this->logo, '/');
        $storageConfig = app(\App\Services\Storage\StorageConfigService::class);
        if ($storageConfig->publicDisk() === 'r2_public' && ! \Illuminate\Support\Facades\Storage::disk('public')->exists($cleanPath)) {
            return $storageConfig->publicUrl($cleanPath, 'r2_public');
        }

        return '/storage/'.$cleanPath;
    }

    /**
     * Get the resolved WebP thumbnail URL for the clinic logo (with fallback to full logo URL).
     */
    public function getLogoThumbnailUrlAttribute(): ?string
    {
        return app(\App\Services\Storage\StorageConfigService::class)->resolvePublicThumbnailUrl($this->logo);
    }

    /**
     * IDs of clinics whose name or doctor name (Arabic or English) contains the search text.
     *
     * Admin search boxes use this instead of whereHas('clinic'): clinics live on the
     * central connection, so a whereHas sub-query from another connection breaks.
     *
     * @return list<int>
     */
    public static function idsMatchingSearch(string $search): array
    {
        $search = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($search));
        if ($search === '') {
            return [];
        }

        return static::query()
            ->where(function ($query) use ($search) {
                foreach (['name', 'name_en', 'doctor_name', 'doctor_name_en'] as $column) {
                    $query->orWhere($column, 'like', "%{$search}%");
                }
            })
            ->limit(500)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
