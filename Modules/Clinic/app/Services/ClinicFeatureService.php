<?php

namespace Modules\Clinic\Services;

use App\Models\Clinic;
use Modules\Payment\Models\ClinicBilling;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;
use App\Services\ActivityLogService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as ConcreteLengthAwarePaginator;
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
        $tenantManager = app(TenantManager::class);

        if (! $tenantManager->isMultiDatabaseEnabled()) {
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

        $targetDatabases = null;
        if (! empty($filters['clinic_id'])) {
            $targetClinic = Clinic::select(['id', 'database_name'])->find((int) $filters['clinic_id']);
            $targetDatabases = $targetClinic ? [$targetClinic->getDatabaseName()] : [];
        }

        $matchingClinicIds = null;
        $matchingFeatureIds = null;
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $matchingClinicIds = Clinic::query()
                ->where('name', 'like', "%{$search}%")
                ->orWhere('doctor_name', 'like', "%{$search}%")
                ->pluck('id')
                ->all();
            $matchingFeatureIds = Feature::query()
                ->where('name', 'like', "%{$search}%")
                ->orWhere('key', 'like', "%{$search}%")
                ->pluck('id')
                ->all();
        }

        $clinicsById = Clinic::select(['id', 'name', 'doctor_name'])->get()->keyBy('id');
        $featuresById = Feature::select(['id', 'name', 'key', 'price', 'is_active'])->get()->keyBy('id');

        return $tenantManager->paginateAcrossDatabases(
            queryFactory: function () use ($filters, $matchingClinicIds, $matchingFeatureIds) {
                $query = ClinicFeature::withoutGlobalScopes()
                    ->select(['id', 'clinic_id', 'feature_id', 'is_enabled', 'price', 'notes', 'updated_at']);

                if ($matchingClinicIds !== null && $matchingFeatureIds !== null) {
                    $query->where(function ($q) use ($matchingClinicIds, $matchingFeatureIds): void {
                        $q->whereIn('clinic_id', $matchingClinicIds ?: [0])
                            ->orWhereIn('feature_id', $matchingFeatureIds ?: [0]);
                    });
                }

                if (! empty($filters['clinic_id'])) {
                    $query->where('clinic_id', (int) $filters['clinic_id']);
                }
                if (! empty($filters['feature_id'])) {
                    $query->where('feature_id', (int) $filters['feature_id']);
                }
                if (isset($filters['is_enabled']) && $filters['is_enabled'] !== '') {
                    $isEnabled = $filters['is_enabled'] == '1' || $filters['is_enabled'] === 'active';
                    $query->where('is_enabled', $isEnabled);
                }

                return $query;
            },
            perPage: $perPage,
            databases: $targetDatabases,
            orderBy: [['updated_at', 'desc'], ['id', 'desc']],
            hydrator: static function (ClinicFeature $row) use ($clinicsById, $featuresById): void {
                $row->setRelation('clinic', $clinicsById->get($row->clinic_id));
                $row->setRelation('feature', $featuresById->get($row->feature_id));
            }
        );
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
            $clinicFeaturesMap = app(TenantManager::class)->runInDatabase(
                $clinic->getDatabaseName(),
                fn () => ClinicFeature::withoutGlobalScopes()
                    ->select(['id', 'feature_id', 'is_enabled', 'price', 'enabled_at', 'disabled_at', 'notes'])
                    ->where('clinic_id', $clinic->id)
                    ->get()
                    ->keyBy('feature_id')
            );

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
        $clinic = Clinic::select(['id', 'name', 'slug', 'database_name'])->findOrFail($data['clinic_id']);
        $feature = Feature::select(['id', 'name', 'key', 'price', 'price_type', 'is_active'])->findOrFail($data['feature_id']);
        $targetIsEnabled = (bool) $data['is_enabled'];

        // Business Rule Validation: Cannot enable a feature disabled system-wide in catalog (1.1.2)
        if ($targetIsEnabled && ! $feature->is_active) {
            throw ValidationException::withMessages([
                'feature_id' => "لا يمكن تفعيل هذه الميزة ('{$feature->name}') للعيادة لأنها معطّلة على مستوى النظام بالكامل في كتالوج الميزات (1.1.2).",
            ]);
        }

        return app(TenantManager::class)->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, $feature, $data, $targetIsEnabled): ClinicFeature {
            $tenantConn = (new ClinicFeature())->getConnectionName();

            return DB::connection($tenantConn)->transaction(function () use ($clinic, $feature, $data, $targetIsEnabled): ClinicFeature {
                // Determine custom or default price
                $price = isset($data['price']) && $data['price'] !== '' && $data['price'] !== null
                    ? (float) $data['price']
                    : (float) $feature->price;

                $notes = ! empty($data['notes']) ? trim($data['notes']) : null;

                // Existing record check with row lock to prevent concurrent duplicate add-on invoicing
                $existingClinicFeature = ClinicFeature::where('clinic_id', $clinic->id)
                    ->where('feature_id', $feature->id)
                    ->lockForUpdate()
                    ->first();

                $wasAlreadyEnabled = $existingClinicFeature ? (bool) $existingClinicFeature->is_enabled : false;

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

                // Business Rule: One-time add-on features create a single invoice if not already included or invoiced
                if ($targetIsEnabled) {
                    $this->issueOneTimeAddonInvoiceIfEligible($clinic, $feature, $price, $wasAlreadyEnabled);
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
        });
    }

    /**
     * Issue a single one-time add-on invoice for a clinic feature when eligible.
     * Prevents duplicate billing across re-activations and excludes features already included in the clinic's package.
     */
    public function issueOneTimeAddonInvoiceIfEligible(
        Clinic $clinic,
        Feature $feature,
        float $price,
        bool $wasAlreadyEnabled = false
    ): ?ClinicBilling {
        if ($feature->price_type !== 'one_time' || $price <= 0) {
            return null;
        }

        $currentPackage = $clinic->currentPackage();
        if ($currentPackage && $currentPackage->features()->where('features.id', $feature->id)->exists()) {
            return null;
        }

        $existingInvoice = ClinicBilling::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->where('feature_id', $feature->id)
            ->where('invoice_type', ClinicBilling::TYPE_ADDON)
            ->whereIn('payment_status', ['paid', 'pending'])
            ->lockForUpdate()
            ->first();

        if ($existingInvoice) {
            if (
                $existingInvoice->payment_status === 'pending'
                && (float) $existingInvoice->discount_percent === 0.0
                && (float) $existingInvoice->discount_amount === 0.0
                && round((float) $existingInvoice->amount, 2) !== round($price, 2)
            ) {
                $existingInvoice->update([
                    'amount' => $price,
                    'gross_amount' => $price,
                    'net_amount' => $price,
                ]);
            }

            return null;
        }

        if ($wasAlreadyEnabled) {
            return null;
        }

        return ClinicBilling::create([
            'clinic_id' => $clinic->id,
            'package_id' => null,
            'feature_id' => $feature->id,
            'invoice_type' => ClinicBilling::TYPE_ADDON,
            'amount' => $price,
            'billing_cycle' => ClinicBilling::CYCLE_ONE_TIME,
            'starts_at' => now()->toDateString(),
            'ends_at' => null,
            'auto_renew' => false,
            'months_count' => 0,
            'discount_percent' => 0,
            'discount_amount' => 0,
            'gross_amount' => $price,
            'net_amount' => $price,
            'payment_status' => 'pending',
        ]);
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
            return app(TenantManager::class)->runInDatabase($clinic->getDatabaseName(), function () use ($clinic): array {
                if (! \Illuminate\Support\Facades\Schema::hasTable('clinic_features') || ! \Illuminate\Support\Facades\Schema::hasTable('features')) {
                    return [];
                }

                try {
                    $activeFeatureIds = Feature::where('is_active', true)->pluck('id', 'id');
                    $clinicFeatures = ClinicFeature::withoutGlobalScopes()
                        ->where('clinic_id', $clinic->id)
                        ->where('is_enabled', true)
                        ->whereIn('feature_id', $activeFeatureIds->keys())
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
            $appConfig = app(TenantManager::class)->runInDatabase($clinic->getDatabaseName(), function () use ($clinic) {
                try {
                    if (\Illuminate\Support\Facades\Schema::hasTable('clinic_apps')) {
                        return \Modules\Clinic\Models\ClinicApp::withoutGlobalScopes()
                            ->where('clinic_id', $clinic->id)
                            ->first();
                    }
                } catch (\Throwable $e) {
                    return null;
                }

                return null;
            });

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

        $clinic = null;
        if ($clinicId !== null) {
            $clinic = $query->where('id', $clinicId)->first();
        } elseif ($slug !== null && $slug !== '') {
            $clinic = $query->where('slug', $slug)->first();
        }

        if ($clinic) {
            app(TenantManager::class)->runInDatabase($clinic->getDatabaseName(), function () use ($clinic): void {
                if (\Illuminate\Support\Facades\Schema::hasTable('clinic_apps')) {
                    $clinic->load('app');
                }
            });
        }

        return $clinic;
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
