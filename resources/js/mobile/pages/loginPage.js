/**
 * 🔐 Login Screen Page Controller
 * Handles password visibility toggling, input validation, theme management, and API-based login submission.
 */

import {initSimulatorClock} from '../services/simulatorClock.js';
import {initTheme, toggleThemeMode} from '../services/themeManager.js';
import {showToast} from '../services/toastManager.js';
import {t} from '../services/i18n.js';
import {authService, getClinicId, setClinicId, normalizePhone, isValidEgyptianPhone, STORAGE_KEYS, processPendingWorkspaceJoin, clearAuthData} from '../services/apiService.js';
import {setFieldError, clearFieldError, clearAllErrors, applyBackendErrors} from '../services/formValidation.js';

class LoginPage {
    constructor() {
        this.isPasswordVisible = false;
        this.isSubmitting = false;
    }

    init() {
        // Clear stale auth token so login session starts clean
        clearAuthData({ keepClinic: true });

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

                    // Step 1: Check phone to identify account type (staff or patient)
                    const checkRes = await authService.checkPhone(normPhone, clinicId || undefined);
                    const detectedUserType = checkRes?.data?.user_type || checkRes?.user_type || 'patient';
                    const requiresRegister = checkRes?.data?.requires_register || checkRes?.requires_register;
                    const resolvedClinicId = checkRes?.clinic_id || checkRes?.data?.clinic_id || clinicId;
                    if (resolvedClinicId) {
                        setClinicId(resolvedClinicId);
                        clinicId = resolvedClinicId;
                    }

                    if (requiresRegister) {
                        setFieldError(
                            phoneInput,
                            t('login.phone_not_registered', 'رقم الهاتف غير مسجل لدينا. يرجى التأكد من صحة الرقم أو الضغط على "أنشئ حسابك الآن" بالأسفل.')
                        );
                        phoneInput.focus();
                        return;
                    }

                    // Step 2: Try the patient and staff contracts without exposing account type.
                    let loginRes;
                    let userType = "patient";
                    try {
                        loginRes = await authService.patientLogin({
                            phone: normPhone,
                            password,
                            clinic_id: clinicId || undefined,
                            remember_me: rememberMe,
                        });

                        try {
                            await processPendingWorkspaceJoin();
                        } catch (_) {}
                    } catch (patientError) {
                        if (![401, 404].includes(patientError?.status)) throw patientError;

                        loginRes = await authService.staffLogin({
                            phone: normPhone,
                            password,
                            clinic_id: clinicId || undefined,
                            remember_me: rememberMe,
                        });
                        userType = "staff";
                    }

                    const activeClinicId = loginRes?.clinic_id || loginRes?.user?.clinic_id || null;
                    if (activeClinicId) {
                        setClinicId(activeClinicId);
                    }

                    if (activeClinicId) {
                        await authService.establishBrowserSession(loginRes?.token, activeClinicId, userType);
                    }

                    showToast({
                        message: loginRes?.message || t('login.success', 'تم تسجيل الدخول بنجاح! مرحباً بك 🩺'),
                        type: 'success'
                    });

                    setTimeout(() => {
                        const urlParams = new URLSearchParams(window.location.search);
                        const rawReturnTo = urlParams.get('return_to');
                        let safeRedirectUrl = null;

                        if (rawReturnTo) {
                            try {
                                const parsedUrl = new URL(rawReturnTo, window.location.origin);
                                // Strict security check: must be same origin and start with /mobile/
                                if (parsedUrl.origin === window.location.origin && parsedUrl.pathname.startsWith('/mobile/')) {
                                    safeRedirectUrl = parsedUrl.pathname + parsedUrl.search;
                                }
                            } catch (_) {}
                        }

                        if (safeRedirectUrl && userType !== 'staff') {
                            window.location.href = safeRedirectUrl;
                            return;
                        }

                        if (userType === 'staff') {
                            if (safeRedirectUrl && safeRedirectUrl.startsWith('/mobile/doctor-admin')) {
                                window.location.href = safeRedirectUrl;
                                return;
                            }
                            window.location.href = activeClinicId ? `/mobile/doctor-admin/dashboard?clinic_id=${activeClinicId}` : '/mobile/doctor-admin/dashboard';
                        } else {
                            if (activeClinicId) {
                                window.location.href = `/mobile/active-doctor?clinic_id=${activeClinicId}`;
                            } else {
                                window.location.href = '/mobile/workspaces';
                            }
                        }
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

