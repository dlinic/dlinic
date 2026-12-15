<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SyncNativeAndroidConfigCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'native:sync-android-config {--check : Check if Android configuration is in sync without modifying}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize NativePHP Android permissions, file selection, security redactions, and WebView bridge settings.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $androidDir = base_path('nativephp/android/app/src/main');
        $vendorDir = base_path('vendor/nativephp/mobile/resources/androidstudio/app/src/main');
        $isCheckOnly = (bool) $this->option('check');

        $allSynced = true;
        if (! is_dir($androidDir)) {
            if ($isCheckOnly) {
                $this->error("NativePHP Android directory not found: {$androidDir}");
                $allSynced = false;
            } else {
                $this->info('NativePHP Android directory not found; synchronizing the source template for the next install.');
            }
        } else {
            $androidSourcesSynced = $this->syncTrustedBackendAndroidSources($androidDir, $isCheckOnly, 'NativePHP Android');
            $androidSynced = $this->processDirectory($androidDir, $isCheckOnly, 'NativePHP Android');
            $allSynced = $androidSourcesSynced && $androidSynced;
        }

        if (is_dir($vendorDir)) {
            $vendorSourcesSynced = $this->syncTrustedBackendAndroidSources($vendorDir, $isCheckOnly, 'NativePHP Vendor Template');
            $vendorSynced = $this->processDirectory($vendorDir, $isCheckOnly, 'NativePHP Vendor Template');
            $allSynced = $allSynced && $vendorSourcesSynced && $vendorSynced;
        } else {
            $this->error("NativePHP Vendor Template directory not found: {$vendorDir}");
            $allSynced = false;
        }

        if (! $allSynced) {
            $this->error('NativePHP Android configuration is out of sync or contains unredacted security logs.');

            return self::FAILURE;
        }

        $this->info('NativePHP Android configuration is in sync and secure.');

        return self::SUCCESS;
    }

    /**
     * Process all checks and syncs for a given target directory.
     */
    protected function processDirectory(string $dir, bool $isCheckOnly, string $label): bool
    {
        $allSynced = true;

        if (! $this->syncManifest($dir, $isCheckOnly, $label)) {
            $allSynced = false;
        }

        if (! $this->syncWebViewManager($dir, $isCheckOnly, $label)) {
            $allSynced = false;
        }

        if (! $this->syncMainActivity($dir, $isCheckOnly, $label)) {
            $allSynced = false;
        }

        if (! $this->syncPHPWebViewClient($dir, $isCheckOnly, $label)) {
            $allSynced = false;
        }

        if (! $this->syncPHPBridge($dir, $isCheckOnly, $label)) {
            $allSynced = false;
        }

        if (! $this->syncLaravelCookieStore($dir, $isCheckOnly, $label)) {
            $allSynced = false;
        }

        if (! $this->syncLaravelSecurity($dir, $isCheckOnly, $label)) {
            $allSynced = false;
        }

        return $allSynced;
    }

    /**
     * Keep project-specific trusted-origin Android changes durable across
     * NativePHP template regeneration and enforce byte-for-byte source parity.
     */
    protected function syncTrustedBackendAndroidSources(string $dir, bool $isCheckOnly, string $label): bool
    {
        $sourceRoot = base_path('resources/nativephp/android-source/app/src/main');
        $relativeFiles = [
            'AndroidManifest.xml',
            'java/com/nativephp/mobile/bridge/LaravelEnvironment.kt',
            'java/com/nativephp/mobile/network/WebViewManager.kt',
            'java/com/nativephp/mobile/ui/MainActivity.kt',
            'java/com/nativephp/mobile/push/DlinicPushBridge.kt',
            'java/com/nativephp/mobile/push/DlinicMessagingService.kt',
            'java/com/nativephp/mobile/ui/DlinicStatusBarBridge.kt',
            'java/com/nativephp/mobile/ui/DlinicNativeFeelBridge.kt',
        ];
        $allSynced = true;

        foreach ($relativeFiles as $relativeFile) {
            $source = $sourceRoot.'/'.$relativeFile;
            $target = $dir.'/'.$relativeFile;

            if (! is_file($source)) {
                $this->error("[{$label}] Missing tracked Android source override: {$relativeFile}");
                $allSynced = false;

                continue;
            }

            if (! is_file($target)) {
                if ($isCheckOnly) {
                    $this->error("[{$label}] Missing generated Android source: {$relativeFile}");
                    $allSynced = false;

                    continue;
                }

                if (! is_dir(dirname($target)) && ! mkdir(dirname($target), 0775, true) && ! is_dir(dirname($target))) {
                    $this->error("[{$label}] Unable to create Android source directory: {$relativeFile}");
                    $allSynced = false;

                    continue;
                }

                if (! copy($source, $target)) {
                    $this->error("[{$label}] Unable to install tracked Android source: {$relativeFile}");
                    $allSynced = false;

                    continue;
                }

                $this->info("[{$label}] Installed tracked Android source: {$relativeFile}");

                continue;
            }

            $sourceHash = hash_file('sha256', $source);
            $targetHash = hash_file('sha256', $target);
            if (is_string($sourceHash) && is_string($targetHash) && hash_equals($sourceHash, $targetHash)) {
                continue;
            }

            if ($isCheckOnly) {
                $this->error("[{$label}] Android source differs from its tracked override: {$relativeFile}");
                $allSynced = false;

                continue;
            }

            if (! copy($source, $target)) {
                $this->error("[{$label}] Unable to synchronize tracked Android source: {$relativeFile}");
                $allSynced = false;

                continue;
            }

            $this->info("[{$label}] Synchronized tracked Android source: {$relativeFile}");
        }

        return $allSynced;
    }

    /**
     * 1. AndroidManifest.xml verification & sync
     */
    protected function syncManifest(string $dir, bool $isCheckOnly, string $label): bool
    {
        $file = $dir.'/AndroidManifest.xml';
        if (! file_exists($file)) {
            if ($isCheckOnly) {
                $this->error("[{$label}] Missing AndroidManifest.xml");

                return false;
            }

            return true;
        }

        $content = file_get_contents($file) ?: '';
        $needsPermission = ! str_contains($content, 'android.permission.CAMERA');
        $needsFeatureCam = ! str_contains($content, 'android.hardware.camera');
        $needsFeatureAf = ! str_contains($content, 'android.hardware.camera.autofocus');

        if ($needsPermission || $needsFeatureCam || $needsFeatureAf) {
            if ($isCheckOnly) {
                $this->error("[{$label}] AndroidManifest.xml is missing camera permissions or hardware features.");

                return false;
            }

            $cameraSnippet = <<<'XML'
    <uses-permission android:name="android.permission.CAMERA" />

    <uses-feature
        android:name="android.hardware.camera"
        android:required="false" />
    <uses-feature
        android:name="android.hardware.camera.autofocus"
        android:required="false" />
XML;

            if (str_contains($content, '<uses-permission android:name="android.permission.ACCESS_NETWORK_STATE" />')) {
                $content = str_replace(
                    '<uses-permission android:name="android.permission.ACCESS_NETWORK_STATE" />',
                    "<uses-permission android:name=\"android.permission.ACCESS_NETWORK_STATE\" />\n{$cameraSnippet}",
                    $content
                );
            } else {
                $content = str_replace('</manifest>', "{$cameraSnippet}\n</manifest>", $content);
            }

            file_put_contents($file, $content);
            $this->info("[{$label}] Patched AndroidManifest.xml with camera permissions.");
        }

        return true;
    }

    /**
     * 2. WebViewManager.kt verification & sync
     */
    protected function syncWebViewManager(string $dir, bool $isCheckOnly, string $label): bool
    {
        $file = $dir.'/java/com/nativephp/mobile/network/WebViewManager.kt';
        if (! file_exists($file)) {
            if ($isCheckOnly) {
                $this->error("[{$label}] Missing WebViewManager.kt");

                return false;
            }

            return true;
        }

        $content = file_get_contents($file) ?: '';
        $dirty = false;
        $inSync = true;

        // Android WebView does not open the native picker for HTML file inputs
        // unless its WebChromeClient forwards onShowFileChooser to MainActivity.
        if (! str_contains($content, 'override fun onShowFileChooser(')
            || ! str_contains($content, 'activity.handleFileChooser(filePathCallback, fileChooserParams)')) {
            if ($isCheckOnly) {
                $this->error("[{$label}] WebViewManager.kt is missing the native file chooser bridge.");
                $inSync = false;
            } else {
                $fileChooserCode = <<<'KOTLIN'
            override fun onShowFileChooser(
                webView: WebView?,
                filePathCallback: ValueCallback<Array<Uri>>?,
                fileChooserParams: FileChooserParams?
            ): Boolean {
                if (filePathCallback == null) return false
                val activity = context as? MainActivity
                if (activity == null) {
                    filePathCallback.onReceiveValue(null)
                    return true
                }
                return activity.handleFileChooser(filePathCallback, fileChooserParams)
            }
KOTLIN;

                if (str_contains($content, 'override fun onShowFileChooser(')) {
                    $content = preg_replace(
                        '/            override fun onShowFileChooser\([\s\S]*?\n            \}/',
                        $fileChooserCode,
                        $content,
                        1
                    );
                } else {
                    $content = preg_replace_callback(
                        '/(override fun onHideCustomView\(\) \{[\s\S]*?\n            \})/',
                        static fn (array $matches): string => $matches[1]."\n\n{$fileChooserCode}",
                        $content,
                        1
                    );
                }

                $dirty = true;
            }
        }

        // Check onPermissionRequest
        if (! str_contains($content, 'onPermissionRequest(request: PermissionRequest)')) {
            if ($isCheckOnly) {
                $this->error("[{$label}] WebViewManager.kt is missing onPermissionRequest handler.");
                $inSync = false;
            } else {
                // Ensure imports
                $importsToAdd = [
                    'import android.Manifest',
                    'import android.content.pm.PackageManager',
                    'import androidx.core.content.ContextCompat',
                    'import android.webkit.PermissionRequest',
                ];
                foreach ($importsToAdd as $imp) {
                    if (! str_contains($content, $imp)) {
                        $content = preg_replace('/(package com\.nativephp\.mobile\.network\s*\n)/', "$1{$imp}\n", $content, 1);
                    }
                }

                $onPermissionCode = <<<'KOTLIN'
            override fun onPermissionRequest(request: PermissionRequest) {
                val activity = context as? Activity
                if (activity == null) {
                    request.deny()
                    return
                }

                val requestedResources = request.resources
                val needsCamera = requestedResources.any { it == PermissionRequest.RESOURCE_VIDEO_CAPTURE }

                if (needsCamera) {
                    if (ContextCompat.checkSelfPermission(activity, Manifest.permission.CAMERA) == PackageManager.PERMISSION_GRANTED) {
                        activity.runOnUiThread {
                            request.grant(requestedResources)
                        }
                    } else if (activity is MainActivity) {
                        activity.requestCameraPermissionForWeb(request)
                    } else {
                        activity.runOnUiThread {
                            request.deny()
                        }
                    }
                } else {
                    activity.runOnUiThread {
                        request.grant(requestedResources)
                    }
                }
            }
KOTLIN;
                $content = preg_replace(
                    '/(override fun onHideCustomView\(\) \{[\s\S]*?\n            \})/',
                    "$1\n\n$onPermissionCode",
                    $content,
                    1
                );
                $dirty = true;
            }
        }

        // Check header redaction in WebViewManager
        if (str_contains($content, 'Log.d("$TAG-Headers", "📋 $key: $value")')) {
            if ($isCheckOnly) {
                $this->error("[{$label}] WebViewManager.kt logs raw request headers without redaction.");
                $inSync = false;
            } else {
                $headerSanitize = <<<'KOTLIN'
                request.requestHeaders.forEach { (key, value) ->
                    val safeValue = if (key.contains("cookie", ignoreCase = true) ||
                        key.contains("auth", ignoreCase = true) ||
                        key.contains("token", ignoreCase = true) ||
                        key.contains("secret", ignoreCase = true)
                    ) "[REDACTED]" else value
                    Log.d("$TAG-Headers", "📋 $key: $safeValue")
                }
KOTLIN;
                $content = preg_replace(
                    '/request\.requestHeaders\.forEach\s*\{\s*\(key,\s*value\)\s*->\s*Log\.d\("\$TAG-Headers",\s*"📋\s*\$key:\s*\$value"\)\s*\}/',
                    trim($headerSanitize),
                    $content,
                    1
                );
                $dirty = true;
            }
        }

        // Check CSRF token redactions
        $csrfUnredacted = [
            'Log.d("$TAG-CSRF", "🔑 JS provided token: $token")' => 'Log.d("$TAG-CSRF", "🔑 JS provided token: [REDACTED]")',
            'Log.d("$TAG-CSRF", "🔑 Extracted token from POST data: $token")' => 'Log.d("$TAG-CSRF", "🔑 Extracted token from POST data: [REDACTED]")',
            'Log.d("$TAG-CSRF", "🔑 Extracted token from form data: $token")' => 'Log.d("$TAG-CSRF", "🔑 Extracted token from form data: [REDACTED]")',
        ];
        foreach ($csrfUnredacted as $bad => $good) {
            if (str_contains($content, $bad)) {
                if ($isCheckOnly) {
                    $this->error("[{$label}] WebViewManager.kt logs raw CSRF token.");
                    $inSync = false;
                } else {
                    $content = str_replace($bad, $good, $content);
                    $dirty = true;
                }
            }
        }

        if ($dirty) {
            file_put_contents($file, $content);
            $this->info("[{$label}] Patched WebViewManager.kt.");
        }

        return $inSync;
    }

    /**
     * 3. MainActivity.kt verification & sync
     */
    protected function syncMainActivity(string $dir, bool $isCheckOnly, string $label): bool
    {
        $file = $dir.'/java/com/nativephp/mobile/ui/MainActivity.kt';
        if (! file_exists($file)) {
            if ($isCheckOnly) {
                $this->error("[{$label}] Missing MainActivity.kt");

                return false;
            }

            return true;
        }

        $content = file_get_contents($file) ?: '';
        $dirty = false;
        $inSync = true;

        $fileChooserFields = <<<'KOTLIN'
    private var fileChooserCallback: android.webkit.ValueCallback<Array<android.net.Uri>>? = null
    private val fileChooserRequestCode = 10102
KOTLIN;
        $fileChooserMethod = <<<'KOTLIN'
    fun handleFileChooser(
        callback: android.webkit.ValueCallback<Array<android.net.Uri>>,
        params: android.webkit.WebChromeClient.FileChooserParams?
    ): Boolean {
        fileChooserCallback?.onReceiveValue(null)
        fileChooserCallback = callback

        return try {
            val intent = params?.createIntent() ?: android.content.Intent(android.content.Intent.ACTION_OPEN_DOCUMENT).apply {
                type = "*/*"
                addCategory(android.content.Intent.CATEGORY_OPENABLE)
            }

            if (params?.mode == android.webkit.WebChromeClient.FileChooserParams.MODE_OPEN_MULTIPLE) {
                intent.action = android.content.Intent.ACTION_OPEN_DOCUMENT
                intent.addCategory(android.content.Intent.CATEGORY_OPENABLE)
                intent.putExtra(android.content.Intent.EXTRA_ALLOW_MULTIPLE, true)
            }

            startActivityForResult(intent, fileChooserRequestCode)
            true
        } catch (error: Exception) {
            Log.e("FileChooser", "Failed to launch file chooser", error)
            fileChooserCallback?.onReceiveValue(null)
            fileChooserCallback = null
            false
        }
    }
KOTLIN;
        $fileChooserResultHandler = <<<'KOTLIN'
    override fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?) {
        super.onActivityResult(requestCode, resultCode, data)
        if (requestCode == fileChooserRequestCode) {
            val results = if (resultCode == RESULT_OK && data != null) {
                val selectedUris = ArrayList<android.net.Uri>()
                data.clipData?.let { clipData ->
                    for (index in 0 until clipData.itemCount) {
                        selectedUris.add(clipData.getItemAt(index).uri)
                    }
                }
                if (selectedUris.isEmpty()) {
                    data.data?.let { selectedUris.add(it) }
                }
                selectedUris.distinct().toTypedArray().takeIf { it.isNotEmpty() }
            } else {
                null
            }
            fileChooserCallback?.onReceiveValue(results)
            fileChooserCallback = null
        }
    }
KOTLIN;

        $hasMultiFileChooser = str_contains($content, 'fun handleFileChooser(')
            && str_contains($content, 'Intent.EXTRA_ALLOW_MULTIPLE')
            && str_contains($content, 'data.clipData');

        if (! $hasMultiFileChooser) {
            if ($isCheckOnly) {
                $this->error("[{$label}] MainActivity.kt is missing multi-file chooser handling.");
                $inSync = false;
            } else {
                if (! str_contains($content, 'private var fileChooserCallback:')) {
                    $content = preg_replace_callback(
                        '/^(class MainActivity[^\n]*\{\s*)/m',
                        static fn (array $matches): string => $matches[1]."\n{$fileChooserFields}\n",
                        $content,
                        1
                    );
                }

                if (preg_match('/^    fun handleFileChooser\([\s\S]*?^    \}/m', $content)) {
                    $content = preg_replace(
                        '/^    fun handleFileChooser\([\s\S]*?^    \}/m',
                        $fileChooserMethod,
                        $content,
                        1
                    );
                } else {
                    $content = preg_replace_callback(
                        '/^(    override fun onCreate\()/m',
                        static fn (array $matches): string => "{$fileChooserMethod}\n\n{$matches[1]}",
                        $content,
                        1
                    );
                }

                if (preg_match('/^    override fun onActivityResult\(requestCode: Int, resultCode: Int, data: Intent\?\) \{[\s\S]*?^    \}/m', $content)) {
                    $content = preg_replace(
                        '/^    override fun onActivityResult\(requestCode: Int, resultCode: Int, data: Intent\?\) \{[\s\S]*?^    \}/m',
                        $fileChooserResultHandler,
                        $content,
                        1
                    );
                } else {
                    $content = preg_replace_callback(
                        '/^(    override fun onCreate\()/m',
                        static fn (array $matches): string => "{$fileChooserResultHandler}\n\n{$matches[1]}",
                        $content,
                        1
                    );
                }

                $dirty = true;
            }
        }

        if (! str_contains($content, 'requestCameraPermissionForWeb')) {
            if ($isCheckOnly) {
                $this->error("[{$label}] MainActivity.kt is missing requestCameraPermissionForWeb.");
                $inSync = false;
            } else {
                if (! str_contains($content, 'import android.webkit.PermissionRequest')) {
                    $content = preg_replace('/(package com\.nativephp\.mobile\.ui\s*\n)/', "$1import android.webkit.PermissionRequest\n", $content, 1);
                }

                $cameraRequestProp = <<<'KOTLIN'
    private var pendingWebPermissionRequest: PermissionRequest? = null
    private val cameraPermissionRequestCode = 10101

    fun requestCameraPermissionForWeb(request: PermissionRequest) {
        pendingWebPermissionRequest = request
        if (androidx.core.content.ContextCompat.checkSelfPermission(
                this,
                android.Manifest.permission.CAMERA
            ) == PackageManager.PERMISSION_GRANTED
        ) {
            runOnUiThread {
                pendingWebPermissionRequest?.grant(pendingWebPermissionRequest?.resources)
                pendingWebPermissionRequest = null
            }
        } else {
            androidx.core.app.ActivityCompat.requestPermissions(
                this,
                arrayOf(android.Manifest.permission.CAMERA),
                cameraPermissionRequestCode
            )
        }
    }
KOTLIN;
                $content = preg_replace(
                    '/(private val statusBarStyle = "[^"]+")/',
                    "$1\n\n$cameraRequestProp",
                    $content,
                    1
                );

                $onRequestCode = <<<'KOTLIN'
            cameraPermissionRequestCode -> {
                val granted = grantResults.isNotEmpty() && grantResults[0] == PackageManager.PERMISSION_GRANTED
                runOnUiThread {
                    if (granted) {
                        Log.d("Permission", "✅ Camera permission granted for WebView")
                        pendingWebPermissionRequest?.grant(pendingWebPermissionRequest?.resources)
                    } else {
                        Log.e("Permission", "❌ Camera permission denied for WebView")
                        pendingWebPermissionRequest?.deny()
                    }
                    pendingWebPermissionRequest = null
                }
            }
KOTLIN;
                $content = preg_replace(
                    '/(when \(requestCode\) \{[\s\S]*?1002 -> \{[\s\S]*?\n            \})/',
                    "$1\n$onRequestCode",
                    $content,
                    1
                );
                $dirty = true;
            }
        }

        // Check OAuth query / code redaction
        if (str_contains($content, 'Log.d("OAuth", "🔐 OAuth callback query: ${uri.query}")')) {
            if ($isCheckOnly) {
                $this->error("[{$label}] MainActivity.kt logs raw OAuth callback query.");
                $inSync = false;
            } else {
                $content = str_replace(
                    'Log.d("OAuth", "🔐 OAuth callback query: ${uri.query}")',
                    'Log.d("OAuth", "🔐 OAuth callback query: [REDACTED]")',
                    $content
                );
                $dirty = true;
            }
        }

        if (str_contains($content, 'Log.d("OAuth", "✅ OAuth authorization code received: ${code.take(10)}...")')) {
            if ($isCheckOnly) {
                $this->error("[{$label}] MainActivity.kt logs raw OAuth authorization code.");
                $inSync = false;
            } else {
                $content = str_replace(
                    'Log.d("OAuth", "✅ OAuth authorization code received: ${code.take(10)}...")',
                    'Log.d("OAuth", "✅ OAuth authorization code received: [REDACTED]")',
                    $content
                );
                $dirty = true;
            }
        }

        if ($dirty) {
            file_put_contents($file, $content);
            $this->info("[{$label}] Patched MainActivity.kt.");
        }

        return $inSync;
    }

    /**
     * 4. PHPWebViewClient.kt verification & sync
     */
    protected function syncPHPWebViewClient(string $dir, bool $isCheckOnly, string $label): bool
    {
        $file = $dir.'/java/com/nativephp/mobile/network/PHPWebViewClient.kt';
        if (! file_exists($file)) {
            if ($isCheckOnly) {
                $this->error("[{$label}] Missing PHPWebViewClient.kt");

                return false;
            }

            return true;
        }

        $content = file_get_contents($file) ?: '';
        $dirty = false;
        $inSync = true;

        // Check Set-Cookie log
        if (str_contains($content, 'Log.d(TAG, "🍪 Stored cookie from Set-Cookie header: $cookie")')) {
            if ($isCheckOnly) {
                $this->error("[{$label}] PHPWebViewClient.kt logs raw cookie from Set-Cookie header.");
                $inSync = false;
            } else {
                $content = str_replace(
                    'Log.d(TAG, "🍪 Stored cookie from Set-Cookie header: $cookie")',
                    'Log.d(TAG, "🍪 Stored cookie from Set-Cookie header: [REDACTED]")',
                    $content
                );
                $dirty = true;
            }
        }

        // Check Setting cookie from response
        if (str_contains($content, 'Log.d(TAG, "🍪 Setting cookie from response: $value")')) {
            if ($isCheckOnly) {
                $this->error("[{$label}] PHPWebViewClient.kt logs raw cookie from response.");
                $inSync = false;
            } else {
                $content = str_replace(
                    'Log.d(TAG, "🍪 Setting cookie from response: $value")',
                    'Log.d(TAG, "🍪 Setting cookie from response: [REDACTED]")',
                    $content
                );
                $dirty = true;
            }
        }

        // Check request headers logging
        if (str_contains($content, 'Log.d(TAG, "📤 Final request headers: $headers")')) {
            if ($isCheckOnly) {
                $this->error("[{$label}] PHPWebViewClient.kt logs raw request headers without redaction.");
                $inSync = false;
            } else {
                $headerSanitize = <<<'KOTLIN'
        val sanitizedHeaders = headers.mapValues { (key, value) ->
            if (key.contains("cookie", ignoreCase = true) ||
                key.contains("auth", ignoreCase = true) ||
                key.contains("token", ignoreCase = true)
            ) "[REDACTED]" else value
        }
        Log.d(TAG, "📤 Final request headers: $sanitizedHeaders")
KOTLIN;
                $content = str_replace(
                    'Log.d(TAG, "📤 Final request headers: $headers")',
                    trim($headerSanitize),
                    $content
                );
                $dirty = true;
            }
        }

        // Check response headers logging
        if (str_contains($content, 'Log.d(TAG, "RESPONSE HEADERS: ${responseHeaders}")')) {
            if ($isCheckOnly) {
                $this->error("[{$label}] PHPWebViewClient.kt logs raw response headers.");
                $inSync = false;
            } else {
                $respSanitize = <<<'KOTLIN'
                val sanitizedResponseHeaders = responseHeaders.mapValues { (key, value) ->
                    if (key.contains("cookie", ignoreCase = true) ||
                        key.contains("auth", ignoreCase = true) ||
                        key.contains("token", ignoreCase = true)
                    ) "[REDACTED]" else value
                }
                Log.d(TAG, "RESPONSE HEADERS: ${sanitizedResponseHeaders}")
KOTLIN;
                $content = str_replace(
                    'Log.d(TAG, "RESPONSE HEADERS: ${responseHeaders}")',
                    trim($respSanitize),
                    $content
                );
                $dirty = true;
            }
        }

        // Check raw response snippet
        if (str_contains($content, 'Raw: ${rawResponse.take(200)}')) {
            if ($isCheckOnly) {
                $this->error("[{$label}] PHPWebViewClient.kt logs raw response body/headers.");
                $inSync = false;
            } else {
                $content = str_replace(
                    'Raw: ${rawResponse.take(200)}',
                    'Raw length: ${rawResponse.length}',
                    $content
                );
                $dirty = true;
            }
        }

        if ($dirty) {
            file_put_contents($file, $content);
            $this->info("[{$label}] Patched PHPWebViewClient.kt.");
        }

        return $inSync;
    }

    /**
     * 5. PHPBridge.kt verification & sync
     */
    protected function syncPHPBridge(string $dir, bool $isCheckOnly, string $label): bool
    {
        $file = $dir.'/java/com/nativephp/mobile/bridge/PHPBridge.kt';
        if (! file_exists($file)) {
            if ($isCheckOnly) {
                $this->error("[{$label}] Missing PHPBridge.kt");

                return false;
            }

            return true;
        }

        $content = file_get_contents($file) ?: '';
        $dirty = false;
        $inSync = true;

        if (str_contains($content, 'Log.d(TAG, "Response first 200 chars: ${response.take(200)}")')) {
            if ($isCheckOnly) {
                $this->error("[{$label}] PHPBridge.kt logs raw response preview.");
                $inSync = false;
            } else {
                $content = str_replace(
                    'Log.d(TAG, "Response first 200 chars: ${response.take(200)}")',
                    'Log.d(TAG, "Response length: ${response.length}")',
                    $content
                );
                $dirty = true;
            }
        }

        if (str_contains($content, 'Log.d(TAG, "Cookie line: $cookieLine")')) {
            if ($isCheckOnly) {
                $this->error("[{$label}] PHPBridge.kt logs raw cookie line.");
                $inSync = false;
            } else {
                $content = str_replace(
                    'Log.d(TAG, "Cookie line: $cookieLine")',
                    'Log.d(TAG, "Cookie line: [REDACTED]")',
                    $content
                );
                $dirty = true;
            }
        }

        if (str_contains($content, 'Log.d(TAG, "Manually set cookie: $cookieValue")')) {
            if ($isCheckOnly) {
                $this->error("[{$label}] PHPBridge.kt logs raw manually set cookie.");
                $inSync = false;
            } else {
                $content = str_replace(
                    'Log.d(TAG, "Manually set cookie: $cookieValue")',
                    'Log.d(TAG, "Manually set cookie: [REDACTED]")',
                    $content
                );
                $dirty = true;
            }
        }

        if ($dirty) {
            file_put_contents($file, $content);
            $this->info("[{$label}] Patched PHPBridge.kt.");
        }

        return $inSync;
    }

    /**
     * 6. LaravelCookieStore.kt verification & sync
     */
    protected function syncLaravelCookieStore(string $dir, bool $isCheckOnly, string $label): bool
    {
        $file = $dir.'/java/com/nativephp/mobile/security/LaravelCookieStore.kt';
        if (! file_exists($file)) {
            if ($isCheckOnly) {
                $this->error("[{$label}] Missing LaravelCookieStore.kt");

                return false;
            }

            return true;
        }

        $content = file_get_contents($file) ?: '';
        $dirty = false;
        $inSync = true;

        if (str_contains($content, 'Log.d(TAG, "🍪 Stored cookie: $name=$value")')) {
            if ($isCheckOnly) {
                $this->error("[{$label}] LaravelCookieStore.kt logs raw cookie value.");
                $inSync = false;
            } else {
                $content = str_replace(
                    'Log.d(TAG, "🍪 Stored cookie: $name=$value")',
                    'Log.d(TAG, "🍪 Stored cookie: $name=[REDACTED]")',
                    $content
                );
                $dirty = true;
            }
        }

        if (str_contains($content, 'Log.d(TAG, "📤 Cookie header: $cookieString")')) {
            if ($isCheckOnly) {
                $this->error("[{$label}] LaravelCookieStore.kt logs raw Cookie header.");
                $inSync = false;
            } else {
                $content = str_replace(
                    'Log.d(TAG, "📤 Cookie header: $cookieString")',
                    'Log.d(TAG, "📤 Cookie header: [REDACTED count=${cookies.size}]")',
                    $content
                );
                $dirty = true;
            }
        }

        if (str_contains($content, 'Log.d(TAG, "   → $key = $value")')) {
            if ($isCheckOnly) {
                $this->error("[{$label}] LaravelCookieStore.kt logs raw cookie key-value.");
                $inSync = false;
            } else {
                $content = str_replace(
                    'Log.d(TAG, "   → $key = $value")',
                    'Log.d(TAG, "   → $key = [REDACTED]")',
                    $content
                );
                $dirty = true;
            }
        }

        if (str_contains($content, 'Log.d(TAG, "📦 Stored cookies:")')) {
            if (! $isCheckOnly) {
                $content = str_replace(
                    'Log.d(TAG, "📦 Stored cookies:")',
                    'Log.d(TAG, "📦 Stored cookies (count=${cookies.size})")',
                    $content
                );
                $dirty = true;
            }
        }

        if ($dirty) {
            file_put_contents($file, $content);
            $this->info("[{$label}] Patched LaravelCookieStore.kt.");
        }

        return $inSync;
    }

    /**
     * 7. LaravelSecurity.kt verification & sync
     */
    protected function syncLaravelSecurity(string $dir, bool $isCheckOnly, string $label): bool
    {
        $file = $dir.'/java/com/nativephp/mobile/security/LaravelSecurity.kt';
        if (! file_exists($file)) {
            if ($isCheckOnly) {
                $this->error("[{$label}] Missing LaravelSecurity.kt");

                return false;
            }

            return true;
        }

        $content = file_get_contents($file) ?: '';
        $dirty = false;
        $inSync = true;

        $replacements = [
            'Log.d(TAG, "🔑 Extracted CSRF token from JSON: $csrfToken")' => 'Log.d(TAG, "🔑 Extracted CSRF token from JSON: [REDACTED]")',
            'Log.d(TAG, "🔑 Extracted CSRF token from form: $csrfToken")' => 'Log.d(TAG, "🔑 Extracted CSRF token from form: [REDACTED]")',
            'Log.d(TAG, "📥 Stored CSRF token manually: $token")' => 'Log.d(TAG, "📥 Stored CSRF token manually: [REDACTED]")',
        ];

        foreach ($replacements as $bad => $good) {
            if (str_contains($content, $bad)) {
                if ($isCheckOnly) {
                    $this->error("[{$label}] LaravelSecurity.kt logs raw CSRF token.");
                    $inSync = false;
                } else {
                    $content = str_replace($bad, $good, $content);
                    $dirty = true;
                }
            }
        }

        if ($dirty) {
            file_put_contents($file, $content);
            $this->info("[{$label}] Patched LaravelSecurity.kt.");
        }

        return $inSync;
    }
}
