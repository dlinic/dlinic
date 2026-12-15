<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

// "Add" and "delete" for the mobile permissions guide had no screen behind them
// (the guide is view/edit/toggle only), so they only cluttered the roles screen.
return new class extends Migration
{
    private const DEAD = ['admin.permissions.create', 'admin.permissions.delete'];

    public function up(): void
    {
        $conn = config('tenancy.central_connection', 'central');
        if (! Schema::connection($conn)->hasTable('admin_permissions')) {
            return;
        }

        $db = DB::connection($conn);
        $ids = $db->table('admin_permissions')->whereIn('name', self::DEAD)->pluck('id');
        if ($ids->isEmpty()) {
            return;
        }

        foreach (['admin_role_has_permissions', 'admin_model_has_permissions'] as $pivot) {
            if (Schema::connection($conn)->hasTable($pivot)) {
                $db->table($pivot)->whereIn('permission_id', $ids)->delete();
            }
        }
        $db->table('admin_permissions')->whereIn('id', $ids)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Nothing to restore: the permissions never opened anything.
    }
};
