package com.nativephp.mobile.push

import android.Manifest
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import androidx.core.content.ContextCompat
import com.google.firebase.messaging.FirebaseMessagingService
import com.google.firebase.messaging.RemoteMessage
import com.nativephp.mobile.ui.MainActivity

/**
 * Shows Dlinic push notifications while the app is open. When the app is in the
 * background Android shows the "notification" payload itself, using the default
 * channel declared in the manifest.
 *
 * A rotated token is picked up by the page on its next start (it asks
 * window.DlinicPush for the current token every launch), so onNewToken has
 * nothing to send here.
 */
class DlinicMessagingService : FirebaseMessagingService() {

    override fun onNewToken(token: String) {
        // The page re-registers the current token on every app start.
    }

    override fun onMessageReceived(message: RemoteMessage) {
        val title = message.notification?.title ?: message.data["title"] ?: return
        val body = message.notification?.body ?: message.data["body"] ?: ""

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU &&
            ContextCompat.checkSelfPermission(this, Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED
        ) {
            return
        }

        ensureChannel(this)

        val intent = Intent(this, MainActivity::class.java).apply {
            addFlags(Intent.FLAG_ACTIVITY_SINGLE_TOP or Intent.FLAG_ACTIVITY_CLEAR_TOP)
            // MainActivity.handleDeepLinkIntent routes "url" (same-origin or relative path only).
            (message.data["url"] ?: message.data["link"])?.let { putExtra("url", it) }
        }
        val id = (message.data["message_id"] ?: message.messageId ?: System.currentTimeMillis().toString()).hashCode()
        val pendingIntent = PendingIntent.getActivity(
            this,
            id,
            intent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )

        val notification = NotificationCompat.Builder(this, CHANNEL_ID)
            .setSmallIcon(applicationInfo.icon)
            .setContentTitle(title)
            .setContentText(body)
            .setStyle(NotificationCompat.BigTextStyle().bigText(body))
            .setAutoCancel(true)
            .setPriority(NotificationCompat.PRIORITY_HIGH)
            .setDefaults(NotificationCompat.DEFAULT_SOUND)
            .setVibrate(VIBRATION_PATTERN)
            .setContentIntent(pendingIntent)
            .build()

        NotificationManagerCompat.from(this).notify(id, notification)
    }

    companion object {
        /**
         * A channel's sound and vibration cannot change once it exists on a phone, so
         * vibration needed a new id: the first one ("dlinic_default") was made without it.
         * The server's queue bell names this id too (PushNotificationService).
         */
        const val CHANNEL_ID = "dlinic_alerts"
        private const val OLD_CHANNEL_ID = "dlinic_default"
        private val VIBRATION_PATTERN = longArrayOf(0, 400, 200, 400)

        /** Also called at startup so background pushes use this channel, not FCM's fallback. */
        fun ensureChannel(context: Context) {
            if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
            val manager = context.getSystemService(NotificationManager::class.java) ?: return
            if (manager.getNotificationChannel(OLD_CHANNEL_ID) != null) {
                manager.deleteNotificationChannel(OLD_CHANNEL_ID)
            }
            if (manager.getNotificationChannel(CHANNEL_ID) != null) return
            manager.createNotificationChannel(
                NotificationChannel(CHANNEL_ID, "Dlinic", NotificationManager.IMPORTANCE_HIGH).apply {
                    enableVibration(true)
                    vibrationPattern = VIBRATION_PATTERN
                }
            )
        }
    }
}
