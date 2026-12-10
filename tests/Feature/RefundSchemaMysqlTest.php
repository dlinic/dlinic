<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Services\Tenancy\ClinicOperationLock;
use App\Services\Tenancy\TenantDatabaseMigrationService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class RefundSchemaMysqlTest extends TestCase
{
    use DatabaseMigrations;

    private array $backupDirectories = [];

    private array $billingClinicIds = [];

    protected function setUp(): void
    {
        if (getenv('DB_CONNECTION') !== 'mysql') {
            $this->markTestSkipped('Requires the isolated tests/Support/phpunit.mysql-concurrency.xml schema.');
        }
        $testDatabase = (string) getenv('DB_DATABASE');
        if (! str_starts_with($testDatabase, 'dlinic_booking_race_test_') && ! str_starts_with($testDatabase, 'dlinic_test_')) {
            throw new \RuntimeException('Refusing to migrate a database outside the dedicated test schema.');
        }
        parent::setUp();
        $this->assertSame((string) getenv('DB_DATABASE'), DB::connection()->getDatabaseName());
    }

    protected function tearDown(): void
    {
        if ($this->billingClinicIds !== []) {
            DB::table('clinic_billing')->whereIn('clinic_id', $this->billingClinicIds)->delete();
        }
        foreach ($this->backupDirectories as $directory) {
            File::deleteDirectory($directory);
        }
        parent::tearDown();
    }

    public function test_mysql_accepts_and_preserves_all_refund_states_and_verifies_decimal_backups(): void
    {
        $clinic = Clinic::factory()->create();
        $this->billingClinicIds[] = $clinic->id;
        foreach (['refund_verifying', 'partially_refunded'] as $state) {
            $id = DB::table('clinic_billing')->insertGetId([
                'clinic_id' => $clinic->id, 'amount' => '100.50', 'net_amount' => '100.50',
                'billing_cycle' => 'monthly', 'starts_at' => '2026-12-01', 'ends_at' => '2027-01-01',
                'payment_status' => $state,
            ]);
            $this->assertSame($state, DB::table('clinic_billing')->where('id', $id)->value('payment_status'));
        }
        $this->backupDirectories[] = storage_path("app/private/tenant-backups/clinic_{$clinic->id}");
        $backup = app(TenantDatabaseMigrationService::class)->createAndVerifyClinicBackup($clinic->id, 'mysql', 999999);
        $this->assertNotEmpty($backup['checksum']);
        $this->assertNotNull($backup['verified_at']);
    }

    public function test_operation_lock_excludes_an_independent_mysql_connection_and_releases_after_failure(): void
    {
        $connection = DB::connection((new Clinic)->getConnectionName());
        config(['database.connections.lock_competitor' => $connection->getConfig()]);
        $other = DB::connection('lock_competitor');
        $key = substr('clinic_operation:'.hash('sha256', $connection->getDatabaseName().'|12345'), 0, 64);
        try {
            app(ClinicOperationLock::class)->run(12345, function () use ($other, $key): void {
                $this->assertSame(0, (int) $other->selectOne('SELECT GET_LOCK(?, 0) AS acquired', [$key])->acquired);
                throw new \RuntimeException('Operation failed');
            });
            $this->fail('Expected the injected failure.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Operation failed', $exception->getMessage());
        }
        try {
            $this->assertSame(1, (int) $other->selectOne('SELECT GET_LOCK(?, 0) AS acquired', [$key])->acquired);
        } finally {
            $other->selectOne('SELECT RELEASE_LOCK(?) AS released', [$key]);
            DB::purge('lock_competitor');
        }
    }
}
