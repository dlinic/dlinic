<?php

namespace App\Services\Admin;

use App\Models\Package;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

use Illuminate\Support\Facades\Cache;

class PackageService
{
    /**
     * Get all active packages cached for select dropdowns and forms.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getAllActive()
    {
        return Cache::remember('all_active_packages', 600, function () {
            return Package::where('is_active', true)->orderBy('name')->get();
        });
    }

    /**
     * Get paginated packages with search, status, and billing cycle filters.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getPaginated(array $filters = [], int $perPage = 5): LengthAwarePaginator
    {
        $query = Package::query()
            ->withCount(['billings as clinics_count'])
            ->with('features');

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $query->where('is_active', (bool) $filters['status']);
        }

        if (!empty($filters['billing_cycle'])) {
            $query->where('billing_cycle', $filters['billing_cycle']);
        }

        return $query->latest('id')->paginate($perPage)->withQueryString();
    }

    /**
     * Store a newly created package and sync its features.
     *
     * @param array $data
     * @return Package
     */
    public function store(array $data): Package
    {
        $features = $data['features'] ?? [];
        unset($data['features']);

        $package = Package::create($data);

        if (!empty($features)) {
            $package->features()->sync($features);
        }

        Cache::forget('all_active_packages');
        Cache::forget('admin_dashboard_stats_v3');

        return $package;
    }

    /**
     * Update an existing package and its associated features.
     *
     * @param Package $package
     * @param array $data
     * @return Package
     */
    public function update(Package $package, array $data): Package
    {
        $features = $data['features'] ?? [];
        unset($data['features']);

        $package->update($data);
        $package->features()->sync($features);

        Cache::forget('all_active_packages');
        Cache::forget('admin_dashboard_stats_v3');

        return $package;
    }

    /**
     * Delete a package if not currently in use by any clinic subscription.
     *
     * @param Package $package
     * @return bool
     */
    public function delete(Package $package): bool
    {
        if ($package->inUse()) {
            return false;
        }

        $result = (bool) $package->delete();

        if ($result) {
            Cache::forget('all_active_packages');
            Cache::forget('admin_dashboard_stats_v3');
        }

        return $result;
    }

    /**
     * Toggle the status of a package (Active / Inactive).
     *
     * @param Package $package
     * @param bool $isActive
     * @return Package
     */
    public function toggleStatus(Package $package, bool $isActive): Package
    {
        $package->update(['is_active' => $isActive]);

        Cache::forget('all_active_packages');
        Cache::forget('admin_dashboard_stats_v3');

        return $package;
    }
}
