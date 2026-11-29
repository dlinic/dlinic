<?php

namespace App\Services\Admin;

use App\Models\AdminPermission;
use App\Models\AdminRole;
use App\Models\User;
use App\Support\AdminAccess;
use Spatie\Permission\PermissionRegistrar;

class AdminPermissionSetupService
{
    public const INITIAL_ROOT_EMAILS = ['islam.hegazy72@gmail.com', 'dm305233@gmail.com'];

    public function syncCatalog(): AdminRole
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (array_keys(config('admin_permissions.permissions')) as $name) {
            AdminPermission::findOrCreate($name, 'web');
        }

        $root = AdminRole::findOrCreate(AdminAccess::ROOT_ROLE, 'web');
        $root->syncPermissions(AdminPermission::where('guard_name', 'web')
            ->whereIn('name', array_keys(config('admin_permissions.permissions')))->get());
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $root;
    }

    /** Only the one-time transition calls this; catalog sync never resets assignments. */
    public function initialize(): void
    {
        $connection = (new User)->getConnection();
        $connection->transaction(function (): void {
            $roots = User::whereIn('email', self::INITIAL_ROOT_EMAILS)->lockForUpdate()->get();
            foreach (self::INITIAL_ROOT_EMAILS as $email) {
                $user = $roots->firstWhere('email', $email);
                if (! $user || ! $user->isSuperAdmin() || $user->is_suspended) {
                    throw new \RuntimeException("Admin permission setup stopped: {$email} must exist as an active panel administrator. No legacy columns were removed.");
                }
            }

            $root = $this->syncCatalog();
            User::where('is_super_admin', true)->orderBy('id')->chunkById(100, function ($users) use ($root): void {
                foreach ($users as $user) {
                    $user->syncPermissions([]);
                    $user->syncRoles(in_array($user->email, self::INITIAL_ROOT_EMAILS, true) ? [$root] : []);
                }
            });
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
