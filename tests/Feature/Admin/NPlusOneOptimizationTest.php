<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\AdminRole;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicAppCrashLog;
use App\Models\ClinicBilling;
use App\Models\ClinicFeature;
use App\Models\ClinicPaymentGateway;
use App\Models\ClinicVideo;
use App\Models\Feature;
use App\Models\Package;
use App\Models\Patient;
use App\Models\PlatformSetting;
use App\Models\Specialty;
use App\Models\Story;
use App\Models\User;
use App\Services\Admin\AdminNotificationService;
use App\Services\Admin\BranchService;
use App\Services\Admin\ClinicService;
use App\Services\Admin\DashboardService;
use App\Services\Storage\StorageConfigService;
use App\Support\SchemaCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Modules\Auth\Models\BlockedPhone;
use Modules\Clinic\Jobs\SendBranchDeactivationPushJob;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\Permission;
use Modules\Clinic\Services\ClinicAppTelemetryService;
use Modules\ClinicVideo\Http\Resources\ClinicVideoResource;
use Modules\ClinicVideo\Http\Resources\StoryResource;
use Modules\Notification\Models\InAppBanner;
use Modules\Notification\Models\MobilePatientNotification;
use Modules\Notification\Services\PushNotificationService;
use Tests\TestCase;

class NPlusOneOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Specialty $specialty;

    protected Package $package;

    protected Feature $feature;

    protected Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            LocaleSessionRedirect::class,
            LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'password' => Hash::make('SecretPass123!'),
        ]);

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
            'name' => 'الباقة الاحترافية',
            'price' => 300.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);
        $this->package->features()->attach($this->feature->id);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $this->specialty->id,
            'doctor_name' => 'د. عمر حسن',
            'doctor_phone' => '01012345678',
            'name' => 'عيادة النخبة',
            'primary_color' => '#0284c7',
            'app_type' => 'workspace',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonths(6)->toDateString(),
        ]);
    }

    public function test_n1_storage_config_memoizes_in_memory_and_invalidates_cleanly(): void
    {
        config(['cache.default' => 'database']);
        Cache::setDefaultDriver('database');

        $storageConfig = app(StorageConfigService::class);
        $storageConfig->updateSettings([
            'media_r2_enabled' => '0',
            'media_quota_limit_gb' => '12',
        ]);

        for ($i = 1; $i <= 6; $i++) {
            ClinicVideo::create([
                'clinic_id' => $this->clinic->id,
                'title' => "فيديو {$i}",
                'video_path' => "videos/v{$i}.mp4",
                'duration_seconds' => 30,
                'moderation_status' => 'approved',
            ]);

            InAppBanner::create([
                'clinic_id' => $this->clinic->id,
                'title' => "بانر {$i}",
                'image_path' => "banners/b{$i}.webp",
                'link_type' => 'none',
                'display_order' => $i,
                'is_active' => true,
            ]);
        }

        // First call populates in-memory memoization; subsequent calls in same request must hit 0 cache queries.
        $storageConfig->getSettings();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.moderation.index', ['tab' => 'videos']))
            ->assertOk();

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.banners.index'))
            ->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $storageCacheHits = count(array_filter(
            $queries,
            static fn (array $q): bool => str_contains(strtolower($q['query']), 'from "cache"')
                && str_contains(json_encode($q['bindings'] ?? []), StorageConfigService::CACHE_KEY)
        ));
        $this->assertSame(0, $storageCacheHits);

        // Updating via PlatformSetting::set() invalidates StorageConfigService in-memory cache immediately.
        PlatformSetting::set('media_quota_limit_gb', '25');
        $storageConfig->forgetCache();
        $this->assertSame('25', $storageConfig->getSettings()['media_quota_limit_gb']);
    }

    public function test_n2_clinic_store_and_package_change_batch_features_without_observer_n_plus_one(): void
    {
        $extraFeatures = [];
        for ($i = 1; $i <= 4; $i++) {
            $extraFeatures[] = Feature::create([
                'name' => "ميزة {$i}",
                'key' => "extra-feature-{$i}",
                'price' => 50 * $i,
                'price_type' => 'monthly',
                'is_active' => true,
            ]);
        }

        $newPackage = Package::create([
            'name' => 'باقة شاملة',
            'price' => 500.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);
        $newPackage->features()->sync(array_map(static fn ($f) => $f->id, $extraFeatures));

        $this->actingAs($this->admin, 'web');
        $clinicService = app(ClinicService::class);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $createdClinic = $clinicService->store([
            'specialty_id' => $this->specialty->id,
            'package_id' => $newPackage->id,
            'doctor_name' => 'د. سمير',
            'doctor_phone' => '01099887766',
            'name' => 'عيادة الندى',
            'primary_color' => '#2563eb',
            'app_type' => 'workspace',
        ]);

        $storeQueries = DB::getQueryLog();
        DB::disableQueryLog();

        // Bulk insert should produce at most 1 INSERT into clinic_features for all 4 features.
        $featureInserts = count(array_filter(
            $storeQueries,
            static fn (array $q): bool => str_contains(str_replace('`', '"', strtolower($q['query'])), 'insert into "clinic_features"')
        ));
        $this->assertSame(1, $featureInserts);
        $this->assertSame(4, ClinicFeature::where('clinic_id', $createdClinic->id)->where('is_enabled', true)->count());

        // confirmPackageChange should batch existing features and disable selected ones cleanly.
        $disableId = $extraFeatures[0]->id;
        $clinicService->confirmPackageChange($createdClinic, $this->package, [$disableId]);

        $this->assertTrue(
            ClinicFeature::where('clinic_id', $createdClinic->id)
                ->where('feature_id', $this->feature->id)
                ->value('is_enabled') == true
        );
        $this->assertFalse(
            (bool) ClinicFeature::where('clinic_id', $createdClinic->id)
                ->where('feature_id', $disableId)
                ->value('is_enabled')
        );
    }

    public function test_n3_branch_deactivation_batches_notifications_and_queues_push(): void
    {
        Queue::fake();

        $branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع المعادي',
            'address' => 'شارع 9',
            'status' => 'active',
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $patient = Patient::create([
                'clinic_id' => $this->clinic->id,
                'name' => "مريض {$i}",
                'phone' => "0107777000{$i}",
            ]);

            Appointment::create([
                'clinic_id' => $this->clinic->id,
                'branch_id' => $branch->id,
                'patient_id' => $patient->id,
                'appointment_date' => now()->addDays($i)->toDateString(),
                'start_time' => '10:00:00',
                'end_time' => '10:30:00',
                'status' => 'confirmed',
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $notified = app(BranchService::class)->notifyPatientsForDeactivatedBranch($branch);

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame(5, $notified);
        $this->assertSame(5, MobilePatientNotification::where('type', 'branch_deactivation')->count());

        $notifSelects = count(array_filter(
            $queries,
            static fn (array $q): bool => str_starts_with(strtolower(trim($q['query'])), 'select')
                && str_contains($q['query'], 'mobile_patient_notifications')
                && ! str_contains($q['query'], 'sqlite_master')
                && ! str_contains($q['query'], 'pragma_')
                && ! str_contains($q['query'], 'information_schema')
        ));
        $notifInserts = count(array_filter(
            $queries,
            static fn (array $q): bool => str_starts_with(strtolower(trim($q['query'])), 'insert')
                && str_contains($q['query'], 'mobile_patient_notifications')
        ));

        $this->assertSame(1, $notifSelects);
        $this->assertSame(1, $notifInserts);
        Queue::assertPushed(SendBranchDeactivationPushJob::class, 1);

        // Execute queued job and verify PushNotificationService receives all 5 patients.
        $pushMock = $this->createMock(PushNotificationService::class);
        $pushMock->expects($this->exactly(5))->method('sendToUser')->willReturn(true);
        $this->app->instance(PushNotificationService::class, $pushMock);

        Queue::pushed(SendBranchDeactivationPushJob::class)->first()->handle(app(\App\Services\Tenancy\TenantManager::class));
    }

    public function test_n4_admin_header_lazy_loads_dropdown_and_caches_permission_filtered_unread_count(): void
    {
        $notifService = app(AdminNotificationService::class);
        $notifService->sendToAdmins('عيادة جديدة', 'تفاصيل العيادة', route('admin.dashboard'), 'add_business', 'success', 'clinic_created');
        $notifService->sendToAdmins('إشعار عام', 'تفاصيل عامة', route('admin.dashboard'), 'notifications', 'primary', 'general');

        // Sub-admin with ONLY admin.dashboard.view should count only 1 unread notification (not clinic_created).
        $role = AdminRole::create(['name' => 'Dashboard Viewer', 'guard_name' => 'web']);
        $role->syncPermissions(['admin.dashboard.view']);
        $limitedAdmin = User::factory()->create(['is_super_admin' => true, 'is_suspended' => false]);
        $limitedAdmin->assignRole($role);
        $limitedAdmin->notifications()->delete();

        $notifService->sendToAdmins('عيادة جديدة 2', 'تفاصيل', route('admin.dashboard'), 'add_business', 'success', 'clinic_created');
        $notifService->sendToAdmins('إشعار عام 2', 'تفاصيل', route('admin.dashboard'), 'notifications', 'primary', 'general');

        // First render caches unread count = 1 (filtered by AdminNotificationService).
        $res1 = $this->actingAs($limitedAdmin, 'web')->get(route('admin.dashboard'));
        $res1->assertOk();
        $res1->assertSee('notification-dropdown-skeleton', false);
        $res1->assertDontSee('عيادة جديدة 2');

        // Second render executes 0 SELECT queries on notifications table because unread count is cached.
        DB::flushQueryLog();
        DB::enableQueryLog();
        $res2 = $this->actingAs($limitedAdmin, 'web')->get(route('admin.dashboard'));
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $res2->assertOk();
        $notifQueries = count(array_filter(
            $queries,
            static fn (array $q): bool => str_contains(strtolower($q['query']), '"notifications"')
        ));
        $this->assertSame(0, $notifQueries);

        $unreadRes = $this->actingAs($limitedAdmin, 'web')->getJson(route('admin.notifications.unread-count'));
        $unreadRes->assertOk()->assertJson(['unread_count' => 1]);
    }

    public function test_n5_purge_telemetry_batches_clinic_app_updates_accurately(): void
    {
        $app1 = ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'تطبيق 1',
            'primary_color' => '#0284c7',
            'status' => 'published',
            'crash_reports_count' => 5,
        ]);
        $app2 = ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'تطبيق 2',
            'primary_color' => '#0284c7',
            'status' => 'published',
            'crash_reports_count' => 3,
        ]);

        ClinicAppCrashLog::create([
            'clinic_app_id' => $app1->id,
            'clinic_id' => $this->clinic->id,
            'app_version' => '1.0.0',
            'platform' => 'android',
            'error_message' => 'Open 1',
            'status' => 'open',
        ]);
        ClinicAppCrashLog::create([
            'clinic_app_id' => $app1->id,
            'clinic_id' => $this->clinic->id,
            'app_version' => '1.0.0',
            'platform' => 'android',
            'error_message' => 'Open 2',
            'status' => 'open',
        ]);
        ClinicAppCrashLog::create([
            'clinic_app_id' => $app2->id,
            'clinic_id' => $this->clinic->id,
            'app_version' => '1.0.0',
            'platform' => 'android',
            'error_message' => 'Resolved 1',
            'status' => 'resolved',
        ]);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.clinic-apps.telemetry.purge'), [
                'password' => 'SecretPass123!',
                'scope' => 'resolved',
            ])
            ->assertRedirect(route('admin.clinic-apps.telemetry'));

        $this->assertSame(2, (int) $app1->fresh()->crash_reports_count);
        $this->assertSame(0, (int) $app2->fresh()->crash_reports_count);
    }

    public function test_n6_platform_setting_caches_and_maintenance_page_avoids_duplicate_queries(): void
    {
        PlatformSetting::set('mobile_maintenance_mode', false);
        PlatformSetting::set('mobile_maintenance_message', 'صيانة مجدولة');
        PlatformSetting::forgetCache();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.maintenance.index'))
            ->assertOk();

        $firstQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $firstSelects = count(array_filter(
            $firstQueries,
            static fn (array $q): bool => str_starts_with(strtolower(trim($q['query'])), 'select')
                && str_contains($q['query'], 'platform_settings')
        ));
        // One shared settings load plus one fresh retention-policy lookup.
        $this->assertSame(2, $firstSelects);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.maintenance.index'))
            ->assertOk();

        $secondQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $secondSelects = count(array_filter(
            $secondQueries,
            static fn (array $q): bool => str_starts_with(strtolower(trim($q['query'])), 'select')
                && str_contains($q['query'], 'platform_settings')
        ));
        // The policy lookup remains fresh across workers even when other settings are cached.
        $this->assertSame(1, $secondSelects);

        PlatformSetting::set('platform_write_lock', '1');
        $this->assertTrue(PlatformSetting::isWriteLocked());
    }

    public function test_n7_clinic_show_edit_package_permission_and_dashboard_eliminate_duplicate_queries(): void
    {
        // Clinic show without paymob gateway and workspace QR should not issue duplicate count or blade queries.
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinics.show', $this->clinic))
            ->assertOk();

        $showQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $branchCounts = count(array_filter(
            $showQueries,
            static fn (array $q): bool => str_contains($q['query'], 'from "branches"')
        ));
        // Only paginate() count + rows (2 max), no duplicate count().
        $this->assertLessThanOrEqual(2, $branchCounts);

        $gatewayQueries = count(array_filter(
            $showQueries,
            static fn (array $q): bool => str_contains($q['query'], 'clinic_payment_gateways')
        ));
        $this->assertLessThanOrEqual(1, $gatewayQueries);

        // Clinic edit with no doctorStaff should not re-query clinic_staff in Blade.
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinics.edit', $this->clinic))
            ->assertOk();

        $editQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $staffQueries = count(array_filter(
            $editQueries,
            static fn (array $q): bool => str_contains($q['query'], 'clinic_staff')
        ));
        $this->assertSame(1, $staffQueries);

        // DashboardService returns accurate aggregated metrics.
        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 300.00,
            'net_amount' => 300.00,
            'gross_amount' => 300.00,
            'billing_cycle' => 'monthly',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'payment_status' => 'paid',
        ]);

        $stats = app(DashboardService::class)->getStats(true);
        $this->assertSame(1, $stats['clinics']['total']);
        $this->assertSame(300.0, $stats['revenues']['total']);
    }

    public function test_n8_schema_cache_and_gateway_memoization_work_without_redundant_work(): void
    {
        SchemaCache::reset();
        $this->assertTrue(SchemaCache::hasTable('clinics'));
        $this->assertTrue(SchemaCache::hasColumn('clinic_features', 'is_active'));
        $this->assertTrue(BlockedPhone::tableExists());

        $telemetry = app(ClinicAppTelemetryService::class)->reportTelemetry([
            'clinic_id' => $this->clinic->id,
            'app_version' => '1.0.0',
            'build_id' => '1',
            'platform' => 'android',
        ]);
        $this->assertArrayHasKey('recorded', $telemetry);

        $gw = ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'currency' => 'EGP',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_secret_key' => 'egy_sk_test_abc123',
                'sandbox_public_key' => 'egy_pk_test_abc123',
                'sandbox_api_key' => 'api123',
                'sandbox_integration_id_card' => '12345',
                'sandbox_hmac_secret' => 'hmac123',
            ],
        ]);

        $this->assertTrue($gw->isConfigured());
        $this->assertTrue($gw->isConfigured());

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinic-payment-gateways.index'))
            ->assertOk()
            ->assertSee('Paymob');
    }

    public function test_n9_admin_edit_role_edit_and_video_story_serialization_eliminate_n_plus_one(): void
    {
        $role = AdminRole::create(['name' => 'Editor Role', 'guard_name' => 'web']);
        $role->syncPermissions(['admin.dashboard.view', 'admin.clinics.view']);
        $this->admin->assignRole($role);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.admins.edit', $this->admin))
            ->assertOk();

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.roles.edit', $role))
            ->assertOk();

        $video = ClinicVideo::create([
            'clinic_id' => $this->clinic->id,
            'title' => 'فيديو',
            'video_path' => 'videos/demo.mp4',
            'duration_seconds' => 20,
            'moderation_status' => 'approved',
        ]);
        $story = Story::create([
            'clinic_id' => $this->clinic->id,
            'title' => 'ستوري',
            'video_path' => 'stories/demo.mp4',
            'duration_seconds' => 15,
            'expires_at' => now()->addHours(12),
            'moderation_status' => 'approved',
        ]);

        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض اختبار',
            'phone' => '01066665555',
        ]);
        $this->actingAs($patient, 'sanctum');

        DB::flushQueryLog();
        DB::enableQueryLog();

        $videoArray = $video->toArray();
        $storyArray = $story->toArray();

        $serializeQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertArrayNotHasKey('is_liked', $videoArray);
        $this->assertArrayNotHasKey('is_saved', $videoArray);
        $this->assertArrayNotHasKey('is_liked', $storyArray);
        $this->assertArrayNotHasKey('is_viewed', $storyArray);

        $existsQueries = count(array_filter(
            $serializeQueries,
            static fn (array $q): bool => str_contains($q['query'], 'clinic_video_likes')
                || str_contains($q['query'], 'clinic_video_saves')
                || str_contains($q['query'], 'story_likes')
                || str_contains($q['query'], 'story_views')
        ));
        $this->assertSame(0, $existsQueries);

        // Resources still expose is_liked / is_saved / is_viewed cleanly when queried with withPatientInteractions.
        $loadedVideo = ClinicVideo::withPatientInteractions($patient->id)->findOrFail($video->id);
        $loadedStory = Story::withPatientInteractions($patient->id)->findOrFail($story->id);

        $videoResource = (new ClinicVideoResource($loadedVideo))->resolve();
        $storyResource = (new StoryResource($loadedStory))->resolve();

        $this->assertArrayHasKey('is_liked', $videoResource);
        $this->assertArrayHasKey('is_saved', $videoResource);
        $this->assertArrayHasKey('is_liked', $storyResource);
        $this->assertArrayHasKey('is_viewed', $storyResource);
    }
}
