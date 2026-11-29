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
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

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

    /**
     * Get paginated clinics list with search and multi-criteria filters.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getPaginated(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Clinic::query()
            ->select([
                'id', 'slug', 'name', 'doctor_name', 'doctor_phone',
                'logo', 'primary_color', 'app_type', 'status',
                'starts_at', 'ends_at', 'specialty_id', 'user_id',
                'created_at', 'updated_at',
            ])
            ->with([
                'specialty:id,name',
                'user:id,name',
                'activeSubscription' => fn ($q) => $q->select([
                    'clinic_billing.id',
                    'clinic_billing.clinic_id',
                    'clinic_billing.package_id',
                ])->with('package:id,name'),
                'app:id,clinic_id,status',
            ]);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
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

        if (!empty($filters['specialty_id'])) {
            $query->where('specialty_id', $filters['specialty_id']);
        }

        if (!empty($filters['package_id'])) {
            $packageId = $filters['package_id'];
            $query->whereHas('billings', function ($q) use ($packageId) {
                $q->where('package_id', $packageId);
            });
        }

        if (!empty($filters['app_type'])) {
            $query->where('app_type', $filters['app_type']);
        }

        if (!empty($filters['contract_date'])) {
            $contractDate = $filters['contract_date'];
            $query->where(function ($q) use ($contractDate) {
                $q->whereDate('starts_at', '<=', $contractDate)
                  ->whereDate('ends_at', '>=', $contractDate);
            });
        }

        return $query->latest('id')->paginate($perPage)->withQueryString();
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
        $this->lastGeneratedDoctorPassword = null;
        $this->lastTemporaryPasswordDispatched = false;
        $temporaryPassword = $this->generateTemporaryPassword();

        $clinic = DB::transaction(function () use ($data, $logoFile, $kycFiles, $temporaryPassword) {
            // Handle logo upload via FileUploadService
            if ($logoFile) {
                $data['logo'] = $this->fileUploadService->upload($logoFile, 'clinics/logos');
            }

            $package = Package::with('features')->find($data['package_id']);

            $startsAt = !empty($data['starts_at']) ? Carbon::parse($data['starts_at']) : now();
            $billingCycle = $package ? ($package->billing_cycle ?? 'monthly') : 'monthly';

            if (!empty($data['ends_at'])) {
                $endsAt = Carbon::parse($data['ends_at']);
            } else {
                $endsAt = $billingCycle === 'yearly' ? (clone $startsAt)->addYear() : (clone $startsAt)->addMonth();
            }

            $data['user_id'] = auth()->id();
            $data['status'] = $data['status'] ?? 'active';
            $data['starts_at'] = $startsAt->toDateString();
            $data['ends_at'] = $endsAt->toDateString();

            // Create Clinic
            $clinic = Clinic::create($data);

            // Fetch Package (used ONLY as a preset template to activate initial feature flags)
            if ($package && $package->features) {
                foreach ($package->features as $feature) {
                    ClinicFeature::create([
                        'clinic_id'  => $clinic->id,
                        'feature_id' => $feature->id,
                        'is_enabled' => true,
                        'price'      => $feature->price,
                        'enabled_at' => now(),
                    ]);
                }
            }

            // Create ClinicApp Build config
            ClinicApp::create([
                'clinic_id'       => $clinic->id,
                'app_name'        => $clinic->name,
                'primary_color'   => $clinic->primary_color,
                'secondary_color' => $clinic->secondary_color,
                'status'          => 'draft',
            ]);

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
                $kycPaths[$meta['column']] = $uploadedFile instanceof UploadedFile
                    ? $this->fileUploadService->uploadPrivate($uploadedFile, $meta['folder'])
                    : null;
            }

            $kycStatus = $data['kyc_status'] ?? 'pending';
            $isDoctorActive = $kycStatus === 'approved';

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

            // Log Activity
            $this->activityLogService->log(
                $clinic->id,
                'create_clinic',
                "تم إنشاء العيادة '{$clinic->name}' وحساب الطبيب المالك '{$clinic->doctor_name}' بنجاح مع تفعيل ميزات الباقة الأولى.",
                $clinic
            );

            // Notify Admins
            try {
                app(\Modules\Notification\Services\AdminNotificationService::class)->notifyClinicCreated($clinic);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('[AdminNotification] Failed to notify clinic created: ' . $e->getMessage());
            }

            return $clinic;
        });

        $this->lastGeneratedDoctorPassword = $temporaryPassword;

        try {
            $this->lastTemporaryPasswordDispatched = app(\Modules\Auth\Services\OtpSenderService::class)->sendTemporaryPassword(
                (string) $clinic->doctor_phone,
                (string) $clinic->name,
                (string) $clinic->doctor_name,
                $temporaryPassword
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[ClinicService] Failed to dispatch temporary doctor password.');
            $this->lastTemporaryPasswordDispatched = false;
        }

        return $clinic;
    }

    /**
     * Reset the Doctor Owner's password to a fresh temporary password and enforce change on next login.
     *
     * @return array{staff: ClinicStaff, temporary_password: string, dispatched: bool}
     */
    public function resetDoctorPassword(Clinic $clinic): array
    {
        $doctorStaff = $clinic->doctorOwner();
        if (! $doctorStaff) {
            throw new \RuntimeException('Doctor owner account not found for this clinic.');
        }

        $temporaryPassword = $this->generateTemporaryPassword();

        DB::transaction(function () use ($clinic, $doctorStaff, $temporaryPassword) {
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

        $dispatched = false;
        try {
            $dispatched = app(\Modules\Auth\Services\OtpSenderService::class)->sendTemporaryPassword(
                (string) $doctorStaff->phone,
                (string) $clinic->name,
                (string) $doctorStaff->name,
                $temporaryPassword
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[ClinicService] Failed to dispatch reset temporary doctor password.');
        }

        return [
            'staff'              => $doctorStaff->fresh(),
            'temporary_password' => $temporaryPassword,
            'dispatched'         => $dispatched,
        ];
    }

    /**
     * Update clinic data, doctor details, or visual identity.
     *
     * @param Clinic $clinic
     * @param array $data
     * @param UploadedFile|null $logoFile
     * @param array $kycFiles
     * @return Clinic
     */
    public function update(Clinic $clinic, array $data, ?UploadedFile $logoFile = null, array $kycFiles = []): Clinic
    {
        return DB::transaction(function () use ($clinic, $data, $logoFile, $kycFiles) {
            if ($logoFile) {
                if ($clinic->logo) {
                    $this->fileUploadService->delete($clinic->logo);
                }
                $data['logo'] = $this->fileUploadService->upload($logoFile, 'clinics/logos');
            }

            $clinic->update($data);

            // Update Doctor Owner Staff Member
            $doctorStaff = $clinic->doctorOwner();
            if ($doctorStaff) {
                $doctorUpdates = [
                    'name'  => $data['doctor_name'],
                    'phone' => $data['doctor_phone'],
                    'email' => $data['doctor_email'] ?? $doctorStaff->email,
                ];

                if (array_key_exists('medical_syndicate_number', $data)) {
                    $doctorUpdates['medical_syndicate_number'] = $data['medical_syndicate_number'];
                }
                if (array_key_exists('medical_license_number', $data)) {
                    $doctorUpdates['medical_license_number'] = $data['medical_license_number'];
                }
                if (!empty($data['kyc_status'])) {
                    $doctorUpdates['kyc_status'] = $data['kyc_status'];
                    if ($data['kyc_status'] === 'approved') {
                        $doctorUpdates['is_active'] = true;
                        $doctorUpdates['kyc_verified_at'] = now();
                        $doctorUpdates['kyc_verified_by'] = auth('web')->id();
                    } elseif ($data['kyc_status'] === 'rejected') {
                        $doctorUpdates['is_active'] = false;
                    }
                }

                foreach (self::KYC_DOCUMENT_MAP as $fileKey => $meta) {
                    $uploadedFile = $kycFiles[$fileKey] ?? null;
                    if (! $uploadedFile instanceof UploadedFile) {
                        continue;
                    }

                    $column = $meta['column'];
                    if ($doctorStaff->{$column}) {
                        $this->fileUploadService->deletePrivate($doctorStaff->{$column});
                    }
                    $doctorUpdates[$column] = $this->fileUploadService->uploadPrivate($uploadedFile, $meta['folder']);
                }

                $doctorStaff->update($doctorUpdates);
            }

            // Update active subscription dates if updated
            $activeBilling = $clinic->activeSubscription;
            if ($activeBilling) {
                $billingUpdate = [];
                if (!empty($data['starts_at'])) {
                    $billingUpdate['starts_at'] = $data['starts_at'];
                }
                if (!empty($data['ends_at'])) {
                    $billingUpdate['ends_at'] = $data['ends_at'];
                }
                if (!empty($data['package_id'])) {
                    $billingUpdate['package_id'] = $data['package_id'];
                }
                if (!empty($billingUpdate)) {
                    $activeBilling->update($billingUpdate);
                }
            }

            // Log activity
            $this->activityLogService->log(
                $clinic->id,
                'update_clinic',
                "تم تحديث بيانات العيادة '{$clinic->name}' والطبيب المالك بواسطة Master Admin.",
                $clinic
            );

            return $clinic;
        });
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
        $newPackage->load('features');
        $newFeatureIds = $newPackage->features->pluck('id')->toArray();

        // Get currently active feature IDs for clinic
        $activeClinicFeatures = ClinicFeature::where('clinic_id', $clinic->id)
            ->where('is_enabled', true)
            ->with('feature')
            ->get();

        $activeClinicFeatureIds = $activeClinicFeatures->pluck('feature_id')->toArray();

        // 1. Features to be newly activated
        $toBeActivated = Feature::whereIn('id', array_diff($newFeatureIds, $activeClinicFeatureIds))->get();

        // 2. Features that will remain active
        $toRemainActive = Feature::whereIn('id', array_intersect($newFeatureIds, $activeClinicFeatureIds))->get();

        // 3. Candidates for disabling (currently active on clinic but NOT in new package)
        $candidatesForDisabling = Feature::whereIn('id', array_diff($activeClinicFeatureIds, $newFeatureIds))->get();

        return [
            'new_package'              => $newPackage,
            'to_be_activated'          => $toBeActivated,
            'to_remain_active'         => $toRemainActive,
            'candidates_for_disabling' => $candidatesForDisabling,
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
        return DB::transaction(function () use ($clinic, $newPackage, $disableFeatureIds) {
            $newPackage->load('features');
            $addedFeatureNames = [];
            $disabledFeatureNames = [];

            // 1. Activate features included in the new package
            foreach ($newPackage->features as $feature) {
                $clinicFeature = ClinicFeature::firstOrNew([
                    'clinic_id'  => $clinic->id,
                    'feature_id' => $feature->id,
                ]);

                if (!$clinicFeature->is_enabled) {
                    $addedFeatureNames[] = $feature->name;
                }

                $clinicFeature->is_enabled  = true;
                $clinicFeature->price       = $clinicFeature->price ?? $feature->price;
                $clinicFeature->enabled_at  = now();
                $clinicFeature->disabled_at = null;
                $clinicFeature->save();
            }

            // 2. Disable ONLY features explicitly selected by Master Admin from disabling candidates list
            if (!empty($disableFeatureIds)) {
                $disabledFeatures = Feature::whereIn('id', $disableFeatureIds)->get()->keyBy('id');
                $clinicFeaturesToDisable = ClinicFeature::where('clinic_id', $clinic->id)
                    ->whereIn('feature_id', $disableFeatureIds)
                    ->get();

                foreach ($clinicFeaturesToDisable as $clinicFeature) {
                    $feature = $disabledFeatures->get($clinicFeature->feature_id);
                    if ($feature) {
                        $disabledFeatureNames[] = $feature->name;
                    }

                    $clinicFeature->is_enabled = false;
                    $clinicFeature->disabled_at = now();
                    $clinicFeature->save();
                }
            }

            // 3. Update active subscription's package_id if it exists to keep "Current Package" in sync
            $activeSubscription = $clinic->activeSubscription;
            if ($activeSubscription) {
                $activeSubscription->update([
                    'package_id' => $newPackage->id,
                ]);
            }

            // 4. Log detailed Activity Log
            $addedText = !empty($addedFeatureNames) ? "الميزات المفعّلة حديثاً: [" . implode(', ', $addedFeatureNames) . "]." : "لم تُضف ميزات جديدة.";
            $disabledText = !empty($disabledFeatureNames) ? "الميزات المعطّلة: [" . implode(', ', $disabledFeatureNames) . "]." : "لم تُعطل أي ميزات إضافية.";

            $this->activityLogService->log(
                $clinic->id,
                'change_clinic_package',
                "تم تطبيق قالب الباقة '{$newPackage->name}' للعيادة. {$addedText} {$disabledText}",
                $clinic
            );

            DB::afterCommit(static function () use ($clinic): void {
                ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);
            });

            return true;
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
        $clinic->update(['status' => $status]);

        $this->activityLogService->log(
            $clinic->id,
            'toggle_clinic_status',
            "تم تغيير حالة العيادة '{$clinic->name}' إلى '{$status}'.",
            $clinic
        );

        return $clinic;
    }

    /**
     * Delete clinic if no operational data exists.
     *
     * @param Clinic $clinic
     * @return bool
     */
    public function delete(Clinic $clinic): bool
    {
        if ($clinic->hasOperationalData()) {
            return false;
        }

        if ($clinic->logo) {
            $this->fileUploadService->delete($clinic->logo);
        }

        foreach ($clinic->staff()->get(['id', 'syndicate_card_path', 'medical_license_path', 'facility_license_path']) as $staff) {
            foreach (self::KYC_DOCUMENT_MAP as $meta) {
                $column = $meta['column'];
                if ($staff->{$column}) {
                    $this->fileUploadService->deletePrivate($staff->{$column});
                }
            }
        }

        return (bool) $clinic->delete();
    }

    /**
     * Change clinic app type manually.
     */
    public function changeAppType(Clinic $clinic, string $newType): Clinic
    {
        return DB::transaction(function () use ($clinic, $newType) {
            $oldType = $clinic->app_type;

            $qrToken = $clinic->workspace_qr_token;
            $shortCode = $clinic->workspace_short_code;

            if ($newType === 'workspace') {
                if (!$qrToken) {
                    $qrToken = \Illuminate\Support\Str::random(64);
                }
                if (!$shortCode) {
                    do {
                        $code = strtoupper(\Illuminate\Support\Str::random(6));
                    } while (Clinic::where('workspace_short_code', $code)->exists());
                    $shortCode = $code;
                }
            }

            // Update app type
            $clinic->update([
                'app_type' => $newType,
                'workspace_qr_token' => $qrToken,
                'workspace_short_code' => $shortCode,
            ]);

            // Update associated ClinicApp config status
            if ($clinic->app) {
                if ($newType === 'workspace') {
                    $clinic->app->update([
                        'status' => 'draft',
                        'android_package_name' => null,
                        'ios_bundle_id' => null,
                    ]);
                } else {
                    $clinic->app->update([
                        'status' => 'draft',
                    ]);
                }
            }

            // Log detailed Activity Log
            $desc = "تم تحويل نوع تطبيق العيادة يدوياً بواسطة الأدمن من " .
                    ($oldType === 'white_label' ? 'White-label' : 'Workspace') . " إلى " .
                    ($newType === 'white_label' ? 'White-label' : 'Workspace') . ".";

            $this->activityLogService->log(
                $clinic->id,
                'change_app_type',
                $desc,
                $clinic
            );

            return $clinic;
        });
    }

    /**
     * Read-only lookup of active clinics whose contracts expire within 7 days (safe for GET requests).
     */
    public function getExpiringContracts(): array
    {
        $thresholdDate = now()->addDays(7)->toDateString();
        $expiringClinics = [];

        $clinics = Clinic::select(['id', 'slug', 'name', 'doctor_name', 'ends_at'])
            ->where('status', 'active')
            ->whereNotNull('ends_at')
            ->whereDate('ends_at', '<=', $thresholdDate)
            ->get();

        foreach ($clinics as $clinic) {
            $expiringClinics[] = [
                'clinic'         => $clinic,
                'days_remaining' => now()->diffInDays($clinic->ends_at, false),
            ];
        }

        return $expiringClinics;
    }

    /**
     * Check expiring clinic contracts for daily reminder notifications (writes daily activity logs).
     */
    public function checkExpiringContracts(): array
    {
        $expiringClinics = $this->getExpiringContracts();

        if ($expiringClinics === []) {
            return [];
        }

        $clinicIds = collect($expiringClinics)->pluck('clinic.id');
        $loggedClinicIds = ActivityLog::whereIn('clinic_id', $clinicIds)
            ->where('action', 'daily_contract_expiry_reminder')
            ->whereDate('created_at', now()->toDateString())
            ->pluck('clinic_id')
            ->flip();

        foreach ($expiringClinics as $item) {
            $clinic = $item['clinic'];

            if (! $loggedClinicIds->has($clinic->id)) {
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

        return $expiringClinics;
    }
}
