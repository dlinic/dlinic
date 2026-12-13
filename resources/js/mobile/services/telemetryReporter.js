/**
 * ==============================================================================
 * 📡 telemetryReporter.js — Mobile App Version & Crash Telemetry Reporter
 * ==============================================================================
 *
 * Reports running app version identity, build ID, and unhandled crash logs
 * to the central server to synchronize client installs with web build factory.
 */

let isInitialized = false;

/**
 * Resolve client platform identifier.
 * @returns {string} 'android' | 'ios' | 'web'
 */
export function getClientPlatform() {
    if (typeof navigator === 'undefined') return 'web';
    const userAgent = navigator.userAgent || '';
    if (/android/i.test(userAgent)) return 'android';
    if (/iPad|iPhone|iPod/.test(userAgent) && !window.MSStream) return 'ios';
    return 'web';
}

/**
 * Resolve client app identity metadata.
 * @returns {{appVersion: string, buildId: string, clinicId: string|null}}
 */
export function getAppIdentity() {
    const versionMeta = document.querySelector('meta[name="app-version"]');
    const buildMeta = document.querySelector('meta[name="app-build-id"]');
    const clinicMeta = document.querySelector('meta[name="clinic-id"]');

    return {
        appVersion: versionMeta ? versionMeta.content : '1.0.0',
        buildId: buildMeta ? buildMeta.content : '1',
        clinicId: clinicMeta ? clinicMeta.content : null,
    };
}

/**
 * Send heartbeat ping reporting active app version and build ID.
 * @returns {Promise<boolean>}
 */
export async function sendTelemetryPing() {
    try {
        const { appVersion, buildId, clinicId } = getAppIdentity();
        const platform = getClientPlatform();

        const payload = {
            app_version: appVersion,
            build_id: buildId,
            platform: platform,
            device_info: {
                userAgent: navigator.userAgent,
                screenWidth: window.innerWidth,
                screenHeight: window.innerHeight,
                language: navigator.language,
            },
        };

        if (clinicId) {
            payload.clinic_id = parseInt(clinicId, 10);
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        };
        if (csrfToken) {
            headers['X-CSRF-TOKEN'] = csrfToken;
        }

        // No internet: drop it quietly (no "no internet" notice for a background report).
        if (navigator.onLine === false) return false;
        const response = await fetch('/api/v1/clinic-app/telemetry', {
            method: 'POST',
            offlineHandled: true,
            headers: headers,
            body: JSON.stringify(payload),
        });

        return response.ok;
    } catch (e) {
        // Silently catch network failures for non-intrusive telemetry
        return false;
    }
}

/**
 * Report an uncaught error or crash to server.
 * @param {string} errorMessage
 * @param {string} [stackTrace]
 * @returns {Promise<boolean>}
 */
export async function reportCrash(errorMessage, stackTrace = '') {
    try {
        const { appVersion, buildId, clinicId } = getAppIdentity();
        const platform = getClientPlatform();

        const userTypeMeta = document.querySelector('meta[name="user-type"]');
        const userIdMeta = document.querySelector('meta[name="user-id"]');

        const payload = {
            error_message: String(errorMessage).slice(0, 1900),
            stack_trace: stackTrace ? String(stackTrace).slice(0, 5000) : null,
            app_version: appVersion,
            build_id: buildId,
            platform: platform,
            user_type: userTypeMeta ? userTypeMeta.content : undefined,
            user_id: userIdMeta ? parseInt(userIdMeta.content, 10) : undefined,
            device_info: {
                url: window.location.href,
                userAgent: navigator.userAgent,
                screenWidth: window.innerWidth,
                screenHeight: window.innerHeight,
                language: navigator.language,
            },
        };

        if (clinicId) {
            payload.clinic_id = parseInt(clinicId, 10);
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        };
        if (csrfToken) {
            headers['X-CSRF-TOKEN'] = csrfToken;
        }

        // No internet: drop it quietly (no "no internet" notice for a background report).
        if (navigator.onLine === false) return false;
        const response = await fetch('/api/v1/telemetry/crash', {
            method: 'POST',
            offlineHandled: true,
            headers: headers,
            body: JSON.stringify(payload),
        });

        return response.ok;
    } catch (e) {
        return false;
    }
}

/**
 * Initialize automatic telemetry ping and global unhandled error listeners.
 */
export function initTelemetry() {
    if (isInitialized || typeof window === 'undefined') return;
    isInitialized = true;

    // Send initial ping once per session
    const lastPing = sessionStorage.getItem('last_telemetry_ping');
    const now = Date.now();
    if (!lastPing || (now - parseInt(lastPing, 10)) > 300000) {
        sendTelemetryPing().then(success => {
            if (success) {
                sessionStorage.setItem('last_telemetry_ping', String(now));
            }
        });
    }

    // Capture global uncaught runtime errors
    window.addEventListener('error', (event) => {
        if (!event.error && !event.message) return;
        const message = event.message || (event.error && event.error.message) || 'Unknown Script Error';
        const stack = (event.error && event.error.stack) || `${event.filename}:${event.lineno}:${event.colno}`;
        reportCrash(message, stack);
    });

    // Capture unhandled promise rejections
    window.addEventListener('unhandledrejection', (event) => {
        const reason = event.reason;
        const message = reason instanceof Error ? reason.message : String(reason);
        // The QR library turns the camera light off as it closes the camera; on a camera with a
        // light, Android refuses that once the camera is already closed. Harmless: not a crash.
        if (/setPhotoOptions failed/i.test(message)) {
            event.preventDefault();
            return;
        }
        const stack = reason instanceof Error ? reason.stack : '';
        reportCrash(`Unhandled Promise Rejection: ${message}`, stack);
    });
}
