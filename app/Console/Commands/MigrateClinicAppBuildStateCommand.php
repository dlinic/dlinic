<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MigrateClinicAppBuildStateCommand extends Command
{
    protected $signature = 'tenants:migrate-clinic-app-build-state
                            {--clinic= : Specific clinic ID or slug}
                            {--check : Report migration records without applying changes}';

    protected $description = 'Run only the clinic-app build-state migrations on existing tenant databases.';

    public function handle(TenantManager $tenants): int
    {
        $identifier = $this->option('clinic');
        $clinics = Clinic::query()->when($identifier, fn ($query) => $query->where(function ($query) use ($identifier): void {
            $query->where('id', $identifier)->orWhere('slug', $identifier);
        }))->get();
        if ($clinics->isEmpty()) {
            $this->error('No matching clinics found.');
            return self::FAILURE;
        }

        $paths = [
            'Modules/Clinic/database/migrations/tenant/2026_12_04_120020_add_clinic_app_build_timestamps.php',
            'Modules/Clinic/database/migrations/tenant/2026_12_04_120021_add_failed_clinic_app_status.php',
        ];
        foreach ($paths as $path) {
            if (! is_file(base_path($path))) {
                $this->error('A required build-state migration is missing.');
                return self::FAILURE;
            }
        }

        $databases = $clinics->map(fn (Clinic $clinic) => $clinic->getDatabaseName())->unique()->values();
        $failed = false;
        foreach ($databases as $database) {
            try {
                $tenants->runInDatabase($database, function () use ($tenants, $paths): void {
                    $schema = Schema::connection($tenants->getTenantConnectionName());
                    if (! $schema->hasTable('clinic_apps') || ! $schema->hasTable('migrations')) {
                        throw new \RuntimeException('The existing clinic_apps table or migration repository is missing.');
                    }
                    $connection = DB::connection($tenants->getTenantConnectionName());
                    $activeBuilds = $connection->table('clinic_apps')->where('status', 'building')->count();
                    if ($this->option('check')) {
                        $names = array_map(fn (string $path): string => pathinfo($path, PATHINFO_FILENAME), $paths);
                        $applied = $connection->table('migrations')->whereIn('migration', $names)->pluck('migration')->all();
                        foreach ($names as $name) $this->line($name.': '.(in_array($name, $applied, true) ? 'recorded' : 'pending'));
                        $this->line('Build timestamp columns: '.($schema->hasColumns('clinic_apps', ['build_queued_at', 'build_started_at']) ? 'present' : 'missing'));
                        $this->line('Status column type: '.$schema->getColumnType('clinic_apps', 'status', true));
                        $this->line('Builds currently marked building: '.$activeBuilds);
                        return;
                    }
                    if ($activeBuilds > 0) {
                        throw new \RuntimeException('A clinic build is in progress; retry after it finishes.');
                    }
                    $exit = Artisan::call('migrate', [
                        '--database' => $tenants->getTenantConnectionName(),
                        '--path' => $paths,
                        '--force' => true,
                    ]);
                    $this->output->write(Artisan::output());
                    if ($exit !== self::SUCCESS) throw new \RuntimeException('Migration command returned an error.');
                });
                $this->info("Build-state migrations checked for tenant database: {$database}");
            } catch (\Throwable $exception) {
                $failed = true;
                $this->error("Tenant database {$database}: {$exception->getMessage()}");
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
