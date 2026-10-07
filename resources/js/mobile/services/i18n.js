/**
 * ==============================================================================
 * 🌐 Mobile Internationalization (i18n) & Localization Service
 * Safe string resolution with zero-eval, zero innerHTML, and reliable fallbacks.
 * ==============================================================================
 */

export function getLocale() {
    if (typeof window !== 'undefined' && window.__locale) {
        return window.__locale;
    }
    if (typeof document !== 'undefined' && document.documentElement && document.documentElement.lang) {
        return document.documentElement.lang;
    }
    return 'ar';
}

export function getDirection() {
    if (typeof window !== 'undefined' && window.__dir) {
        return window.__dir;
    }
    if (typeof document !== 'undefined' && document.documentElement && document.documentElement.dir) {
        return document.documentElement.dir;
    }
    return getLocale() === 'ar' ? 'rtl' : 'ltr';
}

export function isRtl() {
    return getDirection() === 'rtl';
}

/**
 * Resolve translation key safely with fallback and placeholder replacements.
 *
 * @param {string} key - Dot notation key, e.g. 'common.loading' or 'login.validation.phone_required'
 * @param {string} [fallback=''] - Fallback string if key is missing
 * @param {Record<string, string|number>} [replacements={}] - Placeholder replacements (:name, :clinic, etc.)
 * @returns {string}
 */
export function t(key, fallback = '', replacements = {}) {
    if (!key || typeof key !== 'string') {
        return fallback || '';
    }

    let result = null;
    const translations = (typeof window !== 'undefined' && window.__translations) ? window.__translations : null;

    if (translations && typeof translations === 'object') {
        const resolveByPath = (dict, path) => {
            if (!dict || typeof dict !== 'object') return null;
            const segments = path.split('.');
            let current = dict;
            for (const segment of segments) {
                if (current && typeof current === 'object' && Object.prototype.hasOwnProperty.call(current, segment)) {
                    current = current[segment];
                } else {
                    return null;
                }
            }
            return (typeof current === 'string' || typeof current === 'number') ? String(current) : null;
        };

        // 1. Direct key resolution (e.g. 'scan_qr.camera_starting' or 'mobile.scan_qr.camera_starting')
        result = resolveByPath(translations, key);

        // 2. If not found and key starts with 'mobile.', resolve without 'mobile.'
        if (result === null && key.startsWith('mobile.')) {
            result = resolveByPath(translations, key.slice(7));
        }

        // 3. If not found and key does NOT start with 'mobile.', resolve under translations.mobile if present
        if (result === null && !key.startsWith('mobile.') && translations.mobile) {
            result = resolveByPath(translations.mobile, key);
        }
    }

    if (result === null) {
        const locale = getLocale();
        // Strict anti-leak rule: Never return Arabic fallback text when current locale is English
        const containsArabic = /[\u0600-\u06FF]/.test(fallback);
        if (locale === 'en' && containsArabic) {
            result = key;
        } else {
            result = fallback !== '' ? fallback : key;
        }
    }

    // Apply replacements (:clinic, :count, etc.)
    if (replacements && typeof replacements === 'object') {
        const effectiveReplacements = { ...replacements };
        // Alias clinic and name for QR and workspace notifications
        if (effectiveReplacements.clinic !== undefined && effectiveReplacements.name === undefined) {
            effectiveReplacements.name = effectiveReplacements.clinic;
        } else if (effectiveReplacements.name !== undefined && effectiveReplacements.clinic === undefined) {
            effectiveReplacements.clinic = effectiveReplacements.name;
        }

        for (const [placeholder, val] of Object.entries(effectiveReplacements)) {
            const regex = new RegExp(`:${placeholder}\\b`, 'g');
            result = result.replace(regex, String(val));
        }
    }

    return result;
}

export default {
    getLocale,
    getDirection,
    isRtl,
    t,
};
