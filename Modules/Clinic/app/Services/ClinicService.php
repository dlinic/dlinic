<?php

namespace Modules\Clinic\Services;

use App\Models\ActivityLog;
use App\Models\Clinic;
use Modules\Clinic\Models\ClinicApp;
use Modules\Payment\Models\ClinicBilling;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Models\Feature;
use Modules\Clinic\Models\Package;
use Modules\Clinic\Models\Permission;
use Modules\Clinic\Models\Role;
use App\Services\ActivityLogService;
use App\Services\FileUploadService;
use App\Services\Tenancy\TenantDatabaseMigrationService;
use App\Services\Tenancy\TenantManager;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use App\Support\AdminAccess;
use App\Support\IndexableDate;
use Illuminate\Support\Arr;

class ClinicService
{
    /**
     * Mapping between incoming request file keys, ClinicStaff columns, and private KYC folders.
     *
     * @var array<string, array{column: string, folder: string}>
     */
    private const KYC_DOCUMENT_MAP = [
        'syndicate_card'   => ['column' => 'syndicate_card_path',   'folder' => 'kyc/syndicate'],
        'medical_license'  => ['column' => 'medical_license_path',  'folder' => 'kyc/licenses'],
        'facility_license' => ['column' => 'facility_license_path', 'folder' => 'kyc/facilities'],
    ];

    protected FileUploadService $fileUploadService;
    protected ActivityLogService $activityLogService;
    protected ?string $lastGeneratedDoctorPassword = null;
    protected bool $lastTemporaryPasswordDispatched = false;

    public function __construct(FileUploadService $fileUploadService, ActivityLogService $activityLogService)
    {
        $this->fileUploadService = $fileUploadService;
        $this->activityLogService = $activityLogService;
    }

    /**
     * Get the one-time temporary password generated during the last store() call.
     */
    public function getLastGeneratedDoctorPassword(): ?string
    {
        return $this->lastGeneratedDoctorPassword;
    }

    /**
     * Determine whether the last generated temporary password was dispatched via messaging.
     */
    public function wasLastTemporaryPasswordDispatched(): bool
    {
        return $this->lastTemporaryPasswordDispatched;
    }

    /**
     * Generate a cryptographically random temporary password meeting complexity rules.
     */
    public function generateTemporaryPassword(int $length = 12): string
    {
        $length = max(10, $length);
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghijkmnopqrstuvwxyz';
        $digits = '23456789';
        $symbols = '!@#$%&*';
        $all = $upper . $lower . $digits . $symbols;

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
            $symbols[random_int(0, strlen($symbols) - 1)],
        ];

        for ($i = count($chars); $i < $length; $i++) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }

    public const DROPDOWN_ALL_CACHE_KEY = 'admin_clinics_dropdown_all_v1';

    public const DROPDOWN_ACTIVE_CACHE_KEY = 'admin_clinics_dropdown_active_v1';

    /**
     * Return cached lightweight clinic options ([id, slug, name, name_en, doctor_name, doctor_name_en, database_name]) for admin dropdowns.
     *
     * @return \Illuminate\Support\Collection<int, object{id: int, slug: string, name: string, name_en: ?string, doctor_name: string, doctor_name_en: ?string, database_name: string}>
     */
    public function getDropdownOptions(bool $activeOnly = false): \Illuminate\Support\Collection
    {
        return collect($this->getDropdownRows($activeOnly))
            ->map(static fn (array $row): object => (object) $row);
    }

    /**
     * Return cached clinics hydrated as lightweight non-queried Clinic models (keyed by id) for Multi-DB relation hydration.
     *
     * @return \Illuminate\Support\Collection<int, Clinic>
     */
    public function getDropdownModels(bool $activeOnly = false): \Illuminate\Support\Collection
    {
        return collect($this->getDropdownRows($activeOnly))
            ->map(static function (array $row): Clinic {
                $clinic = (new Clinic())->forceFill($row);
                $clinic->exists = true;

                return $clinic;
            })
            ->keyBy('id');
    }

    /**
     * @return array<int, array{id: int, slug: string, name: string, name_en: ?string, doctor_name: string, doctor_name_en: ?string, database_name: string}>
     */
    private function getDropdownRows(bool $activeOnly = false): array
    {
        $cacheKey = $activeOnly ? self::DROPDOWN_ACTIVE_CACHE_KEY : self::DROPDOWN_ALL_CACHE_KEY;

        return Cache::remember($cacheKey, 600, static function () use ($activeOnly): array {
            $query = Clinic::query()
                ->select(['id', 'slug', 'name', 'name_en', 'doctor_name', 'doctor_name_en', 'database_name'])
                ->orderBy('name');

            if ($activeOnly) {
                $query->where('status', 'active');
            }

            return $query->get()
                ->map(static fn (Clinic $clinic): array => [
                    'id' => (int) $clinic->id,
                    'slug' => (string) ($clinic->slug ?? ''),
                    'name' => (string) $clinic->name,
                    'name_en' => $clinic->name_en,
                    'doctor_name' => (string) ($clinic->doctor_name ?? ''),
                    'doctor_name_en' => $clinic->doctor_name_en,
                    'database_name' => (string) ($clinic->database_name ?? ''),
                ])
                ->all();
        });
    }

    /**
     * Search clinics for Select2 AJAX autocomplete without loading the full table.
     *
     * @return array<int, array{id: int, text: string}>
     */
    public function searchDropdownOptions(?string $term, int $limit = 20): array
    {
        $limit = max(1, min(50, $limit));
        $query = Clinic::query()
            ->select(['id', 'name', 'doctor_name'])
            ->orderBy('name')
            ->limit($limit);

        $trimmed = trim((string) $term);
        if ($trimmed !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $trimmed);
            $query->where(function ($q) use ($escaped): void {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('doctor_name', 'like', "%{$escaped}%");
            });
        }

        return $query->get()
            ->map(static fn (Clinic $clinic): array => [
                'id' => (int) $clinic->id,
                'text' => $clinic->doctor_name
                    ? "{$clinic->name} ({$clinic->doctor_name})"
                    : (string) $clinic->name,
            ])
            ->values()
            ->all();
    }

    public static function forgetDropdownCaches(): void
    {
        Cache::forget(self::DROPDOWN_ALL_CACHE_KEY);
        Cache::forget(self::DROPDOWN_ACTIVE_CACHE_KEY);
    }

    /**
     * Get paginated clinics list with search and multi-criteria filters.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getPaginated(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $tenantManager = app(TenantManager::class);
        $isMultiDb = $tenantManager->isMultiDatabaseEnabled();

        $query = Clinic::query()
            ->select([
                'id', 'slug', 'name', 'name_en', 'doctor_name', 'doctor_name_en', 'doctor_phone',
                'logo', 'primary_color', 'app_type', 'database_name', 'status',
                'is_trial', 'trial_source', 'trial_started_at', 'trial_ends_at', 'trial_expired_at', 'trial_converted_at',
                'awaiting_kyc_activation', 'awaiting_kyc_billing_id',
                'starts_at', 'ends_at', 'specialty_id', 'user_id',
                'created_at', 'updated_at',
            ])
            ->with([
                'specialty:id,name,name_en',
                'user:id,name',
            ]);

        if (! $isMultiDb) {
            $query->with([
                'activeSubscription' => fn ($q) => $q->select([
                    'clinic_billing.id',
                    'clinic_billing.clinic_id',
                    'clinic_billing.package_id',
                ])->with('package:id,name,name_en'),
                'app:id,clinic_id,status',
            ]);
        }

        if (!empty($filters['search'])) {
            $search = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim((string) $filters['search']));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('doctor_name', 'like', "%{$search}%")
                  ->orWhere('doctor_phone', 'like', "%{$search}%")
                  ->orWhere('doctor_email', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['account_type'])) {
            match ($filters['account_type']) {
                'trial' => $query->where('is_trial', true)->where(fn ($q) => $q->where('awaiting_kyc_activation', false)->orWhereNull('awaiting_kyc_activation')),
                'awaiting_kyc' => $query->where('awaiting_kyc_activation', true),
                'trial_expired' => $query->where('is_trial', true)->whereNotNull('trial_expired_at'),
                'live' => $query->where(fn ($q) => $q->where('is_trial', false)->orWhereNull('is_trial'))
                    ->where(fn ($q) => $q->where('awaiting_kyc_activation', false)->orWhereNull('awaiting_kyc_activation')),
                default => null,
            };
        }

        if (!empty($filters['specialty_id'])) {
            $query->where('specialty_id', $filters['specialty_id']);
        }

        if (!empty($filters['package_id'])) {
            $packageId = $filters['package_id'];
            if ($isMultiDb) {
                $matchingClinicIds = [];
                // A read only: the lock-free sweep (no clinic operation lock per database).
                $tenantManager->forEachDatabaseReadOnly(function () use ($packageId, &$matchingClinicIds): void {
                    $ids = ClinicBilling::withoutGlobalScopes()
                        ->where('package_id', $packageId)
                        ->pluck('clinic_id')
                        ->all();
                    foreach ($ids as $id) {
                        $matchingClinicIds[(int) $id] = true;
                    }
                });
                $query->whereIn('id', array_keys($matchingClinicIds) ?: [0]);
            } else {
                $query->whereHas('billings', function ($q) use ($packageId) {
                    $q->where('package_id', $packageId);
                });
            }
        }

        if (!empty($filters['app_type'])) {
            $query->where('app_type', $filters['app_type']);
        }

        if (!empty($filters['contract_date'])) {
            $contractDate = $filters['contract_date'];
            $nextDate = IndexableDate::nextDay($contractDate);
            $query->where(function ($q) use ($contractDate, $nextDate) {
                if ($nextDate !== null) {
                    $q->where('starts_at', '<', $nextDate)->where('ends_at', '>=', $contractDate);
                } else {
                    $q->whereDate('starts_at', '<=', $contractDate)->whereDate('ends_at', '>=', $contractDate);
                }
            });
        }

        $paginator = $query->latest('id')->paginate($perPage)->withQueryString();

        if ($isMultiDb && $paginator->isNotEmpty()) {
            $groupedByDb = $paginator->getCollection()->groupBy(fn (Clinic $clinic) => $clinic->getDatabaseName());
            $billingsByClinicId = [];
            $appsByClinicId = [];

            foreach ($groupedByDb as $dbName => $clinicsInDb) {
                $clinicIds = $clinicsInDb->pluck('id')->all();
                $tenantManager->runInDatabase((string) $dbName, function () use ($clinicIds, &$appsByClinicId, &$billingsByClinicId): void {
                    $apps = ClinicApp::withoutGlobalScopes()
                        ->select(['id', 'clinic_id', 'status'])
                        ->whereIn('clinic_id', $clinicIds)
                        ->get()
                        ->keyBy('clinic_id');

                    $billings = ClinicBilling::withoutGlobalScopes()
                        ->select(['id', 'clinic_id', 'package_id'])
                        ->whereIn('id', function ($sub) use ($clinicIds): void {
                            $sub->selectRaw('MAX(id)')
                                ->from('clinic_billing')
                                ->whereIn('clinic_id', $clinicIds)
                                ->where(function ($q): void {
                                    $q->where('invoice_type', ClinicBilling::TYPE_SUBSCRIPTION)
                                        ->orWhereNull('invoice_type');
                                })
                                ->groupBy('clinic_id');
                        })
                        ->get()
                        ->keyBy('clinic_id');

                    foreach ($apps as $cId => $app) {
                        $appsByClinicId[$cId] = $app;
                    }
                    foreach ($billings as $cId => $billing) {
                        $billingsByClinicId[$cId] = $billing;
                    }
                });
            }

            $packageIds = collect($billingsByClinicId)->pluck('package_id')->filter()->unique()->values()->all();
            $packages = $packageIds !== []
                ? Package::select(['id', 'name', 'name_en'])->whereIn('id', $packageIds)->get()->keyBy('id')
                : collect();

            foreach ($paginator->getCollection() as $clinic) {
                $clinic->setRelation('app', $appsByClinicId[$clinic->id] ?? null);
                $billing = $billingsByClinicId[$clinic->id] ?? null;
                if ($billing && $billing->package_id) {
                    $billing->setRelation('package', $packages->get($billing->package_id));
                }
                $clinic->setRelation('activeSubscription', $billing);
            }
        }

        return $paginator;
    }

    /**
     * Store a new clinic entity along with doctor owner, initial package features & app config.
     *
     * @param array $data
     * @param UploadedFile|null $logoFile
     * @param array $kycFiles
     * @return Clinic
     */
    public function store(array $data, ?UploadedFile $logoFile = null, array $kycFiles = []): Clinic
    {
        $this->authorizePermission('admin.clinics.create');
        $this->authorizeKycStatus($data['kyc_status'] ?? 'pending');

        $this->lastGeneratedDoctorPassword = null;
        $this->lastTemporaryPasswordDispatched = false;
        $temporaryPassword = $this->generateTemporaryPassword();
        $tenantManager = app(TenantManager::class);

        $isTrial = (($data['account_type'] ?? null) === 'trial') || ! empty($data['is_trial']);
        unset($data['account_type']);

        if ($logoFile) {
            $data['logo'] = $this->fileUploadService->upload($logoFile, 'clinics/logos', 'public', 'avatar', 'clinic_photo', null, 96);
        }

        $package = ! $isTrial && ! empty($data['package_id'])
            ? Package::with('features')->find($data['package_id'])
            : null;
        unset($data['package_id']);

        $startsAt = ! empty($data['starts_at']) ? Carbon::parse($data['starts_at'])->startOfDay() : now()->startOfDay();
        $billingCycle = $package ? ($package->billing_cycle ?? 'monthly') : 'monthly';

        if ($isTrial) {
            $trialEndsAt = $startsAt->copy()->addDays(7);
            $endsAt = $trialEndsAt->copy();
            $data['is_trial'] = true;
            $data['trial_source'] = $data['trial_source'] ?? 'admin';
            $data['trial_started_at'] = $startsAt;
            $data['trial_ends_at'] = $trialEndsAt;
            $data['trial_expired_at'] = null;
            $data['trial_converted_at'] = null;
            $data['awaiting_kyc_activation'] = false;
            $data['awaiting_kyc_billing_id'] = null;
            $data['status'] = 'active';
        } else {
            $data['is_trial'] = false;
            $data['awaiting_kyc_activation'] = false;
            if (! empty($data['ends_at'])) {
                $endsAt = Carbon::parse($data['ends_at']);
            } else {
                $endsAt = $billingCycle === 'yearly' ? (clone $startsAt)->addYear() : (clone $startsAt)->addMonth();
            }
            $data['status'] = $data['status'] ?? 'active';
        }

        $data['user_id'] = auth()->id();
        $data['starts_at'] = $startsAt->toDateString();
        $data['ends_at'] = $endsAt->toDateString();

        // Create central clinic record first; DDL provisioning cannot sit inside a central/tenant DB transaction.
        $clinic = Clinic::create($data);

        $stagedKycPaths = [];

        try {
            if (($clinic->app_type ?? 'white_label') === 'white_label' && $tenantManager->isMultiDatabaseEnabled()) {
                $tenantManager->provisionTenantDatabase($clinic);
            }

            $tenantManager->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, $data, $kycFiles, $package, $isTrial, $temporaryPassword, &$stagedKycPaths): void {
                $tenantConn = (new ClinicStaff())->getConnectionName();

                DB::connection($tenantConn)->transaction(function () use ($clinic, $data, $kycFiles, $package, $isTrial, $temporaryPassword, &$stagedKycPaths, $tenantConn): void {
                    // Item 6: Trial clinics must NOT insert any rows into clinic_features; preview features are granted dynamically.
                    if (! $isTrial && $package && $package->features && $package->features->isNotEmpty()) {
                        $now = now();
                        $featureRows = $package->features->map(static fn ($feature): array => [
                            'clinic_id'  => $clinic->id,
                            'feature_id' => $feature->id,
                            'is_enabled' => true,
                            'price'      => $feature->price,
                            'enabled_at' => $now,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ])->values()->all();

                        ClinicFeature::withoutEvents(static function () use ($featureRows): void {
                            ClinicFeature::insert($featureRows);
                        });
                    }

                    // Create ClinicApp Build config without redundant per-save cache invalidation
                    ClinicApp::withoutEvents(static function () use ($clinic): void {
                        ClinicApp::create([
                            'clinic_id'       => $clinic->id,
                            'app_name'        => $clinic->name,
                            'primary_color'   => $clinic->primary_color,
                            'secondary_color' => $clinic->secondary_color,
                            'status'          => 'draft',
                        ]);
                    });

                    DB::connection($tenantConn)->afterCommit(static function () use ($clinic): void {
                        ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);
                    });

                    // Create Doctor Owner Role
                    $role = Role::create([
                        'clinic_id'  => $clinic->id,
                        'name'       => 'طبيب معالج رئيسي (Owner)',
                        'is_default' => true,
                    ]);

                    // Sync all active system permissions to Doctor Role
                    $allPermissionIds = Permission::where('is_active', true)->pluck('id')->toArray();
                    $role->permissions()->sync($allPermissionIds);

                    // Handle Doctor KYC uploads on the private disk
                    $kycPaths = [];
                    foreach (self::KYC_DOCUMENT_MAP as $fileKey => $meta) {
                        $uploadedFile = $kycFiles[$fileKey] ?? null;
                        if ($uploadedFile instanceof UploadedFile) {
                            $uploadedPath = $this->fileUploadService->uploadPrivate($uploadedFile, $meta['folder']);
                            $kycPaths[$meta['column']] = $uploadedPath;
                            $stagedKycPaths[] = $uploadedPath;
                        } else {
                            $kycPaths[$meta['column']] = null;
                        }
                    }

                    $kycStatus = $data['kyc_status'] ?? 'pending';
                    // Trial doctors can sign in immediately during the 7-day trial even before KYC approval.
                    $isDoctorActive = $isTrial || ($kycStatus === 'approved');

                    // Create Doctor Owner ClinicStaff with a unique one-time temporary password
                    ClinicStaff::create([
                        'clinic_id'                => $clinic->id,
                        'role_id'                  => $role->id,
                        'staff_type'               => 'doctor',
                        'name'                     => $clinic->doctor_name,
                        'phone'                    => $clinic->doctor_phone,
                        'email'                    => $clinic->doctor_email,
                        'password'                 => Hash::make($temporaryPassword),
                        'must_change_password'     => true,
                        'password_changed_at'      => null,
                        'is_active'                => $isDoctorActive,
                        'medical_syndicate_number' => $data['medical_syndicate_number'] ?? null,
                        'medical_license_number'   => $data['medical_license_number'] ?? null,
                        'syndicate_card_path'      => $kycPaths['syndicate_card_path'],
                        'medical_license_path'     => $kycPaths['medical_license_path'],
                        'facility_license_path'    => $kycPaths['facility_license_path'],
                        'kyc_status'               => $kycStatus,
                        'kyc_verified_at'          => $kycStatus === 'approved' ? now() : null,
                        'kyc_verified_by'          => $kycStatus === 'approved' ? auth('web')->id() : null,
                    ]);

                    // Log Activity inside the clinic's active tenant database
                    $this->activityLogService->log(
                        $clinic->id,
                        $isTrial ? 'create_trial_clinic' : 'create_clinic',
                        $isTrial
                            ? "تم إنشاء عيادة تجريبية لمدة 7 أيام '{$clinic->name}' وحساب الطبيب '{$clinic->doctor_name}'."
                            : "تم إنشاء العيادة '{$clinic->name}' وحساب الطبيب المالك '{$clinic->doctor_name}' بنجاح مع تفعيل ميزات الباقة الأولى.",
                        $clinic
                    );
                });
            });
        } catch (\Throwable $e) {
            if ($clinic->logo) {
                $this->fileUploadService->delete($clinic->logo);
            }
            foreach ($stagedKycPaths as $kycPath) {
                $this->fileUploadService->deletePrivate($kycPath);
            }
            $clinic->delete();

            throw $e;
        }

        self::forgetDropdownCaches();

        // Notify Admins
        try {
            app(\Modules\Notification\Services\AdminNotificationService::class)->notifyClinicCreated($clinic);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[AdminNotification] Failed to notify clinic created: ' . $e->getMessage());
        }

        $this->lastGeneratedDoctorPassword = $temporaryPassword;

        try {
            $this->lastTemporaryPasswordDispatched = app(\Modules\Auth\Services\OtpSenderService::class)->sendTemporaryPassword(
                (string) $clinic->doctor_phone,
                (string) $clinic->name,
                (string) $clinic->doctor_name,
                $temporaryPassword,
                'sms'
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[ClinicService] Failed to dispatch temporary doctor password.');
            $this->lastTemporaryPasswordDispatched = false;
        }

        return $clinic;
    }

    /**
     * Create a self-service 7-day trial workspace clinic from the public Landing Page (/join)
     * after phone OTP verification.
     *
     * @param  array{doctor_name: string, doctor_phone: string, doctor_email: string, password: string, name: string, specialty_id: int}  $data
     * @return array{clinic: Clinic, doctor: ClinicStaff}
     */
    public function createSelfServiceTrialClinic(array $data): array
    {
        $tenantManager = app(TenantManager::class);
        $startsAt = now()->startOfDay();
        $trialEndsAt = $startsAt->copy()->addDays(7);

        $clinic = Clinic::create([
            'name' => $data['name'],
            'doctor_name' => $data['doctor_name'],
            'doctor_phone' => $data['doctor_phone'],
            'doctor_email' => $data['doctor_email'],
            'specialty_id' => (int) $data['specialty_id'],
            'primary_color' => '#0875D1',
            'secondary_color' => '#DBEAFE',
            'app_type' => 'workspace',
            'status' => 'active',
            'is_trial' => true,
            'trial_source' => 'landing',
            'trial_started_at' => $startsAt,
            'trial_ends_at' => $trialEndsAt,
            'trial_expired_at' => null,
            'trial_converted_at' => null,
            'awaiting_kyc_activation' => false,
            'awaiting_kyc_billing_id' => null,
            'starts_at' => $startsAt->toDateString(),
            'ends_at' => $trialEndsAt->toDateString(),
        ]);

        try {
            $doctor = $tenantManager->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, $data): ClinicStaff {
                $tenantConn = (new ClinicStaff())->getConnectionName();

                return DB::connection($tenantConn)->transaction(function () use ($clinic, $data, $tenantConn): ClinicStaff {
                    // Item 6: Zero rows inserted into clinic_features for trial clinics.
                    ClinicApp::withoutEvents(static function () use ($clinic): void {
                        ClinicApp::create([
                            'clinic_id' => $clinic->id,
                            'app_name' => $clinic->name,
                            'primary_color' => $clinic->primary_color,
                            'secondary_color' => $clinic->secondary_color,
                            'status' => 'draft',
                        ]);
                    });

                    DB::connection($tenantConn)->afterCommit(static function () use ($clinic): void {
                        ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);
                    });

                    $role = Role::create([
                        'clinic_id' => $clinic->id,
                        'name' => 'طبيب معالج رئيسي (Owner)',
                        'is_default' => true,
                    ]);

                    $allPermissionIds = Permission::where('is_active', true)->pluck('id')->toArray();
                    $role->permissions()->sync($allPermissionIds);

                    $doctor = ClinicStaff::create([
                        'clinic_id' => $clinic->id,
                        'role_id' => $role->id,
                        'staff_type' => 'doctor',
                        'name' => $clinic->doctor_name,
                        'phone' => $clinic->doctor_phone,
                        'email' => $clinic->doctor_email,
                        'password' => Hash::make($data['password']),
                        'must_change_password' => false,
                        'password_changed_at' => now(),
                        'is_active' => true,
                        'kyc_status' => 'pending',
                    ]);

                    $this->activityLogService->log(
                        $clinic->id,
                        'create_trial_clinic_landing',
                        "تم إنشاء عيادة تجريبية لمدة 7 أيام عبر صفحة الهبوط '{$clinic->name}' للطبيب '{$clinic->doctor_name}'.",
                        $clinic
                    );

                    return $doctor;
                });
            });
        } catch (\Throwable $e) {
            $clinic->delete();

            throw $e;
        }

        self::forgetDropdownCaches();

        try {
            app(\Modules\Notification\Services\AdminNotificationService::class)->notifyClinicCreated($clinic);
        } catch (\Throwable $e) {
            Log::warning('[AdminNotification] Failed to notify landing trial clinic created: '.$e->getMessage());
        }

        try {
            app(\Modules\Payment\Services\DoctorSubscriptionNotificationService::class)->dispatchDoctorChannels(
                clinic: $clinic,
                doctorOwner: $doctor,
                notificationType: 'trial_welcome',
                title: __('أهلاً بك في التجربة المجانية لمنصة Dlinic (7 أيام)'),
                message: __('تم إنشاء عيادتك التجريبية (:clinic) بنجاح لمدة 7 أيام حتى :date. يمكنك استكشاف كل المميزات وتجهيز فرعك ومواعيدك وخدماتك، وعند الاستعداد اضغط للاشتراك.', [
                    'clinic' => $clinic->name,
                    'date' => $trialEndsAt->toDateString(),
                ]),
                actionUrl: '/mobile/doctor-admin/subscription',
                actionLabel: __('باقتي والاشتراك بالمنصة'),
                icon: 'workspace_premium',
                color: 'emerald',
                emailExtraNote: __('كود العيادة: :code • البداية: :start • نهاية التجربة: :end', [
                    'code' => $clinic->workspace_short_code ?? '-',
                    'start' => $startsAt->toDateString(),
                    'end' => $trialEndsAt->toDateString(),
                ])
            );
        } catch (\Throwable $e) {
            Log::warning('[LandingTrialSignup] Failed sending welcome notification: '.$e->getMessage());
        }

        return ['clinic' => $clinic, 'doctor' => $doctor];
    }

    /**
     * Reset the Doctor Owner's password to a fresh temporary password and enforce change on next login.
     *
     * @return array{staff: ClinicStaff, temporary_password: string, dispatched: bool}
     */
    public function resetDoctorPassword(Clinic $clinic): array
    {
        $temporaryPassword = $this->generateTemporaryPassword();

        $doctorStaff = app(TenantManager::class)->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, $temporaryPassword): ClinicStaff {
            $doctorStaff = $clinic->doctorOwner();
            if (! $doctorStaff) {
                throw new \RuntimeException('Doctor owner account not found for this clinic.');
            }

            $tenantConn = $doctorStaff->getConnectionName();
            DB::connection($tenantConn)->transaction(function () use ($clinic, $doctorStaff, $temporaryPassword): void {
                $doctorStaff->update([
                    'password'             => Hash::make($temporaryPassword),
                    'must_change_password' => true,
                    'password_changed_at'  => null,
                ]);

                $doctorStaff->tokens()->delete();

                $this->activityLogService->log(
                    $clinic->id,
                    'reset_doctor_password',
                    "تم إعادة تعيين كلمة المرور المؤقتة للطبيب المالك '{$doctorStaff->name}' وإلزامه بتغييرها عند الدخول القادم.",
                    $clinic
                );
            });

            return $doctorStaff->fresh();
        });

        $dispatched = false;
        try {
            $dispatched = app(\Modules\Auth\Services\OtpSenderService::class)->sendTemporaryPassword(
                (string) $doctorStaff->phone,
                (string) $clinic->name,
                (string) $doctorStaff->name,
                $temporaryPassword,
                'sms'
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[ClinicService] Failed to dispatch reset temporary doctor password.');
        }

        return [
            'staff'              => $doctorStaff,
            'temporary_password' => $temporaryPassword,
            'dispatched'         => $dispatched,
        ];
    }

    /**
     * Update clinic data, doctor details, and billing dates using a documented
     * staged saga with compensating rollback and deferred old-file cleanup.
     *
     * Stages:
     *  0. Pre-flight authorization & validation (no DB or filesystem mutations).
     *  1. Stage replacement files (upload new files while keeping existing files intact).
     *  2. Persist central Clinic record in a central DB transaction (snapshot prior state).
     *  3. Persist tenant ClinicStaff, ClinicBilling, and ActivityLog in a tenant DB transaction.
     *     On failure, compensate Stage 2 (restore central snapshot) and Stage 1 (delete staged files).
     *  4. Post-commit cleanup: delete superseded old files only after all DB stages succeed.
     *
     * @param Clinic $clinic
     * @param array $data
     * @param UploadedFile|null $logoFile
     * @param array $kycFiles
     * @return Clinic
     */
    public function update(Clinic $clinic, array $data, ?UploadedFile $logoFile = null, array $kycFiles = []): Clinic
    {
        return app(\App\Services\Tenancy\ClinicOperationLock::class)->run(
            (int) $clinic->id,
            fn () => $this->updateWithOperationLock($clinic, $data, $logoFile, $kycFiles)
        );
    }

    private function updateWithOperationLock(Clinic $clinic, array $data, ?UploadedFile $logoFile = null, array $kycFiles = []): Clinic
    {
        if (isset($data['doctor_phone']) && is_string($data['doctor_phone']) && preg_match('/^[+\p{Nd}\s().-]+$/u', $data['doctor_phone'])) {
            $data['doctor_phone'] = \App\Support\PhoneNormalizer::normalize($data['doctor_phone']);
        }
        // Stage 0: Pre-flight authorization & validation (zero DB or file mutations).
        $this->authorizePermission('admin.clinics.update');

        // Keep KYC, package changes and tenant routing out of clinic mass assignment.
        $clinicData = Arr::only($data, [
            'doctor_name', 'doctor_name_en', 'doctor_phone', 'doctor_email', 'name', 'name_en', 'specialty_id',
            'description', 'description_en', 'primary_color', 'secondary_color', 'status', 'starts_at', 'ends_at',
        ]);

        $persistedClinic = Clinic::query()->findOrFail($clinic->getKey());
        $proposedClinic = clone $persistedClinic;
        $proposedClinic->fill($clinicData);

        if ($proposedClinic->isDirty('status')) {
            $this->authorizePermission('admin.clinics.toggle-status');
        }

        // Unchanged form dates must never resync a separately edited invoice.
        $billingDates = Arr::only($proposedClinic->getDirty(), ['starts_at', 'ends_at']);
        if ($billingDates !== []) {
            $this->authorizePermission('admin.subscriptions.update');
        }

        $tenantManager = app(TenantManager::class);
        $hasDoctor = $tenantManager->runForRequiredClinic((int) $persistedClinic->id, function () use ($persistedClinic, $data, $billingDates): bool {
            $doctorStaff = $persistedClinic->staff()->where('staff_type', 'doctor')->orderBy('id')->first();
            if ($doctorStaff && array_key_exists('doctor_phone', $data)
                && ClinicStaff::withoutGlobalScopes()->where('clinic_id', $persistedClinic->id)
                    ->where('phone', $data['doctor_phone'])->whereKeyNot($doctorStaff->getKey())->exists()) {
                throw ValidationException::withMessages(['doctor_phone' => __('رقم الهاتف مستخدم بواسطة أحد موظفي العيادة.')]);
            }
            $kycStatus = $data['kyc_status'] ?? null;
            $kycChanged = $doctorStaff && $kycStatus !== null && $kycStatus !== ''
                && $kycStatus !== $doctorStaff->kyc_status;

            if ($kycChanged) {
                $this->authorizeKycStatus($kycStatus, true);
            }

            if ($billingDates !== []) {
                $activeBilling = $persistedClinic->activeSubscription()->first();
                if ($activeBilling) {
                    $activeBilling->fill($billingDates);
                    if ($activeBilling->starts_at && $activeBilling->ends_at
                        && $activeBilling->ends_at->lt($activeBilling->starts_at)) {
                        throw ValidationException::withMessages([
                            'ends_at' => __('تاريخ نهاية فاتورة الاشتراك لا يمكن أن يسبق تاريخ بدايتها.'),
                        ]);
                    }
                }
            }

            return (bool) $doctorStaff;
        });

        // Stage 1: Upload replacement files first; keep all previous files intact until full completion.
        $stagedFiles = [];
        $oldFilesToDelete = [];
        $stagedDoctorFileUpdates = [];

        try {
            if ($logoFile instanceof UploadedFile) {
                $newLogoPath = $this->fileUploadService->upload($logoFile, 'clinics/logos', 'public', 'avatar', 'clinic_photo', (int) $clinic->id, 96);
                $stagedFiles[] = ['type' => 'public', 'path' => $newLogoPath];
                $clinicData['logo'] = $newLogoPath;
            }

            if ($hasDoctor) {
                foreach (self::KYC_DOCUMENT_MAP as $fileKey => $meta) {
                    $uploadedFile = $kycFiles[$fileKey] ?? null;
                    if (! $uploadedFile instanceof UploadedFile) {
                        continue;
                    }

                    $newDocPath = $this->fileUploadService->uploadPrivate($uploadedFile, $meta['folder']);
                    $stagedFiles[] = ['type' => 'private', 'path' => $newDocPath];
                    $stagedDoctorFileUpdates[$meta['column']] = $newDocPath;
                }
            }
        } catch (\Throwable $e) {
            $this->cleanupStagedFiles($stagedFiles);
            throw $e;
        }

        // Stage 2: Persist central Clinic record and snapshot its prior state for compensation.
        $centralSnapshot = null;
        $centralConn = $persistedClinic->getConnectionName();
        $centralTable = $persistedClinic->getTable();
        $centralKeyName = $persistedClinic->getKeyName();
        $centralKey = $persistedClinic->getKey();

        try {
            $updatedClinic = DB::connection($centralConn)->transaction(function () use (
                $centralKey,
                $clinicData,
                $logoFile,
                &$centralSnapshot,
                &$billingDates,
                &$oldFilesToDelete
            ): Clinic {
                $lockedClinic = Clinic::query()->lockForUpdate()->findOrFail($centralKey);
                $proposed = clone $lockedClinic;
                $proposed->fill($clinicData);

                if ($proposed->isDirty('status')) {
                    $this->authorizePermission('admin.clinics.toggle-status');
                }

                $billingDates = Arr::only($proposed->getDirty(), ['starts_at', 'ends_at']);
                if ($billingDates !== []) {
                    $this->authorizePermission('admin.subscriptions.update');
                }

                $snapshotColumns = array_values(array_unique(array_merge(
                    array_keys($clinicData),
                    ['logo', 'updated_at']
                )));
                $centralSnapshot = Arr::only($lockedClinic->getAttributes(), $snapshotColumns);

                if ($logoFile instanceof UploadedFile && $lockedClinic->logo) {
                    $oldFilesToDelete[] = ['type' => 'public', 'path' => $lockedClinic->logo];
                }

                $lockedClinic->update($clinicData);

                return $lockedClinic->fresh();
            });
        } catch (\Throwable $e) {
            $this->cleanupStagedFiles($stagedFiles);
            throw $e;
        }

        // Stage 3: Persist tenant ClinicStaff, ClinicBilling, and ActivityLog; compensate central & staged files on failure.
        try {
            $tenantManager->runForRequiredClinic((int) $updatedClinic->id, function () use (
                $updatedClinic,
                $data,
                $billingDates,
                $stagedDoctorFileUpdates,
                &$oldFilesToDelete
            ): void {
                $tenantConn = (new ClinicStaff)->getConnectionName();

                DB::connection($tenantConn)->transaction(function () use (
                    $updatedClinic,
                    $data,
                    $billingDates,
                    $stagedDoctorFileUpdates,
                    &$oldFilesToDelete
                ): void {
                    $doctorStaff = $updatedClinic->staff()->where('staff_type', 'doctor')->orderBy('id')->lockForUpdate()->first();
                    $kycStatus = $data['kyc_status'] ?? null;
                    $kycChanged = $doctorStaff && $kycStatus !== null && $kycStatus !== ''
                        && $kycStatus !== $doctorStaff->kyc_status;

                    if ($kycChanged) {
                        $this->authorizeKycStatus($kycStatus, true);
                    }

                    $activeBilling = null;
                    if ($billingDates !== []) {
                        $activeBilling = $updatedClinic->activeSubscription()->lockForUpdate()->first();
                        if ($activeBilling) {
                            $billingService = app(\Modules\Payment\Services\BillingService::class);
                            $billingService->assertInvoiceCanBeEdited($activeBilling);
                            $activeBilling->fill($billingDates);
                            if ($activeBilling->starts_at && $activeBilling->ends_at
                                && $activeBilling->ends_at->lt($activeBilling->starts_at)) {
                                throw ValidationException::withMessages([
                                    'ends_at' => __('تاريخ نهاية فاتورة الاشتراك لا يمكن أن يسبق تاريخ بدايتها.'),
                                ]);
                            }
                            if ($activeBilling->starts_at && $activeBilling->ends_at) {
                                $billingService->assertNoSubscriptionPeriodOverlap(
                                    (int) $updatedClinic->id,
                                    Carbon::parse($activeBilling->starts_at),
                                    Carbon::parse($activeBilling->ends_at),
                                    (int) $activeBilling->id
                                );
                            }
                        }
                    }

                    if ($doctorStaff) {
                        $doctorUpdates = $stagedDoctorFileUpdates;
                        foreach (['doctor_name' => 'name', 'doctor_phone' => 'phone'] as $key => $column) {
                            if (array_key_exists($key, $data)) {
                                $doctorUpdates[$column] = $data[$key];
                            }
                        }
                        if (isset($data['doctor_email'])) {
                            $doctorUpdates['email'] = $data['doctor_email'];
                        }
                        if (array_key_exists('medical_syndicate_number', $data)) {
                            $doctorUpdates['medical_syndicate_number'] = $data['medical_syndicate_number'];
                        }
                        if (array_key_exists('medical_license_number', $data)) {
                            $doctorUpdates['medical_license_number'] = $data['medical_license_number'];
                        }
                        if ($kycChanged) {
                            $doctorUpdates['kyc_status'] = $kycStatus;
                            $doctorUpdates['is_active'] = $kycStatus === 'approved';
                            $doctorUpdates['kyc_verified_at'] = $kycStatus === 'pending' ? null : now();
                            $doctorUpdates['kyc_verified_by'] = $kycStatus === 'pending' ? null : auth('web')->id();
                        }

                        foreach (array_keys($stagedDoctorFileUpdates) as $column) {
                            if ($doctorStaff->{$column}) {
                                $oldFilesToDelete[] = ['type' => 'private', 'path' => $doctorStaff->{$column}];
                            }
                        }

                        $doctorStaff->update($doctorUpdates);
                    }

                    if ($activeBilling && $activeBilling->isDirty()) {
                        $activeBilling->save();
                    }

                    $this->activityLogService->log(
                        $updatedClinic->id,
                        'update_clinic',
                        "تم تحديث بيانات العيادة '{$updatedClinic->name}' والطبيب المالك بواسطة Master Admin.",
                        $updatedClinic
                    );
                });
            });
        } catch (\Throwable $e) {
            $compensated = false;
            if (is_array($centralSnapshot) && $centralSnapshot !== []) {
                try {
                    $compensated = DB::connection($centralConn)->transaction(function () use (
                        $centralConn,
                        $centralTable,
                        $centralKeyName,
                        $centralKey,
                        $centralSnapshot,
                        $updatedClinic
                    ): bool {
                        $current = DB::connection($centralConn)
                            ->table($centralTable)
                            ->where($centralKeyName, $centralKey)->lockForUpdate()->first();
                        if (! $current) {
                            return true;
                        }
                        $restore = [];
                        $independentChange = false;
                        foreach ($centralSnapshot as $column => $previousValue) {
                            if ($current->{$column} === $updatedClinic->getRawOriginal($column)) {
                                $restore[$column] = $previousValue;
                            } elseif ($column !== 'updated_at') {
                                $independentChange = true;
                            }
                        }
                        if ($independentChange) {
                            unset($restore['updated_at']);
                        }
                        if ($restore !== []) {
                            DB::connection($centralConn)->table($centralTable)->where($centralKeyName, $centralKey)->update($restore);
                        }

                        return true;
                    });
                } catch (\Throwable $compensationException) {
                    Log::critical('[ClinicService] Failed to compensate central clinic update after tenant failure.', [
                        'clinic_id'          => $centralKey,
                        'original_error'     => $e->getMessage(),
                        'compensation_error' => $compensationException->getMessage(),
                    ]);
                }
            }

            if ($compensated) {
                $currentLogo = Clinic::query()->whereKey($centralKey)->value('logo');
                $this->cleanupStagedFiles(array_values(array_filter($stagedFiles,
                    static fn (array $file): bool => $file['type'] !== 'public' || $file['path'] !== $currentLogo
                )));
            }

            throw $e;
        }

        // Stage 4: Delete superseded old files only after both central and tenant commits succeed.
        $stagedPaths = array_column($stagedFiles, 'path');
        foreach ($oldFilesToDelete as $oldFile) {
            if (in_array($oldFile['path'], $stagedPaths, true)) {
                continue;
            }

            try {
                if ($oldFile['type'] === 'public') {
                    $this->fileUploadService->delete($oldFile['path']);
                } else {
                    $this->fileUploadService->deletePrivate($oldFile['path']);
                }
            } catch (\Throwable $cleanupException) {
                Log::warning('[ClinicService] Failed to delete superseded clinic file after commit.', [
                    'clinic_id' => $centralKey,
                    'path'      => $oldFile['path'],
                    'error'     => $cleanupException->getMessage(),
                ]);
            }
        }

        return $updatedClinic;
    }

    /**
     * Delete newly uploaded files when an update stage fails before completion.
     *
     * @param array<int, array{type: string, path: string}> $stagedFiles
     */
    private function cleanupStagedFiles(array $stagedFiles): void
    {
        foreach ($stagedFiles as $file) {
            try {
                if (($file['type'] ?? 'public') === 'private') {
                    $this->fileUploadService->deletePrivate($file['path']);
                } else {
                    $this->fileUploadService->delete($file['path']);
                }
            } catch (\Throwable $e) {
                Log::warning('[ClinicService] Failed to clean up staged file during rollback.', [
                    'path'  => $file['path'] ?? null,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    private function authorizePermission(string $permission): void
    {
        abort_unless(AdminAccess::allows(auth('web')->user(), $permission),
            403, __('ليس لديك الصلاحية اللازمة لتنفيذ هذا الإجراء.'));
    }

    private function authorizeKycStatus(string $status, bool $updating = false): void
    {
        if (! in_array($status, ['pending', 'approved', 'rejected'], true)) {
            throw ValidationException::withMessages(['kyc_status' => __('حالة اعتماد الطبيب غير صحيحة.')]);
        }

        if ($status === 'approved') {
            $this->authorizePermission('admin.doctor-kyc.approve');
        } elseif ($status === 'rejected' || $updating) {
            // Returning to pending revokes practice authorization too.
            $this->authorizePermission('admin.doctor-kyc.reject');
        }
    }

    /**
     * Preview package change feature differences before execution.
     *
     * @param Clinic $clinic
     * @param Package $newPackage
     * @return array
     */
    public function previewPackageChange(Clinic $clinic, Package $newPackage): array
    {
        $newPackage->load(['features' => fn ($query) => $query->where('features.is_active', true)->select('features.id')]);
        $newFeatureIds = $newPackage->features->pluck('id')->all();

        $activeClinicFeatureIds = app(TenantManager::class)->runInDatabase(
            $clinic->getDatabaseName(),
            fn (): array => ClinicFeature::where('clinic_id', $clinic->id)
                ->where('is_enabled', true)
                ->pluck('feature_id')
                ->all()
        );

        $toBeActivatedIds = array_values(array_diff($newFeatureIds, $activeClinicFeatureIds));
        $toRemainActiveIds = array_values(array_intersect($newFeatureIds, $activeClinicFeatureIds));
        $candidatesForDisablingIds = array_values(array_diff($activeClinicFeatureIds, $newFeatureIds));

        $allFeatureIds = array_values(array_unique(array_merge($newFeatureIds, $activeClinicFeatureIds)));
        $featuresById = $allFeatureIds !== []
            ? Feature::select(['id', 'name', 'name_en', 'key'])->whereIn('id', $allFeatureIds)->get()->keyBy('id')
            : collect();

        $mapIds = static fn (array $ids) => collect($ids)
            ->map(fn ($id) => $featuresById->get($id))
            ->filter()
            ->values();

        return [
            'new_package'              => $newPackage,
            'to_be_activated'          => $mapIds($toBeActivatedIds),
            'to_remain_active'         => $mapIds($toRemainActiveIds),
            'candidates_for_disabling' => $mapIds($candidatesForDisablingIds),
        ];
    }

    /**
     * Confirm package change: activate new features & disable explicitly confirmed candidate features.
     *
     * @param Clinic $clinic
     * @param Package $newPackage
     * @param array $disableFeatureIds
     * @return bool
     */
    public function confirmPackageChange(Clinic $clinic, Package $newPackage, array $disableFeatureIds = []): bool
    {
        return app(\App\Services\Tenancy\ClinicOperationLock::class)->run(
            (int) $clinic->id,
            fn () => $this->confirmPackageChangeWithLock($clinic->fresh(), $newPackage, $disableFeatureIds)
        );
    }

    private function confirmPackageChangeWithLock(Clinic $clinic, Package $newPackage, array $disableFeatureIds): bool
    {
        $newPackage->load(['features' => fn ($query) => $query->where('features.is_active', true)->select('features.id', 'features.name', 'features.name_en', 'features.price')]);
        $disableFeatureIds = array_values(array_diff($disableFeatureIds, $newPackage->features->modelKeys()));
        $disabledFeatures = ! empty($disableFeatureIds)
            ? Feature::select(['id', 'name', 'name_en'])->whereIn('id', $disableFeatureIds)->get()->keyBy('id')
            : collect();

        return app(TenantManager::class)->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, $newPackage, $disableFeatureIds, $disabledFeatures): bool {
            $tenantConn = (new ClinicFeature())->getConnectionName();

            return DB::connection($tenantConn)->transaction(function () use ($clinic, $newPackage, $disableFeatureIds, $disabledFeatures): bool {
                $activeSubscription = $clinic->activeSubscription;
                if ($activeSubscription) {
                    $activeSubscription = ClinicBilling::whereKey($activeSubscription->id)->lockForUpdate()->firstOrFail();
                    app(\Modules\Payment\Services\BillingService::class)->assertInvoiceCanBeEdited($activeSubscription);
                    if ($activeSubscription->payment_status !== 'pending' || $activeSubscription->paymob_transaction_id) {
                        throw ValidationException::withMessages(['package_id' => __('لا يمكن تغيير باقة فاتورة مدفوعة أو مرتبطة بمعاملة دفع.')]);
                    }
                }
                $addedFeatureNames = [];
                $disabledFeatureNames = [];

                $packageFeatureIds = $newPackage->features->pluck('id')->all();
                $relevantFeatureIds = array_values(array_unique(array_merge($packageFeatureIds, $disableFeatureIds)));
                $existingClinicFeatures = $relevantFeatureIds !== []
                    ? ClinicFeature::where('clinic_id', $clinic->id)
                        ->whereIn('feature_id', $relevantFeatureIds)
                        ->get()
                        ->keyBy('feature_id')
                    : collect();

                ClinicFeature::withoutEvents(function () use (
                    $clinic,
                    $newPackage,
                    $disableFeatureIds,
                    $disabledFeatures,
                    $existingClinicFeatures,
                    &$addedFeatureNames,
                    &$disabledFeatureNames
                ): void {
                    $now = now();

                    // 1. Activate features included in the new package
                    foreach ($newPackage->features as $feature) {
                        $clinicFeature = $existingClinicFeatures->get($feature->id) ?? new ClinicFeature([
                            'clinic_id'  => $clinic->id,
                            'feature_id' => $feature->id,
                        ]);

                        if (! $clinicFeature->is_enabled) {
                            $addedFeatureNames[] = $feature->name;
                        }

                        $clinicFeature->is_enabled  = true;
                        $clinicFeature->price       = $clinicFeature->price ?? $feature->price;
                        $clinicFeature->enabled_at  = $now;
                        $clinicFeature->disabled_at = null;
                        $clinicFeature->save();
                        $existingClinicFeatures->put($feature->id, $clinicFeature);
                    }

                    // 2. Disable ONLY features explicitly selected by Master Admin from disabling candidates list
                    if (! empty($disableFeatureIds)) {
                        foreach ($disableFeatureIds as $featureId) {
                            $clinicFeature = $existingClinicFeatures->get($featureId);
                            if (! $clinicFeature) {
                                continue;
                            }

                            $feature = $disabledFeatures->get($clinicFeature->feature_id);
                            if ($feature) {
                                $disabledFeatureNames[] = $feature->name;
                            }

                            $clinicFeature->is_enabled = false;
                            $clinicFeature->disabled_at = $now;
                            $clinicFeature->save();
                        }
                    }
                });

                // 3. Update active subscription's package_id if it exists to keep "Current Package" in sync
                if ($activeSubscription) {
                    $activeSubscription->update([
                        'package_id' => $newPackage->id,
                    ]);
                }

                // 4. Log detailed Activity Log
                $addedText = ! empty($addedFeatureNames) ? "الميزات المفعّلة حديثاً: [" . implode(', ', $addedFeatureNames) . "]." : "لم تُضف ميزات جديدة.";
                $disabledText = ! empty($disabledFeatureNames) ? "الميزات المعطّلة: [" . implode(', ', $disabledFeatureNames) . "]." : "لم تُعطل أي ميزات إضافية.";

                $this->activityLogService->log(
                    $clinic->id,
                    'change_clinic_package',
                    "تم تطبيق قالب الباقة '{$newPackage->name}' للعيادة. {$addedText} {$disabledText}",
                    $clinic
                );

                DB::connection((new ClinicFeature())->getConnectionName())->afterCommit(static function () use ($clinic): void {
                    ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);
                });

                return true;
            });
        });
    }

    /**
     * Toggle status (active/suspended) of a clinic.
     *
     * @param Clinic $clinic
     * @param string $status
     * @return Clinic
     */
    public function toggleStatus(Clinic $clinic, string $status): Clinic
    {
        return app(\App\Services\Tenancy\ClinicOperationLock::class)->run(
            (int) $clinic->id, fn () => $this->toggleStatusWithOperationLock($clinic->fresh(), $status)
        );
    }

    private function toggleStatusWithOperationLock(Clinic $clinic, string $status): Clinic
    {
        // A status set by hand is the admin's: renewal no longer changes it.
        $updates = ['status' => $status, 'subscription_suspended_at' => null];
        if ($status === 'active') {
            $updates['archived_at'] = null;
            $updates['archive_reason'] = null;
        }

        $clinic->update($updates);

        app(TenantManager::class)->runForRequiredClinic((int) $clinic->id, function () use ($clinic, $status): void {
            $this->activityLogService->log(
                $clinic->id,
                'toggle_clinic_status',
                "تم تغيير حالة العيادة '{$clinic->name}' إلى '{$status}'.",
                $clinic
            );
        });

        ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);

        return $clinic;
    }

    /**
     * Archive and suspend a clinic as the primary safe alternative to hard deletion.
     */
    public function archive(Clinic $clinic): Clinic
    {
        return app(\App\Services\Tenancy\ClinicOperationLock::class)->run(
            (int) $clinic->id, fn () => $this->archiveWithOperationLock($clinic->fresh())
        );
    }

    private function archiveWithOperationLock(Clinic $clinic): Clinic
    {
        $clinic->update([
            'status' => 'suspended',
            'archived_at' => $clinic->archived_at ?? now(),
            'archive_reason' => 'admin',
        ]);

        app(TenantManager::class)->runForRequiredClinic((int) $clinic->id, function () use ($clinic): void {
            $this->activityLogService->log(
                $clinic->id,
                'archive_clinic',
                "تمت أرشفة وإيقاف العيادة '{$clinic->name}' مع الحفاظ على جميع السجلات المالية والتاريخية.",
                $clinic
            );
        });

        ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);

        return $clinic;
    }

    /**
     * Delete clinic if no operational, financial, or historical data exists,
     * freezing writes first to eliminate check-then-delete race conditions.
     *
     * @return array{deleted: bool, blockers: array<string, array{label: string, count: int}>}
     */
    public function deleteWithBlockers(Clinic $clinic): array
    {
        return app(\App\Services\Tenancy\ClinicOperationLock::class)->runForDatabase($clinic->getDatabaseName(),
            fn () => app(\App\Services\Tenancy\ClinicOperationLock::class)->run(
                (int) $clinic->id, fn () => $this->deleteWithOperationLock($clinic->fresh())
            )
        );
    }

    private function deleteWithOperationLock(Clinic $clinic): array
    {
        $tenantManager = app(TenantManager::class);
        if ($clinic->isWriteFrozen() && $clinic->write_freeze_reason !== 'clinic_deletion') {
            throw ValidationException::withMessages(['clinic' => __('العيادة قيد عملية أخرى ولا يمكن حذفها الآن.')]);
        }
        $tenantManager->freezeClinicWrites($clinic, 'clinic_deletion');

        $deleted = false;
        $cleanupStarted = is_array($clinic->deletion_manifest);
        $blockers = [];

        try {
            $tenantManager->drainInflightRequests((int) $clinic->id, 2);

            $result = $tenantManager->runInDatabase($clinic->getDatabaseName(), function () use ($clinic): array {
                $tenantConn = (new ClinicStaff())->getConnectionName();

                return DB::connection($tenantConn)->transaction(function () use ($clinic): array {
                    $connection = DB::connection((new ClinicStaff())->getConnectionName());
                    $blockers = array_merge(
                        $clinic->getDeletionBlockers(),
                        app(\App\Services\Tenancy\ClinicDeletionCleanup::class)->additionalBlockers($connection, (int) $clinic->id),
                    );
                    if ($blockers !== []) {
                        return ['can_delete' => false, 'blockers' => $blockers, 'kyc_paths' => []];
                    }

                    $kycPaths = [];
                    foreach ($clinic->staff()->get(['id', 'syndicate_card_path', 'medical_license_path', 'facility_license_path']) as $staff) {
                        foreach (self::KYC_DOCUMENT_MAP as $meta) {
                            $column = $meta['column'];
                            if ($staff->{$column}) {
                                $kycPaths[] = $staff->{$column};
                            }
                        }
                    }

                    return ['can_delete' => true, 'blockers' => [], 'kyc_paths' => $kycPaths];
                });
            });

            if (! $result['can_delete']) {
                $blockers = $result['blockers'];

                $tenantManager->inMigrationContext(fn () => $tenantManager->runInDatabase($clinic->getDatabaseName(), fn () => $this->activityLogService->log(
                    clinicId: (int) $clinic->id,
                    action: 'clinic.delete_blocked',
                    description: "Blocked deletion of clinic {$clinic->name}",
                    subject: $clinic,
                    result: 'blocked',
                    metadata: [
                        'clinic_name' => $clinic->name,
                        'blockers' => $blockers,
                    ]
                )));

                return ['deleted' => false, 'blockers' => $blockers];
            }

            $oldSnapshot = [
                'id' => $clinic->id,
                'name' => $clinic->name,
                'slug' => $clinic->slug,
                'status' => $clinic->status,
            ];

            // Persist paths before removing their tenant rows. A failed or interrupted
            // deletion remains frozen and can be safely retried from this manifest.
            $manifest = $clinic->deletion_manifest ?? [
                'kyc_paths' => $result['kyc_paths'],
                'logo' => $clinic->logo,
            ];
            $clinic->deletion_manifest = $manifest;
            $clinic->saveQuietly();
            $cleanupStarted = true;

            $tenantManager->inMigrationContext(fn () => $tenantManager->runInDatabase(
                $clinic->getDatabaseName(),
                function () use ($clinic): void {
                    $db = DB::connection((new ClinicStaff())->getConnectionName());
                    $db->transaction(fn () => app(\App\Services\Tenancy\ClinicDeletionCleanup::class)->removeSetupRows($db, (int) $clinic->id));
                }
            ));

            foreach ($manifest['kyc_paths'] ?? [] as $path) {
                $this->deleteClinicAsset($path, true);
            }
            if (! empty($manifest['logo'])) {
                $this->deleteClinicAsset($manifest['logo'], false);
            }

            $centralConn = $clinic->getConnectionName();
            $deleted = (bool) DB::connection($centralConn)->transaction(function () use ($clinic): bool {
                $lockedClinic = Clinic::query()->whereKey($clinic->id)->lockForUpdate()->first();
                if (! $lockedClinic) {
                    return false;
                }

                return (bool) $lockedClinic->delete();
            });

            if ($deleted) {
                ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);

                $tenantManager->inMigrationContext(fn () => $tenantManager->runInDatabase($clinic->getDatabaseName(), fn () => $this->activityLogService->log(
                    clinicId: (int) $clinic->id,
                    action: 'clinic.deleted',
                    description: "Deleted clinic {$oldSnapshot['name']}",
                    subject: $clinic,
                    result: 'success',
                    metadata: [
                        'clinic_name' => $oldSnapshot['name'],
                        'kyc_files_deleted' => count($manifest['kyc_paths'] ?? []),
                    ],
                    oldValues: $oldSnapshot,
                    newValues: []
                )));
            }

            return ['deleted' => $deleted, 'blockers' => []];
        } finally {
            if (! $deleted && ! $cleanupStarted) {
                $tenantManager->unfreezeClinicWrites($clinic);
            }
        }
    }

    /**
     * Delete clinic if no operational data exists.
     *
     * @param Clinic $clinic
     * @return bool
     */
    public function delete(Clinic $clinic): bool
    {
        return $this->deleteWithBlockers($clinic)['deleted'];
    }

    private function deleteClinicAsset(string $path, bool $private): void
    {
        if (! $this->fileUploadService->isSafeRelativePath($path)) {
            throw new \RuntimeException('Cannot clean an invalid clinic file path.');
        }

        $storage = app(\App\Services\Storage\StorageConfigService::class);
        $private ? $this->fileUploadService->deletePrivate($path) : $this->fileUploadService->delete($path);
        $disks = $private ? [$storage->privateDisk(), 'local', 'public'] : [$storage->publicDisk(), 'public'];
        foreach (array_unique($disks) as $disk) {
            if (\Illuminate\Support\Facades\Storage::disk($disk)->exists($path)) {
                throw new \RuntimeException('Unable to remove a clinic file; deletion can be retried.');
            }
        }
    }

    /**
     * Promote a workspace clinic one-way to white-label and migrate its tenant data to an isolated DB.
     */
    public function changeAppType(Clinic $clinic, string $newType): Clinic
    {
        if ($clinic->app_type === 'white_label' || $newType !== 'white_label') {
            throw ValidationException::withMessages([
                'app_type' => __('لا يمكن تحويل عيادة White-label إلى Workspace. الترقية إلى White-label نهائية للحفاظ على سلامة وعزل قاعدة البيانات.'),
            ]);
        }

        $tenantManager = app(TenantManager::class);

        if ($tenantManager->isMultiDatabaseEnabled()) {
            app(TenantDatabaseMigrationService::class)->promoteClinicToDedicatedDatabase($clinic);
            // Promotion refreshes its own model instance. Resolve all following
            // tenant writes from the committed central pointer, never this stale instance.
            $clinic->refresh();
        }

        $tenantManager->runForRequiredClinic((int) $clinic->id, function () use ($clinic): void {
            $tenantConn = (new ClinicApp())->getConnectionName();

            DB::connection($tenantConn)->transaction(function () use ($clinic): void {
                $clinic->update([
                    'app_type' => 'white_label',
                ]);

                $app = ClinicApp::withoutGlobalScopes()->where('clinic_id', $clinic->id)->first();
                if ($app) {
                    $app->update([
                        'status' => 'draft',
                    ]);
                }

                $this->activityLogService->log(
                    $clinic->id,
                    'change_app_type',
                    'تمت ترقية العيادة من Workspace إلى White-label مع عزل بياناتها في قاعدة بيانات مستقلة.',
                    $clinic
                );
            });
        });

        ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);

        return $clinic->fresh();
    }

    public const EXPIRING_CONTRACTS_CACHE_KEY = 'admin_expiring_contracts_v1';

    public static function forgetExpiringContractsCache(): void
    {
        Cache::forget(self::EXPIRING_CONTRACTS_CACHE_KEY);
    }

    /**
     * Read-only lookup of active clinics whose contracts expire within 7 days (safe for GET requests).
     */
    public function getExpiringContracts(): array
    {
        $rows = Cache::remember(self::EXPIRING_CONTRACTS_CACHE_KEY, 120, static function (): array {
            $nextThresholdDate = now()->addDays(8)->toDateString();
            $expiring = [];

            Clinic::select(['id', 'slug', 'name', 'name_en', 'doctor_name', 'doctor_name_en', 'ends_at', 'database_name'])
                ->where('status', 'active')
                ->whereNotNull('ends_at')
                ->where('ends_at', '<', $nextThresholdDate)
                ->orderBy('id')
                ->chunkById(100, static function ($clinics) use (&$expiring): void {
                    foreach ($clinics as $clinic) {
                        $expiring[] = [
                            'clinic' => [
                                'id' => (int) $clinic->id,
                                'slug' => (string) ($clinic->slug ?? ''),
                                'name' => (string) $clinic->name,
                                'name_en' => $clinic->name_en,
                                'doctor_name' => $clinic->doctor_name,
                                'doctor_name_en' => $clinic->doctor_name_en,
                                'ends_at' => $clinic->ends_at?->toDateString(),
                                'database_name' => $clinic->database_name,
                            ],
                            'days_remaining' => now()->diffInDays($clinic->ends_at, false),
                        ];
                    }
                });

            return $expiring;
        });

        return array_map(static function (array $row): array {
            $clinic = (new Clinic())->forceFill($row['clinic']);
            $clinic->exists = true;

            return [
                'clinic' => $clinic,
                'days_remaining' => $clinic->ends_at ? now()->diffInDays($clinic->ends_at, false) : (int) ($row['days_remaining'] ?? 0),
            ];
        }, $rows);
    }

    /**
     * Check expiring clinic contracts for daily reminder notifications (writes daily activity logs).
     */
    public function checkExpiringContracts(): array
    {
        $nextThresholdDate = now()->addDays(8)->toDateString();
        $expiringClinics = [];
        $tenantManager = app(TenantManager::class);
        $dayStart = now()->startOfDay();
        $nextDayStart = $dayStart->copy()->addDay();

        Clinic::select(['id', 'slug', 'name', 'name_en', 'doctor_name', 'doctor_name_en', 'ends_at', 'database_name'])
            ->where('status', 'active')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', $nextThresholdDate)
            ->orderBy('id')
            ->chunkById(100, function ($clinics) use ($tenantManager, $dayStart, $nextDayStart, &$expiringClinics): void {
                $chunkItems = [];
                foreach ($clinics as $clinic) {
                    $item = [
                        'clinic'         => $clinic,
                        'days_remaining' => now()->diffInDays($clinic->ends_at, false),
                    ];
                    $chunkItems[] = $item;
                    $expiringClinics[] = $item;
                }

                $clinicsByDatabase = collect($chunkItems)
                    ->groupBy(fn (array $item): string => $item['clinic']->getDatabaseName());

                foreach ($clinicsByDatabase as $databaseName => $items) {
                    $dbClinicIds = $items->map(fn (array $item): int => (int) $item['clinic']->id)->all();

                    $tenantManager->runInDatabase((string) $databaseName, function () use ($items, $dbClinicIds, $dayStart, $nextDayStart): void {
                        $alreadyLoggedClinicIds = ActivityLog::whereIn('clinic_id', $dbClinicIds)
                            ->where('action', 'daily_contract_expiry_reminder')
                            ->where('created_at', '>=', $dayStart)
                            ->where('created_at', '<', $nextDayStart)
                            ->pluck('clinic_id')
                            ->flip();

                        foreach ($items as $item) {
                            /** @var Clinic $clinic */
                            $clinic = $item['clinic'];

                            if (! $alreadyLoggedClinicIds->has($clinic->id)) {
                                $this->activityLogService->log(
                                    $clinic->id,
                                    'daily_contract_expiry_reminder',
                                    "تنبيه يومي: اقتراب انتهاء العقد الكلي للعيادة '{$clinic->name}' بتاريخ {$clinic->ends_at->format('Y-m-d')}. يرجى تجديد العقد من لوحة التحكم.",
                                    $clinic,
                                    'System',
                                    0
                                );
                            }
                        }
                    });
                }
            });

        return $expiringClinics;
    }
}
