/**
 * ==============================================================================
 * 🔔 Firebase Messaging Service Worker (Background Push Notifications)
 * ==============================================================================
 *
 * This Service Worker runs in the background to handle incoming FCM push
 * notifications when the browser or mobile web application tab is inactive or closed.
 */

// Import standard Firebase compat scripts for service workers
importScripts('https://www.gstatic.com/firebasejs/10.13.0/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.13.0/firebase-messaging-compat.js');

// Default Firebase Web configuration
const config = {
    apiKey: 'AIzaSyA_tJdIrGhUfLGcgh1hQnvTvnn59ahuqi4',
    authDomain: 'dlinic.firebaseapp.com',
    projectId: 'dlinic',
    storageBucket: 'dlinic.firebasestorage.app',
    messagingSenderId: '997695966911',
    appId: '1:997695966911:web:9f6bdc321e02755b1e400a',
};

try {
    const urlParams = new URLSearchParams(self.location.search);
    if (urlParams.has('projectId')) {
        config.projectId = urlParams.get('projectId') || '';
        config.apiKey = urlParams.get('apiKey') || '';
        config.messagingSenderId = urlParams.get('messagingSenderId') || '';
        config.appId = urlParams.get('appId') || '';
        config.authDomain = urlParams.get('authDomain') || '';
        config.storageBucket = urlParams.get('storageBucket') || '';
    }
} catch (e) {
    console.error('[firebase-messaging-sw.js] Error parsing params:', e);
}

// Initialize Firebase in Service Worker if configuration is present
if (!firebase.apps.length && config.projectId) {
    firebase.initializeApp(config);
}

// Retrieve messaging instance
try {
    if (firebase.apps.length) {
        const messaging = firebase.messaging();

        // Handle background messages
        messaging.onBackgroundMessage((payload) => {
            console.log('[firebase-messaging-sw.js] Received background push message:', payload);

            const notificationTitle = payload.notification?.title || payload.data?.title || 'إشعار جديد';
            const notificationOptions = {
                body: payload.notification?.body || payload.data?.body || '',
                icon: payload.notification?.icon || '/images/icon-192.png',
                badge: '/images/badge-72.png',
                data: payload.data || {},
                dir: 'rtl',
                lang: 'ar',
                tag: payload.data?.type || 'clinic-notification',
                renotify: true,
            };

            return self.registration.showNotification(notificationTitle, notificationOptions);
        });
    }
} catch (e) {
    console.warn('[firebase-messaging-sw.js] Background messaging init note:', e);
}

// Handle notification click: focus existing window or open target route
self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const data = event.notification.data || {};
    let targetUrl = data.click_action || data.url || '/';

    // Route specific types if specified
    if (data.type === 'new_chat_message' && data.conversation_id) {
        targetUrl = `/mobile/chat/${data.conversation_id}`;
    } else if (data.type === 'day_cancelled' || data.type === 'appointment_confirmed') {
        targetUrl = '/mobile/appointments';
    }

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            for (const client of windowClients) {
                if (client.url.includes(self.location.origin) && 'focus' in client) {
                    if (targetUrl !== '/') {
                        client.navigate(targetUrl);
                    }
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});
