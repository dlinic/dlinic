package com.nativephp.mobile.ui

import android.content.Intent
import android.content.pm.PackageManager
import android.content.pm.ApplicationInfo
import android.content.res.Configuration
import android.os.Bundle
import android.os.Looper
import android.os.Handler
import android.util.Log
import android.webkit.CookieManager
import androidx.fragment.app.FragmentActivity
import androidx.activity.compose.setContent
import com.nativephp.mobile.bridge.PHPBridge
import com.nativephp.mobile.bridge.PHPQueueWorker
import com.nativephp.mobile.bridge.LaravelEnvironment
import com.nativephp.mobile.bridge.registerBridgeFunctions
import com.nativephp.mobile.network.WebViewManager
import android.view.ViewGroup
import android.webkit.WebView
import androidx.activity.addCallback
import com.nativephp.mobile.utils.NativeActionCoordinator
import com.nativephp.mobile.utils.WebViewProvider
import com.nativephp.mobile.security.LaravelCookieStore
import com.nativephp.mobile.lifecycle.NativePHPLifecycle
import java.io.File
import java.net.URL
import android.webkit.WebChromeClient
import android.webkit.PermissionRequest
import androidx.compose.animation.*
import androidx.compose.animation.core.tween
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.layout.ime
import androidx.compose.material3.FabPosition
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.platform.LocalDensity
import kotlin.math.roundToInt
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.viewinterop.AndroidView
import androidx.core.view.WindowCompat
import androidx.core.view.WindowInsetsControllerCompat
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.graphics.Insets
import kotlinx.coroutines.launch

class MainActivity : FragmentActivity(), WebViewProvider {
    private lateinit var webView: WebView
    private val phpBridge = PHPBridge(this)
    private lateinit var laravelEnv: LaravelEnvironment
    private lateinit var webViewManager: WebViewManager
    private lateinit var coord: NativeActionCoordinator
    private var pendingDeepLink: String? = null
    private var trustedBackendOrigin: String? = null
    private var releaseOriginConfigurationMissing: Boolean = false
    private var hotReloadWatcherThread: Thread? = null
    private var queueWorker: PHPQueueWorker? = null
    private var shouldStopWatcher = false
    private var pendingInsets: Insets? = null
    private var showSplash by mutableStateOf(true)

    fun dismissSplash() {
        if (showSplash) {
            runOnUiThread {
                showSplash = false
            }
        }
    }

    // Status bar style configuration - replaced during build
    private val statusBarStyle = "auto"

    private var pendingWebPermissionRequest: PermissionRequest? = null
    private val cameraPermissionRequestCode = 10101
    private var fileChooserCallback: android.webkit.ValueCallback<Array<android.net.Uri>>? = null
    private val fileChooserRequestCode = 10102
    private var cameraCaptureUri: android.net.Uri? = null
    private var cameraCaptureFile: File? = null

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

    fun requestCameraPermissionForWeb(request: PermissionRequest) {
        requestMediaPermissionsForWeb(request)
    }

    fun requestMediaPermissionsForWeb(request: PermissionRequest) {
        pendingWebPermissionRequest = request
        val neededPermissions = mutableListOf<String>()
        val requestedResources = request.resources
        if (requestedResources.contains(PermissionRequest.RESOURCE_VIDEO_CAPTURE)) {
            if (androidx.core.content.ContextCompat.checkSelfPermission(this, android.Manifest.permission.CAMERA) != PackageManager.PERMISSION_GRANTED) {
                neededPermissions.add(android.Manifest.permission.CAMERA)
            }
        }
        if (requestedResources.contains(PermissionRequest.RESOURCE_AUDIO_CAPTURE)) {
            if (androidx.core.content.ContextCompat.checkSelfPermission(this, android.Manifest.permission.RECORD_AUDIO) != PackageManager.PERMISSION_GRANTED) {
                neededPermissions.add(android.Manifest.permission.RECORD_AUDIO)
            }
        }

        if (neededPermissions.isEmpty()) {
            runOnUiThread {
                pendingWebPermissionRequest?.grant(pendingWebPermissionRequest?.resources)
                pendingWebPermissionRequest = null
            }
        } else {
            androidx.core.app.ActivityCompat.requestPermissions(
                this,
                neededPermissions.toTypedArray(),
                cameraPermissionRequestCode
            )
        }
    }

    companion object {
        // Static instance holder for accessing MainActivity from other activities
        var instance: MainActivity? = null
            private set
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        instance = this
        trustedBackendOrigin = LaravelEnvironment.getTrustedBackendOrigin(this)
        val isDebuggable = (applicationInfo.flags and ApplicationInfo.FLAG_DEBUGGABLE) != 0
        releaseOriginConfigurationMissing = !isDebuggable && trustedBackendOrigin == null

        // Remote WebView debugging stays off unless explicitly enabled for local testing
        // (see LaravelEnvironment.isWebViewDebugAllowed). APK 1.0.24 had it on.
        WebView.setWebContentsDebuggingEnabled(LaravelEnvironment.isWebViewDebugAllowed(this))

        // Android 15 edge-to-edge compatibility fix
        WindowCompat.setDecorFitsSystemWindows(window, false)

        // Configure status bar icon colors
        configureStatusBar()

        // Apply window insets - inject as CSS variables for web content
        ViewCompat.setOnApplyWindowInsetsListener(window.decorView) { view, insets ->
            val systemBars = insets.getInsets(WindowInsetsCompat.Type.systemBars())
            val barsChanged = systemBars != pendingInsets
            pendingInsets = systemBars

            // Inject CSS custom properties into WebView if ready. This listener fires on
            // every frame while the keyboard slides, so only re-inject when the system
            // bars really changed: re-injecting rebuilt the page styles ~30 times per
            // keyboard animation and piled up page observers.
            if (barsChanged && ::webViewManager.isInitialized) {
                injectSafeAreaInsets(systemBars.left, systemBars.top, systemBars.right, systemBars.bottom)
            }

            // Detect keyboard visibility and inject class into WebView
            val imeVisible = insets.isVisible(WindowInsetsCompat.Type.ime())
            if (::webViewManager.isInitialized) {
                injectKeyboardVisibility(imeVisible)
            }

            insets
        }

        // Initialize WebView before setContent so it's available for composition
        webView = WebView(this).apply {
            layoutParams = ViewGroup.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT,
                ViewGroup.LayoutParams.MATCH_PARENT
            )
            settings.mediaPlaybackRequiresUserGesture = false
        }
        // Paint the app's own background (light or dark, as last reported by the page) behind the
        // page from the first frame, so no white frame shows between the splash and the page.
        DlinicNativeFeelBridge.applyBackground(this, webView, DlinicNativeFeelBridge.savedBackground(this))

        if (trustedBackendOrigin == null && !releaseOriginConfigurationMissing) {
            LaravelCookieStore.init(applicationContext)

            // Native PHP bridges are available only in explicit local development mode.
            registerBridgeFunctions(this, applicationContext)
        }

        handleDeepLinkIntent(intent)

        // Set up Compose UI
        setContent {
            MainScreen()
        }

        initializeEnvironmentAsync {
            // Setup WebView and managers FIRST
            webViewManager = WebViewManager(
                this,
                webView,
                phpBridge,
                trustedBackendOrigin,
                allowNativePhpBridge = trustedBackendOrigin == null && !releaseOriginConfigurationMissing
            )
            webViewManager.setup()
            // Native push token for the trusted backend page only (free FCM, no paid plugin).
            com.nativephp.mobile.push.DlinicPushBridge.attach(this, webView, trustedBackendOrigin)
            DlinicStatusBarBridge.attach(this, webView, trustedBackendOrigin)
            DlinicNativeFeelBridge.attach(this, webView, trustedBackendOrigin)
            if (trustedBackendOrigin == null && !releaseOriginConfigurationMissing) {
                coord = NativeActionCoordinator.install(this)
            }

            // Expose native interfaces only to the local development runtime.
            if (trustedBackendOrigin == null && !releaseOriginConfigurationMissing) {
                webView.addJavascriptInterface(AndroidBridge(), "AndroidBridge")
            }

            // Inject safe area insets BEFORE loading any URL to prevent content shift
            pendingInsets?.let {
                injectSafeAreaInsets(it.left, it.top, it.right, it.bottom)
            }

            // NOW load the URL after WebView is fully configured
            if (releaseOriginConfigurationMissing) {
                webView.loadDataWithBaseURL(
                    "about:blank",
                    "<meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width,initial-scale=1\"><div dir=\"rtl\" style=\"font:16px sans-serif;padding:24px\"><h2>التطبيق غير مهيأ للاتصال بالخادم الآمن</h2><p>يرجى تثبيت نسخة مرتبطة بخادم MyClinic موثوق عبر HTTPS.</p></div>",
                    "text/html",
                    "UTF-8",
                    null
                )
            } else {
                val target = pendingDeepLink ?: LaravelEnvironment.getStartURL(this)
                val fullUrl = trustedBackendOrigin?.let { trustedBackendUrl(it, target) }
                    ?: if (trustedBackendOrigin == null) "http://127.0.0.1$target" else null

                if (fullUrl == null) {
                    webView.loadDataWithBaseURL(
                        "about:blank",
                        "<meta charset=\"utf-8\"><div dir=\"rtl\" style=\"font:16px sans-serif;padding:24px\"><h2>تعذر فتح الصفحة المطلوبة بأمان</h2><p>أعد فتح التطبيق من رابط موثوق.</p></div>",
                        "text/html",
                        "UTF-8",
                        null
                    )
                } else {
                    webView.loadUrl(fullUrl)
                }
            }

            pendingDeepLink = null

            // Keep splash screen active until onPageFinished renders the page
            // Safety fallback timeout after 4.5s
            webView.postDelayed({
                dismissSplash()
            }, 4500)

            // Start hot reload watcher AFTER Laravel environment is initialized
            if (trustedBackendOrigin == null && !releaseOriginConfigurationMissing) {
                startHotReloadWatcher()
            }
            if (trustedBackendOrigin == null && !releaseOriginConfigurationMissing) {
                injectJavaScript(webView)
            }
        }

        onBackPressedDispatcher.addCallback(this) {
            // Ask the page first (window.__dlinicHandleBack, resources/js/mobile/services/nativeFeel.js):
            // "handled" = it closed an open sheet, dialog or menu; "exit" = this is the home tab, so
            // leave the app instead of walking back into sign-in pages. Anything else: page history.
            val goBackOrLeave = {
                if (webView.canGoBack()) {
                    webView.goBack()
                } else {
                    // Keep activity alive in background like standard Android messaging/social apps
                    // It only closes when the user swipes away the app from Recents
                    moveTaskToBack(true)
                }
            }
            // Only our own pages may answer: an outside page (the payment page, say) must not keep
            // the back button from working.
            val pageOrigin = webView.url?.let { url ->
                try {
                    val uri = android.net.Uri.parse(url)
                    val port = if (uri.port > 0) ":${uri.port}" else ""
                    "${uri.scheme}://${uri.host}$port"
                } catch (e: Exception) { null }
            }
            val trustedOrigin = trustedBackendOrigin?.trimEnd('/')
            // No remote origin (the app runs its own local server): the pages are ours.
            val pageIsOurs = trustedOrigin == null || pageOrigin.equals(trustedOrigin, ignoreCase = true)
            if (!pageIsOurs) {
                goBackOrLeave()
                return@addCallback
            }
            try {
                webView.evaluateJavascript(
                    "(function(){try{return window.__dlinicHandleBack?String(window.__dlinicHandleBack()):'none'}catch(e){return 'none'}})()"
                ) { result ->
                    when (result?.trim('"')) {
                        "handled" -> Unit
                        "exit" -> moveTaskToBack(true)
                        else -> goBackOrLeave()
                    }
                }
            } catch (exception: Exception) {
                goBackOrLeave()
            }
        }
    }

     override fun onConfigurationChanged(newConfig: Configuration) {
        super.onConfigurationChanged(newConfig)
        Log.d("MainActivity", "🌀 Config changed: orientation = ${newConfig.orientation}")

        // Re-inject safe area insets on orientation change
        pendingInsets?.let {
            injectSafeAreaInsets(it.left, it.top, it.right, it.bottom)
        }

        // Reconfigure status bar on theme change
        if ((newConfig.uiMode and Configuration.UI_MODE_NIGHT_MASK) != 0) {
            configureStatusBar()
        }
    }

    /**
     * Configure status bar and navigation bar colors and icon appearance based on config
     * - auto: Detect from system theme (light icons in dark mode, dark icons in light mode)
     * - light: Always use light/white icons
     * - dark: Always use dark icons
     *
     * For edge-to-edge mode, system bars are transparent to allow content to draw behind them
     */
    @Suppress("DEPRECATION")
    private fun configureStatusBar() {
        val windowInsetsController = WindowInsetsControllerCompat(window, window.decorView)

        // Make status bar and navigation bar transparent for edge-to-edge
        window.statusBarColor = android.graphics.Color.TRANSPARENT
        window.navigationBarColor = android.graphics.Color.TRANSPARENT

        when (statusBarStyle) {
            "auto" -> {
                // Auto-detect from system theme
                val isSystemDarkMode = (resources.configuration.uiMode and
                    Configuration.UI_MODE_NIGHT_MASK) == Configuration.UI_MODE_NIGHT_YES

                // Light status/nav bars (dark icons) for light theme
                // Dark status/nav bars (light icons) for dark theme
                windowInsetsController.isAppearanceLightStatusBars = !isSystemDarkMode
                windowInsetsController.isAppearanceLightNavigationBars = !isSystemDarkMode

                Log.d("StatusBar", "🎨 System bars style: auto (system ${if (isSystemDarkMode) "dark" else "light"} mode)")
                Log.d("StatusBar", "🎨 Using ${if (!isSystemDarkMode) "dark" else "light"} icons with transparent background")
            }
            "light" -> {
                // Light/white icons (for dark backgrounds)
                windowInsetsController.isAppearanceLightStatusBars = false
                windowInsetsController.isAppearanceLightNavigationBars = false

                Log.d("StatusBar", "🎨 System bars style: light (white icons with transparent background)")
            }
            "dark" -> {
                // Dark icons (for light backgrounds)
                windowInsetsController.isAppearanceLightStatusBars = true
                windowInsetsController.isAppearanceLightNavigationBars = true

                Log.d("StatusBar", "🎨 System bars style: dark (dark icons with transparent background)")
            }
            else -> {
                Log.w("StatusBar", "⚠️ Unknown status bar style: $statusBarStyle, defaulting to auto")
                // Default to auto
                val isSystemDarkMode = (resources.configuration.uiMode and
                    Configuration.UI_MODE_NIGHT_MASK) == Configuration.UI_MODE_NIGHT_YES
                windowInsetsController.isAppearanceLightStatusBars = !isSystemDarkMode
                windowInsetsController.isAppearanceLightNavigationBars = !isSystemDarkMode
            }
        }
    }

    private fun initializeEnvironmentAsync(onReady: () -> Unit) {
        if (trustedBackendOrigin != null || releaseOriginConfigurationMissing) {
            Handler(Looper.getMainLooper()).post { onReady() }
            return
        }

        Thread {
            Log.d("LaravelInit", "Starting async Laravel extraction...")
            laravelEnv = LaravelEnvironment(this)
            laravelEnv.initialize()

            Log.d("LaravelInit", "Laravel environment ready")

            // Check runtime mode from bundle_meta.json
            val runtimeMode = LaravelEnvironment.getRuntimeMode(this)
            Log.d("LaravelInit", "Runtime mode: $runtimeMode")

            if (runtimeMode == "classic") {
                Log.d("LaravelInit", "Classic mode configured — skipping persistent runtime boot")
            } else {
                // Boot persistent PHP runtime BEFORE WebView loads
                // This boots Laravel once — all subsequent requests dispatch through the live interpreter
                val bootStart = System.currentTimeMillis()
                val booted = phpBridge.bootPersistentRuntime()
                val bootTime = System.currentTimeMillis() - bootStart

                if (booted) {
                    Log.d("LaravelInit", "Persistent runtime booted in ${bootTime}ms — requests will skip init/shutdown")

                    // Start background queue worker after persistent runtime is ready
                    queueWorker = PHPQueueWorker(phpBridge).also { it.start() }
                } else {
                    Log.w("LaravelInit", "Persistent runtime boot failed after ${bootTime}ms — falling back to classic mode")
                }
            }

            Handler(Looper.getMainLooper()).post {
                onReady()
            }
        }.start()
    }

    private fun trustedBackendUrl(origin: String, route: String?): String? {
        val rawRoute = route?.takeIf { it.isNotBlank() } ?: "/"
        if (!rawRoute.startsWith("/") || rawRoute.startsWith("//") || rawRoute.contains('\\')) return null

        val uri = android.net.Uri.parse(rawRoute)
        if (uri.scheme != null || uri.authority != null || uri.path.isNullOrEmpty() || !uri.path!!.startsWith("/")) return null
        if (uri.pathSegments.any { it == "." || it == ".." }) return null

        if (uri.queryParameterNames.any { key ->
                val normalized = key.lowercase()
                listOf("token", "secret", "password", "api_key", "authorization", "hmac").any(normalized::contains)
            }) return null

        return origin.trimEnd('/') + uri.encodedPath + (uri.encodedQuery?.let { "?$it" } ?: "")
    }

    private fun routeFromDeepLink(value: String): String? {
        val uri = android.net.Uri.parse(value)
        return when (uri.scheme?.lowercase()) {
            "http", "https" -> {
                val host = uri.host ?: return null
                if (trustedBackendOrigin != null) {
                    if (!sameOrigin(uri, android.net.Uri.parse(trustedBackendOrigin!!))) return null
                } else if (releaseOriginConfigurationMissing ||
                    !(host.equals("127.0.0.1", true) || host.equals("localhost", true))) {
                    return null
                }
                (uri.encodedPath?.takeIf { it.isNotEmpty() } ?: "/") +
                    (uri.encodedQuery?.let { "?$it" } ?: "")
            }
            null -> value
            // "dlinic" = NATIVEPHP_DEEPLINK_SCHEME (e.g. Paymob's return page sends dlinic://mobile/...).
            "nativephp", "dlinic" -> {
                val host = uri.host.orEmpty()
                val path = uri.encodedPath.orEmpty()
                buildString {
                    if (host.isNotEmpty()) append("/").append(host)
                    append(path.ifEmpty { if (host.isEmpty()) "/" else "" })
                    uri.encodedQuery?.let { append("?").append(it) }
                }
            }
            else -> null
        }
    }

    private fun sameOrigin(first: android.net.Uri, second: android.net.Uri): Boolean =
        first.scheme.equals(second.scheme, ignoreCase = true) &&
            first.host.equals(second.host, ignoreCase = true) &&
            effectivePort(first) == effectivePort(second)

    private fun effectivePort(uri: android.net.Uri): Int = when {
        uri.port >= 0 -> uri.port
        uri.scheme.equals("https", ignoreCase = true) -> 443
        uri.scheme.equals("http", ignoreCase = true) -> 80
        else -> -1
    }

    private fun navigateToApplicationRoute(route: String) {
        if (trustedBackendUrl("https://route-validation.invalid", route) == null) {
            Log.w("DeepLink", "Rejected a route that did not match the application route policy.")
            pendingDeepLink = null
            return
        }
        if (releaseOriginConfigurationMissing) {
            pendingDeepLink = null
            return
        }
        pendingDeepLink = route
        if (!::webViewManager.isInitialized) return

        val target = trustedBackendOrigin?.let { trustedBackendUrl(it, route) }
            ?: if (trustedBackendOrigin == null) "http://127.0.0.1$route" else null
        if (target == null) {
            pendingDeepLink = null
            Log.w("DeepLink", "Rejected a route that did not match the trusted origin policy.")
            return
        }

        webView.loadUrl(target)
        pendingDeepLink = null
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        handleDeepLinkIntent(intent)

        // Post lifecycle event for plugins
        if (trustedBackendOrigin == null && !releaseOriginConfigurationMissing) intent.data?.let { uri ->
            NativePHPLifecycle.post(
                NativePHPLifecycle.Events.ON_NEW_INTENT,
                mapOf("url" to uri.toString())
            )
        }
    }

    override fun onResume() {
        super.onResume()
        if (trustedBackendOrigin == null && !releaseOriginConfigurationMissing) {
            NativePHPLifecycle.post(NativePHPLifecycle.Events.ON_RESUME)
        }
    }

    override fun onPause() {
        super.onPause()
        if (trustedBackendOrigin == null && !releaseOriginConfigurationMissing) {
            NativePHPLifecycle.post(NativePHPLifecycle.Events.ON_PAUSE)
        }
    }

    private fun handleDeepLinkIntent(intent: Intent?) {
        // Check for notification URL extra (from local notification taps or foreground push)
        val notificationUrl = intent?.getStringExtra("notification_url")
        if (!notificationUrl.isNullOrEmpty()) {
            Log.d("DeepLink", "Notification route received.")
            routeFromDeepLink(notificationUrl)?.let(::navigateToApplicationRoute)
            return
        }

        // Check for deep link URL from FCM data payload (background/killed push notifications)
        val fcmUrl = intent?.getStringExtra("url") ?: intent?.getStringExtra("link")
        if (!fcmUrl.isNullOrEmpty()) {
            Log.d("DeepLink", "Push notification route received.")
            routeFromDeepLink(fcmUrl)?.let(::navigateToApplicationRoute)
            return
        }

        val uri = intent?.data ?: return
        Log.d("DeepLink", "Deep link received: scheme=${uri.scheme}, host=${uri.host}")

        // Check if this is an OAuth callback from nativephp:// scheme
        if (uri.scheme == "nativephp") {
            Log.d("OAuth", "🔐 OAuth callback detected from scheme: ${uri.scheme}")
            Log.d("OAuth", "🔐 OAuth callback received.")
            Log.d("OAuth", "🔐 OAuth callback query: [REDACTED]")
            
            // Check for common OAuth parameters
            val code = uri.getQueryParameter("code")
            if (code != null) {
                Log.d("OAuth", "✅ OAuth authorization code received: [REDACTED]")
            }
        }

        val laravelUrl = routeFromDeepLink(uri.toString()) ?: run {
            Log.w("DeepLink", "Rejected an untrusted deep link.")
            return
        }

        Log.d("DeepLink", "Saving validated app route for later.")
        navigateToApplicationRoute(laravelUrl)
    }


    private fun initializeEnvironment() {
        clearAllCookies()
        laravelEnv = LaravelEnvironment(this)
        laravelEnv.initialize()

    }

    fun clearAllCookies() {
        val cookieManager = CookieManager.getInstance()
        cookieManager.removeAllCookies(null)
        cookieManager.flush()
        Log.d("CookieInfo", "All cookies cleared")
    }


    override fun onDestroy() {
        super.onDestroy()
        instance = null

        if (trustedBackendOrigin == null && !releaseOriginConfigurationMissing) {
            NativePHPLifecycle.post(NativePHPLifecycle.Events.ON_DESTROY)
        }

        // Clean up coordinator fragment to prevent memory leaks
        if (::coord.isInitialized) {
            supportFragmentManager.beginTransaction()
                .remove(coord)
                .commitNowAllowingStateLoss()
        }

        if (::webViewManager.isInitialized) {
            val chromeClient = webView.webChromeClient
            if (chromeClient is WebChromeClient) {
                chromeClient.onHideCustomView()
            }
        }

        // Stop hot reload watcher thread
        shouldStopWatcher = true
        hotReloadWatcherThread?.interrupt()

        // Stop background queue worker before persistent runtime shutdown
        queueWorker?.stop()

        // Shutdown persistent runtime before cleanup
        if (phpBridge.isPersistentMode()) {
            phpBridge.shutdownPersistentRuntime()
        }

        // A release build loads the hosted site and never sets up the local Laravel files:
        // cleaning them up then would crash the app as it closes.
        // The same holds for the embedded PHP: it only runs when the app serves its own local
        // Laravel, so the native shutdown is called only then (on a never-started runtime it can crash).
        if (::laravelEnv.isInitialized) {
            laravelEnv.cleanup()
            try {
                phpBridge.shutdown()
            } catch (e: Throwable) {
                Log.w("MainActivity", "PHP shutdown failed: ${e.message}")
            }
        }
    }

    override fun getWebView(): WebView {
        return webView
    }

    override fun onRequestPermissionsResult(
        requestCode: Int,
        permissions: Array<out String>,
        grantResults: IntArray
    ) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults)

        // Post lifecycle event for each permission result
        permissions.forEachIndexed { index, permission ->
            val granted = grantResults.getOrNull(index) == PackageManager.PERMISSION_GRANTED
            NativePHPLifecycle.post(
                NativePHPLifecycle.Events.ON_PERMISSION_RESULT,
                mapOf(
                    "permission" to permission,
                    "granted" to granted,
                    "requestCode" to requestCode
                )
            )
        }

        when (requestCode) {
            1001 -> {
                if ((grantResults.isNotEmpty() && grantResults[0] == PackageManager.PERMISSION_GRANTED)) {
                    Log.d("Permission", "✅ Location permission granted")
                    // Optionally re-trigger the location fetch
                } else {
                    Log.e("Permission", "❌ Location permission denied")
                }
            }
            1002 -> {
                if ((grantResults.isNotEmpty() && grantResults[0] == PackageManager.PERMISSION_GRANTED)) {
                    Log.d("Permission", "✅ Push notification permission granted")
                } else {
                    Log.e("Permission", "❌ Push notification permission denied")
                }
            }
            cameraPermissionRequestCode -> {
                val granted = grantResults.isNotEmpty() && grantResults.all { it == PackageManager.PERMISSION_GRANTED }
                runOnUiThread {
                    if (granted) {
                        Log.d("Permission", "✅ Media permissions granted for WebView")
                        pendingWebPermissionRequest?.grant(pendingWebPermissionRequest?.resources)
                    } else {
                        Log.e("Permission", "❌ Media permissions denied for WebView")
                        pendingWebPermissionRequest?.deny()
                    }
                    pendingWebPermissionRequest = null
                }
            }
        }
    }

    private fun startHotReloadWatcher() {
        if (!isDebugVersion()) return

        // Configure WebView for development - disable caching for hot reload
        webView.settings.cacheMode = android.webkit.WebSettings.LOAD_NO_CACHE

        hotReloadWatcherThread = Thread {
            val appStorageDir = File(filesDir.parent, "app_storage")
            val reloadFile = File("${appStorageDir.absolutePath}/laravel/storage/framework/reload_signal.json")
            var lastModified: Long = 0

            while (!shouldStopWatcher && !Thread.currentThread().isInterrupted) {
                try {
                    if (reloadFile.exists() && reloadFile.lastModified() > lastModified) {
                        lastModified = reloadFile.lastModified()

                        runOnUiThread {
                            webView.stopLoading()
                            webView.clearCache(true)
                            webView.clearHistory()
                            webView.clearFormData()

                            val currentUrl = webView.url ?: "http://127.0.0.1/"
                            val separator = if (currentUrl.contains("?")) "&" else "?"
                            val cacheBustUrl = "${currentUrl}${separator}_cb=${System.currentTimeMillis()}"

                            Handler(Looper.getMainLooper()).postDelayed({
                                webView.loadUrl(cacheBustUrl)
                            }, 100)
                        }
                    }

                    Thread.sleep(500)
                } catch (e: InterruptedException) {
                    break
                } catch (e: Exception) {
                    Log.e("HotReload", "Watcher error: ${e.message}", e)
                    Thread.sleep(1000)
                }
            }
        }
        hotReloadWatcherThread?.start()
    }

    private fun isDebugVersion(): Boolean {
        return try {
            val appStorageDir = File(filesDir.parent, "app_storage")
            val versionFile = File(appStorageDir, "laravel/.version")

            if (versionFile.exists()) {
                val version = versionFile.readText().trim().trim('"').trim('\'')
                version.equals("DEBUG", ignoreCase = true)
            } else {
                false
            }
        } catch (e: Exception) {
            false
        }
    }


    private fun injectJavaScript(view: WebView) {
        val jsCode = """
        (function() {
            // Add platform identifier class
            document.body.classList.add('nativephp-android');

            // 🌐 Native event bridge
            const listeners = {};

            const Native = {
                on: function(eventName, callback) {
                    if (!listeners[eventName]) {
                        listeners[eventName] = [];
                    }
                    listeners[eventName].push(callback);
                },
                off: function(eventName, callback) {
                    if (listeners[eventName]) {
                        listeners[eventName] = listeners[eventName].filter(cb => cb !== callback);
                    }
                },
                dispatch: function(eventName, payload) {
                    const cbs = listeners[eventName] || [];
                    cbs.forEach(cb => cb(payload, eventName));
                },
                openDrawer: function() {
                    if (window.AndroidBridge) {
                        window.AndroidBridge.openDrawer();
                    }
                }
            };

            window.Native = Native;

            document.addEventListener("native-event", function (e) {
                // Normalize event names by removing leading backslashes
                let eventName = e.detail.event.replace(/^(\\\\)+/, '');
                const payload = e.detail.payload;

                // Dispatch with normalized event name
                Native.dispatch(eventName, payload);

                // Also dispatch to Livewire if available
                if (window.Livewire && typeof window.Livewire.dispatch === 'function') {
                    window.Livewire.dispatch('native:' + eventName, payload);
                }
            });
        })();
        """
        view.evaluateJavascript(jsCode, null)
    }

    private fun injectSafeAreaInsets(left: Int, top: Int, right: Int, bottom: Int) {
        val density = resources.displayMetrics.density
        val displayMetrics = resources.displayMetrics

        // Get current screen dimensions (rotated)
        val currentWidthPx = (displayMetrics.widthPixels / density).toInt()
        val currentHeightPx = (displayMetrics.heightPixels / density).toInt()

        // Determine natural (portrait) dimensions
        // The smaller dimension is always the width in portrait orientation
        val portraitWidthPx = minOf(currentWidthPx, currentHeightPx)
        val portraitHeightPx = maxOf(currentWidthPx, currentHeightPx)

        val leftPx = (left / density).toInt()
        var topPx = (top / density).toInt()
        val rightPx = (right / density).toInt()
        val bottomPx = (bottom / density).toInt()

        // Check if native top bar is present - if so, set top inset to 0
        // The native top bar already handles status bar spacing
        val hasTopBar = NativeUIState.topBarData.value != null
        if (hasTopBar) {
            topPx = 0
            Log.d("SafeArea", "Native top bar detected - setting top inset to 0")
        }

        // Get actual device orientation from Android Configuration
        val isPortrait = resources.configuration.orientation == Configuration.ORIENTATION_PORTRAIT

        Log.d("SafeArea", "Device orientation: ${if (isPortrait) "Portrait" else "Landscape"}")
        Log.d("SafeArea", "Current screen dimensions: ${currentWidthPx}x${currentHeightPx}")
        Log.d("SafeArea", "Natural (portrait) dimensions: ${portraitWidthPx}x${portraitHeightPx}")
        Log.d("SafeArea", "Injecting insets: top=${topPx}px, right=${rightPx}px, bottom=${bottomPx}px, left=${leftPx}px")

        // Inject CSS as early as possible - create a self-executing function that runs immediately
        // and also sets up listeners for Livewire navigation to persist styles
        val jsCode = """
        (function() {
            function injectSafeAreaStyles() {
                // Remove existing safe-area style to avoid duplicates
                const existingStyle = document.getElementById('nativephp-safe-area-style');
                if (existingStyle) {
                    existingStyle.remove();
                }

                // Create style element with inset CSS variables and helper class
                const style = document.createElement('style');
                style.id = 'nativephp-safe-area-style';
                style.setAttribute('data-nativephp-persist', 'true');
                style.textContent = ':root { --inset-top: ${topPx}px; --inset-right: ${rightPx}px; --inset-bottom: ${bottomPx}px; --inset-left: ${leftPx}px; } .nativephp-safe-area { ${if (isPortrait) "padding-top: var(--inset-top); padding-bottom: var(--inset-bottom);" else "padding-right: var(--inset-right); padding-left: var(--inset-left);"} }';

                // Try to insert into head, or create head if it doesn't exist yet
                if (!document.head) {
                    const head = document.createElement('head');
                    if (document.documentElement) {
                        document.documentElement.insertBefore(head, document.documentElement.firstChild);
                    }
                }

                if (document.head) {
                    // Insert at the BEGINNING of head for highest priority
                    if (document.head.firstChild) {
                        document.head.insertBefore(style, document.head.firstChild);
                    } else {
                        document.head.appendChild(style);
                    }
                }

                // Also set CSS variables directly on documentElement for immediate availability
                // These persist across Livewire navigate because html element is not replaced
                if (document.documentElement) {
                    document.documentElement.style.setProperty('--inset-top', '${topPx}px');
                    document.documentElement.style.setProperty('--inset-right', '${rightPx}px');
                    document.documentElement.style.setProperty('--inset-bottom', '${bottomPx}px');
                    document.documentElement.style.setProperty('--inset-left', '${leftPx}px');

                    // Add orientation class to HTML element for Tailwind targeting
                    document.documentElement.classList.remove('portrait', 'landscape');
                    document.documentElement.classList.add('${if (isPortrait) "portrait" else "landscape"}');
                }

                console.log('SafeArea injected at ' + document.readyState + ': ${if (isPortrait) "portrait" else "landscape"}');
            }

            // Inject immediately
            injectSafeAreaStyles();

            // Re-inject when DOM is ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', injectSafeAreaStyles);
            }

            // IMPORTANT: Re-inject after Livewire navigation to persist styles
            // Livewire can swap out the <head> content during navigate: true transitions
            document.addEventListener('livewire:navigated', function() {
                console.log('Livewire navigated - re-injecting safe area styles');
                injectSafeAreaStyles();
            });

            // Also listen for the older wire:navigate event (Livewire 2.x compatibility)
            document.addEventListener('wire:navigate', function() {
                console.log('Wire navigate - re-injecting safe area styles');
                injectSafeAreaStyles();
            });

            // Auto-synchronize native Android status bar icon colors based on dark/light mode
            function syncNativeStatusBar() {
                try {
                    const isDark = document.documentElement.classList.contains('dark');
                    if (window.AndroidBridge && typeof window.AndroidBridge.setStatusBarStyle === 'function') {
                        window.AndroidBridge.setStatusBarStyle(isDark ? 'light' : 'dark');
                    }
                } catch(e) {}
            }
            syncNativeStatusBar();
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', syncNativeStatusBar);
            }
            if (window.MutationObserver) {
                try {
                    const target = document.documentElement || document.body;
                    if (target) {
                        const obs = new MutationObserver(function() { syncNativeStatusBar(); });
                        obs.observe(target, { attributes: true, attributeFilter: ['class'] });
                    } else {
                        document.addEventListener('DOMContentLoaded', function() {
                            if (document.documentElement) {
                                const obs = new MutationObserver(function() { syncNativeStatusBar(); });
                                obs.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
                            }
                        });
                    }
                } catch(e) {}
            }
        })();
        """
        webView.evaluateJavascript(jsCode, null)
    }

    // Public function called by WebViewManager on page load
    fun injectSafeAreaInsetsToWebView() {
        pendingInsets?.let {
            injectSafeAreaInsets(it.left, it.top, it.right, it.bottom)
        }
    }

    // Track keyboard visibility state to avoid redundant JS calls
    private var lastKeyboardVisible: Boolean? = null

    private fun injectKeyboardVisibility(isVisible: Boolean) {
        // Only inject if state actually changed
        if (lastKeyboardVisible == isVisible) return
        lastKeyboardVisible = isVisible

        // Update UI state so Compose components can react (e.g., hide bottom nav)
        NativeUIState.setKeyboardVisible(isVisible)

        val jsCode = if (isVisible) {
            "document.body.classList.add('keyboard-visible');"
        } else {
            "document.body.classList.remove('keyboard-visible');"
        }
        webView.evaluateJavascript(jsCode, null)
        Log.d("Keyboard", "⌨️ Keyboard visibility changed: $isVisible")
    }

    /**
     * Extract path and query from URL, handling both full URLs and relative paths
     * Supports Laravel route() helper output and relative paths
     */
    private fun extractPath(url: String): String {
                Log.d("Navigation", "Received a navigation request.")

        return try {
            if (url.startsWith("http://") || url.startsWith("https://")) {
                // Parse as full URL and extract path + query
                val parsedUrl = URL(url)
                // URL.getPath() returns empty string for root, not null - handle both cases
                val path = if (parsedUrl.path.isNullOrEmpty()) "/" else parsedUrl.path
                val query = parsedUrl.query
                val result = if (query != null) "$path?$query" else path
                Log.d("Navigation", "✅ Extracted path from full URL: $result")
                result
            } else if (url.startsWith("/")) {
                // Already a path
                Log.d("Navigation", "Using an application-relative route.")
                url
            } else {
                // Relative path, prepend /
                val result = "/$url"
                Log.d("Navigation", "✅ Converted relative to absolute: $result")
                result
            }
        } catch (e: Exception) {
            Log.e("Navigation", "Unable to parse a navigation request.")
            // Fallback: treat as relative path
            val fallback = if (url.startsWith("/")) url else "/$url"
            Log.d("Navigation", "Using the application-relative fallback route.")
            fallback
        }
    }

    /**
     * Navigate using Inertia router if available, otherwise fall back to direct navigation.
     * This allows native edge component clicks to integrate with Inertia.js for SPA-like
     * navigation while maintaining compatibility with non-Inertia apps.
     */
    private fun navigateWithInertia(url: String) {
        if (releaseOriginConfigurationMissing) return
        val path = if (trustedBackendOrigin != null || releaseOriginConfigurationMissing) {
            routeFromDeepLink(url) ?: return
        } else {
            extractPath(url)
        }
        if (trustedBackendOrigin != null && trustedBackendUrl(trustedBackendOrigin!!, path) == null) return
        Log.d("Navigation", "Navigating through a validated application route.")

        // Escape the path for JavaScript string (use double quotes to avoid issues with /)
        val escapedPath = path.replace("\\", "\\\\").replace("\"", "\\\"")

        val jsCode = """
            (function() {
                var path = "$escapedPath";
                // Check if Inertia router is available
                if (typeof window.router !== 'undefined' && typeof window.router.visit === 'function') {
                    window.router.visit(path);
                } else {
                    window.location.href = path;
                }
            })();
        """.trimIndent()

        webView.evaluateJavascript(jsCode, null)
    }

    /**
     * Main Compose UI screen with WebView, navigation, and overlays
     * Side drawer wraps everything to avoid touch blocking issues
     */
    @OptIn(ExperimentalLayoutApi::class)
    @Composable
    private fun MainScreen() {
        Box(Modifier.fillMaxSize()) {
            if (trustedBackendOrigin != null || releaseOriginConfigurationMissing) {
                // The WebView keeps its full size while the keyboard opens and closes.
                // Resizing it (every frame, or once when the keyboard settled) made the
                // page and its bottom sheets jump. Instead the page gets the keyboard's
                // final height once, as soon as the keyboard starts to move, and lifts
                // its own content with a short CSS transition (see the mobile layout's
                // window.__dlinicKeyboard).
                val density = LocalDensity.current
                val imeTargetPx = WindowInsets.imeAnimationTarget.getBottom(density)
                val imeTargetCss = with(density) { imeTargetPx.toDp().value.roundToInt() }
                LaunchedEffect(imeTargetCss) {
                    webView.evaluateJavascript(
                        "window.__dlinicKeyboard && window.__dlinicKeyboard($imeTargetCss);",
                        null
                    )
                }
                AndroidView(
                    factory = { webView },
                    modifier = Modifier.fillMaxSize()
                )
            } else {
            // Side drawer wraps the main content (correct ModalNavigationDrawer usage)
            SideDrawerContent(
                content = {
                    // Get FAB position from state
                    val fabData by NativeUIState.fabData
                    val fabPosition = when (fabData?.position?.lowercase()) {
                        "center" -> FabPosition.Center
                        "start" -> FabPosition.Start
                        else -> FabPosition.End  // Default to end (bottom-right)
                    }

                    // Scaffold provides standard Material3 layout with FAB support
                    // Configure for edge-to-edge by using zero content window insets
                    Scaffold(
                        // Same colour as the page behind it (see DlinicNativeFeelBridge), not Material white.
                        containerColor = Color(DlinicNativeFeelBridge.savedBackground(this@MainActivity)),
                        topBar = {
                            NativeTopBar(
                                onMenuClick = {
                                    Log.d("Navigation", "🍔 Menu button clicked - opening drawer")
                                },
                                onNavigate = { url ->
                                    Log.d("Navigation", "⚡ TopBar action navigation clicked")
                                    navigateWithInertia(url)
                                }
                            )
                        },
                        bottomBar = {
                            BottomNavigationContent()
                        },
                        floatingActionButton = {
                            NativeFab(
                                onNavigate = { url ->
                                    Log.d("Navigation", "🖱️ FAB navigation clicked")
                                    navigateWithInertia(url)
                                },
                                onEvent = { eventName ->
                                    Log.d("NativeEvent", "🖱️ FAB event dispatched: $eventName")
                                    // Dispatch native event via JavaScript
                                    val jsCode = """
                                        if (window.Native) {
                                            window.Native.dispatch('$eventName', {});
                                        }
                                    """.trimIndent()
                                    webView.evaluateJavascript(jsCode, null)
                                }
                            )
                        },
                        floatingActionButtonPosition = fabPosition,
                        contentWindowInsets = WindowInsets(0, 0, 0, 0)
                    ) { paddingValues ->
                        // Main content: WebView only
                        // Use paddingValues to respect TopBar and BottomNav heights
                        // IMPORTANT: Add IME (keyboard) inset padding so content isn't hidden behind keyboard

                        AndroidView(
                            factory = { webView },
                            modifier = Modifier
                                .fillMaxSize()
                                .padding(paddingValues)
                                .consumeWindowInsets(paddingValues)
                                .windowInsetsPadding(WindowInsets.ime),
                            update = { view ->
                                // Force layout recalculation when Compose size changes
                                // This ensures viewport units (100vh, 100vw) work correctly
                                view.requestLayout()
                            }
                        )
                    }
                }
            )
            }

            // Splash overlay with fade animation (full screen, no insets)
            AnimatedVisibility(
                visible = showSplash,
                exit = fadeOut(animationSpec = tween(300))
            ) {
                SplashScreen()
            }
        }
    }

    /**
     * Splash screen composable - shows custom Dlinic logo and elegant progress indicator
     */
    @Composable
    private fun SplashScreen() {
        val splashResourceId = remember {
            try {
                val id = resources.getIdentifier("splash", "drawable", packageName)
                if (id != 0) id else resources.getIdentifier("dlinic_logo", "drawable", packageName)
            } catch (e: Exception) {
                0
            }
        }

        // Default splash background is always light (Color.White)
        val bgColor = Color.White

        Box(
            modifier = Modifier
                .fillMaxSize()
                .background(bgColor),
            contentAlignment = Alignment.Center
        ) {
            if (splashResourceId != 0) {
                Image(
                    painter = painterResource(id = splashResourceId),
                    contentDescription = "Dlinic App",
                    modifier = Modifier
                        .width(186.dp)
                        .height(279.dp),
                    contentScale = ContentScale.Fit
                )
            }

            androidx.compose.material3.CircularProgressIndicator(
                modifier = Modifier
                    .align(Alignment.Center)
                    .offset(y = 175.dp)
                    .size(36.dp),
                color = Color(0xFF0284C7),
                strokeWidth = 3.dp
            )
        }
    }

    /**
     * Bottom navigation composable
     * Hides with animation when keyboard is visible to prevent layout conflicts
     */
    @Composable
    private fun BottomNavigationContent() {
        val isKeyboardVisible by NativeUIState.isKeyboardVisible
        val bottomNavData by NativeUIState.bottomNavData

        val systemInDarkMode = isSystemInDarkTheme()
        val useDarkTheme = bottomNavData?.dark ?: systemInDarkMode
        val colorScheme = if (useDarkTheme) darkColorScheme() else lightColorScheme()

        // Animate bottom nav visibility - slide down when keyboard opens
        AnimatedVisibility(
            visible = !isKeyboardVisible,
            enter = slideInVertically(
                initialOffsetY = { it },
                animationSpec = tween(150)
            ),
            exit = slideOutVertically(
                targetOffsetY = { it },
                animationSpec = tween(150)
            )
        ) {
            MaterialTheme(colorScheme = colorScheme) {
                NativeBottomNavigation(
                    onNavigate = { url ->
                        Log.d("Navigation", "🖱️ Bottom nav item clicked")
                        navigateWithInertia(url)
                    }
                )
            }
        }
    }

    /**
     * Side drawer composable - wraps main content in ModalNavigationDrawer
     */
    @Composable
    private fun SideDrawerContent(content: @Composable () -> Unit) {
        val systemInDarkMode = isSystemInDarkTheme()
        val sideNavData by NativeUIState.sideNavData
        val useDarkTheme = sideNavData?.dark ?: systemInDarkMode
        val colorScheme = if (useDarkTheme) darkColorScheme() else lightColorScheme()

        MaterialTheme(colorScheme = colorScheme) {
            NativeSideDrawer(
                onNavigate = { url ->
                    Log.d("Navigation", "🖱️ Side nav item clicked")
                    navigateWithInertia(url)
                },
                onDrawerStateChange = { isOpen ->
                    Log.d("SideDrawer", "Drawer state changed: $isOpen")
                },
                content = content
            )
        }
    }

    inner class AndroidBridge {
        @android.webkit.JavascriptInterface
        fun openDrawer() {
            Log.d("AndroidBridge", "🖱️ openDrawer() called from JavaScript")
            runOnUiThread {
                // Check if we have side nav data first
                val hasData = NativeUIState.sideNavData.value != null &&
                             !NativeUIState.sideNavData.value?.children.isNullOrEmpty()

                if (!hasData) {
                    Log.w("AndroidBridge", "⚠️ Cannot open drawer - no side nav data available")
                    return@runOnUiThread
                }

                if (NativeUIState.drawerScope == null) {
                    Log.e("AndroidBridge", "❌ drawerScope is null!")
                    return@runOnUiThread
                }
                if (NativeUIState.drawerState == null) {
                    Log.e("AndroidBridge", "❌ drawerState is null!")
                    return@runOnUiThread
                }

                // Open drawer via Compose state
                NativeUIState.drawerScope?.launch {
                    NativeUIState.drawerState?.open()
                    Log.d("AndroidBridge", "✅ Drawer opened!")
                }
            }
        }

        @android.webkit.JavascriptInterface
        fun setStatusBarStyle(style: String) {
            Log.d("AndroidBridge", "🎨 setStatusBarStyle called from JS: $style")
            runOnUiThread {
                try {
                    val windowInsetsController = WindowInsetsControllerCompat(window, window.decorView)
                    // "dark" means dark icons for light background
                    // "light" means light/white icons for dark background
                    val isLightBackground = (style == "dark")
                    windowInsetsController.isAppearanceLightStatusBars = isLightBackground
                    windowInsetsController.isAppearanceLightNavigationBars = isLightBackground
                    Log.d("AndroidBridge", "🎨 Status bar appearance updated: isAppearanceLightStatusBars=$isLightBackground")
                } catch (e: Exception) {
                    Log.e("AndroidBridge", "❌ Error setting status bar style: ${e.message}")
                }
            }
        }
    }

}
