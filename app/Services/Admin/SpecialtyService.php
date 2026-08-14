<?php

namespace App\Services\Admin;

use App\Models\Specialty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class SpecialtyService
{
    /**
     * Get paginated specialties with filters.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getPaginated(array $filters = [], int $perPage = 10): LengthAwarePaginator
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

        return (bool) $specialty->delete();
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
