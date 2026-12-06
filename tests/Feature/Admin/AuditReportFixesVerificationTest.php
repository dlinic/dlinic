<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Admin\TwoFactorAuthenticationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Modules\Clinic\Services\ClinicAppService;
use Modules\Notification\Models\InAppBanner;
use Modules\Notification\Services\InAppBannerService;
use Tests\TestCase;

class AuditReportFixesVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Notification::fake();

        $this->withoutMiddleware([
            LocaleSessionRedirect::class,
            LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->rootAdmin()->create([
            'email' => 'audit-root@dlinic.test',
            'password' => Hash::make('StrongRoot123!'),
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        $specialty = Specialty::create([
            'name' => 'باطنة',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $specialty->id,
            'name' => 'عيادة التدقيق',
            'slug' => 'audit-clinic',
            'doctor_name' => 'د. تدقيق',
            'doctor_phone' => '01055550001',
            'primary_color' => '#0875D1',
            'app_type' => 'white_label',
            'status' => 'active',
        ]);
    }

    public function test_h1_production_config_check_catches_insecure_settings_and_passes_when_hardened(): void
    {
        config([
            'app.env' => 'production',
            'app.debug' => true,
            'app.url' => 'http://localhost',
            'session.encrypt' => false,
            'session.secure' => false,
            'clinicapps.simulate_build' => true,
            'auth.admin_require_two_factor' => false,
        ]);

        $this->artisan('platform:check-production-config')->assertExitCode(1);

        config([
            'app.env' => 'production',
            'app.debug' => false,
            'app.url' => 'https://dlinic.tech',
            'logging.default' => 'stack',
            'logging.channels.stack.level' => 'warning',
            'session.encrypt' => true,
            'session.secure' => true,
            'clinicapps.simulate_build' => false,
            'app.allow_otp_debug' => false,
            'auth.otp_test_code' => '',
            'auth.admin_require_two_factor' => true,
        ]);

        $this->artisan('platform:check-production-config')->assertExitCode(0);
    }

    public function test_m1_gitignore_covers_local_artifacts_while_keeping_tracked_opencode_skill(): void
    {
        $gitignore = (string) file_get_contents(base_path('.gitignore'));
        foreach (['/chrome_profile_v2/', '/scratch/', '/.claude/', '/.kilo/', '/.opencode/*', '!/.opencode/skills/'] as $entry) {
            $this->assertStringContainsString($entry, $gitignore);
        }
    }

    public function test_m2_distributed_brute_force_triggers_account_wide_lockout(): void
    {
        $login = $this->admin->email;
        $accountKey = 'admin-login-account:' . strtolower($login);
        RateLimiter::clear($accountKey);

        for ($i = 1; $i <= 20; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.20.0.{$i}"])
                ->from(route('admin.login'))
                ->post(route('admin.post.login'), [
                    'login' => $login,
                    'password' => 'WrongPass123!',
                ])
                ->assertRedirect(route('admin.login'))
                ->assertSessionHasErrors(['login' => __('admin.messages.login_failed')]);
        }

        // Even from a brand-new IP and with the RIGHT password, the account is locked.
        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.99.0.250'])
            ->from(route('admin.login'))
            ->post(route('admin.post.login'), [
                'login' => $login,
                'password' => 'StrongRoot123!',
            ]);

        $response->assertRedirect(route('admin.login'));
        $errors = session('errors')->get('login');
        $this->assertStringContainsString(explode(':seconds', __('admin.messages.login_throttled'))[0], $errors[0]);
        $this->assertGuest('web');

        RateLimiter::clear($accountKey);
    }

    public function test_m2_mandatory_two_factor_blocks_panel_until_enrolled(): void
    {
        config(['auth.admin_require_two_factor' => true]);

        $this->assertFalse($this->admin->hasTwoFactorEnabled());

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.profile.edit'));

        $this->actingAs($this->admin, 'web')
            ->getJson(route('admin.dashboard'))
            ->assertForbidden();

        // Setup routes remain reachable so the admin can enroll without a redirect loop.
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertSee(__('admin.messages.two_factor_setup_required'));

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.profile.two-factor.prepare'))
            ->assertRedirect(route('admin.profile.edit'));

        $secret = (string) session('admin_2fa_setup_secret');
        $code = app(TwoFactorAuthenticationService::class)->currentCode($secret);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.profile.two-factor.confirm'), [
                'current_password' => 'StrongRoot123!',
                'two_factor_code' => $code,
            ])
            ->assertRedirect(route('admin.profile.edit'));

        $this->assertTrue($this->admin->fresh()->hasTwoFactorEnabled());

        $this->actingAs($this->admin->fresh(), 'web')
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_m3_reaper_respects_active_build_lock_and_console_avoids_duplicate_hourly_reaper(): void
    {
        $consoleSource = (string) file_get_contents(base_path('routes/console.php'));
        $this->assertStringNotContainsString("Schedule::command('clinic-apps:reap-stale-builds')", $consoleSource);
        $this->assertStringContainsString('recoverStaleBuilds()', $consoleSource);

        $app = ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'Locked App',
            'android_package_name' => 'com.myclinic.lockedreap',
            'ios_bundle_id' => 'com.myclinic.lockedreap',
            'primary_color' => '#0875D1',
            'version' => '1.0.0',
            'build_number' => 1,
            'status' => 'building',
        ]);

        ClinicApp::withoutGlobalScopes()
            ->whereKey($app->id)
            ->update(['updated_at' => now()->subHours(5)]);

        $service = app(ClinicAppService::class);
        $lock = Cache::lock($service->buildSessionLockKey((int) $this->clinic->id, (int) $app->id), 60);
        $this->assertTrue($lock->get());

        try {
            $reverted = $service->reapStaleBuilds();
            $this->assertSame(0, $reverted);
            $this->assertSame('building', $app->fresh()->status);
        } finally {
            $lock->release();
        }

        // Once unlocked, default reapStaleBuilds() (>3h for 3600s timeout) reverts it cleanly.
        $revertedAfterUnlock = $service->reapStaleBuilds();
        $this->assertSame(1, $revertedAfterUnlock);
        $this->assertSame('draft', $app->fresh()->status);
    }

    public function test_m4_ios_builds_are_blocked_when_fastlane_ios_lane_is_missing_and_hidden_in_ui(): void
    {
        config([
            'clinicapps.simulate_build' => false,
            'clinicapps.ios_build_enabled' => false,
            'clinicapps.build_project_path' => base_path(),
            'clinicapps.build_queue_connection' => 'database_builds',
            'cache.default' => 'file',
        ]);

        $app = ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'iOS Guard App',
            'android_package_name' => 'com.myclinic.iosguard',
            'ios_bundle_id' => 'com.myclinic.iosguard',
            'primary_color' => '#0875D1',
            'version' => '1.0.0',
            'build_number' => 0,
            'status' => 'draft',
        ]);

        $this->assertFalse(app(ClinicAppService::class)->isIosBuildSupported());

        foreach (['ios', 'both'] as $platform) {
            try {
                app(ClinicAppService::class)->triggerBuild($app, $platform);
                $this->fail("Expected {$platform} build to be rejected when iOS is unsupported.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('platform', $e->errors());
            }
        }

        $indexHtml = $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinic-apps.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('<option value="ios">', $indexHtml);
        $this->assertStringNotContainsString('<option value="both">', $indexHtml);

        $showHtml = $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinic-apps.show', $app))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('<option value="ios">', $showHtml);
        $this->assertStringNotContainsString('<option value="both">', $showHtml);
        $this->assertStringContainsString('id="buildLogsSkeleton"', $showHtml);
    }

    public function test_m5_security_headers_send_nonce_csp_report_only_on_html_responses(): void
    {
        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $csp = (string) $response->headers->get('Content-Security-Policy-Report-Only');
        $this->assertNotEmpty($csp);
        $this->assertMatchesRegularExpression("/'nonce-[A-Za-z0-9+\\/=]+'/", $csp);

        preg_match("/'nonce-([A-Za-z0-9+\\/=]+)'/", $csp, $matches);
        $nonce = $matches[1] ?? '';
        $this->assertNotEmpty($nonce);
        $response->assertSee('nonce="' . $nonce . '"', false);
    }

    public function test_l2_sensitive_admin_mutation_routes_are_throttled(): void
    {
        $routes = [
            'admin.clinic-apps.trigger-build',
            'admin.clinic-apps.telemetry.purge',
            'admin.clinics.destroy',
            'admin.clinics.archive',
            'admin.clinics.change-package',
            'admin.clinics.payment-gateway.update',
            'admin.subscriptions.renew',
            'admin.subscriptions.update-status',
            'admin.subscriptions.destroy',
            'admin.platform-payment.update',
            'admin.storage.update',
            'admin.storage.cleanup',
            'admin.maintenance.update',
            'admin.maintenance.telescope-retention.update',
            'admin.platform-broadcasts.store',
            'admin.admins.store',
            'admin.admins.update',
            'admin.admins.destroy',
            'admin.roles.store',
            'admin.roles.update',
            'admin.roles.destroy',
            'admin.account-deletion-requests.update',
            'admin.mobile-sessions.destroy',
            'admin.mobile-sessions.revoke-all',
            'admin.sms-monitor.block',
            'admin.sms-monitor.unblock',
        ];

        foreach ($routes as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, "Missing route: {$name}");
            $this->assertContains('throttle:sensitive-action', $route->gatherMiddleware(), "Missing throttle on {$name}");
        }
    }

    public function test_l3_search_queries_escape_like_wildcards(): void
    {
        ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'Alpha Clinic App',
            'android_package_name' => 'com.myclinic.alpha',
            'ios_bundle_id' => 'com.myclinic.alpha',
            'primary_color' => '#0875D1',
            'status' => 'draft',
        ]);

        InAppBanner::create([
            'clinic_id' => $this->clinic->id,
            'title' => 'Normal Banner',
            'image_path' => 'banners/normal.png',
            'link_type' => 'none',
            'display_order' => 1,
            'is_active' => true,
        ]);

        $apps = app(ClinicAppService::class)->getPaginated(['search' => '%']);
        $this->assertSame(0, $apps->total());

        $banners = app(InAppBannerService::class)->paginate(['search' => '%']);
        $this->assertSame(0, $banners->total());
    }

    public function test_l4_simulation_is_disabled_by_default_and_blocked_in_staging(): void
    {
        config()->offsetUnset('clinicapps.simulate_build');
        $this->assertFalse((bool) config('clinicapps.simulate_build', false));

        $app = ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'Staging Sim Guard',
            'android_package_name' => 'com.myclinic.stagingsim',
            'ios_bundle_id' => 'com.myclinic.stagingsim',
            'primary_color' => '#0875D1',
            'version' => '1.0.0',
            'status' => 'draft',
        ]);

        config(['clinicapps.simulate_build' => true]);
        app()->instance('env', 'staging');

        $this->expectException(ValidationException::class);
        app(ClinicAppService::class)->triggerBuild($app, 'android');
    }

    public function test_l5_real_build_records_git_commit_sha_and_clinic_apps_has_reaper_indexes(): void
    {
        $this->assertTrue(Model::preventsLazyLoading());

        $indexNames = array_column(Schema::getIndexes('clinic_apps'), 'name');
        $this->assertContains('perf_clinic_apps_status_updated', $indexNames);

        if (PHP_OS_FAMILY !== 'Windows' || ! (new \Symfony\Component\Process\ExecutableFinder())->find('git')) {
            $this->markTestSkipped('Git CLI test requires git executable on Windows.');
        }

        Storage::fake('public');
        Queue::fake();
        config(['clinicapps.simulate_build' => false]);

        $png = static function (int $size): string {
            $image = imagecreatetruecolor($size, $size);
            ob_start();
            imagepng($image);
            $bytes = (string) ob_get_clean();
            imagedestroy($image);

            return $bytes;
        };

        $app = ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'Commit SHA App',
            'android_package_name' => 'com.myclinic.commitsha',
            'ios_bundle_id' => 'com.myclinic.commitsha',
            'primary_color' => '#0875D1',
            'icon' => 'test/sha-icon.png',
            'splash_screen' => 'test/sha-splash.png',
            'version' => '1.0.0',
            'status' => 'draft',
        ]);
        Storage::disk('public')->put($app->icon, $png(1024));
        Storage::disk('public')->put($app->splash_screen, $png(2732));

        $fixture = storage_path('app/commit-sha-fixture');
        $project = $fixture . '/project';
        $bin = $fixture . '/bin';
        File::makeDirectory($project . '/fastlane', 0755, true, true);
        File::makeDirectory($bin, 0755, true, true);
        File::put($project . '/fastlane/Fastfile', '# sha fixture');

        $archive = new \ZipArchive();
        $archive->open($bin . '/fixture.aab', \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $archive->addFromString('BundleConfig.pb', 'fixture');
        $archive->addFromString('base/manifest/AndroidManifest.xml', 'fixture');
        $archive->close();

        File::put($bin . '/fastlane.bat', "@echo off\r\ncopy /Y \"%~dp0fixture.aab\" \"%ANDROID_OUTPUT_PATH%\" >nul\r\nexit /b 0\r\n");

        $oldPath = getenv('PATH');
        $executables = new \ReflectionProperty(\Symfony\Component\Process\Process::class, 'executables');
        $previousExecutables = $executables->getValue();
        $executables->setValue(null, []);

        try {
            foreach ([
                ['git', 'init', '-q'],
                ['git', 'add', 'fastlane/Fastfile'],
                ['git', '-c', 'user.name=Fixture', '-c', 'user.email=fixture@example.invalid', '-c', 'commit.gpgsign=false', 'commit', '-q', '-m', 'sha fixture'],
            ] as $command) {
                $this->assertTrue(Process::path($project)->timeout(30)->run($command)->successful());
            }

            $expectedSha = strtolower(trim(Process::path($project)->timeout(10)->run(['git', 'rev-parse', 'HEAD'])->output()));
            $this->assertMatchesRegularExpression('/^[0-9a-f]{40}$/', $expectedSha);

            putenv('PATH=' . $bin . PATH_SEPARATOR . $oldPath);
            $service = new class(app(\App\Services\FileUploadService::class), app(\Modules\Clinic\Services\ClinicFeatureService::class)) extends ClinicAppService {
                protected function assertRealBuildReady(string $platform): void {}
            };

            config(['clinicapps.build_project_path' => $project, 'clinicapps.build_tool_paths' => [$bin]]);
            $service->triggerBuild($app, 'android');
            $job = Queue::pushed(\Modules\Clinic\Jobs\BuildClinicAppJob::class)->first();
            $job->handle($service);

            $built = $app->fresh();
            $this->assertSame('ready', $built->status);
            $this->assertSame($expectedSha, $built->build_artifacts['source_commit_sha'] ?? null);
            $this->assertSame($expectedSha, $built->build_artifacts['config_payload']['source_commit_sha'] ?? null);
            $this->assertStringContainsString("Source commit SHA: {$expectedSha}", (string) $built->build_logs);
        } finally {
            $executables->setValue(null, $previousExecutables);
            putenv('PATH=' . $oldPath);
            foreach (File::allFiles($fixture, true) as $file) {
                @chmod($file->getPathname(), 0666);
            }
            File::deleteDirectory($fixture);
            File::deleteDirectory(storage_path('app/private/builds'));
            File::deleteDirectory(storage_path('app/tmp/build_sessions'));
        }
    }
}
