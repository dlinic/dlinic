package com.nativephp.mobile.ui

import android.app.Activity
import android.util.Log
import android.webkit.WebView
import androidx.core.view.WindowInsetsControllerCompat
import androidx.webkit.WebViewCompat
import androidx.webkit.WebViewFeature
import org.json.JSONObject

/**
 * Lets the page pick the Android status-bar icon color to match the app theme.
 *
 * The old AndroidBridge.setStatusBarStyle is only exposed in local dev mode, so in
 * release the icons followed the phone theme (white icons on a light app). This
 * listener is injected only for the trusted HTTPS backend, like DlinicPushBridge.
 *
 * Message: {"type":"statusBar","style":"dark"|"light"}
 *   "dark"  = dark icons (light app background)
 *   "light" = white icons (dark app background)
 */
object DlinicStatusBarBridge {
    private const val TAG = "DlinicStatusBar"
    private const val OBJECT_NAME = "DlinicStatusBar"

    fun attach(activity: Activity, webView: WebView, trustedBackendOrigin: String?) {
        if (trustedBackendOrigin.isNullOrBlank()) {
            Log.i(TAG, "Status bar bridge disabled: no trusted backend origin")
            return
        }
        if (!WebViewFeature.isFeatureSupported(WebViewFeature.WEB_MESSAGE_LISTENER)) {
            Log.w(TAG, "Status bar bridge disabled: WebMessageListener is unavailable")
            return
        }

        WebViewCompat.addWebMessageListener(
            webView,
            OBJECT_NAME,
            setOf(trustedBackendOrigin)
        ) { _, message, _, isMainFrame, _ ->
            if (!isMainFrame) return@addWebMessageListener

            val style = try {
                val json = JSONObject(message.data ?: return@addWebMessageListener)
                if (json.optString("type") != "statusBar") return@addWebMessageListener
                json.optString("style")
            } catch (_: Exception) {
                return@addWebMessageListener
            }
            if (style != "dark" && style != "light") return@addWebMessageListener

            activity.runOnUiThread {
                try {
                    val controller = WindowInsetsControllerCompat(activity.window, activity.window.decorView)
                    val darkIcons = style == "dark"
                    controller.isAppearanceLightStatusBars = darkIcons
                    controller.isAppearanceLightNavigationBars = darkIcons
                } catch (exception: Exception) {
                    Log.e(TAG, "Could not update the status bar", exception)
                }
            }
        }
    }
}
