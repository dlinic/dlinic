<?php

declare(strict_types=1);

use App\Services\Admin\AdminPermissionSetupService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

// Adds the "app content" permissions to the admin catalogue and grants them to the root role.
return new class extends Migration
{
    public function up(): void
    {
        try {
            $conn = config('tenancy.central_connection', 'central');
            if (Schema::connection($conn)->hasTable('admin_permissions')
                && Schema::connection($conn)->hasTable('admin_roles')) {
                app(AdminPermissionSetupService::class)->syncCatalog();
            }
        } catch (\Throwable) {
            // Non-blocking during partial test setups.
        }
    }

    public function down(): void
    {
        // Permissions remain managed by AdminPermissionSetupService.
    }
};
