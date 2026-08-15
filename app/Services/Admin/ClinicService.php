<?php

namespace App\Services\Admin;

use App\Models\ActivityLog;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicBilling;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Package;
use App\Models\Permission;
use App\Models\Role;
use App\Services\FileUploadService;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ClinicService
{
    protected FileUploadService $fileUploadService;

    public function __construct(FileUploadService $fileUploadService)
    {
        $this->fileUploadService = $fileUploadService;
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
            ->with(['specialty', 'user', 'billings.package', 'app', 'staff']);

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

        return $query->latest('id')->paginate($perPage)->withQueryString();
    }

    /**
     * Store a new clinic entity along with doctor owner, initial package features & app config.
     *
     * @param array $data
     * @param UploadedFile|null $logoFile
     * @return Clinic
     */
    public function store(array $data, ?UploadedFile $logoFile = null): Clinic
    {
        return DB::transaction(function () use ($data, $logoFile) {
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

            // Create initial subscription invoice in clinic_billing table
            if ($package) {
                $monthsCount = $billingCycle === 'yearly' ? 12 : 1;

                ClinicBilling::create([
                    'clinic_id'        => $clinic->id,
                    'package_id'       => $package->id,
                    'amount'           => $package->price,
                    'billing_cycle'    => $billingCycle,
                    'starts_at'        => $startsAt->toDateString(),
                    'ends_at'          => $endsAt->toDateString(),
                    'auto_renew'       => true,
                    'months_count'     => $monthsCount,
                    'discount_percent' => 0,
                    'discount_amount'  => 0,
                    'gross_amount'     => $package->price,
                    'net_amount'       => $package->price,
                    'payment_status'   => 'paid',
                ]);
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

            // Create Doctor Owner ClinicStaff
            ClinicStaff::create([
                'clinic_id'  => $clinic->id,
                'role_id'    => $role->id,
                'staff_type' => 'doctor',
                'name'       => $clinic->doctor_name,
                'phone'      => $clinic->doctor_phone,
                'email'      => $clinic->doctor_email,
                'password'   => bcrypt('123456789'),
                'is_active'  => true,
            ]);

            // Log Activity
            ActivityLog::create([
                'clinic_id'    => $clinic->id,
                'user_id'      => auth()->id(),
                'causer_type'  => auth()->check() ? get_class(auth()->user()) : null,
                'causer_id'    => auth()->id(),
                'subject_type' => Clinic::class,
                'subject_id'   => $clinic->id,
                'action'       => 'create_clinic',
                'description'  => "تم إنشاء العيادة '{$clinic->name}' وحساب الطبيب المالك '{$clinic->doctor_name}' بنجاح مع تفعيل ميزات الباقة الأولى.",
            ]);

            $this->clearClinicCaches($clinic);

            return $clinic;
        });
    }

    /**
     * Update clinic data, doctor details, or visual identity.
     *
     * @param Clinic $clinic
     * @param array $data
     * @param UploadedFile|null $logoFile
     * @return Clinic
     */
    public function update(Clinic $clinic, array $data, ?UploadedFile $logoFile = null): Clinic
    {
        return DB::transaction(function () use ($clinic, $data, $logoFile) {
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
                $doctorStaff->update([
                    'name'  => $data['doctor_name'],
                    'phone' => $data['doctor_phone'],
                    'email' => $data['doctor_email'] ?? $doctorStaff->email,
                ]);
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
            ActivityLog::create([
                'clinic_id'    => $clinic->id,
                'user_id'      => auth()->id(),
                'causer_type'  => auth()->check() ? get_class(auth()->user()) : null,
                'causer_id'    => auth()->id(),
                'subject_type' => Clinic::class,
                'subject_id'   => $clinic->id,
                'action'       => 'update_clinic',
                'description'  => "تم تحديث بيانات العيادة '{$clinic->name}' والطبيب المالك بواسطة Master Admin.",
            ]);

            $this->clearClinicCaches($clinic);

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
                $disabledFeatures = Feature::whereIn('id', $disableFeatureIds)->get();
                foreach ($disabledFeatures as $feature) {
                    $disabledFeatureNames[] = $feature->name;
                    ClinicFeature::where('clinic_id', $clinic->id)
                        ->where('feature_id', $feature->id)
                        ->update([
                            'is_enabled'  => false,
                            'disabled_at' => now(),
                        ]);
                }
            }

            // 3. Log detailed Activity Log
            $addedText = !empty($addedFeatureNames) ? "الميزات المفعّلة حديثاً: [" . implode(', ', $addedFeatureNames) . "]." : "لم تُضف ميزات جديدة.";
            $disabledText = !empty($disabledFeatureNames) ? "الميزات المعطّلة: [" . implode(', ', $disabledFeatureNames) . "]." : "لم تُعطل أي ميزات إضافية.";

            ActivityLog::create([
                'clinic_id'    => $clinic->id,
                'user_id'      => auth()->id(),
                'causer_type'  => auth()->check() ? get_class(auth()->user()) : null,
                'causer_id'    => auth()->id(),
                'subject_type' => Clinic::class,
                'subject_id'   => $clinic->id,
                'action'       => 'change_clinic_package',
                'description'  => "تم تطبيق قالب الباقة '{$newPackage->name}' للعيادة. {$addedText} {$disabledText}",
            ]);

            $this->clearClinicCaches($clinic);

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

        ActivityLog::create([
            'clinic_id'    => $clinic->id,
            'user_id'      => auth()->id(),
            'causer_type'  => auth()->check() ? get_class(auth()->user()) : null,
            'causer_id'    => auth()->id(),
            'subject_type' => Clinic::class,
            'subject_id'   => $clinic->id,
            'action'       => 'toggle_clinic_status',
            'description'  => "تم تغيير حالة العيادة '{$clinic->name}' إلى '{$status}'.",
        ]);

        $this->clearClinicCaches($clinic);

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

        $this->clearClinicCaches($clinic);

        return (bool) $clinic->delete();
    }

    /**
     * Clear all cached keys for a clinic.
     *
     * @param Clinic $clinic
     * @return void
     */
    protected function clearClinicCaches(Clinic $clinic): void
    {
        \Illuminate\Support\Facades\Cache::forget("clinic_{$clinic->id}_features_matrix");
        \Illuminate\Support\Facades\Cache::forget("clinic_{$clinic->id}_active_features");
        \Illuminate\Support\Facades\Cache::forget("api_clinic_app_config_{$clinic->id}");
        if (!empty($clinic->slug)) {
            \Illuminate\Support\Facades\Cache::forget("api_clinic_app_config_slug_{$clinic->slug}");
        }
        \Illuminate\Support\Facades\Cache::forget('admin_dashboard_stats_v3');
    }
}
