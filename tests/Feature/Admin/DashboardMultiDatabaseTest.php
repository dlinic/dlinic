<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicBilling;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Package;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Admin\DashboardService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DashboardMultiDatabaseTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    private array $tempSqliteFiles = [];

    protected function tearDown(): void
    {
        config([
            'tenancy.multi_database' => false,
            'tenancy.simulate_multi_database_in_tests' => false,
            'tenancy.test_database_paths' => [],
            'tenancy.central_connection' => 'sqlite',
            'tenancy.tenant_connection' => 'sqlite',
            'database.connections.tenant.database' => ':memory:',
        ]);

        DB::setDefaultConnection('sqlite');
        DB::disconnect('tenant');
        DB::purge('tenant');

        parent::tearDown();

        foreach ($this->tempSqliteFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    private function createTempSqliteFile(string $prefix): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.$prefix.'_'.uniqid('', true).'.sqlite';
        touch($path);
        $this->tempSqliteFiles[] = $path;

        return $path;
    }

    public function test_build_failure_is_scoped_to_the_correct_tenant_when_ids_overlap(): void
    {
        $dbA = $this->createTempSqliteFile('build_tenant_a');
        $dbB = $this->createTempSqliteFile('build_tenant_b');
        config([
            'tenancy.central_connection' => 'sqlite',
            'tenancy.tenant_connection' => 'tenant',
            'database.connections.tenant' => ['driver' => 'sqlite', 'database' => $dbA, 'prefix' => '', 'foreign_key_constraints' => true],
            'tenancy.multi_database' => true,
            'tenancy.simulate_multi_database_in_tests' => true,
            'tenancy.test_database_paths' => ['dlinic_app' => $dbA, 'build_tenant_b' => $dbB],
        ]);
        DB::purge('tenant');
        $manager = app(TenantManager::class);
        foreach (['dlinic_app', 'build_tenant_b'] as $database) {
            $manager->switchDatabase($database);
            $exit = Artisan::call('migrate', ['--database' => 'tenant', '--path' => [
                'Modules/Clinic/database/migrations/tenant/2024_01_01_000900_create_clinic_apps_table.php',
                'Modules/Clinic/database/migrations/tenant/2024_01_01_002800_create_activity_logs_table.php',
                'Modules/Clinic/database/migrations/tenant/2026_12_04_120020_add_clinic_app_build_timestamps.php',
                'Modules/Clinic/database/migrations/tenant/2026_12_04_120021_add_failed_clinic_app_status.php',
            ], '--force' => true]);
            $this->assertSame(0, $exit);
        }
        $manager->switchCentral();
        $admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);
        $clinicA = Clinic::create(['user_id' => $admin->id, 'name' => 'Build A', 'slug' => 'build-a', 'doctor_name' => 'A', 'doctor_phone' => '01011112221', 'primary_color' => '#111111', 'status' => 'active']);
        $clinicB = Clinic::create(['user_id' => $admin->id, 'name' => 'Build B', 'slug' => 'build-b', 'doctor_name' => 'B', 'doctor_phone' => '01011112222', 'primary_color' => '#222222', 'status' => 'active', 'database_name' => 'build_tenant_b']);
        $appA = $manager->runInDatabase('dlinic_app', fn () => ClinicApp::create(['clinic_id' => $clinicA->id, 'app_name' => 'A', 'primary_color' => '#111111', 'status' => 'building', 'build_number' => 7]));
        $appB = $manager->runInDatabase('build_tenant_b', fn () => ClinicApp::create(['clinic_id' => $clinicB->id, 'app_name' => 'B', 'primary_color' => '#222222', 'status' => 'building', 'build_number' => 7]));
        $this->assertSame($appA->id, $appB->id);

        $manager->setTenant($clinicB);
        $service = app(\Modules\Clinic\Services\ClinicAppService::class);
        $service->handleQueuedBuildFailure($appA->id, 7, new \RuntimeException('fixture failure'), $clinicA->id);
        $this->assertSame($clinicB->id, $manager->getTenantId());
        $this->assertSame('failed', $manager->runInDatabase('dlinic_app', fn () => ClinicApp::withoutGlobalScopes()->findOrFail($appA->id)->status));
        $this->assertSame('building', $manager->runInDatabase('build_tenant_b', fn () => ClinicApp::withoutGlobalScopes()->findOrFail($appB->id)->status));
        $service->handleQueuedBuildFailure($appB->id, 7, new \RuntimeException('fixture failure'), null);
        \Illuminate\Support\Facades\Process::fake();
        $service->processQueuedRealBuild($appB->id, 7, 'android', [], null);
        $mismatchedJob = new \Modules\Clinic\Jobs\BuildClinicAppJob($appB->id, 7, 'android', ['clinic_id' => $clinicA->id], $clinicB->id);
        $mismatchedJob->handle($service);
        $mismatchedJob->failed(new \RuntimeException('fixture failure'));
        \Illuminate\Support\Facades\Process::assertNothingRan();
        $this->assertSame('building', $manager->runInDatabase('build_tenant_b', fn () => ClinicApp::withoutGlobalScopes()->findOrFail($appB->id)->status));
    }

    public function test_dashboard_service_aggregates_all_tenant_metrics_and_overdue_subscriptions_across_databases(): void
    {
        $sharedDbPath = $this->createTempSqliteFile('dash_shared');
        $whiteLabelDbPath = $this->createTempSqliteFile('dash_wl');

        $sqliteTemplate = [
            'driver' => 'sqlite',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ];

        config([
            'tenancy.central_connection' => 'sqlite',
            'tenancy.tenant_connection' => 'tenant',
            'database.connections.tenant' => array_merge($sqliteTemplate, ['database' => $sharedDbPath]),
            'tenancy.multi_database' => true,
            'tenancy.default_tenant_database' => 'dlinic_app',
            'tenancy.simulate_multi_database_in_tests' => true,
            'tenancy.test_database_paths' => [
                'dlinic_app' => $sharedDbPath,
                'dlinic_clinic_wl' => $whiteLabelDbPath,
            ],
        ]);
        DB::purge('tenant');

        $tenantManager = app(TenantManager::class);
        foreach (['dlinic_app', 'dlinic_clinic_wl'] as $dbName) {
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

        $silverPackage = Package::create([
            'name' => 'الباقة الفضية',
            'price' => 300.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);
        $goldPackage = Package::create([
            'name' => 'الباقة الذهبية',
            'price' => 800.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $telehealthFeature = Feature::create([
            'name' => 'الاستشارات المرئية',
            'key' => 'telehealth_test',
            'price' => 100.00,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);
        $smsFeature = Feature::create([
            'name' => 'رسائل التذكير',
            'key' => 'sms_test',
            'price' => 50.00,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        $wsClinic = Clinic::create([
            'user_id' => $admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. أحمد المشترك',
            'doctor_phone' => '01011110001',
            'name' => 'عيادة Workspace المتأخرة',
            'primary_color' => '#111111',
            'app_type' => 'workspace',
            'database_name' => null,
            'status' => 'active',
            'slug' => 'ws-overdue',
            'starts_at' => now()->subMonths(2)->toDateString(),
            'ends_at' => now()->subDays(5)->toDateString(),
        ]);

        $wlClinic = Clinic::create([
            'user_id' => $admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. سارة المستقلة',
            'doctor_phone' => '01022220002',
            'name' => 'عيادة WhiteLabel المتأخرة',
            'primary_color' => '#222222',
            'app_type' => 'white_label',
            'database_name' => 'dlinic_clinic_wl',
            'status' => 'active',
            'slug' => 'wl-overdue',
            'starts_at' => now()->subMonths(2)->toDateString(),
            'ends_at' => now()->subDays(2)->toDateString(),
        ]);

        $now = now();
        $currentMonthIndex = $now->month - 1;
        $otherMonthDate = $now->month > 1
            ? $now->copy()->subMonth()->startOfMonth()->addDays(5)
            : $now->copy()->addMonth()->startOfMonth()->addDays(5);

        // Seed Workspace DB (dlinic_app)
        $tenantManager->runInDatabase('dlinic_app', function () use ($wsClinic, $silverPackage, $goldPackage, $telehealthFeature, $now): void {
            $role = Role::create(['clinic_id' => $wsClinic->id, 'name' => 'Owner', 'is_default' => true]);
            $branch = Branch::create(['clinic_id' => $wsClinic->id, 'name' => 'فرع 1', 'address' => 'القاهرة', 'status' => 'active']);
            $doctor = ClinicStaff::create([
                'clinic_id' => $wsClinic->id,
                'role_id' => $role->id,
                'staff_type' => 'doctor',
                'name' => 'د. أحمد',
                'phone' => '01011110001',
                'password' => bcrypt('Secret123!'),
                'is_active' => true,
            ]);
            $patient = Patient::create(['clinic_id' => $wsClinic->id, 'name' => 'مريض 1', 'phone' => '01200000001']);
            Appointment::create([
                'clinic_id' => $wsClinic->id,
                'branch_id' => $branch->id,
                'clinic_staff_id' => $doctor->id,
                'patient_id' => $patient->id,
                'appointment_date' => $now->toDateString(),
                'start_time' => '10:00:00',
                'end_time' => '10:30:00',
                'status' => 'pending',
            ]);

            ClinicBilling::create([
                'clinic_id' => $wsClinic->id,
                'package_id' => $silverPackage->id,
                'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
                'amount' => 300.00,
                'gross_amount' => 300.00,
                'net_amount' => 300.00,
                'billing_cycle' => 'monthly',
                'starts_at' => $now->toDateString(),
                'ends_at' => $now->copy()->addMonth()->toDateString(),
                'payment_status' => 'paid',
            ]);

            ClinicBilling::create([
                'clinic_id' => $wsClinic->id,
                'package_id' => $goldPackage->id,
                'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
                'amount' => 200.00,
                'gross_amount' => 200.00,
                'net_amount' => 200.00,
                'billing_cycle' => 'monthly',
                'starts_at' => $now->toDateString(),
                'ends_at' => $now->copy()->addMonth()->toDateString(),
                'payment_status' => 'pending',
            ]);

            ClinicApp::create([
                'clinic_id' => $wsClinic->id,
                'app_name' => 'WS App',
                'app_mode' => 'white_label',
                'primary_color' => '#111111',
                'secondary_color' => '#222222',
                'status' => 'published',
                'build_number' => 4,
            ]);

            ClinicFeature::create([
                'clinic_id' => $wsClinic->id,
                'feature_id' => $telehealthFeature->id,
                'is_enabled' => true,
                'is_active' => true,
                'price' => 100.00,
            ]);
        });

        // Seed White-Label DB (dlinic_clinic_wl)
        $tenantManager->runInDatabase('dlinic_clinic_wl', function () use ($wlClinic, $goldPackage, $telehealthFeature, $smsFeature, $now, $otherMonthDate): void {
            $role = Role::create(['clinic_id' => $wlClinic->id, 'name' => 'Owner', 'is_default' => true]);
            $branch = Branch::create(['clinic_id' => $wlClinic->id, 'name' => 'فرع WL', 'address' => 'الجيزة', 'status' => 'active']);
            $doctor = ClinicStaff::create([
                'clinic_id' => $wlClinic->id,
                'role_id' => $role->id,
                'staff_type' => 'doctor',
                'name' => 'د. سارة',
                'phone' => '01022220002',
                'password' => bcrypt('Secret123!'),
                'is_active' => true,
            ]);
            ClinicStaff::create([
                'clinic_id' => $wlClinic->id,
                'role_id' => $role->id,
                'staff_type' => 'secretary',
                'name' => 'سكرتيرة WL',
                'phone' => '01022220003',
                'password' => bcrypt('Secret123!'),
                'is_active' => true,
            ]);
            $patient = Patient::create(['clinic_id' => $wlClinic->id, 'name' => 'مريض WL', 'phone' => '01200000002']);
            Appointment::create([
                'clinic_id' => $wlClinic->id,
                'branch_id' => $branch->id,
                'clinic_staff_id' => $doctor->id,
                'patient_id' => $patient->id,
                'appointment_date' => $now->toDateString(),
                'start_time' => '11:00:00',
                'end_time' => '11:30:00',
                'status' => 'pending',
            ]);

            // Current-month paid subscription
            ClinicBilling::create([
                'clinic_id' => $wlClinic->id,
                'package_id' => $goldPackage->id,
                'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
                'amount' => 800.00,
                'gross_amount' => 800.00,
                'net_amount' => 800.00,
                'billing_cycle' => 'monthly',
                'starts_at' => $now->toDateString(),
                'ends_at' => $now->copy()->addMonth()->toDateString(),
                'payment_status' => 'paid',
            ]);

            // Different-month (same year) paid billing
            $pastMonthBilling = ClinicBilling::create([
                'clinic_id' => $wlClinic->id,
                'package_id' => $goldPackage->id,
                'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
                'amount' => 450.00,
                'gross_amount' => 450.00,
                'net_amount' => 450.00,
                'billing_cycle' => 'monthly',
                'starts_at' => $otherMonthDate->toDateString(),
                'ends_at' => $otherMonthDate->copy()->addMonth()->toDateString(),
                'payment_status' => 'paid',
            ]);
            DB::connection('tenant')->table('clinic_billing')
                ->where('id', $pastMonthBilling->id)
                ->update(['created_at' => $otherMonthDate->toDateTimeString()]);

            // Failed invoice
            ClinicBilling::create([
                'clinic_id' => $wlClinic->id,
                'package_id' => $goldPackage->id,
                'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
                'amount' => 150.00,
                'gross_amount' => 150.00,
                'net_amount' => 150.00,
                'billing_cycle' => 'monthly',
                'starts_at' => $now->toDateString(),
                'ends_at' => $now->copy()->addMonth()->toDateString(),
                'payment_status' => 'failed',
            ]);

            ClinicApp::create([
                'clinic_id' => $wlClinic->id,
                'app_name' => 'WL App 1',
                'app_mode' => 'white_label',
                'primary_color' => '#222222',
                'secondary_color' => '#333333',
                'status' => 'building',
                'build_number' => 7,
            ]);
            ClinicApp::create([
                'clinic_id' => $wlClinic->id,
                'app_name' => 'WL App 2',
                'app_mode' => 'white_label',
                'primary_color' => '#222222',
                'secondary_color' => '#333333',
                'status' => 'in_review',
                'build_number' => 2,
            ]);

            ClinicFeature::create([
                'clinic_id' => $wlClinic->id,
                'feature_id' => $telehealthFeature->id,
                'is_enabled' => true,
                'is_active' => true,
                'price' => 100.00,
            ]);
            ClinicFeature::create([
                'clinic_id' => $wlClinic->id,
                'feature_id' => $smsFeature->id,
                'is_enabled' => true,
                'is_active' => true,
                'price' => 50.00,
            ]);
        });

        Cache::flush();
        $service = app(DashboardService::class);
        $service->refreshTenantMetricsSnapshot();
        $stats = $service->getStats();

        // Revenues: 300 (ws) + 800 (wl current) + 450 (wl other month) = 1550 total
        $this->assertEquals(1550.0, $stats['revenues']['total']);
        $this->assertEquals(1100.0, $stats['revenues']['monthly']);
        $this->assertEquals(1550.0, $stats['revenues']['annual']);
        $this->assertSame(2, $stats['revenues']['unpaid_count']);
        $this->assertEquals(350.0, $stats['revenues']['unpaid_amount']);
        $this->assertEquals(775.0, $stats['revenues']['arpu']);

        // Monthly revenue chart reflects both DBs
        $this->assertEquals(1100.0, $stats['charts']['revenue_monthly'][$currentMonthIndex]);
        $this->assertEquals(450.0, $stats['charts']['revenue_monthly'][$otherMonthDate->month - 1]);

        // Users & staff across both DBs
        $this->assertSame(3, $stats['users_and_staff']['total_staff']);
        $this->assertSame(2, $stats['users_and_staff']['doctors']);
        $this->assertSame(1, $stats['users_and_staff']['secretaries']);
        $this->assertSame(2, $stats['users_and_staff']['patients']);
        $this->assertSame(2, $stats['users_and_staff']['appointments']);

        // Apps across both DBs
        $this->assertSame(3, $stats['apps']['total']);
        $this->assertSame(1, $stats['apps']['published']);
        $this->assertSame(1, $stats['apps']['in_review']);
        $this->assertSame(1, $stats['apps']['building']);
        $this->assertSame(13, $stats['apps']['total_builds']);

        // Features & Packages across both DBs
        $this->assertSame(3, $stats['features']['total_addons']);
        $this->assertSame('الاستشارات المرئية', $stats['features']['popular_addon']);
        $this->assertSame('الباقة الذهبية', $stats['packages']['popular_package']);
        $this->assertSame(4, $stats['packages']['popular_package_count']);

        // Overdue clinics list resolves activeSubscription from each clinic's own DB
        $overdueById = $stats['overdue_clinics_list']->keyBy('id');
        $this->assertCount(2, $overdueById);
        $this->assertTrue($overdueById->get($wsClinic->id)->relationLoaded('activeSubscription'));
        $this->assertSame('الباقة الذهبية', $overdueById->get($wsClinic->id)->activeSubscription?->package?->name);
        $this->assertTrue($overdueById->get($wlClinic->id)->relationLoaded('activeSubscription'));
        $this->assertSame('الباقة الذهبية', $overdueById->get($wlClinic->id)->activeSubscription?->package?->name);

        // Authorized cards for non-root admin also reflect cross-DB app & billing counts
        $staffAdmin = User::factory()->create(['is_super_admin' => true, 'is_suspended' => false]);
        $appsPerm = \App\Support\AdminAccess::permissionForRoute('admin.clinic-apps.index');
        $subsPerm = \App\Support\AdminAccess::permissionForRoute('admin.subscriptions.index');
        $operatorRole = \Spatie\Permission\Models\Role::findOrCreate('dashboard_operator', 'web');
        foreach (array_merge((array) $appsPerm, (array) $subsPerm) as $permName) {
            Permission::findOrCreate((string) $permName, 'web');
            $operatorRole->givePermissionTo((string) $permName);
        }
        $staffAdmin->assignRole($operatorRole);
        $cards = collect($service->getAuthorizedCards($staffAdmin))->keyBy('route');
        $this->assertSame(3, $cards->get('admin.clinic-apps.index')['count']);
        $this->assertSame(5, $cards->get('admin.subscriptions.index')['count']);

        // Full HTTP render of admin.dashboard succeeds with multi-DB stats
        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('1,100.00')
            ->assertSee('الاستشارات المرئية')
            ->assertSee('الباقة الذهبية');
    }
}
