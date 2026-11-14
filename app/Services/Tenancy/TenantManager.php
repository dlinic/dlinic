<?php

declare(strict_types=1);

namespace App\Services\Tenancy;

use App\Models\Clinic;

/**
 * TenantManager
 * ─────────────
 * Singleton that holds the current tenant (Clinic) context for the
 * lifetime of a single HTTP request or CLI command.
 *
 * Registered in TenancyServiceProvider and accessible via:
 *   - app(TenantManager::class)
 *   - tenant()       helper → current Clinic model or null
 *   - tenant_id()    helper → current clinic ID or null
 */
class TenantManager
{
    /**
     * The currently active clinic for this request.
     */
    protected ?Clinic $tenant = null;

    /**
     * Whether the current context is a central/super-admin bypass
     * (i.e. no tenant scoping should be applied).
     */
    protected bool $centralBypass = false;

    /*
    |----------------------------------------------------------------------
    | Tenant Accessors
    |----------------------------------------------------------------------
    */

    /**
     * Set the active tenant for the current request.
     */
    public function setTenant(Clinic $clinic): void
    {
        $this->tenant = $clinic;

        if (config('tenancy.multi_database') && config('database.default') !== 'sqlite') {
            $this->switchDatabase($clinic->getDatabaseName());
        }
    }

    /**
     * Set the active tenant by Clinic ID.
     */
    public function setTenantById(int $clinicId): ?Clinic
    {
        $clinic = Clinic::find($clinicId);
        if ($clinic) {
            $this->setTenant($clinic);
        }
        return $clinic;
    }

    /**
     * Get the currently active tenant.
     */
    public function getTenant(): ?Clinic
    {
        return $this->tenant;
    }

    /**
     * Get the currently active tenant's ID.
     */
    public function getTenantId(): ?int
    {
        return $this->tenant?->id;
    }

    /**
     * Check whether a tenant has been resolved for this request.
     */
    public function hasTenant(): bool
    {
        return $this->tenant !== null;
    }

    /*
    |----------------------------------------------------------------------
    | Central Bypass (Super Admin)
    |----------------------------------------------------------------------
    */

    /**
     * Enable central bypass — disables all tenant scoping and points to central database.
     * Used when the authenticated user is a Super Admin who
     * needs to see data across all clinics.
     */
    public function enableCentralBypass(): void
    {
        $this->centralBypass = true;

        if (config('tenancy.multi_database') && config('database.default') !== 'sqlite') {
            $defaultTenantDb = config('tenancy.default_tenant_database', 'dlinic_app');
            $this->switchDatabase($defaultTenantDb);
        }
    }

    /**
     * Disable central bypass.
     */
    public function disableCentralBypass(): void
    {
        $this->centralBypass = false;
    }

    /**
     * Check whether central bypass is active.
     */
    public function isCentralBypass(): bool
    {
        return $this->centralBypass;
    }

    /**
     * Alias for isCentralBypass().
     */
    public function isCentralBypassEnabled(): bool
    {
        return $this->isCentralBypass();
    }

    /*
    |----------------------------------------------------------------------
    | Dynamic Database Connection Switching
    |----------------------------------------------------------------------
    */

    /**
     * Provision physical database, run tenant migrations, and copy permissions for a clinic.
     */
    public function provisionTenantDatabase(Clinic $clinic, bool $fresh = false): void
    {
        if (config('database.default') === 'sqlite' || app()->runningUnitTests()) {
            return;
        }

        $dbName = $clinic->getDatabaseName();

        if (empty($clinic->database_name) || $clinic->database_name !== $dbName) {
            $clinic->database_name = $dbName;
            $clinic->saveQuietly();
        }

        // 1. Create MySQL Database if it does not exist
        \Illuminate\Support\Facades\DB::connection('central')->statement(
            "CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );

        // 2. Switch context to this tenant
        $this->switchDatabase($dbName);

        // 3. Run tenant migrations
        $command = $fresh ? 'migrate:fresh' : 'migrate';
        \Illuminate\Support\Facades\Artisan::call($command, [
            '--database' => 'tenant',
            '--path'     => $this->getTenantMigrationPaths(),
            '--force'    => true,
        ]);

        // 4. Sync central permissions to tenant database so role_permission FK constraints are satisfied
        try {
            $centralPermissions = \Illuminate\Support\Facades\DB::connection('central')->table('permissions')->get();
            if ($centralPermissions->isNotEmpty()) {
                $rows = $centralPermissions->map(fn($p) => (array) $p)->toArray();
                \Illuminate\Support\Facades\DB::connection('tenant')->table('permissions')->upsert($rows, ['id'], ['key', 'name', 'description', 'is_active', 'feature_id']);
            }
        } catch (\Throwable $e) {
            // Non-blocking if permissions table not migrated yet
        }
    }

    /**
     * Get all tenant migration paths including all enabled modules.
     *
     * @return array<string>
     */
    public function getTenantMigrationPaths(): array
    {
        $migrationPaths = ['database/migrations/tenant'];

        if (class_exists(\Nwidart\Modules\Facades\Module::class)) {
            try {
                foreach (\Nwidart\Modules\Facades\Module::allEnabled() as $mod) {
                    $tenantMigPath = $mod->getPath() . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'migrations' . DIRECTORY_SEPARATOR . 'tenant';
                    if (is_dir($tenantMigPath)) {
                        $relPath = str_replace([base_path() . DIRECTORY_SEPARATOR, base_path() . '/'], '', $tenantMigPath);
                        $migrationPaths[] = str_replace('\\', '/', $relPath);
                    }
                }
            } catch (\Throwable $e) {}
        }

        return array_values(array_unique($migrationPaths));
    }

    /**
     * Dynamically switch the 'tenant' database connection and make it default.
     */
    public function switchDatabase(string $databaseName): void
    {
        if (config('database.default') === 'sqlite' || app()->runningUnitTests()) {
            return;
        }

        config(['database.connections.tenant.database' => $databaseName]);
        \Illuminate\Support\Facades\DB::purge('tenant');
        \Illuminate\Support\Facades\DB::reconnect('tenant');
        \Illuminate\Support\Facades\DB::setDefaultConnection('tenant');
    }

    /**
     * Switch back to the central database connection.
     */
    public function switchCentral(): void
    {
        if (config('database.default') === 'sqlite' || app()->runningUnitTests()) {
            return;
        }

        $centralConn = config('tenancy.central_connection', 'central');
        \Illuminate\Support\Facades\DB::setDefaultConnection($centralConn);
    }

    /*
    |----------------------------------------------------------------------
    | Mode Helpers
    |----------------------------------------------------------------------
    */

    /**
     * Is the application running in Hub (shared platform) mode?
     */
    public function isHubMode(): bool
    {
        return config('tenancy.mode') === 'hub';
    }

    /**
     * Is the application running in Dedicated (white-label) mode?
     */
    public function isDedicatedMode(): bool
    {
        return config('tenancy.mode') === 'dedicated';
    }

    /**
     * Reset tenant state — useful for testing and queue workers.
     */
    public function forget(): void
    {
        $this->tenant = null;
        $this->centralBypass = false;

        if (config('tenancy.multi_database') && config('database.default') !== 'sqlite') {
            $this->switchCentral();
        }
    }
}
