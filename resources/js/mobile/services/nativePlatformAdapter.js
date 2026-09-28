/**
 * ==============================================================================
 * 📱 nativePlatformAdapter.js — NativePHP Mobile Platform & Hardware Adapter
 * ==============================================================================
 *
 * Truthful interface for NativePHP Mobile features.
 * When official plugin dependencies (e.g. nativephp/mobile-scanner) are not
 * installed, immediately returns unavailable status without any stray network calls.
 */

/**
 * Checks if the current execution context is running inside NativePHP mobile runtime.
 * @returns {boolean}
 */
export function isNativePlatform() {
    if (typeof window === 'undefined') return false;
    return Boolean(
        window.__nativephp ||
        (typeof document !== 'undefined' && document.querySelector('meta[name="nativephp"]') !== null)
    );
}

/**
 * Platform Storage Interface
 * Uses localStorage in web/browser runtime.
 */
export const platformStorage = {
    async get(key) {
        if (typeof localStorage !== 'undefined') {
            return localStorage.getItem(key);
        }
        return null;
    },

    async set(key, value) {
        if (typeof localStorage !== 'undefined') {
            localStorage.setItem(key, String(value));
        }
    },

    async remove(key) {
        if (typeof localStorage !== 'undefined') {
            localStorage.removeItem(key);
        }
    }
};

/**
 * Camera & Scanner Platform Interface
 * Truthful stub: strictly reports unavailable because nativephp/mobile-scanner
 * is not installed in composer.json. Zero unauthenticated/stray network calls.
 */
export const platformCamera = {
    /**
     * Checks if native QR scanner plugin is installed.
     * @returns {Promise<{ available: boolean, code: string, reason: string }>}
     */
    async checkAvailability() {
        return {
            available: false,
            code: 'PLUGIN_NOT_INSTALLED',
            reason: 'حزمة nativephp/mobile-scanner غير مثبتة في المشروع (مطلوبة لتفعيل مسح QR الأصلي عبر الكاميرا).'
        };
    },

    /**
     * Starts QR scan session. Truthfully returns unavailable immediately.
     * @returns {Promise<{ success: boolean, status: string, code: string, error: string }>}
     */
    async scanQr() {
        return {
            success: false,
            status: 'unavailable',
            code: 'PLUGIN_NOT_INSTALLED',
            error: 'الماسح الضوئي للكاميرا غير متاح (حزمة nativephp/mobile-scanner غير مثبتة في composer.json).'
        };
    }
};
