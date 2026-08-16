<?php

namespace App\Services\Admin;

use App\Models\Branch;
use App\Services\ActivityLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BranchService
{
    protected ActivityLogService $activityLogService;

    public function __construct(ActivityLogService $activityLogService)
    {
        $this->activityLogService = $activityLogService;
    }

    /**
     * Get paginated list of branches with search and filters.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getPaginated(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Branch::query()
            ->with(['clinic'])
            ->withCount('appointments');

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['clinic_id'])) {
            $query->where('clinic_id', $filters['clinic_id']);
        }

        return $query->latest('id')->paginate($perPage)->withQueryString();
    }

    /**
     * Store a new branch in the database.
     *
     * @param array $data
     * @return Branch
     */
    public function store(array $data): Branch
    {
        $branch = Branch::create($data);

        $this->activityLogService->log(
            $branch->clinic_id,
            'create_branch',
            "تم إنشاء الفرع '{$branch->name}' للعيادة بنجاح بواسطة Master Admin.",
            $branch
        );

        return $branch;
    }

    /**
     * Update an existing branch.
     *
     * @param Branch $branch
     * @param array $data
     * @return Branch
     */
    public function update(Branch $branch, array $data): Branch
    {
        $branch->update($data);

        $this->activityLogService->log(
            $branch->clinic_id,
            'update_branch',
            "تم تحديث بيانات الفرع '{$branch->name}' بواسطة Master Admin.",
            $branch
        );

        return $branch;
    }

    /**
     * Toggle branch status (active / inactive).
     *
     * @param Branch $branch
     * @param string $status
     * @return Branch
     */
    public function toggleStatus(Branch $branch, string $status): Branch
    {
        $branch->update(['status' => $status]);

        $this->activityLogService->log(
            $branch->clinic_id,
            'toggle_branch_status',
            "تم تغيير حالة الفرع '{$branch->name}' إلى '{$status}'.",
            $branch
        );

        return $branch;
    }

    /**
     * Delete branch if no operational appointments or staff exist.
     *
     * @param Branch $branch
     * @return bool
     */
    public function delete(Branch $branch): bool
    {
        if ($branch->appointments()->count() > 0 || $branch->staff()->count() > 0) {
            return false;
        }

        $this->activityLogService->log(
            $branch->clinic_id,
            'delete_branch',
            "تم حذف الفرع '{$branch->name}' بواسطة Master Admin.",
            $branch
        );

        return (bool) $branch->delete();
    }
}
