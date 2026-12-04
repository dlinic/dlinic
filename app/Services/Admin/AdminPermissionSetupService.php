<?php

namespace App\Services\Admin;

use App\Models\AdminPermission;
use App\Models\AdminRole;
use App\Models\User;
use App\Support\AdminAccess;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

class AdminPermissionSetupService
{
    /**
     * Resolve configured root administrator emails for initial permission setup.
     *
     * Root accounts come only from ADMIN_INITIAL_ROOT_EMAILS (config/admin_permissions.php);
     * there is deliberately no hard-coded fallback.
     *
     * @param  array<int, string>|null  $overrideEmails
     * @return array<int, string>
     */
    public function rootEmails(?array $overrideEmails = null): array
    {
        $raw = $overrideEmails ?? config('admin_permissions.initial_root_emails', []);

        return array_values(array_unique(array_filter(array_map(
            static fn (mixed $email): string => strtolower(trim((string) $email)),
            is_array($raw) ? $raw : []
        ))));
    }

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

    /**
     * Snapshot existing legacy columns and Spatie role/permission assignments before transition.
     */
    public function snapshotLegacyAssignments(): int
    {
        $userModel = new User;
        $connection = $userModel->getConnection();
        $connName = $connection->getName();
        $schema = Schema::connection($connName);

        if (! $schema->hasTable('admin_legacy_access_backups')) {
            $schema->create('admin_legacy_access_backups', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->string('email');
                $table->string('legacy_admin_role')->nullable();
                $table->json('legacy_admin_permissions')->nullable();
                $table->json('previous_spatie_roles')->nullable();
                $table->json('previous_spatie_permissions')->nullable();
                $table->timestamp('backed_up_at');
            });
        }

        $hasLegacyRole = $schema->hasColumn('users', 'admin_role');
        $hasLegacyPerms = $schema->hasColumn('users', 'admin_permissions');
        $count = 0;

        User::where('is_super_admin', true)->orderBy('id')->chunkById(100, function ($users) use ($connection, $hasLegacyRole, $hasLegacyPerms, &$count): void {
            foreach ($users as $user) {
                $legacyPerms = $hasLegacyPerms ? $user->getAttribute('admin_permissions') : null;
                if (is_string($legacyPerms)) {
                    $decoded = json_decode($legacyPerms, true);
                    $legacyPerms = is_array($decoded) ? $decoded : null;
                }

                $connection->table('admin_legacy_access_backups')->updateOrInsert(
                    ['user_id' => $user->id],
                    [
                        'email' => $user->email,
                        'legacy_admin_role' => $hasLegacyRole ? $user->getAttribute('admin_role') : null,
                        'legacy_admin_permissions' => $legacyPerms !== null ? json_encode($legacyPerms) : null,
                        'previous_spatie_roles' => json_encode($user->roles()->pluck('name')->values()->all()),
                        'previous_spatie_permissions' => json_encode($user->permissions()->pluck('name')->values()->all()),
                        'backed_up_at' => now(),
                    ]
                );
                $count++;
            }
        });

        return $count;
    }

    /**
     * Restore backed-up legacy columns and Spatie role/permission assignments on rollback.
     */
    public function restoreLegacyAssignments(): int
    {
        $connection = (new User)->getConnection();
        $connName = $connection->getName();
        $schema = Schema::connection($connName);

        if (! $schema->hasTable('admin_legacy_access_backups')) {
            return 0;
        }

        if (! $schema->hasColumn('users', 'admin_role')) {
            $schema->table('users', fn (Blueprint $table) => $table->string('admin_role')->nullable()->index());
        }
        if (! $schema->hasColumn('users', 'admin_permissions')) {
            $schema->table('users', fn (Blueprint $table) => $table->json('admin_permissions')->nullable());
        }

        $restored = 0;
        $backups = $connection->table('admin_legacy_access_backups')->orderBy('id')->get();
        foreach ($backups as $backup) {
            $user = User::find($backup->user_id);
            if (! $user) {
                continue;
            }

            $connection->table('users')->where('id', $user->id)->update([
                'admin_role' => $backup->legacy_admin_role,
                'admin_permissions' => $backup->legacy_admin_permissions,
            ]);

            $roles = json_decode((string) ($backup->previous_spatie_roles ?? '[]'), true) ?: [];
            $permissions = json_decode((string) ($backup->previous_spatie_permissions ?? '[]'), true) ?: [];

            $validRoles = AdminRole::where('guard_name', 'web')->whereIn('name', $roles)->get();
            $validPermissions = AdminPermission::where('guard_name', 'web')->whereIn('name', $permissions)->get();

            $user->syncRoles($validRoles);
            $user->syncPermissions($validPermissions);
            $restored++;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $restored;
    }

    /** Only the one-time transition calls this; catalog sync never resets assignments. */
    public function initialize(?array $overrideEmails = null): void
    {
        $rootEmails = $this->rootEmails($overrideEmails);
        if ($rootEmails === []) {
            // Without at least one root account every administrator would lose all roles.
            throw new \RuntimeException('Admin permission setup stopped: ADMIN_INITIAL_ROOT_EMAILS is not configured. No legacy columns were removed.');
        }
        $connection = (new User)->getConnection();
        $connection->transaction(function () use ($rootEmails): void {
            $roots = User::whereIn('email', $rootEmails)->lockForUpdate()->get();
            foreach ($rootEmails as $email) {
                $user = $roots->first(fn (User $candidate): bool => strtolower((string) $candidate->email) === $email);
                if (! $user || ! $user->isSuperAdmin() || $user->is_suspended) {
                    throw new \RuntimeException("Admin permission setup stopped: {$email} must exist as an active panel administrator. No legacy columns were removed.");
                }
            }

            $root = $this->syncCatalog();
            User::where('is_super_admin', true)->orderBy('id')->chunkById(100, function ($users) use ($root, $rootEmails): void {
                foreach ($users as $user) {
                    $user->syncPermissions([]);
                    $user->syncRoles(in_array(strtolower((string) $user->email), $rootEmails, true) ? [$root] : []);
                }
            });
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
