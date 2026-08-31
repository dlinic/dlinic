<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Doctor\StoreRoleRequest;
use App\Http\Requests\Api\Doctor\StoreStaffRequest;
use App\Http\Requests\Api\Doctor\UpdateStaffRequest;
use App\Http\Resources\Api\Auth\ClinicStaffResource;
use App\Models\Branch;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class DoctorStaffManagementController extends Controller
{
    // -------------------------------------------------------------------------
    // PERMISSIONS CATALOG
    // -------------------------------------------------------------------------

    /**
     * List all system permissions available to this clinic.
     * Only active permissions whose feature (if any) is enabled are returned.
     *
     * GET /api/v1/doctor/permissions
     */
    public function listPermissions(Request $request): JsonResponse
    {
        $doctor           = $request->user();
        $enabledFeatureIds = $this->getEnabledFeatureIds($doctor->clinic_id);

        $permissions = Permission::where('is_active', true)
            ->where(function ($q) use ($enabledFeatureIds) {
                $q->whereNull('feature_id')
                  ->orWhereIn('feature_id', $enabledFeatureIds);
            })
            ->get(['id', 'key', 'name', 'description']);

        return response()->json(['success' => true, 'data' => $permissions]);
    }

    // -------------------------------------------------------------------------
    // ROLE MANAGEMENT
    // -------------------------------------------------------------------------

    /**
     * List all clinic roles with their (feature-filtered) permissions.
     *
     * GET /api/v1/doctor/roles
     */
    public function listRoles(Request $request): JsonResponse
    {
        $doctor            = $request->user();
        $enabledFeatureIds = $this->getEnabledFeatureIds($doctor->clinic_id);

        $roles = Role::where('clinic_id', $doctor->clinic_id)
            ->with(['permissions' => fn ($q) => $this->applyFeatureFilter($q, $enabledFeatureIds)])
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $roles->map(fn ($r) => $this->formatRole($r)),
        ]);
    }

    /**
     * Show a single role.
     *
     * GET /api/v1/doctor/roles/{id}
     */
    public function showRole(Request $request, int $id): JsonResponse
    {
        $doctor            = $request->user();
        $enabledFeatureIds = $this->getEnabledFeatureIds($doctor->clinic_id);

        $role = Role::where('clinic_id', $doctor->clinic_id)
            ->with(['permissions' => fn ($q) => $this->applyFeatureFilter($q, $enabledFeatureIds)])
            ->find($id);

        if (! $role) {
            return $this->notFound('الدور المطلوب غير موجود في هذه العيادة.');
        }

        return response()->json(['success' => true, 'data' => $this->formatRole($role)]);
    }

    /**
     * Create a new role.
     *
     * POST /api/v1/doctor/roles
     */
    public function storeRole(StoreRoleRequest $request): JsonResponse
    {
        $doctor            = $request->user();
        $enabledFeatureIds = $this->getEnabledFeatureIds($doctor->clinic_id);

        $role = DB::transaction(function () use ($request, $doctor) {
            $role = Role::create([
                'clinic_id'  => $doctor->clinic_id,
                'name'       => trim($request->name),
                'is_default' => false,
            ]);

            $this->syncRolePermissions($role, $request->permissions);

            return $role;
        });

        // Load permissions after transaction so we can format the response
        $role->load(['permissions' => fn ($q) => $this->applyFeatureFilter($q, $enabledFeatureIds)]);

        return response()->json([
            'success' => true,
            'message' => 'تم إنشاء الدور بنجاح.',
            'data'    => $this->formatRole($role),
        ], 201);
    }

    /**
     * Update an existing role and immediately revoke tokens of all affected staff.
     *
     * PUT /api/v1/doctor/roles/{id}
     */
    public function updateRole(StoreRoleRequest $request, int $id): JsonResponse
    {
        $doctor = $request->user();
        $role   = Role::where('clinic_id', $doctor->clinic_id)->find($id);

        if (! $role) {
            return $this->notFound('الدور المطلوب غير موجود في هذه العيادة.');
        }

        if ($role->is_default) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن تعديل الأدوار الافتراضية للنظام.',
            ], 422);
        }

        $enabledFeatureIds = $this->getEnabledFeatureIds($doctor->clinic_id);

        DB::transaction(function () use ($request, $role) {
            $role->update(['name' => trim($request->name)]);

            $this->syncRolePermissions($role, $request->permissions);

            // Security: invalidate all active sessions for staff assigned to this role.
            // Single bulk DELETE instead of N+1 (one query per staff member).
            $staffIds = ClinicStaff::where('role_id', $role->id)->pluck('id');

            if ($staffIds->isNotEmpty()) {
                PersonalAccessToken::whereIn('tokenable_id', $staffIds)
                    ->where('tokenable_type', ClinicStaff::class)
                    ->delete();
            }
        });

        $role->load(['permissions' => fn ($q) => $this->applyFeatureFilter($q, $enabledFeatureIds)]);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث الدور وصلاحياته. جميع جلسات الطاقم المرتبط بهذا الدور تم إنهاؤها لتطبيق التغييرات.',
            'data'    => $this->formatRole($role),
        ]);
    }

    // -------------------------------------------------------------------------
    // STAFF MANAGEMENT
    // -------------------------------------------------------------------------

    /**
     * List clinic staff with search, filters, and pagination.
     *
     * GET /api/v1/doctor/staff
     */
    public function listStaff(Request $request): JsonResponse
    {
        $doctor = $request->user();

        $query = ClinicStaff::where('clinic_id', $doctor->clinic_id)
            ->where('staff_type', '!=', 'doctor')
            ->with(['role.permissions', 'branches']);

        // Search by name, phone, email, or numeric ID
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");

                if (is_numeric($search)) {
                    $q->orWhere('id', (int) $search);
                }
            });
        }

        // Filter by staff type (accept both 'nursing' and 'nurse' from frontend)
        if ($request->filled('staff_type')) {
            $staffType = strtolower($request->staff_type) === 'nursing' ? 'nurse' : $request->staff_type;
            $query->where('staff_type', $staffType);
        }

        if ($request->filled('role_id')) {
            $query->where('role_id', $request->role_id);
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        $staffList         = $query->latest()->paginate($request->integer('per_page', 15));
        $enabledFeatureIds = $this->getEnabledFeatureIds($doctor->clinic_id);

        // Build the data array manually so we can pass the pre-fetched enabledFeatureIds
        // into each resource instance — this avoids one DB query per staff member (N+1).
        $data = collect($staffList->items())->map(
            fn ($staff) => (new ClinicStaffResource($staff))
                ->withEnabledFeatureIds($enabledFeatureIds)
                ->toArray($request)
        );

        return response()->json([
            'success'    => true,
            'data'       => $data,
            'pagination' => [
                'total'        => $staffList->total(),
                'per_page'     => $staffList->perPage(),
                'current_page' => $staffList->currentPage(),
                'last_page'    => $staffList->lastPage(),
            ],
        ]);
    }

    /**
     * Show a single staff member.
     *
     * GET /api/v1/doctor/staff/{id}
     */
    public function showStaff(Request $request, int $id): JsonResponse
    {
        $doctor = $request->user();

        $staff = ClinicStaff::where('clinic_id', $doctor->clinic_id)
            ->with(['role.permissions', 'branches'])
            ->find($id);

        if (! $staff) {
            return $this->notFound('الموظف المطلوب غير موجود في هذه العيادة.');
        }

        if ($staff->staff_type === 'doctor') {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن إدارة حسابات الأطباء من شاشة إدارة الطاقم.',
            ], 403);
        }

        $enabledFeatureIds = $this->getEnabledFeatureIds($doctor->clinic_id);

        return response()->json([
            'success' => true,
            'data'    => (new ClinicStaffResource($staff))
                ->withEnabledFeatureIds($enabledFeatureIds)
                ->toArray(request()),
        ]);
    }

    /**
     * Add a new staff member.
     *
     * POST /api/v1/doctor/staff
     */
    public function storeStaff(StoreStaffRequest $request): JsonResponse
    {
        $doctor            = $request->user();
        $enabledFeatureIds = $this->getEnabledFeatureIds($doctor->clinic_id);

        $staff = DB::transaction(function () use ($request, $doctor) {
            // Password hashed automatically via ClinicStaff cast: 'password' => 'hashed'
            $staff = ClinicStaff::create([
                'clinic_id'  => $doctor->clinic_id,
                'role_id'    => $request->role_id,
                'staff_type' => $request->staff_type,
                'name'       => trim($request->name),
                'phone'      => trim($request->phone),
                'email'      => $request->filled('email') ? trim($request->email) : null,
                'password'   => $request->password,
                'is_active'  => true,
            ]);

            if ($request->filled('branch_ids')) {
                $staff->branches()->sync($request->branch_ids);
            }

            return $staff;
        });

        $staff->load(['role.permissions', 'branches']);

        return response()->json([
            'success' => true,
            'message' => 'تم إضافة الموظف بنجاح.',
            'data'    => (new ClinicStaffResource($staff))
                ->withEnabledFeatureIds($enabledFeatureIds)
                ->toArray(request()),
        ], 201);
    }

    /**
     * Update an existing staff member.
     * If the role changes, existing tokens are revoked so the next login issues
     * a token with the correct new permissions.
     *
     * PUT /api/v1/doctor/staff/{id}
     */
    public function updateStaff(UpdateStaffRequest $request, int $id): JsonResponse
    {
        $doctor = $request->user();

        $staff = ClinicStaff::where('clinic_id', $doctor->clinic_id)->find($id);

        if (! $staff) {
            return $this->notFound('الموظف المطلوب غير موجود في هذه العيادة.');
        }

        if ($staff->staff_type === 'doctor') {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن تعديل حسابات الأطباء من واجهة إدارة الطاقم.',
            ], 403);
        }

        $enabledFeatureIds = $this->getEnabledFeatureIds($doctor->clinic_id);
        $roleChanged       = $request->has('role_id') && (int) $request->role_id !== (int) $staff->role_id;

        DB::transaction(function () use ($request, $staff, $roleChanged) {
            $updateData = [];

            if ($request->has('name')) {
                $updateData['name'] = trim($request->name);
            }
            if ($request->has('phone')) {
                $updateData['phone'] = trim($request->phone);
            }
            if ($request->has('email')) {
                $updateData['email'] = $request->filled('email') ? trim($request->email) : null;
            }
            if ($request->has('staff_type')) {
                $updateData['staff_type'] = $request->staff_type;
            }
            if ($request->has('role_id')) {
                $updateData['role_id'] = $request->role_id;
            }
            if ($request->filled('password')) {
                $updateData['password'] = $request->password;
            }

            if (!empty($updateData)) {
                $staff->update($updateData);
            }

            // Revoke tokens whenever password or role changes so new login re-issues
            // a token that reflects the updated permissions accurately.
            if ($request->filled('password') || $roleChanged) {
                $staff->tokens()->delete();
            }

            // Support empty array to detach all branches
            if ($request->has('branch_ids')) {
                $staff->branches()->sync($request->branch_ids ?? []);
            }
        });

        $staff->load(['role.permissions', 'branches']);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث بيانات الموظف بنجاح.' . ($roleChanged ? ' تم إنهاء جلسات الموظف لتطبيق الدور الجديد.' : ''),
            'data'    => (new ClinicStaffResource($staff))
                ->withEnabledFeatureIds($enabledFeatureIds)
                ->toArray(request()),
        ]);
    }

    /**
     * Toggle active/inactive status of a staff member.
     * Deactivation immediately revokes all active tokens.
     *
     * PATCH /api/v1/doctor/staff/{id}/toggle-status
     */
    public function toggleStaffStatus(Request $request, int $id): JsonResponse
    {
        $doctor = $request->user();

        $staff = ClinicStaff::where('clinic_id', $doctor->clinic_id)->find($id);

        if (! $staff) {
            return $this->notFound('الموظف المطلوب غير موجود في هذه العيادة.');
        }

        if ($staff->staff_type === 'doctor') {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن تعديل حالة حساب الطبيب من هذه الواجهة.',
            ], 403);
        }

        $request->validate(['is_active' => 'required|boolean']);

        $isActive = filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN);

        // Wrap both operations in a transaction so either both succeed or both roll back.
        // This prevents the edge case where the account is marked inactive but tokens
        // survive due to a transient DB error.
        DB::transaction(function () use ($staff, $isActive) {
            $staff->update(['is_active' => $isActive]);

            if (! $isActive) {
                $staff->tokens()->delete();
            }
        });

        $enabledFeatureIds = $this->getEnabledFeatureIds($doctor->clinic_id);
        $staff->load(['role.permissions', 'branches']);

        $message = $isActive
            ? 'تم تفعيل حساب الموظف بنجاح.'
            : 'تم إيقاف حساب الموظف وإنهاء جميع جلساته الفعالة.';

        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => (new ClinicStaffResource($staff))
                ->withEnabledFeatureIds($enabledFeatureIds)
                ->toArray(request()),
        ]);
    }

    /**
     * List all branches belonging to this clinic (for staff assignment / branch select boxes).
     *
     * GET /api/v1/doctor/branches
     */
    public function listBranches(Request $request): JsonResponse
    {
        $doctor = $request->user();

        $branches = Branch::where('clinic_id', $doctor->clinic_id)
            ->where('status', 'active')
            ->orderBy('id', 'asc')
            ->get(['id', 'name', 'phone', 'address', 'google_maps_url', 'latitude', 'longitude', 'status']);

        return response()->json([
            'success' => true,
            'data'    => $branches,
        ]);
    }

    // -------------------------------------------------------------------------
    // PRIVATE HELPERS
    // -------------------------------------------------------------------------

    /**
     * Return the IDs of features currently enabled for a given clinic.
     * Centralised here so the same query is not duplicated across every method.
     */
    private function getEnabledFeatureIds(int $clinicId): array
    {
        return ClinicFeature::where('clinic_id', $clinicId)
            ->where('is_enabled', true)
            ->pluck('feature_id')
            ->toArray();
    }

    /**
     * Apply a feature-flag filter to a Permission query builder.
     * Keeps general permissions (no feature) and those tied to enabled features.
     */
    private function applyFeatureFilter($query, array $enabledFeatureIds): void
    {
        $query->where('is_active', true)
              ->where(function ($q) use ($enabledFeatureIds) {
                  $q->whereNull('feature_id')
                    ->orWhereIn('feature_id', $enabledFeatureIds);
              });
    }

    /**
     * Format a Role model into the standard API array.
     * The role's permissions must already be loaded (and filtered) before calling this.
     */
    private function formatRole(Role $role): array
    {
        return [
            'id'          => $role->id,
            'name'        => $role->name,
            'is_default'  => $role->is_default,
            'permissions' => $role->permissions->map(fn ($p) => [
                'key'  => $p->key,
                'name' => $p->name,
            ])->values(),
        ];
    }

    /**
     * Sync a role's permissions while preserving those tied to currently-disabled
     * features (invisible in the UI, so we must not accidentally drop them).
     *
     * Why: listRoles/showRole only return permissions for enabled features.
     * A plain sync() with only the submitted keys would permanently detach any
     * permission belonging to a temporarily-disabled feature — even if that
     * feature gets re-enabled later. We merge those "hidden" IDs back in.
     */
    private function syncRolePermissions(Role $role, array $permissionKeys): void
    {
        $enabledFeatureIds = $this->getEnabledFeatureIds($role->clinic_id);

        // Permissions the doctor explicitly submitted (validated to belong to enabled features)
        $submittedIds = Permission::whereIn('key', $permissionKeys)
            ->where('is_active', true)
            ->where(function ($q) use ($enabledFeatureIds) {
                $q->whereNull('feature_id')
                  ->orWhereIn('feature_id', $enabledFeatureIds);
            })
            ->pluck('id')
            ->toArray();

        // Permissions the role already holds that are tied to a disabled feature
        // (hidden from the edit screen — preserve them untouched)
        $hiddenIds = $role->permissions()
            ->whereNotNull('feature_id')
            ->whereNotIn('feature_id', $enabledFeatureIds)
            ->pluck('permissions.id')
            ->toArray();

        $role->permissions()->sync(
            array_values(array_unique(array_merge($submittedIds, $hiddenIds)))
        );
    }

    /**
     * Shorthand for a 404 JSON response.
     */
    private function notFound(string $message): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message], 404);
    }
}
