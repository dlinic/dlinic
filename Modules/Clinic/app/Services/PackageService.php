<?php

namespace Modules\Clinic\Services;

use Modules\Clinic\Models\Package;
use Modules\Payment\Models\ClinicBilling;
use App\Services\Tenancy\TenantManager;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

use Illuminate\Support\Facades\Cache;

class PackageService
{
    public const ACTIVE_CACHE_KEY = 'all_active_packages';

    public const DROPDOWN_ALL_CACHE_KEY = 'all_packages_dropdown_v1';

    public static function forgetCaches(): void
    {
        Cache::forget(self::ACTIVE_CACHE_KEY);
        Cache::forget(self::DROPDOWN_ALL_CACHE_KEY);
        Cache::forget('admin_dashboard_stats_v5');
        Cache::forget('admin_dashboard_tenant_metrics_v1');
    }

    /**
     * Get all active packages cached as plain arrays for select dropdowns and forms.
     *
     * @return \Illuminate\Support\Collection<int, object{id: int, name: string, name_en: ?string, slug: string, price: float, billing_cycle: string}>
     */
    public function getAllActive(): \Illuminate\Support\Collection
    {
        $rows = Cache::remember(self::ACTIVE_CACHE_KEY, 600, static function (): array {
            return Package::where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'name_en', 'slug', 'price', 'billing_cycle'])
                ->map(static fn (Package $package): array => [
                    'id' => (int) $package->id,
                    'name' => (string) $package->name,
                    'name_en' => $package->name_en,
                    'slug' => (string) $package->slug,
                    'price' => (float) $package->price,
                    'billing_cycle' => (string) $package->billing_cycle,
                ])
                ->all();
        });

        return collect($rows)->map(static fn (array $row): object => (object) $row);
    }

    /**
     * Get all packages (active and inactive) cached as plain arrays for lookup maps.
     *
     * @return \Illuminate\Support\Collection<int, object{id: int, name: string, name_en: ?string, price: float, is_active: bool}>
     */
    public function getAllForDropdown(): \Illuminate\Support\Collection
    {
        $rows = Cache::remember(self::DROPDOWN_ALL_CACHE_KEY, 600, static function (): array {
            return Package::query()
                ->orderBy('name')
                ->get(['id', 'name', 'name_en', 'price', 'is_active'])
                ->map(static fn (Package $package): array => [
                    'id' => (int) $package->id,
                    'name' => (string) $package->name,
                    'name_en' => $package->name_en,
                    'price' => (float) $package->price,
                    'is_active' => (bool) $package->is_active,
                ])
                ->all();
        });

        return collect($rows)->map(static fn (array $row): object => (object) $row);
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

        self::forgetCaches();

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

        // sync() on the pivot table does not fire PackageObserver when package columns are unchanged.
        self::forgetCaches();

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
