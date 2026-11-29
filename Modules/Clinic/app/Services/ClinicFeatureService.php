<?php

namespace Modules\Clinic\Services;

use App\Models\Clinic;
use Modules\Payment\Models\ClinicBilling;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;
use App\Services\ActivityLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClinicFeatureService
{
    protected ActivityLogService $activityLogService;

    /**
     * Check if multi-language (i18n) support is enabled.
     * Single Authoritative Source of Truth: Global application config (`config('clinicapps.multi_language_enabled')` / CLINIC_MULTI_LANGUAGE_ENABLED).
     *
     * @param  Clinic|null  $clinic  Reserved for future per-clinic tenancy if supported by DB/seeders.
     */
    public function isMultiLanguageEnabled(?Clinic $clinic = null): bool
    {
        return (bool) config('clinicapps.multi_language_enabled', false);
    }

    public function __construct(ActivityLogService $activityLogService)
    {
        $this->activityLogService = $activityLogService;
    }

    /**
     * Invalidate all cached feature matrices and mobile app config payloads for a clinic.
     */
    public static function forgetClinicCaches(int $clinicId, ?string $slug = null): void
    {
        Cache::forget("clinic_{$clinicId}_features_matrix");
        Cache::forget("clinic_{$clinicId}_active_features");
        Cache::forget("api_clinic_app_config_{$clinicId}");
        Cache::forget("api_clinic_app_config_{$clinicId}_0");
        Cache::forget("api_clinic_app_config_{$clinicId}_1");

        if (! empty($slug)) {
            Cache::forget("api_clinic_app_config_slug_{$slug}");
        }

        Cache::forget('admin_dashboard_stats_v5');
    }

    /**
     * Get paginated clinic feature flags with filters.
     */
    public function getPaginatedClinicFeatures(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = ClinicFeature::query()
            ->select(['id', 'clinic_id', 'feature_id', 'is_enabled', 'price', 'notes', 'updated_at'])
            ->with([
                'clinic:id,name,doctor_name',
                'feature:id,name,key,price,is_active',
            ]);

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->whereHas('clinic', function ($cq) use ($search) {
                    $cq->where('name', 'like', "%{$search}%")
                        ->orWhere('doctor_name', 'like', "%{$search}%");
                })->orWhereHas('feature', function ($fq) use ($search) {
                    $fq->where('name', 'like', "%{$search}%")
                        ->orWhere('key', 'like', "%{$search}%");
                });
            });
        }

        if (! empty($filters['clinic_id'])) {
            $query->where('clinic_id', $filters['clinic_id']);
        }

        if (! empty($filters['feature_id'])) {
            $query->where('feature_id', $filters['feature_id']);
        }

        if (isset($filters['is_enabled']) && $filters['is_enabled'] !== '') {
            $isEnabled = $filters['is_enabled'] == '1' || $filters['is_enabled'] === 'active';
            $query->where('is_enabled', $isEnabled);
        }

        return $query->latest('updated_at')->paginate($perPage)->withQueryString();
    }

    /**
     * Get feature flags matrix for a specific clinic (showing all system features and clinic status).
     * Cached for high performance with automatic invalidation.
     */
    public function getClinicFeaturesMatrix(Clinic $clinic): array
    {
        $cacheKey = "clinic_{$clinic->id}_features_matrix";

        return Cache::remember($cacheKey, 600, function () use ($clinic) {
            $systemFeatures = Feature::select(['id', 'name', 'key', 'description', 'price_type', 'price', 'is_active'])
                ->orderBy('name')
                ->get();
            $clinicFeaturesMap = ClinicFeature::select(['id', 'feature_id', 'is_enabled', 'price', 'enabled_at', 'disabled_at', 'notes'])
                ->where('clinic_id', $clinic->id)
                ->get()
                ->keyBy('feature_id');

            $matrix = [];
            foreach ($systemFeatures as $feature) {
                $clinicFeature = $clinicFeaturesMap->get($feature->id);
                $isEnabled = $clinicFeature ? (bool) $clinicFeature->is_enabled : false;

                $matrix[] = [
                    'feature_id' => $feature->id,
                    'feature_name' => $feature->name,
                    'feature_key' => $feature->key,
                    'feature_description' => $feature->description,
                    'price_type' => $feature->price_type,
                    'default_price' => (float) $feature->price,
                    'is_system_active' => (bool) $feature->is_active,
                    'clinic_feature_id' => $clinicFeature ? $clinicFeature->id : null,
                    'is_enabled' => $isEnabled,
                    'clinic_price' => $clinicFeature ? (float) $clinicFeature->price : (float) $feature->price,
                    'is_custom_price' => $clinicFeature && (float) $clinicFeature->price !== (float) $feature->price,
                    'enabled_at' => $clinicFeature && $clinicFeature->enabled_at ? $clinicFeature->enabled_at->format('Y-m-d H:i') : null,
                    'disabled_at' => $clinicFeature && $clinicFeature->disabled_at ? $clinicFeature->disabled_at->format('Y-m-d H:i') : null,
                    'notes' => $clinicFeature ? $clinicFeature->notes : null,
                ];
            }

            return $matrix;
        });
    }

    /**
     * Toggle or update a single feature flag for a specific clinic.
     * Enforces Business Rule: Cannot enable a feature disabled at system catalog level.
     */
    public function toggleClinicFeature(array $data): ClinicFeature
    {
        return DB::transaction(function () use ($data) {
            $clinic = Clinic::findOrFail($data['clinic_id']);
            $feature = Feature::findOrFail($data['feature_id']);

            $targetIsEnabled = (bool) $data['is_enabled'];

            // Business Rule Validation: Cannot enable a feature disabled system-wide in catalog (1.1.2)
            if ($targetIsEnabled && ! $feature->is_active) {
                throw ValidationException::withMessages([
                    'feature_id' => "لا يمكن تفعيل هذه الميزة ('{$feature->name}') للعيادة لأنها معطّلة على مستوى النظام بالكامل في كتالوج الميزات (1.1.2).",
                ]);
            }

            // Determine custom or default price
            $price = isset($data['price']) && $data['price'] !== '' && $data['price'] !== null
                ? (float) $data['price']
                : (float) $feature->price;

            $notes = ! empty($data['notes']) ? trim($data['notes']) : null;

            // Existing record check
            $existingClinicFeature = ClinicFeature::where('clinic_id', $clinic->id)
                ->where('feature_id', $feature->id)
                ->first();

            $oldStatusText = $existingClinicFeature
                ? ($existingClinicFeature->is_enabled ? 'مفعّلة' : 'معطّلة')
                : 'غير موجودة';

            $newStatusText = $targetIsEnabled ? 'مفعّلة' : 'معطّلة';

            $updateData = [
                'is_enabled' => $targetIsEnabled,
                'price' => $price,
                'notes' => $notes,
            ];

            if ($targetIsEnabled) {
                $updateData['enabled_at'] = now();
                $updateData['disabled_at'] = null;
            } else {
                $updateData['disabled_at'] = now();
            }

            $clinicFeature = ClinicFeature::updateOrCreate(
                [
                    'clinic_id' => $clinic->id,
                    'feature_id' => $feature->id,
                ],
                $updateData
            );

            // Business Rule: One-time payment features automatically create an addon invoice in clinic_billing
            if ($targetIsEnabled && $feature->price_type === 'one_time' && $price > 0) {
                ClinicBilling::create([
                    'clinic_id' => $clinic->id,
                    'package_id' => $clinic->package_id ?? 1,
                    'amount' => $price,
                    'billing_cycle' => 'monthly',
                    'starts_at' => now(),
                    'ends_at' => now()->addYear(),
                    'auto_renew' => false,
                    'payment_status' => 'pending',
                ]);
            }

            // Log Activity (Who, When, Clinic, Feature, Old -> New Status, Price, Notes)
            $logAction = $targetIsEnabled ? 'enable_clinic_feature' : 'disable_clinic_feature';
            $logDescription = "تم تغيير حالة الميزة '{$feature->name}' للعيادة '{$clinic->name}' من [{$oldStatusText}] إلى [{$newStatusText}]. (السعر: {$price} ج.م".($notes ? " - السبب/الملاحظات: {$notes}" : '').').';

            // Log activity via Service
            $this->activityLogService->log(
                $clinic->id,
                $logAction,
                $logDescription,
                $clinicFeature
            );

            return $clinicFeature;
        });
    }

    /**
     * Get active features array for Clinic App Config API endpoint.
     * Returns ONLY features enabled for the clinic AND active at system catalog level.
     * Cached for high performance with automatic invalidation.
     */
    public function getActiveFeaturesForAppConfig(Clinic $clinic): array
    {
        $cacheKey = "clinic_{$clinic->id}_active_features";

        return Cache::remember($cacheKey, 600, function () use ($clinic) {
            if (! \Illuminate\Support\Facades\Schema::hasTable('clinic_features') || ! \Illuminate\Support\Facades\Schema::hasTable('features')) {
                return [];
            }

            try {
                $clinicFeatures = ClinicFeature::where('clinic_id', $clinic->id)
                    ->where('is_enabled', true)
                    ->whereHas('feature', function ($q) {
                        $q->where('is_active', true);
                    })
                    ->with('feature')
                    ->get();

                $configMap = [];
                foreach ($clinicFeatures as $cf) {
                    if ($cf->feature) {
                        $configMap[$cf->feature->key] = [
                            'enabled' => true,
                            'name' => $cf->feature->name,
                            'price_type' => $cf->feature->price_type,
                        ];
                    }
                }

                return $configMap;
            } catch (\Throwable $e) {
                return [];
            }
        });
    }

    /**
     * Resolves the app config payload for a clinic identified by ID or slug.
     * Caches the computed configuration for 10 minutes.
     */
    public function getClinicAppConfigPayload(?int $clinicId, ?string $slug = null): ?array
    {
        $clinic = $this->findActiveClinic($clinicId, $slug);

        if (! $clinic) {
            return null;
        }

        $multiLanguageEnabled = $this->isMultiLanguageEnabled($clinic);
        $cacheKey = "api_clinic_app_config_{$clinic->id}_".($multiLanguageEnabled ? '1' : '0');

        return Cache::remember($cacheKey, 600, function () use ($clinic, $multiLanguageEnabled) {
            $activeFeatures = $this->getActiveFeaturesForAppConfig($clinic);
            $appConfig = null;
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('clinic_apps')) {
                    $appConfig = $clinic->app;
                }
            } catch (\Throwable $e) {
                $appConfig = null;
            }

            return [
                'success' => true,
                'clinic' => [
                    'id' => $clinic->id,
                    'name' => $clinic->name,
                    'slug' => $clinic->slug,
                    'doctor_name' => $clinic->doctor_name,
                    'specialty' => $clinic->specialty?->name,
                    'description' => $clinic->description,
                    'logo_url' => $clinic->logo ? '/storage/'.ltrim($clinic->logo, '/') : null,
                    'primary_color' => $clinic->primary_color,
                    'secondary_color' => $clinic->secondary_color,
                    'status' => $clinic->status,
                ],
                'branding' => [
                    'primary_color'   => $clinic->primary_color,
                    'secondary_color' => $clinic->secondary_color,
                    'logo_url'        => $clinic->logo ? '/storage/'.ltrim($clinic->logo, '/') : null,
                ],
                'features' => $activeFeatures,
                // Documented null: No database table or column exists for dynamic onboarding slides; client falls back cleanly to local icon-based slides
                'onboarding_slides' => null,
                'multi_language_enabled' => $multiLanguageEnabled,
                'app_config' => $appConfig ? [
                    'app_name' => $appConfig->app_name,
                    'primary_color' => $appConfig->primary_color,
                    'secondary_color' => $appConfig->secondary_color,
                    'android_package_name' => $appConfig->android_package_name,
                    'ios_bundle_id' => $appConfig->ios_bundle_id,
                    'version' => $appConfig->version,
                    'build_number' => $appConfig->build_number,
                    'status' => $appConfig->status,
                    'google_play_url' => $appConfig->google_play_url,
                    'app_store_url' => $appConfig->app_store_url,
                    'multi_language_enabled' => $multiLanguageEnabled,
                ] : null,
            ];
        });
    }

    /**
     * Finds an active clinic by ID or slug.
     */
    public function findActiveClinic(?int $clinicId, ?string $slug = null): ?Clinic
    {
        $query = Clinic::query()->where('status', 'active');

        if (\Illuminate\Support\Facades\Schema::hasTable('clinic_apps')) {
            $query->with('app');
        }

        if ($clinicId !== null) {
            return $query->where('id', $clinicId)->first();
        }

        if ($slug !== null && $slug !== '') {
            return $query->where('slug', $slug)->first();
        }

        return null;
    }

    /**
     * Finds an active clinic with specialty relation loaded (used in mobile onboarding).
     */
    public function findActiveClinicWithSpecialty(?int $clinicId): ?Clinic
    {
        if ($clinicId === null) {
            return null;
        }

        return Clinic::with('specialty')
            ->where('id', $clinicId)
            ->where('status', 'active')
            ->first();
    }
}
