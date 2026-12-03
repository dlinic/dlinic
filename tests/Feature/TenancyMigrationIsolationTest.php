<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Providers\TenancyServiceProvider;
use App\Services\Tenancy\TenantManager;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TenancyMigrationIsolationTest extends TestCase
{
    /** @var list<string> */
    private array $tempSqliteFiles = [];

    protected function tearDown(): void
    {
        foreach (['iso_single', 'iso_tenant', 'iso_central'] as $connection) {
            DB::purge($connection);
        }

        foreach ($this->tempSqliteFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        parent::tearDown();
    }

    private function createTempSqliteConnection(string $connectionName): string
    {
        $path = tempnam(sys_get_temp_dir(), 'dlinic_mig_iso_');
        $this->assertIsString($path);
        $this->tempSqliteFiles[] = $path;

        config([
            "database.connections.{$connectionName}" => [
                'driver' => 'sqlite',
                'database' => $path,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge($connectionName);

        return $path;
    }

    /**
     * C1 regression: In single-database mode, the 4 audit remediation tenant migrations
     * must target the active migration connection rather than hardcoding the `tenant` connection.
     */
    public function test_audit_remediation_tenant_migrations_target_active_connection_not_hardcoded_tenant_connection(): void
    {
        $this->createTempSqliteConnection('iso_single');
        $this->createTempSqliteConnection('iso_tenant');

        $originalTenantConn = config('tenancy.tenant_connection');
        config(['tenancy.tenant_connection' => 'iso_tenant']);

        try {
            // Prepare minimal prerequisite tables on the active target database only.
            Schema::connection('iso_single')->create('appointments', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('clinic_id');
                $table->timestamps();
            });
            Schema::connection('iso_single')->create('prescriptions', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('clinic_id');
                $table->timestamps();
            });
            Schema::connection('iso_single')->create('lab_reports', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('clinic_id');
                $table->timestamps();
            });

            $migrationFiles = [
                'Modules/Appointment/database/migrations/tenant/2026_11_15_000001_add_idempotency_fingerprint_to_appointments.php',
                'Modules/Clinic/database/migrations/tenant/2026_11_15_000002_create_clinic_settings_tenant_table.php',
                'Modules/Patient/database/migrations/tenant/2026_11_15_000003_add_medical_document_source.php',
                'Modules/Patient/database/migrations/tenant/2026_11_16_000004_create_medical_document_audits.php',
            ];

            $exitCode = Artisan::call('migrate', [
                '--database' => 'iso_single',
                '--path' => $migrationFiles,
                '--force' => true,
            ]);

            $this->assertSame(0, $exitCode);

            // All tables and columns must be created on the active migration connection.
            $this->assertTrue(Schema::connection('iso_single')->hasColumn('appointments', 'idempotency_key'));
            $this->assertTrue(Schema::connection('iso_single')->hasColumn('appointments', 'idempotency_fingerprint'));
            $this->assertTrue(Schema::connection('iso_single')->hasTable('clinic_settings'));
            $this->assertTrue(Schema::connection('iso_single')->hasColumn('prescriptions', 'source'));
            $this->assertTrue(Schema::connection('iso_single')->hasColumn('lab_reports', 'source'));
            $this->assertTrue(Schema::connection('iso_single')->hasTable('medical_document_audits'));

            // The separate `tenant` connection must remain completely untouched.
            $this->assertFalse(Schema::connection('iso_tenant')->hasTable('clinic_settings'));
            $this->assertFalse(Schema::connection('iso_tenant')->hasTable('medical_document_audits'));
            $this->assertFalse(Schema::connection('iso_tenant')->hasTable('appointments'));
        } finally {
            config(['tenancy.tenant_connection' => $originalTenantConn]);
        }
    }

    /**
     * H2 regression: Tenant migrations for clinic_coupons and patient_disputes must only
     * create and drop tables on the active migration connection, never mutating central.
     */
    public function test_clinic_coupons_and_patient_disputes_migrations_do_not_mutate_central_connection(): void
    {
        $this->createTempSqliteConnection('iso_central');
        $this->createTempSqliteConnection('iso_tenant');

        $originalCentralConn = config('tenancy.central_connection');
        $originalTenantConn = config('tenancy.tenant_connection');
        config([
            'tenancy.central_connection' => 'iso_central',
            'tenancy.tenant_connection' => 'iso_tenant',
        ]);

        try {
            $paths = [
                'Modules/Appointment/database/migrations/tenant/2026_11_06_130000_create_clinic_coupons_table.php',
                'Modules/Patient/database/migrations/tenant/2026_11_08_000004_create_patient_disputes_table.php',
            ];

            $exitCode = Artisan::call('migrate', [
                '--database' => 'iso_tenant',
                '--path' => $paths,
                '--force' => true,
            ]);

            $this->assertSame(0, $exitCode);
            $this->assertTrue(Schema::connection('iso_tenant')->hasTable('clinic_coupons'));
            $this->assertTrue(Schema::connection('iso_tenant')->hasTable('patient_disputes'));

            // Central connection must NOT receive tenant-only tables.
            $this->assertFalse(Schema::connection('iso_central')->hasTable('clinic_coupons'));
            $this->assertFalse(Schema::connection('iso_central')->hasTable('patient_disputes'));

            // Create sentinel tables on central to prove rolling back a tenant never drops central tables.
            Schema::connection('iso_central')->create('clinic_coupons', function (Blueprint $table): void {
                $table->id();
            });
            Schema::connection('iso_central')->create('patient_disputes', function (Blueprint $table): void {
                $table->id();
            });

            $rollbackExit = Artisan::call('migrate:rollback', [
                '--database' => 'iso_tenant',
                '--path' => $paths,
                '--force' => true,
            ]);

            $this->assertSame(0, $rollbackExit);
            $this->assertFalse(Schema::connection('iso_tenant')->hasTable('clinic_coupons'));
            $this->assertFalse(Schema::connection('iso_tenant')->hasTable('patient_disputes'));
            $this->assertTrue(Schema::connection('iso_central')->hasTable('clinic_coupons'));
            $this->assertTrue(Schema::connection('iso_central')->hasTable('patient_disputes'));
        } finally {
            config([
                'tenancy.central_connection' => $originalCentralConn,
                'tenancy.tenant_connection' => $originalTenantConn,
            ]);
        }
    }

    /**
     * H1 regression: ClinicSeeder must not write clinic_policies into the central connection.
     */
    public function test_clinic_seeder_does_not_write_clinic_policies_to_central_connection(): void
    {
        $seederSource = (string) file_get_contents(database_path('seeders/ClinicSeeder.php'));

        $this->assertStringNotContainsString(
            "DB::connection('central')->table('clinic_policies')",
            $seederSource
        );
        $this->assertStringContainsString(
            "DB::connection('tenant')->table('clinic_policies')->upsert(",
            $seederSource
        );
    }

    /**
     * M1 regression: TenancyServiceProvider must register tenant migration paths lazily
     * (only when the migrator resolves) in single-database MySQL mode, and skip them in
     * multi-database MySQL mode.
     */
    public function test_tenancy_service_provider_registers_tenant_migrations_lazily_based_on_mode(): void
    {
        $originalContainer = Container::getInstance();

        try {
            // 1) Single-database MySQL mode (non-unit-test): lazy registration on migrator resolution.
            $singleDbApp = new class(base_path()) extends Application
            {
                public function runningUnitTests(): bool
                {
                    return false;
                }
            };
            $singleDbApp->instance('config', new Repository([
                'tenancy' => ['multi_database' => false],
                'database' => ['default' => 'mysql'],
            ]));

            $getPathsCalls = 0;
            $spyManager = new class($getPathsCalls) extends TenantManager
            {
                public function __construct(private int &$calls) {}

                public function getTenantMigrationPaths(): array
                {
                    $this->calls++;

                    return ['Modules/Clinic/database/migrations/tenant'];
                }
            };
            $singleDbApp->instance(TenantManager::class, $spyManager);

            $provider = new TenancyServiceProvider($singleDbApp);
            $provider->boot();

            $this->assertSame(0, $getPathsCalls, 'TenantManager::getTenantMigrationPaths() must not run during HTTP boot.');

            $fakeMigrator = new class
            {
                /** @var list<string> */
                public array $paths = [];

                public function path(string $path): void
                {
                    $this->paths[] = $path;
                }
            };

            $singleDbApp->singleton('migrator', fn () => $fakeMigrator);
            $this->assertSame([], $fakeMigrator->paths, 'Migrator paths must remain empty until migrator is resolved.');

            $singleDbApp->make('migrator');
            $this->assertSame(1, $getPathsCalls);
            $this->assertSame([base_path('Modules/Clinic/database/migrations/tenant')], $fakeMigrator->paths);

            // 2) Multi-database MySQL mode (non-unit-test): tenant migrations must NOT be auto-registered.
            $multiDbApp = new class(base_path()) extends Application
            {
                public function runningUnitTests(): bool
                {
                    return false;
                }
            };
            $multiDbApp->instance('config', new Repository([
                'tenancy' => ['multi_database' => true],
                'database' => ['default' => 'mysql'],
            ]));

            $multiProvider = new TenancyServiceProvider($multiDbApp);
            $multiProvider->boot();

            $multiFakeMigrator = new class
            {
                /** @var list<string> */
                public array $paths = [];

                public function path(string $path): void
                {
                    $this->paths[] = $path;
                }
            };

            $multiDbApp->singleton('migrator', fn () => $multiFakeMigrator);
            $multiDbApp->make('migrator');

            $this->assertSame([], $multiFakeMigrator->paths);
        } finally {
            Container::setInstance($originalContainer);
        }
    }
}
