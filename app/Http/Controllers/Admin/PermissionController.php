<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LocalizationSanitizer;
use Modules\Clinic\Http\Requests\PermissionRequest;
use Modules\Clinic\Http\Requests\UpdatePermissionStatusRequest;
use App\Models\Permission;
use App\Services\Admin\PermissionService;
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
     * Display the specified permission details and associated clinic roles.
     */
    public function show(Permission $permission)
    {
        $permission->loadCount('roles');
        $rolesCount = (int) $permission->roles_count;
        $roles = $permission->roles()
            ->select(['roles.id', 'roles.clinic_id', 'roles.name', 'roles.created_at'])
            ->with('clinic:id,name')
            ->latest('roles.id')
            ->paginate(15, ['*'], 'roles_page')
            ->withQueryString();

        return view('admin.permissions.show', compact('permission', 'roles', 'rolesCount'));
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
        $this->permissionService->update($permission, $this->localizedPayload($request->validated()));

        toastr()->success(__('permissions.success_edit'));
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

    /**
     * Normalize optional English fields without forcing them on updates.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function localizedPayload(array $data): array
    {
        foreach (['name_en', 'description_en'] as $englishField) {
            if (array_key_exists($englishField, $data)) {
                $data[$englishField] = LocalizationSanitizer::nullableString($data[$englishField]);
            }
        }

        return $data;
    }
}
