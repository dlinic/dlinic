<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Controllers;

use App\Http\Controllers\Concerns\SerializesModuleApiPayload;

use App\Http\Controllers\Controller;
use Modules\Clinic\Http\Requests\StoreRoleRequest;
use Modules\Clinic\Http\Requests\StoreStaffRequest;
use Modules\Clinic\Http\Requests\UpdateStaffRequest;
use Modules\Clinic\Http\Requests\ToggleStaffStatusRequest;
use Modules\Clinic\Http\Requests\UpdateStaffPermissionsRequest;
use Modules\Clinic\Services\RoleManagementService;
use Modules\Clinic\Services\StaffManagementService;
use Modules\Clinic\Http\Resources\ClinicApiPayloadResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoctorStaffManagementController extends Controller
{
    use SerializesModuleApiPayload;

    public function __construct(
        protected RoleManagementService $roleService,
        protected StaffManagementService $staffService
    ) {}

    // -------------------------------------------------------------------------
    // PERMISSIONS CATALOG
    // -------------------------------------------------------------------------

    /**
     * List all system permissions available to this clinic.
     *
     * GET /api/v1/doctor/permissions
     */
    public function listPermissions(Request $request): JsonResponse
    {
        $permissions = $this->roleService->listPermissions($request->user());

        return $this->respond($request, [
            'success' => true,
            'data'    => $permissions,
        ]);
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
        $roles = $this->roleService->listRoles($request->user());

        return $this->respond($request, [
            'success' => true,
            'data'    => $roles,
        ]);
    }

    /**
     * Show a single role.
     *
     * GET /api/v1/doctor/roles/{id}
     */
    public function showRole(Request $request, int $id): JsonResponse
    {
        $role = $this->roleService->showRole($request->user(), $id);

        if (!$role) {
            return $this->respond($request, [
                'success' => false,
                'message' => __('الدور المطلوب غير موجود في هذه العيادة.'),
            ], 404);
        }

        return $this->respond($request, [
            'success' => true,
            'data'    => $role,
        ]);
    }

    /**
     * Create a new role.
     *
     * POST /api/v1/doctor/roles
     */
    public function storeRole(StoreRoleRequest $request): JsonResponse
    {
        $result = $this->roleService->storeRole($request->user(), $request->validated());

        return $this->respond($request, $result, ($result['success'] ?? false) ? 201 : ($result['status_code'] ?? 422));
    }

    /**
     * Update an existing role and immediately revoke tokens of all affected staff.
     *
     * PUT /api/v1/doctor/roles/{id}
     */
    public function updateRole(StoreRoleRequest $request, int $id): JsonResponse
    {
        $result = $this->roleService->updateRole($request->user(), $id, $request->validated());

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    /**
     * Delete an existing role.
     *
     * DELETE /api/v1/doctor/roles/{id}
     */
    public function destroyRole(Request $request, int $id): JsonResponse
    {
        $result = $this->roleService->destroyRole($request->user(), $id);

        return $this->respond($request, $result, $result['status_code'] ?? 200);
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
        $result = $this->staffService->listStaff($request->user(), $request);

        return $this->respond($request, $result);
    }

    /**
     * Show a single staff member.
     *
     * GET /api/v1/doctor/staff/{id}
     */
    public function showStaff(Request $request, int $id): JsonResponse
    {
        $result = $this->staffService->showStaff($request->user(), $id);

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    /**
     * Add a new staff member.
     *
     * POST /api/v1/doctor/staff
     */
    public function storeStaff(StoreStaffRequest $request): JsonResponse
    {
        $result = $this->staffService->storeStaff($request->user(), $request->validated());

        return $this->respond($request, $result, 201);
    }

    /**
     * Update an existing staff member.
     *
     * PUT /api/v1/doctor/staff/{id}
     */
    public function updateStaff(UpdateStaffRequest $request, int $id): JsonResponse
    {
        $result = $this->staffService->updateStaff($request->user(), $id, $request->validated());

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    /**
     * Toggle active/inactive status of a staff member.
     *
     * PATCH /api/v1/doctor/staff/{id}/toggle-status
     */
    public function toggleStaffStatus(ToggleStaffStatusRequest $request, int $id): JsonResponse
    {
        $result = $this->staffService->toggleStaffStatus(
            $request->user(),
            $id,
            $request->boolean('is_active')
        );

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    /**
     * Delete a staff member.
     *
     * DELETE /api/v1/doctor/staff/{id}
     */
    public function destroyStaff(Request $request, int $id): JsonResponse
    {
        $result = $this->staffService->destroyStaff($request->user(), $id);

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    /**
     * Update permissions for a staff member.
     *
     * PUT/POST /api/v1/doctor/staff/{id}/permissions
     */
    public function updateStaffPermissions(UpdateStaffPermissionsRequest $request, int $id): JsonResponse
    {
        $result = $this->staffService->updateStaffPermissions(
            $request->user(),
            $id,
            $request->validated('permissions', [])
        );

        return $this->respond($request, $result, $result['status_code'] ?? 200);
    }

    /**
     * List all active branches belonging to this clinic.
     *
     * GET /api/v1/doctor/branches
     */
    public function listBranches(Request $request): JsonResponse
    {
        $branches = $this->staffService->listBranches($request->user());

        return $this->respond($request, [
            'success' => true,
            'data'    => $branches,
        ]);
    }

    private function respond(Request $request, array $payload, int $status = 200): JsonResponse
    {
        return $this->moduleApiResponse((new ClinicApiPayloadResource($payload))->resolve($request), $status);
    }
}
