/**
 * ==============================================================================
 * 🔔 notificationManager.js — Firebase Cloud Messaging (Web Push) Client Manager
 * ==============================================================================
 *
 * Handles client-side Web Push notifications:
 * - Requesting user notification permissions (Notification.requestPermission)
 * - Registering the background service worker (/firebase-messaging-sw.js)
 * - Obtaining the FCM device token via Firebase Web SDK
 * - Syncing the token with the Laravel backend (/api/v1/notifications/device-token)
 * - Handling foreground in-app notifications with toast alerts
 */

import { api, getAuthToken } from './apiService.js';
import { showToast } from './toastManager.js';
import { t } from './i18n.js';

const STORAGE_KEY_TOKEN = 'myclinic_device_token';
const STORAGE_KEY_PERMISSION = 'myclinic_notification_permission';

/**
 * Native push bridge injected by the Android shell (push/DlinicPushBridge.kt) on the
 * trusted backend origin only. Older APKs and browsers don't have it.
 * @returns {boolean}
 */
export function hasNativePushBridge() {
    return typeof window !== 'undefined'
        && typeof window.DlinicPush === 'object'
        && window.DlinicPush !== null
        && typeof window.DlinicPush.postMessage === 'function';
}

/**
 * Asks the Android shell for its Firebase token (it also asks the user for the
 * notification permission on Android 13+).
 * @param {number} timeoutMs
 * @returns {Promise<string|null>}
 */
export function getNativePushToken(timeoutMs = 15000) {
    if (!hasNativePushBridge()) return Promise.resolve(null);

    return new Promise((resolve) => {
        const bridge = window.DlinicPush;
        let settled = false;
        const finish = (token) => {
            if (settled) return;
            settled = true;
            clearTimeout(timer);
            bridge.removeEventListener?.('message', onMessage);
            resolve(token);
        };
        const onMessage = (event) => {
            let reply = null;
            try {
                reply = JSON.parse(event.data);
            } catch (_) {
                return;
            }
            finish(reply?.type === 'token' && reply.token ? String(reply.token) : null);
        };
        const timer = setTimeout(() => finish(null), timeoutMs);

        if (typeof bridge.addEventListener === 'function') {
            bridge.addEventListener('message', onMessage);
        } else {
            bridge.onmessage = onMessage;
        }
        bridge.postMessage('register');
    });
}

/**
 * Registers the Android shell's native token with the backend.
 * @returns {Promise<string|null>} the token, or null when unavailable
 */
export async function registerNativePushToken() {
    const token = await getNativePushToken();
    if (!token) return null;
    await registerDeviceTokenWithBackend(token, 'android');
    return token;
}

/**
 * Checks if Push Notifications are supported in the current environment.
 * @returns {boolean}
 */
export function isPushNotificationSupported() {
    return typeof window !== 'undefined' && 'Notification' in window && 'serviceWorker' in navigator;
}

/**
 * Requests notification permission from the user.
 * @returns {Promise<'granted'|'denied'|'default'>}
 */
export async function requestNotificationPermission() {
    if (!isPushNotificationSupported()) {
        console.warn('[NotificationManager] Notifications are not supported in this browser.');
        return 'denied';
    }

    try {
        const permission = await Notification.requestPermission();
        localStorage.setItem(STORAGE_KEY_PERMISSION, permission);
        return permission;
    } catch (e) {
        console.error('[NotificationManager] Error requesting notification permission:', e);
        return 'denied';
    }
}

/**
 * Registers device token with the Laravel backend (/api/v1/notifications/device-token).
 * @param {string} token
 * @param {string|null} platform
 * @returns {Promise<boolean>}
 */
export async function registerDeviceTokenWithBackend(token, platform = null) {
    if (!token) return false;
    localStorage.setItem(STORAGE_KEY_TOKEN, token);

    if (!platform) {
        const ua = typeof navigator !== 'undefined' ? (navigator.userAgent || '') : '';
        if (/iPad|iPhone|iPod/.test(ua)) {
            platform = 'ios';
        } else {
            platform = 'android';
        }
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const authToken = getAuthToken();
    let isRegistered = false;

    // 1. Primary: Send to canonical endpoint /api/v1/notifications/device-token
    try {
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        };
        if (csrfToken) headers['X-CSRF-TOKEN'] = csrfToken;
        if (authToken) headers['Authorization'] = `Bearer ${authToken}`;

        const res = await fetch('/api/v1/notifications/device-token', {
            method: 'POST',
            headers,
            body: JSON.stringify({ device_token: token, platform }),
        });

        if (res.ok) {
            isRegistered = true;
        }
    } catch (_) {}

    // 2. Secondary: Mobile session route (supports web session cookies & NativePHP)
    try {
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        };
        if (csrfToken) headers['X-CSRF-TOKEN'] = csrfToken;
        if (authToken) headers['Authorization'] = `Bearer ${authToken}`;

        const res = await fetch('/mobile/device-token', {
            method: 'POST',
            headers,
            body: JSON.stringify({ device_token: token, platform }),
        });

        if (res.ok) {
            isRegistered = true;
        }
    } catch (_) {}

    return isRegistered;
}

/**
 * Automatically synchronizes cached or native FCM token with the backend upon login.
 * @returns {Promise<boolean>}
 */
export async function syncDeviceTokenOnAuth() {
    try {
        // Inside the Android app the shell's token is the source of truth (it can rotate).
        if (hasNativePushBridge()) {
            return Boolean(await registerNativePushToken());
        }


        const token = localStorage.getItem(STORAGE_KEY_TOKEN)
            || (typeof window !== 'undefined' && typeof window.AndroidBridge !== 'undefined' && typeof window.AndroidBridge.getFcmToken === 'function' ? window.AndroidBridge.getFcmToken() : null)
            || (typeof window !== 'undefined' ? window.fcmDeviceToken : null);

        if (token) {
            return await registerDeviceTokenWithBackend(token);
        } else if (typeof initPushNotifications === 'function') {
            initPushNotifications().catch(() => {});
        }
    } catch (e) {
        console.warn('[NotificationManager] Automatic device token sync skipped:', e);
    }
    return false;
}

/**
 * Removes device token from the backend (used on logout).
 * @param {string|null} token
 * @returns {Promise<boolean>}
 */
export async function removeDeviceTokenFromBackend(token = null) {
    const tokenToRemove = token || localStorage.getItem(STORAGE_KEY_TOKEN);
    if (!tokenToRemove) return true;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const authToken = getAuthToken();

    try {
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        };
        if (csrfToken) headers['X-CSRF-TOKEN'] = csrfToken;
        if (authToken) headers['Authorization'] = `Bearer ${authToken}`;

        await fetch('/mobile/device-token', {
            method: 'DELETE',
            headers,
            body: JSON.stringify({ device_token: tokenToRemove }),
        });
    } catch (_) {}

    if (authToken) {
        try {
            // api.delete takes fetch options: the token goes in the body.
            await api.delete('/v1/notifications/device-token', {
                body: JSON.stringify({ device_token: tokenToRemove }),
            });
        } catch (_) {}
    }

    localStorage.removeItem(STORAGE_KEY_TOKEN);
    return true;
}

/**
 * Loads Firebase Scripts dynamically if not already available on window.
 */
async function loadFirebaseScripts() {
    if (window.firebase && window.firebase.messaging) {
        return window.firebase;
    }

    const loadScript = (src) =>
        new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = src;
            script.async = true;
            script.onload = () => resolve();
            script.onerror = (err) => reject(err);
            document.head.appendChild(script);
        });

    try {
        if (!window.firebase) {
            await loadScript('https://www.gstatic.com/firebasejs/10.13.0/firebase-app-compat.js');
        }
        if (!window.firebase.messaging) {
            await loadScript('https://www.gstatic.com/firebasejs/10.13.0/firebase-messaging-compat.js');
        }
        return window.firebase;
    } catch (e) {
        console.error('[NotificationManager] Failed to load Firebase Web SDK scripts:', e);
        return null;
    }
}

/**
 * Initializes Firebase Push Notifications.
 *
 * @param {Object} options
 * @param {Object} [options.firebaseConfig] - Firebase client credentials
 * @param {string} [options.vapidKey] - VAPID Key from Firebase Console
 * @returns {Promise<string|null>} - Returns device token if successful
 */
export async function initPushNotifications(options = {}) {
    if (hasNativePushBridge()) {
        return registerNativePushToken();
    }

    if (!isPushNotificationSupported()) {
        return null;
    }

    const config = options.firebaseConfig || window.FIREBASE_CONFIG || {
        apiKey: import.meta.env?.VITE_FIREBASE_API_KEY || '',
        authDomain: import.meta.env?.VITE_FIREBASE_AUTH_DOMAIN || '',
        projectId: import.meta.env?.VITE_FIREBASE_PROJECT_ID || '',
        storageBucket: import.meta.env?.VITE_FIREBASE_STORAGE_BUCKET || '',
        messagingSenderId: import.meta.env?.VITE_FIREBASE_MESSAGING_SENDER_ID || '',
        appId: import.meta.env?.VITE_FIREBASE_APP_ID || '',
    };

    const vapidKey = options.vapidKey || window.FIREBASE_VAPID_KEY || import.meta.env?.VITE_FIREBASE_VAPID_KEY || '';

    // If Firebase credentials are not yet configured, exit gracefully
    if (!config.projectId) {
        console.info('[NotificationManager] Firebase client configuration not set. Push notifications are currently dormant.');
        return null;
    }

    // 1. Request permission if not already determined
    if (Notification.permission === 'default') {
        const permission = await requestNotificationPermission();
        if (permission !== 'granted') {
            return null;
        }
    } else if (Notification.permission !== 'granted') {
        return null;
    }

    // 2. Load Firebase SDK and initialize app
    const firebase = await loadFirebaseScripts();
    if (!firebase) return null;

    if (!firebase.apps.length) {
        firebase.initializeApp(config);
    }

    try {
        // 3. Register Service Worker with query params
        const swUrl = `/firebase-messaging-sw.js?projectId=${encodeURIComponent(config.projectId || '')}&apiKey=${encodeURIComponent(config.apiKey || '')}&messagingSenderId=${encodeURIComponent(config.messagingSenderId || '')}&appId=${encodeURIComponent(config.appId || '')}`;
        const registration = await navigator.serviceWorker.register(swUrl);

        // 4. Get FCM Device Token
        const messaging = firebase.messaging();
        const tokenParams = { serviceWorkerRegistration: registration };
        if (vapidKey) {
            tokenParams.vapidKey = vapidKey;
        }

        const currentToken = await messaging.getToken(tokenParams);

        if (currentToken) {
            console.log('[NotificationManager] FCM Device Token obtained successfully.');
            await registerDeviceTokenWithBackend(currentToken, 'web');

            // 5. Setup foreground notification listener (when user is active on the page)
            messaging.onMessage((payload) => {
                console.log('[NotificationManager] Foreground message received:', payload);
                const title = payload.notification?.title || payload.data?.title || t('common.new_notification', 'New Notification');
                const body = payload.notification?.body || payload.data?.body || '';

                if (typeof showToast === 'function') {
                    showToast(`${title}: ${body}`, 'info');
                }
            });

            return currentToken;
        } else {
            console.warn('[NotificationManager] No registration token available. Request permission to generate one.');
            return null;
        }
    } catch (e) {
        console.error('[NotificationManager] An error occurred while retrieving token:', e);
        return null;
    }
}
