<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class SyncNativeAndroidConfigTest extends TestCase
{
    public function test_native_sync_android_config_command_passes_check(): void
    {
        $exitCode = Artisan::call('native:sync-android-config', ['--check' => true]);
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('NativePHP Android configuration is in sync and secure.', $output);
    }

    public function test_android_manifest_accepts_the_dlinic_back_to_app_link(): void
    {
        // Paymob's return page sends the patient back with dlinic://...; without this filter the button does nothing.
        $manifest = (string) file_get_contents(base_path('resources/nativephp/android-source/app/src/main/AndroidManifest.xml'));

        $this->assertMatchesRegularExpression('/<intent-filter>\s*<action android:name="android.intent.action.VIEW" \/>.*?<category android:name="android.intent.category.BROWSABLE" \/>\s*<data android:scheme="dlinic" \/>\s*<\/intent-filter>/s', $manifest);
        $this->assertSame('dlinic', config('nativephp.deeplink_scheme') ?: 'dlinic');
    }

    public function test_android_manifest_contains_camera_permissions_and_features(): void
    {
        $manifestPath = base_path('nativephp/android/app/src/main/AndroidManifest.xml');
        $this->assertFileExists($manifestPath);

        $content = (string) file_get_contents($manifestPath);
        $this->assertStringContainsString('android.permission.CAMERA', $content);
        $this->assertStringContainsString('android.hardware.camera', $content);
        $this->assertStringContainsString('android.hardware.camera.autofocus', $content);
        $this->assertStringContainsString('android:allowBackup="false"', $content);
    }

    public function test_webview_manager_contains_camera_permission_request_handler(): void
    {
        $file = base_path('nativephp/android/app/src/main/java/com/nativephp/mobile/network/WebViewManager.kt');
        $this->assertFileExists($file);

        $content = (string) file_get_contents($file);
        $this->assertStringContainsString('override fun onPermissionRequest(request: PermissionRequest)', $content);
        $this->assertStringContainsString('override fun onShowFileChooser(', $content);
        $this->assertStringContainsString('activity.handleFileChooser(filePathCallback, fileChooserParams)', $content);
        $this->assertStringNotContainsString('Log.d("$TAG-Headers", "📋 $key: $value")', $content);
    }

    public function test_main_activity_contains_camera_helpers_and_redacted_oauth(): void
    {
        $file = base_path('nativephp/android/app/src/main/java/com/nativephp/mobile/ui/MainActivity.kt');
        $this->assertFileExists($file);

        $content = (string) file_get_contents($file);
        $this->assertStringContainsString('fun requestCameraPermissionForWeb(request: PermissionRequest)', $content);
        $this->assertStringContainsString('Intent.EXTRA_ALLOW_MULTIPLE', $content);
        $this->assertStringContainsString('data.clipData', $content);
        $this->assertStringContainsString('cameraPermissionRequestCode ->', $content);
        $this->assertStringNotContainsString('Log.d("OAuth", "🔐 OAuth callback query: ${uri.query}")', $content);
        $this->assertStringNotContainsString('Log.d("OAuth", "✅ OAuth authorization code received: ${code.take(10)}...")', $content);
    }

    public function test_no_unredacted_cookies_or_csrf_tokens_in_android_kotlin_files(): void
    {
        $baseDir = base_path('nativephp/android/app/src/main/java/com/nativephp/mobile');
        $this->assertDirectoryExists($baseDir);

        $files = [
            'network/PHPWebViewClient.kt',
            'bridge/PHPBridge.kt',
            'security/LaravelCookieStore.kt',
            'security/LaravelSecurity.kt',
        ];

        foreach ($files as $relPath) {
            $path = $baseDir.'/'.$relPath;
            $this->assertFileExists($path);
            $content = (string) file_get_contents($path);

            // Assert unredacted cookie values do not exist
            $this->assertStringNotContainsString('Stored cookie from Set-Cookie header: $cookie', $content);
            $this->assertStringNotContainsString('Setting cookie from response: $value', $content);
            $this->assertStringNotContainsString('Stored cookie: $name=$value', $content);
            $this->assertStringNotContainsString('Cookie line: $cookieLine', $content);
            $this->assertStringNotContainsString('Manually set cookie: $cookieValue', $content);

            // Assert unredacted CSRF tokens do not exist
            $this->assertStringNotContainsString('Extracted CSRF token from JSON: $csrfToken', $content);
            $this->assertStringNotContainsString('Extracted CSRF token from form: $csrfToken', $content);
            $this->assertStringNotContainsString('Stored CSRF token manually: $token', $content);
        }
    }

    public function test_trusted_backend_android_sources_are_tracked_and_fail_closed(): void
    {
        $sourceRoot = base_path('resources/nativephp/android-source/app/src/main');
        $generatedRoot = base_path('nativephp/android/app/src/main');
        $relativeFiles = [
            'AndroidManifest.xml',
            'java/com/nativephp/mobile/bridge/LaravelEnvironment.kt',
            'java/com/nativephp/mobile/network/WebViewManager.kt',
            'java/com/nativephp/mobile/ui/MainActivity.kt',
        ];

        foreach ($relativeFiles as $relativeFile) {
            $source = $sourceRoot.'/'.$relativeFile;
            $generated = $generatedRoot.'/'.$relativeFile;
            $this->assertFileExists($source);
            $this->assertFileExists($generated);
            $this->assertSame(hash_file('sha256', $source), hash_file('sha256', $generated));
        }

        $environment = (string) file_get_contents($sourceRoot.'/java/com/nativephp/mobile/bridge/LaravelEnvironment.kt');
        $mainActivity = (string) file_get_contents($sourceRoot.'/java/com/nativephp/mobile/ui/MainActivity.kt');
        $webView = (string) file_get_contents($sourceRoot.'/java/com/nativephp/mobile/network/WebViewManager.kt');

        $this->assertStringContainsString('context.assets.open(BUNDLE_ZIP)', $environment);
        $this->assertStringContainsString('NATIVEPHP_ANDROID_TRUSTED_ORIGIN', $environment);
        $this->assertStringContainsString('"APP_DEBUG" to "false"', $environment);
        $this->assertStringContainsString('"TELESCOPE_ENABLED" to "false"', $environment);
        $this->assertStringContainsString('"ALLOW_OTP_DEBUG" to "false"', $environment);
        $this->assertStringContainsString('Keep APP_ENV local so payment gateways continue to reject live mode.', $environment);
        $this->assertStringContainsString('releaseOriginConfigurationMissing = !isDebuggable && trustedBackendOrigin == null', $mainActivity);
        $this->assertStringContainsString("if (trustedBackendOrigin == null && !releaseOriginConfigurationMissing) {\n                webView.addJavascriptInterface(AndroidBridge()", $mainActivity);
        $this->assertStringContainsString('if (trustedBackendOrigin != null) return null', $webView);
        $this->assertStringContainsString('setAcceptThirdPartyCookies(webView, false)', $webView);
    }

    public function test_release_bundle_excludes_local_visual_and_analysis_artifacts(): void
    {
        $excluded = config('nativephp.cleanup_exclude_files');

        foreach ([
            'screenshots',
            'screenshots/*',
            'graphify-out',
            'graphify-out/*',
            'storybook-static',
            'storybook-static/*',
            '.route_inventory.tmp.json',
            '.phpunit.result.cache',
        ] as $path) {
            $this->assertContains($path, $excluded);
        }

        foreach ([
            'vendor/fakerphp/faker',
            'vendor/laravel/breeze',
            'vendor/laravel/pail',
            'vendor/laravel/pint',
            'vendor/laravel/sail',
            'vendor/laravel/telescope',
            'vendor/mockery/mockery',
            'vendor/nunomaduro/collision',
            'vendor/phpunit',
            'vendor/sebastian',
        ] as $path) {
            $this->assertNotContains($path, $excluded, 'Composer-installed providers and metadata must stay consistent.');
        }
    }

    public function test_release_bundle_excludes_server_and_signing_material(): void
    {
        $this->assertEmpty(array_diff([
            'APP_KEY',
            'APP_PREVIOUS_KEYS',
            'DB_*',
            'PAYMOB_*',
            'MOYASAR_*',
            'ANDROID_KEYSTORE_*',
            'ANDROID_KEY_*',
        ], config('nativephp.cleanup_env_keys')));
        $this->assertEmpty(array_diff([
            '.env.*',
            '.aws',
            '*.jks',
            '*.keystore',
            'bootstrap/cache/config.php',
            'storage/framework/sessions',
        ], config('nativephp.cleanup_exclude_files')));
    }

    public function test_android_bundle_can_skip_local_cookie_patch_script_when_scripts_are_excluded(): void
    {
        $composer = json_decode((string) file_get_contents(base_path('composer.json')), true, 512, JSON_THROW_ON_ERROR);
        $hooks = $composer['scripts']['post-autoload-dump'] ?? [];
        $patchHook = collect($hooks)->first(fn (string $hook): bool => str_contains($hook, 'patch_nativephp_android_cookie_logs.php'));

        $this->assertNotNull($patchHook);
        $this->assertStringContainsString('is_file(', $patchHook);
        $this->assertStringContainsString('scripts/patch_nativephp_android_cookie_logs.php', $patchHook);
    }

    public function test_tracked_android_webview_source_does_not_reference_removed_request_inspector(): void
    {
        $source = (string) file_get_contents(base_path('resources/nativephp/android-source/app/src/main/java/com/nativephp/mobile/network/WebViewManager.kt'));
        $this->assertStringNotContainsString('RequestInspectorWebViewClient', $source);
        $this->assertStringNotContainsString('com.acsbendi.requestinspectorwebview', $source);
    }

    public function test_console_events_are_registered_for_native_commands(): void
    {
        $hasStarting = Event::hasListeners(CommandStarting::class);
        $hasFinished = Event::hasListeners(CommandFinished::class);

        $this->assertTrue($hasStarting, 'CommandStarting listener should be registered in AppServiceProvider.');
        $this->assertTrue($hasFinished, 'CommandFinished listener should be registered in AppServiceProvider.');
    }
}
