/**
 * 🔐 Login Screen Page Controller
 * Handles password visibility toggling, input validation, theme management, and API-based login submission.
 */

import {initSimulatorClock} from '../services/simulatorClock.js';
import {initTheme, toggleThemeMode} from '../services/themeManager.js';
import {showToast} from '../services/toastManager.js';
import {t} from '../services/i18n.js';
import {authService, getClinicId, setClinicId, normalizePhone, isValidEgyptianPhone, STORAGE_KEYS, processPendingWorkspaceJoin} from '../services/apiService.js';
import {setFieldError, clearFieldError, clearAllErrors, applyBackendErrors} from '../services/formValidation.js';

class LoginPage {
    constructor() {
        this.isPasswordVisible = false;
        this.isSubmitting = false;
    }

    init() {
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
                } else if (!isValidEgyptianPhone(normPhone)) {
                    setFieldError(phoneInput, t('login.validation.phone_invalid', 'يرجى إدخال رقم هاتف صحيح مكون من 11 رقماً ويبدأ بـ 01.'));
                    phoneInput.focus();
                    hasClientError = true;
                }

                if (!password) {
                    setFieldError(passwordInput, t('login.validation.password_required', 'يرجى إدخال كلمة المرور.'));
                    if (!hasClientError) passwordInput.focus();
                    hasClientError = true;
                }

                if (hasClientError) {
                    return;
                }

                // 1. Resolve Active Clinic ID context
                let clinicId = getClinicId();
                if (!clinicId) {
                    const metaClinic = document.querySelector('meta[name="clinic-id"]');
                    if (metaClinic && metaClinic.content) {
                        clinicId = metaClinic.content;
                        setClinicId(clinicId);
                    } else {
                        clinicId = '1';
                    }
                }

                // Loading State
                this.isSubmitting = true;
                submitBtn.disabled = true;
                if (submitText) submitText.textContent = t('login.logging_in', 'جاري التحقق من بيانات الدخول...');
                if (submitIcon) {
                    submitIcon.textContent = 'progress_activity';
                    submitIcon.classList.add('animate-spin');
                }

                try {
                    sessionStorage.setItem(STORAGE_KEYS.SAVED_PHONE, normPhone);

                    // Step 1: Check phone to identify account type (staff or patient)
                    const checkRes = await authService.checkPhone(normPhone, clinicId || undefined);
                    const userType = checkRes?.data?.user_type || checkRes?.user_type || 'patient';
                    const requiresRegister = checkRes?.data?.requires_register || checkRes?.requires_register;
                    const resolvedClinicId = checkRes?.clinic_id || checkRes?.data?.clinic_id || clinicId;
                    if (resolvedClinicId) {
                        setClinicId(resolvedClinicId);
                        clinicId = resolvedClinicId;
                    }

                    if (requiresRegister) {
                        showToast({
                            message: t('login.phone_not_registered', 'رقم الهاتف غير مسجل، جاري توجيهك لإنشاء حساب جديد...'),
                            type: 'info'
                        });
                        setTimeout(() => {
                            const regUrl = clinicId
                                ? `/mobile/register?phone=${encodeURIComponent(normPhone)}&clinic_id=${clinicId}`
                                : `/mobile/register?phone=${encodeURIComponent(normPhone)}`;
                            window.location.href = regUrl;
                        }, 800);
                        return;
                    }

                    // Step 2: Perform Login based on user type
                    let loginRes;
                    if (userType === 'staff') {
                        loginRes = await authService.staffLogin({
                            phone: normPhone,
                            password,
                            clinic_id: clinicId || undefined,
                            remember_me: rememberMe,
                        });
                    } else {
                        loginRes = await authService.patientLogin({
                            phone: normPhone,
                            password,
                            clinic_id: clinicId || undefined,
                            remember_me: rememberMe,
                        });

                        // Automatically fulfill any pending workspace join from guest handoff
                        try {
                            await processPendingWorkspaceJoin();
                        } catch (_) {}
                    }

                    const activeClinicId = loginRes?.clinic_id || loginRes?.user?.clinic_id || clinicId;
                    if (activeClinicId) {
                        setClinicId(activeClinicId);
                    }

                    showToast({
                        message: loginRes?.message || t('login.success', 'تم تسجيل الدخول بنجاح! مرحباً بك 🩺'),
                        type: 'success'
                    });

                    setTimeout(() => {
                        const targetClinic = activeClinicId || clinicId;
                        if (userType === 'staff') {
                            window.location.href = targetClinic ? `/mobile/doctor-admin/dashboard?clinic_id=${targetClinic}` : '/mobile/doctor-admin/dashboard';
                        } else {
                            // If user arrived with an explicit clinic query param in URL, go to that clinic, otherwise go to workspaces list
                            const urlParams = new URLSearchParams(window.location.search);
                            if (urlParams.has('clinic_id')) {
                                window.location.href = targetClinic ? `/mobile/active-doctor?clinic_id=${targetClinic}` : '/mobile/active-doctor';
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
                        errMessage = null; // Do NOT show toast: displayed directly under inputs with danger border
                    } else if (error.status === 401) {
                        setFieldError(passwordInput, t('login.error_401', 'بيانات الدخول غير صحيحة، يرجى التأكد من كلمة المرور.'));
                        passwordInput.focus();
                        errMessage = null; // Do NOT show toast: displayed directly under password input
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
                        submitIcon.textContent = 'arrow_back';
                        submitIcon.classList.remove('animate-spin');
                    }
                }
            };

            form.addEventListener('submit', handleSubmit);
            submitBtn.addEventListener('click', (e) => {
                if (form.dataset.isSubmitting === 'true') {
                    e.preventDefault();
                    return;
                }
                // If button is outside form, trigger form submission cleanly
                if (submitBtn.form !== form) {
                    e.preventDefault();
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        handleSubmit(e);
                    }
                }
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

