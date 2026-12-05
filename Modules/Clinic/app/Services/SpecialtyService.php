<?php

namespace Modules\Clinic\Services;

use Modules\Clinic\Models\Specialty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

use Illuminate\Support\Facades\Cache;

class SpecialtyService
{
    public const ACTIVE_CACHE_KEY = 'all_active_specialties';

    public static function forgetCaches(): void
    {
        Cache::forget(self::ACTIVE_CACHE_KEY);
    }

    /**
     * Get all active specialties cached as plain arrays for select dropdowns.
     *
     * @return \Illuminate\Support\Collection<int, object{id: int, name: string, name_en: ?string, slug: string}>
     */
    public function getAllActive(): \Illuminate\Support\Collection
    {
        $rows = Cache::remember(self::ACTIVE_CACHE_KEY, 600, static function (): array {
            return Specialty::where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'name_en', 'slug'])
                ->map(static fn (Specialty $specialty): array => [
                    'id' => (int) $specialty->id,
                    'name' => (string) $specialty->name,
                    'name_en' => $specialty->name_en,
                    'slug' => (string) $specialty->slug,
                ])
                ->all();
        });

        return collect($rows)->map(static fn (array $row): object => (object) $row);
    }

    /**
     * Get paginated specialties with filters.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getPaginated(array $filters = [], int $perPage = 5): LengthAwarePaginator
    {
        $query = Specialty::query()
            ->select(['id', 'name', 'slug', 'description', 'is_active']);

        // Search by name
        if (!empty($filters['search'])) {
            $query->where('name', 'like', '%' . $filters['search'] . '%');
        }

        // Filter by status
        if (isset($filters['status']) && $filters['status'] !== '') {
            $status = $filters['status'] === 'active' ? 1 : 0;
            $query->where('is_active', $status);
        }

        return $query->latest()->paginate($perPage)->withQueryString();
    }

    /**
     * Store a new specialty.
     *
     * @param array $data
     * @return Specialty
     */
    public function store(array $data): Specialty
    {
        return Specialty::create($data);
    }

    /**
     * Update an existing specialty.
     *
     * @param Specialty $specialty
     * @param array $data
     * @return bool
     */
    public function update(Specialty $specialty, array $data): bool
    {
        return $specialty->update($data);
    }

    /**
     * Delete a specialty, or deactivate it if it's associated with any clinics.
     *
     * @param Specialty $specialty
     * @return string
     */
    public function delete(Specialty $specialty): string
    {
        if ($specialty->clinics()->exists()) {
            $specialty->update(['is_active' => false]);
            return 'deactivated';
        }

        $specialty->delete();
        return 'deleted';
    }

    /**
     * Toggle the status of a specialty.
     *
     * @param Specialty $specialty
     * @param bool $isActive
     * @return Specialty
     */
    public function toggleStatus(Specialty $specialty, bool $isActive): Specialty
    {
        $specialty->update(['is_active' => $isActive]);
        return $specialty;
    }
}
