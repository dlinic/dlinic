<?php

namespace App\Console\Commands;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TenantCreateDatabaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:create-db {clinic : Clinic ID or Slug}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Provision a physical database for a clinic and run its initial migrations';

    /**
     * Execute the console command.
     */
    public function handle(TenantManager $tenantManager): int
    {
        $identifier = $this->argument('clinic');

        $clinic = Clinic::where('id', $identifier)
            ->orWhere('slug', $identifier)
            ->first();

        if (! $clinic) {
            $this->error("Clinic '{$identifier}' not found.");
            return self::FAILURE;
        }

        $dbName = $clinic->getDatabaseName();
        $this->info("Provisioning database '{$dbName}' for clinic '{$clinic->name}'...");

        try {
            if (config('database.default') !== 'sqlite') {
                DB::connection('central')->statement("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $this->info("✓ Database '{$dbName}' created/verified.");
            }

            // Save database_name if not already saved
            if ($clinic->database_name !== $dbName) {
                $clinic->database_name = $dbName;
                $clinic->save();
            }

            // Run migrations
            $this->info("Running migrations on '{$dbName}'...");
            $tenantManager->switchDatabase($dbName);

            $this->call('migrate', [
                '--database' => 'tenant',
                '--path'     => $tenantManager->getTenantMigrationPaths(),
                '--force'    => true,
            ]);

            $this->info("✓ Clinic '{$clinic->name}' database is fully ready!");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("✗ Error provisioning database: " . $e->getMessage());
            return self::FAILURE;
        } finally {
            $tenantManager->switchCentral();
        }
    }
}
