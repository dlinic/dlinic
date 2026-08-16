<?php

namespace App\Services\Admin;

use App\Models\Permission;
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
        $query = Permission::query()->withCount('roles');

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
     * Delete a permission if not currently assigned to any clinic roles.
     *
     * @param Permission $permission
     * @return bool
     */
    public function delete(Permission $permission): bool
    {
        if ($permission->inUse()) {
            return false;
        }

        return (bool) $permission->delete();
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
