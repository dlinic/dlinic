<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Doctor\StoreRoleRequest;
use App\Http\Requests\Api\Doctor\StoreStaffRequest;
use App\Http\Requests\Api\Doctor\UpdateStaffRequest;
use App\Http\Resources\Api\Auth\ClinicStaffResource;
use App\Models\Branch;
use App\Models\ClinicStaff;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DoctorStaffManagementController extends Controller
{
    /**
     * List all system permissions (Permission Catalog).
     *
     * GET /api/v1/doctor/permissions
     */
    public function listPermissions(Request $request): JsonResponse
    {
        $doctor = $request->user();

        // Get enabled feature IDs for this clinic
        $enabledFeatureIds = \App\Models\ClinicFeature::where('clinic_id', $doctor->clinic_id)
            ->where('is_enabled', true)
            ->pluck('feature_id')
            ->toArray();

        // Permissions that are either general (feature_id is null) or tied to an enabled feature
        $permissions = Permission::where('is_active', true)
            ->where(function ($query) use ($enabledFeatureIds) {
                $query->whereNull('feature_id')
                      ->orWhereIn('feature_id', $enabledFeatureIds);
            })
            ->get(['id', 'key', 'name', 'description']);

        return response()->json([
            'success' => true,
            'data' => $permissions
        ]);
    }

    /**
     * List all roles in the clinic.
     *
     * GET /api/v1/doctor/roles
     */
    public function listRoles(Request $request): JsonResponse
    {
        $doctor = $request->user();

        $enabledFeatureIds = \App\Models\ClinicFeature::where('clinic_id', $doctor->clinic_id)
            ->where('is_enabled', true)
            ->pluck('feature_id')
            ->toArray();

        $roles = Role::where('clinic_id', $doctor->clinic_id)
            ->with(['permissions' => function ($query) use ($enabledFeatureIds) {
                $query->where('is_active', true)
                      ->where(function ($q) use ($enabledFeatureIds) {
                          $q->whereNull('feature_id')
                            ->orWhereIn('feature_id', $enabledFeatureIds);
                      });
            }])
            ->get();

        return response()->json([
            'success' => true,
            'data' => $roles->map(function ($role) {
                return [
                    'id' => $role->id,
                    'name' => $role->name,
                    'is_default' => $role->is_default,
                    'permissions' => $role->permissions->map(function ($perm) {
                        return [
                            'key' => $perm->key,
                            'name' => $perm->name,
                        ];
                    })
                ];
            })
        ]);
    }

    /**
     * Show a single role with its permissions.
     *
     * GET /api/v1/doctor/roles/{id}
     */
    public function showRole(Request $request, $id): JsonResponse
    {
        $doctor = $request->user();

        $enabledFeatureIds = \App\Models\ClinicFeature::where('clinic_id', $doctor->clinic_id)
            ->where('is_enabled', true)
            ->pluck('feature_id')
            ->toArray();

        $role = Role::where('clinic_id', $doctor->clinic_id)
            ->with(['permissions' => function ($query) use ($enabledFeatureIds) {
                $query->where('is_active', true)
                      ->where(function ($q) use ($enabledFeatureIds) {
                          $q->whereNull('feature_id')
                            ->orWhereIn('feature_id', $enabledFeatureIds);
                      });
            }])
            ->find($id);

        if (!$role) {
            return response()->json([
                'success' => false,
                'message' => 'الدور المطلوب غير موجود في هذه العيادة.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $role->id,
                'name' => $role->name,
                'is_default' => $role->is_default,
                'permissions' => $role->permissions->map(function ($perm) {
                    return [
                        'key' => $perm->key,
                        'name' => $perm->name,
                    ];
                })
            ]
        ]);
    }

    /**
     * Create a new role.
     *
     * POST /api/v1/doctor/roles
     */
    public function storeRole(StoreRoleRequest $request): JsonResponse
    {
        $doctor = $request->user();

        return DB::transaction(function () use ($request, $doctor) {
            $role = Role::create([
                'clinic_id' => $doctor->clinic_id,
                'name' => trim($request->name),
                'is_default' => false,
            ]);

            $this->syncRolePermissions($role, $request->permissions);

            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء الدور بنجاح.',
                'data' => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'permissions' => $role->permissions()->pluck('key')
                ]
            ], 201);
        });
    }

    /**
     * Update an existing role.
     *
     * PUT /api/v1/doctor/roles/{id}
     */
    public function updateRole(StoreRoleRequest $request, $id): JsonResponse
    {
        $doctor = $request->user();
        $role = Role::where('clinic_id', $doctor->clinic_id)->find($id);

        if (!$role) {
            return response()->json([
                'success' => false,
                'message' => 'الدور المطلوب غير موجود في هذه العيادة.'
            ], 404);
        }

        if ($role->is_default) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن تعديل أو تغيير صلاحيات الأدوار الافتراضية للنظام (مثل حساب الطبيب المالك).'
            ], 422);
        }

        return DB::transaction(function () use ($request, $role) {
            $role->update([
                'name' => trim($request->name)
            ]);

            $this->syncRolePermissions($role, $request->permissions);

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث الدور وصلاحياته بنجاح ويؤثر ذلك فوراً على الطاقم المرتبط به.',
                'data' => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'permissions' => $role->permissions()->pluck('key')
                ]
            ]);
        });
    }

    /**
     * Sync a role's permissions from the submitted keys, WITHOUT wiping out
     * permissions the role already has that belong to a feature currently
     * disabled for the clinic.
     *
     * Why: listRoles()/showRole() only ever return permissions tied to
     * currently-enabled features (by design, so the doctor's UI matches what
     * the clinic can actually use). If we did a plain sync() with only the
     * keys the doctor submitted, any permission tied to a temporarily
     * disabled feature (invisible in the edit screen) would be permanently
     * detached from the role — even though the feature might get re-enabled
     * later (e.g. after a billing issue is resolved). We merge those hidden
     * permission IDs back in so they survive the edit untouched.
     */
    private function syncRolePermissions(Role $role, array $permissionKeys): void
    {
        $enabledFeatureIds = \App\Models\ClinicFeature::where('clinic_id', $role->clinic_id)
            ->where('is_enabled', true)
            ->pluck('feature_id')
            ->toArray();

        // Permissions the doctor actually submitted (already validated by
        // StoreRoleRequest to be active + tied to an enabled feature or none).
        $submittedPermissionIds = Permission::whereIn('key', $permissionKeys)
            ->where('is_active', true)
            ->where(function ($query) use ($enabledFeatureIds) {
                $query->whereNull('feature_id')
                      ->orWhereIn('feature_id', $enabledFeatureIds);
            })
            ->pluck('id')
            ->toArray();

        // Permissions the role already has that belong to a feature which is
        // currently disabled — these were invisible on the edit screen, so
        // preserve them instead of letting sync() drop them.
        $hiddenExistingPermissionIds = $role->permissions()
            ->whereNotNull('feature_id')
            ->whereNotIn('feature_id', $enabledFeatureIds)
            ->pluck('permissions.id')
            ->toArray();

        $role->permissions()->sync(
            array_values(array_unique(array_merge($submittedPermissionIds, $hiddenExistingPermissionIds)))
        );
    }

    /**
     * List clinic staff members with search, filters and pagination.
     *
     * GET /api/v1/doctor/staff
     */
    public function listStaff(Request $request): JsonResponse
    {
        $doctor = $request->user();

        // Exclude doctor accounts; this management interface is strictly for staff (secretary & nursing)
        $query = ClinicStaff::where('clinic_id', $doctor->clinic_id)
            ->where('staff_type', '!=', 'doctor')
            ->with(['role.permissions', 'branches']);

        // Search by name, phone, email or staff id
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

        // Filter by staff_type (secretary, nurse, nursing)
        if ($request->filled('staff_type')) {
            $staffType = strtolower($request->staff_type) === 'nursing' ? 'nurse' : $request->staff_type;
            $query->where('staff_type', $staffType);
        }

        // Filter by role_id
        if ($request->filled('role_id')) {
            $query->where('role_id', $request->role_id);
        }

        // Filter by active status
        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        $staffList = $query->latest()->paginate($request->integer('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => ClinicStaffResource::collection($staffList->items()),
            'pagination' => [
                'total' => $staffList->total(),
                'per_page' => $staffList->perPage(),
                'current_page' => $staffList->currentPage(),
                'last_page' => $staffList->lastPage()
            ]
        ]);
    }

    /**
     * Show a single staff member with role, permissions, and branches.
     *
     * GET /api/v1/doctor/staff/{id}
     */
    public function showStaff(Request $request, $id): JsonResponse
    {
        $doctor = $request->user();
        $staff = ClinicStaff::where('clinic_id', $doctor->clinic_id)
            ->with(['role.permissions', 'branches'])
            ->find($id);

        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'الموظف المطلوب غير موجود في هذه العيادة.'
            ], 404);
        }

        if ($staff->staff_type === 'doctor') {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن إدارة حسابات الأطباء من خلال شاشة إدارة الطاقم.'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => new ClinicStaffResource($staff)
        ]);
    }

    /**
     * Add a new staff member.
     *
     * POST /api/v1/doctor/staff
     */
    public function storeStaff(StoreStaffRequest $request): JsonResponse
    {
        $doctor = $request->user();

        return DB::transaction(function () use ($request, $doctor) {
            // Note: Password will be automatically hashed by ClinicStaff Eloquent cast ('password' => 'hashed')
            $staff = ClinicStaff::create([
                'clinic_id' => $doctor->clinic_id,
                'role_id' => $request->role_id,
                'staff_type' => $request->staff_type,
                'name' => trim($request->name),
                'phone' => trim($request->phone),
                'email' => $request->filled('email') ? trim($request->email) : null,
                'password' => $request->password,
                'is_active' => true,
            ]);

            // Sync branches
            if ($request->filled('branch_ids')) {
                $staff->branches()->sync($request->branch_ids);
            }

            return response()->json([
                'success' => true,
                'message' => 'تم إضافة الموظف بنجاح.',
                'data' => new ClinicStaffResource($staff->load(['role.permissions', 'branches']))
            ], 201);
        });
    }

    /**
     * Update an existing staff member.
     *
     * PUT /api/v1/doctor/staff/{id}
     */
    public function updateStaff(UpdateStaffRequest $request, $id): JsonResponse
    {
        $doctor = $request->user();
        $staff = ClinicStaff::where('clinic_id', $doctor->clinic_id)->find($id);

        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'الموظف المطلوب غير موجود في هذه العيادة.'
            ], 404);
        }

        // Restrict modifying doctor accounts from this interface
        if ($staff->staff_type === 'doctor') {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكنك تعديل حسابات الأطباء من خلال هذه الواجهة المخصصة لإدارة الطاقم.'
            ], 403);
        }

        return DB::transaction(function () use ($request, $staff) {
            $updateData = [
                'name' => trim($request->name),
                'phone' => trim($request->phone),
                'email' => $request->filled('email') ? trim($request->email) : null,
                'staff_type' => $request->staff_type,
                'role_id' => $request->role_id,
            ];

            if ($request->filled('password')) {
                $updateData['password'] = $request->password;
                // Security Rule: Revoke all active sessions on password change
                $staff->tokens()->delete();
            }

            $staff->update($updateData);

            // Sync branches (support empty array to detach branches)
            if ($request->has('branch_ids')) {
                $staff->branches()->sync($request->branch_ids ?? []);
            }

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث بيانات الموظف بنجاح.',
                'data' => new ClinicStaffResource($staff->load(['role.permissions', 'branches']))
            ]);
        });
    }

    /**
     * Toggle active status of a staff member.
     *
     * PATCH /api/v1/doctor/staff/{id}/toggle-status
     */
    public function toggleStaffStatus(Request $request, $id): JsonResponse
    {
        $doctor = $request->user();
        $staff = ClinicStaff::where('clinic_id', $doctor->clinic_id)->find($id);

        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'الموظف المطلوب غير موجود في هذه العيادة.'
            ], 404);
        }

        if ($staff->staff_type === 'doctor') {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكنك إيقاف أو تعديل حالة حساب الطبيب من هذه الواجهة.'
            ], 403);
        }

        $request->validate([
            'is_active' => 'required|boolean'
        ]);

        $isActive = filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN);

        $staff->update([
            'is_active' => $isActive
        ]);

        // Security Rule: Revoke all tokens immediately when staff is deactivated
        if (!$isActive) {
            $staff->tokens()->delete();
        }

        $statusText = $isActive ? 'تفعيل' : 'إيقاف';

        return response()->json([
            'success' => true,
            'message' => "تم {$statusText} حساب الموظف بنجاح" . (!$isActive ? " وإبطال جميع جلسات الدخول الفعالة له." : "."),
            'data' => new ClinicStaffResource($staff->load(['role.permissions', 'branches']))
        ]);
    }
}
