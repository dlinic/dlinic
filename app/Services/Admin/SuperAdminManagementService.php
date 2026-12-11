<?php

namespace App\Services\Admin;

use App\Models\AdminRole;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Support\AdminAccess;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class SuperAdminManagementService
{
    public const ROLES_DROPDOWN_CACHE_KEY = 'admin_roles_dropdown_v1';

    public function __construct(
        private readonly ?ActivityLogService $activityLogService = null,
        private readonly ?AdminSecurityAlertService $securityAlertService = null,
    ) {}

    public static function forgetRolesCache(): void
    {
        Cache::forget(self::ROLES_DROPDOWN_CACHE_KEY);
    }

    /**
     * Return cached admin roles ([id, name]) as plain arrays mapped to lightweight objects.
     *
     * @return \Illuminate\Support\Collection<int, object{id: int, name: string}>
     */
    public function getRolesDropdown(): \Illuminate\Support\Collection
    {
        $rows = Cache::remember(self::ROLES_DROPDOWN_CACHE_KEY, 600, static function (): array {
            return AdminRole::where('guard_name', 'web')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(static fn (AdminRole $role): array => [
                    'id' => (int) $role->id,
                    'name' => (string) $role->name,
                ])
                ->all();
        });

        return collect($rows)->map(static fn (array $row): object => (object) $row);
    }

    public function admins(array $filters)
    {
        return User::select(['id', 'uuid', 'name', 'email', 'phone', 'is_super_admin', 'is_suspended', 'two_factor_confirmed_at'])
            ->where('is_super_admin', true)->with('roles:id,name')
            ->when($filters['search'] ?? null, function ($q, $search) {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim((string) $search));

                return $q->where(fn ($q) => $q
                    ->where('name', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%")
                    ->orWhere('phone', 'like', "%{$escaped}%"));
            })
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('is_suspended', $status === 'suspended'))
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->whereHas('roles', fn ($q) => $q->where('admin_roles.id', $role)->where('guard_name', 'web')))
            ->latest('id')->paginate(10)->withQueryString();
    }

    public function create(array $data, ?User $actor = null, ?string $ipAddress = null): User
    {
        $actor ??= auth('web')->user();
        abort_unless(AdminAccess::isRoot($actor), 403);
        $admin = (new User)->getConnection()->transaction(function () use ($data): User {
            $admin = new User;
            $admin->fill(collect($data)->only(['name', 'email', 'phone', 'password'])->all());
            $admin->is_super_admin = true;
            $admin->suspended = (bool) ($data['suspended'] ?? false);
            $admin->save();
            $admin->syncRoles($this->validatedRoles($data['roles'] ?? []));

            return $admin;
        });
        $this->log('created', $admin, $actor, $ipAddress, [], $this->snapshot($admin));
        $this->securityAlerts()->notifySuperAdminCreated($admin, $actor, $ipAddress);

        return $admin;
    }

    public function update(User $admin, array $data, ?User $actor = null, ?string $ipAddress = null): User
    {
        $actor ??= auth('web')->user();
        abort_unless(AdminAccess::isRoot($actor), 403);
        [$updated, $before] = $admin->getConnection()->transaction(function () use ($admin, $data, $actor): array {
            AdminRole::where('name', AdminAccess::ROOT_ROLE)->where('guard_name', 'web')->lockForUpdate()->firstOrFail();
            $target = User::whereKey($admin->id)->lockForUpdate()->firstOrFail();
            abort_unless($target->isSuperAdmin(), 404);
            $before = $this->snapshot($target);
            $roles = $this->validatedRoles($data['roles'] ?? $target->roles->pluck('id')->all());
            $suspended = array_key_exists('suspended', $data) ? (bool) $data['suspended'] : $target->is_suspended;
            $keepsRoot = $roles->contains('name', AdminAccess::ROOT_ROLE);
            if ($actor->is($target) && $suspended) {
                throw ValidationException::withMessages(['suspended' => __('admins.cannot_suspend_self')]);
            }
            if ($actor->is($target) && $target->hasRole(AdminAccess::ROOT_ROLE, 'web') && ! $keepsRoot) {
                throw ValidationException::withMessages(['roles' => __('admins.cannot_demote_self')]);
            }
            $this->protectLastRoot($target, $suspended || ! $keepsRoot);
            $target->fill(collect($data)->only(['name', 'email', 'phone'])->all());
            if (! empty($data['password'])) {
                $target->password = Hash::make($data['password']);
            }
            $target->suspended = $suspended;
            if ($target->roles->modelKeys() !== $roles->modelKeys()) {
                $target->security_version = \Illuminate\Support\Str::random(64);
                $target->remember_token = \Illuminate\Support\Str::random(60);
            }
            $target->save();
            $target->syncRoles($roles);
            $target->syncPermissions([]);

            return [$target->fresh('roles'), $before];
        });
        $after = $this->snapshot($updated);
        $after['password_changed'] = ! empty($data['password']);
        app(\App\Services\Admin\AdminNotificationService::class)->forgetHeaderCacheForUser((int) $updated->id);
        $this->log('updated', $updated, $actor, $ipAddress, $before, $after);
        if ($before !== $this->snapshot($updated) || $after['password_changed']) {
            $this->securityAlerts()->notifySuperAdminModified('updated', $after, $actor, $ipAddress);
        }

        return $updated;
    }

    public function delete(User $admin, ?User $actor = null, ?string $ipAddress = null): void
    {
        $actor ??= auth('web')->user();
        abort_unless(AdminAccess::isRoot($actor), 403);
        $before = $admin->getConnection()->transaction(function () use ($admin, $actor): array {
            AdminRole::where('name', AdminAccess::ROOT_ROLE)->where('guard_name', 'web')->lockForUpdate()->firstOrFail();
            $target = User::whereKey($admin->id)->lockForUpdate()->firstOrFail();
            abort_unless($target->isSuperAdmin(), 404);
            if ($actor->is($target)) {
                throw ValidationException::withMessages(['admin' => __('admins.cannot_delete_self')]);
            }
            $this->protectLastRoot($target, true);
            $before = $this->snapshot($target);
            $target->delete();

            return $before;
        });
        $this->log('deleted', null, $actor, $ipAddress, $before, []);
        $this->securityAlerts()->notifySuperAdminModified('deleted', $before, $actor, $ipAddress);
    }

    private function validatedRoles(array $ids)
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $roles = AdminRole::where('guard_name', 'web')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
        if ($roles->count() !== count($ids)) {
            throw ValidationException::withMessages(['roles' => __('الدور الإداري المحدد غير صالح.')]);
        }

        return $roles;
    }

    private function protectLastRoot(User $target, bool $losesAccess): void
    {
        if (! $losesAccess || ! AdminAccess::isRoot($target)) {
            return;
        }
        $activeRoots = User::where('is_super_admin', true)->where('is_suspended', false)
            ->role(AdminAccess::ROOT_ROLE, 'web')->lockForUpdate()->get(['users.id']);
        if ($activeRoots->count() <= 1) {
            throw ValidationException::withMessages(['admin' => __('لا يمكن حذف أو إيقاف أو سحب دور آخر سوبر أدمن نشط.')]);
        }
    }

    private function snapshot(User $admin): array
    {
        return ['id' => $admin->id, 'name' => $admin->name, 'email' => $admin->email, 'phone' => $admin->phone,
            'roles' => $admin->getRoleNames()->sort()->values()->all(), 'role_label' => $admin->adminRoleLabel(),
            'is_suspended' => (bool) $admin->is_suspended];
    }

    private function log(string $action, ?User $target, User $actor, ?string $ip, array $before, array $after): void
    {
        ($this->activityLogService ?? app(ActivityLogService::class))->log(
            clinicId: null, action: "admin.{$action}", description: 'تغيير حساب إداري أو أدواره.', subject: $target,
            causerType: get_class($actor), causerId: $actor->id, result: 'success',
            metadata: ['ip_address' => $ip], oldValues: $before, newValues: $after,
        );
    }

    private function securityAlerts(): AdminSecurityAlertService
    {
        return $this->securityAlertService ?? app(AdminSecurityAlertService::class);
    }
}
