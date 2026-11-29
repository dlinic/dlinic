<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Admin\BillingService;
use App\Services\Admin\BranchService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Models\Role;
use Modules\Notification\Jobs\RefreshPlatformBroadcastTokenCountsJob;
use Modules\Notification\Models\DeviceToken;
use Modules\Notification\Services\PlatformBroadcastService;
use Modules\Patient\Models\Patient;
use Modules\Payment\Models\Payment;
use Tests\TestCase;

class CrossTenantScalingOptimizationTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    private array $tempSqliteFiles = [];

    protected function tearDown(): void
    {
        Paginator::currentPageResolver(static fn (): int => 1);

        config([
            'tenancy.simulate_multi_database_in_tests' => false,
            'tenancy.test_database_paths' => [],
            'tenancy.central_connection' => 'sqlite',
            'tenancy.tenant_connection' => 'sqlite',
            'database.connections.tenant.database' => ':memory:',
        ]);

        DB::setDefaultConnection('sqlite');

        foreach (['tenant', 'tenant_src', 'tenant_dst'] as $conn) {
            DB::disconnect($conn);
            DB::purge($conn);
        }

        parent::tearDown();

        foreach ($this->tempSqliteFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    private function createTempSqliteFile(string $label): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "myclinic_{$label}_" . uniqid('', true) . '.sqlite';
        touch($path);
        $this->tempSqliteFiles[] = $path;

        return $path;
    }

    /**
     * @return array{admin: User, clinicA: Clinic, clinicB: Clinic, tenantManager: TenantManager}
     */
    private function setUpTwoTenantDatabases(): array
    {
        $dbA = $this->createTempSqliteFile('scale_a');
        $dbB = $this->createTempSqliteFile('scale_b');

        $sqliteTemplate = [
            'driver' => 'sqlite',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ];

        config([
            'tenancy.central_connection' => 'sqlite',
            'tenancy.tenant_connection' => 'tenant',
            'database.connections.tenant' => array_merge($sqliteTemplate, ['database' => $dbA]),
            'tenancy.multi_database' => true,
            'tenancy.default_tenant_database' => 'dlinic_scale_a',
            'tenancy.simulate_multi_database_in_tests' => true,
            'tenancy.test_database_paths' => [
                'dlinic_scale_a' => $dbA,
                'dlinic_scale_b' => $dbB,
            ],
        ]);
        DB::purge('tenant');

        $tenantManager = app(TenantManager::class);
        foreach (['dlinic_scale_a', 'dlinic_scale_b'] as $dbName) {
            $tenantManager->switchDatabase($dbName);
            Artisan::call('migrate', [
                '--database' => 'tenant',
                '--path' => $tenantManager->getTenantMigrationPaths(),
                '--force' => true,
            ]);
        }
        $tenantManager->switchCentral();

        $admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);
        $specialty = Specialty::create(['name' => 'باطنة', 'is_active' => true]);

        $clinicA = Clinic::create([
            'user_id' => $admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. أول',
            'doctor_phone' => '01011110001',
            'name' => 'عيادة أ',
            'primary_color' => '#111111',
            'app_type' => 'workspace',
            'database_name' => 'dlinic_scale_a',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
        ]);

        $clinicB = Clinic::create([
            'user_id' => $admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. ثانٍ',
            'doctor_phone' => '01011110002',
            'name' => 'عيادة ب',
            'primary_color' => '#222222',
            'app_type' => 'white_label',
            'database_name' => 'dlinic_scale_b',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
        ]);

        $tenantManager->enableCentralBypass();

        return compact('admin', 'clinicA', 'clinicB', 'tenantManager');
    }

    public function test_platform_broadcast_index_and_create_use_cached_token_counts_and_refresh_via_job(): void
    {
        ['clinicA' => $clinicA, 'clinicB' => $clinicB, 'tenantManager' => $tenantManager] = $this->setUpTwoTenantDatabases();

        $tenantManager->runInDatabase('dlinic_scale_a', function () use ($clinicA): void {
            $patient = Patient::create([
                'clinic_id' => $clinicA->id,
                'name' => 'مريض أ1',
                'phone' => '01055550001',
            ]);
            DeviceToken::create([
                'tokenable_type' => Patient::class,
                'tokenable_id' => $patient->id,
                'token' => 'tok_a_p1',
                'platform' => 'android',
            ]);
            DeviceToken::create([
                'tokenable_type' => Patient::class,
                'tokenable_id' => $patient->id,
                'token' => 'tok_a_p2',
                'platform' => 'ios',
            ]);
        });

        $tenantManager->runInDatabase('dlinic_scale_b', function () use ($clinicB): void {
            $role = Role::create(['clinic_id' => $clinicB->id, 'name' => 'طبيب', 'is_default' => true]);
            $doctor = ClinicStaff::create([
                'clinic_id' => $clinicB->id,
                'role_id' => $role->id,
                'name' => 'د. ب',
                'staff_type' => 'doctor',
                'phone' => '01055550002',
                'password' => bcrypt('secret'),
                'is_active' => true,
            ]);
            $patient = Patient::create([
                'clinic_id' => $clinicB->id,
                'name' => 'مريض ب1',
                'phone' => '01055550003',
            ]);
            DeviceToken::create([
                'tokenable_type' => ClinicStaff::class,
                'tokenable_id' => $doctor->id,
                'token' => 'tok_b_d1',
                'platform' => 'android',
            ]);
            DeviceToken::create([
                'tokenable_type' => Patient::class,
                'tokenable_id' => $patient->id,
                'token' => 'tok_b_p1',
                'platform' => 'android',
            ]);
        });

        Cache::forget(PlatformBroadcastService::TOKEN_COUNTS_CACHE_KEY);
        Queue::fake();

        $service = app(PlatformBroadcastService::class);
        $listing = $service->listingData([]);
        $create = $service->createData();

        Queue::assertPushed(RefreshPlatformBroadcastTokenCountsJob::class);
        $this->assertSame(0, $listing['totalAllTokens']);
        $this->assertSame(0, $create['counts']['all']);

        // Execute the refresh job directly (simulating background worker / cron)
        app()->call([new RefreshPlatformBroadcastTokenCountsJob(), 'handle']);

        Queue::fake();
        $warmListing = $service->listingData([]);
        $warmCreate = $service->createData();

        Queue::assertNothingPushed();
        $this->assertSame(4, $warmListing['totalAllTokens']);
        $this->assertSame(3, $warmListing['totalPatientTokens']);
        $this->assertSame(1, $warmListing['totalStaffTokens']);
        $this->assertSame(['all' => 4, 'patients' => 3, 'doctors' => 1], $warmCreate['counts']);

        // Also verify artisan admin:refresh-dashboard-metrics refreshes broadcast counts
        Cache::forget(PlatformBroadcastService::TOKEN_COUNTS_CACHE_KEY);
        Artisan::call('admin:refresh-dashboard-metrics');
        $this->assertSame(['all' => 4, 'patients' => 3, 'doctors' => 1], Cache::get(PlatformBroadcastService::TOKEN_COUNTS_CACHE_KEY));
    }

    public function test_cross_tenant_pagination_bounds_per_database_queries_and_preserves_exact_global_order(): void
    {
        ['clinicA' => $clinicA, 'clinicB' => $clinicB, 'tenantManager' => $tenantManager] = $this->setUpTwoTenantDatabases();

        $baseTime = now()->subHours(20);

        $tenantManager->runInDatabase('dlinic_scale_a', function () use ($clinicA, $baseTime): void {
            $patient = Patient::create([
                'clinic_id' => $clinicA->id,
                'name' => 'مريض الدفع أ',
                'phone' => '01066660001',
            ]);

            foreach ([1, 3, 5, 7, 9, 11] as $offset) {
                $ts = $baseTime->copy()->addMinutes($offset * 10);

                $branch = new Branch([
                    'clinic_id' => $clinicA->id,
                    'name' => "فرع {$offset}",
                    'address' => "عنوان {$offset}",
                    'status' => 'active',
                ]);
                $branch->created_at = $ts;
                $branch->updated_at = $ts;
                $branch->save();

                $payment = new Payment([
                    'clinic_id' => $clinicA->id,
                    'patient_id' => $patient->id,
                    'transaction_id' => "TX-{$offset}",
                    'payment_method' => 'paymob',
                    'amount' => 100 + $offset,
                    'status' => 'paid',
                ]);
                $payment->created_at = $ts;
                $payment->updated_at = $ts;
                $payment->save();
            }
        });

        $tenantManager->runInDatabase('dlinic_scale_b', function () use ($clinicB, $baseTime): void {
            $patient = Patient::create([
                'clinic_id' => $clinicB->id,
                'name' => 'مريض الدفع ب',
                'phone' => '01066660002',
            ]);

            foreach ([2, 4, 6, 8, 10, 12] as $offset) {
                $ts = $baseTime->copy()->addMinutes($offset * 10);

                $branch = new Branch([
                    'clinic_id' => $clinicB->id,
                    'name' => "فرع {$offset}",
                    'address' => "عنوان {$offset}",
                    'status' => 'active',
                ]);
                $branch->created_at = $ts;
                $branch->updated_at = $ts;
                $branch->save();

                $payment = new Payment([
                    'clinic_id' => $clinicB->id,
                    'patient_id' => $patient->id,
                    'transaction_id' => "TX-{$offset}",
                    'payment_method' => 'paymob',
                    'amount' => 100 + $offset,
                    'status' => 'paid',
                ]);
                $payment->created_at = $ts;
                $payment->updated_at = $ts;
                $payment->save();
            }
        });

        $branchService = app(BranchService::class);
        $billingService = app(BillingService::class);

        // Page 1 (perPage = 3) -> global top 3: 12, 11, 10; SQL LIMIT must be 3
        Paginator::currentPageResolver(static fn (): int => 1);
        $queriesPage1 = [];
        DB::listen(static function ($query) use (&$queriesPage1): void {
            if ($query->connectionName === 'tenant') {
                $queriesPage1[] = $query->sql;
            }
        });

        $branchesPage1 = $branchService->getPaginated([], 3);

        $this->assertSame(12, $branchesPage1->total());
        $this->assertSame(['فرع 12', 'فرع 11', 'فرع 10'], $branchesPage1->getCollection()->pluck('name')->all());
        $this->assertNotEmpty(array_filter($queriesPage1, static fn (string $sql): bool => str_contains(strtolower($sql), 'limit 3')));

        // Page 2 (perPage = 3) -> global ranks 4..6: 9, 8, 7; SQL LIMIT must be 6
        Paginator::currentPageResolver(static fn (): int => 2);
        $queriesPage2 = [];
        DB::listen(static function ($query) use (&$queriesPage2): void {
            if ($query->connectionName === 'tenant') {
                $queriesPage2[] = $query->sql;
            }
        });

        $branchesPage2 = $branchService->getPaginated([], 3);

        $this->assertSame(12, $branchesPage2->total());
        $this->assertSame(['فرع 9', 'فرع 8', 'فرع 7'], $branchesPage2->getCollection()->pluck('name')->all());
        $this->assertNotEmpty(array_filter($queriesPage2, static fn (string $sql): bool => str_contains(strtolower($sql), 'limit 6')));

        // Verify BillingService::getPaginatedPatientPayments across both DBs with clinic relation hydration
        Paginator::currentPageResolver(static fn (): int => 2);
        $paymentsPage2 = $billingService->getPaginatedPatientPayments([], 3);
        $this->assertSame(12, $paymentsPage2->total());
        $this->assertSame(['TX-9', 'TX-8', 'TX-7'], $paymentsPage2->getCollection()->pluck('transaction_id')->all());
        $this->assertSame('عيادة أ', $paymentsPage2->getCollection()->first()->patient->clinic->name);
    }
}
