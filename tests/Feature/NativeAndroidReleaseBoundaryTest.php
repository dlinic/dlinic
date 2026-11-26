<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Providers\NativeAppServiceProvider;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NativeAndroidReleaseBoundaryTest extends TestCase
{
    public function test_local_preview_migrations_and_seeders_are_unreachable_outside_explicit_local_opt_in(): void
    {
        Schema::shouldReceive('hasTable')->never();
        Artisan::shouldReceive('call')->never();

        app()->detectEnvironment(fn () => 'testing');
        config(['nativephp.android.allow_local_preview' => true]);
        (new NativeAppServiceProvider)->boot();

        app()->detectEnvironment(fn () => 'local');
        config(['nativephp.android.allow_local_preview' => false]);
        (new NativeAppServiceProvider)->boot();
    }

    public function test_production_never_runs_local_preview_even_if_the_opt_in_flag_is_true(): void
    {
        Schema::shouldReceive('hasTable')->never();
        Artisan::shouldReceive('call')->never();

        app()->detectEnvironment(fn () => 'production');
        config(['nativephp.android.allow_local_preview' => true]);

        (new NativeAppServiceProvider)->boot();
    }

    public function test_android_release_cleanup_removes_credentials_preview_switch_and_local_seed_data(): void
    {
        $this->assertContains('PAYMOB_*', config('nativephp.cleanup_env_keys'));
        $this->assertContains('NATIVEPHP_ANDROID_ALLOW_LOCAL_PREVIEW', config('nativephp.cleanup_env_keys'));
        $this->assertContains('database/seeders', config('nativephp.cleanup_exclude_files'));
        $this->assertContains('database/database.sqlite', config('nativephp.cleanup_exclude_files'));
    }

    public function test_nativephp_patch_and_project_override_keep_the_android_bridge_origin_scoped(): void
    {
        $composer = json_decode(file_get_contents(base_path('composer.json')), true, flags: JSON_THROW_ON_ERROR);
        $lock = json_decode(file_get_contents(base_path('composer.lock')), true, flags: JSON_THROW_ON_ERROR);
        $lockedNativePhp = collect($lock['packages'])
            ->firstWhere('name', 'nativephp/mobile');

        $this->assertSame('~3.3.12', $composer['require']['nativephp/mobile']);
        $this->assertSame('3.3.12', $lockedNativePhp['version']);

        $webViewSource = file_get_contents(base_path('resources/nativephp/android-source/app/src/main/java/com/nativephp/mobile/network/WebViewManager.kt'));
        $this->assertStringContainsString('WebViewCompat.addWebMessageListener(', $webViewSource);
        $this->assertStringContainsString('APP_ORIGIN_RULES', $webViewSource);
        $this->assertStringNotContainsString('webView.addJavascriptInterface(JSBridge', $webViewSource);
        $this->assertMatchesRegularExpression(
            '/if \(allowNativePhpBridge\)\s*\{\s*injectJavaScript\(view\)/',
            $webViewSource
        );

        $assetHandler = file_get_contents(base_path('vendor/nativephp/mobile/resources/androidstudio/app/src/main/java/com/nativephp/mobile/network/PHPWebViewClient.kt'));
        $this->assertStringContainsString('canonicalPath', $assetHandler);
        $this->assertStringContainsString('publicRoot', $assetHandler);
    }
}
