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
 * 3. Smart Fallback: Safe fallback to mock data when appropriate for mockable endpoints,
 *    while live auth actions always execute real network requests.
 */

import { applyClinicColors } from './themeManager.js';
import { 
    mockClinicConfig, 
    mockPatientHomeData, 
    mockBranches, 
    mockAvailableSlots 
} from '../mocks/clinicMockData.js';

// Base URL prefix for all internal Laravel API routes
const API_BASE_URL = '/api';

// Storage keys
export const STORAGE_KEYS = {
    AUTH_TOKEN: 'myclinic_auth_token',
    AUTH_USER: 'myclinic_auth_user',
    AUTH_GUARD: 'myclinic_auth_guard',
    CLINIC_ID: 'myclinic_clinic_id',
    ACTIVE_DOCTOR: 'active_doctor_id',
    SELECTED_DOCTOR: 'myclinic_selected_doctor_id',
    SAVED_PHONE: 'myclinic_temp_phone',
};

// UI Mock Mode: Set to false to connect to live Laravel API endpoints
export const MOCK_MODE = false;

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

/**
 * Retrieves the active clinic / workspace ID from storage, URL or default.
 * @returns {string}
 */
export function getClinicId() {
    // 1. Check URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    const urlClinicId = urlParams.get('clinic_id') || urlParams.get('doctor_id');
    if (urlClinicId) {
        setClinicId(urlClinicId);
        return String(urlClinicId);
    }

    // 2. Check LocalStorage keys
    const storedClinicId = localStorage.getItem(STORAGE_KEYS.CLINIC_ID) 
        || localStorage.getItem(STORAGE_KEYS.ACTIVE_DOCTOR) 
        || localStorage.getItem(STORAGE_KEYS.SELECTED_DOCTOR);

    if (storedClinicId) {
        return String(storedClinicId);
    }

    // 3. Default fallback
    return '1';
}

/**
 * Sets the active clinic ID in LocalStorage.
 * @param {string|number} clinicId
 */
export function setClinicId(clinicId) {
    if (clinicId) {
        const idStr = String(clinicId);
        localStorage.setItem(STORAGE_KEYS.CLINIC_ID, idStr);
        localStorage.setItem(STORAGE_KEYS.ACTIVE_DOCTOR, idStr);
        localStorage.setItem(STORAGE_KEYS.SELECTED_DOCTOR, idStr);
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
 * Persists all auth session data at once.
 * @param {Object} payload
 * @param {string} payload.token
 * @param {Object} [payload.user]
 * @param {string|number} [payload.clinic_id]
 * @param {string} [payload.guard]
 */
export function storeAuthData({ token, user, clinic_id, guard = 'patient' } = {}) {
    if (token) setAuthToken(token);
    if (user) setAuthUser(user);
    if (clinic_id) setClinicId(clinic_id);
    if (guard) localStorage.setItem(STORAGE_KEYS.AUTH_GUARD, guard);
}

/**
 * Clears all auth session data (logout).
 */
export function clearAuthData() {
    localStorage.removeItem(STORAGE_KEYS.AUTH_TOKEN);
    localStorage.removeItem(STORAGE_KEYS.AUTH_USER);
    localStorage.removeItem(STORAGE_KEYS.AUTH_GUARD);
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
    const url = endpoint.startsWith('http') ? endpoint : `${API_BASE_URL}${endpoint}`;
    
    // 2. Prepare default HTTP headers
    const headers = {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        ...options.headers,
    };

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

    // 5. Inject Active Clinic ID header
    const currentClinicId = getClinicId();
    if (currentClinicId && !headers['X-Clinic-ID']) {
        headers['X-Clinic-ID'] = currentClinicId;
    }

    try {
        const response = await fetch(url, {
            ...options,
            headers,
        });

        const data = await response.json().catch(() => null);

        if (!response.ok) {
            const errorMsg = data?.message 
                || (data?.errors ? Object.values(data.errors).flat().join(', ') : null)
                || `HTTP Error ${response.status}`;
            
            const error = new Error(errorMsg);
            error.status = response.status;
            error.errors = data?.errors || null;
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
    /**
     * Step 1: Check phone number to identify if staff or existing patient
     * POST /api/v1/auth/check-phone
     */
    async checkPhone(phone, clinicId = null) {
        const cId = clinicId || getClinicId();
        return await api.post('/v1/auth/check-phone', {
            phone: String(phone).trim(),
            clinic_id: parseInt(cId, 10),
        });
    },

    /**
     * Patient Login with password
     * POST /api/v1/auth/patient-login
     */
    async patientLogin({ phone, password, clinic_id = null, remember_me = true, device_token = null, platform = 'android' }) {
        const cId = clinic_id || getClinicId();
        const res = await api.post('/v1/auth/patient-login', {
            phone: String(phone).trim(),
            password,
            clinic_id: parseInt(cId, 10),
            remember_me,
            device_token,
            platform,
        });

        if (res && res.data && res.data.token) {
            storeAuthData({
                token: res.data.token,
                user: res.data.user,
                clinic_id: cId,
                guard: 'patient',
            });
        }

        return res;
    },

    /**
     * Staff Login with password
     * POST /api/v1/auth/staff-login
     */
    async staffLogin({ phone, password, clinic_id = null, remember_me = true, device_token = null, platform = 'android' }) {
        const cId = clinic_id || getClinicId();
        const res = await api.post('/v1/auth/staff-login', {
            phone: String(phone).trim(),
            password,
            clinic_id: parseInt(cId, 10),
            remember_me,
            device_token,
            platform,
        });

        if (res && res.data && res.data.token) {
            storeAuthData({
                token: res.data.token,
                user: res.data.user,
                clinic_id: cId,
                guard: 'staff',
            });
        }

        return res;
    },

    /**
     * Register Step 1: Submit patient info & trigger OTP dispatch
     * POST /api/v1/auth/patient-register-step1
     */
    async registerStep1({ phone, name, email = null, password, password_confirmation, age = null, gender = null, terms_accepted = true, clinic_id = null }) {
        const cId = clinic_id || getClinicId();
        return await api.post('/v1/auth/patient-register-step1', {
            phone: String(phone).trim(),
            name: String(name).trim(),
            email: email ? String(email).trim() : null,
            password,
            password_confirmation: password_confirmation || password,
            age: age ? parseInt(age, 10) : null,
            gender: gender || null,
            terms_accepted: Boolean(terms_accepted),
            clinic_id: parseInt(cId, 10),
        });
    },

    /**
     * Register Step 2 / Verify OTP: Finalize patient registration and auto-login
     * POST /api/v1/auth/patient-register-step2
     */
    async registerStep2({ phone, otp_code, device_token = null, platform = 'android', remember_me = true, clinic_id = null }) {
        const cId = clinic_id || getClinicId();
        const res = await api.post('/v1/auth/patient-register-step2', {
            phone: String(phone).trim(),
            otp_code: String(otp_code).trim(),
            device_token,
            platform,
            remember_me,
            clinic_id: parseInt(cId, 10),
        });

        if (res && res.data && res.data.token) {
            storeAuthData({
                token: res.data.token,
                user: res.data.user,
                clinic_id: cId,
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
     * POST /api/v1/auth/resend-otp
     */
    async resendOtp({ phone, purpose = 'registration', clinic_id = null }) {
        const cId = clinic_id || getClinicId();
        return await api.post('/v1/auth/resend-otp', {
            phone: String(phone).trim(),
            purpose,
            clinic_id: parseInt(cId, 10),
        });
    },

    /**
     * Request Password Reset OTP
     * POST /api/v1/auth/forgot-password
     */
    async forgotPassword({ phone, clinic_id = null }) {
        const cId = clinic_id || getClinicId();
        return await api.post('/v1/auth/forgot-password', {
            phone: String(phone).trim(),
            clinic_id: parseInt(cId, 10),
        });
    },

    /**
     * Reset Password using OTP
     * POST /api/v1/auth/reset-password
     */
    async resetPassword({ phone, otp_code, password, password_confirmation, clinic_id = null }) {
        const cId = clinic_id || getClinicId();
        return await api.post('/v1/auth/reset-password', {
            phone: String(phone).trim(),
            otp_code: String(otp_code).trim(),
            password,
            password_confirmation: password_confirmation || password,
            clinic_id: parseInt(cId, 10),
        });
    },

    /**
     * Complete patient profile
     * POST /api/v1/auth/patient-complete-profile
     */
    async completePatientProfile({ name, email = null }) {
        return await api.post('/v1/auth/patient-complete-profile', {
            name: String(name).trim(),
            email: email ? String(email).trim() : null,
        });
    },

    /**
     * Resolve workspace QR token or short code
     * POST /api/v1/workspace/resolve
     */
    async resolveWorkspace({ token = null, short_code = null }) {
        return await api.post('/v1/workspace/resolve', {
            token,
            short_code,
        });
    },

    /**
     * Join Workspace Clinic
     * POST /api/v1/auth/workspace/join
     */
    async joinWorkspace({ token = null, short_code = null }) {
        return await api.post('/v1/auth/workspace/join', {
            token,
            short_code,
        });
    },

    /**
     * Logout and destroy session
     * POST /api/v1/auth/logout
     */
    async logout() {
        try {
            if (isAuthenticated()) {
                await api.post('/v1/auth/logout');
            }
        } catch (e) {
            console.warn('[apiService] Logout API request failed:', e.message);
        } finally {
            clearAuthData();
        }
    }
};

// ------------------------------------------------------------------------------
// Domain-Specific Services with Automatic Mock Fallbacks
// ------------------------------------------------------------------------------

/**
 * Fetches clinic branding, doctor info, and feature flags.
 * Endpoint: `GET /api/v1/clinic-app/config`
 */
export async function fetchClinicConfig(params = {}) {
    const clinicId = params.clinic_id || getClinicId();
    const query = new URLSearchParams({ clinic_id: clinicId, ...params }).toString();
    const endpoint = `/v1/clinic-app/config?${query}`;
    
    try {
        const res = await api.get(endpoint);
        if (res && res.success) {
            return res;
        }
        throw new Error('Invalid clinic config response');
    } catch (e) {
        console.info('[apiService] Using mock clinic config fallback:', e.message);
        return mockClinicConfig;
    }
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
        throw new Error('Patient home endpoint offline');
    } catch (e) {
        return mockPatientHomeData;
    }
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
        throw new Error('Branches endpoint offline');
    } catch (e) {
        return mockBranches;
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
        throw new Error('Slots endpoint offline');
    } catch (e) {
        return mockAvailableSlots;
    }
}

export default api;

