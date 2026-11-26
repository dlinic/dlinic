<?php

namespace Modules\Clinic\Services;

use App\Models\Clinic;
use Modules\Payment\Models\ClinicBilling;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class FeatureService
{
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
     * If the feature price_type is 'one_time', automatically create an addon invoice in clinic_billing.
     *
     * @param Clinic $clinic
     * @param Feature $feature
     * @return ClinicFeature
     */
    public function activateFeatureForClinic(Clinic $clinic, Feature $feature): ClinicFeature
    {
        return DB::transaction(function () use ($clinic, $feature) {
            // Save activation in clinic_features preserving the current price
            $clinicFeature = ClinicFeature::updateOrCreate(
                [
                    'clinic_id'  => $clinic->id,
                    'feature_id' => $feature->id,
                ],
                [
                    'is_enabled'  => true,
                    'price'       => $feature->price,
                    'enabled_at'  => now(),
                    'disabled_at' => null,
                ]
            );

            // Business Rule: One-time payment features automatically create an addon invoice in clinic_billing
            if ($feature->price_type === 'one_time' && $feature->price > 0) {
                ClinicBilling::create([
                    'clinic_id'      => $clinic->id,
                    'package_id'     => $clinic->package_id ?? 1,
                    'amount'         => $feature->price,
                    'billing_cycle'  => 'monthly', // default cycle record for addon invoice
                    'starts_at'      => now(),
                    'ends_at'        => now()->addYear(),
                    'auto_renew'     => false,
                    'payment_status' => 'pending',
                ]);
            }

            return $clinicFeature;
        });
    }
}
