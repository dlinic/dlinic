/**
 * 🔐 Login Screen Page Controller
 * Handles password visibility toggling, input validation, theme management, and API-based login submission.
 */

import {initSimulatorClock} from '../services/simulatorClock.js';
import {initTheme, toggleThemeMode} from '../services/themeManager.js';
import {showToast} from '../services/toastManager.js';
import {t} from '../services/i18n.js';
import {authService, getAuthToken, getClinicId, setClinicId, normalizePhone, isValidEgyptianPhone, STORAGE_KEYS, processPendingWorkspaceJoin, clearAuthData} from '../services/apiService.js';
import {setFieldError, clearFieldError, clearAllErrors, applyBackendErrors} from '../services/formValidation.js';
import {registerDeviceTokenWithBackend, initPushNotifications, hasNativePushBridge} from '../services/notificationManager.js';

class LoginPage {
    constructor() {
        this.isPasswordVisible = false;
        this.isSubmitting = false;
    }

    async restoreSessionOrReset(token, clinicId) {
        const guard = localStorage.getItem(STORAGE_KEYS.AUTH_GUARD) === 'staff' ? 'staff' : 'patient';
        try {
            await authService.establishBrowserSession(token, clinicId, guard);
        } catch (error) {
            // Only a token the server rejects (401) is dropped. A clinic mismatch, an
            // expired CSRF token or a network error must not sign the user out of the app.
            if (error?.status === 401) {
                clearAuthData({ keepClinic: true });
            }
            document.getElementById('login-restoring')?.classList.add('hidden');
            return;
        }
        if (!this.isSubmitting) {
            window.location.replace(this.destinationAfterLogin(guard, clinicId));
        }
    }

    /** Where to go after login: a same-origin /mobile/ return_to, else the user's home screen. */
    destinationAfterLogin(userType, clinicId) {
        let safeRedirectUrl = null;
        const rawReturnTo = new URLSearchParams(window.location.search).get('return_to');
        if (rawReturnTo) {
            try {
                const parsedUrl = new URL(rawReturnTo, window.location.origin);
                // Strict security check: must be same origin and start with /mobile/
                if (parsedUrl.origin === window.location.origin && parsedUrl.pathname.startsWith('/mobile/')) {
                    safeRedirectUrl = parsedUrl.pathname + parsedUrl.search;
                }
            } catch (_) {}
        }

        if (userType === 'staff') {
            if (safeRedirectUrl && safeRedirectUrl.startsWith('/mobile/doctor-admin')) {
                return safeRedirectUrl;
            }
            return clinicId ? `/mobile/doctor-admin/dashboard?clinic_id=${clinicId}` : '/mobile/doctor-admin/dashboard';
        }

        if (safeRedirectUrl) {
            return safeRedirectUrl;
        }
        return clinicId ? `/mobile/active-doctor?clinic_id=${clinicId}` : '/mobile/workspaces';
    }

    init() {
        // The server session can end (idle timeout, deploy) while the stored token is
        // still valid. Rebuild the session from it instead of logging the user out;
        // only a token the server rejects is cleared.
        const storedToken = getAuthToken();
        const storedClinicId = getClinicId();
        if (storedToken && storedClinicId) {
            this.restoreSessionOrReset(storedToken, storedClinicId);
        } else {
            document.getElementById('login-restoring')?.classList.add('hidden');
            clearAuthData({ keepClinic: true });
        }

        // 1. Initialize Simulator Clock & Theme
        initSimulatorClock();
        initTheme();
        this.setupThemeToggle();

        // 2. Setup Password Visibility Toggle
        this.setupPasswordToggle();

        // 3. Pre-fill phone if available from previous steps
        this.prefillSavedPhone();

        // 4. Setup Form Submission & Validation with live API
        this.setupLoginForm();
    }

    setupThemeToggle() {
        const themeBtn = document.getElementById('theme-toggle-btn');
        const themeIcon = document.getElementById('theme-icon');

        const updateIcon = () => {
            const isDark = document.documentElement.classList.contains('dark');
            if (themeIcon) {
                themeIcon.textContent = isDark ? 'light_mode' : 'dark_mode';
            }
        };

        updateIcon();

        if (themeBtn) {
            themeBtn.addEventListener('click', () => {
                toggleThemeMode();
                updateIcon();
            });
        }
    }

    setupPasswordToggle() {
        const toggleBtn = document.getElementById('toggle-password-btn')
            || document.getElementById('toggle-password-visibility-btn');
        const passwordInput = document.getElementById('login-password-input');
        const visibilityIcon = document.getElementById('password-visibility-icon')
            || document.getElementById('password-icon');

        if (toggleBtn && passwordInput && visibilityIcon) {
            toggleBtn.addEventListener('click', () => {
                this.isPasswordVisible = !this.isPasswordVisible;
                passwordInput.type = this.isPasswordVisible ? 'text' : 'password';
                visibilityIcon.textContent = this.isPasswordVisible ? 'visibility_off' : 'visibility';
            });
        }
    }

    prefillSavedPhone() {
        const phoneInput = document.getElementById('login-phone-input');
        const urlParams = new URLSearchParams(window.location.search);
        const urlPhone = urlParams.get('phone');
        const savedPhone = urlPhone || sessionStorage.getItem(STORAGE_KEYS.SAVED_PHONE);

        if (phoneInput && savedPhone) {
            phoneInput.value = savedPhone;
        }
    }

    setupLoginForm() {
        const form = document.getElementById('login-form');
        const phoneInput = document.getElementById('login-phone-input');
        const passwordInput = document.getElementById('login-password-input');
        const rememberCheckbox = document.querySelector('input[name="remember"]');
        const role = form.dataset.role || document.querySelector('[data-role]')?.dataset.role || new URLSearchParams(window.location.search).get('role') || 'patient';
        const submitBtn = document.getElementById('login-submit-btn');
        const submitText = document.getElementById('login-submit-text');
        const submitIcon = document.getElementById('login-submit-icon');

        if (form && phoneInput && passwordInput && submitBtn) {
            if (form.dataset.loginBound === 'true') {
                return;
            }
            form.dataset.loginBound = 'true';

            const handleSubmit = async (e) => {
                if (e) e.preventDefault();

                if (this.isSubmitting || form.dataset.isSubmitting === 'true') return;
                this.isSubmitting = true;
                form.dataset.isSubmitting = 'true';

                const rawPhone = phoneInput.value.trim();
                const normPhone = normalizePhone(rawPhone);
                const password = passwordInput.value;
                const rememberMe = rememberCheckbox ? rememberCheckbox.checked : true;

                clearAllErrors(form);

                let hasClientError = false;
                if (!rawPhone) {
                    setFieldError(phoneInput, t('login.validation.phone_required', 'يرجى إدخال رقم الهاتف المحمول.'));
                    phoneInput.focus();
                    hasClientError = true;
                } else if (normPhone.length !== 11 || !isValidEgyptianPhone(normPhone)) {
                    setFieldError(phoneInput, t('login.validation.phone_invalid', 'رقم الهاتف غير صالح. يجب أن يتكون من 11 رقماً ويبدأ بـ 01 (010، 011، 012، 015).'));
                    phoneInput.focus();
                    hasClientError = true;
                }

                if (!password) {
                    setFieldError(passwordInput, t('login.validation.password_required', 'يرجى إدخال كلمة المرور.'));
                    if (!hasClientError) passwordInput.focus();
                    hasClientError = true;
                }

                if (hasClientError) {
                    this.isSubmitting = false;
                    delete form.dataset.isSubmitting;
                    return;
                }

                // 1. Resolve Active Clinic ID context
                let clinicId = null;
                const urlParams = new URLSearchParams(window.location.search);
                if (urlParams.has('clinic_id')) {
                    clinicId = urlParams.get('clinic_id');
                } else if (window.__appMode === 'white_label') {
                    const metaClinic = document.querySelector('meta[name="clinic-id"]');
                    if (metaClinic && metaClinic.content) {
                        clinicId = metaClinic.content;
                    }
                }

                // Loading State
                this.isSubmitting = true;
                submitBtn.disabled = true;
                if (submitText) submitText.textContent = t('login.logging_in', 'جاري التحقق من بيانات الدخول...');
                if (submitIcon) {
                    submitIcon.textContent = 'progress_activity';
                    submitIcon.classList.remove('!hidden', 'hidden');
                    submitIcon.style.display = 'inline-block';
                    submitIcon.classList.add('animate-spin');
                }

                try {
                    sessionStorage.setItem(STORAGE_KEYS.SAVED_PHONE, normPhone);

                    // Retrieve cached FCM token if present from previous sessions or Native bridge
                    const cachedFcmToken = localStorage.getItem('myclinic_device_token')
                        || (typeof window.AndroidBridge !== 'undefined' && typeof window.AndroidBridge.getFcmToken === 'function' ? window.AndroidBridge.getFcmToken() : null);

                    // The visible role is a hard boundary: one form calls one contract.
                    let loginRes;
                    let userType = role === 'doctor' ? 'staff' : 'patient';
                    if (role === 'doctor') {
                        loginRes = await authService.staffLogin({
                            phone: normPhone,
                            password,
                            clinic_id: clinicId || undefined,
                            remember_me: rememberMe,
                            device_token: cachedFcmToken || undefined,
                            platform: 'android',
                        });
                    } else {
                        loginRes = await authService.patientLogin({
                            phone: normPhone,
                            password,
                            clinic_id: clinicId || undefined,
                            remember_me: rememberMe,
                            device_token: cachedFcmToken || undefined,
                            platform: 'android',
                        });
                        try { await processPendingWorkspaceJoin(); } catch (_) {}
                    }

                    const activeClinicId = loginRes?.clinic_id || loginRes?.user?.clinic_id || null;
                    if (activeClinicId) {
                        setClinicId(activeClinicId);
                    }

                    if (userType === 'staff' && loginRes?.must_change_password) {
                        sessionStorage.setItem('myclinic_force_password_change', '1');
                        showToast({
                            message: loginRes?.message || t('force_change_password.security_notice', 'يرجى تغيير كلمة المرور المؤقتة قبل المتابعة.'),
                            type: 'info'
                        });

                        setTimeout(() => {
                            const targetUrl = activeClinicId
                                ? `/mobile/force-change-password?clinic_id=${activeClinicId}`
                                : '/mobile/force-change-password';
                            window.location.href = targetUrl;
                        }, 500);
                        return;
                    }

                    if (activeClinicId) {
                        await authService.establishBrowserSession(loginRes?.token, activeClinicId, userType);
                    }

                    // Automatically sync device token or initialize push notifications in background
                    try {
                        if (hasNativePushBridge()) {
                            // Don't hold the redirect for the permission prompt.
                            initPushNotifications().catch(() => {});
                        } else if (cachedFcmToken) {
                            await registerDeviceTokenWithBackend(cachedFcmToken, 'android');
                        } else if (typeof initPushNotifications === 'function') {
                            initPushNotifications().catch(() => {});
                        }
                    } catch (_) {}

                    showToast({
                        message: loginRes?.message || t('login.success', 'تم تسجيل الدخول بنجاح! مرحباً بك'),
                        type: 'success'
                    });

                    setTimeout(() => {
                        window.location.href = this.destinationAfterLogin(userType, activeClinicId);
                    }, 600);

                } catch (error) {
                    console.error('[LoginPage] Login error:', error);
                    let errMessage = error.message;

                    if (error.status === 422 && error.errors) {
                        applyBackendErrors(form, error.errors, {
                            phone: phoneInput,
                            password: passwordInput,
                        });
                        const firstErr = Object.values(error.errors).flat()[0];
                        if (firstErr) {
                            showToast({
                                message: firstErr,
                                type: 'error'
                            });
                        }
                        errMessage = null;
                    } else if (error.status === 401 || error.errorCode === 'INVALID_CREDENTIALS') {
                        const msg = error.message || t('login.error_401', 'بيانات الدخول غير صحيحة، يرجى التأكد من كلمة المرور.');
                        setFieldError(passwordInput, msg);
                        passwordInput.focus();
                        showToast({
                            message: msg,
                            type: 'error'
                        });
                        errMessage = null;
                    } else if (error.status === 403) {
                        errMessage = t('login.error_403', 'عذراً، هذا الحساب غير مصرح له أو معطل حالياً من قِبل الإدارة.');
                    } else if (error.status === 429 && error.data?.error_code === 'LOGIN_LOCKED' && error.message) {
                        // Locked after 5 wrong passwords: the server says how many minutes are left.
                        errMessage = error.message;
                    } else if (error.status === 429) {
                        errMessage = t('login.error_429', 'تجاوزت الحد المسموح لمحاولات تسجيل الدخول. يرجى الانتظار دقيقة والمحاولة لاحقاً.');
                    }

                    if (errMessage) {
                        showToast({
                            message: errMessage || t('login.error', 'فشل تسجيل الدخول، يرجى التأكد من صحة البيانات.'),
                            type: 'error'
                        });
                    }
                } finally {
                    this.isSubmitting = false;
                    delete form.dataset.isSubmitting;
                    submitBtn.disabled = false;
                    if (submitText) submitText.textContent = t('login.submit_btn', 'تسجيل الدخول');
                    if (submitIcon) {
                        submitIcon.textContent = '';
                        submitIcon.classList.remove('animate-spin');
                        submitIcon.classList.add('!hidden', 'hidden');
                        submitIcon.style.display = 'none';
                    }
                }
            };

            form.addEventListener('submit', handleSubmit);
            submitBtn.addEventListener('click', (e) => {
                if (form.dataset.isSubmitting === 'true') {
                    e.preventDefault();
                    return;
                }
                e.preventDefault();
                handleSubmit(e);
            });
        }
    }
}

export function initLoginPage() {
    const form = document.getElementById('login-form');
    if (!form || form.dataset.loginInitialized === 'true') {
        return;
    }
    form.dataset.loginInitialized = 'true';

    const page = new LoginPage();
    page.init();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLoginPage);
} else {
    initLoginPage();
}

document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/login')) {
        initLoginPage();
    }
});

