<?php

namespace App\Services\Admin;

use App\Models\Specialty;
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
            return Specialty::where('is_active', true)->orderBy('name')->get();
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
        $query = Specialty::query();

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
        $specialty = Specialty::create($data);
        Cache::forget('all_active_specialties');
        return $specialty;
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
        $result = $specialty->update($data);
        Cache::forget('all_active_specialties');
        return $result;
    }

    /**
     * Delete a specialty if it's not associated with any clinics.
     *
     * @param Specialty $specialty
     * @return bool
     */
    public function delete(Specialty $specialty): bool
    {
        if ($specialty->clinics()->exists()) {
            return false;
        }

        $result = (bool) $specialty->delete();
        if ($result) {
            Cache::forget('all_active_specialties');
        }

        return $result;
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
        Cache::forget('all_active_specialties');
        return $specialty;
    }
}
