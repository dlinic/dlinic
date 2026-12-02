<?php

use App\Services\Admin\AdminPermissionSetupService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('tenancy.central_connection', 'central'));
        // A fresh database has no legacy columns or accounts. Bootstrap after creating the two accounts.
        if (! $schema->hasColumn('users', 'admin_role') && ! $schema->hasColumn('users', 'admin_permissions')
            && ! \App\Models\User::where('is_super_admin', true)->exists()) {
            app(AdminPermissionSetupService::class)->syncCatalog();
            return;
        }

        $setup = app(AdminPermissionSetupService::class);
        $setup->snapshotLegacyAssignments();
        $setup->initialize();
        if ($schema->hasIndex('users', 'users_admin_role_index')) {
            $schema->table('users', fn (Blueprint $table) => $table->dropIndex('users_admin_role_index'));
        }
        foreach (['admin_role', 'admin_permissions'] as $column) {
            if ($schema->hasColumn('users', $column)) {
                $schema->table('users', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }

    public function down(): void
    {
        app(AdminPermissionSetupService::class)->restoreLegacyAssignments();
    }
};
