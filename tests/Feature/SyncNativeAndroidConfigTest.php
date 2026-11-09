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

    public function test_android_manifest_contains_camera_permissions_and_features(): void
    {
        $manifestPath = base_path('nativephp/android/app/src/main/AndroidManifest.xml');
        $this->assertFileExists($manifestPath);

        $content = (string) file_get_contents($manifestPath);
        $this->assertStringContainsString('android.permission.CAMERA', $content);
        $this->assertStringContainsString('android.hardware.camera', $content);
        $this->assertStringContainsString('android.hardware.camera.autofocus', $content);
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

    public function test_console_events_are_registered_for_native_commands(): void
    {
        $hasStarting = Event::hasListeners(CommandStarting::class);
        $hasFinished = Event::hasListeners(CommandFinished::class);

        $this->assertTrue($hasStarting, 'CommandStarting listener should be registered in AppServiceProvider.');
        $this->assertTrue($hasFinished, 'CommandFinished listener should be registered in AppServiceProvider.');
    }
}
