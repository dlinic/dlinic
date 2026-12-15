<?php

declare(strict_types=1);

namespace App\Services\Tenancy;

use App\Exceptions\ClinicWriteFrozenException;
use App\Models\Clinic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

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

    /**
     * Whether execution is currently inside an authorized database migration context.
     */
    protected bool $inMigrationContext = false;

    /**
     * Explicit clinic ID scope for write-freeze enforcement during runForClinicId/runForRequiredClinic.
     */
    protected ?int $activeClinicIdScope = null;

    protected ?string $activeDatabaseScope = null;

    protected bool $readOnlyClinicContext = false;

    /** Set by forEachDatabaseReadOnly(): reads take no database lock. */
    protected bool $skipDatabaseLock = false;

    /**
     * Tracked connection object IDs that already have the write-freeze guard attached.
     *
     * @var array<int, true>
     */
    protected ?\WeakMap $guardedConnections = null;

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
        } else {
            $this->attachWriteFreezeGuard(DB::getDefaultConnection());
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
     * Get the effective tenant ID from either the resolved tenant model or an
     * explicit runForClinicId / runForRequiredClinic scope.
     */
    public function getEffectiveTenantId(): ?int
    {
        return $this->tenant?->id ?? $this->activeClinicIdScope;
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
            self::forgetDistinctDatabasesCache();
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

    public const DISTINCT_DATABASES_CACHE_KEY = 'tenancy_distinct_databases_v1';

    public static function forgetDistinctDatabasesCache(?string $defaultDb = null): void
    {
        $resolvedDefault = $defaultDb ?? (string) config('tenancy.default_tenant_database', 'dlinic_app');
        Cache::forget(self::DISTINCT_DATABASES_CACHE_KEY);
        Cache::forget(self::DISTINCT_DATABASES_CACHE_KEY.':'.$resolvedDefault);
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

        return Cache::remember(
            self::DISTINCT_DATABASES_CACHE_KEY.':'.$defaultDb,
            300,
            static function () use ($defaultDb): array {
                $databases = Clinic::query()
                    ->select(['id', 'database_name'])
                    ->get()
                    ->map(static fn (Clinic $clinic): string => $clinic->getDatabaseName())
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                return $databases === [] ? [$defaultDb] : $databases;
            }
        );
    }

    public const MAX_CROSS_DB_PER_PAGE = 100;

    public const MAX_CROSS_DB_PAGE = 50;

    public const MAX_CROSS_DB_WINDOW = 1000;

    /**
     * Execute a callback against every distinct tenant database (or a single active DB when single-DB mode is active).
     *
     * @param  callable(string): mixed  $callback
     * @param  array<int, string>|null  $databases
     * @return array<string, mixed>
     */
    public function forEachDatabase(callable $callback, ?array $databases = null, bool $continueOnError = true): array
    {
        return $this->forEachDatabaseWithReport($callback, $databases, $continueOnError)['results'];
    }

    /** Lookup sweep (listings, finding accounts): takes no database lock. Only for reads. */
    public function forEachDatabaseReadOnly(callable $callback, ?array $databases = null): array
    {
        $previousSkip = $this->skipDatabaseLock;
        $this->skipDatabaseLock = true;
        try {
            return $this->forEachDatabaseWithReport($callback, $databases)['results'];
        } finally {
            $this->skipDatabaseLock = $previousSkip;
        }
    }

    /**
     * Execute a callback against every distinct tenant database and report succeeded/failed databases.
     *
     * @param  callable(string): mixed  $callback
     * @param  array<int, string>|null  $databases
     * @return array{results: array<string, mixed>, succeeded: array<int, string>, failed: array<string, string>, total: int}
     */
    public function forEachDatabaseWithReport(callable $callback, ?array $databases = null, bool $continueOnError = true): array
    {
        $targets = $databases ?? $this->getDistinctDatabases();
        $results = [];
        $succeeded = [];
        $failed = [];

        if (! $this->isMultiDatabaseEnabled()) {
            $db = (string) ($targets[0] ?? $this->getDefaultTenantDatabaseName());
            try {
                // With no clinic in context this is a cross-clinic sweep, so let
                // TenantScope through for the callback. If a clinic is already
                // active (request or runForClinicId), keep its filter unchanged.
                if ($this->getEffectiveTenantId() === null && ! $this->centralBypass) {
                    $this->centralBypass = true;
                    try {
                        $results[$db] = $callback($db);
                    } finally {
                        $this->centralBypass = false;
                    }
                } else {
                    $results[$db] = $callback($db);
                }
                $succeeded[] = $db;
            } catch (\Throwable $e) {
                if (! $continueOnError) {
                    throw $e;
                }
                $failed[$db] = $e->getMessage();
                \Illuminate\Support\Facades\Log::error('Tenant database iteration failed.', [
                    'database' => $db,
                    'exception' => $e->getMessage(),
                ]);
            }

            return [
                'results' => $results,
                'succeeded' => $succeeded,
                'failed' => $failed,
                'total' => 1,
            ];
        }

        foreach ($targets as $databaseName) {
            $db = (string) $databaseName;
            try {
                $results[$db] = $this->runInDatabase(
                    $db,
                    fn () => $callback($db)
                );
                $succeeded[] = $db;
            } catch (\Throwable $e) {
                if (! $continueOnError) {
                    throw $e;
                }

                $failed[$db] = $e->getMessage();
                \Illuminate\Support\Facades\Log::error('Tenant database iteration failed.', [
                    'database' => $db,
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        return [
            'results' => $results,
            'succeeded' => $succeeded,
            'failed' => $failed,
            'total' => count($targets),
        ];
    }

    /**
     * Paginate an Eloquent query across target tenant databases using bounded per-database
     * top-N windowing so memory and query costs stay strictly capped on deep pages.
     *
     * @param  callable(string): (\Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder|null)  $queryFactory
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
        string $pageName = 'page',
    ): LengthAwarePaginator {
        $perPage = min(max(1, $perPage), self::MAX_CROSS_DB_PER_PAGE);
        $maxPage = min(self::MAX_CROSS_DB_PAGE, max(1, (int) floor(self::MAX_CROSS_DB_WINDOW / $perPage)));
        $requestedPage = max(1, (int) LengthAwarePaginator::resolveCurrentPage($pageName));
        $page = min($requestedPage, $maxPage);
        $isBeyondMaxPage = $requestedPage > $maxPage;
        $windowLimit = min($page * $perPage, self::MAX_CROSS_DB_WINDOW);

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
            $isBeyondMaxPage,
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

            if ($dbCount === 0 || $isBeyondMaxPage) {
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
        $pageItems = $isBeyondMaxPage
            ? collect()
            : $sorted->slice(($page - 1) * $perPage, $perPage)->values();

        if ($hydrator !== null) {
            foreach ($pageItems as $item) {
                $hydrator($item);
            }
        }

        return (new LengthAwarePaginator(
            $pageItems,
            min($total, $maxPage * $perPage),
            $perPage,
            $requestedPage,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => $pageName,
            ]
        ))->withQueryString();
    }

    /**
     * Run a callback inside the physical database belonging to the given clinic ID.
     */
    public function runForClinicId(?int $clinicId, callable $callback): mixed
    {
        if ($clinicId) {
            return app(ClinicOperationLock::class)->run($clinicId, fn () => $this->runForClinicIdWithLock($clinicId, $callback));
        }

        return $this->runInDatabase($this->getDefaultTenantDatabaseName(), $callback);
    }

    /**
     * Like runForClinicId(), but alongside the clinic's requests and other jobs (a shared lease):
     * only a database move or deletion waits for it. For queued jobs and per-clinic reminders,
     * which used to hold the whole clinic while sending notifications.
     */
    public function runForClinicIdShared(?int $clinicId, callable $callback): mixed
    {
        if ($clinicId) {
            return app(ClinicOperationLock::class)->runShared($clinicId, fn () => $this->runForClinicIdWithLock($clinicId, $callback));
        }

        return $this->runInDatabase($this->getDefaultTenantDatabaseName(), $callback);
    }

    private function runForClinicIdWithLock(?int $clinicId, callable $callback): mixed
    {
        $previousScope = $this->activeClinicIdScope;
        $this->activeClinicIdScope = $clinicId;

        try {
            if (! $clinicId || ! $this->isMultiDatabaseEnabled()) {
                $this->attachWriteFreezeGuard(DB::getDefaultConnection());

                return $callback();
            }

            $clinic = Clinic::query()->select(['id', 'database_name'])->find($clinicId);
            $databaseName = $clinic ? $clinic->getDatabaseName() : $this->getDefaultTenantDatabaseName();

            return $this->runInDatabase($databaseName, $callback);
        } finally {
            $this->activeClinicIdScope = $previousScope;
        }
    }

    /**
     * Sensitive record operations must never infer a clinic or fall back to another database.
     * The callback must also constrain the record's clinic_id (databases may be shared).
     */
    public function runForRequiredClinic(?int $clinicId, callable $callback): mixed
    {
        validator(['clinic_id' => $clinicId], ['clinic_id' => ['required', 'integer', 'min:1']])->validate();

        $previousReadOnly = $this->readOnlyClinicContext;
        $this->readOnlyClinicContext = false;
        try {
            return app(ClinicOperationLock::class)->run($clinicId, fn () => $this->runForRequiredClinicWithLock($clinicId, $callback));
        } finally {
            $this->readOnlyClinicContext = $previousReadOnly;
        }
    }

    /** Read scans need tenant routing, but must not hold the clinic lock across an entire job. */
    public function runForRequiredClinicReadOnly(int $clinicId, callable $callback): mixed
    {
        $previousReadOnly = $this->readOnlyClinicContext;
        $this->readOnlyClinicContext = true;
        try {
            return $this->runForRequiredClinicWithLock($clinicId, $callback);
        } finally {
            $this->readOnlyClinicContext = $previousReadOnly;
        }
    }

    private function runForRequiredClinicWithLock(int $clinicId, callable $callback): mixed
    {
        $previousScope = $this->activeClinicIdScope;
        $this->activeClinicIdScope = $clinicId;

        try {
            $clinic = Clinic::query()->useWritePdo()->select(['id', 'database_name'])->findOrFail($clinicId);

            return $this->runInDatabase($clinic->getDatabaseName(), $callback);
        } finally {
            $this->activeClinicIdScope = $previousScope;
        }
    }

    /**
     * Get all tenant migration paths including all enabled modules.
     *
     * @return array<string>
     */
    public function getTenantMigrationPaths(): array
    {
        // Only include the root tenant directory when it actually exists.
        $migrationPaths = is_dir(base_path('database/migrations/tenant')) ? ['database/migrations/tenant'] : [];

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

        // Already connected to this database (the usual case: one shared clinic database, or the
        // same clinic again): keep the open connection instead of closing and reopening it.
        $open = \Illuminate\Support\Facades\DB::getConnections()[$tenantConn] ?? null;
        if ($open !== null
            && config("database.connections.{$tenantConn}.database") === $resolvedDatabase
            && $open->getDatabaseName() === $resolvedDatabase) {
            \Illuminate\Support\Facades\DB::setDefaultConnection($tenantConn);
            $this->attachWriteFreezeGuard($tenantConn);

            return;
        }

        config(["database.connections.{$tenantConn}.database" => $resolvedDatabase]);
        \Illuminate\Support\Facades\DB::purge($tenantConn);
        \Illuminate\Support\Facades\DB::reconnect($tenantConn);
        \Illuminate\Support\Facades\DB::setDefaultConnection($tenantConn);
        $this->attachWriteFreezeGuard($tenantConn);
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
        if ($this->activeClinicIdScope === null && ! $this->inMigrationContext && ! $this->skipDatabaseLock) {
            return app(ClinicOperationLock::class)->runForDatabase($databaseName, fn () => $this->runInDatabaseWithLock($databaseName, $callback));
        }

        return $this->runInDatabaseWithLock($databaseName, $callback);
    }

    private function runInDatabaseWithLock(string $databaseName, callable $callback): mixed
    {
        $tenantConn = $this->getTenantConnectionName();
        $previousTenant = $this->tenant;
        $previousBypass = $this->centralBypass;
        $previousDefault = \Illuminate\Support\Facades\DB::getDefaultConnection();
        $previousTenantDb = config("database.connections.{$tenantConn}.database");
        $previousDatabaseScope = $this->activeDatabaseScope;

        try {
            $this->tenant = null;
            $this->activeDatabaseScope = $databaseName;

            // A database-level run is a deliberate cross-clinic operation (billing
            // sweeps, purges, admin reports): TenantScope must not fail closed here.
            // An explicit runForClinicId() scope still wins and keeps its filter.
            if ($this->activeClinicIdScope === null) {
                $this->centralBypass = true;
            }

            if ($this->isMultiDatabaseEnabled()) {
                $this->switchDatabase($databaseName);
            } else {
                $this->attachWriteFreezeGuard(DB::getDefaultConnection());
            }

            return $callback();
        } finally {
            $this->tenant = $previousTenant;
            $this->centralBypass = $previousBypass;
            $this->activeDatabaseScope = $previousDatabaseScope;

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
        $this->activeClinicIdScope = null;
        $this->activeDatabaseScope = null;

        if ($this->isMultiDatabaseEnabled() || (config('tenancy.multi_database') && config('database.default') !== 'sqlite')) {
            $this->switchCentral();
        }
    }

    /*
    |----------------------------------------------------------------------
    | Migration Write-Freeze & In-Flight Request Draining
    |----------------------------------------------------------------------
    */

    public function freezeClinicWrites(Clinic $clinic, string $reason = 'database_promotion'): void
    {
        $clinic->write_frozen_at = now();
        $clinic->write_freeze_reason = $reason;
        $clinic->saveQuietly();

    }

    public function unfreezeClinicWrites(Clinic $clinic): void
    {
        $clinic->write_frozen_at = null;
        $clinic->write_freeze_reason = null;
        $clinic->saveQuietly();

    }

    public function isClinicWriteFrozen(int $clinicId): bool
    {
        // Freeze state is a safety boundary. Neither a stale positive nor a
        // stale negative cache entry may override the authoritative primary DB.
        return Clinic::query()->useWritePdo()
            ->whereKey($clinicId)
            ->whereNotNull('write_frozen_at')
            ->exists();

    }

    public function trackInflightRequestStart(int $clinicId): void
    {
        $this->updateInflightRequestCount($clinicId, 1);
    }

    public function trackInflightRequestEnd(int $clinicId): void
    {
        $this->updateInflightRequestCount($clinicId, -1);
    }

    private function updateInflightRequestCount(int $clinicId, int $delta): void
    {
        // This counter is advisory; write leases, not cache contents, protect cutover.
        // An atomic increment/decrement (no lock): every request passes here twice, so a
        // lock per call queued the clinic's requests behind each other.
        $key = $this->inflightCacheKey($clinicId);
        Cache::add($key, 0, 3600);
        $value = $delta > 0 ? Cache::increment($key, $delta) : Cache::decrement($key, -$delta);
        if ($value !== false && (int) $value < 0) {
            // The key expired while a request was running: start again from zero.
            Cache::put($key, 0, 3600);
        }
    }

    public function getInflightRequestCount(int $clinicId): int
    {
        return max(0, (int) Cache::get($this->inflightCacheKey($clinicId), 0));
    }

    public function drainInflightRequests(int $clinicId, int $timeoutSeconds = 10): void
    {
        $deadline = microtime(true) + max(0, $timeoutSeconds);

        while ($this->getInflightRequestCount($clinicId) > 0) {
            if (microtime(true) >= $deadline) {
                throw new \RuntimeException(
                    "Timed out waiting for in-flight requests to drain for clinic #{$clinicId}."
                );
            }

            usleep(50_000);
        }
    }

    public function inMigrationContext(callable $callback): mixed
    {
        $previous = $this->inMigrationContext;
        $this->inMigrationContext = true;

        try {
            return $callback();
        } finally {
            $this->inMigrationContext = $previous;
        }
    }

    public function attachWriteFreezeGuard(string $connectionName): void
    {
        $connection = DB::connection($connectionName);
        $this->guardedConnections ??= new \WeakMap;
        if (isset($this->guardedConnections[$connection])) {
            return;
        }

        $this->guardedConnections[$connection] = true;

        $connection->beforeExecuting(function (string $query, array $bindings, \Illuminate\Database\Connection $connection): void {
            if ($this->inMigrationContext) {
                return;
            }

            if (! preg_match('/^\s*(insert|update|delete|replace)\b/i', $query)) {
                return;
            }

            // Never block writes to central control-plane tables in shared test SQLite connections.
            if (preg_match('/^\s*(?:insert(?:\s+ignore)?\s+into|replace\s+into|update|delete\s+from)\s+[`"\[]?(?:[a-zA-Z0-9_]+\.)?[`"\[]?(clinics|clinic_database_migrations|users|cache|cache_locks|jobs|failed_jobs|migrations|platform_broadcasts|platform_broadcast_deliveries)\b/i', $query)) {
                return;
            }

            if ($this->readOnlyClinicContext) {
                throw new \LogicException('Tenant writes require an explicit writable clinic operation.');
            }

            $clinicId = $this->activeClinicIdScope ?? $this->tenant?->id;
            if ($clinicId !== null) {
                // Acquire before checking the pointer/freeze, and retain until this
                // HTTP request (including any open transaction) has completed.
                $locks = app(ClinicOperationLock::class);
                $connectionScope = $connection->getName().'|'.$connection->getDatabaseName();
                if ($locks->writeAlreadyVerified((int) $clinicId, $connectionScope)) {
                    return;
                }
                $locks->holdForRequestWrite((int) $clinicId);
                $clinic = Clinic::query()->useWritePdo()->select(['id', 'database_name', 'write_frozen_at'])->find($clinicId);
                if (! $clinic || $clinic->isWriteFrozen()) {
                    throw new ClinicWriteFrozenException();
                }
                if ($this->isMultiDatabaseEnabled() && $connection->getName() === $this->getTenantConnectionName()) {
                    $expected = $clinic->getDatabaseName();
                    if (config('tenancy.simulate_multi_database_in_tests', false)) {
                        $expected = config("tenancy.test_database_paths.{$expected}", $expected);
                    }
                    if ($connection->getDatabaseName() !== $expected) {
                        throw new \Symfony\Component\HttpKernel\Exception\HttpException(409,
                            __('تم نقل قاعدة بيانات العيادة أثناء الطلب. أعد المحاولة لتحديث الاتصال.'));
                    }
                }
                // Later writes of this request on this connection skip the central query.
                $locks->markWriteVerified((int) $clinicId, $connectionScope);
            }

            // Database-wide jobs have no clinic scope. They must wait if any tenant
            // in that database is frozen; otherwise raw SQL can bypass the guard.
            if ($clinicId === null && $this->activeDatabaseScope !== null) {
                $database = $this->activeDatabaseScope;
                $defaultDatabase = $this->getDefaultTenantDatabaseName();
                $hasFrozenClinic = Clinic::query()->useWritePdo()->whereNotNull('write_frozen_at')
                    ->where(function ($query) use ($database, $defaultDatabase): void {
                        $query->where('database_name', $database);
                        if ($database === $defaultDatabase) {
                            $query->orWhereNull('database_name')->orWhere('database_name', '');
                        }
                    })->exists();
                if ($hasFrozenClinic) {
                    throw new ClinicWriteFrozenException();
                }
            }
        });
    }

    protected function writeFreezeCacheKey(int $clinicId): string
    {
        return "clinic_write_freeze:{$clinicId}";
    }

    protected function inflightCacheKey(int $clinicId): string
    {
        return "clinic_inflight_requests:{$clinicId}";
    }
}
