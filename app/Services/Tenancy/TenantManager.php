<?php

declare(strict_types=1);

namespace App\Services\Tenancy;

use App\Models\Clinic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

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

        if (config('tenancy.multi_database') && ($this->isMultiDatabaseEnabled() || config('database.default') !== 'sqlite')) {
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

        if (config('tenancy.multi_database') && ($this->isMultiDatabaseEnabled() || config('database.default') !== 'sqlite')) {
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

        $dbName = $this->ensureDedicatedDatabaseName($clinic);

        if (empty($clinic->database_name) || $clinic->database_name !== $dbName) {
            $clinic->database_name = $dbName;
            $clinic->saveQuietly();
        }

        $this->validateDatabaseIdentifier($dbName);

        // 1. Create MySQL Database if it does not exist (DDL causes implicit commit, run outside app transactions).
        \Illuminate\Support\Facades\DB::connection($this->getCentralConnectionName())->statement(
            "CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );

        // 2. Run tenant migrations and sync central permissions inside an isolated DB scope
        $this->runInDatabase($dbName, function () use ($fresh): void {
            $command = $fresh ? 'migrate:fresh' : 'migrate';
            \Illuminate\Support\Facades\Artisan::call($command, [
                '--database' => $this->getTenantConnectionName(),
                '--path'     => $this->getTenantMigrationPaths(),
                '--force'    => true,
            ]);

            $this->syncPermissionsToActiveTenant();
        });
    }

    /**
     * Sync central permissions catalog to the currently active tenant database.
     */
    public function syncPermissionsToActiveTenant(): void
    {
        try {
            $centralConn = $this->getCentralConnectionName();
            $tenantConn = $this->getTenantConnectionName();
            $centralPermissions = \Illuminate\Support\Facades\DB::connection($centralConn)->table('permissions')->get();
            if ($centralPermissions->isNotEmpty()) {
                $rows = $centralPermissions->map(fn ($p) => (array) $p)->toArray();
                \Illuminate\Support\Facades\DB::connection($tenantConn)->table('permissions')->upsert(
                    $rows,
                    ['id'],
                    ['key', 'name', 'description', 'is_active', 'feature_id']
                );
            }
        } catch (\Throwable $e) {
            // Non-blocking if permissions table is not migrated yet
        }
    }

    /**
     * Determine whether multi-database isolation is active in the current runtime.
     */
    public function isMultiDatabaseEnabled(): bool
    {
        if (config('tenancy.simulate_multi_database_in_tests', false)) {
            return (bool) config('tenancy.multi_database');
        }

        return (bool) config('tenancy.multi_database')
            && config('database.default') !== 'sqlite'
            && ! app()->runningUnitTests();
    }

    public function getCentralConnectionName(): string
    {
        return (string) config('tenancy.central_connection', 'central');
    }

    public function getTenantConnectionName(): string
    {
        return (string) config('tenancy.tenant_connection', 'tenant');
    }

    public function getDefaultTenantDatabaseName(): string
    {
        return (string) config('tenancy.default_tenant_database', 'dlinic_app');
    }

    /**
     * Generate or return a dedicated physical database name for a clinic (never returning the shared default DB).
     */
    public function generateDatabaseNameForClinic(Clinic $clinic): string
    {
        $defaultDb = $this->getDefaultTenantDatabaseName();
        if (! empty($clinic->database_name) && $clinic->database_name !== $defaultDb) {
            $this->validateDatabaseIdentifier((string) $clinic->database_name);

            return (string) $clinic->database_name;
        }

        return $this->ensureDedicatedDatabaseName($clinic);
    }

    protected function ensureDedicatedDatabaseName(Clinic $clinic): string
    {
        $defaultDb = $this->getDefaultTenantDatabaseName();
        if (! empty($clinic->database_name) && $clinic->database_name !== $defaultDb) {
            $this->validateDatabaseIdentifier((string) $clinic->database_name);

            return (string) $clinic->database_name;
        }

        $prefix = (string) config('tenancy.tenant_database_prefix', 'dlinic_clinic_');
        $prefix = preg_replace('/[^a-zA-Z0-9_]+/', '_', $prefix) ?: 'dlinic_clinic_';

        $slugPart = strtolower((string) ($clinic->slug ?: 'clinic'));
        $slugPart = trim((string) preg_replace('/[^a-z0-9_]+/', '_', $slugPart), '_');
        if ($slugPart === '') {
            $slugPart = 'clinic';
        }

        $idPart = $clinic->getKey() ? (string) $clinic->getKey() . '_' : '';
        $maxSlugLen = max(1, 64 - strlen($prefix) - strlen($idPart));
        $candidate = $prefix . $idPart . substr($slugPart, 0, $maxSlugLen);

        if ($candidate === $defaultDb) {
            $candidate = substr($prefix . $idPart . 'isolated', 0, 64);
        }

        $this->validateDatabaseIdentifier($candidate);

        return $candidate;
    }

    /**
     * Guard dynamic database identifiers used in CREATE DATABASE statements.
     */
    public function validateDatabaseIdentifier(string $databaseName): void
    {
        if (! preg_match('/^[A-Za-z0-9_]{1,64}$/', $databaseName)) {
            throw new \InvalidArgumentException("Invalid tenant database identifier: '{$databaseName}'.");
        }
    }

    /**
     * Return all distinct physical tenant database names registered across clinics.
     *
     * @return array<int, string>
     */
    public function getDistinctDatabases(): array
    {
        $defaultDb = $this->getDefaultTenantDatabaseName();

        if (! $this->isMultiDatabaseEnabled()) {
            return [$defaultDb];
        }

        $databases = Clinic::query()
            ->select(['id', 'database_name'])
            ->get()
            ->map(fn (Clinic $clinic): string => $clinic->getDatabaseName())
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($databases === []) {
            return [$defaultDb];
        }

        return $databases;
    }

    /**
     * Execute a callback against every distinct tenant database (or a single active DB when single-DB mode is active).
     *
     * @param  callable(string): mixed  $callback
     * @param  array<int, string>|null  $databases
     * @return array<string, mixed>
     */
    public function forEachDatabase(callable $callback, ?array $databases = null, bool $continueOnError = true): array
    {
        $targets = $databases ?? $this->getDistinctDatabases();
        $results = [];

        if (! $this->isMultiDatabaseEnabled()) {
            $db = $targets[0] ?? $this->getDefaultTenantDatabaseName();
            $results[$db] = $callback($db);

            return $results;
        }

        foreach ($targets as $databaseName) {
            try {
                $results[(string) $databaseName] = $this->runInDatabase(
                    (string) $databaseName,
                    fn () => $callback((string) $databaseName)
                );
            } catch (\Throwable $e) {
                if (! $continueOnError) {
                    throw $e;
                }

                \Illuminate\Support\Facades\Log::error('Tenant database iteration failed.', [
                    'database' => $databaseName,
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        return $results;
    }

    /**
     * Paginate an Eloquent query across target tenant databases using per-database
     * top-N windowing so memory stays bounded to O(page * perPage) regardless of clinic count.
     *
     * @param  callable(string): ?Builder  $queryFactory
     * @param  array<int, string>|null  $databases
     * @param  array<int, array{0: string, 1: 'asc'|'desc'}>  $orderBy
     * @param  callable(mixed): void|null  $hydrator
     * @param  callable(string): void|null  $onDatabase
     */
    public function paginateAcrossDatabases(
        callable $queryFactory,
        int $perPage = 15,
        ?array $databases = null,
        array $orderBy = [['created_at', 'desc'], ['id', 'desc']],
        ?callable $hydrator = null,
        ?callable $onDatabase = null,
    ): LengthAwarePaginator {
        $perPage = max(1, $perPage);
        $page = max(1, (int) LengthAwarePaginator::resolveCurrentPage());
        $windowLimit = min($page, 100000) * $perPage;

        $total = 0;
        $collected = collect();

        $comparator = static function ($a, $b) use ($orderBy): int {
            foreach ($orderBy as [$column, $direction]) {
                $valA = data_get($a, $column);
                $valB = data_get($b, $column);

                if ($valA instanceof \DateTimeInterface) {
                    $valA = $valA->getTimestamp();
                }
                if ($valB instanceof \DateTimeInterface) {
                    $valB = $valB->getTimestamp();
                }

                if ($valA == $valB) {
                    continue;
                }

                $cmp = $valA <=> $valB;

                return strtolower($direction) === 'desc' ? -$cmp : $cmp;
            }

            return 0;
        };

        $this->forEachDatabase(function (string $dbName) use (
            $queryFactory,
            $orderBy,
            $windowLimit,
            $comparator,
            $onDatabase,
            &$total,
            &$collected
        ): void {
            if ($onDatabase !== null) {
                $onDatabase($dbName);
            }

            $query = $queryFactory($dbName);
            if ($query === null) {
                return;
            }

            $dbCount = (int) (clone $query)->count();
            $total += $dbCount;

            if ($dbCount === 0) {
                return;
            }

            foreach ($orderBy as [$column, $direction]) {
                $query->orderBy($column, $direction);
            }

            $rows = $query->limit($windowLimit)->get();
            foreach ($rows as $row) {
                $collected->push($row);
            }

            if ($collected->count() > $windowLimit * 2) {
                $collected = $collected->sort($comparator)->take($windowLimit)->values();
            }
        }, $databases);

        $sorted = $collected->sort($comparator)->values();
        $pageItems = $sorted->slice(($page - 1) * $perPage, $perPage)->values();

        if ($hydrator !== null) {
            foreach ($pageItems as $item) {
                $hydrator($item);
            }
        }

        return (new LengthAwarePaginator(
            $pageItems,
            $total,
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()]
        ))->withQueryString();
    }

    /**
     * Run a callback inside the physical database belonging to the given clinic ID.
     */
    public function runForClinicId(?int $clinicId, callable $callback): mixed
    {
        if (! $clinicId || ! $this->isMultiDatabaseEnabled()) {
            return $callback();
        }

        $clinic = Clinic::query()->select(['id', 'database_name'])->find($clinicId);
        $databaseName = $clinic ? $clinic->getDatabaseName() : $this->getDefaultTenantDatabaseName();

        return $this->runInDatabase($databaseName, $callback);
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
        $simulating = (bool) config('tenancy.simulate_multi_database_in_tests', false);
        if (! $simulating && (config('database.default') === 'sqlite' || app()->runningUnitTests())) {
            return;
        }

        $tenantConn = $this->getTenantConnectionName();
        $resolvedDatabase = $simulating
            ? (config("tenancy.test_database_paths.{$databaseName}") ?: $databaseName)
            : $databaseName;

        config(["database.connections.{$tenantConn}.database" => $resolvedDatabase]);
        \Illuminate\Support\Facades\DB::purge($tenantConn);
        \Illuminate\Support\Facades\DB::reconnect($tenantConn);
        \Illuminate\Support\Facades\DB::setDefaultConnection($tenantConn);
    }

    /**
     * Switch back to the central database connection.
     */
    public function switchCentral(): void
    {
        $simulating = (bool) config('tenancy.simulate_multi_database_in_tests', false);
        if (! $simulating && (config('database.default') === 'sqlite' || app()->runningUnitTests())) {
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
     * Execute a callback within a specific tenant database and restore the prior manager/connection state.
     */
    public function runInDatabase(string $databaseName, callable $callback): mixed
    {
        $tenantConn = $this->getTenantConnectionName();
        $previousTenant = $this->tenant;
        $previousBypass = $this->centralBypass;
        $previousDefault = \Illuminate\Support\Facades\DB::getDefaultConnection();
        $previousTenantDb = config("database.connections.{$tenantConn}.database");

        try {
            $this->tenant = null;

            if ($this->isMultiDatabaseEnabled()) {
                $this->switchDatabase($databaseName);
            }

            return $callback();
        } finally {
            $this->tenant = $previousTenant;
            $this->centralBypass = $previousBypass;

            if ($this->isMultiDatabaseEnabled()) {
                config(["database.connections.{$tenantConn}.database" => $previousTenantDb]);
                \Illuminate\Support\Facades\DB::purge($tenantConn);
                \Illuminate\Support\Facades\DB::setDefaultConnection($previousDefault);
            }
        }
    }

    /**
     * Reset tenant state — useful for testing and queue workers.
     */
    public function forget(): void
    {
        $this->tenant = null;
        $this->centralBypass = false;

        if ($this->isMultiDatabaseEnabled() || (config('tenancy.multi_database') && config('database.default') !== 'sqlite')) {
            $this->switchCentral();
        }
    }
}
