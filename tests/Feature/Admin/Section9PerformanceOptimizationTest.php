<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicAppCrashLog;
use App\Models\ClinicBilling;
use App\Models\ClinicVideo;
use App\Models\Package;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Storage\MediaCompressionService;
use App\Services\Storage\StorageConfigService;
use App\Support\QrCodeSvgGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Modules\Notification\Models\InAppBanner;
use Modules\Notification\Models\PushNotificationTemplate;
use Tests\TestCase;

class Section9PerformanceOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Specialty $specialty;

    protected Package $package;

    protected Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            LocaleSessionRedirect::class,
            LaravelLocalizationRedirectFilter::class,
        ]);

        MediaCompressionService::resetFfmpegCache();
        StorageConfigService::resetInMemoryCache();

        $this->admin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
        ]);

        $this->specialty = Specialty::create([
            'name' => 'طب الأسنان',
            'is_active' => true,
        ]);

        $this->package = Package::create([
            'name' => 'الباقة الأساسية',
            'price' => 300.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $this->specialty->id,
            'doctor_name' => 'د. أحمد سامي',
            'doctor_phone' => '01012345678',
            'name' => 'عيادة الأداء',
            'primary_color' => '#0284c7',
            'app_type' => 'workspace',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonths(6)->toDateString(),
        ]);
    }

    public function test_storage_page_caches_ffmpeg_availability(): void
    {
        Cache::forget(MediaCompressionService::FFMPEG_CACHE_KEY);
        MediaCompressionService::resetFfmpegCache();

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.storage.index'))
            ->assertOk();

        $this->assertTrue(Cache::has(MediaCompressionService::FFMPEG_CACHE_KEY));
        $cachedVal = Cache::get(MediaCompressionService::FFMPEG_CACHE_KEY);
        $this->assertIsBool($cachedVal);

        // Reset in-memory memo and flip cached boolean to prove subsequent request reads cache without OS exec().
        MediaCompressionService::resetFfmpegCache();
        Cache::put(MediaCompressionService::FFMPEG_CACHE_KEY, ! $cachedVal, 600);
        $this->assertSame(! $cachedVal, app(MediaCompressionService::class)->isFfmpegAvailable());
    }

    public function test_push_templates_index_caches_default_seeding_and_self_heals_if_empty(): void
    {
        Cache::forget(PushNotificationTemplate::SEEDED_CACHE_KEY);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.push-templates.index'))
            ->assertOk();

        $this->assertTrue(Cache::has(PushNotificationTemplate::SEEDED_CACHE_KEY));
        $this->assertSame(10, PushNotificationTemplate::count());

        // Second GET should only run paginator COUNT + SELECT (2 queries max), zero seed queries.
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.push-templates.index'))
            ->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $templateQueries = array_filter(
            $queries,
            static fn (array $q): bool => str_contains(strtolower($q['query']), 'push_notification_templates')
        );
        $this->assertCount(2, $templateQueries);

        // Self-healing fallback: if records were wiped while cache remained warm, paginate() re-seeds.
        PushNotificationTemplate::query()->delete();
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.push-templates.index'))
            ->assertOk();
        $this->assertSame(10, PushNotificationTemplate::count());
    }

    public function test_storage_config_memoizes_public_file_exists_checks_per_request(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('banners/thumbs/b1.webp', 'thumb');
        Storage::disk('public')->put('banners/b1.webp', 'full');

        $storageConfig = app(StorageConfigService::class);
        StorageConfigService::resetInMemoryCache();

        $url1 = $storageConfig->resolvePublicThumbnailUrl('banners/b1.webp');
        $this->assertStringContainsString('/storage/banners/thumbs/b1.webp', (string) $url1);

        // Delete behind Storage facade's back: memoized check in same request avoids repeated disk exists() probes.
        Storage::disk('public')->delete('banners/thumbs/b1.webp');
        $url2 = $storageConfig->resolvePublicThumbnailUrl('banners/b1.webp');
        $this->assertSame($url1, $url2);

        // After forgetting cache, fresh probe sees deletion and falls back to full image.
        StorageConfigService::forgetPublicExistsCache();
        $url3 = $storageConfig->resolvePublicThumbnailUrl('banners/b1.webp');
        $this->assertStringContainsString('/storage/banners/b1.webp', (string) $url3);

        // Smoke-check moderation and banners with database cache driver.
        config(['cache.default' => 'database']);
        Cache::setDefaultDriver('database');
        ClinicVideo::create([
            'clinic_id' => $this->clinic->id,
            'title' => 'فيديو',
            'video_path' => 'videos/v1.mp4',
            'duration_seconds' => 15,
            'moderation_status' => 'approved',
        ]);
        InAppBanner::create([
            'clinic_id' => $this->clinic->id,
            'title' => 'بنر',
            'image_path' => 'banners/b1.webp',
            'link_type' => 'none',
            'display_order' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin, 'web')->get(route('admin.moderation.index'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.banners.index'))->assertOk();
    }

    public function test_clinic_show_uses_simple_paginate_for_billings_skips_workspace_app_and_caches_qr(): void
    {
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

        if (! class_exists(\Endroid\QrCode\QrCode::class)) {
            $this->partialMock(\App\Services\Admin\WorkspaceService::class, function ($mock): void {
                $mock->shouldReceive('buildQrImageSvg')
                    ->once()
                    ->andReturn('<svg width="300" height="300" xmlns="http://www.w3.org/2000/svg"></svg>');
            });
        } else {
            $svg = QrCodeSvgGenerator::generate('myclinicapp://join-workspace?token='.$this->clinic->workspace_qr_token, 300);
            $this->assertStringStartsWith('<svg', $svg);
            $this->assertTrue(Cache::has('qr_svg_v1:'.sha1('myclinicapp://join-workspace?token='.$this->clinic->workspace_qr_token.':300')));
        }

        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinics.show', $this->clinic));

        $response->assertOk();
        $this->assertInstanceOf(Paginator::class, $response->viewData('billings'));

        /** @var Clinic $clinicView */
        $clinicView = $response->viewData('clinic');
        $this->assertNull($clinicView->app);
    }

    public function test_telemetry_overview_lazy_loads_crash_stack_trace_via_details_endpoint(): void
    {
        $app = ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'تطبيق الأداء',
            'android_package_name' => 'com.dlinic.perf',
            'ios_bundle_id' => 'com.dlinic.perf',
            'primary_color' => '#0284c7',
            'version' => '1.0.0',
            'build_number' => 1,
            'status' => 'draft',
        ]);

        $hugeStackTrace = "FATAL_MARKER_AT_LINE_1\n".str_repeat("at com.dlinic.Screen.render(Screen.kt:42)\n", 250);

        $crash = ClinicAppCrashLog::create([
            'clinic_app_id' => $app->id,
            'clinic_id' => $this->clinic->id,
            'app_version' => '1.0.0',
            'build_id' => '1',
            'platform' => 'android',
            'error_message' => 'OutOfMemoryError in GalleryView',
            'device_info' => [
                'userAgent' => 'DlinicAndroid/1.0',
                'screenWidth' => 412,
                'screenHeight' => 915,
                'url' => '/mobile/home',
            ],
            'stack_trace' => $hugeStackTrace,
            'status' => 'open',
        ]);

        $overview = $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinic-apps.telemetry'));

        $overview->assertOk()
            ->assertSee('OutOfMemoryError in GalleryView')
            ->assertSee(route('admin.clinic-apps.telemetry.details', $crash->id), false)
            ->assertDontSee('FATAL_MARKER_AT_LINE_1', false);

        $details = $this->actingAs($this->admin, 'web')
            ->getJson(route('admin.clinic-apps.telemetry.details', $crash->id));

        $details->assertOk()
            ->assertJsonPath('id', $crash->id)
            ->assertJsonPath('device_info.userAgent', 'DlinicAndroid/1.0')
            ->assertJsonPath('stack_trace', $hugeStackTrace);

        // Unauthorized admin cannot read crash details.
        $unprivileged = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($unprivileged, 'web')
            ->getJson(route('admin.clinic-apps.telemetry.details', $crash->id))
            ->assertForbidden();
    }

    public function test_clinic_features_index_omits_dead_select2_and_duplicate_modal_options(): void
    {
        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinic-features.index'));

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringNotContainsString('form-control select2', $html);
        // Clinic appears once in the filter dropdown, not duplicated inside #modal_clinic_id HTML.
        $this->assertSame(1, substr_count($html, $this->clinic->name.' ('.$this->clinic->doctor_name.')'));
    }

    public function test_frontend_assets_css_minified_conditional_echo_deferred_jquery_lean_login_and_no_dead_plugins(): void
    {
        // 1. CSS has no blocking @import and minified bundles exist and are smaller than raw sources.
        $mainCss = (string) file_get_contents(public_path('admin/css/main.css'));
        $this->assertStringNotContainsString('@import', $mainCss);
        $this->assertFileExists(public_path('admin/css/main.min.css'));
        $this->assertFileExists(public_path('admin/css/custom.min.css'));
        $this->assertLessThan(filesize(public_path('admin/css/main.css')), filesize(public_path('admin/css/main.min.css')));
        $this->assertLessThan(filesize(public_path('admin/css/custom.css')), filesize(public_path('admin/css/custom.min.css')));

        // 2. Dashboard with Reverb disabled skips echo.js / pusher bundle and moves jQuery out of <head>.
        config(['broadcasting.default' => 'null']);
        $dashboardHtml = $this->actingAs($this->admin, 'web')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->getContent();

        [$headHtml, $bodyHtml] = explode('</head>', $dashboardHtml, 2);

        $this->assertStringContainsString('admin/css/main.min.css', $headHtml);
        $this->assertStringContainsString('admin/css/custom.min.css', $headHtml);
        $this->assertStringNotContainsString('jquery-3.7.1.min.js', $headHtml);
        $this->assertStringNotContainsString('toastr.min.js', $headHtml);
        $this->assertStringNotContainsString('echo-', $headHtml);
        $this->assertStringContainsString('echoEnabled: false', $headHtml);

        $this->assertStringContainsString('jquery-3.7.1.min.js', $bodyHtml);
        $this->assertStringContainsString('toastr.min.js', $bodyHtml);

        // 3. With Reverb enabled + key configured, echoEnabled becomes true.
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'test_reverb_key']);
        $reverbHtml = $this->actingAs($this->admin, 'web')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('echoEnabled: true', $reverbHtml);

        // 4. PHPFlasher does not inject a second jQuery script when flashing toastr message.
        config(['broadcasting.default' => 'null']);
        toastr()->success('تم الحفظ بنجاح');
        $flashedHtml = $this->actingAs($this->admin, 'web')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->getContent();
        $this->assertSame(1, substr_count($flashedHtml, 'jquery-3.7.1.min.js'));

        // 5. Login page loads minified CSS and zero JS (no 166 KB bundle or dead flipbox listener).
        auth('web')->logout();
        $loginHtml = $this->get(route('admin.login'))->assertOk()->getContent();
        $this->assertStringContainsString('admin/css/main.min.css', $loginHtml);
        $this->assertStringContainsString('admin/css/custom.min.css', $loginHtml);
        $this->assertStringNotContainsString('jquery-3.7.1.min.js', $loginHtml);
        $this->assertStringNotContainsString('bootstrap.min.js', $loginHtml);
        $this->assertStringNotContainsString('pace.min.js', $loginHtml);
        $this->assertStringNotContainsString('data-toggle="flip"', $loginHtml);

        // 6. Dead JS plugin files are removed, while active pace.min.js remains.
        $this->assertFileExists(public_path('admin/js/plugins/pace.min.js'));
        foreach ([
            'bootstrap-datepicker.min.js',
            'bootstrap-notify.min.js',
            'chart.js',
            'dataTables.bootstrap.min.js',
            'fullcalendar.min.js',
            'jquery-ui.custom.min.js',
            'jquery.dataTables.min.js',
            'jquery.vmap.min.js',
            'jquery.vmap.sampledata.js',
            'jquery.vmap.world.js',
            'moment.min.js',
            'select2.min.js',
            'sweetalert.min.js',
        ] as $deadPlugin) {
            $this->assertFileDoesNotExist(public_path('admin/js/plugins/'.$deadPlugin));
        }
    }
}
