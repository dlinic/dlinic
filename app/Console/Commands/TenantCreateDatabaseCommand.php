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

        $dbName = $tenantManager->generateDatabaseNameForClinic($clinic);
        $this->info("Provisioning database '{$dbName}' for clinic '{$clinic->name}'...");

        try {
            $tenantManager->provisionTenantDatabase($clinic);
            $this->info("✓ Clinic '{$clinic->name}' database '{$dbName}' is fully ready!");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("✗ Error provisioning database: " . $e->getMessage());

            return self::FAILURE;
        }
    }
}
