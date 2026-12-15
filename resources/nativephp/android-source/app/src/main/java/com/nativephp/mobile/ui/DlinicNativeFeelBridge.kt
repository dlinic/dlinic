package com.nativephp.mobile.ui

import android.app.Activity
import android.content.Context
import android.content.res.Configuration
import android.graphics.Color
import android.os.Build
import android.util.Log
import android.view.HapticFeedbackConstants
import android.webkit.WebView
import androidx.webkit.WebViewCompat
import androidx.webkit.WebViewFeature
import org.json.JSONObject

/**
 * Small native touches asked for by the page (trusted HTTPS backend only, like DlinicPushBridge):
 *
 *   {"type":"haptic","kind":"tap"|"confirm"|"error"}  a light system haptic tick
 *   {"type":"background","color":"#RRGGBB"}           the page's background colour, kept for the
 *                                                     next start so no white frame shows before the
 *                                                     page paints (light or dark theme)
 *
 * Haptics go through View.performHapticFeedback: no VIBRATE permission, and the phone's own
 * "touch feedback" setting is respected.
 */
object DlinicNativeFeelBridge {
    private const val TAG = "DlinicNativeFeel"
    private const val OBJECT_NAME = "DlinicNative"
    private const val PREFS = "dlinic_native_feel"
    private const val KEY_BACKGROUND = "background_color"

    private const val LIGHT_DEFAULT = "#EDF4FA"
    private const val DARK_DEFAULT = "#020617"
    private val COLOR_PATTERN = Regex("^#[0-9A-Fa-f]{6}$")

    /** The colour to paint behind the page before it loads: the last one the page reported, else by phone theme. */
    fun savedBackground(context: Context): Int {
        val saved = context.getSharedPreferences(PREFS, Context.MODE_PRIVATE).getString(KEY_BACKGROUND, null)
        val fallback = if ((context.resources.configuration.uiMode and Configuration.UI_MODE_NIGHT_MASK) ==
            Configuration.UI_MODE_NIGHT_YES) DARK_DEFAULT else LIGHT_DEFAULT
        return try {
            Color.parseColor(if (saved != null && COLOR_PATTERN.matches(saved)) saved else fallback)
        } catch (_: Exception) {
            Color.parseColor(LIGHT_DEFAULT)
        }
    }

    fun applyBackground(activity: Activity, webView: WebView, color: Int) {
        webView.setBackgroundColor(color)
        activity.window.decorView.setBackgroundColor(color)
    }

    fun attach(activity: Activity, webView: WebView, trustedBackendOrigin: String?) {
        if (trustedBackendOrigin.isNullOrBlank()) {
            Log.i(TAG, "Native feel bridge disabled: no trusted backend origin")
            return
        }
        if (!WebViewFeature.isFeatureSupported(WebViewFeature.WEB_MESSAGE_LISTENER)) {
            Log.w(TAG, "Native feel bridge disabled: WebMessageListener is unavailable")
            return
        }

        WebViewCompat.addWebMessageListener(
            webView,
            OBJECT_NAME,
            setOf(trustedBackendOrigin)
        ) { _, message, _, isMainFrame, _ ->
            if (!isMainFrame) return@addWebMessageListener

            val json = try {
                JSONObject(message.data ?: return@addWebMessageListener)
            } catch (_: Exception) {
                return@addWebMessageListener
            }

            when (json.optString("type")) {
                "haptic" -> {
                    val constant = when (json.optString("kind")) {
                        "confirm" -> if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) HapticFeedbackConstants.CONFIRM else HapticFeedbackConstants.VIRTUAL_KEY
                        "error" -> if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.R) HapticFeedbackConstants.REJECT else HapticFeedbackConstants.LONG_PRESS
                        else -> HapticFeedbackConstants.VIRTUAL_KEY
                    }
                    activity.runOnUiThread {
                        try {
                            webView.performHapticFeedback(constant)
                        } catch (exception: Exception) {
                            Log.w(TAG, "Haptic feedback failed", exception)
                        }
                    }
                }
                "background" -> {
                    val value = json.optString("color")
                    if (!COLOR_PATTERN.matches(value)) return@addWebMessageListener
                    activity.getSharedPreferences(PREFS, Context.MODE_PRIVATE).edit().putString(KEY_BACKGROUND, value).apply()
                    activity.runOnUiThread {
                        try {
                            applyBackground(activity, webView, Color.parseColor(value))
                        } catch (exception: Exception) {
                            Log.w(TAG, "Could not apply the background colour", exception)
                        }
                    }
                }
            }
        }
    }
}
