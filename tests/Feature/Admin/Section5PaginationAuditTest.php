<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Jobs\RunMediaStorageCleanupJob;
use App\Models\ActivityLog;
use App\Models\AdminRole;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicAppCrashLog;
use App\Models\DeviceToken;
use App\Models\Package;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Admin\BillingService;
use App\Services\Admin\BranchService;
use App\Services\Admin\ClinicService;
use App\Services\Admin\DashboardService;
use App\Services\Admin\PlatformMonitorService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Modules\Auth\Services\Admin\MobileSessionService;
use Modules\Chat\Models\ChatConversation;
use Modules\Chat\Models\ChatMessage;
use Modules\Chat\Services\ChatService;
use Modules\Clinic\Jobs\CheckExpiringContractsJob;
use Modules\Clinic\Jobs\NotifyDeactivatedBranchPatientsJob;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Models\Feature;
use Modules\ClinicVideo\Models\ClinicVideo;
use Modules\ClinicVideo\Models\Story;
use Modules\ClinicVideo\Services\ClinicVideoService;
use Modules\ClinicVideo\Services\StoryService;
use Modules\Notification\Services\AdminNotificationService;
use Modules\Patient\Models\Patient;
use Modules\Payment\Jobs\CheckExpiringSubscriptionsJob;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Models\ClinicPaymentGateway;
use Modules\VideoCall\Models\VideoCall;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Tests\TestCase;

class Section5PaginationAuditTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    private array $tempSqliteFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            LocaleSessionRedirect::class,
            LaravelLocalizationRedirectFilter::class,
        ]);
    }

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
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "dlinic_sec5_{$label}_" . uniqid('', true) . '.sqlite';
        touch($path);
        $this->tempSqliteFiles[] = $path;

        return $path;
    }

    /**
     * @return array{admin: User, specialty: Specialty, package: Package, feature: Feature, clinicA: Clinic, clinicB: Clinic, tenantManager: TenantManager}
     */
    private function setUpTwoTenantDatabases(): array
    {
        $dbA = $this->createTempSqliteFile('a');
        $dbB = $this->createTempSqliteFile('b');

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
            'tenancy.default_tenant_database' => 'dlinic_sec5_a',
            'tenancy.simulate_multi_database_in_tests' => true,
            'tenancy.test_database_paths' => [
                'dlinic_sec5_a' => $dbA,
                'dlinic_sec5_b' => $dbB,
            ],
        ]);
        DB::purge('tenant');

        $tenantManager = app(TenantManager::class);
        foreach (['dlinic_sec5_a', 'dlinic_sec5_b'] as $dbName) {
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
        $feature = Feature::firstOrCreate(
            ['key' => 'online-payments'],
            ['name' => 'الدفع الإلكتروني', 'price' => 100, 'price_type' => 'monthly', 'is_active' => true]
        );
        $package = Package::create([
            'name' => 'الباقة المتقدمة',
            'price' => 500,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);
        $package->features()->attach($feature->id);

        $clinicA = Clinic::create([
            'user_id' => $admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. أول',
            'doctor_phone' => '01011110001',
            'name' => 'عيادة ألف',
            'primary_color' => '#111111',
            'app_type' => 'workspace',
            'database_name' => 'dlinic_sec5_a',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
        ]);

        $clinicB = Clinic::create([
            'user_id' => $admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. ثانٍ',
            'doctor_phone' => '01011110002',
            'name' => 'عيادة باء',
            'primary_color' => '#222222',
            'app_type' => 'white_label',
            'database_name' => 'dlinic_sec5_b',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
        ]);

        $tenantManager->enableCentralBypass();

        return compact('admin', 'specialty', 'package', 'feature', 'clinicA', 'clinicB', 'tenantManager');
    }

    public function test_p1_mobile_session_service_uses_bounded_cross_db_pagination_and_hydrates_page_only(): void
    {
        ['clinicA' => $clinicA, 'clinicB' => $clinicB, 'tenantManager' => $tenantManager] = $this->setUpTwoTenantDatabases();

        $baseTime = now()->subHours(5);

        $tenantManager->runInDatabase('dlinic_sec5_a', function () use ($clinicA, $baseTime): void {
            $patient = Patient::create(['clinic_id' => $clinicA->id, 'name' => 'مريض ألف', 'phone' => '01050000001']);
            foreach (range(1, 13) as $i) {
                $ts = $baseTime->copy()->addMinutes($i * 2);
                DB::connection('tenant')->table('personal_access_tokens')->insert([
                    'tokenable_type' => Patient::class,
                    'tokenable_id' => $patient->id,
                    'name' => 'patient-app',
                    'token' => hash('sha256', "tok-a-{$i}"),
                    'abilities' => '["*"]',
                    'last_used_at' => $ts,
                    'created_at' => $ts,
                    'updated_at' => $ts,
                ]);
            }
        });

        $tenantManager->runInDatabase('dlinic_sec5_b', function () use ($clinicB, $baseTime): void {
            $role = Role::create(['clinic_id' => $clinicB->id, 'name' => 'طبيب', 'is_default' => true]);
            $staff = ClinicStaff::create([
                'clinic_id' => $clinicB->id,
                'role_id' => $role->id,
                'name' => 'د. باء',
                'staff_type' => 'doctor',
                'phone' => '01050000002',
                'password' => bcrypt('secret'),
                'is_active' => true,
            ]);
            foreach (range(1, 12) as $i) {
                $ts = $baseTime->copy()->addMinutes($i * 2 + 1);
                DB::connection('tenant')->table('personal_access_tokens')->insert([
                    'tokenable_type' => ClinicStaff::class,
                    'tokenable_id' => $staff->id,
                    'name' => 'staff-app',
                    'token' => hash('sha256', "tok-b-{$i}"),
                    'abilities' => '["*"]',
                    'last_used_at' => $ts,
                    'created_at' => $ts,
                    'updated_at' => $ts,
                ]);
            }
        });

        $service = app(MobileSessionService::class);

        Paginator::currentPageResolver(static fn (): int => 1);
        $sqlLogs = [];
        DB::listen(static function ($query) use (&$sqlLogs): void {
            if ($query->connectionName === 'tenant') {
                $sqlLogs[] = strtolower($query->sql);
            }
        });

        $page1 = $service->paginate([]);
        $this->assertSame(25, $page1['totalTokens']);
        $this->assertSame(13, $page1['patientTokensCount']);
        $this->assertSame(12, $page1['staffTokensCount']);
        $this->assertCount(20, $page1['tokens']->items());
        $this->assertSame(25, $page1['tokens']->total());
        $this->assertNotEmpty(array_filter($sqlLogs, static fn (string $sql): bool => str_contains($sql, 'personal_access_tokens') && str_contains($sql, 'limit 20')));

        $firstItem = $page1['tokens']->first();
        $this->assertNotNull($firstItem->user);
        $this->assertNotNull($firstItem->user->clinic);
        $this->assertFalse(property_exists($firstItem, '_tenant_db'));

        Paginator::currentPageResolver(static fn (): int => 2);
        $page2 = $service->paginate([]);
        $this->assertCount(5, $page2['tokens']->items());
    }

    public function test_p2_gateways_packages_features_and_modes_paginate_in_multi_db_without_open_gets(): void
    {
        ['admin' => $admin, 'specialty' => $specialty, 'package' => $package, 'feature' => $feature, 'clinicA' => $clinicA, 'clinicB' => $clinicB, 'tenantManager' => $tenantManager] = $this->setUpTwoTenantDatabases();

        // Add 18 more clinics split across both DBs (total 20 clinics)
        $extraClinics = [];
        for ($i = 1; $i <= 18; $i++) {
            $dbName = $i % 2 === 0 ? 'dlinic_sec5_a' : 'dlinic_sec5_b';
            $extraClinics[] = Clinic::create([
                'user_id' => $admin->id,
                'specialty_id' => $specialty->id,
                'doctor_name' => "د. رقم {$i}",
                'doctor_phone' => sprintf('0107777%04d', $i),
                'name' => sprintf('عيادة رقم %02d', $i),
                'primary_color' => '#0f766e',
                'app_type' => $i % 2 === 0 ? 'workspace' : 'white_label',
                'database_name' => $dbName,
                'status' => 'active',
            ]);
        }

        $allClinics = [$clinicA, $clinicB, ...$extraClinics];
        foreach ($allClinics as $idx => $clinic) {
            $tenantManager->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, $package, $feature, $idx): void {
                ClinicBilling::create([
                    'clinic_id' => $clinic->id,
                    'package_id' => $package->id,
                    'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
                    'amount' => 500,
                    'gross_amount' => 500,
                    'net_amount' => 500,
                    'billing_cycle' => 'monthly',
                    'starts_at' => now()->toDateString(),
                    'ends_at' => now()->addMonth()->toDateString(),
                    'payment_status' => 'paid',
                ]);

                ClinicFeature::create([
                    'clinic_id' => $clinic->id,
                    'feature_id' => $feature->id,
                    'is_enabled' => $idx % 2 === 0,
                    'price' => 100,
                ]);

                ClinicApp::create([
                    'clinic_id' => $clinic->id,
                    'app_name' => "App {$clinic->id}",
                    'primary_color' => '#111111',
                    'app_mode' => 'white_label',
                    'status' => 'published',
                    'last_telemetry_ping_at' => now()->subMinutes($idx),
                ]);

                if ($idx < 16) {
                    ClinicPaymentGateway::create([
                        'clinic_id' => $clinic->id,
                        'gateway_name' => 'paymob',
                        'is_active' => $idx < 10,
                        'currency' => 'EGP',
                    ]);
                }
            });
        }

        // 1. ClinicPaymentGatewayOverviewController (15 per page, filters accurate)
        $gwRes = $this->actingAs($admin, 'web')->get(route('admin.clinic-payment-gateways.index'));
        $gwRes->assertOk();
        $this->assertCount(15, $gwRes->viewData('clinics')->items());
        $this->assertSame(20, $gwRes->viewData('clinics')->total());

        $gwPage2 = $this->actingAs($admin, 'web')->get(route('admin.clinic-payment-gateways.index', ['page' => 2]));
        $gwPage2->assertOk()->assertViewHas('clinics', fn ($p) => count($p->items()) === 5);

        $gwActive = $this->actingAs($admin, 'web')->get(route('admin.clinic-payment-gateways.index', ['gateway' => 'paymob', 'status' => 'active']));
        $gwActive->assertOk();
        $this->assertSame(10, $gwActive->viewData('clinics')->total());

        $gwInactive = $this->actingAs($admin, 'web')->get(route('admin.clinic-payment-gateways.index', ['status' => 'inactive']));
        $gwInactive->assertOk();
        $this->assertSame(6, $gwInactive->viewData('clinics')->total());

        $gwUnconfigured = $this->actingAs($admin, 'web')->get(route('admin.clinic-payment-gateways.index', ['status' => 'not_configured']));
        $gwUnconfigured->assertOk();
        $this->assertSame(4, $gwUnconfigured->viewData('clinics')->total());

        // 2. PackageController::show uses billings_page across DBs
        $pkgPage2 = $this->actingAs($admin, 'web')->get(route('admin.packages.show', ['package' => $package, 'billings_page' => 2]));
        $pkgPage2->assertOk();
        $this->assertSame(20, $pkgPage2->viewData('billingsCount'));
        $this->assertCount(5, $pkgPage2->viewData('billings')->items());

        // 3. FeatureController::show paginates clinics in SQL and hydrates pivot for current page only
        $featPage2 = $this->actingAs($admin, 'web')->get(route('admin.features.show', ['feature' => $feature, 'clinics_page' => 2]));
        $featPage2->assertOk();
        $this->assertSame(20, $featPage2->viewData('clinics')->total());
        $this->assertCount(5, $featPage2->viewData('clinics')->items());
        $this->assertNotNull($featPage2->viewData('clinics')->first()->pivot);

        // 4. PlatformMonitorService::modes paginates across DBs
        Paginator::currentPageResolver(static fn (): int => 1);
        $modes = app(PlatformMonitorService::class)->modes();
        $this->assertSame(20, $modes->total());
        $this->assertCount(20, $modes->items());
        $this->assertNotNull($modes->first()->clinic);
    }

    public function test_p3_telemetry_overview_paginates_apps_with_apps_page_and_uses_simple_paginate_for_crashes(): void
    {
        ['admin' => $admin, 'specialty' => $specialty, 'clinicA' => $clinicA, 'clinicB' => $clinicB, 'tenantManager' => $tenantManager] = $this->setUpTwoTenantDatabases();

        for ($i = 1; $i <= 18; $i++) {
            $c = Clinic::create([
                'user_id' => $admin->id,
                'specialty_id' => $specialty->id,
                'doctor_name' => "د. تليمتري {$i}",
                'doctor_phone' => sprintf('0108888%04d', $i),
                'name' => "عيادة تليمتري {$i}",
                'primary_color' => '#0284c7',
                'app_type' => $i % 2 === 0 ? 'workspace' : 'white_label',
                'database_name' => $i % 2 === 0 ? 'dlinic_sec5_a' : 'dlinic_sec5_b',
                'status' => 'active',
            ]);

            $tenantManager->runInDatabase($c->getDatabaseName(), function () use ($c, $i): void {
                $app = ClinicApp::create([
                    'clinic_id' => $c->id,
                    'app_name' => "TeleApp {$i}",
                    'primary_color' => '#0284c7',
                    'version' => '1.0.0',
                    'status' => 'published',
                    'last_telemetry_ping_at' => now()->subMinutes($i),
                    'crash_reports_count' => 1,
                ]);
                ClinicAppCrashLog::create([
                    'clinic_app_id' => $app->id,
                    'clinic_id' => $c->id,
                    'app_version' => '1.0.0',
                    'build_id' => '1',
                    'platform' => 'android',
                    'error_message' => "Crash {$i}",
                    'status' => 'open',
                ]);
            });
        }

        $res1 = $this->actingAs($admin, 'web')->get(route('admin.clinic-apps.telemetry'));
        $res1->assertOk();
        $this->assertInstanceOf(LengthAwarePaginator::class, $res1->viewData('appsWithTelemetry'));
        $this->assertCount(15, $res1->viewData('appsWithTelemetry')->items());
        $this->assertSame(18, $res1->viewData('appsWithTelemetry')->total());
        $this->assertInstanceOf(Paginator::class, $res1->viewData('crashes'));
        $this->assertSame(18, $res1->viewData('totalCrashes'));

        $res2 = $this->actingAs($admin, 'web')->get(route('admin.clinic-apps.telemetry', ['apps_page' => 2]));
        $res2->assertOk();
        $this->assertCount(3, $res2->viewData('appsWithTelemetry')->items());
    }

    public function test_p4_latest_subscription_subquery_picks_max_subscription_id_per_clinic(): void
    {
        ['admin' => $admin, 'specialty' => $specialty, 'package' => $package, 'feature' => $feature, 'clinicA' => $clinicA, 'tenantManager' => $tenantManager] = $this->setUpTwoTenantDatabases();

        $newerPackage = Package::create([
            'name' => 'الباقة البلاتينية',
            'price' => 900,
            'billing_cycle' => 'yearly',
            'is_active' => true,
        ]);

        // Make clinicA overdue so DashboardService::getOverdueClinicsList picks it up
        $clinicA->update(['ends_at' => now()->subDay()->toDateString()]);

        $tenantManager->runInDatabase('dlinic_sec5_a', function () use ($clinicA, $package, $newerPackage, $feature): void {
            // Older subscription
            ClinicBilling::create([
                'clinic_id' => $clinicA->id,
                'package_id' => $package->id,
                'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
                'amount' => 500,
                'gross_amount' => 500,
                'net_amount' => 500,
                'billing_cycle' => 'monthly',
                'starts_at' => now()->subMonths(2)->toDateString(),
                'ends_at' => now()->subMonth()->toDateString(),
                'payment_status' => 'paid',
            ]);
            // Latest subscription
            ClinicBilling::create([
                'clinic_id' => $clinicA->id,
                'package_id' => $newerPackage->id,
                'invoice_type' => ClinicBilling::TYPE_SUBSCRIPTION,
                'amount' => 900,
                'gross_amount' => 900,
                'net_amount' => 900,
                'billing_cycle' => 'yearly',
                'starts_at' => now()->subMonth()->toDateString(),
                'ends_at' => now()->subDay()->toDateString(),
                'payment_status' => 'paid',
            ]);
            // Even newer ADDON invoice (package_id = null) must NOT override subscription
            ClinicBilling::create([
                'clinic_id' => $clinicA->id,
                'package_id' => null,
                'feature_id' => $feature->id,
                'invoice_type' => ClinicBilling::TYPE_ADDON,
                'amount' => 100,
                'gross_amount' => 100,
                'net_amount' => 100,
                'billing_cycle' => 'one_time',
                'starts_at' => now()->toDateString(),
                'ends_at' => null,
                'payment_status' => 'paid',
            ]);
        });

        $clinicsPage = app(ClinicService::class)->getPaginated([]);
        $foundA = $clinicsPage->getCollection()->firstWhere('id', $clinicA->id);
        $this->assertNotNull($foundA);
        $this->assertSame($newerPackage->id, $foundA->activeSubscription?->package_id);
        $this->assertSame('الباقة البلاتينية', $foundA->activeSubscription?->package?->name);

        $dashboardStats = app(DashboardService::class)->getStats(true);
        $overdue = $dashboardStats['overdue_clinics_list'] ?? collect();
        $overdueA = $overdue->firstWhere('id', $clinicA->id);
        $this->assertNotNull($overdueA);
        $this->assertSame($newerPackage->id, $overdueA->activeSubscription?->package_id);
    }

    public function test_p5_operational_loops_dispatch_queued_jobs_and_chunk_over_100_records(): void
    {
        Queue::fake();

        $admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);
        $clinic = Clinic::create([
            'user_id' => $admin->id,
            'doctor_name' => 'د. طابور',
            'doctor_phone' => '01099990001',
            'name' => 'عيادة الطابور',
            'primary_color' => '#0f766e',
            'app_type' => 'workspace',
            'status' => 'active',
        ]);
        $branch = Branch::create([
            'clinic_id' => $clinic->id,
            'name' => 'فرع الطابور',
            'address' => 'عنوان',
            'status' => 'active',
        ]);

        // 1. Branch deactivation dispatches NotifyDeactivatedBranchPatientsJob
        app(BranchService::class)->toggleStatus($branch, 'inactive');
        Queue::assertPushed(NotifyDeactivatedBranchPatientsJob::class);

        // 2. Expiry commands dispatch CheckExpiringSubscriptionsJob & CheckExpiringContractsJob
        $this->artisan('subscriptions:check-expiring')->assertSuccessful();
        $this->artisan('contracts:check-expiring')->assertSuccessful();
        Queue::assertPushed(CheckExpiringSubscriptionsJob::class);
        Queue::assertPushed(CheckExpiringContractsJob::class);

        // 3. MediaStorageController::runCleanup dispatches RunMediaStorageCleanupJob
        $this->actingAs($admin, 'web')
            ->post(route('admin.storage.cleanup'), ['scope' => 'all'])
            ->assertRedirect(route('admin.storage.index'));
        Queue::assertPushed(RunMediaStorageCleanupJob::class, fn ($job) => $job->scope === 'all');

        // 4. Verify R2 cleanup services process > 100 rows cleanly via chunkById(100)
        Storage::fake('public');
        Storage::fake('local');

        $patient = Patient::create(['clinic_id' => $clinic->id, 'name' => 'مريض', 'phone' => '01099990002']);
        $role = Role::create(['clinic_id' => $clinic->id, 'name' => 'دكتور', 'is_default' => true]);
        $staff = ClinicStaff::create([
            'clinic_id' => $clinic->id,
            'role_id' => $role->id,
            'name' => 'دكتور',
            'staff_type' => 'doctor',
            'phone' => '01099990003',
            'password' => bcrypt('secret'),
            'is_active' => true,
        ]);
        $conv = ChatConversation::create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $staff->id,
        ]);

        $now = now();
        $msgRows = [];
        $videoRows = [];
        $storyRows = [];
        for ($i = 1; $i <= 105; $i++) {
            $msgRows[] = [
                'chat_conversation_id' => $conv->id,
                'sender_type' => 'patient',
                'sender_id' => $patient->id,
                'message' => "msg {$i}",
                'attachment_path' => "chat/missing-{$i}.jpg",
                'attachment_expires_at' => $now->copy()->subHour(),
                'attachment_purged_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $videoRows[] = [
                'clinic_id' => $clinic->id,
                'branch_id' => $branch->id,
                'title' => "Video {$i}",
                'video_path' => "videos/missing-{$i}.mp4",
                'duration_seconds' => 10,
                'expires_at' => $now->copy()->subHour(),
                'moderation_status' => 'approved',
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $storyRows[] = [
                'clinic_id' => $clinic->id,
                'branch_id' => $branch->id,
                'title' => "Story {$i}",
                'video_path' => "stories/missing-{$i}.mp4",
                'duration_seconds' => 10,
                'expires_at' => $now->copy()->subHour(),
                'moderation_status' => 'approved',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        ChatMessage::insert($msgRows);
        ClinicVideo::insert($videoRows);
        Story::insert($storyRows);

        $chatRes = app(ChatService::class)->purgeExpiredAttachments();
        $videoRes = app(ClinicVideoService::class)->deleteExpiredVideos();
        $storyRes = app(StoryService::class)->deleteExpiredStories();

        $this->assertSame(105, $chatRes['total']);
        $this->assertSame(105, $chatRes['purged']);
        $this->assertSame(105, $videoRes['total']);
        $this->assertSame(105, $videoRes['deleted']);
        $this->assertSame(105, $storyRes['total']);
        $this->assertSame(105, $storyRes['deleted']);
    }

    public function test_p6_dropdown_cache_invalidates_search_endpoint_works_and_huge_tables_use_simple_paginate(): void
    {
        $root = User::factory()->rootAdmin()->create(['is_super_admin' => true]);
        $perm = SpatiePermission::findOrCreate('admin.branches.view', 'web');
        $operatorRole = AdminRole::findOrCreate('branch_viewer', 'web');
        $operatorRole->syncPermissions([$perm]);
        $operator = User::factory()->create(['is_super_admin' => true, 'is_suspended' => false]);
        $operator->assignRole($operatorRole);
        $unassigned = User::factory()->create(['is_super_admin' => true, 'is_suspended' => false]);

        $clinic1 = Clinic::create([
            'user_id' => $root->id,
            'doctor_name' => 'د. كاش',
            'doctor_phone' => '01012340001',
            'name' => 'عيادة الكاش الأولى',
            'primary_color' => '#0f766e',
            'app_type' => 'workspace',
            'status' => 'active',
        ]);

        // 1. Dropdown cache warms and executes 0 clinic queries on subsequent calls
        ClinicService::forgetDropdownCaches();
        $first = app(ClinicService::class)->getDropdownOptions();
        $this->assertCount(1, $first);
        $this->assertIsArray(Cache::get(ClinicService::DROPDOWN_ALL_CACHE_KEY));

        DB::flushQueryLog();
        DB::enableQueryLog();
        $second = app(ClinicService::class)->getDropdownOptions();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertCount(1, $second);
        $this->assertCount(0, array_filter($queries, static fn (array $q): bool => str_contains($q['query'], 'clinics')));

        // ClinicObserver invalidates dropdown cache when a new clinic is created
        $clinic2 = Clinic::create([
            'user_id' => $root->id,
            'doctor_name' => 'د. بحث',
            'doctor_phone' => '01012340002',
            'name' => 'عيادة البحث الثانية',
            'primary_color' => '#0f766e',
            'app_type' => 'workspace',
            'status' => 'active',
        ]);
        $this->assertNull(Cache::get(ClinicService::DROPDOWN_ALL_CACHE_KEY));
        $this->assertCount(2, app(ClinicService::class)->getDropdownOptions());

        // 2. AJAX clinics search endpoint respects permissions & filters
        $this->actingAs($unassigned, 'web')
            ->getJson(route('admin.clinics.search', ['q' => 'البحث']))
            ->assertForbidden();

        $searchRes = $this->actingAs($operator, 'web')
            ->getJson(route('admin.clinics.search', ['q' => 'البحث']))
            ->assertOk()
            ->json('results');
        $this->assertCount(1, $searchRes);
        $this->assertSame($clinic2->id, $searchRes[0]['id']);

        // 3. Huge tables use simplePaginate (Paginator)
        ActivityLog::create([
            'clinic_id' => $clinic1->id,
            'causer_type' => User::class,
            'causer_id' => $root->id,
            'action' => 'test',
            'description' => 'log entry',
        ]);
        $clinicShow = $this->actingAs($root, 'web')->get(route('admin.clinics.show', $clinic1))->assertOk();
        $this->assertInstanceOf(Paginator::class, $clinicShow->viewData('activityLogs'));

        $notifService = app(AdminNotificationService::class);
        $notifService->sendToAdmins('إشعار', 'تفاصيل');
        $notifIndex = $this->actingAs($root, 'web')->get(route('admin.notifications.index'))->assertOk();
        $this->assertInstanceOf(Paginator::class, $notifIndex->viewData('notifications'));

        $sessionsIndex = $this->actingAs($root, 'web')->get(route('admin.mobile-sessions.index'))->assertOk();
        $this->assertInstanceOf(Paginator::class, $sessionsIndex->viewData('tokens'));
    }

    public function test_p7_platform_monitor_devices_and_telehealth_paginate_beyond_40_per_db_accurately(): void
    {
        ['clinicA' => $clinicA, 'clinicB' => $clinicB, 'tenantManager' => $tenantManager] = $this->setUpTwoTenantDatabases();

        $baseTime = now()->subHours(10);

        foreach ([$clinicA, $clinicB] as $idx => $clinic) {
            $tenantManager->runInDatabase($clinic->getDatabaseName(), function () use ($clinic, $baseTime, $idx): void {
                $patient = Patient::create([
                    'clinic_id' => $clinic->id,
                    'name' => "مريض {$clinic->id}",
                    'phone' => sprintf('0106666%04d', $idx + 1),
                ]);

                for ($i = 1; $i <= 45; $i++) {
                    $ts = $baseTime->copy()->addMinutes($i * 2 + $idx);
                    $token = new DeviceToken([
                        'tokenable_type' => Patient::class,
                        'tokenable_id' => $patient->id,
                        'token' => "fcm-{$clinic->id}-{$i}",
                        'platform' => $i % 2 === 0 ? 'ios' : 'android',
                    ]);
                    $token->created_at = $ts;
                    $token->updated_at = $ts;
                    $token->save();

                    $call = new VideoCall([
                        'clinic_id' => $clinic->id,
                        'patient_id' => $patient->id,
                        'patient_name' => $patient->name,
                        'room_id' => "room-{$clinic->id}-{$i}",
                        'status' => 'ended',
                        'started_at' => $ts->copy()->subMinutes(10),
                        'ended_at' => $ts,
                    ]);
                    $call->created_at = $ts;
                    $call->updated_at = $ts;
                    $call->save();
                }
            });
        }

        $monitor = app(PlatformMonitorService::class);

        // Total = 90 across both DBs (previously limit(40) capped at 80 and broke page 5!)
        Paginator::currentPageResolver(static fn (): int => 5);
        $devicesPage5 = $monitor->devices();
        $this->assertSame(90, $devicesPage5['stats']['total']);
        $this->assertSame(90, $devicesPage5['recentTokens']->total());
        $this->assertCount(10, $devicesPage5['recentTokens']->items());

        $telehealthPage5 = $monitor->telehealth();
        $this->assertSame(90, $telehealthPage5['recentCalls']->total());
        $this->assertCount(10, $telehealthPage5['recentCalls']->items());
        $this->assertSame(900, $telehealthPage5['minutes']);
        $this->assertNotNull($telehealthPage5['recentCalls']->first()->clinic);
    }
}
