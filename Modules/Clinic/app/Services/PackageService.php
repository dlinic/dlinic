<?php

namespace Modules\Clinic\Services;

use Modules\Clinic\Models\Package;
use Modules\Payment\Models\ClinicBilling;
use App\Services\Tenancy\TenantManager;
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
            return Package::where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug', 'price']);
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
            ->select(['id', 'name', 'slug', 'price', 'billing_cycle', 'is_active']);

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

        $page = $query->latest('id')->paginate($perPage)->withQueryString();
        $ids = $page->getCollection()->modelKeys();
        $clinics = [];
        if ($ids !== []) {
            app(TenantManager::class)->forEachDatabase(function () use ($ids, &$clinics): void {
                ClinicBilling::withoutGlobalScopes()->whereIn('package_id', $ids)->whereNotNull('clinic_id')
                    ->select(['package_id', 'clinic_id'])->distinct()->get()
                    ->each(function ($billing) use (&$clinics): void {
                        $clinics[$billing->package_id][$billing->clinic_id] = true;
                    });
            }, continueOnError: false);
        }
        $page->getCollection()->each(function ($package) use ($clinics): void {
            $package->clinics_count = count($clinics[$package->id] ?? []);
        });

        return $page;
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

        return $package;
    }

    /**
     * Delete a package, or deactivate it if it's in use by any clinic subscription.
     *
     * @param Package $package
     * @return string
     */
    public function delete(Package $package): string
    {
        if ($package->inUse()) {
            $package->update(['is_active' => false]);
            return 'deactivated';
        }

        $package->delete();
        return 'deleted';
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

        return $package;
    }
}
