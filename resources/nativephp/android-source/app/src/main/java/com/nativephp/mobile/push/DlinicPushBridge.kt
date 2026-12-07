package com.nativephp.mobile.push

import android.Manifest
import android.app.Activity
import android.content.pm.PackageManager
import android.os.Build
import android.util.Log
import android.webkit.WebView
import androidx.core.app.ActivityCompat
import androidx.core.content.ContextCompat
import androidx.webkit.WebViewCompat
import androidx.webkit.WebViewFeature
import com.google.firebase.FirebaseApp
import com.google.firebase.messaging.FirebaseMessaging
import org.json.JSONObject

/**
 * Free native push for the Dlinic shell (no paid NativePHP plugin).
 *
 * The page (served from the trusted HTTPS backend only) posts "register" to
 * window.DlinicPush. We ask Android for the notification permission (Android 13+)
 * and answer with the Firebase Cloud Messaging token, which the page then saves
 * on the server through the existing device-token endpoints.
 *
 * Reply shape: {"type":"token","token":"..."} or {"type":"error","reason":"..."}.
 */
object DlinicPushBridge {
    private const val TAG = "DlinicPush"
    private const val OBJECT_NAME = "DlinicPush"
    const val NOTIFICATION_PERMISSION_REQUEST_CODE = 10103

    fun attach(activity: Activity, webView: WebView, trustedBackendOrigin: String?) {
        DlinicMessagingService.ensureChannel(activity)
        if (trustedBackendOrigin.isNullOrBlank()) {
            Log.i(TAG, "Push bridge disabled: no trusted backend origin")
            return
        }
        if (!WebViewFeature.isFeatureSupported(WebViewFeature.WEB_MESSAGE_LISTENER)) {
            Log.w(TAG, "Push bridge disabled: WebMessageListener is unavailable")
            return
        }

        WebViewCompat.addWebMessageListener(
            webView,
            OBJECT_NAME,
            setOf(trustedBackendOrigin)
        ) { _, message, _, isMainFrame, replyProxy ->
            if (!isMainFrame || message.data != "register") {
                return@addWebMessageListener
            }

            requestNotificationPermission(activity)

            if (FirebaseApp.getApps(activity).isEmpty()) {
                replyProxy.postMessage(error("firebase_not_configured"))
                return@addWebMessageListener
            }

            try {
                FirebaseMessaging.getInstance().token.addOnCompleteListener { task ->
                    val token = if (task.isSuccessful) task.result else null
                    activity.runOnUiThread {
                        if (token.isNullOrBlank()) {
                            Log.w(TAG, "FCM token unavailable", task.exception)
                            replyProxy.postMessage(error("token_unavailable"))
                        } else {
                            replyProxy.postMessage(
                                JSONObject()
                                    .put("type", "token")
                                    .put("token", token)
                                    .toString()
                            )
                        }
                    }
                }
            } catch (exception: Exception) {
                Log.e(TAG, "FCM token request failed", exception)
                replyProxy.postMessage(error("token_request_failed"))
            }
        }
    }

    private fun requestNotificationPermission(activity: Activity) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.TIRAMISU) return
        val granted = ContextCompat.checkSelfPermission(
            activity,
            Manifest.permission.POST_NOTIFICATIONS
        ) == PackageManager.PERMISSION_GRANTED
        if (!granted) {
            activity.runOnUiThread {
                ActivityCompat.requestPermissions(
                    activity,
                    arrayOf(Manifest.permission.POST_NOTIFICATIONS),
                    NOTIFICATION_PERMISSION_REQUEST_CODE
                )
            }
        }
    }

    private fun error(reason: String): String =
        JSONObject().put("type", "error").put("reason", reason).toString()
}
