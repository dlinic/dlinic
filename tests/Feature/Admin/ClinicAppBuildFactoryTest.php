<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Clinic\Jobs\BuildClinicAppJob;
use Modules\Clinic\Services\ClinicAppService;
use Tests\TestCase;

class ClinicAppBuildFactoryTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    /** Test the worker separately from the host-specific preflight checks. */
    private function fakeRealBuildEnvironment(): ClinicAppService
    {
        Queue::fake();
        config(['clinicapps.simulate_build' => false]);
        $service = new class(app(\App\Services\FileUploadService::class), app(\Modules\Clinic\Services\ClinicFeatureService::class)) extends \App\Services\Admin\ClinicAppService {
            protected function assertRealBuildReady(string $platform): void {}
            protected function assertBuildAssetsReady(\Modules\Clinic\Models\ClinicApp $app): array { return ['icon' => $app->icon, 'splash_screen' => $app->splash_screen]; }
        };
        app()->instance(ClinicAppService::class, $service);
        app()->instance(\App\Services\Admin\ClinicAppService::class, $service);
        return $service;
    }

    private function runQueuedBuild(ClinicAppService $service, int $appId): void
    {
        $job = Queue::pushed(BuildClinicAppJob::class)->first(fn ($job) => $job->clinicAppId === $appId);
        $this->assertNotNull($job);
        $job->handle($service);
    }

    private function createBuildArchive(string $path, string $platform, string $marker): void
    {
        $archive = new \ZipArchive();
        if ($archive->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) throw new \RuntimeException('Cannot create test archive.');
        if ($platform === 'android') {
            $archive->addFromString('BundleConfig.pb', 'fixture');
            $archive->addFromString('base/manifest/AndroidManifest.xml', 'fixture');
        } else {
            $archive->addFromString('Payload/Fixture.app/Info.plist', 'fixture');
        }
        $archive->addFromString('test-marker.txt', $marker);
        $archive->close();
    }

    private function artifactMarker(string $relativePath): string
    {
        $archive = new \ZipArchive();
        if ($archive->open(Storage::disk('local')->path($relativePath), \ZipArchive::RDONLY) !== true) throw new \RuntimeException('Cannot open test archive.');
        try {
            return (string) $archive->getFromName('test-marker.txt');
        } finally {
            $archive->close();
        }
    }

    public function test_recovery_only_resets_expired_unlocked_builds_and_late_jobs_do_not_run(): void
    {
        config(['clinicapps.build_queue_stale_after' => 3600, 'clinicapps.platform_build_timeout' => 60]);
        [, $stale] = $this->createClinicWithApp('Stale', 'stale', 'com.myclinic.stale', 'com.myclinic.stale');
        [, $active] = $this->createClinicWithApp('Active', 'active', 'com.myclinic.active', 'com.myclinic.active');
        [, $queued] = $this->createClinicWithApp('Queued', 'queued', 'com.myclinic.queued', 'com.myclinic.queued');
        $stale->update(['status' => 'building', 'build_number' => 1, 'build_queued_at' => now()->subDay(), 'build_started_at' => now()->subHour()]);
        $active->update(['status' => 'building', 'build_number' => 1, 'build_queued_at' => now()->subDay(), 'build_started_at' => now()->subHour()]);
        $queued->update(['status' => 'building', 'build_number' => 1, 'build_queued_at' => now()->subMinutes(10)]);
        $service = app(ClinicAppService::class);
        $lock = \Illuminate\Support\Facades\Cache::lock($service->buildSessionLockKey($active->clinic_id, $active->id), 600);
        $this->assertTrue($lock->get());
        try {
            $service->recoverStaleBuilds();
            $this->assertSame('failed', $stale->fresh()->status);
            $this->assertSame('building', $active->fresh()->status);
            $this->assertSame('building', $queued->fresh()->status);
            Process::fake();
            $service->processQueuedRealBuild($stale->id, 1, 'android', [], $stale->clinic_id);
            Process::assertNothingRan();
        } finally {
            $lock->release();
        }
    }

    public function test_real_build_rejects_missing_project_without_changing_state(): void
    {
        config(['clinicapps.simulate_build' => false, 'clinicapps.build_project_path' => null]);
        [, $app] = $this->createClinicWithApp('Preflight', 'preflight', 'com.myclinic.preflight', 'com.myclinic.preflight');
        try {
            app(ClinicAppService::class)->triggerBuild($app, 'android');
            $this->fail('Unconfigured builds must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame('draft', $app->fresh()->status);
            $this->assertSame(0, $app->fresh()->build_number);
        }
    }

    public function test_preflight_rejects_synchronous_queue_and_process_local_lock_store(): void
    {
        $project = storage_path('app/preflight-project');
        File::makeDirectory($project.'/.git', 0755, true, true);
        File::makeDirectory($project.'/fastlane', 0755, true, true);
        File::put($project.'/fastlane/Fastfile', '# test fixture');
        $service = new class(app(\App\Services\FileUploadService::class), app(\Modules\Clinic\Services\ClinicFeatureService::class)) extends ClinicAppService {
            public function check(): void { $this->assertRealBuildReady('android'); }
        };
        config(['clinicapps.build_project_path' => $project, 'clinicapps.build_queue_connection' => 'sync']);
        try {
            try {
                $service->check();
                $this->fail('A synchronous queue must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertStringContainsString('retry_after', $exception->errors()['status'][0]);
            }
            config(['clinicapps.build_queue_connection' => 'database_builds', 'cache.default' => 'array']);
            try {
                $service->check();
                $this->fail('An in-process lock store must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertStringContainsString('array', $exception->errors()['status'][0]);
            }
        } finally {
            File::deleteDirectory($project);
        }
    }

    public function test_preflight_accepts_the_app_repository_as_the_clone_source(): void
    {
        $originalBase = base_path();
        $project = storage_path('app/preflight-same-repository');
        File::makeDirectory($project.'/.git', 0755, true, true);
        File::makeDirectory($project.'/fastlane', 0755, true, true);
        File::put($project.'/fastlane/Fastfile', '# test fixture');
        $service = new class(app(\App\Services\FileUploadService::class), app(\Modules\Clinic\Services\ClinicFeatureService::class)) extends ClinicAppService {
            public function check(): void { $this->assertRealBuildReady('android'); }
        };
        config(['clinicapps.build_project_path' => $project, 'clinicapps.build_queue_connection' => 'sync']);
        try {
            app()->setBasePath($project);
            try {
                $service->check();
                $this->fail('Synchronous queue must still be rejected.');
            } catch (ValidationException $exception) {
                $this->assertStringContainsString('retry_after', $exception->errors()['status'][0]);
            }
        } finally {
            app()->setBasePath($originalBase);
            File::deleteDirectory($project);
        }
    }

    public function test_android_preflight_checks_executables_and_sdk(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') $this->markTestSkipped('This fixture uses Windows executable suffixes.');
        $fixture = storage_path('app/android-preflight-fixture');
        $project = $fixture.'/project';
        $bin = $fixture.'/bin';
        $sdk = $fixture.'/sdk';
        File::makeDirectory($project.'/.git', 0755, true, true);
        File::makeDirectory($project.'/fastlane', 0755, true, true);
        File::makeDirectory($bin, 0755, true, true);
        File::put($project.'/fastlane/Fastfile', '# fixture');
        foreach (['git', 'ruby', 'fastlane', 'php', 'composer', 'npm'] as $name) File::put($bin.'/'.$name.'.exe', 'fixture');
        $originalPath = getenv('PATH');
        $originalSdk = getenv('ANDROID_SDK_ROOT');
        $originalHome = getenv('ANDROID_HOME');
        $service = new class(app(\App\Services\FileUploadService::class), app(\Modules\Clinic\Services\ClinicFeatureService::class)) extends ClinicAppService {
            public function check(): void { $this->assertRealBuildReady('android'); }
        };
        config(['clinicapps.build_project_path' => $project, 'clinicapps.build_queue_connection' => 'database_builds', 'clinicapps.build_tool_paths' => [], 'nativephp.android.compile_sdk' => 36, 'cache.default' => 'file']);
        try {
            putenv('PATH='.$bin);
            putenv('ANDROID_SDK_ROOT='.$sdk);
            putenv('ANDROID_HOME='.$sdk);
            try {
                $service->check();
                $this->fail('Missing Java must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertStringContainsString('java', $exception->errors()['status'][0]);
            }
            File::put($bin.'/java.exe', 'fixture');
            File::put($bin.'/jarsigner.exe', 'fixture');
            try {
                $service->check();
                $this->fail('Missing Android SDK must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertStringContainsString('Android SDK', $exception->errors()['status'][0]);
            }
            File::makeDirectory($sdk.'/platforms', 0755, true, true);
            File::makeDirectory($sdk.'/build-tools', 0755, true, true);
            try {
                $service->check();
                $this->fail('Empty SDK directories must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertStringContainsString('Android SDK', $exception->errors()['status'][0]);
            }
            File::makeDirectory($sdk.'/platforms/android-35', 0755, true, true);
            File::makeDirectory($sdk.'/build-tools/35.0.0', 0755, true, true);
            try {
                $service->check();
                $this->fail('Incomplete SDK packages must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertStringContainsString('Android SDK', $exception->errors()['status'][0]);
            }
            File::put($sdk.'/platforms/android-35/android.jar', 'fixture');
            File::put($sdk.'/build-tools/35.0.0/source.properties', 'fixture');
            File::put($sdk.'/build-tools/35.0.0/aapt.exe', 'fixture');
            try {
                $service->check();
                $this->fail('A different SDK platform must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertStringContainsString('Android SDK', $exception->errors()['status'][0]);
            }
            File::makeDirectory($sdk.'/platforms/android-36', 0755, true, true);
            File::put($sdk.'/platforms/android-36/android.jar', 'fixture');
            $service->check();
            $this->assertTrue(true);
        } finally {
            foreach (['PATH' => $originalPath, 'ANDROID_SDK_ROOT' => $originalSdk, 'ANDROID_HOME' => $originalHome] as $name => $value) {
                putenv($value === false ? $name : $name.'='.$value);
            }
            File::deleteDirectory($fixture);
        }
    }

    public function test_build_rejects_unmigrated_tenant_before_changing_status(): void
    {
        $service = $this->fakeRealBuildEnvironment();
        [, $app] = $this->createClinicWithApp('Schema', 'schema', 'com.myclinic.schema', 'com.myclinic.schema');
        \Illuminate\Support\Facades\Schema::table('clinic_apps', fn ($table) => $table->dropColumn('build_started_at'));
        $this->reopenTransactionAfterSchemaChange();
        try {
            $service->triggerBuild($app, 'android');
            $this->fail('A tenant without the build-state migration must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('ترحيلات', $exception->errors()['status'][0]);
            $this->assertSame('draft', $app->fresh()->status);
            Queue::assertNothingPushed();
        }
    }

    public function test_targeted_build_state_migrations_preserve_existing_tenant_records(): void
    {
        [$clinic, $app] = $this->createClinicWithApp('Migration', 'migration', 'com.myclinic.migration', 'com.myclinic.migration');
        $app->update(['status' => 'ready']);
        $paths = [
            'Modules/Clinic/database/migrations/tenant/2026_12_04_120020_add_clinic_app_build_timestamps.php',
            'Modules/Clinic/database/migrations/tenant/2026_12_04_120021_add_failed_clinic_app_status.php',
        ];
        (require base_path($paths[1]))->down();
        (require base_path($paths[0]))->down();
        DB::table('migrations')->whereIn('migration', array_map(fn ($path) => pathinfo($path, PATHINFO_FILENAME), $paths))->delete();

        $this->artisan('tenants:migrate-clinic-app-build-state', ['--clinic' => (string) $clinic->id, '--check' => true])
            ->expectsOutputToContain('pending')->assertExitCode(0);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('clinic_apps', 'build_started_at'));
        $this->assertSame(0, DB::table('migrations')->whereIn('migration', array_map(fn ($path) => pathinfo($path, PATHINFO_FILENAME), $paths))->count());
        $this->artisan('tenants:migrate-clinic-app-build-state', ['--clinic' => (string) $clinic->id])->assertExitCode(0);
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumns('clinic_apps', ['build_queued_at', 'build_started_at']));
        $this->assertSame('ready', $app->fresh()->status);
        $app->update(['status' => 'failed']);
        $this->assertSame('failed', $app->fresh()->status);
        $this->assertSame(2, DB::table('migrations')->whereIn('migration', array_map(fn ($path) => pathinfo($path, PATHINFO_FILENAME), $paths))->count());
    }

    public function test_targeted_build_state_migrations_stop_if_a_build_is_active(): void
    {
        [$clinic, $app] = $this->createClinicWithApp('Active Migration', 'active-migration', 'com.myclinic.activemigration', 'com.myclinic.activemigration');
        $app->update(['status' => 'building', 'build_number' => 1]);
        $this->artisan('tenants:migrate-clinic-app-build-state', ['--clinic' => (string) $clinic->id])->assertExitCode(1);
        $this->assertSame('building', $app->fresh()->status);
    }

    public function test_download_uses_recorded_artifact_after_configuration_changes(): void
    {
        config(['clinicapps.simulate_build' => true]);
        [$clinic, $app] = $this->createClinicWithApp('Download', 'download-original', 'com.myclinic.download', 'com.myclinic.download');
        $built = app(ClinicAppService::class)->triggerBuild($app, 'android');
        $this->assertArrayNotHasKey('ios_ipa_url', $built->build_artifacts);
        $built->update(['version' => '2.0.0']);
        $clinic->update(['slug' => 'download-renamed']);
        $this->actingAs($this->admin, 'web')->get(route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'aab']))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'ipa']))->assertNotFound();
    }

    public function test_legacy_artifact_download_uses_snapshot_or_unique_build_number(): void
    {
        config(['clinicapps.simulate_build' => true]);
        [$clinic, $app] = $this->createClinicWithApp('Legacy', 'legacy-original', 'com.myclinic.legacy', 'com.myclinic.legacy');
        $built = app(ClinicAppService::class)->triggerBuild($app, 'android');
        $artifacts = $built->build_artifacts;
        unset($artifacts['android_aab_path']);
        $built->update(['version' => '2.0.0', 'build_artifacts' => $artifacts]);
        $clinic->update(['slug' => 'legacy-renamed']);
        $url = route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'aab']);
        $this->actingAs($this->admin, 'web')->get($url)->assertOk();

        unset($artifacts['config_payload']);
        $built->update(['build_artifacts' => $artifacts]);
        $this->actingAs($this->admin, 'web')->get($url)->assertOk();
        Storage::disk('local')->put('builds/'.$clinic->id.'/other_v1.0.0_b1.aab', 'ambiguous');
        $this->actingAs($this->admin, 'web')->get($url)->assertNotFound();
    }

    public function test_build_storage_rejects_a_clinic_directory_link_outside_private_disk(): void
    {
        config(['clinicapps.simulate_build' => true, 'clinicapps.artifact_retention_days' => 7]);
        [$clinic, $app] = $this->createClinicWithApp('Linked Storage', 'linked-storage', 'com.myclinic.linkedstorage', 'com.myclinic.linkedstorage');
        $service = app(ClinicAppService::class);
        $built = $service->triggerBuild($app, 'android');
        $relative = $built->build_artifacts['android_aab_path'];
        $clinicDir = Storage::disk('local')->path('builds/'.$clinic->id);
        $external = storage_path('app/linked-artifact-fixture');
        $testRoot = realpath(storage_path('app'));
        $this->assertNotFalse($testRoot);
        $this->assertStringStartsWith($testRoot.DIRECTORY_SEPARATOR, realpath($clinicDir));
        $this->assertStringStartsWith($testRoot.DIRECTORY_SEPARATOR, dirname($external).DIRECTORY_SEPARATOR);
        $this->assertTrue(File::moveDirectory($clinicDir, $external));
        $linked = PHP_OS_FAMILY === 'Windows'
            ? Process::run(['cmd.exe', '/c', 'mklink', '/J', str_replace('/', '\\', $clinicDir), str_replace('/', '\\', $external)])->successful()
            : @symlink($external, $clinicDir);
        if (! $linked) {
            File::moveDirectory($external, $clinicDir);
            $this->markTestSkipped('Directory links are unavailable on this host.');
        }
        try {
            $artifacts = $built->build_artifacts;
            $artifacts['build_number'] = 2;
            $built->update(['build_artifacts' => $artifacts]);
            $externalFile = $external.DIRECTORY_SEPARATOR.basename($relative);
            touch($externalFile, time() - (10 * 86400));
            $this->actingAs($this->admin, 'web')->get(route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'aab']))->assertNotFound();
            $service->pruneOldBuildArtifacts();
            $this->assertFileExists($externalFile);
            try {
                $service->triggerBuild($built, 'android');
                $this->fail('Building into a linked artifact directory must fail.');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('unsafe', $exception->getMessage());
            }
            $this->assertFileExists($externalFile);
        } finally {
            if (PHP_OS_FAMILY === 'Windows') @rmdir($clinicDir); else @unlink($clinicDir);
            File::moveDirectory($external, $clinicDir);
        }
    }

    public function test_build_log_redacts_credentials_and_is_bounded(): void
    {
        $service = app(ClinicAppService::class);
        $log = $service->sanitizeBuildLog('password=supersecret token:abc123 '.str_repeat('x', 70000));
        $this->assertLessThanOrEqual(65536, strlen($log));
        $this->assertStringNotContainsString('supersecret', $log);
        $this->assertStringNotContainsString('abc123', $log);
        $this->assertStringContainsString('[REDACTED]', $service->sanitizeBuildLog('password=supersecret'));
    }

    public function test_service_accepts_ios_bundle_identifiers_with_hyphens(): void
    {
        [$clinic, $app] = $this->createClinicWithApp('Valid Bundle', 'valid-bundle', 'com.myclinic.validbundle', 'com.myclinic.validbundle');
        $saved = app(ClinicAppService::class)->storeOrUpdate([
            'clinic_id' => $clinic->id,
            'app_name' => $app->app_name,
            'android_package_name' => 'com.myclinic.validbundle',
            'ios_bundle_id' => 'com.myclinic.valid-bundle',
            'primary_color' => '#0875D1',
            'version' => '1.2.0',
        ]);
        $this->assertSame('com.myclinic.valid-bundle', $saved->ios_bundle_id);
    }

    public function test_store_identifiers_versions_and_colors_are_validated(): void
    {
        $rules = (new \Modules\Clinic\Http\Requests\ClinicAppRequest())->rules();
        $rules = array_intersect_key($rules, array_flip(['android_package_name', 'ios_bundle_id', 'version', 'primary_color']));
        $valid = ['android_package_name' => 'com.myclinic.clinic1', 'ios_bundle_id' => 'com.myclinic.clinic-one', 'version' => '1.2.0', 'primary_color' => '#123abc'];
        $this->assertFalse(\Illuminate\Support\Facades\Validator::make($valid, $rules)->fails());
        foreach ([
            ['android_package_name', 'com.class.clinic'],
            ['android_package_name', 'com.example.clinic'],
            ['android_package_name', 'com.MyClinic.app'],
            ['ios_bundle_id', 'com.myclinic.clinic_one'],
            ['version', 'v1.0'],
            ['primary_color', '#fff'],
        ] as [$key, $value]) {
            $validator = \Illuminate\Support\Facades\Validator::make(array_replace($valid, [$key => $value]), $rules);
            $this->assertTrue($validator->errors()->has($key), "Expected {$key} to fail validation.");
        }
    }

    public function test_real_build_assets_require_existing_store_sized_png_or_jpeg(): void
    {
        Storage::fake('public');
        [, $app] = $this->createClinicWithApp('Assets', 'assets', 'com.myclinic.assets', 'com.myclinic.assets');
        $service = new class(app(\App\Services\FileUploadService::class), app(\Modules\Clinic\Services\ClinicFeatureService::class)) extends ClinicAppService {
            public function check(\Modules\Clinic\Models\ClinicApp $app): array { return $this->assertBuildAssetsReady($app); }
            public function stage(string $workspace, array $assets): array { return $this->stageBuildAssets($workspace, $assets); }
        };
        $png = function (int $width, int $height): string {
            $image = imagecreatetruecolor($width, $height);
            ob_start();
            imagepng($image);
            $bytes = (string) ob_get_clean();
            imagedestroy($image);
            return $bytes;
        };
        try {
            $service->check($app);
            $this->fail('Missing image must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('icon', $exception->errors());
        }
        Storage::disk('public')->put($app->icon, $png(1024, 1024));
        Storage::disk('public')->put($app->splash_screen, $png(100, 100));
        try {
            $service->check($app);
            $this->fail('An incorrectly sized splash must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('splash_screen', $exception->errors());
        }
        Storage::disk('public')->put($app->splash_screen, $png(2732, 2732));
        $snapshot = $service->check($app);
        $this->assertSame($app->icon, $snapshot['icon']);
        $this->assertSame($app->splash_screen, $snapshot['splash_screen']);
        $this->assertSame(hash('sha256', Storage::disk('public')->get($app->icon)), $snapshot['icon_sha256']);
        $workspace = storage_path('app/test-clinic-assets');
        File::makeDirectory($workspace, 0755, true, true);
        // Workers commonly run with PHP's 128M default; decoding the full-size splash must not depend on it.
        // PHP refuses to set a limit below what the process already uses (common late in the
        // full suite), so lower it to 128M or just above current usage, whichever is higher.
        $originalMemoryLimit = ini_get('memory_limit');
        $lowMemoryLimit = max(128 * 1024 * 1024, memory_get_usage(true) + 32 * 1024 * 1024);
        ini_set('memory_limit', (string) $lowMemoryLimit);
        try {
            $prepared = $service->stage($workspace, $snapshot);
            $this->assertGreaterThanOrEqual(512 * 1024 * 1024, ini_parse_quantity((string) ini_get('memory_limit')));
        } finally {
            ini_set('memory_limit', (string) $originalMemoryLimit);
        }
        $this->assertSame('image/png', getimagesize($prepared['icon'])['mime']);
        $this->assertSame('image/png', getimagesize($prepared['splash_screen'])['mime']);
        Storage::disk('public')->put($app->icon, $png(100, 100));
        try {
            $service->stage($workspace, $snapshot);
            $this->fail('Changed build images must be rejected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('changed', $exception->getMessage());
        }
        Storage::disk('public')->put($app->icon, $png(1024, 1024));
        if (function_exists('imagewebp')) {
            $image = imagecreatetruecolor(1024, 1024);
            ob_start();
            imagewebp($image);
            $webp = (string) ob_get_clean();
            imagedestroy($image);
            Storage::disk('public')->put($app->icon, $webp);
            try {
                $service->check($app);
                $this->fail('A legacy WebP icon must be rejected even when its dimensions match.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('icon', $exception->errors());
            }
        }
    }

    public function test_queued_build_supplies_its_snapshotted_images_to_the_builder(): void
    {
        Storage::fake('public');
        Queue::fake();
        config(['clinicapps.simulate_build' => false]);
        [, $app] = $this->createClinicWithApp('Build Images', 'build-images', 'com.myclinic.buildimages', 'com.myclinic.buildimages');
        $png = static function (int $size): string {
            $image = imagecreatetruecolor($size, $size);
            ob_start();
            imagepng($image);
            $bytes = (string) ob_get_clean();
            imagedestroy($image);
            return $bytes;
        };
        Storage::disk('public')->put($app->icon, $png(1024));
        Storage::disk('public')->put($app->splash_screen, $png(2732));
        $service = new class(app(\App\Services\FileUploadService::class), app(\Modules\Clinic\Services\ClinicFeatureService::class)) extends ClinicAppService {
            protected function assertRealBuildReady(string $platform): void {}
        };
        Process::fake(function (PendingProcess $process) {
            $args = is_array($process->command) ? $process->command : [$process->command];
            if (in_array('clone', $args, true)) {
                File::makeDirectory(end($args).'/fastlane', 0755, true, true);
                File::put(end($args).'/fastlane/Fastfile', '# fixture');
            } else {
                $this->assertSame(1024, getimagesize($process->environment['CLINIC_ICON_PATH'])[0]);
                $this->assertSame(2732, getimagesize($process->environment['CLINIC_SPLASH_PATH'])[0]);
                $this->createBuildArchive($process->environment['ANDROID_OUTPUT_PATH'], 'android', 'fixture');
            }
            return Process::result();
        });
        $service->triggerBuild($app, 'android');
        $this->runQueuedBuild($service, $app->id);
        $built = $app->fresh();
        $this->assertSame('ready', $built->status);
        $this->assertArrayNotHasKey('_build_assets', $built->build_artifacts['config_payload']);
    }

    public function test_staged_clinic_png_preserves_transparency(): void
    {
        Storage::fake('public');
        $image = imagecreatetruecolor(2, 2);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 10, 20, 30, 127));
        ob_start();
        imagepng($image);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);
        Storage::disk('public')->put('icon.png', $bytes);
        Storage::disk('public')->put('splash.png', $bytes);
        $service = new class(app(\App\Services\FileUploadService::class), app(\Modules\Clinic\Services\ClinicFeatureService::class)) extends ClinicAppService {
            public function stage(string $workspace, array $assets): array { return $this->stageBuildAssets($workspace, $assets); }
        };
        $workspace = storage_path('app/test-transparent-clinic-assets');
        File::makeDirectory($workspace, 0755, true, true);
        $files = $service->stage($workspace, [
            'icon' => 'icon.png', 'icon_sha256' => hash('sha256', $bytes),
            'splash_screen' => 'splash.png', 'splash_screen_sha256' => hash('sha256', $bytes),
        ]);
        $staged = imagecreatefrompng($files['icon']);
        try {
            $this->assertSame(127, (imagecolorat($staged, 0, 0) >> 24) & 0x7f);
        } finally {
            imagedestroy($staged);
        }
    }

    public function test_artifact_retention_preserves_current_build_and_unrecognized_files(): void
    {
        config(['clinicapps.simulate_build' => true, 'clinicapps.artifact_retention_days' => 7]);
        [$clinic, $app] = $this->createClinicWithApp('Retention', 'retention', 'com.myclinic.retention', 'com.myclinic.retention');
        $service = app(ClinicAppService::class);
        $first = $service->triggerBuild($app, 'android');
        $oldPath = $first->build_artifacts['android_aab_path'];
        $collision = $service->generatePhysicalBuildArtifacts($first, 1, ['test' => 'collision'], 'android');
        $oldCollisionPath = $collision['android_aab_path'];
        $second = $service->triggerBuild($first, 'android');
        $currentPath = $second->build_artifacts['android_aab_path'];
        $unrecognizedPath = 'builds/'.$clinic->id.'/keep-me.txt';
        Storage::disk('local')->put($unrecognizedPath, 'preserve');
        foreach ([$oldPath, $oldCollisionPath, $currentPath, $unrecognizedPath] as $path) touch(Storage::disk('local')->path($path), time() - (10 * 86400));
        $service->pruneOldBuildArtifacts();
        $this->assertFalse(Storage::disk('local')->exists($oldPath));
        $this->assertFalse(Storage::disk('local')->exists($oldCollisionPath));
        $this->assertTrue(Storage::disk('local')->exists($currentPath));
        $this->assertTrue(Storage::disk('local')->exists($unrecognizedPath));
    }

    public function test_workspace_cleanup_skips_locked_builds_and_unrecognized_directories(): void
    {
        [$clinic, $app] = $this->createClinicWithApp('Workspace', 'workspace', 'com.myclinic.workspace', 'com.myclinic.workspace');
        $root = storage_path('app/tmp/build_sessions');
        $stale = $root.'/'.$clinic->id.'_1_11111111-1111-4111-8111-111111111111';
        $unknown = $root.'/other-directory';
        File::makeDirectory($stale, 0755, true, true);
        File::makeDirectory($unknown, 0755, true, true);
        touch($stale, time() - (3 * 86400));
        touch($unknown, time() - (3 * 86400));
        $service = app(ClinicAppService::class);
        $lock = \Illuminate\Support\Facades\Cache::lock($service->buildSessionLockKey($clinic->id, $app->id), 60);
        $this->assertTrue($lock->get());
        try {
            $service->pruneAbandonedBuildWorkspaces();
            $this->assertDirectoryExists($stale);
        } finally {
            $lock->release();
        }
        $service->pruneAbandonedBuildWorkspaces();
        $this->assertDirectoryDoesNotExist($stale);
        $this->assertDirectoryExists($unknown);
    }

    public function test_workspace_cleanup_does_not_follow_directory_links(): void
    {
        [$clinic] = $this->createClinicWithApp('Links', 'links', 'com.myclinic.links', 'com.myclinic.links');
        $session = storage_path('app/tmp/build_sessions/'.$clinic->id.'_1_11111111-1111-4111-8111-111111111111');
        $outside = storage_path('app/workspace-sentinel');
        File::makeDirectory($session, 0755, true, true);
        File::makeDirectory($outside, 0755, true, true);
        File::put($outside.'/sentinel.txt', 'keep');
        if (PHP_OS_FAMILY === 'Windows') {
            $linked = Process::run(['cmd.exe', '/c', 'mklink', '/J', str_replace('/', '\\', $session.'\\external-link'), str_replace('/', '\\', $outside)])->successful();
        } else {
            $linked = @symlink($outside, $session.'/external-link');
        }
        if (! $linked) {
            File::deleteDirectory($outside);
            $this->markTestSkipped('Directory links are unavailable on this host.');
        }
        try {
            touch($session, time() - (3 * 86400));
            app(ClinicAppService::class)->pruneAbandonedBuildWorkspaces();
            $this->assertSame('keep', File::get($outside.'/sentinel.txt'));
            $this->assertDirectoryDoesNotExist($session);
        } finally {
            File::deleteDirectory($outside);
        }
    }

    public function test_busy_build_runner_releases_the_job_without_failing_it(): void
    {
        config(['clinicapps.allow_parallel_builds' => false]);
        $lock = \Illuminate\Support\Facades\Cache::lock('clinic_app_build_runner', 60);
        $this->assertTrue($lock->get());
        try {
            $job = (new BuildClinicAppJob(100, 1, 'android'))->withFakeQueueInteractions();
            $job->handle(app(ClinicAppService::class));
            $job->assertReleased(30);
            $job->assertNotFailed();
        } finally {
            $lock->release();
        }
    }

    public function test_busy_clinic_lock_releases_new_build_after_manual_reset(): void
    {
        config(['clinicapps.allow_parallel_builds' => true]);
        [$clinic, $app] = $this->createClinicWithApp('Lock', 'lock-test', 'com.myclinic.locktest', 'com.myclinic.locktest');
        $app->update(['status' => 'building', 'build_number' => 2]);
        $service = app(ClinicAppService::class);
        $lock = \Illuminate\Support\Facades\Cache::lock($service->buildSessionLockKey($clinic->id, $app->id), 60);
        $this->assertTrue($lock->get());
        try {
            $job = (new BuildClinicAppJob($app->id, 2, 'android', [], $clinic->id))->withFakeQueueInteractions();
            $job->handle($service);
            $job->assertReleased(30);
            $this->assertSame('building', $app->fresh()->status);
        } finally {
            $lock->release();
        }
    }

    public function test_jobs_never_change_another_clinics_build_or_use_a_missing_clinic(): void
    {
        [$clinicA] = $this->createClinicWithApp('Clinic A', 'tenant-a', 'com.myclinic.tenanta', 'com.myclinic.tenanta');
        [$clinicB, $appB] = $this->createClinicWithApp('Clinic B', 'tenant-b', 'com.myclinic.tenantb', 'com.myclinic.tenantb');
        $appB->update(['status' => 'building', 'build_number' => 3]);
        $service = app(ClinicAppService::class);
        Process::fake();
        foreach ([$clinicA->id, $clinicB->id + 100000] as $wrongClinicId) {
            $service->processQueuedRealBuild($appB->id, 3, 'android', [], $wrongClinicId);
            $service->handleQueuedBuildFailure($appB->id, 3, new \RuntimeException('wrong tenant'), $wrongClinicId);
            $this->assertSame('building', $appB->fresh()->status);
            $this->assertNull($appB->fresh()->build_started_at);
        }
        Process::assertNothingRan();
    }

    public function test_real_git_checkout_and_child_process_use_isolated_workspace_and_environment(): void
    {
        if (PHP_OS_FAMILY !== 'Windows' || ! (new \Symfony\Component\Process\ExecutableFinder())->find('git')) {
            $this->markTestSkipped('This fixture exercises the Windows Git and process boundary.');
        }
        $fixture = storage_path('app/clinic-build-integration-fixture');
        $project = $fixture.'/template';
        $bin = $fixture.'/bin';
        File::makeDirectory($project.'/fastlane', 0755, true, true);
        File::makeDirectory($bin, 0755, true, true);
        File::put($project.'/fastlane/Fastfile', '# committed fixture');
        $this->createBuildArchive($bin.'/fixture.aab', 'android', 'fixture-bundle');
        File::put($bin.'/fastlane.bat', implode("\r\n", [
            '@echo off',
            'if defined CLINIC_BUILD_PRIVATE_SENTINEL (echo sentinel>"%~dp0result.txt" & exit /b 31)',
            'if not exist "fastlane\\Fastfile" (echo fastfile>"%~dp0result.txt" & exit /b 32)',
            'if not exist "%CLINIC_CONFIG_PATH%" (echo config>"%~dp0result.txt" & exit /b 33)',
            'if not exist "%CLINIC_JSON_PATH%" (echo json>"%~dp0result.txt" & exit /b 34)',
            'if exist "poison.txt" (echo poison>"%~dp0result.txt" & exit /b 35)',
            'copy /Y "%~dp0fixture.aab" "%ANDROID_OUTPUT_PATH%" >nul',
            'exit /b 0',
        ]));
        $oldPath = getenv('PATH');
        // Symfony caches executable lookups process-wide; earlier tests use a different Fastlane fixture.
        $executables = new \ReflectionProperty(\Symfony\Component\Process\Process::class, 'executables');
        $previousExecutables = $executables->getValue();
        $executables->setValue(null, []);
        try {
            foreach ([
                ['git', 'init', '-q'],
                ['git', 'add', 'fastlane/Fastfile'],
                ['git', '-c', 'user.name=Fixture', '-c', 'user.email=fixture@example.invalid', '-c', 'commit.gpgsign=false', 'commit', '-q', '-m', 'fixture'],
            ] as $command) {
                $result = Process::path($project)->timeout(30)->run($command);
                $this->assertTrue($result->successful(), 'Unable to create the isolated Git fixture.');
            }
            File::put($project.'/poison.txt', 'untracked fixture');
            putenv('PATH='.$bin.PATH_SEPARATOR.$oldPath);
            putenv('CLINIC_BUILD_PRIVATE_SENTINEL=must-not-reach-child');
            $service = $this->fakeRealBuildEnvironment();
            config(['clinicapps.build_project_path' => $project, 'clinicapps.build_tool_paths' => [$bin]]);
            [$clinic, $app] = $this->createClinicWithApp('Real Process', 'real-process', 'com.myclinic.realprocess', 'com.myclinic.realprocess');
            $service->triggerBuild($app, 'android');
            $this->runQueuedBuild($service, $app->id);
            $built = $app->fresh();
            $this->assertSame('ready', $built->status, (string) $built->build_logs.' Fixture: '.(is_file($bin.'/result.txt') ? File::get($bin.'/result.txt') : 'not started'));
            $this->assertSame('fixture-bundle', $this->artifactMarker($built->build_artifacts['android_aab_path']));
            $this->assertEmpty(File::directories(storage_path('app/tmp/build_sessions')));
        } finally {
            $executables->setValue(null, $previousExecutables);
            putenv('PATH='.$oldPath);
            putenv('CLINIC_BUILD_PRIVATE_SENTINEL');
            foreach (File::allFiles($fixture, true) as $file) @chmod($file->getPathname(), 0666);
            File::deleteDirectory($fixture);
        }
    }

    public function test_queued_build_uses_its_original_snapshot_after_clinic_data_changes(): void
    {
        $service = $this->fakeRealBuildEnvironment();
        [$clinic, $app] = $this->createClinicWithApp('Snapshot', 'snapshot-original', 'com.myclinic.snapshot', 'com.myclinic.snapshot');
        $service->triggerBuild($app, 'android');
        $clinic->update(['slug' => 'snapshot-renamed']);
        $app->update(['app_name' => 'Changed Name', 'version' => '2.0.0', 'primary_color' => '#abcdef', 'secondary_color' => '#123456']);
        $captured = [];
        Process::fake(function (PendingProcess $process) use (&$captured) {
            $args = is_array($process->command) ? $process->command : [$process->command];
            if (in_array('clone', $args, true)) {
                File::makeDirectory(end($args).'/fastlane', 0755, true, true);
                File::put(end($args).'/fastlane/Fastfile', '# fixture');
            } else {
                $captured = require $process->environment['CLINIC_CONFIG_PATH'];
                $this->createBuildArchive($process->environment['ANDROID_OUTPUT_PATH'], 'android', 'snapshot-fixture');
            }
            return Process::result();
        });
        $this->runQueuedBuild($service, $app->id);
        $this->assertSame('ready', $app->fresh()->status);
        $this->assertSame('Snapshot App', $captured['app_name']);
        $this->assertSame('snapshot_original', $captured['clinic_slug']);
        $this->assertSame('1.2.0', $captured['version']);
        $this->assertSame('#0875D1', $captured['primary_color']);
        $this->assertSame('', $captured['secondary_color']);
        $this->assertStringEndsWith('snapshot_original_v1.2.0_b1.aab', $app->fresh()->build_artifacts['android_aab_path']);
        $this->actingAs($this->admin, 'web')->get(route('admin.clinic-apps.show', $app))->assertOk()
            ->assertSeeText(__('apps.artifact_version_mismatch', ['built' => '1.2.0', 'current' => '2.0.0']));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/private/builds'));
        File::deleteDirectory(storage_path('app/tmp/build_sessions'));

        parent::tearDown();
    }

    protected function createClinicWithApp(string $name, string $slug, string $package, string $bundle): array
    {
        $clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'name' => $name,
            'slug' => $slug,
            'doctor_name' => 'Dr. '.$name,
            'doctor_phone' => '010'.random_int(10000000, 99999999),
            'primary_color' => '#0875D1',
            'status' => 'active',
            'app_type' => 'white_label',
        ]);

        $app = ClinicApp::create([
            'clinic_id' => $clinic->id,
            'app_name' => $name.' App',
            'primary_color' => '#0875D1',
            'icon' => 'test/icon.png',
            'splash_screen' => 'test/splash.png',
            'android_package_name' => $package,
            'ios_bundle_id' => $bundle,
            'version' => '1.2.0',
            'build_number' => 0,
            'status' => 'draft',
        ]);

        return [$clinic, $app];
    }

    public function test_env_example_and_default_config_keep_simulate_build_off(): void
    {
        // A delivery-ready default: simulated builds (fake artifacts marked
        // "ready") must never be the shipping default for a fresh install.
        $envExample = file_get_contents(base_path('.env.example'));
        $this->assertNotFalse($envExample);
        $this->assertStringContainsString('CLINIC_APPS_SIMULATE_BUILD=false', $envExample);

        config()->offsetUnset('clinicapps.simulate_build');
        $this->assertFalse((bool) config('clinicapps.simulate_build', false));
    }

    public function test_simulated_builds_are_disabled_in_production(): void
    {
        [$clinic, $app] = $this->createClinicWithApp(
            'Sim Guard Clinic',
            'sim-guard-clinic',
            'com.myclinic.simguard',
            'com.myclinic.simguard.ios'
        );

        config(['clinicapps.simulate_build' => true]);
        app()->instance('env', 'production');

        $this->expectException(ValidationException::class);
        app(ClinicAppService::class)->triggerBuild($app, 'android');
    }

    public function test_real_build_dispatches_async_job_and_blocks_duplicate_triggers(): void
    {
        $this->fakeRealBuildEnvironment();

        [, $app] = $this->createClinicWithApp(
            'Al Noor Clinic',
            'al-noor-clinic',
            'com.myclinic.alnoor',
            'com.myclinic.alnoor.ios'
        );

        $response = $this->actingAs($this->admin, 'web')
            ->postJson(route('admin.clinic-apps.trigger-build', $app), [
                'platform' => 'android',
            ], ['X-Requested-With' => 'XMLHttpRequest']);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'app' => [
                    'id' => $app->id,
                    'status' => 'building',
                    'build_number' => 1,
                ],
            ]);

        Queue::assertPushedOn(config('clinicapps.build_queue', 'builds'), BuildClinicAppJob::class, function (BuildClinicAppJob $job) use ($app): bool {
            return $job->clinicAppId === $app->id
                && $job->buildNumber === 1
                && $job->targetPlatform === 'android';
        });

        // Second build trigger while already building must be rejected.
        $this->expectException(ValidationException::class);
        try {
            app(ClinicAppService::class)->triggerBuild($app->fresh(), 'android');
        } finally {
            Queue::assertPushed(BuildClinicAppJob::class, 1);
        }
    }

    public function test_real_build_executes_fastlane_outside_db_transaction_with_isolated_outputs(): void
    {
        $service = $this->fakeRealBuildEnvironment();

        [$clinic, $app] = $this->createClinicWithApp(
            'Al Shifa Clinic',
            'al-shifa-clinic',
            'com.myclinic.alshifa',
            'com.myclinic.alshifa.ios'
        );

        $baselineTransactionLevel = DB::transactionLevel();
        $observedTransactionLevels = [];
        $observedOutputPaths = [];
        putenv('CLINIC_BUILD_TEST_PRIVATE=sentinel-value');
        putenv('MATCH_PASSWORD=signing-test-value');
        putenv('ANDROID_KEYSTORE_FILE=fixture-keystore');
        $buildTools = storage_path('app/test-build-tools');
        File::makeDirectory($buildTools, 0755, true, true);
        config([
            'clinicapps.build_signing_env' => ['MATCH_PASSWORD', 'ANDROID_KEYSTORE_FILE'],
            'clinicapps.build_tool_paths' => [$buildTools],
            'nativephp.android.trusted_origin' => 'https://backend.example.org',
        ]);

        Process::fake(function (PendingProcess $process) use (&$observedTransactionLevels, &$observedOutputPaths, $buildTools) {
            $commandArgs = is_array($process->command) ? $process->command : [$process->command];
            $this->assertFalse($process->environment['CLINIC_BUILD_TEST_PRIVATE']);
            $this->assertStringStartsWith(realpath($buildTools).PATH_SEPARATOR, $process->environment['PATH']);
            if (in_array('clone', $commandArgs, true)) {
                $this->assertFalse($process->environment['MATCH_PASSWORD']);
                $this->assertFalse($process->environment['ANDROID_KEYSTORE_FILE']);
                File::makeDirectory(end($commandArgs), 0755, true, true);
                File::makeDirectory(end($commandArgs).'/fastlane', 0755, true, true);
                File::put(end($commandArgs).'/fastlane/Fastfile', '# fixture');
                return Process::result();
            }
            $this->assertSame('signing-test-value', $process->environment['MATCH_PASSWORD']);
            $this->assertSame('fixture-keystore', $process->environment['ANDROID_KEYSTORE_FILE']);
            $this->assertSame('https://backend.example.org', $process->environment['NATIVEPHP_ANDROID_TRUSTED_ORIGIN']);
            $this->assertStringStartsWith($process->environment['BUILD_WORKSPACE_DIR'], $process->environment['COMPOSER_HOME']);
            $this->assertStringStartsWith($process->environment['BUILD_WORKSPACE_DIR'], $process->environment['npm_config_userconfig']);
            $observedTransactionLevels[] = DB::transactionLevel();
            $env = $process->environment;

            if (in_array('android', $commandArgs, true)) {
                $observedOutputPaths['android'] = $env['ANDROID_OUTPUT_PATH'];
                $this->createBuildArchive($env['ANDROID_OUTPUT_PATH'], 'android', 'REAL_AAB_PAYLOAD_AL_SHIFA');
            }

            if (in_array('ios', $commandArgs, true)) {
                $observedOutputPaths['ios'] = $env['IOS_OUTPUT_PATH'];
                $this->createBuildArchive($env['IOS_OUTPUT_PATH'], 'ios', 'REAL_IPA_PAYLOAD_AL_SHIFA');
            }

            return Process::result(output: 'Fastlane build succeeded');
        });

        $service->triggerBuild($app, 'both');
        try {
            $this->runQueuedBuild($service, $app->id);
        } finally {
            putenv('CLINIC_BUILD_TEST_PRIVATE');
            putenv('MATCH_PASSWORD');
            putenv('ANDROID_KEYSTORE_FILE');
        }
        $updatedApp = $app->fresh();

        $this->assertSame('ready', $updatedApp->status);
        $this->assertSame(1, $updatedApp->build_number);
        $this->assertSame(
            route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'aab', 'clinic_id' => $clinic->id]),
            $updatedApp->build_artifacts['android_aab_url'] ?? null
        );
        $this->assertSame(
            route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'ipa', 'clinic_id' => $clinic->id]),
            $updatedApp->build_artifacts['ios_ipa_url'] ?? null
        );
        $this->assertSame(
            route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'json', 'clinic_id' => $clinic->id]),
            $updatedApp->build_artifacts['config_json_url'] ?? null
        );
        $this->assertCount(2, $observedTransactionLevels);
        foreach ($observedTransactionLevels as $level) {
            $this->assertSame($baselineTransactionLevel, $level, 'Fastlane must never run inside a transaction opened by triggerBuild().');
        }

        $normalizedAndroidPath = str_replace('\\', '/', $observedOutputPaths['android']);
        $this->assertStringContainsString("build_sessions/{$clinic->id}_1_", $normalizedAndroidPath);
        $this->assertStringEndsWith('al_shifa_clinic_v1.2.0_b1.aab', $normalizedAndroidPath);
        $this->assertStringEndsWith('al_shifa_clinic_v1.2.0_b1.ipa', str_replace('\\', '/', $observedOutputPaths['ios']));

        // Temporary session workspace must be cleaned up.
        $this->assertEmpty(File::directories(storage_path('app/tmp/build_sessions')));

        // Artifacts must be downloadable with exact clinic-specific contents.
        $aabDownload = $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'aab']));
        $aabDownload->assertStatus(200);
        $this->assertSame('REAL_AAB_PAYLOAD_AL_SHIFA', $this->artifactMarker($updatedApp->build_artifacts['android_aab_path']));
        $this->assertSame(Storage::disk('local')->get($updatedApp->build_artifacts['android_aab_path']), $aabDownload->streamedContent());

        $jsonDownload = $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'json']));
        $jsonDownload->assertStatus(200);
        $decodedJson = json_decode($jsonDownload->streamedContent(), true);
        $this->assertSame($clinic->id, $decodedJson['clinic_id']);
        $this->assertSame('al-shifa-clinic', $decodedJson['clinic_slug']);

        // Real AAB must still retain its real bytes after downloading config JSON.
        $aabReDownload = $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'type' => 'aab']));
        $aabReDownload->assertStatus(200);
        $this->assertSame(Storage::disk('local')->get($updatedApp->build_artifacts['android_aab_path']), $aabReDownload->streamedContent());
    }

    public function test_concurrent_clinic_builds_never_collide_or_swap_artifacts_even_if_shared_output_exists(): void
    {
        $service = $this->fakeRealBuildEnvironment();
        config(['clinicapps.allow_parallel_builds' => true]);

        // Use a temp project root that contains legacy shared output files to prove they are ignored.
        $fakeProjectRoot = storage_path('app/tmp/build_sessions/fake_shared_project_root');
        File::makeDirectory($fakeProjectRoot.'/android/app/build/outputs/bundle/release', 0755, true, true);
        File::makeDirectory($fakeProjectRoot.'/ios/build', 0755, true, true);
        file_put_contents($fakeProjectRoot.'/android/app/build/outputs/bundle/release/app-release.aab', 'POISONED_SHARED_AAB');
        file_put_contents($fakeProjectRoot.'/ios/build/App.ipa', 'POISONED_SHARED_IPA');
        config(['clinicapps.build_project_path' => $fakeProjectRoot]);

        [$clinicA, $appA] = $this->createClinicWithApp('Alpha Clinic', 'alpha-clinic', 'com.myclinic.alpha', 'com.myclinic.alpha.ios');
        [$clinicB, $appB] = $this->createClinicWithApp('Beta Clinic', 'beta-clinic', 'com.myclinic.beta', 'com.myclinic.beta.ios');

        $overlapped = false;
        Process::fake(function (PendingProcess $process) use ($service, $appB, &$overlapped) {
            $commandArgs = is_array($process->command) ? $process->command : [$process->command];
            if (in_array('clone', $commandArgs, true)) {
                File::makeDirectory(end($commandArgs), 0755, true, true);
                File::makeDirectory(end($commandArgs).'/fastlane', 0755, true, true);
                File::put(end($commandArgs).'/fastlane/Fastfile', '# fixture');
                return Process::result();
            }
            $env = $process->environment;
            $slug = $env['CLINIC_SLUG'];
            if ($slug === 'alpha_clinic' && ! $overlapped) {
                // Run B while A's isolated workspace and build lock are still live.
                $overlapped = true;
                $this->runQueuedBuild($service, $appB->id);
            }

            if (in_array('android', $commandArgs, true)) {
                $this->createBuildArchive($env['ANDROID_OUTPUT_PATH'], 'android', "AAB_FOR_{$slug}");
            }
            if (in_array('ios', $commandArgs, true)) {
                $this->createBuildArchive($env['IOS_OUTPUT_PATH'], 'ios', "IPA_FOR_{$slug}");
            }

            return Process::result(output: "Built {$slug}");
        });

        try {
            $service->triggerBuild($appA, 'both');
            $service->triggerBuild($appB, 'both');
            $this->runQueuedBuild($service, $appA->id);
            $builtA = $appA->fresh();
            $builtB = $appB->fresh();

            $this->assertTrue($overlapped);
            $this->assertSame('ready', $builtA->status);
            $this->assertSame('ready', $builtB->status);

            $aabA = $this->artifactMarker("builds/{$clinicA->id}/alpha_clinic_v1.2.0_b1.aab");
            $ipaA = $this->artifactMarker("builds/{$clinicA->id}/alpha_clinic_v1.2.0_b1.ipa");
            $aabB = $this->artifactMarker("builds/{$clinicB->id}/beta_clinic_v1.2.0_b1.aab");
            $ipaB = $this->artifactMarker("builds/{$clinicB->id}/beta_clinic_v1.2.0_b1.ipa");

            $this->assertSame('AAB_FOR_alpha_clinic', $aabA);
            $this->assertSame('IPA_FOR_alpha_clinic', $ipaA);
            $this->assertSame('AAB_FOR_beta_clinic', $aabB);
            $this->assertSame('IPA_FOR_beta_clinic', $ipaB);
        } finally {
            File::deleteDirectory($fakeProjectRoot);
        }
    }

    public function test_missing_isolated_output_or_job_failure_marks_failed_and_never_fabricates_real_binary(): void
    {
        $service = $this->fakeRealBuildEnvironment();

        [, $app] = $this->createClinicWithApp(
            'Missing Output Clinic',
            'missing-output-clinic',
            'com.myclinic.missing',
            'com.myclinic.missing.ios'
        );

        // Fastlane exits 0 without creating the expected isolated output file.
        Process::fake(function (PendingProcess $process) {
            $args = is_array($process->command) ? $process->command : [$process->command];
            if (in_array('clone', $args, true)) {
                File::makeDirectory(end($args).'/fastlane', 0755, true, true);
                File::put(end($args).'/fastlane/Fastfile', '# fixture');
            }
            return Process::result(output: 'Did nothing');
        });

        $service->triggerBuild($app, 'android');
        $this->runQueuedBuild($service, $app->id);
        $updatedApp = $app->fresh();

        $this->assertSame('failed', $updatedApp->status);
        $this->assertStringContainsString('Android build did not produce isolated artifact', (string) $updatedApp->build_logs);

        // Even if status were manually set to ready, real mode must return 404 rather than synthesizing simulated text.
        $updatedApp->update(['status' => 'ready']);
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinic-apps.download-artifact', ['clinic_app' => $updatedApp->id, 'type' => 'aab']))
            ->assertStatus(404);

        // Simulate worker timeout/crash via BuildClinicAppJob::failed().
        $updatedApp->update(['status' => 'building', 'build_number' => 2]);
        $job = new BuildClinicAppJob($updatedApp->id, 2, 'both', [], $updatedApp->clinic_id);
        $job->failed(new \RuntimeException('Worker exceeded timeout'));

        $recovered = $updatedApp->fresh();
        $this->assertSame('failed', $recovered->status);
        $this->assertStringContainsString('Worker exceeded timeout', (string) $recovered->build_logs);
    }

    public function test_both_platform_build_keeps_successful_android_artifact_when_ios_fails(): void
    {
        $service = $this->fakeRealBuildEnvironment();
        [$clinic, $app] = $this->createClinicWithApp('Partial', 'partial', 'com.myclinic.partial', 'com.myclinic.partial');
        Process::fake(function (PendingProcess $process) {
            $args = is_array($process->command) ? $process->command : [$process->command];
            if (in_array('clone', $args, true)) {
                File::makeDirectory(end($args).'/fastlane', 0755, true, true);
                File::put(end($args).'/fastlane/Fastfile', '# fixture');
            } elseif (in_array('android', $args, true)) {
                $this->createBuildArchive($process->environment['ANDROID_OUTPUT_PATH'], 'android', 'successful-android-bundle');
            } elseif (in_array('ios', $args, true)) {
                return Process::result(exitCode: 1);
            }
            return Process::result();
        });
        $service->triggerBuild($app, 'both');
        $this->runQueuedBuild($service, $app->id);
        $built = $app->fresh();
        $this->assertSame('failed', $built->status);
        $this->assertSame(['ios'], $built->build_artifacts['failed_platforms']);
        $this->assertArrayNotHasKey('ios_ipa_url', $built->build_artifacts);
        $this->assertSame('successful-android-bundle', $this->artifactMarker($built->build_artifacts['android_aab_path']));
        $this->actingAs($this->admin, 'web')->get(route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'clinic_id' => $clinic->id, 'type' => 'aab']))->assertOk();
    }

    public function test_failed_platform_build_logs_redacted_process_output_tail(): void
    {
        $service = $this->fakeRealBuildEnvironment();
        [, $app] = $this->createClinicWithApp('Diag', 'diag', 'com.myclinic.diag', 'com.myclinic.diag');
        $secret = 'build-test-signing-pass-123';
        putenv("ANDROID_KEYSTORE_PASSWORD={$secret}");
        config(['clinicapps.build_signing_env' => ['ANDROID_KEYSTORE_PASSWORD']]);
        Process::fake(function (PendingProcess $process) use ($secret) {
            $args = is_array($process->command) ? $process->command : [$process->command];
            if (in_array('clone', $args, true)) {
                File::makeDirectory(end($args).'/fastlane', 0755, true, true);
                File::put(end($args).'/fastlane/Fastfile', '# fixture');
            } elseif (in_array('android', $args, true)) {
                return Process::result(output: "Gradle started\nkeystore password {$secret} rejected", errorOutput: 'Execution failed for task :app:bundleRelease', exitCode: 1);
            }
            return Process::result();
        });
        Log::spy();
        try {
            $service->triggerBuild($app, 'android');
            $this->runQueuedBuild($service, $app->id);
        } finally {
            putenv('ANDROID_KEYSTORE_PASSWORD');
        }
        $this->assertSame('failed', $app->fresh()->status);
        Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context = []) use ($secret, $app): bool {
            return $message === 'Clinic app android build process failed.'
                && $context['app_id'] === $app->id
                && $context['exit_code'] === 1
                && str_contains($context['output_tail'], 'Execution failed for task :app:bundleRelease')
                && str_contains($context['output_tail'], '[REDACTED]')
                && ! str_contains($context['output_tail'], $secret);
        })->once();
        $this->assertStringNotContainsString($secret, (string) $app->fresh()->build_logs);
    }

    public function test_both_platform_build_keeps_successful_ios_artifact_when_android_fails(): void
    {
        $service = $this->fakeRealBuildEnvironment();
        [$clinic, $app] = $this->createClinicWithApp('Partial iOS', 'partial-ios', 'com.myclinic.partialios', 'com.myclinic.partialios');
        Process::fake(function (PendingProcess $process) {
            $args = is_array($process->command) ? $process->command : [$process->command];
            if (in_array('clone', $args, true)) {
                File::makeDirectory(end($args).'/fastlane', 0755, true, true);
                File::put(end($args).'/fastlane/Fastfile', '# fixture');
            } elseif (in_array('android', $args, true)) {
                return Process::result(exitCode: 1);
            } elseif (in_array('ios', $args, true)) {
                $this->createBuildArchive($process->environment['IOS_OUTPUT_PATH'], 'ios', 'successful-ios-bundle');
            }
            return Process::result();
        });
        $service->triggerBuild($app, 'both');
        $this->runQueuedBuild($service, $app->id);
        $built = $app->fresh();
        $this->assertSame('failed', $built->status);
        $this->assertSame(['android'], $built->build_artifacts['failed_platforms']);
        $this->assertArrayNotHasKey('android_aab_url', $built->build_artifacts);
        $this->assertSame('successful-ios-bundle', $this->artifactMarker($built->build_artifacts['ios_ipa_path']));
        $this->actingAs($this->admin, 'web')->get(route('admin.clinic-apps.download-artifact', ['clinic_app' => $app->id, 'clinic_id' => $clinic->id, 'type' => 'ipa']))->assertOk();
    }

    public function test_real_build_rejects_non_archive_output_even_if_fastlane_exits_successfully(): void
    {
        $service = $this->fakeRealBuildEnvironment();
        [, $app] = $this->createClinicWithApp('Invalid Binary', 'invalid-binary', 'com.myclinic.invalidbinary', 'com.myclinic.invalidbinary');
        Process::fake(function (PendingProcess $process) {
            $args = is_array($process->command) ? $process->command : [$process->command];
            if (in_array('clone', $args, true)) {
                File::makeDirectory(end($args).'/fastlane', 0755, true, true);
                File::put(end($args).'/fastlane/Fastfile', '# fixture');
            } else {
                file_put_contents($process->environment['ANDROID_OUTPUT_PATH'], 'not a real archive');
            }
            return Process::result();
        });
        $service->triggerBuild($app, 'android');
        $this->runQueuedBuild($service, $app->id);
        $built = $app->fresh();
        $this->assertSame('failed', $built->status);
        $this->assertEmpty($built->build_artifacts);
    }

    public function test_real_build_rejects_an_output_directory_link_outside_its_workspace(): void
    {
        $service = $this->fakeRealBuildEnvironment();
        [, $app] = $this->createClinicWithApp('Linked Output', 'linked-output', 'com.myclinic.linkedoutput', 'com.myclinic.linkedoutput');
        $external = storage_path('app/linked-output-fixture');
        $testRoot = realpath(storage_path('app'));
        $this->assertNotFalse($testRoot);
        $this->assertStringStartsWith($testRoot.DIRECTORY_SEPARATOR, dirname($external).DIRECTORY_SEPARATOR);
        File::makeDirectory($external, 0755, true, true);
        $linked = false;
        $externalFile = null;
        Process::fake(function (PendingProcess $process) use ($external, &$linked, &$externalFile) {
            $args = is_array($process->command) ? $process->command : [$process->command];
            if (in_array('clone', $args, true)) {
                File::makeDirectory(end($args).'/fastlane', 0755, true, true);
                File::put(end($args).'/fastlane/Fastfile', '# fixture');
                return Process::result();
            }
            $outputFile = $process->environment['ANDROID_OUTPUT_PATH'];
            $outputDir = dirname($outputFile);
            $externalFile = $external.DIRECTORY_SEPARATOR.basename($outputFile);
            $this->createBuildArchive($externalFile, 'android', 'outside');
            if (! @rmdir($outputDir)) return Process::result(exitCode: 1);
            if (PHP_OS_FAMILY === 'Windows') {
                $command = new \Symfony\Component\Process\Process(['cmd.exe', '/c', 'mklink', '/J', str_replace('/', '\\', $outputDir), str_replace('/', '\\', $external)]);
                $command->run();
                $linked = $command->isSuccessful();
            } else {
                $linked = @symlink($external, $outputDir);
            }
            return Process::result(exitCode: $linked ? 0 : 1);
        });
        try {
            $service->triggerBuild($app, 'android');
            $this->runQueuedBuild($service, $app->id);
            if (! $linked) $this->markTestSkipped('Directory links are unavailable on this host.');
            $built = $app->fresh();
            $this->assertSame('failed', $built->status);
            $this->assertEmpty($built->build_artifacts);
            $this->assertFileExists($externalFile);
        } finally {
            File::deleteDirectory($external);
        }
    }

    public function test_simulated_build_and_download_work_consistently_with_hyphenated_slugs(): void
    {
        config(['clinicapps.simulate_build' => true]);

        [, $app] = $this->createClinicWithApp(
            'Hyphen Clinic',
            'dr-ahmed-dental',
            'com.myclinic.drahmed',
            'com.myclinic.drahmed.ios'
        );

        $built = app(ClinicAppService::class)->triggerBuild($app, 'both');

        $this->assertSame('ready', $built->status);
        $this->assertSame(1, $built->build_number);
        $this->assertArrayHasKey('android_aab_url', $built->build_artifacts);
        $this->assertArrayHasKey('ios_ipa_url', $built->build_artifacts);
        $this->assertArrayHasKey('config_json_url', $built->build_artifacts);
        $this->assertSame(
            route('admin.clinic-apps.download-artifact', ['clinic_app' => $built->id, 'type' => 'aab', 'clinic_id' => $built->clinic_id]),
            $built->build_artifacts['android_aab_url']
        );
        $this->assertSame(
            route('admin.clinic-apps.download-artifact', ['clinic_app' => $built->id, 'type' => 'ipa', 'clinic_id' => $built->clinic_id]),
            $built->build_artifacts['ios_ipa_url']
        );
        $this->assertSame(
            route('admin.clinic-apps.download-artifact', ['clinic_app' => $built->id, 'type' => 'json', 'clinic_id' => $built->clinic_id]),
            $built->build_artifacts['config_json_url']
        );

        $this->actingAs($this->admin, 'web')
            ->get($built->build_artifacts['android_aab_url'])
            ->assertStatus(200);
    }

    public function test_repeated_build_artifacts_preserve_existing_files(): void
    {
        [, $app] = $this->createClinicWithApp('Collision', 'collision', 'com.myclinic.collision', 'com.myclinic.collision');
        $service = app(ClinicAppService::class);
        $first = $service->generatePhysicalBuildArtifacts($app, 1, ['test' => 'first'], 'android');
        $original = \Illuminate\Support\Facades\Storage::disk('local')->get($first['android_aab_path']);
        $second = $service->generatePhysicalBuildArtifacts($app, 1, ['test' => 'second'], 'android');

        $this->assertNotSame($first['android_aab_path'], $second['android_aab_path']);
        $this->assertNotSame($first['config_json_path'], $second['config_json_path']);
        $this->assertSame($original, \Illuminate\Support\Facades\Storage::disk('local')->get($first['android_aab_path']));
        $this->assertSame('first', json_decode(\Illuminate\Support\Facades\Storage::disk('local')->get($first['config_json_path']), true)['test']);
        $this->assertSame('second', json_decode(\Illuminate\Support\Facades\Storage::disk('local')->get($second['config_json_path']), true)['test']);
        $app->build_artifacts = $second;
        $this->assertSame(200, $service->downloadArtifact($app, 'aab')->getStatusCode());
    }

    public function test_artifact_collision_with_a_hard_link_does_not_modify_its_target(): void
    {
        [, $app] = $this->createClinicWithApp('Hardlink', 'hardlink', 'com.myclinic.hardlink', 'com.myclinic.hardlink');
        $service = app(ClinicAppService::class);
        $first = $service->generatePhysicalBuildArtifacts($app, 1, [], 'android');
        $disk = Storage::disk('local');
        $sentinel = $disk->path('hardlink-sentinel.txt');
        $disk->put('hardlink-sentinel.txt', 'preserve this file');
        $collision = $disk->path($first['android_aab_path']);
        $this->assertTrue(unlink($collision));
        if (! @link($sentinel, $collision)) $this->markTestSkipped('Hard links are unavailable on this filesystem.');

        $second = $service->generatePhysicalBuildArtifacts($app, 1, [], 'android');
        $this->assertNotSame($first['android_aab_path'], $second['android_aab_path']);
        $this->assertSame('preserve this file', file_get_contents($sentinel));
        $app->build_artifacts = $second;
        $this->assertSame(200, $service->downloadArtifact($app, 'aab')->getStatusCode());
    }

    public function test_storage_failure_does_not_mark_simulated_build_ready(): void
    {
        config(['clinicapps.simulate_build' => true]);
        [, $app] = $this->createClinicWithApp('Write Failure', 'write-failure', 'com.myclinic.writefailure', 'com.myclinic.writefailure');
        $existing = app(ClinicAppService::class)->generatePhysicalBuildArtifacts($app, 1, ['existing' => true], 'android');
        $directory = 'builds/'.$app->clinic_id;
        $before = Storage::disk('local')->files($directory);
        $original = Storage::disk('local')->get($existing['android_aab_path']);
        $service = new class(app(\App\Services\FileUploadService::class), app(\Modules\Clinic\Services\ClinicFeatureService::class)) extends ClinicAppService {
            private int $writes = 0;

            protected function persistPrivateBuildArtifact(int $clinicId, string $filename, string $content, bool $sourceFile = false): string
            {
                if (++$this->writes === 2) throw new \RuntimeException('Simulated storage failure');
                return parent::persistPrivateBuildArtifact($clinicId, $filename, $content, $sourceFile);
            }
        };
        $initialStatus = $app->status;
        $initialBuildNumber = $app->build_number;
        try {
            $service->triggerBuild($app, 'android');
            $this->fail('A failed write must fail the build.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated storage failure', $exception->getMessage());
        }
        $this->assertSame($initialStatus, $app->fresh()->status);
        $this->assertSame($initialBuildNumber, $app->fresh()->build_number);
        $this->assertEqualsCanonicalizing($before, Storage::disk('local')->files($directory));
        $this->assertSame($original, Storage::disk('local')->get($existing['android_aab_path']));
    }

    public function test_real_build_storage_failure_removes_only_its_new_artifacts(): void
    {
        [, $app] = $this->createClinicWithApp('Real Write Failure', 'real-write-failure', 'com.myclinic.realwrite', 'com.myclinic.realwrite');
        $existing = app(ClinicAppService::class)->generatePhysicalBuildArtifacts($app, 1, ['existing' => true], 'android');
        $directory = 'builds/'.$app->clinic_id;
        $before = Storage::disk('local')->files($directory);
        $original = Storage::disk('local')->get($existing['android_aab_path']);
        $service = new class(app(\App\Services\FileUploadService::class), app(\Modules\Clinic\Services\ClinicFeatureService::class)) extends ClinicAppService {
            private int $writes = 0;

            protected function persistPrivateBuildArtifact(int $clinicId, string $filename, string $content, bool $sourceFile = false): string
            {
                if (++$this->writes === 2) throw new \RuntimeException('Simulated storage failure');
                return parent::persistPrivateBuildArtifact($clinicId, $filename, $content, $sourceFile);
            }

            public function runForTest(\Modules\Clinic\Models\ClinicApp $app): array
            {
                return $this->runRealBuild($app, 1, 'android', ['clinic_slug' => 'real-write-failure', 'version' => $app->version]);
            }
        };
        config(['clinicapps.build_project_path' => storage_path('app/test-project')]);
        Process::fake(function (PendingProcess $process) {
            $args = is_array($process->command) ? $process->command : [$process->command];
            if (in_array('clone', $args, true)) {
                File::makeDirectory(end($args).'/fastlane', 0755, true, true);
                File::put(end($args).'/fastlane/Fastfile', '# fixture');
            } else {
                $this->createBuildArchive($process->environment['ANDROID_OUTPUT_PATH'], 'android', 'fixture');
            }
            return Process::result();
        });

        $result = $service->runForTest($app);
        $this->assertFalse($result['success']);
        $this->assertEmpty($result['artifacts']);
        $this->assertEqualsCanonicalizing($before, Storage::disk('local')->files($directory));
        $this->assertSame($original, Storage::disk('local')->get($existing['android_aab_path']));
    }

    public function test_cancelled_build_discards_its_new_artifacts_without_touching_existing_files(): void
    {
        $service = $this->fakeRealBuildEnvironment();
        [$clinic, $app] = $this->createClinicWithApp('Cancelled', 'cancelled', 'com.myclinic.cancelled', 'com.myclinic.cancelled');
        $existing = $service->generatePhysicalBuildArtifacts($app, 1, ['existing' => true], 'android');
        $directory = 'builds/'.$clinic->id;
        $before = Storage::disk('local')->files($directory);
        $original = Storage::disk('local')->get($existing['android_aab_path']);
        config(['clinicapps.build_project_path' => storage_path('app/test-project')]);
        Process::fake(function (PendingProcess $process) use ($app) {
            $args = is_array($process->command) ? $process->command : [$process->command];
            if (in_array('clone', $args, true)) {
                File::makeDirectory(end($args).'/fastlane', 0755, true, true);
                File::put(end($args).'/fastlane/Fastfile', '# fixture');
            } else {
                $this->createBuildArchive($process->environment['ANDROID_OUTPUT_PATH'], 'android', 'fixture');
                $app->fresh()->update(['status' => 'draft']);
            }
            return Process::result();
        });

        $service->triggerBuild($app, 'android');
        $this->runQueuedBuild($service, $app->id);
        $this->assertSame('draft', $app->fresh()->status);
        $this->assertEqualsCanonicalizing($before, Storage::disk('local')->files($directory));
        $this->assertSame($original, Storage::disk('local')->get($existing['android_aab_path']));
    }

    public function test_database_queue_worker_processes_a_build_job(): void
    {
        config([
            'clinicapps.simulate_build' => false,
            'clinicapps.build_queue_connection' => 'database_builds',
            'clinicapps.build_queue' => 'builds',
            'clinicapps.build_project_path' => storage_path('app/test-project'),
            'queue.connections.database_builds.connection' => 'mysql',
        ]);
        $service = new class(app(\App\Services\FileUploadService::class), app(\Modules\Clinic\Services\ClinicFeatureService::class)) extends ClinicAppService {
            protected function assertRealBuildReady(string $platform): void {}
            protected function assertBuildAssetsReady(\Modules\Clinic\Models\ClinicApp $app): array { return ['icon' => $app->icon, 'splash_screen' => $app->splash_screen]; }
        };
        app()->instance(ClinicAppService::class, $service);
        [$clinic, $app] = $this->createClinicWithApp('Queue Worker', 'queue-worker', 'com.myclinic.queueworker', 'com.myclinic.queueworker');
        Process::fake(function (PendingProcess $process) {
            $args = is_array($process->command) ? $process->command : [$process->command];
            if (in_array('clone', $args, true)) {
                File::makeDirectory(end($args).'/fastlane', 0755, true, true);
                File::put(end($args).'/fastlane/Fastfile', '# fixture');
            } else {
                $this->createBuildArchive($process->environment['ANDROID_OUTPUT_PATH'], 'android', 'queue-worker');
            }
            return Process::result();
        });

        $service->triggerBuild($app, 'android');
        $this->assertSame('building', $app->fresh()->status);
        $this->assertSame(1, DB::table('jobs')->where('queue', 'builds')->count());
        app('queue.worker')->runNextJob('database_builds', 'builds', new \Illuminate\Queue\WorkerOptions());
        $built = $app->fresh();
        $this->assertSame('ready', $built->status);
        $this->assertSame(0, DB::table('jobs')->where('queue', 'builds')->count());
        $this->assertSame('queue-worker', $this->artifactMarker($built->build_artifacts['android_aab_path']));
        $this->assertSame((int) $clinic->id, (int) $built->build_artifacts['config_payload']['clinic_id']);
    }

    public function test_simulated_build_is_labelled_and_cannot_be_submitted_or_published(): void
    {
        config(['clinicapps.simulate_build' => true]);
        [, $app] = $this->createClinicWithApp('Simulation', 'simulation', 'com.myclinic.simulation', 'com.myclinic.simulation');
        $this->actingAs($this->admin, 'web')
            ->postJson(route('admin.clinic-apps.trigger-build', $app), ['platform' => 'android'], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonPath('message', __('apps.simulated_build_notice'));
        $this->get(route('admin.clinic-apps.show', $app))->assertOk()->assertSeeText(__('apps.simulated_build_notice'));
        foreach (['submitted', 'in_review', 'published'] as $status) {
            try {
                app(ClinicAppService::class)->updatePublishingStatus($app->fresh(), ['status' => $status]);
                $this->fail('Simulated builds must not be marked as submitted or published.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('status', $exception->errors());
            }
        }
        $this->assertSame('ready', $app->fresh()->status);
    }
}
