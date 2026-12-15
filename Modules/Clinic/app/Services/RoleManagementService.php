<?php

declare(strict_types=1);

namespace Modules\Clinic\Services;

use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Models\Permission;
use Modules\Clinic\Models\Role;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class RoleManagementService
{
    /**
     * Return the IDs of features currently enabled for a given clinic.
     */
    public function getEnabledFeatureIds(int $clinicId): array
    {
        return ClinicFeature::where('clinic_id', $clinicId)
            ->where('is_enabled', true)
            ->pluck('feature_id')
            ->toArray();
    }

    /**
     * Apply a feature-flag filter to a Permission query builder.
     */
    public function applyFeatureFilter($query, array $enabledFeatureIds): void
    {
        $query->where('is_active', true)
              ->where(function ($q) use ($enabledFeatureIds) {
                  $q->whereNull('feature_id')
                    ->orWhereIn('feature_id', $enabledFeatureIds);
              });
    }

    /**
     * List all system permissions available to this clinic.
     */
    public function listPermissions(ClinicStaff $doctor): array
    {
        $enabledFeatureIds = $this->getEnabledFeatureIds((int) $doctor->clinic_id);

        return Permission::where('is_active', true)
            ->where(function ($q) use ($enabledFeatureIds) {
                $q->whereNull('feature_id')
                  ->orWhereIn('feature_id', $enabledFeatureIds);
            })
            ->get(['id', 'key', 'name', 'name_en', 'description', 'description_en'])
            ->toArray();
    }

    /**
     * List all clinic roles with feature-filtered permissions.
     */
    public function listRoles(ClinicStaff $doctor): array
    {
        $enabledFeatureIds = $this->getEnabledFeatureIds((int) $doctor->clinic_id);

        $roles = Role::where('clinic_id', $doctor->clinic_id)
            ->with([
                'permissions' => fn ($q) => $this->applyFeatureFilter($q, $enabledFeatureIds),
                'staff',
            ])
            ->get();

        return $roles->map(fn ($r) => $this->formatRole($r))->values()->toArray();
    }

    /**
     * Get a single role by id.
     */
    public function showRole(ClinicStaff $doctor, int $id): ?array
    {
        $enabledFeatureIds = $this->getEnabledFeatureIds((int) $doctor->clinic_id);

        $role = Role::where('clinic_id', $doctor->clinic_id)
            ->with([
                'permissions' => fn ($q) => $this->applyFeatureFilter($q, $enabledFeatureIds),
                'staff',
            ])
            ->find($id);

        if (!$role) {
            return null;
        }

        return $this->formatRole($role);
    }

    /**
     * Create a new role with permissions.
     */
    public function storeRole(ClinicStaff $doctor, array $data): array
    {
        $escalationGuard = $this->authorizeRoleMutation($doctor, null, $data['permissions'] ?? []);
        if ($escalationGuard !== null) {
            return $escalationGuard;
        }

        $enabledFeatureIds = $this->getEnabledFeatureIds((int) $doctor->clinic_id);

        $role = DB::transaction(function () use ($data, $doctor) {
            $role = Role::create([
                'clinic_id'  => $doctor->clinic_id,
                'name'       => trim($data['name']),
                'name_en'    => \App\Support\LocalizationSanitizer::nullableString($data['name_en'] ?? null),
                'is_default' => false,
            ]);

            $this->syncRolePermissions($role, $data['permissions'] ?? []);

            return $role;
        });

        $role->load([
            'permissions' => fn ($q) => $this->applyFeatureFilter($q, $enabledFeatureIds),
            'staff',
        ]);

        return [
            'success' => true,
            'message' => __('تم إنشاء الدور بنجاح.'),
            'data'    => $this->formatRole($role),
        ];
    }

    /**
     * Update an existing role and invalidate staff sessions.
     */
    public function updateRole(ClinicStaff $doctor, int $id, array $data): array
    {
        $role = Role::where('clinic_id', $doctor->clinic_id)->find($id);

        if (!$role) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => __('الدور المطلوب غير موجود في هذه العيادة.'),
            ];
        }

        if ($role->is_default) {
            return [
                'success'     => false,
                'status_code' => 422,
                'message'     => __('لا يمكن تعديل أو تغيير صلاحيات الأدوار الافتراضية للنظام (مثل حساب الطبيب المالك).'),
            ];
        }

        $escalationGuard = $this->authorizeRoleMutation($doctor, $role, $data['permissions'] ?? []);
        if ($escalationGuard !== null) {
            return $escalationGuard;
        }

        $enabledFeatureIds = $this->getEnabledFeatureIds((int) $doctor->clinic_id);

        DB::transaction(function () use ($data, $role) {
            $roleData = ['name' => trim($data['name'])];
            if (array_key_exists('name_en', $data)) {
                $roleData['name_en'] = \App\Support\LocalizationSanitizer::nullableString(
                    is_scalar($data['name_en']) ? (string) $data['name_en'] : null
                );
            }

            $role->update($roleData);

            $this->syncRolePermissions($role, $data['permissions'] ?? []);

            // Only this clinic's staff (the role belongs to one clinic; never another clinic's ids).
            $staffIds = ClinicStaff::withoutGlobalScopes()
                ->where('role_id', $role->id)
                ->when($role->clinic_id, fn ($q) => $q->where('clinic_id', $role->clinic_id))
                ->pluck('id');

            if ($staffIds->isNotEmpty()) {
                PersonalAccessToken::whereIn('tokenable_id', $staffIds)
                    ->whereIn('tokenable_type', [\App\Models\ClinicStaff::class, ClinicStaff::class])
                    ->delete();
            }
        });

        $role->load([
            'permissions' => fn ($q) => $this->applyFeatureFilter($q, $enabledFeatureIds),
            'staff',
        ]);

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => __('تم تحديث الدور وصلاحياته. جميع جلسات الطاقم المرتبط بهذا الدور تم إنهاؤها لتطبيق التغييرات.'),
            'data'        => $this->formatRole($role),
        ];
    }

    /**
     * Delete an existing role (only if non-default and has no assigned staff).
     */
    public function destroyRole(ClinicStaff $doctor, int $id): array
    {
        $role = Role::where('clinic_id', $doctor->clinic_id)->find($id);

        if (!$role) {
            return [
                'success'     => false,
                'status_code' => 404,
                'message'     => __('الدور المطلوب غير موجود في هذه العيادة.'),
            ];
        }

        if ($role->is_default) {
            return [
                'success'     => false,
                'status_code' => 422,
                'message'     => __('لا يمكن حذف الأدوار الافتراضية للنظام (مثل حساب الطبيب المالك).'),
            ];
        }

        $staffCount = ClinicStaff::where('role_id', $role->id)->count();
        if ($staffCount > 0) {
            return [
                'success'     => false,
                'status_code' => 422,
                'message'     => __('لا يمكن حذف هذا الدور لأنه مرتبط بـ :count من الموظفين في العيادة. يرجى نقل الموظفين لدور آخر أولاً.', ['count' => $staffCount]),
            ];
        }

        DB::transaction(function () use ($role) {
            $role->permissions()->detach();
            $role->delete();
        });

        return [
            'success'     => true,
            'status_code' => 200,
            'message'     => __('تم حذف الدور بنجاح.'),
        ];
    }

    /**
     * Format a Role model into the standard API array.
     */
    public function formatRole(Role $role): array
    {
        $staffCount = $role->relationLoaded('staff') ? $role->staff->count() : $role->staff()->count();

        return [
            'id'          => $role->id,
            'name'        => $role->name,
            'name_en'     => $role->name_en,
            'is_default'  => (bool) $role->is_default,
            'staff_count' => $staffCount,
            'permissions' => $role->permissions->map(fn ($p) => [
                'id'          => $p->id,
                'key'         => $p->key,
                'name'        => $p->name,
                'name_en'     => $p->name_en,
                'description' => $p->description,
                'description_en' => $p->description_en,
            ])->values()->toArray(),
        ];
    }

    /**
     * Guard non-doctor actors against intra-clinic privilege escalation.
     *
     * A non-doctor actor may never edit the role assigned to their own
     * account, and may only grant permission keys they already hold.
     */
    public function authorizeRoleMutation(ClinicStaff $actor, ?Role $role, array $permissionKeys): ?array
    {
        if ($actor->staff_type === 'doctor') {
            return null;
        }

        if ($role && (int) $actor->role_id === (int) $role->id) {
            return [
                'success'     => false,
                'status_code' => 403,
                'message'     => __('لا يمكن تعديل الدور المعيّن لحسابك الحالي. يرجى التواصل مع طبيب العيادة.'),
            ];
        }

        $actorKeys = $actor->role
            ? $actor->role->permissions()->where('is_active', true)->pluck('key')->all()
            : [];

        $requestedKeys = Permission::whereIn('key', $permissionKeys)
            ->where('is_active', true)
            ->pluck('key')
            ->all();

        $exceeding = array_values(array_diff($requestedKeys, $actorKeys));

        if ($exceeding !== []) {
            return [
                'success'     => false,
                'status_code' => 403,
                'message'     => __('لا يمكنك منح صلاحيات لا تمتلكها حالياً: :permissions', ['permissions' => implode(', ', $exceeding)]),
            ];
        }

        return null;
    }

    /**
     * Guard non-doctor actors assigning roles to staff members.
     *
     * A non-doctor actor may never change their own role, and may only
     * assign roles whose permissions do not exceed their own.
     */
    public function authorizeRoleAssignment(ClinicStaff $actor, int $roleId, int $targetStaffId): ?array
    {
        if ($actor->staff_type === 'doctor') {
            return null;
        }

        if ((int) $targetStaffId === (int) $actor->id) {
            return [
                'success'     => false,
                'status_code' => 403,
                'message'     => __('لا يمكنك تغيير الدور المعيّن لحسابك الحالي. يرجى التواصل مع طبيب العيادة.'),
            ];
        }

        $role = Role::where('clinic_id', $actor->clinic_id)->find($roleId);

        // Fail closed: a role outside this clinic, or the doctor's own (default) role, is never
        // assignable by a staff member, whatever the request validation let through.
        if (! $role || $role->is_default) {
            return [
                'success'     => false,
                'status_code' => 403,
                'message'     => __('الدور المختار غير صالح أو لا ينتمي لعيادتك.'),
            ];
        }

        $roleKeys = $role->permissions()->where('is_active', true)->pluck('key')->all();
        $actorKeys = $actor->role
            ? $actor->role->permissions()->where('is_active', true)->pluck('key')->all()
            : [];

        $exceeding = array_values(array_diff($roleKeys, $actorKeys));

        if ($exceeding !== []) {
            return [
                'success'     => false,
                'status_code' => 403,
                'message'     => __('لا يمكنك إسناد دور بصلاحيات لا تمتلكها حالياً: :permissions', ['permissions' => implode(', ', $exceeding)]),
            ];
        }

        return null;
    }

    /**
     * Sync a role's permissions preserving those tied to disabled features.
     */
    public function syncRolePermissions(Role $role, array $permissionKeys): void
    {
        $enabledFeatureIds = $this->getEnabledFeatureIds((int) $role->clinic_id);

        $submittedIds = Permission::whereIn('key', $permissionKeys)
            ->where('is_active', true)
            ->where(function ($q) use ($enabledFeatureIds) {
                $q->whereNull('feature_id')
                  ->orWhereIn('feature_id', $enabledFeatureIds);
            })
            ->pluck('id')
            ->toArray();

        $hiddenIds = $role->permissions()
            ->whereNotNull('feature_id')
            ->whereNotIn('feature_id', $enabledFeatureIds)
            ->pluck('permissions.id')
            ->toArray();

        $role->permissions()->sync(
            array_values(array_unique(array_merge($submittedIds, $hiddenIds)))
        );
    }
}
