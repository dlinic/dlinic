package com.nativephp.mobile.network

import android.content.ActivityNotFoundException
import android.content.Context
import android.content.Intent
import android.net.Uri
import android.util.Log
import android.webkit.*
import android.widget.Toast
import android.view.View
import android.view.ViewGroup
import android.widget.FrameLayout
import android.content.pm.ActivityInfo
import android.app.Activity
import android.Manifest
import android.content.pm.PackageManager
import android.content.pm.ApplicationInfo
import androidx.core.content.ContextCompat
import android.webkit.PermissionRequest
import androidx.webkit.WebViewCompat
import androidx.webkit.WebViewFeature
import com.nativephp.mobile.bridge.PHPBridge
import com.nativephp.mobile.ui.MainActivity
import com.nativephp.mobile.ui.NativeUIState
import org.json.JSONObject
import com.nativephp.mobile.security.LaravelSecurity
import org.json.JSONArray

class WebViewManager(
    private val context: Context,
    private val webView: WebView,
    private val phpBridge: PHPBridge,
    private val trustedBackendOrigin: String? = null,
    private val allowNativePhpBridge: Boolean = trustedBackendOrigin == null
) {
    private val TAG = "PHPMonitor"
    private var fullscreenView: View? = null
    private var customViewCallback: WebChromeClient.CustomViewCallback? = null

    companion object {
        var shared: WebViewManager? = null

        private val APP_ORIGIN_RULES = setOf("http://127.0.0.1", "http://localhost")
    }

    fun setup() {
        configureWebViewSettings()
        setupCookieManager()
        setupWebViewClient()
        if (allowNativePhpBridge) {
            setupJavaScriptInterfaces()
        }
        WebViewManager.shared = this // 👈 make this instance globally accessible
    }

    private fun configureWebViewSettings() {
        // Don't clear cache on every setup - let it persist for performance
        // webView.clearCache(true)
        // webView.clearHistory()

        webView.settings.apply {
            javaScriptEnabled = true
            domStorageEnabled = true
            allowFileAccess = allowNativePhpBridge
            // Android's user-selected content:// attachments are needed for
            // medical uploads; file:// access and the PHP bridge stay off remotely.
            allowContentAccess = true
            loadsImagesAutomatically = true
            blockNetworkImage = false
            mixedContentMode = WebSettings.MIXED_CONTENT_NEVER_ALLOW
            mediaPlaybackRequiresUserGesture = false // Allows autoplay
            setSupportMultipleWindows(true) // Required for fullscreen
            cacheMode = if (trustedBackendOrigin == null) WebSettings.LOAD_CACHE_ELSE_NETWORK else WebSettings.LOAD_DEFAULT
            useWideViewPort = true
            loadWithOverviewMode = true
            userAgentString = userAgentString + " NativePHP/Android DlinicApp " +
                com.nativephp.mobile.bridge.LaravelEnvironment.getShellUserAgentTokens(context)
        }

        WebView.setWebContentsDebuggingEnabled(
            com.nativephp.mobile.bridge.LaravelEnvironment.isWebViewDebugAllowed(context)
        )
    }

    private fun setupCookieManager() {
        CookieManager.getInstance().apply {
            setAcceptCookie(true)
            setAcceptThirdPartyCookies(webView, false)
        }
    }

    private fun setupWebViewClient() {
        webView.webChromeClient = createWebChromeClient()
        webView.webViewClient = createCustomWebViewClient()
        setupDownloadListener()
    }

    private fun setupDownloadListener() {
        webView.setDownloadListener { url, userAgent, contentDisposition, mimetype, _ ->
            try {
                if (url.startsWith("blob:") || url.startsWith("data:")) {
                    return@setDownloadListener
                }
                val request = android.app.DownloadManager.Request(Uri.parse(url)).apply {
                    setMimeType(mimetype)
                    val downloadUri = Uri.parse(url)
                    val expectedOrigin = trustedBackendOrigin?.let(Uri::parse)
                    val mayAttachAppCookies = if (expectedOrigin != null) {
                        isSameOrigin(downloadUri, expectedOrigin)
                    } else {
                        downloadUri.scheme == "http" &&
                            (downloadUri.host.equals("127.0.0.1", true) || downloadUri.host.equals("localhost", true))
                    }
                    val cookies = if (mayAttachAppCookies) CookieManager.getInstance().getCookie(url) else null
                    if (!cookies.isNullOrEmpty()) {
                        addRequestHeader("cookie", cookies)
                    }
                    addRequestHeader("User-Agent", userAgent)
                    setDescription("تنزيل مستند طبي من ديلينيك")
                    val filename = URLUtil.guessFileName(url, contentDisposition, mimetype)
                    setTitle(filename)
                    setNotificationVisibility(android.app.DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
                    setDestinationInExternalPublicDir(android.os.Environment.DIRECTORY_DOWNLOADS, filename)
                }
                val dm = context.getSystemService(Context.DOWNLOAD_SERVICE) as? android.app.DownloadManager
                dm?.enqueue(request)
                Toast.makeText(context, "جاري تنزيل الملف إلى مجلد التنزيلات...", Toast.LENGTH_SHORT).show()
            } catch (_: Exception) {
                Log.e(TAG, "Download failed via DownloadManager; opening the system handler.")
                try {
                    val intent = Intent(Intent.ACTION_VIEW).apply {
                        setDataAndType(Uri.parse(url), mimetype ?: "*/*")
                        addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                    }
                    context.startActivity(intent)
                } catch (_: Exception) {
                    Log.e(TAG, "No system handler is available for the download.")
                }
            }
        }
    }

    private fun createWebChromeClient(): WebChromeClient {
        return object : WebChromeClient() {
            override fun onShowCustomView(view: View, callback: CustomViewCallback) {
                fullscreenView?.let { onHideCustomView() }

                fullscreenView = view
                customViewCallback = callback

                (context as? Activity)?.let { activity ->
                    val decorView = activity.window.decorView as FrameLayout
                    decorView.addView(view,
                        FrameLayout.LayoutParams(
                            ViewGroup.LayoutParams.MATCH_PARENT,
                            ViewGroup.LayoutParams.MATCH_PARENT
                        )
                    )
                }

                webView.visibility = View.GONE

                (context as? Activity)?.requestedOrientation =
                    ActivityInfo.SCREEN_ORIENTATION_LANDSCAPE
            }

            override fun onHideCustomView() {
                (context as? Activity)?.let { activity ->
                    val decorView = activity.window.decorView as FrameLayout

                    fullscreenView?.let { decorView.removeView(it) }
                    fullscreenView = null

                    webView.visibility = View.VISIBLE

                    activity.requestedOrientation =
                        ActivityInfo.SCREEN_ORIENTATION_UNSPECIFIED

                    customViewCallback?.onCustomViewHidden()
                    customViewCallback = null
                }
            }

            override fun onShowFileChooser(
                webView: WebView?,
                filePathCallback: ValueCallback<Array<Uri>>?,
                fileChooserParams: FileChooserParams?
            ): Boolean {
                if (filePathCallback == null) return false
                val currentUri = webView?.url?.let(Uri::parse)
                val allowedOrigin = trustedBackendOrigin?.let(Uri::parse)
                val allowedPage = if (allowedOrigin != null && currentUri != null) {
                    isSameOrigin(currentUri, allowedOrigin)
                } else {
                    trustedBackendOrigin == null && currentUri?.scheme == "http" &&
                        (currentUri.host.equals("127.0.0.1", true) || currentUri.host.equals("localhost", true))
                }
                if (!allowedPage) {
                    filePathCallback.onReceiveValue(null)
                    return true
                }
                val activity = context as? MainActivity ?: return false
                return activity.handleFileChooser(filePathCallback, fileChooserParams)
            }

            override fun onPermissionRequest(request: PermissionRequest) {
                val activity = context as? Activity
                if (activity == null) {
                    request.deny()
                    return
                }

                val requestedResources = request.resources
                val allowedOrigin = trustedBackendOrigin?.let(Uri::parse)
                val requestedOrigin = request.origin
                val allowedPage = if (allowedOrigin != null) {
                    isSameOrigin(requestedOrigin, allowedOrigin)
                } else {
                    requestedOrigin.scheme == "http" &&
                        (requestedOrigin.host.equals("127.0.0.1", true) || requestedOrigin.host.equals("localhost", true))
                }
                if (!allowedPage) {
                    request.deny()
                    return
                }

                val needsCamera = requestedResources.any { it == PermissionRequest.RESOURCE_VIDEO_CAPTURE }
                val needsAudio = requestedResources.any { it == PermissionRequest.RESOURCE_AUDIO_CAPTURE }

                if (needsCamera || needsAudio) {
                    val hasCamera = !needsCamera || ContextCompat.checkSelfPermission(activity, Manifest.permission.CAMERA) == PackageManager.PERMISSION_GRANTED
                    val hasAudio = !needsAudio || ContextCompat.checkSelfPermission(activity, Manifest.permission.RECORD_AUDIO) == PackageManager.PERMISSION_GRANTED

                    if (hasCamera && hasAudio) {
                        activity.runOnUiThread {
                            request.grant(requestedResources)
                        }
                    } else if (activity is MainActivity) {
                        activity.requestMediaPermissionsForWeb(request)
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

            override fun onConsoleMessage(consoleMessage: ConsoleMessage): Boolean {
                Log.d(
                    "$TAG-Console",
                    "Console message received at line ${consoleMessage.lineNumber()} (content omitted)."
                )
                return true
            }
        }
    }

    private fun createCustomWebViewClient(): WebViewClient {
        return object : WebViewClient() {
            private val phpHandler = PHPWebViewClient(phpBridge, context as MainActivity)

            override fun shouldOverrideUrlLoading(
                view: WebView,
                request: WebResourceRequest
            ): Boolean {
                val url = request.url.toString()
                val method = request.method
                val uri = request.url
                Log.d(TAG, "Main-frame navigation: scheme=${uri.scheme}, host=${uri.host}, method=$method")

                // Handle system URL schemes (tel:, mailto:, sms:, geo:) - open with system handler
                val scheme = request.url.scheme?.lowercase()
                if (scheme in listOf("tel", "mailto", "sms", "geo")) {
                    Log.d("WebView", "Intercepted a system URL scheme.")
                    val intent = Intent(Intent.ACTION_VIEW, Uri.parse(url))
                    intent.flags = Intent.FLAG_ACTIVITY_NEW_TASK
                    try {
                        context.startActivity(intent)
                    } catch (e: ActivityNotFoundException) {
                        Log.e("WebView", "No app can handle $scheme: links")
                        Toast.makeText(context, "No app can handle this link", Toast.LENGTH_SHORT).show()
                    }
                    return true
                }

                if (url.startsWith("nativephp://")) {
                    Log.d("WebView", "Intercepted a NativePHP deep link.")

                    val intent = Intent(Intent.ACTION_VIEW, Uri.parse(url))
                    intent.flags = Intent.FLAG_ACTIVITY_NEW_TASK

                    try {
                        context.startActivity(intent)
                    } catch (e: ActivityNotFoundException) {
                        Toast.makeText(context, "No app can handle this link", Toast.LENGTH_SHORT).show()
                    }

                    return true // prevent WebView from loading it
                }

                if ((uri.scheme == "http" || uri.scheme == "https") && request.isForMainFrame) {
                    val isTrustedBackend = trustedBackendOrigin?.let { isSameOrigin(uri, Uri.parse(it)) } == true
                    val isLocalRuntime = trustedBackendOrigin == null &&
                        (uri.host.equals("127.0.0.1", true) || uri.host.equals("localhost", true))

                    if (!isTrustedBackend && !isLocalRuntime) {
                        // Provider handoffs and all other external pages use the system browser.
                        try {
                            view.context.startActivity(Intent(Intent.ACTION_VIEW, uri))
                        } catch (error: ActivityNotFoundException) {
                            Log.w(TAG, "No system browser is available for external navigation.")
                        }
                        return true
                    }
                }

                // Handle relative URLs (convert to php://)
                if (url.startsWith("/") && trustedBackendOrigin == null) {
                    val fullUrl = "http://127.0.0.1${uri.encodedPath}" +
                        (uri.encodedQuery?.let { "?$it" } ?: "")

                    Log.d(TAG, "Rewriting a relative URL for the local development runtime.")
                    view.loadUrl(fullUrl)
                    return true
                }

                return false
            }

            override fun shouldInterceptRequest(
                view: WebView,
                request: WebResourceRequest
            ): WebResourceResponse? {
                if (trustedBackendOrigin != null) return null

                val url = request.url.toString()
                val method = request.method

                val requestUri = request.url
                Log.d(TAG, "Intercepting request: scheme=${requestUri.scheme}, host=${requestUri.host}, method=$method")

                request.requestHeaders.forEach { (key, value) ->
                    val safeValue = if (key.contains("cookie", ignoreCase = true) ||
                        key.contains("auth", ignoreCase = true) ||
                        key.contains("token", ignoreCase = true) ||
                        key.contains("secret", ignoreCase = true)
                    ) "[REDACTED]" else value
                    Log.d("$TAG-Headers", "📋 $key: $safeValue")
                }

                val inspectorResponse: WebResourceResponse? = null // Disabled: the inspector logs raw request headers.

                if (url.startsWith("http://") && !url.contains(".") && !url.contains("127.0.0.1") && !url.contains("localhost")) {
                    val host = url.substring("http://".length).substringBefore("/")
                    val path = if (url.contains("/")) "/${url.substringAfter("/")}" else "/"
                    val correctedUrl = "http://127.0.0.1/$host$path"

                    Log.d(TAG, "Correcting a malformed URL for the local development runtime.")

                    // Create a modified request with the corrected URL
                    val correctedUri = Uri.parse(correctedUrl)
                    val correctedRequest = object : WebResourceRequest {
                        override fun getUrl(): Uri = correctedUri
                        override fun isForMainFrame(): Boolean = request.isForMainFrame
                        override fun isRedirect(): Boolean = request.isRedirect
                        override fun hasGesture(): Boolean = request.hasGesture()
                        override fun getMethod(): String = request.method
                        override fun getRequestHeaders(): Map<String, String> = request.requestHeaders
                    }

                    // Handle this corrected request normally
                    return shouldInterceptRequest(view, correctedRequest)
                }

                if (!url.contains("127.0.0.1") && !url.contains("localhost")) {
                    // This is an external resource - let the WebView handle it directly
                    Log.d(TAG, "External resource passed to WebView networking.")
                    return null // Returning null lets the WebView load it normally
                }

                // Allow Vite dev server (port 5173) to handle its own requests, including WebSocket upgrades for HMR
                if (url.contains(":5173")) {
                    Log.d(TAG, "Vite development resource passed to WebView networking.")
                    return null
                }

                return when {
                    isStaticAssetExtension(url) ||
                            url.contains("_assets") ||
                            url.contains("/js/") ||
                            url.contains("/css/") ||
                            url.contains("/fonts/") ||
                            url.contains("/images/") -> {
                        Log.d(TAG, "🖼️ Handling asset request")
                        phpHandler.handleAssetRequest(url, request.requestHeaders)
                    }
                    // Regular PHP requests
                    url.contains("127.0.0.1") -> {
                        Log.d(TAG, "🌐 Handling PHP request")
                        val postData = if (request.method.equals("POST", ignoreCase = true) ||
                            request.method.equals("PUT", ignoreCase = true) ||
                            request.method.equals("PATCH", ignoreCase = true)) {
                            val reqId = request.requestHeaders?.get("X-NativePHP-Req-Id")
                            if (reqId != null) {
                                phpBridge.consumePostData(reqId)
                            } else {
                                // Native form submission — try full URL first, then path only
                                var data = phpBridge.consumePostData(url)
                                if (data == null) {
                                    val path = request.url.path ?: "/"
                                    data = phpBridge.consumePostData(path)
                                }
                                data
                            }
                        } else null
                        phpHandler.handlePHPRequest(request, postData)
                    }
                    else -> {
                        Log.d(TAG, "Delegating a local runtime request to its handler.")
                        inspectorResponse
                    }
                }
            }

            override fun onPageStarted(view: WebView, url: String, favicon: android.graphics.Bitmap?) {
                super.onPageStarted(view, url, favicon)
                    val pageUri = Uri.parse(url)
                    Log.d(TAG, "Page started: scheme=${pageUri.scheme}, host=${pageUri.host}")

                // Inject safe area insets IMMEDIATELY when page starts loading
                // This ensures CSS variables are available before DOM parsing
                (context as? MainActivity)?.injectSafeAreaInsetsToWebView()
            }

            /**
             * Process response headers - for HTML and JSON responses to handle native UI updates
             * from both page loads and AJAX requests
             */
            private fun processResponseHeaders(
                url: String,
                response: WebResourceResponse?,
                request: WebResourceRequest
            ) {
                if (response == null) {
                    return
                }

                val isMainFrame = request.isForMainFrame

                // Get content type
                val contentType = response.responseHeaders?.entries?.firstOrNull {
                    it.key.equals("content-type", ignoreCase = true)
                }?.value ?: ""

                val isHtmlResponse = contentType.contains("text/html", ignoreCase = true)
                val isJsonResponse = contentType.contains("application/json", ignoreCase = true)

                // Find x-native-ui header (case-insensitive)
                val nativeUiHeader = response.responseHeaders?.entries?.firstOrNull {
                    it.key.equals("x-native-ui", ignoreCase = true)
                }?.value

                // Process for HTML pages (main frame) or JSON responses (AJAX)
                if (isHtmlResponse || isJsonResponse) {
                    if (nativeUiHeader != null) {
                        Log.d(TAG, "✅ x-native-ui header found (${if (isJsonResponse) "JSON" else "HTML"}): $nativeUiHeader")
                        NativeUIState.updateFromJson(nativeUiHeader)
                    } else if (isHtmlResponse && isMainFrame) {
                        // Only clear UI state if this is a main frame HTML response without the header
                        // Don't clear for JSON responses to avoid clearing UI on every API call
                        Log.d(TAG, "❌ x-native-ui header NOT in HTML main frame - clearing state")
                        NativeUIState.clearAll()
                    }
                } else {
                    // Asset request - ignore completely to avoid false negatives
                    Log.d(TAG, "Skipping native UI header check for an asset response.")
                }
            }


            override fun onPageFinished(view: WebView, url: String) {
                super.onPageFinished(view, url)
                    val pageUri = Uri.parse(url)
                    Log.d(TAG, "Page finished: scheme=${pageUri.scheme}, host=${pageUri.host}")

                // Dismiss splash screen now that first page is fully rendered
                (context as? MainActivity)?.dismissSplash()

                // Inject safe area insets again to ensure they're set
                (context as? MainActivity)?.injectSafeAreaInsetsToWebView()

                // The trusted HTTPS server sends its own browser requests. Only
                // the local NativePHP runtime needs the Android POST bridge.
                if (allowNativePhpBridge) {
                    injectJavaScript(view)
                }
            }

            /**
             * A page that cannot load for lack of internet shows the app's own "no internet"
             * screen instead of Android's error page. It goes back to the page by itself once
             * the connection returns. (When the app has its offline page saved, the server's
             * service worker shows that instead and this never runs.)
             */
            override fun onReceivedError(view: WebView, request: WebResourceRequest, error: WebResourceError) {
                super.onReceivedError(view, request, error)
                if (!request.isForMainFrame || error.errorCode !in NETWORK_ERRORS) return
                val failed = request.url
                if (failed.scheme?.startsWith("http") != true) return
                view.stopLoading()
                if (failed.path != "/mobile/offline") {
                    // The saved offline page (bookings, ticket QR, scanner) when the phone has it.
                    val wanted = (failed.encodedPath ?: "/") + (failed.encodedQuery?.let { "?$it" } ?: "")
                    view.loadUrl("${failed.scheme}://${failed.encodedAuthority}/mobile/offline?return=" + Uri.encode(wanted))
                    return
                }
                // Not saved yet: the built-in screen, which goes back to the page once online.
                val back = failed.getQueryParameter("return")?.takeIf { it.startsWith("/") && !it.startsWith("//") } ?: "/mobile/home"
                val failedUrl = "${failed.scheme}://${failed.encodedAuthority}$back"
                view.loadDataWithBaseURL(null, offlineScreenHtml(failedUrl), "text/html", "UTF-8", failedUrl)
            }
        }
    }

    private val NETWORK_ERRORS = setOf(
        WebViewClient.ERROR_HOST_LOOKUP,
        WebViewClient.ERROR_CONNECT,
        WebViewClient.ERROR_TIMEOUT,
        WebViewClient.ERROR_IO,
        WebViewClient.ERROR_PROXY_AUTHENTICATION,
        WebViewClient.ERROR_UNKNOWN,
    )

    private fun offlineScreenHtml(failedUrl: String): String {
        val arabic = java.util.Locale.getDefault().language == "ar"
        val dir = if (arabic) "rtl" else "ltr"
        val title = if (arabic) "لا يوجد اتصال بالإنترنت" else "No internet connection"
        val body = if (arabic) "تأكد من اتصالك بالإنترنت. سنكمل تلقائياً عند عودة الاتصال." else "Check your connection. We will carry on as soon as you are back online."
        val retry = if (arabic) "حاول مرة أخرى" else "Try again"
        val target = JSONObject.quote(failedUrl)
        return """
            <!DOCTYPE html>
            <html lang="${if (arabic) "ar" else "en"}" dir="$dir">
            <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
            <style>
              :root { color-scheme: light dark; --bg:#F8FAFC; --card:#FFFFFF; --text:#0F172A; --muted:#64748B; --primary:#0284c7; }
              @media (prefers-color-scheme: dark) { :root { --bg:#0B1220; --card:#111827; --text:#F1F5F9; --muted:#94A3B8; } }
              html,body { margin:0; height:100%; background:var(--bg); color:var(--text);
                font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans Arabic", sans-serif; }
              main { min-height:100%; display:flex; flex-direction:column; align-items:center; justify-content:center;
                padding:32px 24px; box-sizing:border-box; text-align:center; gap:14px; }
              .icon { width:84px; height:84px; border-radius:26px; background:rgba(244,63,94,.10);
                display:flex; align-items:center; justify-content:center; }
              h1 { font-size:19px; font-weight:900; margin:6px 0 0; }
              p { font-size:13px; font-weight:600; color:var(--muted); line-height:1.7; max-width:300px; margin:0; }
              button { margin-top:10px; border:0; border-radius:16px; padding:13px 26px; background:var(--primary); color:#fff;
                font-size:13px; font-weight:900; font-family:inherit; }
              button:active { transform:scale(.98); }
            </style>
            </head>
            <body>
            <main>
              <div class="icon">
                <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="#f43f5e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M2 2l20 20"/><path d="M8.5 16.5a5 5 0 0 1 7 0"/><path d="M2 8.82a15 15 0 0 1 4.17-2.65"/>
                  <path d="M10.66 5c4.01-.36 8.14.9 11.34 3.76"/><path d="M16.85 11.25a10 10 0 0 1 2.22 1.68"/>
                  <path d="M5 13a10 10 0 0 1 5.24-2.76"/><circle cx="12" cy="20" r="1"/>
                </svg>
              </div>
              <h1>$title</h1>
              <p>$body</p>
              <button type="button" id="retry">$retry</button>
            </main>
            <script>
              var target = $target;
              function go() { location.replace(target); }
              document.getElementById('retry').addEventListener('click', go);
              window.addEventListener('online', function () { setTimeout(go, 600); });
            </script>
            </body>
            </html>
        """.trimIndent()
    }


    private fun injectJavaScript(view: WebView) {
        val jsCode = """
        (function() {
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
                }
            };

            window.Native = Native;

            document.addEventListener("native-event", function (e) {
                const eventName = e.detail.event;
                const payload = e.detail.payload;

                window.Native.dispatch(eventName, payload);


            });

            // Unique request ID counter
            if (window.__nphpPostPatched) {
                return "POST+PATCH+PUT interception already installed";
            }
            window.__nphpPostPatched = true;

            function sendToBridge(method, args) {
                var bridge = window.AndroidPOST;
                if (!bridge || typeof bridge.postMessage !== 'function') return;
                bridge.postMessage(JSON.stringify({ method: method, args: args }));
            }

            var _nphpReqId = 0;

            // Capture form submissions — native form POSTs can't carry custom headers,
            // so we store by URL for the fallback lookup in shouldInterceptRequest
            document.addEventListener('submit', function(e) {
                var form = e.target;
                var method = form.method.toLowerCase();
                if (["post", "patch", "put"].includes(method)) {
                    var formData = new FormData(form);
                    var urlEncodedData = new URLSearchParams();
                    for (var pair of formData.entries()) {
                        urlEncodedData.append(pair[0], pair[1]);
                    }

                    var bodyStr = urlEncodedData.toString();
                    // Store by URL — native form submissions don't support custom headers
                    sendToBridge('logFormPostData', [bodyStr, form.action]);
                }
            });

            // Capture XHR/AJAX requests
            var originalXHROpen = XMLHttpRequest.prototype.open;
            var originalXHRSend = XMLHttpRequest.prototype.send;
            var originalXHRSetHeader = XMLHttpRequest.prototype.setRequestHeader;

            XMLHttpRequest.prototype.open = function(method, url) {
                this._method = method;
                this._url = url;
                return originalXHROpen.apply(this, arguments);
            };

            XMLHttpRequest.prototype.send = function(data) {
                if (["post", "patch", "put"].includes(this._method.toLowerCase()) && data) {
                    var reqId = 'nphp_' + (++_nphpReqId) + '_' + Date.now();
                    sendToBridge('logPostData', [String(data), this._url, "", reqId]);
                    originalXHRSetHeader.call(this, 'X-NativePHP-Req-Id', reqId);
                }
                return originalXHRSend.apply(this, arguments);
            };

            // Capture fetch() requests
            var originalFetch = window.fetch;

            window.fetch = function(url, options) {
                if (options && options.method && ["post", "patch", "put"].includes(options.method.toLowerCase()) && options.body) {
                    var reqId = 'nphp_' + (++_nphpReqId) + '_' + Date.now();

                    var bodyStr = options.body;
                    if (options.body instanceof FormData) {
                        // Convert FormData to URLSearchParams for PHP form parsing
                        var urlParams = new URLSearchParams();
                        options.body.forEach(function(value, key) {
                            urlParams.append(key, value);
                        });
                        bodyStr = urlParams.toString();
                    } else if (typeof options.body === 'object' && !(options.body instanceof Blob) && !(options.body instanceof ArrayBuffer)) {
                        bodyStr = JSON.stringify(options.body);
                    }

                    sendToBridge('logPostData', [String(bodyStr), url, "", reqId]);

                    // Add request ID header to the actual fetch request
                    if (!options.headers) {
                        options.headers = {};
                    }
                    if (options.headers instanceof Headers) {
                        options.headers.set('X-NativePHP-Req-Id', reqId);
                    } else {
                        options.headers['X-NativePHP-Req-Id'] = reqId;
                    }
                }
                return originalFetch.apply(this, arguments);
            };

            // Find CSRF token
            function findAndSendCsrfToken() {
                var tokenField = document.querySelector('input[name="_token"]');
                if (tokenField) {
                    sendToBridge('storeCsrfToken', [tokenField.value]);
                    return;
                }

                if (window.livewire && window.livewire.csrfToken) {
                    sendToBridge('storeCsrfToken', [window.livewire.csrfToken]);
                }
            }

            findAndSendCsrfToken();

            var observer = new MutationObserver(function() {
                findAndSendCsrfToken();
            });

            observer.observe(document.body, {
                childList: true,
                subtree: true
            });

            return "POST+PATCH+PUT interception installed";
        })();
    """.trimIndent()

        view.evaluateJavascript(jsCode) { result ->
            Log.d(TAG, "JavaScript injection result: $result")
        }
    }


    private fun setupJavaScriptInterfaces() {
        if (!WebViewFeature.isFeatureSupported(WebViewFeature.WEB_MESSAGE_LISTENER)) {
            Log.e(TAG, "AndroidPOST bridge disabled: WebMessageListener is unavailable")
            return
        }

        val jsBridge = JSBridge(phpBridge, TAG)
        WebViewCompat.addWebMessageListener(
            webView,
            "AndroidPOST",
            APP_ORIGIN_RULES
        ) { _, message, _, _, _ ->
            message.data?.let(jsBridge::handleMessage)
        }
    }

    private fun isSameOrigin(first: Uri, second: Uri): Boolean {
        return first.scheme.equals("https", ignoreCase = true)
            && second.scheme.equals("https", ignoreCase = true)
            && first.host.equals(second.host, ignoreCase = true)
            && effectivePort(first) == effectivePort(second)
            && first.userInfo == null
    }

    private fun effectivePort(uri: Uri): Int = if (uri.port == -1) 443 else uri.port

    // Helper methods
    fun isStaticAssetExtension(url: String): Boolean {
        val staticExtensions = listOf(
            ".js", ".css", ".png", ".jpg", ".jpeg", ".gif", ".svg", ".woff",
            ".woff2", ".ttf", ".eot", ".ico", ".json", ".map"
        )
        return staticExtensions.any { url.endsWith(it) || url.contains("$it?") }
    }
}

class JSBridge(private val phpBridge: PHPBridge, private val TAG: String) {
    fun handleMessage(raw: String) {
        val envelope = try {
            JSONObject(raw)
        } catch (exception: Exception) {
            Log.w("$TAG-JS", "Ignoring malformed AndroidPOST message")
            return
        }

        val args = envelope.optJSONArray("args") ?: JSONArray()
        try {
            when (envelope.optString("method")) {
                "logPostData" -> logPostData(
                    args.getString(0),
                    args.getString(1),
                    args.getString(2),
                    args.getString(3)
                )
                "logFormPostData" -> logFormPostData(args.getString(0), args.getString(1))
                "storeCsrfToken" -> storeCsrfToken(args.getString(0))
                else -> Log.w("$TAG-JS", "Ignoring unknown AndroidPOST method")
            }
        } catch (exception: Exception) {
            Log.w("$TAG-JS", "Ignoring invalid AndroidPOST message payload")
        }
    }

    @JavascriptInterface
    fun logPostData(data: String, url: String, headers: String, requestId: String) {
        Log.d("$TAG-JS", "📦 POST data captured (fetch/XHR) for: $url reqId=$requestId (length=${data.length})")

        // Store by unique request ID — fetch/XHR requests carry the ID as a header
        phpBridge.storePostData(requestId, data)

        // Try to extract CSRF token
        LaravelSecurity.extractFromPostBody(data)
    }

    @JavascriptInterface
    fun logFormPostData(data: String, url: String) {
        // Native form submissions can't carry custom headers, so store by URL
        // shouldInterceptRequest will look up by URL in the fallback path
        val path = android.net.Uri.parse(url).path ?: url
        Log.d("$TAG-JS", "📦 POST data captured (form) for: $url path=$path (length=${data.length})")

        phpBridge.storePostData(url, data)
        // Also store by path in case shouldInterceptRequest receives the full URL
        if (path != url) {
            phpBridge.storePostData(path, data)
        }

        // Try to extract CSRF token
        LaravelSecurity.extractFromPostBody(data)
    }

    @JavascriptInterface
    fun storeCsrfToken(token: String) {
        Log.d("$TAG-CSRF", "🔑 JS provided token: [REDACTED]")
        LaravelSecurity.set(token)
    }

    private fun extractCsrfToken(postData: String?) {
        if (postData.isNullOrEmpty()) return

        try {
            // Check if it's JSON
            if (postData.startsWith("{")) {
                val jsonObj = JSONObject(postData)

                // Look for _token field
                if (jsonObj.has("_token")) {
                    val token = jsonObj.getString("_token")
                    Log.d("$TAG-CSRF", "🔑 Extracted token from POST data: [REDACTED]")
                    LaravelSecurity.set(token)
                }
            }
            // Check for form data format
            else if (postData.contains("_token=")) {
                val parts = postData.split("&")
                for (part in parts) {
                    if (part.startsWith("_token=")) {
                        val token = part.substring("_token=".length)
                        Log.d("$TAG-CSRF", "🔑 Extracted token from form data: [REDACTED]")
                        LaravelSecurity.set(token)
                        break
                    }
                }
            }
        } catch (e: Exception) {
            Log.e("$TAG-CSRF", "⚠️ Error extracting CSRF token: ${e.message}")
        }
    }
}
