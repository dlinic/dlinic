/**
 * ==============================================================================
 * 🌐 apiService.js — Unified HTTP Client & API Consumer for Mobile
 * ==============================================================================
 *
 * This module is the central gateway for all backend API communication.
 *
 * Key Architectural Guidelines:
 * 1. API Consumer Principle: The mobile frontend ONLY consumes API endpoints;
 *    it does not implement backend business logic.
 * 2. Security & Authentication: Automatically intercepts requests to inject:
 *    - Laravel CSRF tokens from `<meta name="csrf-token">`
 *    - Sanctum Bearer tokens from `localStorage`
 *    - Clinic context via `X-Clinic-ID` header
 * 3. Live data only: every call goes to the Laravel API; there is no mock fallback.
 */

import { applyClinicColors } from './themeManager.js';
import { t, getLocale } from './i18n.js';
import { wipeOfflineData } from './offlineStore.js';

/** The last account's saved data and live channels must not outlive a sign-out or a clinic switch. */
function forgetAccountOnThisPhone() {
    try { wipeOfflineData(); } catch { /* storage unavailable */ }
    try { window.Echo?.leaveAllChannels?.(); } catch { /* not connected */ }
}

// Base URL prefix for all internal Laravel API routes
const API_BASE_URL = '/api';

/** Resolve internal API endpoints and reject cross-origin destinations before auth headers are attached. */
export function resolveSameOriginApiUrl(endpoint, currentOrigin = globalThis.location?.origin) {
    if (!currentOrigin) {
        throw new Error('The trusted application origin is unavailable.');
    }

    const input = String(endpoint ?? '');
    if (input.startsWith('//')) {
        throw new Error('Cross-origin API requests are not allowed.');
    }
    const candidate = /^https?:\/\//i.test(input)
        ? input
        : `${API_BASE_URL}${input.startsWith('/') ? input : `/${input}`}`;
    const base = new URL(currentOrigin);
    const resolved = new URL(candidate, base);

    if (resolved.origin !== base.origin) {
        throw new Error('Cross-origin API requests are not allowed.');
    }

    return resolved.href;
}

// Storage keys
export const STORAGE_KEYS = {
    AUTH_TOKEN: 'myclinic_auth_token',
    AUTH_USER: 'myclinic_auth_user',
    AUTH_GUARD: 'myclinic_auth_guard',
    CLINIC_ID: 'myclinic_clinic_id',
    BRANCH_ID: 'myclinic_branch_id',
    ACTIVE_DOCTOR: 'active_doctor_id',
    SELECTED_DOCTOR: 'myclinic_selected_doctor_id',
    SAVED_PHONE: 'myclinic_temp_phone',
};

/**
 * Normalizes a raw Egyptian phone number into canonical 11 digits (01...).
 * Strips non-digits and standardizes international prefixes (+20, 0020, 20).
 * Matches backend PhoneNormalizer logic.
 * @param {string|null} raw
 * @returns {string}
 */
export function normalizePhone(raw) {
    if (!raw) return '';
    const eastern = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    const western = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    let str = String(raw).trim();
    for (let i = 0; i < eastern.length; i++) {
        str = str.split(eastern[i]).join(western[i]);
    }
    let digits = str.replace(/[^0-9]/g, '');
    if (digits.startsWith('0020') && digits.length === 14) {
        digits = '0' + digits.slice(4);
    } else if (digits.startsWith('20') && digits.length === 12) {
        digits = '0' + digits.slice(2);
    } else if (digits.length === 10 && /^1[0125][0-9]{8}$/.test(digits)) {
        digits = '0' + digits;
    }
    return digits;
}

/**
 * Validates whether the normalized phone matches the canonical Egyptian mobile pattern (01[0-9]{9}).
 * @param {string|null} raw
 * @returns {boolean}
 */
export function isValidEgyptianPhone(raw) {
    if (!raw || typeof raw !== 'string') return false;
    if (/[a-zA-Z]/.test(raw)) return false;
    const normalized = normalizePhone(raw);
    return /^01[0125][0-9]{8}$/.test(normalized);
}

/**
 * Validates whether a value is a strict positive integer (e.g. 1, 2, 42, '42').
 * Strictly rejects decimals (e.g. 1.5, '1.5'), negatives, non-numeric strings ('abc'), zero, null, undefined.
 * @param {any} val
 * @returns {boolean}
 */
export function isPositiveInteger(val) {
    if (val === null || val === undefined || val === '') return false;
    if (typeof val === 'number') {
        return Number.isInteger(val) && val > 0;
    }
    if (typeof val === 'string') {
        return /^[1-9]\d*$/.test(val.trim());
    }
    return false;
}

/**
 * Retrieves the CSRF token from the HTML document `<meta>` tag.
 * @returns {string|null}
 */
export function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : null;
}

/**
 * Retrieves the stored Sanctum Bearer authentication token.
 * @returns {string|null}
 */
export function getAuthToken() {
    if (typeof localStorage === 'undefined') return null;
    return localStorage.getItem(STORAGE_KEYS.AUTH_TOKEN);
}

/**
 * Stores or clears the Sanctum Bearer authentication token.
 * @param {string|null} token
 */
export function setAuthToken(token) {
    if (token) {
        localStorage.setItem(STORAGE_KEYS.AUTH_TOKEN, token);
    } else {
        localStorage.removeItem(STORAGE_KEYS.AUTH_TOKEN);
    }
}

function getStoredClinicId() {
    if (typeof localStorage === 'undefined') return null;

    const storedClinicId = localStorage.getItem(STORAGE_KEYS.CLINIC_ID)
        || localStorage.getItem(STORAGE_KEYS.ACTIVE_DOCTOR)
        || localStorage.getItem(STORAGE_KEYS.SELECTED_DOCTOR)
        || (typeof sessionStorage !== 'undefined' ? sessionStorage.getItem(STORAGE_KEYS.CLINIC_ID) : null);

    return storedClinicId && isPositiveInteger(storedClinicId)
        ? String(storedClinicId).trim()
        : null;
}

/**
 * Retrieves the active clinic / workspace ID from URL, DOM, or storage.
 * AUDITED: Does NOT silently default to clinic 1 when there is no explicit context,
 * preventing cross-tenant data misrouting.
 * @returns {string|null} Clinic ID string or null if unselected.
 */
export function getClinicId() {
    // 1. Check URL parameters (?clinic_id=... or ?doctor_id=...)
    if (typeof window !== 'undefined' && window.location) {
        const urlParams = new URLSearchParams(window.location.search);
        const urlClinicId = urlParams.get('clinic_id') || urlParams.get('doctor_id');
        if (urlClinicId && isPositiveInteger(urlClinicId)) {
            setClinicId(urlClinicId);
            return String(urlClinicId).trim();
        }
    }

    // 2. Check DOM Meta Tag if rendered by Blade layout
    if (typeof document !== 'undefined') {
        const metaClinic = document.querySelector('meta[name="clinic-id"]');
        if (metaClinic && metaClinic.content && isPositiveInteger(metaClinic.content)) {
            setClinicId(metaClinic.content);
            return String(metaClinic.content).trim();
        }
    }

    // 3. Check LocalStorage / SessionStorage keys
    const storedClinicId = getStoredClinicId();
    if (storedClinicId) {
        return storedClinicId;
    }

    // 4. No explicit clinic context available
    return null;
}

/**
 * Asserts an active clinic ID exists, or fails clearly / triggers selection flow.
 * @param {Object} [options]
 * @param {boolean} [options.redirect=false]
 * @returns {string} Valid Clinic ID
 * @throws {Error} If no clinic context is set
 */
export function createPhoneInvalidError() {
    const err = new Error(t('api.errors.phone_invalid', 'يرجى إدخال رقم هاتف محمول صالح (11 رقم يبدأ بـ 01).'));
    err.status = 422;
    return err;
}

export function createClinicRequiredError() {
    const err = new Error(t('api.errors.clinic_required', 'لم يتم تحديد العيادة المطلوبة. يرجى اختيار العيادة أو مسح رمز QR أولاً.'));
    err.status = 400;
    err.code = 'NO_CLINIC_CONTEXT';
    return err;
}

export function requireClinicId({ redirect = false } = {}) {
    const clinicId = getClinicId();
    if (!clinicId) {
        if (redirect && typeof window !== 'undefined') {
            window.location.href = '/mobile/choose-doctor';
        }
        throw createClinicRequiredError();
    }
    return clinicId;
}

/**
 * Sets the active clinic ID across all storage keys.
 * @param {string|number|null} clinicId
 */
export function setClinicId(clinicId) {
    if (clinicId && isPositiveInteger(clinicId)) {
        const idStr = String(clinicId).trim();
        // Read storage directly: getClinicId() may be the caller and would
        // recurse forever when the active clinic comes from the current URL.
        const currentClinicId = getStoredClinicId();
        if (currentClinicId && currentClinicId !== idStr) {
            clearBranchContext();
        }
        localStorage.setItem(STORAGE_KEYS.CLINIC_ID, idStr);
        localStorage.setItem(STORAGE_KEYS.ACTIVE_DOCTOR, idStr);
        localStorage.setItem(STORAGE_KEYS.SELECTED_DOCTOR, idStr);
        if (typeof document !== 'undefined') {
            document.cookie = `active_clinic_id=${idStr}; path=/; max-age=31536000; SameSite=Lax`;
        }
    } else if (clinicId === null || clinicId === undefined || clinicId === '') {
        localStorage.removeItem(STORAGE_KEYS.CLINIC_ID);
        localStorage.removeItem(STORAGE_KEYS.ACTIVE_DOCTOR);
        localStorage.removeItem(STORAGE_KEYS.SELECTED_DOCTOR);
        if (typeof sessionStorage !== 'undefined') {
            sessionStorage.removeItem(STORAGE_KEYS.CLINIC_ID);
        }
        clearBranchContext();
        if (typeof document !== 'undefined') {
            document.cookie = 'active_clinic_id=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT; SameSite=Lax';
        }
    }
}

/**
 * Retrieves authenticated user details from LocalStorage.
 * @returns {Object|null}
 */
export function getAuthUser() {
    const userStr = localStorage.getItem(STORAGE_KEYS.AUTH_USER);
    if (!userStr) return null;
    try {
        return JSON.parse(userStr);
    } catch {
        return null;
    }
}

/**
 * Stores authenticated user details in LocalStorage.
 * @param {Object|null} user
 */
export function setAuthUser(user) {
    if (user) {
        localStorage.setItem(STORAGE_KEYS.AUTH_USER, JSON.stringify(user));
    } else {
        localStorage.removeItem(STORAGE_KEYS.AUTH_USER);
    }
}

/**
 * Retrieves the stored auth guard ('patient' or 'staff').
 * @returns {string}
 */
export function getAuthGuard() {
    return localStorage.getItem(STORAGE_KEYS.AUTH_GUARD) || 'patient';
}

/**
 * Persists all auth session data at once.
 * @param {Object} payload
 * @param {string} payload.token
 * @param {Object} [payload.user]
 * @param {string|number} [payload.clinic_id]
 * @param {string} [payload.guard]
 */
export function storeAuthData({ token, user, clinic_id, guard = 'patient' } = {}) {
    if (token) setAuthToken(token);
    if (user) {
        setAuthUser(user);
        if (user.locale) {
            localStorage.setItem('myclinic_locale', user.locale);
            try { document.cookie = `myclinic_locale=${user.locale}; path=/; max-age=31536000`; } catch (_) {}
        }
        if (user.theme_mode) {
            localStorage.setItem('myclinic_theme_mode', user.theme_mode);
            try { document.cookie = `myclinic_theme_mode=${user.theme_mode}; path=/; max-age=31536000`; } catch (_) {}
            if (typeof document !== 'undefined') {
                if (user.theme_mode === 'dark') {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            }
        }
    }
    if (clinic_id) setClinicId(clinic_id);
    if (guard) localStorage.setItem(STORAGE_KEYS.AUTH_GUARD, guard);
    localStorage.setItem('myclinic_preferences_configured', 'true');
    try { document.cookie = 'myclinic_preferences_configured=1; path=/; max-age=31536000; SameSite=Lax'; } catch (_) {}
}

/**
 * Clears active clinic / workspace ID context across all storage and cookies.
 */
function clearBranchContext() {
    if (typeof localStorage !== 'undefined') {
        localStorage.removeItem(STORAGE_KEYS.BRANCH_ID);
    }
    if (typeof sessionStorage !== 'undefined') {
        sessionStorage.removeItem(STORAGE_KEYS.BRANCH_ID);
    }
}

export function clearClinicContext() {
    if (typeof localStorage !== 'undefined') {
        localStorage.removeItem(STORAGE_KEYS.CLINIC_ID);
        localStorage.removeItem(STORAGE_KEYS.ACTIVE_DOCTOR);
        localStorage.removeItem(STORAGE_KEYS.SELECTED_DOCTOR);
    }
    if (typeof sessionStorage !== 'undefined') {
        sessionStorage.removeItem(STORAGE_KEYS.CLINIC_ID);
    }
    clearBranchContext();
    if (typeof document !== 'undefined') {
        document.cookie = 'active_clinic_id=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT; SameSite=Lax';
    }
}

/**
 * Clears all auth session credentials (logout).
 * Note: clinic_id / workspace context is intentionally retained after logout by default
 * so the patient/staff member remains in their selected clinic workspace unless keepClinic is false.
 * @param {Object} [options]
 * @param {boolean} [options.keepClinic=true]
 */
export function clearAuthData({ keepClinic = true } = {}) {
    localStorage.removeItem(STORAGE_KEYS.AUTH_TOKEN);
    localStorage.removeItem(STORAGE_KEYS.AUTH_USER);
    localStorage.removeItem(STORAGE_KEYS.AUTH_GUARD);
    localStorage.removeItem(STORAGE_KEYS.SAVED_PHONE);
    if (typeof sessionStorage !== 'undefined') {
        sessionStorage.removeItem(STORAGE_KEYS.SAVED_PHONE);
    }
    // A clinic can be retained for the next login, but branch selection belongs
    // to the prior actor/workspace and must never survive an auth transition.
    forgetAccountOnThisPhone();
    clearBranchContext();
    if (!keepClinic) {
        clearClinicContext();
    }
}

/**
 * Checks if the user is authenticated.
 * @returns {boolean}
 */
export function isAuthenticated() {
    return Boolean(getAuthToken());
}

/**
 * Core HTTP Request handler wrapping the native browser `fetch` API.
 *
 * @async
 * @param {string} endpoint - API route path (e.g. '/v1/clinic-app/config')
 * @param {RequestInit} [options={}] - Custom Fetch options
 * @returns {Promise<any>} Parsed JSON response body
 * @throws {Error} Error object with status, errors bag, and response data
 */
async function request(endpoint, options = {}) {
    // 1. Resolve full URL
    const url = resolveSameOriginApiUrl(endpoint);

    // 2. Prepare default HTTP headers
    const currentLocale = (typeof getLocale === 'function' ? getLocale() : null) || 'ar';
    const headers = {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'Accept-Language': currentLocale,
        ...options.headers,
    };
    const appVersion = document.querySelector('meta[name="app-version"]')?.content || '1.0.0';
    const userAgent = navigator.userAgent || '';
    headers['X-App-Version'] = appVersion;
    headers['X-App-Platform'] = /iPad|iPhone|iPod/.test(userAgent) ? 'ios' : (/android/i.test(userAgent) ? 'android' : 'web');
    headers['X-App-Type'] = window.location.pathname.includes('/doctor-admin') ? 'doctor' : 'patient';

    // 3. Inject Laravel CSRF token header
    const csrf = getCsrfToken();
    if (csrf && !headers['X-CSRF-TOKEN']) {
        headers['X-CSRF-TOKEN'] = csrf;
    }

    // 4. Inject Bearer token header if authenticated
    const token = getAuthToken();
    if (token && !headers['Authorization']) {
        headers['Authorization'] = `Bearer ${token}`;
    }

    // 5. Inject Active Clinic ID header only if explicit context is present
    const isStaffAuthEndpoint = url.includes('/auth/staff-login');
    const currentClinicId = getClinicId();
    if (currentClinicId && !headers['X-Clinic-ID'] && !isStaffAuthEndpoint) {
        headers['X-Clinic-ID'] = String(currentClinicId);
    }

    try {
        const response = await fetch(url, {
            ...options,
            credentials: 'same-origin',
            redirect: 'error',
            headers,
        });

        const data = await response.json().catch(() => null);

        if (!response.ok) {
            if ((response.status === 401 || response.status === 419) && token && getAuthToken() === token) {
                const role = getAuthGuard() === 'staff' ? 'doctor' : 'patient';
                clearAuthData();

                if (typeof window !== 'undefined' && typeof window.dispatchEvent === 'function') {
                    try {
                        const event = typeof CustomEvent === 'function'
                            ? new CustomEvent('mobile:session-invalidated', {detail: {role}})
                            : new Event('mobile:session-invalidated');
                        window.dispatchEvent(event);
                    } catch (_) {}
                }
            }

            const hasArabic = (str) => typeof str === 'string' && /[\u0600-\u06FF]/.test(str);
            const isEnglishMode = currentLocale === 'en';

            let errorMsg = null;

            // 1. If error_code is provided by backend, try looking up its localized message
            if (data?.error_code) {
                const codeKey = `api.errors.${String(data.error_code).toLowerCase()}`;
                const translated = t(codeKey);
                if (translated && translated !== codeKey) {
                    if (!isEnglishMode || !hasArabic(translated)) {
                        errorMsg = translated;
                    }
                }
            }

            // 2. If no code-specific message yet, check data.message (suppressing technical/SQL leaks)
            const isTechnicalError = (msg) => {
                if (!msg || typeof msg !== 'string') return false;
                const lower = msg.toLowerCase();
                return lower.includes('sqlstate') ||
                       lower.includes('queryexception') ||
                       lower.includes('database is locked') ||
                       lower.includes('pdoexception') ||
                       lower.includes('syntax error') ||
                       lower.includes('connection:');
            };

            if (!errorMsg && data?.message && !isTechnicalError(data.message) && response.status < 500) {
                if (!isEnglishMode || !hasArabic(data.message)) {
                    errorMsg = data.message;
                }
            }

            // 3. Check and sanitize data.errors bag
            let sanitizedErrors = data?.errors || null;
            if (sanitizedErrors && typeof sanitizedErrors === 'object') {
                if (isEnglishMode) {
                    const cleanedErrors = {};
                    for (const [key, val] of Object.entries(sanitizedErrors)) {
                        const items = Array.isArray(val) ? val : [val];
                        const cleanItems = items.map((item) => {
                            if (typeof item === 'string' && hasArabic(item)) {
                                return t('api.errors.validation', 'The provided data is invalid.');
                            }
                            return item;
                        });
                        cleanedErrors[key] = cleanItems;
                    }
                    sanitizedErrors = cleanedErrors;
                }
            }

            if (!errorMsg && sanitizedErrors) {
                const errorValues = Object.values(sanitizedErrors).flat();
                if (errorValues.length > 0) {
                    const delimiter = isEnglishMode ? ', ' : '، ';
                    errorMsg = errorValues.join(delimiter);
                }
            }

            // 4. Fallback to HTTP status code message
            if (!errorMsg) {
                switch (response.status) {
                    case 400:
                        errorMsg = t('api.errors.bad_request', isEnglishMode ? 'Bad request. Please verify the submitted data.' : 'طلب غير صالح، يرجى مراجعة البيانات.');
                        break;
                    case 401:
                        errorMsg = t('api.errors.unauthorized', isEnglishMode ? 'Invalid credentials or your session has expired.' : 'بيانات الدخول غير صحيحة أو انتهت الجلسة.');
                        break;
                    case 403:
                        errorMsg = t('api.errors.forbidden', isEnglishMode ? 'You are not authorized to perform this action or account is disabled.' : 'غير مصرح لك بالوصول أو الحساب معطل حالياً.');
                        break;
                    case 404:
                        errorMsg = t('api.errors.not_found', isEnglishMode ? 'The requested resource was not found.' : 'البيانات المطلوبة غير موجودة.');
                        break;
                    case 422:
                        errorMsg = t('api.errors.validation', isEnglishMode ? 'The provided data is invalid. Please check the fields.' : 'البيانات المدخلة غير صحيحة، يرجى مراجعة الحقول.');
                        break;
                    case 429:
                        errorMsg = t('api.errors.too_many_requests', isEnglishMode ? 'Too many attempts. Please wait a minute and try again.' : 'تجاوزت الحد المسموح من المحاولات. يرجى الانتظار دقيقة والمحاولة لاحقاً.');
                        break;
                    case 500:
                    case 502:
                    case 503:
                        errorMsg = t('api.errors.server_error', isEnglishMode ? 'An unexpected server error occurred. Please try again later.' : 'حدث خطأ غير متوقع في الخادم، يرجى المحاولة لاحقاً.');
                        break;
                    default:
                        errorMsg = t('api.errors.general', isEnglishMode ? `An error occurred while connecting to the server (${response.status})` : `حدث خطأ أثناء الاتصال بالخادم (${response.status})`, { status: response.status });
                }
            }

            // Guarantee in English mode: NEVER leak any Arabic string
            if (isEnglishMode && hasArabic(errorMsg)) {
                errorMsg = t('api.errors.server_error', 'An unexpected error occurred. Please try again.');
            }

            const error = new Error(errorMsg);
            error.status = response.status;
            error.errorCode = data?.error_code || null;
            error.errors = sanitizedErrors;
            error.data = data;
            throw error;
        }

        return data;
    } catch (error) {
        console.warn(`[apiService] Request failed for ${endpoint}:`, error.message);
        throw error;
    }
}

// ------------------------------------------------------------------------------
// HTTP Method Helpers (api.get, api.post, etc.)
// ------------------------------------------------------------------------------

export const api = {
    /** Execute HTTP GET request */
    get: (endpoint, options) => request(endpoint, { method: 'GET', ...options }),

    /** Execute HTTP POST request with JSON body */
    post: (endpoint, body, options) => request(endpoint, { method: 'POST', body: JSON.stringify(body || {}), ...options }),

    /** Execute HTTP PUT request with JSON body */
    put: (endpoint, body, options) => request(endpoint, { method: 'PUT', body: JSON.stringify(body || {}), ...options }),

    /** Execute HTTP PATCH request with JSON body */
    patch: (endpoint, body, options) => request(endpoint, { method: 'PATCH', body: JSON.stringify(body || {}), ...options }),

    /** Execute HTTP DELETE request */
    delete: (endpoint, options) => request(endpoint, { method: 'DELETE', ...options }),
};

// ------------------------------------------------------------------------------
// 🔐 Unified Authentication API Service
// ------------------------------------------------------------------------------

export const authService = {
    /** Bridge a successful API login into the server-side session used by Blade pages. */
    async establishBrowserSession(token, clinic_id, user_type = 'patient') {
        const csrf = getCsrfToken();
        const response = await fetch('/mobile/auth/session', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
                ...(token ? { 'Authorization': `Bearer ${token}` } : {}),
            },
            body: JSON.stringify({ clinic_id, user_type }),
        });
        const result = await response.json().catch(() => null);
        if (!response.ok || !result?.success) {
            const error = new Error(result?.message || t('api.errors.session_activation_failed', 'Unable to activate app session. Please try logging in again.'));
            error.status = response.status;
            error.errors = result?.errors;
            throw error;
        }

        // Session regeneration rotates Laravel's CSRF token. Update the live shell
        // before SPA navigation so Blade screens send the token for the new session.
        if (typeof result.csrf_token === 'string' && result.csrf_token) {
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) csrfMeta.setAttribute('content', result.csrf_token);
            if (window.Laravel) window.Laravel.csrfToken = result.csrf_token;
            document.querySelectorAll('input[name="_token"]').forEach(input => {
                input.value = result.csrf_token;
            });
        }

        return result;
    },

    /**
     * Step 1: Check phone number to identify if staff or existing patient
     * POST /api/v1/auth/check-phone
     */
    async checkPhone(phone, clinicId = null) {
        const normPhone = normalizePhone(phone);
        if (normPhone && !isValidEgyptianPhone(normPhone)) {
            throw createPhoneInvalidError();
        }

        const cId = clinicId || getClinicId();
        const payload = {
            phone: normPhone,
        };
        if (cId && isPositiveInteger(cId)) {
            payload.clinic_id = parseInt(cId, 10);
        }

        return await api.post('/v1/auth/check-phone', payload);
    },

    /**
     * Patient Login with password
     * POST /api/v1/auth/patient-login
     */
    async patientLogin({ phone, password, clinic_id = null, remember_me = true, device_token = null, platform = 'android' }) {
        const normPhone = normalizePhone(phone);
        if (normPhone && !isValidEgyptianPhone(normPhone)) {
            throw createPhoneInvalidError();
        }

        const cId = clinic_id || getClinicId();

        const currentLocale = localStorage.getItem('myclinic_locale') || 'ar';
        const currentTheme = localStorage.getItem('myclinic_theme_mode') || 'light';

        const payload = {
            phone: normPhone,
            password,
            remember_me,
            device_token,
            platform,
            locale: currentLocale,
            theme_mode: currentTheme,
        };
        if (cId && isPositiveInteger(cId)) {
            payload.clinic_id = parseInt(cId, 10);
        }

        const res = await api.post('/v1/auth/patient-login', payload);

        if (res && res.token) {
            storeAuthData({
                token: res.token,
                user: res.user || res.patient,
                clinic_id: res.clinic_id || cId || null,
                guard: 'patient',
                remember: remember_me,
            });
        }

        return res;
    },

    /**
     * Staff Login with password
     * POST /api/v1/auth/staff-login
     */
    async staffLogin({ phone, password, clinic_id = null, remember_me = true, device_token = null, platform = 'android' }) {
        const normPhone = normalizePhone(phone);
        if (normPhone && !isValidEgyptianPhone(normPhone)) {
            throw createPhoneInvalidError();
        }

        const cId = clinic_id ? parseInt(clinic_id, 10) : null;

        const currentLocale = localStorage.getItem('myclinic_locale') || 'ar';
        const currentTheme = localStorage.getItem('myclinic_theme_mode') || 'light';

        const payload = {
            phone: normPhone,
            password,
            remember_me,
            device_token,
            platform,
            locale: currentLocale,
            theme_mode: currentTheme,
        };

        if (cId) {
            payload.clinic_id = cId;
        }

        const res = await api.post('/v1/auth/staff-login', payload);

        const resolvedClinicId = res?.clinic_id || res?.user?.clinic_id || cId;
        if (res && res.token) {
            storeAuthData({
                token: res.token,
                user: res.user,
                clinic_id: resolvedClinicId,
                guard: 'staff',
            });
        }

        return res;
    },

    /**
     * Register Step 1: Submit patient info & trigger OTP dispatch
     * POST /api/v1/auth/patient-register-step1
     */
    async registerStep1({ phone, name, email = null, password, password_confirmation, birth_date = null, age = null, gender = null, terms_accepted = true, clinic_id = null, id_document_type = 'national_id', national_id = null }) {
        const normPhone = normalizePhone(phone);
        if (normPhone && !isValidEgyptianPhone(normPhone)) {
            throw createPhoneInvalidError();
        }

        const cId = (clinic_id && isPositiveInteger(clinic_id)) ? clinic_id : null;

        const payload = {
            phone: normPhone,
            name: name ? String(name).trim() : '',
            email: email ? String(email).trim() : null,
            password,
            password_confirmation: password_confirmation || password,
            birth_date: birth_date || null,
            age: age ? parseInt(age, 10) : null,
            gender: gender || null,
            terms_accepted: Boolean(terms_accepted),
            id_document_type: id_document_type === 'passport' ? 'passport' : 'national_id',
            national_id: national_id ? String(national_id).trim() : null,
        };

        if (cId && isPositiveInteger(cId)) {
            payload.clinic_id = parseInt(cId, 10);
        }

        return await api.post('/v1/auth/patient-register-step1', payload);
    },

    /**
     * Register Step 2 / Verify OTP: Finalize patient registration and auto-login
     * POST /api/v1/auth/patient-register-step2
     */
    async registerStep2({ phone, otp_code, device_token = null, platform = 'android', remember_me = true, clinic_id = null }) {
        const normPhone = normalizePhone(phone);
        if (!isValidEgyptianPhone(normPhone)) {
            throw createPhoneInvalidError();
        }

        const cId = (clinic_id && isPositiveInteger(clinic_id)) ? clinic_id : null;

        const currentLocale = localStorage.getItem('myclinic_locale') || 'ar';
        const currentTheme = localStorage.getItem('myclinic_theme_mode') || 'light';

        const payload = {
            phone: normPhone,
            otp_code: String(otp_code).trim(),
            device_token,
            platform,
            remember_me,
            locale: currentLocale,
            theme_mode: currentTheme,
        };

        if (cId && isPositiveInteger(cId)) {
            payload.clinic_id = parseInt(cId, 10);
        }

        const res = await api.post('/v1/auth/patient-register-step2', payload);

        if (res && res.token) {
            storeAuthData({
                token: res.token,
                user: res.user,
                clinic_id: (cId && isPositiveInteger(cId)) ? cId : null,
                guard: 'patient',
            });
        }

        return res;
    },

    /**
     * Verify OTP alias
     * POST /api/v1/auth/patient-verify-otp
     */
    async verifyOtp(params) {
        return await this.registerStep2(params);
    },

    /**
     * Resend OTP
     * POST /api/v1/auth/resend-otp (registration only)
     * NOTE: Backend rejects purpose !== 'registration' with 422!
     * If purpose is 'password_reset', we automatically route to forgotPassword
     * to keep the OTP account-bound.
     */
    async resendOtp({ phone, purpose = 'registration', clinic_id = null }) {
        const normPhone = normalizePhone(phone);
        const cId = clinic_id || getClinicId();

        // CRITICAL CONTRACT RULE: If resending for password reset, use forgotPassword!
        if (purpose === 'password_reset' || purpose === 'reset_password') {
            return await this.forgotPassword({ phone: normPhone, clinic_id: cId });
        }

        const payload = {
            phone: normPhone,
            purpose: 'registration',
        };
        if (cId && isPositiveInteger(cId)) {
            payload.clinic_id = parseInt(cId, 10);
        }

        return await api.post('/v1/auth/resend-otp', payload);
    },

    /**
     * Request Password Reset OTP
     * POST /api/v1/auth/forgot-password
     */
    async forgotPassword({ phone, clinic_id = null }) {
        const normPhone = normalizePhone(phone);
        if (normPhone && !isValidEgyptianPhone(normPhone)) {
            throw createPhoneInvalidError();
        }

        const cId = clinic_id || getClinicId();
        const payload = {
            phone: normPhone,
        };
        if (cId && isPositiveInteger(cId)) {
            payload.clinic_id = parseInt(cId, 10);
        }

        return await api.post('/v1/auth/forgot-password', payload);
    },

    /**
     * Verify Password Reset OTP
     * POST /api/v1/auth/verify-reset-otp
     */
    async verifyResetOtp({ phone, otp_code, clinic_id = null }) {
        const normPhone = normalizePhone(phone);
        if (!isValidEgyptianPhone(normPhone)) {
            throw createPhoneInvalidError();
        }

        const cId = clinic_id || getClinicId();
        const payload = {
            phone: normPhone,
            otp_code: String(otp_code).trim(),
        };
        if (cId && isPositiveInteger(cId)) {
            payload.clinic_id = parseInt(cId, 10);
        }

        return await api.post('/v1/auth/verify-reset-otp', payload);
    },

    /**
     * Reset Password using OTP or Reset Token
     * POST /api/v1/auth/reset-password
     */
    async resetPassword({ phone, otp_code = null, reset_token = null, password, password_confirmation, clinic_id = null }) {
        const normPhone = normalizePhone(phone);
        if (!isValidEgyptianPhone(normPhone)) {
            throw createPhoneInvalidError();
        }

        const cId = clinic_id || getClinicId();
        const payload = {
            phone: normPhone,
            password,
            password_confirmation: password_confirmation || password,
        };
        if (cId && isPositiveInteger(cId)) {
            payload.clinic_id = parseInt(cId, 10);
        }

        if (otp_code) {
            payload.otp_code = String(otp_code).trim();
        }
        if (reset_token) {
            payload.reset_token = String(reset_token).trim();
        }

        return await api.post('/v1/auth/reset-password', payload);
    },

    /**
     * Change password for authenticated user (including mandatory first-login change)
     * POST /api/v1/auth/change-password
     */
    async changePassword({ current_password, password, password_confirmation }) {
        const res = await api.post('/v1/auth/change-password', {
            current_password,
            password,
            password_confirmation: password_confirmation || password,
        });

        const resolvedClinicId = res?.clinic_id || res?.user?.clinic_id || getClinicId();
        if (res && res.token) {
            storeAuthData({
                token: res.token,
                user: res.user,
                clinic_id: resolvedClinicId,
                guard: res.guard || 'staff',
            });
        }

        return res;
    },

    /**
     * Complete patient profile
     * POST /api/v1/auth/patient-complete-profile
     */
    async completePatientProfile(profileData) {
        const res = await api.post('/v1/auth/patient-complete-profile', profileData);
        if (res && res.user) {
            setAuthUser(res.user);
        }
        return res;
    },

    /**
     * Resolve workspace QR token or short code
     * POST /api/v1/workspace/resolve
     */
    async resolveWorkspace(params) {
        return await workspaceService.resolveWorkspace(params);
    },

    /**
     * Get all workspace clinics for authenticated patient
     * GET /api/v1/workspace/my-clinics
     */
    async getMyClinics() {
        return await workspaceService.getMyClinics();
    },

    /**
     * Get current patient workspace
     * GET /api/v1/workspace/current
     */
    async getCurrentClinic(clinicId = null) {
        return await workspaceService.getCurrentClinic(clinicId);
    },

    /**
     * Switch active clinic
     * POST /api/v1/workspace/switch
     */
    async switchClinic(clinicId) {
        return await workspaceService.switchClinic(clinicId);
    },

    /**
     * Join Workspace Clinic
     * POST /api/v1/auth/workspace/join
     */
    async joinWorkspace(params) {
        return await workspaceService.joinWorkspace(params);
    },

    /**
     * Update user preferences (locale, theme_mode) on the server.
     * POST /api/v1/auth/user-preferences
     */
    async updateUserPreferences({ locale, theme_mode }) {
        try {
            if (isAuthenticated()) {
                return await api.post('/v1/auth/user-preferences', {
                    locale,
                    theme_mode,
                });
            }
        } catch (e) {
            console.warn('[apiService] updateUserPreferences failed:', e.message);
        }
        return null;
    },

    /**
     * Logout and destroy session
     * POST /api/v1/auth/logout
     */
    async logout(deviceToken = null) {
        try {
            if (isAuthenticated()) {
                await api.post('/v1/auth/logout', deviceToken ? { device_token: deviceToken } : {});
            }
        } catch (e) {
            console.warn('[apiService] Logout API request failed:', e.message);
        } finally {
            clearAuthData();
        }
    }
};

// ------------------------------------------------------------------------------
// 🏢 Workspace Management API Service
// ------------------------------------------------------------------------------

export const workspaceService = {
    /**
     * Resolve workspace QR token or short code (Public/Pre-auth preview)
     * POST /api/v1/workspace/resolve
     * @param {Object} params
     * @param {string} [params.token]
     * @param {string} [params.short_code]
     * @param {string} [params.code]
     */
    async resolveWorkspace({ token = null, short_code = null, code = null } = {}) {
        const normalizeShortCode = (val) => {
            if (val === null || val === undefined) return null;
            const str = String(val).trim();
            return /^[A-Za-z0-9#\-_ ]+$/.test(str) ? str.toUpperCase() : str;
        };

        const normalizedShortCode = normalizeShortCode(short_code);
        const normalizedCode = normalizeShortCode(code);

        if (!token && !normalizedShortCode && !normalizedCode) {
            const err = new Error(t('api.errors.qr_or_code_required', 'يرجى إدخال كود العيادة أو مسح رمز الـ QR.'));
            err.status = 422;
            throw err;
        }

        if (token) {
            const tokenStr = String(token).trim();
            if (tokenStr.length > 64 || !/^[A-Za-z0-9]+$/.test(tokenStr)) {
                const err = new Error(t('api.errors.qr_invalid', 'رمز الـ QR غير صالح.'));
                err.status = 422;
                throw err;
            }
        }

        const candidateCode = normalizedShortCode || normalizedCode;
        if (candidateCode) {
            if (candidateCode.length > 50 || !/^[\p{L}\p{N}\s#\-]+$/u.test(candidateCode)) {
                const err = new Error(t('api.errors.short_code_invalid', 'كود العيادة القصير يجب أن يحتوي فقط على حروف، أرقام، مسافات، أو علامات - و #.'));
                err.status = 422;
                throw err;
            }
        }

        return await api.post('/v1/workspace/resolve', {
            token: token ? String(token).trim() : null,
            short_code: normalizedShortCode,
            code: normalizedCode,
        });
    },

    /**
     * Get all workspace clinics for the authenticated patient
     * GET /api/v1/workspace/my-clinics
     * @returns {Promise<Array>} List of patient clinics
     */
    async getMyClinics() {
        if (!isAuthenticated()) {
            const err = new Error(t('api.errors.auth_required_clinics', 'يجب تسجيل الدخول أولاً للوصول لعياداتك.'));
            err.status = 401;
            err.code = 'UNAUTHORIZED';
            throw err;
        }

        const res = await api.get('/v1/workspace/my-clinics');
        return res?.data || res?.clinics || [];
    },

    /**
     * Get current patient workspace details (active clinic & doctor)
     * GET /api/v1/workspace/current
     * @param {string|number|null} [clinicId]
     */
    async getCurrentClinic(clinicId = null) {
        if (!isAuthenticated()) {
            const err = new Error(t('api.errors.auth_required_current_clinic', 'يجب تسجيل الدخول أولاً لعرض العيادة الحالية.'));
            err.status = 401;
            err.code = 'UNAUTHORIZED';
            throw err;
        }

        if (clinicId !== null && clinicId !== undefined) {
            if (!isPositiveInteger(clinicId)) {
                const err = new Error(t('api.errors.clinic_id_invalid', 'معرف العيادة غير صالح، يجب أن يكون رقماً صحيحاً موجباً.'));
                err.status = 422;
                throw err;
            }
        }

        const targetClinicId = (clinicId !== null && clinicId !== undefined) ? clinicId : getClinicId();
        if (targetClinicId && !isPositiveInteger(targetClinicId)) {
            const err = new Error(t('api.errors.clinic_id_invalid', 'معرف العيادة غير صالح، يجب أن يكون رقماً صحيحاً موجباً.'));
            err.status = 422;
            throw err;
        }

        const endpoint = targetClinicId
            ? `/v1/workspace/current?clinic_id=${encodeURIComponent(targetClinicId)}`
            : '/v1/workspace/current';

        return await api.get(endpoint, targetClinicId ? {
            headers: { 'X-Clinic-ID': String(targetClinicId) }
        } : {});
    },

    /**
     * Switch active clinic context for the authenticated patient
     * POST /api/v1/workspace/switch
     * @param {string|number} clinicId
     */
    async switchClinic(clinicId) {
        if (!isAuthenticated()) {
            const err = new Error(t('api.errors.auth_required_switch', 'يجب تسجيل الدخول أولاً للتبديل بين العيادات.'));
            err.status = 401;
            err.code = 'UNAUTHORIZED';
            throw err;
        }

        if (!clinicId || !isPositiveInteger(clinicId)) {
            const err = new Error(t('api.errors.select_clinic_positive_int', 'يرجى تحديد العيادة المطلوبة برقم صحيح موجب.'));
            err.status = 422;
            throw err;
        }

        const numericClinicId = parseInt(clinicId, 10);
        const res = await api.post('/v1/workspace/switch', {
            clinic_id: numericClinicId,
        });

        // ONLY persist clinic context after API success!
        if (res?.success) {
            forgetAccountOnThisPhone();
            setClinicId(numericClinicId);
            const user = getAuthUser();
            if (user && res.patient) {
                setAuthUser({
                    ...user,
                    clinic_id: numericClinicId,
                    current_patient_id: res.patient.id,
                    file_number: res.patient.file_number,
                });
            }
        }

        return res;
    },

    /**
     * Join an additional workspace clinic
     * POST /api/v1/auth/workspace/join
     * @param {Object} params
     * @param {string} [params.token]
     * @param {string} [params.short_code]
     * @param {string|number} [params.clinic_id]
     */
    async joinWorkspace({ token = null, short_code = null, clinic_id = null } = {}) {
        if (!isAuthenticated()) {
            const err = new Error(t('api.errors.auth_required_join', 'يجب تسجيل الدخول أولاً للانضمام لعيادة جديدة.'));
            err.status = 401;
            err.code = 'UNAUTHORIZED';
            throw err;
        }

        if (clinic_id !== null && clinic_id !== undefined && !isPositiveInteger(clinic_id)) {
            const err = new Error(t('api.errors.clinic_id_invalid', 'معرف العيادة غير صالح، يجب أن يكون رقماً صحيحاً موجباً.'));
            err.status = 422;
            throw err;
        }

        const normalizeShortCode = (val) => {
            if (val === null || val === undefined) return null;
            const str = String(val).trim();
            return /^[A-Za-z0-9#\-_ ]+$/.test(str) ? str.toUpperCase() : str;
        };

        const normalizedShortCode = normalizeShortCode(short_code);
        if (!token && !normalizedShortCode && !clinic_id) {
            const err = new Error(t('api.errors.scan_or_enter_code', 'يرجى مسح رمز الـ QR أو إدخال كود العيادة.'));
            err.status = 422;
            throw err;
        }

        if (token) {
            const tokenStr = String(token).trim();
            if (tokenStr.length > 64 || !/^[A-Za-z0-9]+$/.test(tokenStr)) {
                const err = new Error(t('api.errors.qr_invalid', 'رمز الـ QR غير صالح.'));
                err.status = 422;
                throw err;
            }
        }

        if (normalizedShortCode) {
            if (normalizedShortCode.length > 50 || !/^[\p{L}\p{N}\s#\-]+$/u.test(normalizedShortCode)) {
                const err = new Error(t('api.errors.short_code_invalid', 'كود العيادة القصير يجب أن يحتوي فقط على حروف، أرقام، مسافات، أو علامات - و #.'));
                err.status = 422;
                throw err;
            }
        }

        const payload = {
            token: token ? String(token).trim() : null,
            short_code: normalizedShortCode,
        };
        if (clinic_id) {
            payload.clinic_id = parseInt(clinic_id, 10);
        }

        const res = await api.post('/v1/auth/workspace/join', payload);

        if (res?.success && res.clinic?.id && isPositiveInteger(res.clinic.id)) {
            setClinicId(res.clinic.id);
        }

        return res;
    },
};

/**
 * Processes and fulfills any pending workspace join stored during guest handoff.
 * Automatically joins the clinic once authentication succeeds, then wipes the pending state.
 *
 * @returns {Promise<object|null>}
 */
export async function processPendingWorkspaceJoin() {
    let pendingRaw = null;
    try {
        if (typeof sessionStorage !== 'undefined') {
            pendingRaw = sessionStorage.getItem('myclinic_pending_workspace_join');
        }
    } catch (_) {}

    if (!pendingRaw) return null;

    let pending = null;
    try {
        pending = JSON.parse(pendingRaw);
    } catch (_) {
        if (typeof sessionStorage !== 'undefined') {
            sessionStorage.removeItem('myclinic_pending_workspace_join');
        }
        return null;
    }

    if (!pending || (!pending.token && !pending.short_code && !pending.clinic_id)) {
        if (typeof sessionStorage !== 'undefined') {
            sessionStorage.removeItem('myclinic_pending_workspace_join');
        }
        return null;
    }

    // TTL Verification: Expire pending join context after 24 hours (86,400,000 ms)
    const PENDING_JOIN_TTL_MS = 24 * 60 * 60 * 1000;
    if (pending.timestamp && (Date.now() - pending.timestamp > PENDING_JOIN_TTL_MS)) {
        if (typeof sessionStorage !== 'undefined') {
            sessionStorage.removeItem('myclinic_pending_workspace_join');
        }
        return null;
    }

    if (!isAuthenticated()) {
        return null;
    }

    // Staff Contract Guard: The joinWorkspace API (/v1/auth/workspace/join) is strictly patient-scoped (auth:patient).
    // Clinic staff members belong to auth:staff and manage clinics via formal employment assignments;
    // auto-join is intentionally bypassed for staff to avoid unauthorized or mismatched role requests.
    if (getAuthGuard() !== 'patient') {
        return null;
    }

    try {
        const res = await workspaceService.joinWorkspace({
            token: pending.token || null,
            short_code: pending.short_code || null,
            clinic_id: pending.clinic_id || null,
        });

        if (typeof sessionStorage !== 'undefined') {
            sessionStorage.removeItem('myclinic_pending_workspace_join');
        }

        return res;
    } catch (err) {
        // Clear pending context ONLY on permanent client/auth failures: 401, 403, 404, 422.
        // Retain pending context on network errors (missing status), rate limits (429), or 5xx server errors for retry.
        const status = err.status || err.response?.status;
        const isPermanentFailure = status === 401 || status === 403 || status === 404 || status === 422;

        if (isPermanentFailure) {
            if (typeof sessionStorage !== 'undefined') {
                sessionStorage.removeItem('myclinic_pending_workspace_join');
            }
        }
        return null;
    }
}

// -----------------------------------------------------------------------------
// Domain-Specific Services
// ------------------------------------------------------------------------------

/**
 * Fetches clinic branding, doctor info, and feature flags.
 * Endpoint: `GET /api/v1/clinic-app/config`
 */
export async function fetchClinicConfig(params = {}) {
    const rawClinicId = params.clinic_id !== undefined ? params.clinic_id : getClinicId();
    if (!rawClinicId && !params.slug) {
        return null;
    }

    const queryParams = {};
    if (rawClinicId) {
        if (!isPositiveInteger(rawClinicId)) {
            const err = new Error(t('api.errors.clinic_id_invalid', 'معرف العيادة (clinic_id) يجب أن يكون رقماً صحيحاً موجباً.'));
            err.response = { status: 422, data: { success: false, message: err.message, errors: { clinic_id: [err.message] } } };
            throw err;
        }
        queryParams.clinic_id = rawClinicId;
    }

    if (params.slug) {
        queryParams.slug = params.slug;
    }

    const query = new URLSearchParams(queryParams).toString();
    const endpoint = `/v1/clinic-app/config?${query}`;

    const res = await api.get(endpoint);
    if (res && res.success) {
        return res;
    }
    throw new Error(res?.message || t('api.errors.config_fetch_failed', 'فشل جلب إعدادات العيادة'));
}

/**
 * Fetches clinic configuration and immediately applies custom brand colors.
 */
export async function fetchClinicBranding(params = {}) {
    const config = await fetchClinicConfig(params);
    const clinic = config.data?.clinic || config.clinic;
    const branding = config.data?.branding || {
        primary_color: clinic?.primary_color,
        secondary_color: clinic?.secondary_color,
        accent_color: clinic?.accent_color,
    };

    if (branding && (branding.primary_color || branding.secondary_color || branding.accent_color)) {
        applyClinicColors(branding);
    }

    return { config, branding };
}

/**
 * Fetches patient dashboard data.
 */
export async function fetchPatientHomeData() {
    try {
        const res = await api.get('/v1/patient/home');
        if (res && res.success) {
            return res;
        }
    } catch (error) {
        console.warn('[apiService] Patient home endpoint unavailable; keeping the server-rendered patient data.', error);
    }

    return null;
}

/**
 * Fetches all clinic physical branches.
 */
export async function fetchBranches() {
    try {
        const res = await api.get('/v1/branches');
        if (res && res.success) {
            return res;
        }
        return { success: false, data: [] };
    } catch (e) {
        return { success: false, data: [] };
    }
}

/**
 * Fetches available booking slots for a specified calendar date and branch.
 */
export async function fetchAvailableSlots(date, branchId) {
    try {
        const query = new URLSearchParams({ date, branch_id: branchId }).toString();
        const res = await api.get(`/v1/schedules/slots?${query}`);
        if (res && res.success) {
            return res;
        }
        return { success: false, data: [] };
    } catch (e) {
        return { success: false, data: [] };
    }
}

export default api;

