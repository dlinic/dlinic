<?php

namespace App\Services\Admin;

use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\Feature;
use App\Models\ClinicBilling;
use App\Services\ActivityLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

use Illuminate\Support\Facades\Cache;

class ClinicFeatureService
{
    protected ActivityLogService $activityLogService;

    public function __construct(ActivityLogService $activityLogService)
    {
        $this->activityLogService = $activityLogService;
    }
    /**
     * Get paginated clinic feature flags with filters.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getPaginatedClinicFeatures(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = ClinicFeature::query()->with(['clinic', 'feature']);

        if (!empty($filters['search'])) {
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

        if (!empty($filters['clinic_id'])) {
            $query->where('clinic_id', $filters['clinic_id']);
        }

        if (!empty($filters['feature_id'])) {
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
     *
     * @param Clinic $clinic
     * @return array
     */
    public function getClinicFeaturesMatrix(Clinic $clinic): array
    {
        $cacheKey = "clinic_{$clinic->id}_features_matrix";

        return Cache::remember($cacheKey, 600, function () use ($clinic) {
            $systemFeatures = Feature::orderBy('name')->get();
            $clinicFeaturesMap = ClinicFeature::where('clinic_id', $clinic->id)
                ->get()
                ->keyBy('feature_id');

            $matrix = [];
            foreach ($systemFeatures as $feature) {
                $clinicFeature = $clinicFeaturesMap->get($feature->id);
                $isEnabled = $clinicFeature ? (bool)$clinicFeature->is_enabled : false;

                $matrix[] = [
                    'feature_id'          => $feature->id,
                    'feature_name'        => $feature->name,
                    'feature_key'         => $feature->key,
                    'feature_description' => $feature->description,
                    'price_type'          => $feature->price_type,
                    'default_price'       => (float)$feature->price,
                    'is_system_active'    => (bool)$feature->is_active,
                    'clinic_feature_id'   => $clinicFeature ? $clinicFeature->id : null,
                    'is_enabled'          => $isEnabled,
                    'clinic_price'        => $clinicFeature ? (float)$clinicFeature->price : (float)$feature->price,
                    'is_custom_price'     => $clinicFeature && (float)$clinicFeature->price !== (float)$feature->price,
                    'enabled_at'          => $clinicFeature && $clinicFeature->enabled_at ? $clinicFeature->enabled_at->format('Y-m-d H:i') : null,
                    'disabled_at'         => $clinicFeature && $clinicFeature->disabled_at ? $clinicFeature->disabled_at->format('Y-m-d H:i') : null,
                    'notes'               => $clinicFeature ? $clinicFeature->notes : null,
                ];
            }

            return $matrix;
        });
    }

    /**
     * Toggle or update a single feature flag for a specific clinic.
     * Enforces Business Rule: Cannot enable a feature disabled at system catalog level.
     *
     * @param array $data
     * @return ClinicFeature
     */
    public function toggleClinicFeature(array $data): ClinicFeature
    {
        return DB::transaction(function () use ($data) {
            $clinic = Clinic::findOrFail($data['clinic_id']);
            $feature = Feature::findOrFail($data['feature_id']);

            $targetIsEnabled = (bool)$data['is_enabled'];

            // Business Rule Validation: Cannot enable a feature disabled system-wide in catalog (1.1.2)
            if ($targetIsEnabled && !$feature->is_active) {
                throw ValidationException::withMessages([
                    'feature_id' => "لا يمكن تفعيل هذه الميزة ('{$feature->name}') للعيادة لأنها معطّلة على مستوى النظام بالكامل في كتالوج الميزات (1.1.2).",
                ]);
            }

            // Determine custom or default price
            $price = isset($data['price']) && $data['price'] !== '' && $data['price'] !== null
                ? (float)$data['price']
                : (float)$feature->price;

            $notes = !empty($data['notes']) ? trim($data['notes']) : null;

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
                'price'      => $price,
                'notes'      => $notes,
            ];

            if ($targetIsEnabled) {
                $updateData['enabled_at'] = now();
                $updateData['disabled_at'] = null;
            } else {
                $updateData['disabled_at'] = now();
            }

            $clinicFeature = ClinicFeature::updateOrCreate(
                [
                    'clinic_id'  => $clinic->id,
                    'feature_id' => $feature->id,
                ],
                $updateData
            );

            // Business Rule: One-time payment features automatically create an addon invoice in clinic_billing
            if ($targetIsEnabled && $feature->price_type === 'one_time' && $price > 0) {
                ClinicBilling::create([
                    'clinic_id'      => $clinic->id,
                    'package_id'     => $clinic->package_id ?? 1,
                    'amount'         => $price,
                    'billing_cycle'  => 'monthly',
                    'starts_at'      => now(),
                    'ends_at'        => now()->addYear(),
                    'auto_renew'     => false,
                    'payment_status' => 'pending',
                ]);
            }

            // Log Activity (Who, When, Clinic, Feature, Old -> New Status, Price, Notes)
            $logAction = $targetIsEnabled ? 'enable_clinic_feature' : 'disable_clinic_feature';
            $logDescription = "تم تغيير حالة الميزة '{$feature->name}' للعيادة '{$clinic->name}' من [{$oldStatusText}] إلى [{$newStatusText}]. (السعر: {$price} ج.م" . ($notes ? " - السبب/الملاحظات: {$notes}" : "") . ").";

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
     *
     * @param Clinic $clinic
     * @return array
     */
    public function getActiveFeaturesForAppConfig(Clinic $clinic): array
    {
        $cacheKey = "clinic_{$clinic->id}_active_features";

        return Cache::remember($cacheKey, 600, function () use ($clinic) {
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
                        'enabled'    => true,
                        'name'       => $cf->feature->name,
                        'price_type' => $cf->feature->price_type,
                    ];
                }
            }

            return $configMap;
        });
    }
}
