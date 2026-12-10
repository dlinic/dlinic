<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Exceptions\ClinicWriteFrozenException;
use App\Http\Middleware\EnsureClinicIsActive;
use App\Http\Middleware\IdentifyTenant;
use App\Models\Clinic;
use App\Models\ClinicDatabaseMigration;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Tenancy\TenantDatabaseMigrationService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Modules\Patient\Models\Patient;
use Tests\Support\TemporaryMysqlDatabases;
use Tests\TestCase;

class ClinicDatabaseMigrationSafetyTest extends TestCase
{
    use RefreshDatabase;
    use TemporaryMysqlDatabases;

    /** @var array<int, string> */
    private array $createdBackupDirs = [];

    protected function tearDown(): void
    {
        config([
            'tenancy.simulate_multi_database_in_tests' => false,
            'tenancy.test_database_paths' => [],
            'tenancy.central_connection' => 'mysql',
            'tenancy.tenant_connection' => 'mysql',
            'database.connections.tenant.database' => config('database.connections.mysql.database'),
        ]);

        DB::setDefaultConnection('mysql');

        foreach (['tenant', 'tenant_src', 'tenant_dst', 'tenant_migration_source', 'tenant_migration_target', 'tenant_backup_verify', 'tenant_restore_target'] as $conn) {
            DB::disconnect($conn);
            DB::purge($conn);
        }

        foreach ($this->createdBackupDirs as $dir) {
            if (is_dir($dir)) {
                File::deleteDirectory($dir);
            }
        }

        parent::tearDown();
    }

    private function createTempDatabase(string $label): string
    {
        return $this->createTemporaryTenantDatabase($label);
    }

    /**
     * @return array{srcPath: string, dstPath: string, clinic1: Clinic, clinic2: Clinic, admin: User}
     */
    private function setupMultiDbPromotionFixture(): array
    {
        $srcPath = $this->createTempDatabase('promo_src');
        $dstPath = $this->createTempDatabase('promo_dst');

        $mysqlTemplate = $this->temporaryMysqlConnection('');

        $admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);
        $specialty = Specialty::create(['name' => 'باطنة', 'is_active' => true]);

        $clinic1 = Clinic::create([
            'user_id' => $admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. الأول',
            'doctor_phone' => '01011111111',
            'name' => 'عيادة الترقية',
            'primary_color' => '#111111',
            'app_type' => 'workspace',
            'database_name' => null,
            'status' => 'active',
            'slug' => 'promo-clinic-1',
        ]);

        $clinic2 = Clinic::create([
            'user_id' => $admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. الثاني',
            'doctor_phone' => '01022222222',
            'name' => 'عيادة شقيقة',
            'primary_color' => '#222222',
            'app_type' => 'workspace',
            'database_name' => null,
            'status' => 'active',
            'slug' => 'sibling-clinic-2',
        ]);

        $tenantManager = app(TenantManager::class);
        $targetDbName = $tenantManager->generateDatabaseNameForClinic($clinic1);
        $defaultDbName = $tenantManager->getDefaultTenantDatabaseName();

        config([
            'tenancy.central_connection' => 'mysql',
            'tenancy.tenant_connection' => 'tenant',
            'database.connections.tenant' => array_merge($mysqlTemplate, ['database' => $srcPath]),
            'tenancy.multi_database' => true,
            'tenancy.default_tenant_database' => $defaultDbName,
            'tenancy.simulate_multi_database_in_tests' => true,
            'tenancy.test_database_paths' => [
                $defaultDbName => $srcPath,
                $targetDbName => $dstPath,
            ],
        ]);
        DB::purge('tenant');

        foreach ([$defaultDbName, $targetDbName] as $dbName) {
            $tenantManager->switchDatabase($dbName);
            Artisan::call('migrate', [
                '--database' => 'tenant',
                '--path' => $tenantManager->getTenantMigrationPaths(),
                '--force' => true,
            ]);
        }
        $tenantManager->switchCentral();

        $tenantManager->runInDatabase($defaultDbName, function () use ($clinic1, $clinic2): void {
            $db = DB::connection('tenant');
            $db->table('permissions')->insert([
                'id' => 10,
                'key' => 'manage_patients',
                'name' => 'Manage Patients',
                'is_active' => 1,
            ]);

            $db->table('roles')->insert([
                ['id' => 101, 'clinic_id' => $clinic1->id, 'name' => 'Owner 1', 'is_default' => 1],
                ['id' => 201, 'clinic_id' => $clinic2->id, 'name' => 'Owner 2', 'is_default' => 1],
            ]);
            $db->table('role_permission')->insert([
                ['role_id' => 101, 'permission_id' => 10],
                ['role_id' => 201, 'permission_id' => 10],
            ]);
            $db->table('branches')->insert([
                ['id' => 11, 'clinic_id' => $clinic1->id, 'name' => 'Branch 1', 'address' => 'Addr 1', 'status' => 'active'],
                ['id' => 21, 'clinic_id' => $clinic2->id, 'name' => 'Branch 2', 'address' => 'Addr 2', 'status' => 'active'],
            ]);
            $db->table('clinic_staff')->insert([
                ['id' => 31, 'clinic_id' => $clinic1->id, 'role_id' => 101, 'staff_type' => 'doctor', 'name' => 'Dr. One', 'phone' => '01000000001', 'password' => 'hash', 'kyc_status' => 'approved', 'is_active' => 1],
                ['id' => 32, 'clinic_id' => $clinic2->id, 'role_id' => 201, 'staff_type' => 'doctor', 'name' => 'Dr. Two', 'phone' => '01000000002', 'password' => 'hash', 'kyc_status' => 'approved', 'is_active' => 1],
            ]);
            $db->table('staff_branches')->insert([
                ['clinic_staff_id' => 31, 'branch_id' => 11],
                ['clinic_staff_id' => 32, 'branch_id' => 21],
            ]);
            $db->table('patients')->insert([
                ['id' => 41, 'clinic_id' => $clinic1->id, 'name' => 'Patient One', 'phone' => '01200000001'],
                ['id' => 42, 'clinic_id' => $clinic2->id, 'name' => 'Patient Two', 'phone' => '01200000002'],
            ]);
            $db->table('appointments')->insert([
                ['id' => 51, 'clinic_id' => $clinic1->id, 'branch_id' => 11, 'patient_id' => 41, 'clinic_staff_id' => 31, 'appointment_date' => '2026-12-01', 'start_time' => '10:00:00', 'end_time' => '10:30:00', 'status' => 'confirmed'],
                ['id' => 52, 'clinic_id' => $clinic2->id, 'branch_id' => 21, 'patient_id' => 42, 'clinic_staff_id' => 32, 'appointment_date' => '2026-12-01', 'start_time' => '11:00:00', 'end_time' => '11:30:00', 'status' => 'confirmed'],
            ]);
            foreach ([[$clinic1, 41, 51, 61], [$clinic2, 42, 52, 62]] as [$clinic, $patientId, $appointmentId, $id]) {
                $db->table('payments')->insert([
                    'id' => $id, 'clinic_id' => $clinic->id, 'patient_id' => $patientId,
                    'appointment_id' => $appointmentId, 'amount' => 100, 'status' => 'refund_verifying',
                ]);
                $db->table('clinic_billing')->insert([
                    'id' => $id, 'clinic_id' => $clinic->id, 'amount' => 100,
                    'billing_cycle' => 'monthly', 'starts_at' => '2026-12-01', 'ends_at' => '2027-01-01',
                    'payment_status' => 'refund_verifying',
                ]);
                $db->table('platform_billing_activation_outbox')->insert([
                    'id' => (string) \Illuminate\Support\Str::uuid(), 'clinic_id' => $clinic->id,
                    'clinic_billing_id' => $id, 'transaction_id' => 'transaction-'.$id,
                    'activation_ends_at' => '2027-01-01',
                ]);
                foreach (['payment_refund_attempts' => 'payment_id', 'clinic_billing_refund_attempts' => 'clinic_billing_id'] as $table => $foreignKey) {
                    $db->table($table)->insert([
                        'clinic_id' => $clinic->id, $foreignKey => $id,
                        'original_transaction_id' => 'transaction-'.$id, 'idempotency_key' => $table.'-'.$id,
                        'amount' => 100, 'prior_payment_status' => 'paid', 'status' => 'verifying',
                    ]);
                }
            }
        });

        $this->createdBackupDirs[] = storage_path("app/private/tenant-backups/clinic_{$clinic1->id}");

        return [
            'srcPath' => $srcPath,
            'dstPath' => $dstPath,
            'clinic1' => $clinic1,
            'clinic2' => $clinic2,
            'admin' => $admin,
        ];
    }

    public function test_write_freeze_blocks_http_mutations_payment_callbacks_and_background_writes(): void
    {
        $specialty = Specialty::create(['name' => 'أسنان', 'is_active' => true]);
        $clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. خالد',
            'doctor_phone' => '01099998888',
            'name' => 'عيادة التجربة',
            'primary_color' => '#0ea5e9',
            'status' => 'active',
        ]);

        $tenantManager = app(TenantManager::class);
        $tenantManager->freezeClinicWrites($clinic, 'database_promotion');

        $identifyMiddleware = app(IdentifyTenant::class);

        // 1. Mutating API request is rejected with 503 CLINIC_MIGRATING
        $postRequest = Request::create('/api/v1/appointments', 'POST', [], [], [], [
            'HTTP_X_CLINIC_ID' => (string) $clinic->id,
            'HTTP_ACCEPT' => 'application/json',
        ]);
        $postResponse = $identifyMiddleware->handle($postRequest, fn () => new Response('ok'));
        $this->assertSame(503, $postResponse->getStatusCode());
        $this->assertStringContainsString('CLINIC_MIGRATING', (string) $postResponse->getContent());

        // 2. Payment callback GET request is ALSO blocked by EnsureClinicIsActive when write-frozen
        $activeMiddleware = app(EnsureClinicIsActive::class);
        $callbackRequest = Request::create('/api/v1/payments/callback?clinic_id='.$clinic->id, 'GET', ['clinic_id' => $clinic->id], [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);
        $callbackResponse = $activeMiddleware->handle($callbackRequest, fn () => new Response('ok'));
        $this->assertSame(503, $callbackResponse->getStatusCode());
        $this->assertStringContainsString('CLINIC_MIGRATING', (string) $callbackResponse->getContent());

        // 3. Background job / runForClinicId write attempt throws ClinicWriteFrozenException
        $thrown = false;
        try {
            $tenantManager->runForClinicId($clinic->id, function () use ($clinic): void {
                DB::table('patients')->insert([
                    'clinic_id' => $clinic->id,
                    'name' => 'مريض محظور',
                    'phone' => '01299998888',
                ]);
            });
        } catch (ClinicWriteFrozenException) {
            $thrown = true;
        }
        $this->assertTrue($thrown, 'Background write on frozen clinic must throw ClinicWriteFrozenException.');
        $this->assertSame(0, DB::table('patients')->where('clinic_id', $clinic->id)->count());

        // Raw database scopes cannot bypass the clinic freeze either.
        try {
            $tenantManager->runInDatabase($clinic->getDatabaseName(), fn () => DB::table('patients')->insert([
                'clinic_id' => $clinic->id, 'name' => 'Bypass attempt', 'phone' => '01299990000',
            ]));
            $this->fail('Unscoped database write bypassed the freeze.');
        } catch (ClinicWriteFrozenException) {
            $this->assertSame(0, DB::table('patients')->where('clinic_id', $clinic->id)->count());
        }

        // An explicitly scoped sibling clinic remains writable in the same shared database.
        $tenantManager->forget();
        $sibling = Clinic::factory()->create();
        $tenantManager->runForRequiredClinic($sibling->id, fn () => DB::table('patients')->insert([
            'clinic_id' => $sibling->id, 'name' => 'Allowed sibling', 'phone' => '01299990001',
        ]));
        $this->assertSame(1, DB::table('patients')->where('clinic_id', $sibling->id)->count());

        // 4. In-flight request tracking & draining
        $tenantManager->unfreezeClinicWrites($clinic);
        \Illuminate\Support\Facades\Cache::put('clinic_write_freeze:'.$clinic->id, true, 3600);
        $this->assertFalse($tenantManager->isClinicWriteFrozen($clinic->id), 'A stale cache entry cannot keep an unfrozen clinic offline.');
        $tenantManager->freezeClinicWrites($clinic);
        \Illuminate\Support\Facades\Cache::put('clinic_write_freeze:'.$clinic->id, false, 60);
        $this->assertTrue($tenantManager->isClinicWriteFrozen($clinic->id), 'A stale negative cannot bypass a new freeze.');
        $tenantManager->unfreezeClinicWrites($clinic);
        $getRequest = Request::create('/api/v1/branches', 'GET', [], [], [], [
            'HTTP_X_CLINIC_ID' => (string) $clinic->id,
        ]);
        $identifyMiddleware->handle($getRequest, fn () => new Response('ok'));
        $this->assertSame(1, $tenantManager->getInflightRequestCount($clinic->id));

        $drainTimedOut = false;
        try {
            $tenantManager->drainInflightRequests($clinic->id, 0);
        } catch (\RuntimeException) {
            $drainTimedOut = true;
        }
        $this->assertTrue($drainTimedOut);

        $identifyMiddleware->terminate($getRequest, new Response('ok'));
        $this->assertSame(0, $tenantManager->getInflightRequestCount($clinic->id));
        $tenantManager->drainInflightRequests($clinic->id, 1);
    }

    public function test_a_request_that_started_before_cutover_cannot_write_to_the_old_database_after_unfreeze(): void
    {
        $fixture = $this->setupMultiDbPromotionFixture();
        $clinic = $fixture['clinic1'];
        $manager = app(TenantManager::class);
        $manager->setTenant($clinic);
        $target = $manager->generateDatabaseNameForClinic($clinic);
        Clinic::query()->whereKey($clinic->id)->update(['database_name' => $target]);

        try {
            app(\App\Services\Tenancy\ClinicOperationLock::class)->runForRequest(
                fn () => DB::table('patients')->insert([
                    'clinic_id' => $clinic->id, 'name' => 'Late old request', 'phone' => '01299995555',
                ])
            );
            $this->fail('A request with a stale connection wrote to the source after cutover.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }
        $this->assertSame(0, DB::table('patients')->where('phone', '01299995555')->count());
    }

    public function test_upsert_overwrites_stale_target_rows_and_prunes_deleted_rows(): void
    {
        $fixture = $this->setupMultiDbPromotionFixture();
        $clinic1 = $fixture['clinic1'];
        $tenantManager = app(TenantManager::class);
        $targetDb = $tenantManager->generateDatabaseNameForClinic($clinic1);

        // Pre-seed stale/outdated and extra rows in target DB (simulating partial/previous attempt)
        $tenantManager->runInDatabase($targetDb, function () use ($clinic1): void {
            $db = DB::connection('tenant');
            $db->table('roles')->insert(['id' => 101, 'clinic_id' => $clinic1->id, 'name' => 'STALE OWNER', 'is_default' => 0]);
            $db->table('branches')->insert(['id' => 11, 'clinic_id' => $clinic1->id, 'name' => 'STALE BRANCH', 'address' => 'Old', 'status' => 'inactive']);
            $db->table('patients')->insert([
                ['id' => 41, 'clinic_id' => $clinic1->id, 'name' => 'STALE PATIENT', 'phone' => '01200000001'],
                ['id' => 999, 'clinic_id' => $clinic1->id, 'name' => 'DELETED IN SOURCE', 'phone' => '01299999999'],
            ]);
        });

        $migrationService = app(TenantDatabaseMigrationService::class);
        $defaultDb = $tenantManager->getDefaultTenantDatabaseName();
        $srcTemplate = config('database.connections.tenant');

        config([
            'database.connections.tenant_src' => array_merge($srcTemplate, ['database' => $fixture['srcPath']]),
            'database.connections.tenant_dst' => array_merge($srcTemplate, ['database' => $fixture['dstPath']]),
        ]);
        DB::purge('tenant_src');
        DB::purge('tenant_dst');

        $migrationService->migrateClinicData($clinic1->id, 'tenant_src', 'tenant_dst', deleteFromSource: false);

        $dst = DB::connection('tenant_dst');
        $this->assertSame('Owner 1', $dst->table('roles')->where('id', 101)->value('name'));
        $this->assertSame('Branch 1', $dst->table('branches')->where('id', 11)->value('name'));
        $this->assertSame('Patient One', $dst->table('patients')->where('id', 41)->value('name'));
        $this->assertSame(0, $dst->table('patients')->where('id', 999)->count());
    }

    public function test_relational_integrity_check_rejects_orphaned_foreign_keys_before_cutover(): void
    {
        $fixture = $this->setupMultiDbPromotionFixture();
        $clinic1 = $fixture['clinic1'];

        $mysqlTemplate = $this->temporaryMysqlConnection('');

        config([
            'database.connections.tenant_src' => array_merge($mysqlTemplate, ['database' => $fixture['srcPath']]),
            'database.connections.tenant_dst' => array_merge($mysqlTemplate, ['database' => $fixture['dstPath']]),
        ]);
        DB::purge('tenant_src');
        DB::purge('tenant_dst');

        // Inject an orphaned appointment in source (pointing to non-existent patient_id = 99999)
        // Both sides without FK enforcement (as before), so the service's own integrity check is what rejects it.
        DB::connection('tenant_src')->statement('SET FOREIGN_KEY_CHECKS=0');
        DB::connection('tenant_dst')->statement('SET FOREIGN_KEY_CHECKS=0');
        DB::connection('tenant_src')->table('appointments')->insert([
            'id' => 555,
            'clinic_id' => $clinic1->id,
            'branch_id' => 11,
            'patient_id' => 99999,
            'clinic_staff_id' => 31,
            'appointment_date' => '2026-12-02',
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'confirmed',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Relational integrity check failed');

        app(TenantDatabaseMigrationService::class)->migrateClinicData(
            $clinic1->id,
            'tenant_src',
            'tenant_dst',
            deleteFromSource: false
        );
    }

    public function test_verified_backup_can_be_restored_and_tampering_is_detected(): void
    {
        $fixture = $this->setupMultiDbPromotionFixture();
        $clinic1 = $fixture['clinic1'];

        $mysqlTemplate = $this->temporaryMysqlConnection('');
        config([
            'database.connections.tenant_src' => array_merge($mysqlTemplate, ['database' => $fixture['srcPath']]),
        ]);
        DB::purge('tenant_src');

        $migrationService = app(TenantDatabaseMigrationService::class);
        $backupInfo = $migrationService->createAndVerifyClinicBackup($clinic1->id, 'tenant_src', 77);

        $this->assertFileExists($backupInfo['path']);
        $this->assertNotEmpty($backupInfo['checksum']);
        $this->assertNotNull($backupInfo['verified_at']);

        // Restore into a completely fresh empty DB
        $restorePath = $this->createTempDatabase('restore_target');
        $restoreConfig = array_merge($mysqlTemplate, ['database' => $restorePath]);
        config([
            'database.connections.tenant_restore_target' => $restoreConfig,
            'database.connections.tenant' => $restoreConfig,
        ]);
        DB::purge('tenant_restore_target');
        DB::purge('tenant');

        Artisan::call('migrate', [
            '--database' => 'tenant_restore_target',
            '--path' => app(TenantManager::class)->getTenantMigrationPaths(),
            '--force' => true,
        ]);

        $restoredCounts = $migrationService->restoreClinicBackup($backupInfo['path'], 'tenant_restore_target', $clinic1->id);
        $this->assertSame(1, $restoredCounts['appointments']);
        $this->assertSame(1, $restoredCounts['patients']);
        $this->assertSame(1, $restoredCounts['payment_refund_attempts']);
        $this->assertSame(1, $restoredCounts['clinic_billing_refund_attempts']);
        $this->assertSame(1, $restoredCounts['platform_billing_activation_outbox']);
        $this->assertSame(
            'Patient One',
            DB::connection('tenant_restore_target')->table('patients')->where('id', 41)->value('name')
        );

        // Tamper with backup file and verify integrity check rejects it
        file_put_contents($backupInfo['path'], 'corrupted');
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Backup integrity checksum mismatch');
        $migrationService->restoreClinicBackup($backupInfo['path'], 'tenant_restore_target', $clinic1->id);
    }

    public function test_backup_and_copy_keep_memory_bounded_for_a_clinic_with_large_patient_notes(): void
    {
        $packet = (int) DB::selectOne('SELECT @@max_allowed_packet AS p')->p;
        if ($packet < 16 * 1024 * 1024) {
            // The copy writes 200 rows of 8KB notes (~1.6MB) per insert. Production allows 64MB;
            // XAMPP's default is 1MB (raise max_allowed_packet in my.ini to run this test).
            $this->markTestSkipped('MySQL max_allowed_packet is '.$packet.' bytes; production uses 64MB.');
        }
        $fixture = $this->setupMultiDbPromotionFixture();
        $manager = app(TenantManager::class);
        $manager->runForRequiredClinic($fixture['clinic1']->id, function () use ($fixture): void {
            for ($chunk = 0; $chunk < 30; $chunk++) {
                $rows = [];
                for ($index = 0; $index < 200; $index++) {
                    $id = 1000 + $chunk * 200 + $index;
                    $rows[] = [
                        'id' => $id, 'clinic_id' => $fixture['clinic1']->id, 'name' => 'Bulk patient '.$id,
                        'phone' => '019'.str_pad((string) $id, 8, '0', STR_PAD_LEFT), 'notes' => str_repeat('n', 8192),
                    ];
                }
                DB::connection('tenant')->table('patients')->insert($rows);
            }
        });
        $template = config('database.connections.tenant');
        config([
            'database.connections.tenant_src' => array_merge($template, ['database' => $fixture['srcPath']]),
            'database.connections.tenant_dst' => array_merge($template, ['database' => $fixture['dstPath']]),
        ]);
        DB::purge('tenant_src');
        DB::purge('tenant_dst');
        gc_collect_cycles();
        memory_reset_peak_usage();
        $baseline = memory_get_usage(true);
        $service = app(TenantDatabaseMigrationService::class);
        $backup = $service->createAndVerifyClinicBackup($fixture['clinic1']->id, 'tenant_src', 8888);
        $counts = $service->migrateClinicData($fixture['clinic1']->id, 'tenant_src', 'tenant_dst', deleteFromSource: false);
        $this->assertSame(6001, $counts['patients']);
        $this->assertNotNull($backup['verified_at']);
        $this->assertLessThan(48 * 1024 * 1024, memory_get_peak_usage(true) - $baseline);
    }

    public function test_end_to_end_promotion_and_post_cutover_cleanup_failure_never_reverts_pointer(): void
    {
        $fixture = $this->setupMultiDbPromotionFixture();
        $clinic1 = $fixture['clinic1'];
        $clinic2 = $fixture['clinic2'];
        $tenantManager = app(TenantManager::class);
        $targetDbName = $tenantManager->generateDatabaseNameForClinic($clinic1);
        $defaultDbName = $tenantManager->getDefaultTenantDatabaseName();

        // Subclass migration service to simulate a failure ONLY on the first deleteClinicDataFromSource() call
        $flakyService = new class($tenantManager) extends TenantDatabaseMigrationService
        {
            public bool $failCleanupOnce = true;

            public function deleteClinicDataFromSource(int $clinicId, string $sourceConnection, ?array $parentSets = null): void
            {
                if ($this->failCleanupOnce) {
                    $this->failCleanupOnce = false;
                    throw new \RuntimeException('Simulated source cleanup network timeout');
                }

                parent::deleteClinicDataFromSource($clinicId, $sourceConnection, $parentSets);
            }
        };

        $cleanupFailed = false;
        try {
            $flakyService->promoteClinicToDedicatedDatabase($clinic1);
        } catch (\RuntimeException $e) {
            $cleanupFailed = str_contains($e->getMessage(), 'Simulated source cleanup network timeout');
        }

        $this->assertTrue($cleanupFailed);

        // CRITICAL: Pointer MUST stay on targetDbName, and clinic MUST be unfrozen!
        $clinic1->refresh();
        $this->assertSame($targetDbName, $clinic1->database_name);
        $this->assertFalse($clinic1->isWriteFrozen());

        $migrationRecord = ClinicDatabaseMigration::where('clinic_id', $clinic1->id)->latest('id')->first();
        $this->assertNotNull($migrationRecord);
        $this->assertSame(ClinicDatabaseMigration::STATUS_CLEANUP_FAILED, $migrationRecord->status);
        $this->assertNotNull($migrationRecord->cutover_at);
        $this->assertNotNull($migrationRecord->backup_verified_at);

        // Resuming promotion now finishes ONLY source cleanup and marks completed
        $resumedDb = $flakyService->promoteClinicToDedicatedDatabase($clinic1);
        $this->assertSame($targetDbName, $resumedDb);

        $migrationRecord->refresh();
        $this->assertSame(ClinicDatabaseMigration::STATUS_COMPLETED, $migrationRecord->status);
        $this->assertNotNull($migrationRecord->completed_at);

        // Verify source DB has 0 rows for clinic 1, while clinic 2 is 100% intact
        $tenantManager->runInDatabase($defaultDbName, function () use ($clinic1, $clinic2): void {
            $db = DB::connection('tenant');
            $this->assertSame(0, $db->table('patients')->where('clinic_id', $clinic1->id)->count());
            $this->assertSame(0, $db->table('appointments')->where('clinic_id', $clinic1->id)->count());
            $this->assertSame(1, $db->table('patients')->where('clinic_id', $clinic2->id)->count());
            $this->assertSame(1, $db->table('appointments')->where('clinic_id', $clinic2->id)->count());
            foreach (['payment_refund_attempts', 'clinic_billing_refund_attempts', 'platform_billing_activation_outbox'] as $table) {
                $this->assertSame(0, $db->table($table)->where('clinic_id', $clinic1->id)->count());
                $this->assertSame(1, $db->table($table)->where('clinic_id', $clinic2->id)->count());
            }
        });

        // Verify target DB has all clinic 1 rows
        $tenantManager->runInDatabase($targetDbName, function () use ($clinic1): void {
            $db = DB::connection('tenant');
            $this->assertSame(1, $db->table('patients')->where('clinic_id', $clinic1->id)->count());
            $this->assertSame(1, $db->table('appointments')->where('clinic_id', $clinic1->id)->count());
            foreach (['payment_refund_attempts', 'clinic_billing_refund_attempts'] as $table) {
                $this->assertSame('verifying', $db->table($table)->where('clinic_id', $clinic1->id)->value('status'));
            }
            $this->assertSame('transaction-61', $db->table('platform_billing_activation_outbox')->where('clinic_id', $clinic1->id)->value('transaction_id'));
        });
    }

    public function test_cutover_marker_failure_rolls_back_the_database_pointer_in_the_same_transaction(): void
    {
        $fixture = $this->setupMultiDbPromotionFixture();
        $clinic = $fixture['clinic1'];
        $failOnce = true;
        ClinicDatabaseMigration::updating(function (ClinicDatabaseMigration $migration) use (&$failOnce): void {
            if ($failOnce && $migration->isDirty('cutover_at')) {
                $failOnce = false;
                throw new \RuntimeException('Cutover marker failed');
            }
        });
        try {
            app(TenantDatabaseMigrationService::class)->promoteClinicToDedicatedDatabase($clinic);
            $this->fail('Expected the cutover marker failure.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Cutover marker failed', $exception->getMessage());
        }
        $this->assertNull($clinic->fresh()->database_name);
        $record = ClinicDatabaseMigration::where('clinic_id', $clinic->id)->firstOrFail();
        $this->assertNull($record->cutover_at);
        $this->assertSame('failed', $record->status);
        app(TenantDatabaseMigrationService::class)->promoteClinicToDedicatedDatabase($clinic->fresh());
        $this->assertSame('completed', $record->fresh()->status);
    }

    public function test_pre_cutover_failure_unfreezes_clinic_and_resume_syncs_new_writes(): void
    {
        $fixture = $this->setupMultiDbPromotionFixture();
        $clinic1 = $fixture['clinic1'];
        $tenantManager = app(TenantManager::class);
        $targetDbName = $tenantManager->generateDatabaseNameForClinic($clinic1);
        $defaultDbName = $tenantManager->getDefaultTenantDatabaseName();

        $interruptingService = new class($tenantManager) extends TenantDatabaseMigrationService
        {
            public bool $failCopyOnce = true;

            public function migrateClinicData(
                int $clinicId,
                string $sourceConnection,
                string $targetConnection,
                bool $deleteFromSource = true,
                array $completedTables = [],
                ?callable $onTableCompleted = null
            ): array {
                if ($this->failCopyOnce) {
                    $this->failCopyOnce = false;
                    // Simulate partial progress on 'roles' before failing
                    if ($onTableCompleted !== null) {
                        $onTableCompleted('roles', [
                            'rows' => 1,
                            'checksum' => 'partial',
                            'completed_at' => now()->toIso8601String(),
                        ]);
                    }
                    throw new \RuntimeException('Simulated mid-copy interruption');
                }

                return parent::migrateClinicData(
                    $clinicId,
                    $sourceConnection,
                    $targetConnection,
                    $deleteFromSource,
                    $completedTables,
                    $onTableCompleted
                );
            }
        };

        $interrupted = false;
        try {
            $interruptingService->promoteClinicToDedicatedDatabase($clinic1);
        } catch (\RuntimeException $e) {
            $interrupted = str_contains($e->getMessage(), 'Simulated mid-copy interruption');
        }
        $this->assertTrue($interrupted);

        $clinic1->refresh();
        $this->assertNull($clinic1->database_name);
        $this->assertFalse($clinic1->isWriteFrozen());

        $migrationRecord = ClinicDatabaseMigration::where('clinic_id', $clinic1->id)->latest('id')->first();
        $this->assertSame(ClinicDatabaseMigration::STATUS_FAILED, $migrationRecord->status);
        $this->assertNull($migrationRecord->cutover_at);
        $this->assertArrayHasKey('roles', $migrationRecord->completed_tables);

        // Simulate a new write arriving on source DB while unfrozen before retry
        $tenantManager->runInDatabase($defaultDbName, function (): void {
            DB::connection('tenant')->table('patients')
                ->where('id', 41)
                ->update(['name' => 'Patient One Updated Before Resume']);
        });

        // Resume migration -> must refresh backup, detect updated patient, copy, cutover, and clean source
        $resumedDb = $interruptingService->promoteClinicToDedicatedDatabase($clinic1);
        $this->assertSame($targetDbName, $resumedDb);

        $migrationRecord->refresh();
        $this->assertSame(ClinicDatabaseMigration::STATUS_COMPLETED, $migrationRecord->status);

        $tenantManager->runInDatabase($targetDbName, function (): void {
            $this->assertSame(
                'Patient One Updated Before Resume',
                DB::connection('tenant')->table('patients')->where('id', 41)->value('name')
            );
        });
    }

    public function test_content_checksum_verification_detects_single_column_mismatch(): void
    {
        $fixture = $this->setupMultiDbPromotionFixture();
        $clinic1 = $fixture['clinic1'];

        $mysqlTemplate = $this->temporaryMysqlConnection('');
        config([
            'database.connections.tenant_src' => array_merge($mysqlTemplate, ['database' => $fixture['srcPath']]),
            'database.connections.tenant_dst' => array_merge($mysqlTemplate, ['database' => $fixture['dstPath']]),
        ]);
        DB::purge('tenant_src');
        DB::purge('tenant_dst');

        $service = app(TenantDatabaseMigrationService::class);
        $service->migrateClinicData($clinic1->id, 'tenant_src', 'tenant_dst', deleteFromSource: false);

        // Mutate a single column in target without changing row count
        DB::connection('tenant_dst')->table('patients')->where('id', 41)->update(['name' => 'Tampered Name']);

        $reflector = new \ReflectionMethod($service, 'verifyMigratedData');
        $reflector->setAccessible(true);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("content checksum mismatch on table 'patients'");

        $reflector->invoke($service, $clinic1->id, 'tenant_src', 'tenant_dst', [
            'roles' => [101],
            'branches' => [11],
            'staff' => [31],
            'patients' => [41],
            'conversations' => [],
            'video_calls' => [],
            'store_orders' => [],
        ], ['patients' => 1]);
    }

    public function test_platform_callback_uses_authenticated_merchant_reference_across_colliding_tenant_invoice_ids(): void
    {
        $fixture = $this->setupMultiDbPromotionFixture();
        $manager = app(TenantManager::class);
        app(TenantDatabaseMigrationService::class)->promoteClinicToDedicatedDatabase($fixture['clinic1']);
        $manager->runForRequiredClinic($fixture['clinic2']->id, function () use ($fixture): void {
            DB::table('clinic_billing')->insert([
                'id' => 61, 'clinic_id' => $fixture['clinic2']->id, 'amount' => 100,
                'billing_cycle' => 'monthly', 'starts_at' => '2026-12-01', 'ends_at' => '2027-01-01',
                'payment_status' => 'pending',
            ]);
        });
        $reference = '61';
        $gateway = \Mockery::mock(\Modules\Payment\Gateways\PaymobGateway::class);
        $gateway->shouldReceive('inquireTransaction')->andReturnUsing(function () use (&$reference): array {
            return [
                'id' => 'remote-transaction', 'currency' => 'EGP', 'integration_id' => 731009,
                'order' => ['id' => 900000123, 'merchant_order_id' => $reference],
            ];
        });
        $result = new \Modules\Payment\DTO\WebhookResult(
            isSuccess: true, transactionId: 'remote-transaction', gatewayOrderId: '900000123',
            currency: 'EGP', integrationId: '731009', amountCents: 10000,
        );
        $locator = app(\Modules\Payment\Services\PlatformBillingWebhookLocator::class);
        $this->assertNull($locator->resolve($gateway, $result), 'A legacy numeric reference must not choose the first tenant.');
        $reference = 'billing:'.$fixture['clinic1']->id.':61';
        $this->assertSame(['clinic_id' => $fixture['clinic1']->id, 'billing_id' => 61], $locator->resolve($gateway, $result));
        $reference = 'billing:'.$fixture['clinic2']->id.':61';
        $this->assertSame(['clinic_id' => $fixture['clinic2']->id, 'billing_id' => 61], $locator->resolve($gateway, $result));

        // A different tenant being unavailable cannot block an explicitly scoped payment.
        Clinic::factory()->create(['database_name' => 'unavailable_callback_database']);
        $reference = 'billing:'.$fixture['clinic1']->id.':61';
        $this->assertSame(['clinic_id' => $fixture['clinic1']->id, 'billing_id' => 61], $locator->resolve($gateway, $result));
    }
}
