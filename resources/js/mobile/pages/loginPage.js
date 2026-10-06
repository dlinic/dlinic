/**
 * 🔐 Login Screen Page Controller
 * Handles password visibility toggling, input validation, theme management, and API-based login submission.
 */

import {initSimulatorClock} from '../services/simulatorClock.js';
import {initTheme, toggleThemeMode} from '../services/themeManager.js';
import {showToast} from '../services/toastManager.js';
import {t} from '../services/i18n.js';
import {authService, getClinicId, normalizePhone, isValidEgyptianPhone, STORAGE_KEYS, processPendingWorkspaceJoin} from '../services/apiService.js';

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
            form.addEventListener('submit', async (e) => {
                e.preventDefault();

                if (this.isSubmitting) return;

                const rawPhone = phoneInput.value.trim();
                const normPhone = normalizePhone(rawPhone);
                const password = passwordInput.value;
                const rememberMe = rememberCheckbox ? rememberCheckbox.checked : true;

                // 1. Audit Active Clinic ID context (Strict Tenant Isolation)
                const clinicId = getClinicId();
                if (!clinicId) {
                    showToast({
                        message: t('login.choose_doctor_warning', 'يرجى اختيار العيادة أو مسح رمز QR أولاً للمتابعة 🏥'),
                        type: 'warning'
                    });
                    setTimeout(() => {
                        window.location.href = '/mobile/choose-doctor';
                    }, 1000);
                    return;
                }

                // 2. Egyptian Phone Validation
                if (!normPhone) {
                    showToast({
                        message: t('login.validation.phone_required', 'يرجى إدخال رقم الهاتف المحمول'),
                        type: 'warning'
                    });
                    phoneInput.focus();
                    return;
                }

                if (!isValidEgyptianPhone(normPhone)) {
                    showToast({
                        message: t('login.validation.phone_invalid', 'يرجى إدخال رقم هاتف محمول مصري صالح (11 رقم يبدأ بـ 01)'),
                        type: 'error'
                    });
                    phoneInput.focus();
                    return;
                }

                if (!password || password.length < 4) {
                    showToast({
                        message: t('login.validation.password_required', 'يرجى إدخال كلمة المرور بشكل صحيح'),
                        type: 'warning'
                    });
                    passwordInput.focus();
                    return;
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
                    const checkRes = await authService.checkPhone(normPhone, clinicId);
                    const userType = checkRes?.data?.user_type || checkRes?.user_type || 'patient';
                    const requiresRegister = checkRes?.data?.requires_register || checkRes?.requires_register;

                    if (requiresRegister) {
                        showToast({
                            message: t('login.phone_not_registered', 'رقم الهاتف غير مسجل في هذه العيادة، جاري توجيهك لإنشاء حساب جديد...'),
                            type: 'info'
                        });
                        setTimeout(() => {
                            window.location.href = `/mobile/register?phone=${encodeURIComponent(normPhone)}&clinic_id=${clinicId}`;
                        }, 800);
                        return;
                    }

                    // Step 2: Perform Login based on user type
                    let loginRes;
                    if (userType === 'staff') {
                        loginRes = await authService.staffLogin({
                            phone: normPhone,
                            password,
                            clinic_id: clinicId,
                            remember_me: rememberMe,
                        });
                    } else {
                        loginRes = await authService.patientLogin({
                            phone: normPhone,
                            password,
                            clinic_id: clinicId,
                            remember_me: rememberMe,
                        });

                        // Automatically fulfill any pending workspace join from guest handoff
                        try {
                            await processPendingWorkspaceJoin();
                        } catch (_) {}
                    }

                    showToast({
                        message: loginRes?.message || t('login.success', 'تم تسجيل الدخول بنجاح! مرحباً بك 🩺'),
                        type: 'success'
                    });

                    setTimeout(() => {
                        if (userType === 'staff') {
                            window.location.href = `/mobile/doctor-admin/dashboard?clinic_id=${clinicId}`;
                        } else {
                            window.location.href = `/mobile/active-doctor?clinic_id=${clinicId}`;
                        }
                    }, 600);

                } catch (error) {
                    console.error('[LoginPage] Login error:', error);
                    let errMessage = error.message;
                    if (error.status === 401) {
                        errMessage = t('login.error_401', 'بيانات الدخول غير صحيحة، يرجى التأكد من كلمة المرور.');
                    } else if (error.status === 403) {
                        errMessage = t('login.error_403', 'عذراً، هذا الحساب غير مصرح له أو معطل حالياً من قِبل الإدارة.');
                    } else if (error.status === 429) {
                        errMessage = t('login.error_429', 'تجاوزت الحد المسموح لمحاولات تسجيل الدخول. يرجى الانتظار دقيقة والمحاولة لاحقاً.');
                    }
                    showToast({
                        message: errMessage || t('login.error', 'فشل تسجيل الدخول، يرجى التأكد من صحة البيانات.'),
                        type: 'error'
                    });
                } finally {
                    this.isSubmitting = false;
                    submitBtn.disabled = false;
                    if (submitText) submitText.textContent = t('login.submit_btn', 'تسجيل الدخول');
                    if (submitIcon) {
                        submitIcon.textContent = 'arrow_back';
                        submitIcon.classList.remove('animate-spin');
                    }
                }
            });
        }
    }
}

export function initLoginPage() {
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

