<?php

namespace Modules\Clinic\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Modules\Clinic\Http\Requests\PermissionRequest;
use Modules\Clinic\Http\Requests\UpdatePermissionStatusRequest;
use Modules\Clinic\Models\Permission;
use Modules\Clinic\Services\PermissionService;
use Illuminate\Http\Request;

class PermissionController extends Controller
{
    protected PermissionService $permissionService;

    public function __construct(PermissionService $permissionService)
    {
        $this->permissionService = $permissionService;
    }

    /**
     * Display a listing of system permissions catalog.
     */
    public function index(Request $request)
    {
        $permissions = $this->permissionService->getPaginated([
            'search' => $request->search,
            'status' => $request->status,
        ]);

        return view('admin.permissions.index', compact('permissions'));
    }

    /**
     * Show the form for creating a new system permission in the catalog.
     */
    public function create()
    {
        return view('admin.permissions.create');
    }

    /**
     * Store a newly created system permission in storage.
     */
    public function store(PermissionRequest $request)
    {
        $this->permissionService->store($request->validated());

        toastr()->success(__('permissions.success_add'));
        return redirect()->route('admin.permissions.index');
    }

    /**
     * Display the specified permission details and associated clinic roles.
     */
    public function show(Permission $permission)
    {
        $permission->load([
            'roles:id,clinic_id,name,created_at',
            'roles.clinic:id,name',
        ]);
        return view('admin.permissions.show', compact('permission'));
    }

    /**
     * Show the form for editing the administrative details of a permission.
     */
    public function edit(Permission $permission)
    {
        return view('admin.permissions.edit', compact('permission'));
    }

    /**
     * Update administrative fields of a permission.
     */
    public function update(PermissionRequest $request, Permission $permission)
    {
        $this->permissionService->update($permission, $request->validated());

        toastr()->success(__('permissions.success_edit'));
        return redirect()->route('admin.permissions.index');
    }

    /**
     * Remove the specified permission from storage if not assigned to any clinic roles.
     */
    public function destroy(Permission $permission)
    {
        $result = $this->permissionService->delete($permission);

        if ($result === 'deactivated') {
            toastr()->warning(__('permissions.success_deactivated_instead_of_delete'));
            return redirect()->route('admin.permissions.index');
        }

        toastr()->success(__('permissions.success_delete'));
        return redirect()->route('admin.permissions.index');
    }

    /**
     * Toggle status of a system permission via AJAX.
     */
    public function toggleStatus(UpdatePermissionStatusRequest $request, Permission $permission)
    {
        $isActive = filter_var($request->validated('is_active'), FILTER_VALIDATE_BOOLEAN);

        $updatedPermission = $this->permissionService->toggleStatus($permission, $isActive);

        return response()->json([
            'success'   => true,
            'message'   => __('permissions.status_updated'),
            'is_active' => $updatedPermission->is_active,
        ]);
    }
}
