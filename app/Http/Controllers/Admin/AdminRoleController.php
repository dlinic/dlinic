<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminPermission;
use App\Models\AdminRole;
use App\Services\ActivityLogService;
use App\Services\Admin\SuperAdminManagementService;
use App\Support\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminRoleController extends Controller
{
    public function index()
    {
        $roles = AdminRole::where('guard_name', 'web')->withCount(['permissions', 'users'])->orderBy('name')->paginate(20);

        return view('admin.roles.index', compact('roles'));
    }

    public function create()
    {
        return $this->form(new AdminRole);
    }

    public function store(Request $request)
    {
        $data = $this->validateRole($request);
        $role = (new AdminRole)->getConnection()->transaction(function () use ($data) {
            $role = AdminRole::create(['name' => $data['name'], 'guard_name' => 'web']);
            $role->syncPermissions($data['permissions'] ?? []);

            return $role;
        });
        SuperAdminManagementService::forgetRolesCache();
        $this->log('created', $role, [], $data);

        return redirect()->route('admin.roles.index')->with('success', __('admin.messages.role_created'));
    }

    public function edit(AdminRole $role)
    {
        $this->assertEditable($role);

        return $this->form($role);
    }

    public function update(Request $request, AdminRole $role)
    {
        $this->assertEditable($role);
        $data = $this->validateRole($request, $role);
        $before = ['name' => $role->name, 'permissions' => $role->permissions->pluck('name')->all()];
        $role->getConnection()->transaction(function () use ($role, $data): void {
            $role->update(['name' => $data['name']]);
            $role->syncPermissions($data['permissions'] ?? []);
        });
        $notifService = app(\App\Services\Admin\AdminNotificationService::class);
        foreach ($role->users()->pluck('users.id') as $adminId) {
            $notifService->forgetHeaderCacheForUser((int) $adminId);
        }
        SuperAdminManagementService::forgetRolesCache();
        $this->log('updated', $role, $before, $data);

        return redirect()->route('admin.roles.index')->with('success', __('admin.messages.role_updated'));
    }

    public function destroy(AdminRole $role)
    {
        $this->assertEditable($role);
        $before = ['name' => $role->name, 'permissions' => $role->permissions->pluck('name')->all()];
        $role->getConnection()->transaction(function () use ($role): void {
            $locked = AdminRole::whereKey($role->id)->lockForUpdate()->firstOrFail();
            if ($locked->users()->exists()) {
                throw ValidationException::withMessages(['role' => __('admin.messages.role_has_admins')]);
            }
            $locked->delete();
        });
        SuperAdminManagementService::forgetRolesCache();
        $this->log('deleted', null, $before, []);

        return redirect()->route('admin.roles.index')->with('success', __('admin.messages.role_deleted'));
    }

    private function form(AdminRole $role)
    {
        if ($role->exists) {
            $role->load('permissions:id,name');
        }

        $assignedPermissionNames = old(
            'permissions',
            $role->exists ? $role->permissions->pluck('name')->all() : []
        ) ?: [];

        $groups = collect(config('admin_permissions.permissions'))
            ->reject(fn ($label, $key) => AdminAccess::rootOnly($key))
            ->groupBy(fn ($label) => explode(' — ', $label)[0], preserveKeys: true);

        return view('admin.roles.form', compact('role', 'groups', 'assignedPermissionNames'));
    }

    private function assertEditable(AdminRole $role): void
    {
        abort_unless($role->guard_name === 'web', 404);
        abort_if($role->name === AdminAccess::ROOT_ROLE, 403, __('admin.messages.super_admin_role_protected'));
    }

    private function validateRole(Request $request, ?AdminRole $role = null): array
    {
        if ($request->input('permissions') === null || $request->input('permissions') === '') {
            $request->merge(['permissions' => []]);
        }
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::notIn([AdminAccess::ROOT_ROLE]),
                Rule::unique(AdminRole::class, 'name')->where('guard_name', 'web')->ignore($role?->id)],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', 'distinct', Rule::in(collect(config('admin_permissions.permissions'))
                ->keys()->reject(fn ($key) => AdminAccess::rootOnly($key))->all()),
                Rule::exists(AdminPermission::class, 'name')->where('guard_name', 'web')],
        ]);
    }

    private function log(string $action, ?AdminRole $role, array $before, array $after): void
    {
        $actor = auth('web')->user();
        app(ActivityLogService::class)->log(clinicId: null, action: "admin.role.{$action}",
            description: __('admin.messages.role_audit_changed'), subject: $role,
            causerType: get_class($actor), causerId: $actor->id, result: 'success',
            oldValues: $before, newValues: $after);
    }
}
