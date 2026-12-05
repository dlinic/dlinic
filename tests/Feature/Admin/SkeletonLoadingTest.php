<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Jobs\RefreshAdminDashboardTenantMetricsJob;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Package;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Admin\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Modules\Clinic\Models\Branch;
use Tests\TestCase;

class SkeletonLoadingTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Specialty $specialty;

    protected Package $package;

    protected Clinic $clinic;

    protected Branch $branch;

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

        $feature = Feature::firstOrCreate(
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
        $this->package->features()->attach($feature->id);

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

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'address' => 'القاهرة',
            'phone' => '01099998888',
            'status' => 'active',
        ]);
    }

    public function test_custom_css_defines_shared_skeleton_and_shimmer_classes(): void
    {
        $css = file_get_contents(public_path('admin/css/custom.css'));

        $this->assertNotFalse($css);
        $this->assertStringContainsString('@keyframes shimmer', $css);
        $this->assertStringContainsString('.skeleton', $css);
        $this->assertStringContainsString('.admin-skeleton-card', $css);
        $this->assertStringContainsString('.admin-table-skeleton-row', $css);
        $this->assertStringContainsString('.chart-skeleton-overlay', $css);
        $this->assertStringContainsString('.donut-skeleton-overlay', $css);
        $this->assertStringContainsString('.kyc-doc-image-frame', $css);
        $this->assertStringContainsString('.is-skeleton-hidden', $css);
    }

    public function test_dashboard_renders_chart_skeletons_and_hidden_kpi_table_skeletons_when_complete(): void
    {
        Cache::forget('admin_dashboard_stats_v5');

        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('id="mainAnalyticsChartSkeleton"', false);
        $response->assertSee('id="appStatusChartSkeleton"', false);
        $response->assertSee('id="dashboardRefreshBtn"', false);
        $response->assertSee('window.AdminSkeleton', false);
        $response->assertSee('admin-skeleton-card is-skeleton-hidden', false);
        $response->assertSee('id="notification-dropdown-skeleton"', false);
    }

    public function test_dashboard_pending_snapshot_shows_kpi_and_table_skeletons_and_polls_json_safely(): void
    {
        Queue::fake();
        Cache::forget('admin_dashboard_stats_v5');
        Cache::forget('admin_dashboard_tenant_metrics_v1');
        Cache::forget('admin_dashboard_tenant_metrics_v1:refreshing');

        $pendingStats = app(DashboardService::class)->getStats(false);
        $pendingStats['snapshot_meta']['status'] = 'pending';
        $pendingStats['snapshot_meta']['is_available'] = false;

        $mockService = $this->mock(DashboardService::class);
        $mockService->shouldReceive('getStats')
            ->with(false)
            ->andReturn($pendingStats);

        $pageResponse = $this->actingAs($this->admin, 'web')
            ->get(route('admin.dashboard'));

        $pageResponse->assertOk();
        $pageResponse->assertSee('kpi-card primary is-skeleton-hidden', false);
        $pageResponse->assertSee('data-skeleton-persist="true"', false);
        $pageResponse->assertSee('admin-table-skeleton" data-skeleton-persist="true"', false);
        $pageResponse->assertSee('var isSnapshotPending = true;', false);

        $pollResponse = $this->actingAs($this->admin, 'web')
            ->getJson(route('admin.dashboard', ['poll' => 1]));

        $pollResponse->assertOk()
            ->assertJson([
                'status' => 'pending',
                'is_available' => false,
            ]);

        Queue::assertNothingPushed();
    }

    public function test_dashboard_unavailable_snapshot_does_not_show_pending_skeleton_forever(): void
    {
        Cache::forget('admin_dashboard_stats_v5');
        $stats = app(DashboardService::class)->getStats(false);
        $stats['snapshot_meta']['status'] = 'unavailable';
        $stats['snapshot_meta']['is_available'] = false;

        $mockService = $this->mock(DashboardService::class);
        $mockService->shouldReceive('getStats')
            ->with(false)
            ->andReturn($stats);

        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('غير متاح');
        $response->assertSee('var isSnapshotPending = false;', false);
        $response->assertDontSee('kpi-card primary is-skeleton-hidden', false);
    }

    public function test_ajax_modals_and_forms_and_kyc_render_required_skeletons(): void
    {
        $clinicsRes = $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinics.index'));
        $clinicsRes->assertOk();
        $clinicsRes->assertSee('admin-package-preview-skeleton', false);
        $clinicsRes->assertDontSee('fa-spinner fa-spin fa-2x text-warning', false);

        $subCreateRes = $this->actingAs($this->admin, 'web')
            ->get(route('admin.subscriptions.create'));
        $subCreateRes->assertOk();
        $subCreateRes->assertSee('id="priceBreakdownSkeleton"', false);
        $subCreateRes->assertSee('admin-price-breakdown-skeleton', false);

        $storageRes = $this->actingAs($this->admin, 'web')
            ->get(route('admin.storage.index'));
        $storageRes->assertOk();
        $storageRes->assertSee('id="r2TestSkeleton"', false);
        $storageRes->assertSee('admin-skeleton-card--compact', false);

        $doctorRole = \App\Models\Role::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'name' => 'طبيب'],
            ['is_default' => true]
        );

        $doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. أحمد فحص',
            'phone' => '01055556666',
            'staff_type' => 'doctor',
            'password' => Hash::make('Password123!'),
            'kyc_status' => 'pending',
            'syndicate_card_path' => 'kyc/syndicate.jpg',
            'medical_license_path' => 'kyc/license.jpg',
            'facility_license_path' => 'kyc/facility.jpg',
        ]);

        $kycShowRes = $this->actingAs($this->admin, 'web')
            ->get(route('admin.doctor-kyc.show', ['doctor' => $doctor->id, 'clinic_id' => $this->clinic->id]));
        $kycShowRes->assertOk();
        $this->assertSame(3, substr_count($kycShowRes->getContent(), 'kyc-doc-image-frame'));
        $this->assertSame(3, substr_count($kycShowRes->getContent(), 'class="kyc-doc-skeleton skeleton"'));
    }

    public function test_authorized_dashboard_renders_kpi_skeletons_and_safe_poll_response(): void
    {
        $role = \App\Models\AdminRole::create([
            'name' => 'clinics_viewer',
            'guard_name' => 'web',
        ]);
        \Spatie\Permission\Models\Permission::findOrCreate('admin.dashboard.view', 'web');
        \Spatie\Permission\Models\Permission::findOrCreate('admin.clinics.view', 'web');
        $role->givePermissionTo(['admin.dashboard.view', 'admin.clinics.view']);

        $operator = User::factory()->create([
            'is_super_admin' => true,
            'is_suspended' => false,
            'password' => Hash::make('SecretPass123!'),
        ]);
        $operator->assignRole($role);

        $res = $this->actingAs($operator, 'web')->get(route('admin.dashboard'));
        $res->assertOk();
        $res->assertSee('admin-skeleton-card', false);

        $poll = $this->actingAs($operator, 'web')->getJson(route('admin.dashboard', ['poll' => 1]));
        $poll->assertOk()->assertJson(['status' => 'complete', 'is_available' => true]);
    }

    public function test_all_admin_table_and_kpi_pages_render_skeleton_components(): void
    {
        ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'Elite Clinic App',
            'android_package_name' => 'com.dlinic.elite',
            'ios_bundle_id' => 'com.dlinic.elite',
            'primary_color' => '#0284c7',
            'version' => '1.0.0',
            'build_number' => 1,
            'status' => 'draft',
        ]);

        $tableRoutes = [
            route('admin.clinics.index'),
            route('admin.clinics.show', $this->clinic),
            route('admin.branches.index'),
            route('admin.branches.show', ['branch' => $this->branch, 'clinic_id' => $this->clinic->id]),
            route('admin.subscriptions.index'),
            route('admin.patient-payments.index'),
            route('admin.clinic-apps.index'),
            route('admin.clinic-apps.telemetry'),
            route('admin.clinic-features.index'),
            route('admin.clinic-payment-gateways.index'),
            route('admin.doctor-kyc.index'),
            route('admin.platform-broadcasts.index'),
            route('admin.push-templates.index'),
            route('admin.account-deletion-requests.index'),
            route('admin.platform-monitor.devices'),
            route('admin.platform-monitor.modes'),
            route('admin.platform-monitor.telehealth'),
            route('admin.sms-monitor.index'),
            route('admin.app-versions.index'),
            route('admin.banners.index'),
            route('admin.moderation.index', ['tab' => 'videos']),
            route('admin.moderation.index', ['tab' => 'stories']),
            route('admin.moderation.index', ['tab' => 'qa']),
            route('admin.mobile-sessions.index'),
            route('admin.admins.index'),
            route('admin.roles.index'),
            route('admin.permissions.index'),
            route('admin.packages.index'),
            route('admin.features.index'),
            route('admin.specialties.index'),
            route('admin.sessions.index'),
        ];

        foreach ($tableRoutes as $url) {
            $res = $this->actingAs($this->admin, 'web')->get($url);
            $res->assertOk();
            $res->assertSee('admin-table-skeleton', false);
        }

        $kpiRoutes = [
            route('admin.dashboard'),
            route('admin.branches.show', ['branch' => $this->branch, 'clinic_id' => $this->clinic->id]),
            route('admin.platform-broadcasts.index'),
            route('admin.clinic-apps.telemetry'),
            route('admin.clinic-payment-gateways.index'),
            route('admin.doctor-kyc.index'),
            route('admin.mobile-sessions.index'),
            route('admin.moderation.index'),
            route('admin.notifications.index'),
            route('admin.platform-monitor.devices'),
            route('admin.platform-monitor.telehealth'),
            route('admin.sms-monitor.index'),
            route('admin.storage.index'),
            route('admin.platform-payment.index'),
        ];

        foreach ($kpiRoutes as $url) {
            $res = $this->actingAs($this->admin, 'web')->get($url);
            $res->assertOk();
            $res->assertSee('admin-skeleton-card', false);
        }

        $notifRes = $this->actingAs($this->admin, 'web')->get(route('admin.notifications.index'));
        $notifRes->assertOk();
        $notifRes->assertSee('id="notificationsStreamSkeleton"', false);
    }
}
