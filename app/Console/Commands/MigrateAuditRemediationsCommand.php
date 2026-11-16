<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class MigrateAuditRemediationsCommand extends Command
{
    protected $signature = 'tenants:migrate-audit-remediations
                            {--clinic= : Specific clinic ID or slug}';

    protected $description = 'Apply only the additive tenant migrations needed for the audit remediations.';

    public function handle(TenantManager $tenantManager): int
    {
        if (app()->runningUnitTests()) {
            $this->warn('Tenant database migrations are not run from unit tests.');
            return self::SUCCESS;
        }

        $clinicIdentifier = $this->option('clinic');
        $clinics = Clinic::query()
            ->when($clinicIdentifier, fn ($query) => $query
                ->where('id', $clinicIdentifier)
                ->orWhere('slug', $clinicIdentifier))
            ->get();
        if ($clinics->isEmpty()) {
            $this->error('No matching clinics found.');
            return self::FAILURE;
        }

        $migrationFiles = [
            '2026_11_15_000001_add_idempotency_fingerprint_to_appointments.php',
            '2026_11_15_000002_create_clinic_settings_tenant_table.php',
            '2026_11_15_000003_add_medical_document_source.php',
            '2026_11_16_000004_create_medical_document_audits.php',
        ];
        $failed = false;

        foreach ($clinics as $clinic) {
            try {
                if (config('tenancy.multi_database') && config('database.default') !== 'sqlite') {
                    $tenantManager->switchDatabase($clinic->getDatabaseName());
                }
                $tenantManager->setTenant($clinic);
                $this->info("Clinic {$clinic->id} ({$clinic->getDatabaseName()})");

                foreach ($migrationFiles as $migrationFile) {
                    $migrationPath = null;
                    foreach ($tenantManager->getTenantMigrationPaths() as $tenantMigrationDirectory) {
                        $candidate = $tenantMigrationDirectory.'/'.$migrationFile;
                        if (file_exists(base_path($candidate))) {
                            $migrationPath = $candidate;
                            break;
                        }
                    }
                    if ($migrationPath === null) {
                        $failed = true;
                        $this->error("Migration file not found in tenant modules: {$migrationFile}");
                        break;
                    }
                    $params = [
                        '--database' => config('tenancy.tenant_connection', 'tenant'),
                        '--path' => [$migrationPath],
                        '--force' => true,
                        '--no-interaction' => true,
                    ];
                    $exit = Artisan::call('migrate', $params);
                    $this->output->write(Artisan::output());
                    if ($exit !== self::SUCCESS) {
                        $failed = true;
                        break;
                    }
                }
            } catch (\Throwable $exception) {
                $failed = true;
                $this->error("Clinic {$clinic->id}: {$exception->getMessage()}");
            } finally {
                $tenantManager->switchCentral();
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
