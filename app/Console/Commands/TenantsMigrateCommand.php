<?php

namespace App\Console\Commands;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class TenantsMigrateCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenants:migrate 
                            {--clinic= : Specific clinic ID or slug to migrate}
                            {--fresh : Drop all tables before re-migrating}
                            {--seed : Run seeders after migrating}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run migrations for each tenant database';

    /**
     * Execute the console command.
     */
    public function handle(TenantManager $tenantManager): int
    {
        $clinicIdentifier = $this->option('clinic');

        $query = Clinic::query();

        if ($clinicIdentifier) {
            $query->where('id', $clinicIdentifier)->orWhere('slug', $clinicIdentifier);
        }

        $clinics = $query->get();

        if ($clinics->isEmpty()) {
            $this->warn('No matching clinics found to migrate.');
            return self::FAILURE;
        }

        if (app()->runningUnitTests()) {
            $this->info("Skipping physical database migration in unit tests.");
            return self::SUCCESS;
        }

        $this->info("Found {$clinics->count()} clinic(s) to migrate.");

        foreach ($clinics as $clinic) {
            $dbName = $clinic->getDatabaseName();
            $this->line("──────────────────────────────────────────────────");
            $this->info("Migrating Clinic [ID: {$clinic->id}] '{$clinic->name}' -> Database: '{$dbName}'");

            try {
                // Ensure database exists if MySQL
                if (config('database.default') !== 'sqlite') {
                    DB::connection('central')->statement("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                }

                // Switch to tenant DB
                $tenantManager->switchDatabase($dbName);

                $command = $this->option('fresh') ? 'migrate:fresh' : 'migrate';

                $migrationPaths = ['database/migrations/tenant'];
                foreach (\Nwidart\Modules\Facades\Module::allEnabled() as $mod) {
                    $tenantMigPath = $mod->getPath() . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'migrations' . DIRECTORY_SEPARATOR . 'tenant';
                    if (is_dir($tenantMigPath)) {
                        $relPath = str_replace([base_path() . DIRECTORY_SEPARATOR, base_path() . '/'], '', $tenantMigPath);
                        $migrationPaths[] = str_replace('\\', '/', $relPath);
                    }
                }

                $params = [
                    '--database' => 'tenant',
                    '--path'     => $migrationPaths,
                    '--force'    => true,
                ];

                if ($this->option('seed')) {
                    $params['--seed'] = true;
                }

                $this->call($command, $params);

                $this->info("✓ Successfully migrated database '{$dbName}' for clinic '{$clinic->slug}'.");
            } catch (\Throwable $e) {
                $this->error("✗ Failed migrating clinic '{$clinic->slug}': " . $e->getMessage());
            } finally {
                $tenantManager->switchCentral();
            }
        }

        $this->line("──────────────────────────────────────────────────");
        $this->info("All tenant migrations completed.");

        return self::SUCCESS;
    }
}
