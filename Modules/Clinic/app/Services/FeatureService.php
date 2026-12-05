<?php

namespace Modules\Clinic\Services;

use App\Models\Clinic;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class FeatureService
{
    public const ACTIVE_CACHE_KEY = 'all_active_features_v1';

    public const DROPDOWN_ALL_CACHE_KEY = 'all_features_dropdown_v1';

    public static function forgetCaches(): void
    {
        Cache::forget(self::ACTIVE_CACHE_KEY);
        Cache::forget(self::DROPDOWN_ALL_CACHE_KEY);
        Cache::forget('admin_dashboard_stats_v5');
    }

    /**
     * Get all active features cached as plain arrays for select dropdowns.
     *
     * @return \Illuminate\Support\Collection<int, object{id: int, name: string, name_en: ?string, key: string, price: float, price_type: string}>
     */
    public function getAllActive(): \Illuminate\Support\Collection
    {
        $rows = Cache::remember(self::ACTIVE_CACHE_KEY, 600, static function (): array {
            return Feature::where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'name_en', 'key', 'price', 'price_type'])
                ->map(static fn (Feature $feature): array => [
                    'id' => (int) $feature->id,
                    'name' => (string) $feature->name,
                    'name_en' => $feature->name_en,
                    'key' => (string) $feature->key,
                    'price' => (float) $feature->price,
                    'price_type' => (string) $feature->price_type,
                ])
                ->all();
        });

        return collect($rows)->map(static fn (array $row): object => (object) $row);
    }

    /**
     * Get all features (active and inactive) cached as plain arrays for filters/lookups.
     *
     * @return \Illuminate\Support\Collection<int, object{id: int, name: string, name_en: ?string, key: string, price: float, price_type: string, is_active: bool}>
     */
    public function getAllForDropdown(): \Illuminate\Support\Collection
    {
        $rows = Cache::remember(self::DROPDOWN_ALL_CACHE_KEY, 600, static function (): array {
            return Feature::query()
                ->orderBy('name')
                ->get(['id', 'name', 'name_en', 'key', 'price', 'price_type', 'is_active'])
                ->map(static fn (Feature $feature): array => [
                    'id' => (int) $feature->id,
                    'name' => (string) $feature->name,
                    'name_en' => $feature->name_en,
                    'key' => (string) $feature->key,
                    'price' => (float) $feature->price,
                    'price_type' => (string) $feature->price_type,
                    'is_active' => (bool) $feature->is_active,
                ])
                ->all();
        });

        return collect($rows)->map(static fn (array $row): object => (object) $row);
    }
    /**
     * Get paginated features with search and filters.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getPaginated(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Feature::query()
            ->select(['id', 'name', 'key', 'price', 'price_type', 'is_active']);

        // Search by name or key
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('key', 'like', "%{$search}%");
            });
        }

        // Filter by system active status
        if (isset($filters['status']) && $filters['status'] !== '') {
            $status = $filters['status'] === 'active' ? 1 : 0;
            $query->where('is_active', $status);
        }

        // Filter by price type
        if (!empty($filters['price_type'])) {
            $query->where('price_type', $filters['price_type']);
        }

        return $query->latest()->paginate($perPage)->withQueryString();
    }

    /**
     * Store a new feature in the catalog.
     *
     * @param array $data
     * @return Feature
     */
    public function store(array $data): Feature
    {
        return Feature::create($data);
    }

    /**
     * Update an existing feature in the catalog.
     *
     * @param Feature $feature
     * @param array $data
     * @return bool
     */
    public function update(Feature $feature, array $data): bool
    {
        return $feature->update($data);
    }

    /**
     * Delete a feature, or deactivate it if it's in use by packages or clinics.
     *
     * @param Feature $feature
     * @return string
     */
    public function delete(Feature $feature): string
    {
        if ($feature->inUse()) {
            $feature->update(['is_active' => false]);
            return 'deactivated';
        }

        $feature->delete();
        return 'deleted';
    }

    /**
     * Toggle the system-wide status of a feature.
     *
     * @param Feature $feature
     * @param bool $isActive
     * @return Feature
     */
    public function toggleStatus(Feature $feature, bool $isActive): Feature
    {
        $feature->update(['is_active' => $isActive]);
        return $feature;
    }

    /**
     * Activate a feature for a specific clinic.
     * If the feature price_type is 'one_time', issue a one-time add-on invoice via the shared billing helper.
     *
     * @param Clinic $clinic
     * @param Feature $feature
     * @return ClinicFeature
     */
    public function activateFeatureForClinic(Clinic $clinic, Feature $feature): ClinicFeature
    {
        return DB::transaction(function () use ($clinic, $feature) {
            $existingClinicFeature = ClinicFeature::where('clinic_id', $clinic->id)
                ->where('feature_id', $feature->id)
                ->lockForUpdate()
                ->first();

            $wasAlreadyEnabled = $existingClinicFeature ? (bool) $existingClinicFeature->is_enabled : false;
            $price = (float) $feature->price;

            // Save activation in clinic_features preserving the current price
            $clinicFeature = ClinicFeature::updateOrCreate(
                [
                    'clinic_id' => $clinic->id,
                    'feature_id' => $feature->id,
                ],
                [
                    'is_enabled' => true,
                    'price' => $price,
                    'enabled_at' => now(),
                    'disabled_at' => null,
                ]
            );

            app(ClinicFeatureService::class)->issueOneTimeAddonInvoiceIfEligible(
                $clinic,
                $feature,
                $price,
                $wasAlreadyEnabled
            );

            return $clinicFeature;
        });
    }
}
