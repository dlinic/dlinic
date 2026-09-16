<?php

declare(strict_types=1);

namespace App\Providers;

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
        // Register TenantManager as a singleton (one instance per request lifecycle)
        $this->app->singleton(TenantManager::class, function () {
            return new TenantManager();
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

        // During unit testing, register tenant migrations so in-memory test databases include all tenant schemas
        if ($this->app->runningUnitTests()) {
            $this->loadMigrationsFrom(database_path('migrations/tenant'));
        }
    }
}
