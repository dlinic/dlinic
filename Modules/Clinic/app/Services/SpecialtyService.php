<?php

namespace Modules\Clinic\Services;

use Modules\Clinic\Models\Specialty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

use Illuminate\Support\Facades\Cache;

class SpecialtyService
{
    /**
     * Get all active specialties cached for select dropdowns.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getAllActive()
    {
        return Cache::remember('all_active_specialties', 600, function () {
            return Specialty::where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug']);
        });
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
