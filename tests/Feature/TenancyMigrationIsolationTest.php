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

    public function test_performance_indexes_follow_migration_connection_and_preserve_existing_indexes_on_rollback(): void
    {
        $this->createTempSqliteConnection('iso_central');
        $this->createTempSqliteConnection('iso_tenant');
        config(['tenancy.central_connection' => 'iso_central']);

        Schema::connection('iso_central')->create('clinics', function (Blueprint $table): void {
            $table->id();
            $table->string('status');
            $table->string('app_type');
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->string('name');
            $table->timestamps();
            $table->index(['status', 'ends_at', 'id'], 'existing_status_ends_cover');
        });
        foreach (['iso_central', 'iso_tenant'] as $connection) {
            Schema::connection($connection)->create('activity_logs', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('clinic_id')->nullable();
                $table->string('action');
                $table->timestamps();
            });
        }

        $centralPath = 'database/migrations/2026_12_04_120000_add_central_performance_indexes.php';
        $tenantPath = 'Modules/Clinic/database/migrations/tenant/2026_12_04_120002_add_clinic_performance_indexes.php';
        $this->assertSame(0, Artisan::call('migrate', ['--database' => 'iso_central', '--path' => $centralPath, '--force' => true]));
        $this->assertSame(0, Artisan::call('migrate', ['--database' => 'iso_tenant', '--path' => $tenantPath, '--force' => true]));

        $central = Schema::connection('iso_central');
        $tenant = Schema::connection('iso_tenant');
        $this->assertTrue($central->hasIndex('clinics', 'existing_status_ends_cover'));
        $this->assertFalse($central->hasIndex('clinics', 'perf_clinics_status_ends'));
        $this->assertTrue($central->hasIndex('clinics', 'perf_clinics_status_name'));
        $this->assertTrue($tenant->hasIndex('activity_logs', 'perf_activity_created'));
        $this->assertFalse($central->hasIndex('activity_logs', 'perf_activity_created'));
        $this->assertTrue($central->hasIndex('activity_logs', 'perf_central_activity_created'));

        $this->assertSame(0, Artisan::call('migrate:rollback', ['--database' => 'iso_tenant', '--path' => $tenantPath, '--force' => true]));
        $this->assertSame(0, Artisan::call('migrate:rollback', ['--database' => 'iso_central', '--path' => $centralPath, '--force' => true]));
        $this->assertFalse($tenant->hasIndex('activity_logs', 'perf_activity_created'));
        $this->assertFalse($central->hasIndex('clinics', 'perf_clinics_status_name'));
        $this->assertTrue($central->hasIndex('clinics', 'existing_status_ends_cover'));
    }

    public function test_duplicate_indexes_are_removed_only_with_equivalent_unique_indexes_and_restored_on_rollback(): void
    {
        $this->createTempSqliteConnection('iso_central');
        $this->createTempSqliteConnection('iso_tenant');
        foreach (['iso_central', 'iso_tenant'] as $connection) {
            Schema::connection($connection)->create('patients', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('clinic_id');
                $table->string('phone');
                $table->unique(['clinic_id', 'phone'], 'patients_clinic_phone_unique');
                $table->index(['clinic_id', 'phone'], 'patients_clinic_phone_idx');
            });
            Schema::connection($connection)->create('clinic_policies', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('clinic_id');
                $table->string('type');
                $table->index(['clinic_id', 'type'], 'clinic_policies_clinic_id_type_index');
            });
        }
        $paths = [
            'Modules/Patient/database/migrations/tenant/2026_12_04_120011_remove_duplicate_patient_index.php',
            'Modules/Clinic/database/migrations/tenant/2026_12_04_120012_remove_duplicate_policy_index.php',
        ];
        $this->assertSame(0, Artisan::call('migrate', ['--database' => 'iso_tenant', '--path' => $paths, '--force' => true]));
        $tenant = Schema::connection('iso_tenant');
        $central = Schema::connection('iso_central');
        $this->assertFalse($tenant->hasIndex('patients', 'patients_clinic_phone_idx'));
        $this->assertTrue($tenant->hasIndex('patients', 'patients_clinic_phone_unique'));
        $this->assertTrue($tenant->hasIndex('clinic_policies', 'clinic_policies_clinic_id_type_index'));
        $this->assertTrue($central->hasIndex('patients', 'patients_clinic_phone_idx'));

        $this->assertSame(0, Artisan::call('migrate:rollback', ['--database' => 'iso_tenant', '--path' => $paths, '--force' => true]));
        $this->assertTrue($tenant->hasIndex('patients', 'patients_clinic_phone_idx'));
        $this->assertTrue($tenant->hasIndex('patients', 'patients_clinic_phone_unique'));
        $this->assertTrue($tenant->hasIndex('clinic_policies', 'clinic_policies_clinic_id_type_index'));
    }

    public function test_partial_or_differently_collated_index_does_not_count_as_full_coverage(): void
    {
        $this->createTempSqliteConnection('iso_central');
        config(['tenancy.central_connection' => 'iso_central']);
        $schema = Schema::connection('iso_central');
        $schema->create('clinics', function (Blueprint $table): void {
            $table->id();
            $table->string('status');
            $table->string('app_type');
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->string('name');
            $table->timestamps();
        });
        DB::connection('iso_central')->statement("CREATE INDEX existing_partial_status_name ON clinics (status, name) WHERE status = 'active'");
        DB::connection('iso_central')->statement('CREATE INDEX existing_nocase_name ON clinics (name COLLATE NOCASE)');
        $path = 'database/migrations/2026_12_04_120000_add_central_performance_indexes.php';

        $this->assertSame(0, Artisan::call('migrate', ['--database' => 'iso_central', '--path' => $path, '--force' => true]));
        $this->assertTrue($schema->hasIndex('clinics', 'perf_clinics_status_name'));
        $this->assertTrue($schema->hasIndex('clinics', 'perf_clinics_name'));
        $this->assertSame(0, Artisan::call('migrate:rollback', ['--database' => 'iso_central', '--path' => $path, '--force' => true]));
        $this->assertTrue($schema->hasIndex('clinics', 'existing_partial_status_name'));
        $this->assertTrue($schema->hasIndex('clinics', 'existing_nocase_name'));
        $this->assertFalse($schema->hasIndex('clinics', 'perf_clinics_status_name'));
    }

    public function test_existing_reserved_index_name_stops_migration_before_any_changes(): void
    {
        $this->createTempSqliteConnection('iso_central');
        config(['tenancy.central_connection' => 'iso_central']);
        $schema = Schema::connection('iso_central');
        $schema->create('clinics', function (Blueprint $table): void {
            $table->id();
            $table->string('status');
            $table->string('app_type');
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->string('name');
            $table->timestamps();
            $table->index(['status', 'name'], 'perf_clinics_status_name');
        });
        $path = 'database/migrations/2026_12_04_120000_add_central_performance_indexes.php';

        try {
            Artisan::call('migrate', ['--database' => 'iso_central', '--path' => $path, '--force' => true]);
            $this->fail('A migration must not take ownership of an existing index.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('ownership cannot be verified', $exception->getMessage());
        }
        $this->assertTrue($schema->hasIndex('clinics', 'perf_clinics_status_name'));
        $this->assertFalse($schema->hasIndex('clinics', 'perf_clinics_status_ends'));
    }

    public function test_duplicate_index_is_not_removed_when_the_unique_index_is_partial(): void
    {
        $this->createTempSqliteConnection('iso_tenant');
        $schema = Schema::connection('iso_tenant');
        $schema->create('patients', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('clinic_id');
            $table->string('phone');
            $table->index(['clinic_id', 'phone'], 'patients_clinic_phone_idx');
        });
        DB::connection('iso_tenant')->statement("CREATE UNIQUE INDEX partial_patient_unique ON patients (clinic_id, phone) WHERE phone <> ''");
        $path = 'Modules/Patient/database/migrations/tenant/2026_12_04_120011_remove_duplicate_patient_index.php';

        $this->assertSame(0, Artisan::call('migrate', ['--database' => 'iso_tenant', '--path' => $path, '--force' => true]));
        $this->assertTrue($schema->hasIndex('patients', 'patients_clinic_phone_idx'));
        $this->assertSame(0, Artisan::call('migrate:rollback', ['--database' => 'iso_tenant', '--path' => $path, '--force' => true]));
        $this->assertTrue($schema->hasIndex('patients', 'patients_clinic_phone_idx'));
        $this->assertTrue($schema->hasIndex('patients', 'partial_patient_unique'));
    }

    public function test_duplicate_index_with_special_collation_is_not_removed(): void
    {
        $this->createTempSqliteConnection('iso_tenant');
        $connection = DB::connection('iso_tenant');
        $connection->statement('CREATE TABLE patients (id INTEGER PRIMARY KEY, clinic_id INTEGER NOT NULL, phone TEXT NOT NULL COLLATE NOCASE)');
        $connection->statement('CREATE UNIQUE INDEX patients_clinic_phone_unique ON patients (clinic_id, phone)');
        $connection->statement('CREATE INDEX patients_clinic_phone_idx ON patients (clinic_id, phone)');
        $schema = Schema::connection('iso_tenant');
        $path = 'Modules/Patient/database/migrations/tenant/2026_12_04_120011_remove_duplicate_patient_index.php';

        $this->assertSame(0, Artisan::call('migrate', ['--database' => 'iso_tenant', '--path' => $path, '--force' => true]));
        $this->assertTrue($schema->hasIndex('patients', 'patients_clinic_phone_idx'));
        $this->assertSame(0, Artisan::call('migrate:rollback', ['--database' => 'iso_tenant', '--path' => $path, '--force' => true]));
        $this->assertTrue($schema->hasIndex('patients', 'patients_clinic_phone_idx'));
        $this->assertTrue($schema->hasIndex('patients', 'patients_clinic_phone_unique'));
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
