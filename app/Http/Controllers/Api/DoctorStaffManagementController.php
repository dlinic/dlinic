<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Doctor\StoreRoleRequest;
use App\Http\Requests\Api\Doctor\StoreStaffRequest;
use App\Http\Requests\Api\Doctor\UpdateStaffRequest;
use App\Models\Branch;
use App\Models\ClinicStaff;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DoctorStaffManagementController extends Controller
{
    /**
     * Middleware-like check to ensure only the clinic doctor owner can access.
     */
    protected function checkDoctorOwner(Request $request): ?JsonResponse
    {
        $doctor = $request->user();
        if (!$doctor || $doctor->staff_type !== 'doctor') {
            return response()->json([
                'success' => false,
                'message' => 'غير مصرح بهذا الإجراء. هذا الإجراء مخصص للطبيب مالك العيادة فقط.'
            ], 403);
        }
        return null;
    }

    /**
     * List all system permissions (Permission Catalog).
     * 
     * GET /api/v1/doctor/permissions
     */
    public function listPermissions(Request $request): JsonResponse
    {
        if ($errorResponse = $this->checkDoctorOwner($request)) {
            return $errorResponse;
        }

        $permissions = Permission::where('is_active', true)->get(['id', 'key', 'name', 'description']);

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
        if ($errorResponse = $this->checkDoctorOwner($request)) {
            return $errorResponse;
        }

        $doctor = $request->user();
        $roles = Role::where('clinic_id', $doctor->clinic_id)
            ->with(['permissions' => function ($query) {
                $query->where('is_active', true);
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

            // Resolve permission IDs from keys
            $permissionIds = Permission::whereIn('key', $request->permissions)
                ->where('is_active', true)
                ->pluck('id')
                ->toArray();

            $role->permissions()->sync($permissionIds);

            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء الدور بنجاح.',
                'data' => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'permissions' => $role->permissions()->pluck('key')
                ]
            ], 211); // 211 or 201 Created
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

        if ($role->is_default && $role->name !== trim($request->name)) {
            // Default role name cannot be changed easily, but we can update permissions
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن تعديل اسم الأدوار الافتراضية للنظام، ولكن يمكنك تعديل صلاحياتها.'
            ], 422);
        }

        return DB::transaction(function () use ($request, $role) {
            $role->update([
                'name' => trim($request->name)
            ]);

            $permissionIds = Permission::whereIn('key', $request->permissions)
                ->where('is_active', true)
                ->pluck('id')
                ->toArray();

            $role->permissions()->sync($permissionIds);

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
     * List clinic staff members with search, filters and pagination.
     * 
     * GET /api/v1/doctor/staff
     */
    public function listStaff(Request $request): JsonResponse
    {
        if ($errorResponse = $this->checkDoctorOwner($request)) {
            return $errorResponse;
        }

        $doctor = $request->user();

        $query = ClinicStaff::where('clinic_id', $doctor->clinic_id)
            ->with(['role', 'branches']);

        // Search by name or phone
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Filter by staff_type (secretary, nurse, doctor)
        if ($request->filled('staff_type')) {
            $query->where('staff_type', $request->staff_type);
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
            'data' => $staffList->items(),
            'pagination' => [
                'total' => $staffList->total(),
                'per_page' => $staffList->perPage(),
                'current_page' => $staffList->currentPage(),
                'last_page' => $staffList->lastPage()
            ]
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
            // Create staff member
            $staff = ClinicStaff::create([
                'clinic_id' => $doctor->clinic_id,
                'role_id' => $request->role_id,
                'staff_type' => $request->staff_type,
                'name' => trim($request->name),
                'phone' => trim($request->phone),
                'email' => $request->filled('email') ? trim($request->email) : null,
                'password' => Hash::make($request->password),
                'is_active' => true,
            ]);

            // Sync branches
            if ($request->filled('branch_ids')) {
                $staff->branches()->sync($request->branch_ids);
            }

            return response()->json([
                'success' => true,
                'message' => 'تم إضافة الموظف بنجاح.',
                'data' => $staff->load(['role', 'branches'])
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

        // Restrict changing role or type of the doctor owner themselves
        if ($staff->id === $doctor->id) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكنك تعديل حسابك الشخصي (الدكتور المالك) من هذه الواجهة.'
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
                $updateData['password'] = Hash::make($request->password);
            }

            $staff->update($updateData);

            // Sync branches
            if ($request->has('branch_ids')) {
                $staff->branches()->sync($request->branch_ids);
            }

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث بيانات الموظف بنجاح.',
                'data' => $staff->load(['role', 'branches'])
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
        if ($errorResponse = $this->checkDoctorOwner($request)) {
            return $errorResponse;
        }

        $doctor = $request->user();
        $staff = ClinicStaff::where('clinic_id', $doctor->clinic_id)->find($id);

        if (!$staff) {
            return response()->json([
                'success' => false,
                'message' => 'الموظف المطلوب غير موجود في هذه العيادة.'
            ], 404);
        }

        if ($staff->id === $doctor->id) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكنك إيقاف حسابك الشخصي (الدكتور المالك).'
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
            'message' => "تم {$statusText} حساب الموظف بنجاح" . (!$isActive ? " وإبطال جميع جلسات الدخول الفعالة له." : ".")
        ]);
    }
}
