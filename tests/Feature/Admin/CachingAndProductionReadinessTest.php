<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Jobs\RefreshAdminDashboardTenantMetricsJob;
use App\Models\AdminRole;
use App\Models\AppVersion;
use App\Models\Clinic;
use App\Models\ClinicBilling;
use App\Models\ClinicFeature;
use App\Models\Feature;
use App\Models\MediaStorageEntry;
use App\Models\Package;
use App\Models\PlatformSetting;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Admin\DashboardService;
use App\Services\Storage\MediaStorageLedgerService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Modules\Auth\Services\Admin\SmsMonitorService;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Models\Role;
use Modules\Clinic\Services\AppVersionService;
use Modules\Clinic\Services\ClinicFeatureService;
use Modules\Clinic\Services\ClinicService;
use Modules\Clinic\Services\DoctorKycService;
use Modules\Clinic\Services\FeatureService;
use Modules\Clinic\Services\PackageService;
use Modules\Clinic\Services\SpecialtyService;
use Modules\ClinicVideo\Services\ContentModerationService;
use Modules\Notification\Jobs\RefreshPlatformBroadcastTokenCountsJob;
use Modules\Notification\Services\PlatformBroadcastService;
use Modules\Payment\Services\BillingService;
use Tests\TestCase;

class CachingAndProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Specialty $specialty;

    protected Feature $feature;

    protected Package $package;

    protected Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            LocaleSessionRedirect::class,
            LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);

        $this->specialty = Specialty::create([
            'name' => 'طب الأسنان',
            'is_active' => true,
        ]);

        $this->feature = Feature::firstOrCreate(
            ['key' => 'online-payments'],
            [
                'name' => 'الدفع الإلكتروني',
                'price' => 100.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ]
        );

        $this->package = Package::create([
            'name' => 'الباقة الأساسية',
            'price' => 300.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);
        $this->package->features()->attach($this->feature->id);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $this->specialty->id,
            'doctor_name' => 'د. أحمد علي',
            'doctor_phone' => '01012345678',
            'name' => 'عيادة الشفاء',
            'primary_color' => '#0284c7',
            'app_type' => 'workspace',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addDays(3)->toDateString(),
        ]);
    }

    private function assertOnlyPlainScalarsAndArrays(mixed $value, string $context): void
    {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $this->assertOnlyPlainScalarsAndArrays($v, "{$context}.{$k}");
            }

            return;
        }

        $this->assertFalse(
            is_object($value),
            "Expected plain scalar/array in cache at [{$context}], got object of class ".(is_object($value) ? get_class($value) : gettype($value))
        );
    }

    public function test_cached_catalogs_and_dashboard_store_only_plain_arrays_not_eloquent_models(): void
    {
        Cache::flush();

        $specialties = app(SpecialtyService::class)->getAllActive();
        $packages = app(PackageService::class)->getAllActive();
        $features = app(FeatureService::class)->getAllActive();
        $roles = app(\App\Services\Admin\SuperAdminManagementService::class)->getRolesDropdown();
        $clinics = app(ClinicService::class)->getDropdownOptions();
        $expiringSubs = app(BillingService::class)->getExpiringSubscriptions();
        $expiringContracts = app(ClinicService::class)->getExpiringContracts();
        $smsMetrics = app(SmsMonitorService::class)->metrics();
        $modListing = app(ContentModerationService::class)->listing('videos', 'all', null, null);
        $kycListing = app(DoctorKycService::class)->listing([]);
        $deviceMonitor = app(\App\Services\Admin\PlatformMonitorService::class)->devices();
        $telehealthMonitor = app(\App\Services\Admin\PlatformMonitorService::class)->telehealth();
        $dashboardStats = app(DashboardService::class)->getStats();

        AppVersion::create([
            'platform' => 'android',
            'app_type' => 'patient',
            'min_supported_version' => '1.0.0',
            'latest_version' => '1.5.0',
            'is_active' => true,
        ]);
        $versionEval = app(AppVersionService::class)->check('android', 'patient', '1.2.0');

        $this->assertNotEmpty($specialties);
        $this->assertNotEmpty($packages);
        $this->assertNotEmpty($features);
        $this->assertNotEmpty($roles);
        $this->assertNotEmpty($clinics);
        $this->assertNotEmpty($expiringSubs);
        $this->assertNotEmpty($expiringContracts);
        $this->assertArrayHasKey('totalOtps', $smsMetrics);
        $this->assertArrayHasKey('stats', $modListing);
        $this->assertArrayHasKey('pendingCount', $kycListing);
        $this->assertArrayHasKey('stats', $deviceMonitor);
        $this->assertArrayHasKey('monthlyByClinic', $telehealthMonitor);
        $this->assertArrayHasKey('clinics', $dashboardStats);
        $this->assertSame('1.5.0', $versionEval['latest_version']);

        $cacheKeysToInspect = [
            SpecialtyService::ACTIVE_CACHE_KEY,
            PackageService::ACTIVE_CACHE_KEY,
            FeatureService::ACTIVE_CACHE_KEY,
            \App\Services\Admin\SuperAdminManagementService::ROLES_DROPDOWN_CACHE_KEY,
            ClinicService::DROPDOWN_ALL_CACHE_KEY,
            BillingService::EXPIRING_SUBSCRIPTIONS_CACHE_KEY.':single',
            ClinicService::EXPIRING_CONTRACTS_CACHE_KEY,
            SmsMonitorService::METRICS_CACHE_KEY,
            ContentModerationService::STATS_CACHE_KEY.':single',
            DoctorKycService::STATS_CACHE_KEY.':single',
            \App\Services\Admin\PlatformMonitorService::DEVICE_STATS_CACHE_KEY.':single',
            \App\Services\Admin\PlatformMonitorService::TELEHEALTH_STATS_CACHE_KEY.':single',
            AppVersionService::ACTIVE_RULES_CACHE_KEY,
            'admin_dashboard_stats_v5',
        ];

        foreach ($cacheKeysToInspect as $key) {
            $this->assertTrue(Cache::has($key), "Expected cache key [{$key}] to be populated.");
            $this->assertOnlyPlainScalarsAndArrays(Cache::get($key), $key);
        }
    }

    public function test_controllers_use_cached_dropdowns_without_direct_catalog_queries(): void
    {
        // Warm caches first
        app(SpecialtyService::class)->getAllActive();
        app(PackageService::class)->getAllActive();
        app(FeatureService::class)->getAllActive();
        app(FeatureService::class)->getAllForDropdown();
        app(ClinicService::class)->getDropdownOptions();
        app(\App\Services\Admin\SuperAdminManagementService::class)->getRolesDropdown();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($this->admin, 'web')->get(route('admin.clinics.create'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.subscriptions.create'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.packages.create'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.admins.create'))->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $directCatalogSelects = array_filter($queries, static function (array $q): bool {
            $sql = strtolower($q['query']);

            return str_starts_with(trim($sql), 'select')
                && ! str_contains($sql, 'admin_model_has_roles')
                && (str_contains($sql, 'from "specialties"')
                    || str_contains($sql, 'from "packages"')
                    || str_contains($sql, 'from "features"')
                    || str_contains($sql, 'from "clinics"')
                    || str_contains($sql, 'from "admin_roles"'));
        });

        $this->assertSame([], array_values($directCatalogSelects), 'Create pages should read dropdowns from cache.');
    }

    public function test_feature_observer_package_sync_and_clinic_billing_observer_invalidate_caches(): void
    {
        $feature2 = Feature::create([
            'name' => 'ستوريز',
            'key' => 'clinic-stories',
            'price' => 40.00,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        // Warm caches
        app(FeatureService::class)->getAllActive();
        app(ClinicFeatureService::class)->getClinicFeaturesMatrix($this->clinic);
        app(ClinicFeatureService::class)->getClinicAppConfigPayload($this->clinic->id);

        $this->assertTrue(Cache::has(FeatureService::ACTIVE_CACHE_KEY));
        $this->assertTrue(Cache::has("clinic_{$this->clinic->id}_features_matrix"));

        // FeatureObserver clears catalog & clinic caches on update
        $feature2->update(['name' => 'القصص الطبية']);
        $this->assertFalse(Cache::has(FeatureService::ACTIVE_CACHE_KEY));
        $this->assertFalse(Cache::has("clinic_{$this->clinic->id}_features_matrix"));

        // PackageService::update() with only pivot sync() clears package & dashboard caches
        app(PackageService::class)->getAllActive();
        Cache::put('admin_dashboard_stats_v5', ['dummy' => true], 300);
        Cache::put('admin_dashboard_tenant_metrics_v1', ['dummy' => true], 300);

        app(PackageService::class)->update($this->package, [
            'name' => $this->package->name,
            'price' => $this->package->price,
            'billing_cycle' => $this->package->billing_cycle,
            'is_active' => $this->package->is_active,
            'features' => [$this->feature->id, $feature2->id],
        ]);

        $this->assertFalse(Cache::has(PackageService::ACTIVE_CACHE_KEY));
        $this->assertFalse(Cache::has('admin_dashboard_stats_v5'));
        $this->assertFalse(Cache::has('admin_dashboard_tenant_metrics_v1'));

        // ClinicBillingObserver clears TENANT_METRICS_CACHE_KEY & expiring subscriptions cache
        Cache::put('admin_dashboard_tenant_metrics_v1', ['stale' => true], 300);
        app(BillingService::class)->getExpiringSubscriptions();
        $this->assertTrue(Cache::has(BillingService::EXPIRING_SUBSCRIPTIONS_CACHE_KEY.':single'));

        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 300.00,
            'net_amount' => 300.00,
            'gross_amount' => 300.00,
            'billing_cycle' => 'monthly',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonths(2)->toDateString(),
            'payment_status' => 'paid',
        ]);

        $this->assertFalse(Cache::has('admin_dashboard_tenant_metrics_v1'));
        $this->assertFalse(Cache::has(BillingService::EXPIRING_SUBSCRIPTIONS_CACHE_KEY.':single'));
    }

    public function test_dashboard_and_broadcast_stampede_guard_and_pending_snapshot_is_not_cached(): void
    {
        Queue::fake();
        Cache::flush();

        $dashboard = new class extends DashboardService
        {
            protected function usesMultiDatabaseTenancy(): bool
            {
                return true;
            }
        };

        // Calling getStats(true) twice while queue is pending dispatches ONLY ONE refresh job
        // and does NOT cache the transient 'pending' snapshot in admin_dashboard_stats_v5.
        $first = $dashboard->getStats(true);
        $second = $dashboard->getStats(false);

        $this->assertSame('pending', $first['snapshot_meta']['status']);
        $this->assertSame('pending', $second['snapshot_meta']['status']);
        $this->assertFalse(Cache::has('admin_dashboard_stats_v5'));
        Queue::assertPushed(RefreshAdminDashboardTenantMetricsJob::class, 1);

        // Broadcast stampede guard dispatches RefreshPlatformBroadcastTokenCountsJob only once
        $broadcast = new class(app(\Modules\Notification\Services\PushNotificationService::class)) extends PlatformBroadcastService {};
        $realTm = app(TenantManager::class);
        $mockTm = $this->createMock(TenantManager::class);
        $mockTm->method('isMultiDatabaseEnabled')->willReturn(true);
        $this->app->instance(TenantManager::class, $mockTm);

        $broadcast->listingData([]);
        $broadcast->createData();
        Queue::assertPushed(RefreshPlatformBroadcastTokenCountsJob::class, 1);

        $this->app->instance(TenantManager::class, $realTm);
    }

    public function test_media_storage_ledger_caches_used_bytes_across_uploads_below_threshold(): void
    {
        Cache::flush();
        PlatformSetting::set('media_quota_limit_gb', '10');
        PlatformSetting::set('media_quota_alert_percent', '80');

        $ledger = app(MediaStorageLedgerService::class);
        $ledger->recordUpload('clinic_photo', 'public', 'logos/a.webp', 1024, 2048, $this->clinic->id, 'image/webp');

        $this->assertSame(1024, $ledger->getCachedUsedBytes());
        $this->assertTrue(Cache::has(MediaStorageLedgerService::USED_BYTES_CACHE_KEY));

        // Second upload updates cached bytes in-place without running SUM() again
        DB::flushQueryLog();
        DB::enableQueryLog();
        $ledger->recordUpload('clinic_photo', 'public', 'logos/b.webp', 2048, 4096, $this->clinic->id, 'image/webp');
        $this->assertSame(3072, $ledger->getCachedUsedBytes());
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $sumQueries = array_filter($queries, static fn (array $q): bool => str_contains(strtolower($q['query']), 'sum('));
        $this->assertSame([], array_values($sumQueries));

        // Purge subtracts purged file bytes accurately
        $ledger->markPurged('public', 'logos/a.webp');
        $this->assertSame(2048, $ledger->getCachedUsedBytes());
    }

    public function test_production_config_cache_route_cache_and_asset_headers_are_clean(): void
    {
        // config/cache.php must not reference config() before tenancy.php loads
        $cacheConfigSource = (string) file_get_contents(config_path('cache.php'));
        $this->assertStringNotContainsString("config('tenancy.", $cacheConfigSource);
        $this->assertStringContainsString("env('TENANCY_CENTRAL_CONNECTION', 'central')", $cacheConfigSource);

        // config:cache & route:cache must succeed in a clean CLI process without closure or bootstrap errors
        try {
            $configProc = \Illuminate\Support\Facades\Process::path(base_path())->run([PHP_BINARY, 'artisan', 'config:cache']);
            $routeProc = \Illuminate\Support\Facades\Process::path(base_path())->run([PHP_BINARY, 'artisan', 'route:cache']);
            $this->assertTrue($configProc->successful(), 'php artisan config:cache failed: '.$configProc->errorOutput().$configProc->output());
            $this->assertTrue($routeProc->successful(), 'php artisan route:cache failed: '.$routeProc->errorOutput().$routeProc->output());
        } finally {
            \Illuminate\Support\Facades\Process::path(base_path())->run([PHP_BINARY, 'artisan', 'optimize:clear']);
        }

        // Converted routes work identically
        $this->getJson('/api/health')->assertOk()->assertJsonPath('status', 'healthy');
        $this->get('/mobile/login')->assertOk();
        $this->get('/mobile/patient-login')->assertRedirect(route('mobile.login', ['role' => 'patient']));
        $this->get('/mobile/doctor-login')->assertRedirect(route('mobile.login', ['role' => 'doctor']));
        $this->get('/mobile/services')->assertOk();
        $this->get('/dlinic')->assertRedirect(route('mobile.onboarding'));

        // Assets & HTTP cache headers
        $customCss = (string) file_get_contents(public_path('admin/css/custom.css'));
        $this->assertStringNotContainsString('@import url(\'https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined', $customCss);

        foreach ([
            resource_path('views/layouts/admin/app.blade.php'),
            resource_path('views/admin/auth/login.blade.php'),
            resource_path('views/admin/auth/two_factor_challenge.blade.php'),
        ] as $viewFile) {
            $viewSource = (string) file_get_contents($viewFile);
            $this->assertStringNotContainsString('time()', $viewSource, "Found time() cache-buster in {$viewFile}");
            $this->assertStringContainsString('filemtime(', $viewSource, "Expected filemtime() in {$viewFile}");
        }

        $htaccess = (string) file_get_contents(public_path('.htaccess'));
        $this->assertStringContainsString('mod_deflate', $htaccess);
        $this->assertStringContainsString('mod_expires', $htaccess);
        $this->assertStringContainsString('immutable', $htaccess);
        $this->assertStringContainsString('/build/assets/', $htaccess);
    }

    public function test_tenant_distinct_databases_and_app_version_caches_invalidate_on_mutations(): void
    {
        Cache::flush();

        config(['tenancy.simulate_multi_database_in_tests' => true, 'tenancy.multi_database' => true, 'tenancy.default_tenant_database' => 'dlinic_app']);

        $tm = app(TenantManager::class);
        $dbs = $tm->getDistinctDatabases();
        $this->assertSame(['dlinic_app'], $dbs);
        $this->assertTrue(Cache::has(TenantManager::DISTINCT_DATABASES_CACHE_KEY.':dlinic_app'));

        $wlClinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $this->specialty->id,
            'doctor_name' => 'د. مستقل',
            'doctor_phone' => '01099998888',
            'name' => 'عيادة مستقلة',
            'primary_color' => '#0284c7',
            'app_type' => 'white_label',
            'database_name' => 'dlinic_clinic_wl_test',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
        ]);

        // ClinicObserver invalidated distinct databases cache
        $this->assertFalse(Cache::has(TenantManager::DISTINCT_DATABASES_CACHE_KEY.':dlinic_app'));
        $dbsAfterCreate = $tm->getDistinctDatabases();
        $this->assertContains('dlinic_clinic_wl_test', $dbsAfterCreate);

        $wlClinic->delete();
        $this->assertFalse(Cache::has(TenantManager::DISTINCT_DATABASES_CACHE_KEY.':dlinic_app'));

        config(['tenancy.simulate_multi_database_in_tests' => false, 'tenancy.multi_database' => false]);

        // AppVersionService::check() caches and invalidates on update/toggle/delete
        $appVersionService = app(AppVersionService::class);
        $rule = $appVersionService->store([
            'platform' => 'android',
            'app_type' => 'patient',
            'min_supported_version' => '1.0.0',
            'latest_version' => '2.0.0',
            'is_force_update' => false,
            'is_active' => true,
        ]);

        $check1 = $appVersionService->check('android', 'patient', '1.5.0');
        $this->assertSame('2.0.0', $check1['latest_version']);
        $this->assertTrue(Cache::has(AppVersionService::ACTIVE_RULES_CACHE_KEY));

        $appVersionService->update($rule, [
            'platform' => 'android',
            'app_type' => 'patient',
            'min_supported_version' => '1.0.0',
            'latest_version' => '2.1.0',
            'is_force_update' => true,
            'is_active' => true,
        ]);
        $this->assertFalse(Cache::has(AppVersionService::ACTIVE_RULES_CACHE_KEY));

        $check2 = $appVersionService->check('android', 'patient', '1.5.0');
        $this->assertSame('2.1.0', $check2['latest_version']);
        $this->assertTrue($check2['force_update']);

        // Converted mobile shortcut redirects & doctor-profile work cleanly
        $this->get('/mobile/doctor-profile')->assertOk();
        $this->get('/mobile/waitlist')->assertRedirect(route('mobile.booking.waitlist'));
        $this->get('/mobile/reports')->assertRedirect(route('mobile.profile.lab-reports'));
        $this->get('/mobile/nutrition')->assertRedirect(route('mobile.profile.diet-instructions'));
        $this->get('/mobile/branches')->assertRedirect(route('mobile.doctor-profile'));
    }
}
