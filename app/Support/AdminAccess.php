<?php

namespace App\Support;

use App\Models\User;

/** The catalog describes panel operations; Spatie roles remain the source of grants. */
final class AdminAccess
{
    public const ROOT_ROLE = 'super_admin';

    public static function isRoot(?User $user): bool
    {
        return $user && $user->isSuperAdmin() && ! $user->is_suspended
            && $user->hasRole(self::ROOT_ROLE, 'web');
    }

    public static function rootOnly(string $permission): bool
    {
        return str_starts_with($permission, 'admin.admins.') || str_starts_with($permission, 'admin.roles.');
    }

    public static function allows(?User $user, string $permission): bool
    {
        if (! $user || ! $user->isSuperAdmin() || $user->is_suspended
            || ! array_key_exists($permission, config('admin_permissions.permissions', []))) {
            return false;
        }

        if (self::rootOnly($permission) && ! self::isRoot($user)) {
            return false;
        }

        $user->loadMissing('roles.permissions');

        // Intentionally use role grants only, including when a stale direct grant exists.
        return $user->roles->contains(fn ($role) => $role->guard_name === 'web'
            && $role->permissions->contains('name', $permission));
    }

    public static function permissionForRoute(?string $route): string|array|null
    {
        return config('admin_permissions.routes', [])[$route ?? ''] ?? null;
    }

    public static function personalRoute(?string $route): bool
    {
        return in_array($route, config('admin_permissions.personal_routes', []), true);
    }

    public static function routeAllowed(?User $user, string $route): bool
    {
        if (! $user || ! $user->isSuperAdmin() || $user->is_suspended) {
            return false;
        }

        $permission = self::permissionForRoute($route);

        return self::personalRoute($route) || collect((array) $permission)
            ->contains(fn ($key) => self::allows($user, $key));
    }

    public static function requestAllowed(\Illuminate\Http\Request $request): bool
    {
        $route = (string) $request->route()?->getName();
        $actions = config('admin_permissions.action_routes', [])[$route] ?? null;
        if ($actions !== null) {
            $action = $request->input('action');
            return is_string($action) && isset($actions[$action])
                && self::allows($request->user('web'), $actions[$action]);
        }

        return self::routeAllowed($request->user('web'), $route);
    }

    public static function landingRoute(User $user): string
    {
        return self::allows($user, 'admin.dashboard.view') ? 'admin.dashboard' : 'admin.access';
    }
}
