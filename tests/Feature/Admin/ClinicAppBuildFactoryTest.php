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
        Queue::fake();
        config(['clinicapps.simulate_build' => false]);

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
        config(['clinicapps.simulate_build' => false]);

        [$clinic, $app] = $this->createClinicWithApp(
            'Al Shifa Clinic',
            'al-shifa-clinic',
            'com.myclinic.alshifa',
            'com.myclinic.alshifa.ios'
        );

        $baselineTransactionLevel = DB::transactionLevel();
        $observedTransactionLevels = [];
        $observedOutputPaths = [];

        Process::fake(function (PendingProcess $process) use (&$observedTransactionLevels, &$observedOutputPaths) {
            $observedTransactionLevels[] = DB::transactionLevel();

            $env = $process->environment;
            $commandArgs = is_array($process->command) ? $process->command : [$process->command];

            if (in_array('android', $commandArgs, true)) {
                $observedOutputPaths['android'] = $env['ANDROID_OUTPUT_PATH'];
                file_put_contents($env['ANDROID_OUTPUT_PATH'], 'REAL_AAB_PAYLOAD_AL_SHIFA');
            }

            if (in_array('ios', $commandArgs, true)) {
                $observedOutputPaths['ios'] = $env['IOS_OUTPUT_PATH'];
                file_put_contents($env['IOS_OUTPUT_PATH'], 'REAL_IPA_PAYLOAD_AL_SHIFA');
            }

            return Process::result(output: 'Fastlane build succeeded');
        });

        $updatedApp = app(ClinicAppService::class)->triggerBuild($app, 'both');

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
        $this->assertSame('REAL_AAB_PAYLOAD_AL_SHIFA', $aabDownload->streamedContent());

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
        $this->assertSame('REAL_AAB_PAYLOAD_AL_SHIFA', $aabReDownload->streamedContent());
    }

    public function test_concurrent_clinic_builds_never_collide_or_swap_artifacts_even_if_shared_output_exists(): void
    {
        config([
            'clinicapps.simulate_build' => false,
            'clinicapps.allow_parallel_builds' => true,
        ]);

        // Use a temp project root that contains legacy shared output files to prove they are ignored.
        $fakeProjectRoot = storage_path('app/tmp/build_sessions/fake_shared_project_root');
        File::makeDirectory($fakeProjectRoot.'/android/app/build/outputs/bundle/release', 0755, true, true);
        File::makeDirectory($fakeProjectRoot.'/ios/build', 0755, true, true);
        file_put_contents($fakeProjectRoot.'/android/app/build/outputs/bundle/release/app-release.aab', 'POISONED_SHARED_AAB');
        file_put_contents($fakeProjectRoot.'/ios/build/App.ipa', 'POISONED_SHARED_IPA');
        config(['clinicapps.build_project_path' => $fakeProjectRoot]);

        [$clinicA, $appA] = $this->createClinicWithApp('Alpha Clinic', 'alpha-clinic', 'com.myclinic.alpha', 'com.myclinic.alpha.ios');
        [$clinicB, $appB] = $this->createClinicWithApp('Beta Clinic', 'beta-clinic', 'com.myclinic.beta', 'com.myclinic.beta.ios');

        Process::fake(function (PendingProcess $process) {
            $env = $process->environment;
            $slug = $env['CLINIC_SLUG'];
            $commandArgs = is_array($process->command) ? $process->command : [$process->command];

            if (in_array('android', $commandArgs, true)) {
                file_put_contents($env['ANDROID_OUTPUT_PATH'], "AAB_FOR_{$slug}");
            }
            if (in_array('ios', $commandArgs, true)) {
                file_put_contents($env['IOS_OUTPUT_PATH'], "IPA_FOR_{$slug}");
            }

            return Process::result(output: "Built {$slug}");
        });

        try {
            $service = app(ClinicAppService::class);
            $builtA = $service->triggerBuild($appA, 'both');
            $builtB = $service->triggerBuild($appB, 'both');

            $this->assertSame('ready', $builtA->status);
            $this->assertSame('ready', $builtB->status);

            $aabA = Storage::disk('local')->get("builds/{$clinicA->id}/alpha_clinic_v1.2.0_b1.aab");
            $ipaA = Storage::disk('local')->get("builds/{$clinicA->id}/alpha_clinic_v1.2.0_b1.ipa");
            $aabB = Storage::disk('local')->get("builds/{$clinicB->id}/beta_clinic_v1.2.0_b1.aab");
            $ipaB = Storage::disk('local')->get("builds/{$clinicB->id}/beta_clinic_v1.2.0_b1.ipa");

            $this->assertSame('AAB_FOR_alpha_clinic', $aabA);
            $this->assertSame('IPA_FOR_alpha_clinic', $ipaA);
            $this->assertSame('AAB_FOR_beta_clinic', $aabB);
            $this->assertSame('IPA_FOR_beta_clinic', $ipaB);
        } finally {
            File::deleteDirectory($fakeProjectRoot);
        }
    }

    public function test_missing_isolated_output_or_job_failure_reverts_status_to_draft_and_never_fabricates_real_binary(): void
    {
        config(['clinicapps.simulate_build' => false]);

        [, $app] = $this->createClinicWithApp(
            'Missing Output Clinic',
            'missing-output-clinic',
            'com.myclinic.missing',
            'com.myclinic.missing.ios'
        );

        // Fastlane exits 0 without creating the expected isolated output file.
        Process::fake(fn () => Process::result(output: 'Did nothing'));

        $updatedApp = app(ClinicAppService::class)->triggerBuild($app, 'android');

        $this->assertSame('draft', $updatedApp->status);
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
        $this->assertSame('draft', $recovered->status);
        $this->assertStringContainsString('Worker exceeded timeout', (string) $recovered->build_logs);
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
}
