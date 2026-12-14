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

        // Many clinics share one database: migrate each database once, not once per clinic.
        $databases = $clinics->groupBy(fn (Clinic $clinic) => (string) $clinic->getDatabaseName());
        $this->info("Found {$clinics->count()} clinic(s) in {$databases->count()} database(s) to migrate.");

        $failed = 0;
        foreach ($databases as $dbName => $clinicsInDb) {
            $dbName = (string) $dbName;
            $this->line("──────────────────────────────────────────────────");
            $this->info("Migrating database '{$dbName}' ({$clinicsInDb->count()} clinic(s))");

            try {
                $tenantManager->validateDatabaseIdentifier($dbName);

                // Ensure database exists if MySQL
                if (config('database.default') !== 'sqlite') {
                    DB::connection('central')->statement("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                }

                // Switch to tenant DB
                $tenantManager->switchDatabase($dbName);

                $command = $this->option('fresh') ? 'migrate:fresh' : 'migrate';

                $params = [
                    '--database' => 'tenant',
                    '--path'     => $tenantManager->getTenantMigrationPaths(),
                    '--force'    => true,
                ];

                if ($this->option('seed')) {
                    $params['--seed'] = true;
                }

                if ($this->call($command, $params) !== self::SUCCESS) {
                    throw new \RuntimeException("{$command} did not finish successfully.");
                }

                $this->info("✓ Successfully migrated database '{$dbName}'.");
            } catch (\Throwable $e) {
                $failed++;
                $this->error("✗ Failed migrating database '{$dbName}': " . $e->getMessage());
            } finally {
                $tenantManager->switchCentral();
            }
        }

        $this->line("──────────────────────────────────────────────────");
        if ($failed > 0) {
            // A failed database stops the deploy instead of shipping code against an old schema.
            $this->error("{$failed} tenant database(s) failed to migrate.");

            return self::FAILURE;
        }
        $this->info("All tenant migrations completed.");

        return self::SUCCESS;
    }
}
