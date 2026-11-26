<?php

namespace Modules\Clinic\Services;

use Modules\Clinic\Models\Permission;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PermissionService
{
    /**
     * Get paginated system permissions catalog with search and status filters.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getPaginated(array $filters = [], int $perPage = 5): LengthAwarePaginator
    {
        $query = Permission::query()
            ->select(['id', 'name', 'key', 'description', 'is_active'])
            ->withCount('roles');

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('key', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $query->where('is_active', (bool) $filters['status']);
        }

        return $query->latest('id')->paginate($perPage)->withQueryString();
    }

    /**
     * Store a new system permission in the catalog.
     *
     * @param array $data
     * @return Permission
     */
    public function store(array $data): Permission
    {
        return Permission::create($data);
    }

    /**
     * Update administrative fields of a permission (name, description, status).
     * Technical Key is immutable once created.
     *
     * @param Permission $permission
     * @param array $data
     * @return Permission
     */
    public function update(Permission $permission, array $data): Permission
    {
        // Technical Key is immutable and protected from editing
        unset($data['key']);

        $permission->update($data);
        return $permission;
    }

    /**
     * Delete a permission, or deactivate it if it's in use by clinic roles.
     *
     * @param Permission $permission
     * @return string
     */
    public function delete(Permission $permission): string
    {
        if ($permission->inUse()) {
            $permission->update(['is_active' => false]);
            return 'deactivated';
        }

        $permission->delete();
        return 'deleted';
    }

    /**
     * Toggle status of a system permission.
     *
     * @param Permission $permission
     * @param bool $isActive
     * @return Permission
     */
    public function toggleStatus(Permission $permission, bool $isActive): Permission
    {
        $permission->update(['is_active' => $isActive]);
        return $permission;
    }
}
