<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Tenancy\CentralAwarePresenceVerifier;
use App\Services\Tenancy\TenantManager;
use Illuminate\Support\ServiceProvider;

/**
 * TenancyServiceProvider
 * ───────────────────────
 * Registers the TenantManager as a request-scoped singleton and
 * auto-loads the global helper functions file.
 */
class TenancyServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Services\Tenancy\ClinicOperationLock::class);
        // Register TenantManager as a singleton (one instance per request lifecycle)
        $this->app->singleton(TenantManager::class, function () {
            return new TenantManager();
        });

        // Route unqualified exists/unique validation rules for central tables to the central DB
        $this->app->extend('validation.presence', function ($service, $app) {
            return new CentralAwarePresenceVerifier($app['db']);
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Publish tenancy config
        $this->publishes([
            __DIR__ . '/../../config/tenancy.php' => config_path('tenancy.php'),
        ], 'tenancy-config');

        // Single-database mode (tests, SQLite/NativePHP, or multi_database=false):
        // register tenant migrations lazily when the migrator resolves so normal
        // HTTP requests skip TenantManager instantiation and filesystem scans.
        // In multi-database mode tenant DBs are migrated separately via TenantsMigrateCommand.
        $singleDatabaseMode = ! (bool) config('tenancy.multi_database', true);
        if ($this->app->runningUnitTests() || config('database.default') === 'sqlite' || $singleDatabaseMode) {
            $this->callAfterResolving('migrator', function ($migrator): void {
                foreach ($this->app->make(TenantManager::class)->getTenantMigrationPaths() as $path) {
                    $migrator->path(base_path($path));
                }
            });
        }
    }
}
