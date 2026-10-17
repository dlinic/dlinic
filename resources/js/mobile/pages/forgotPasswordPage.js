/**
 * 🔑 Forgot Password Screen Page Controller
 * Handles phone input validation, loading state, and live API request for password reset OTP.
 */

import { initSimulatorClock } from '../services/simulatorClock.js';
import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { authService, getClinicId, setClinicId, normalizePhone, isValidEgyptianPhone, STORAGE_KEYS } from '../services/apiService.js';
import { t } from '../services/i18n.js';
import { setFieldError, clearAllErrors, applyBackendErrors } from '../services/formValidation.js';

class ForgotPasswordPage {
    constructor() {
        this.isSubmitting = false;
    }

    init() {
        // 1. Initialize Simulator Clock & Theme
        initSimulatorClock();
        initTheme();
        this.setupThemeToggle();

        // 2. Pre-fill saved phone
        this.prefillSavedPhone();

        // 3. Setup Form Submission & Validation
        this.setupForgotForm();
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

    prefillSavedPhone() {
        const phoneInput = document.getElementById('forgot-phone-input');
        const urlParams = new URLSearchParams(window.location.search);
        const urlPhone = urlParams.get('phone');
        const savedPhone = urlPhone || sessionStorage.getItem(STORAGE_KEYS.SAVED_PHONE);

        if (phoneInput && savedPhone) {
            phoneInput.value = savedPhone;
        }
    }

    setupForgotForm() {
        const form = document.getElementById('forgot-form');
        const phoneInput = document.getElementById('forgot-phone-input');
        const submitBtn = document.getElementById('forgot-submit-btn');
        const submitText = document.getElementById('forgot-submit-text');
        const submitIcon = document.getElementById('forgot-submit-icon');

        if (form && submitBtn) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();

                if (this.isSubmitting) return;

                const rawPhone = phoneInput ? phoneInput.value.trim() : '';
                const normPhone = normalizePhone(rawPhone);

                clearAllErrors(form);

                if (!rawPhone) {
                    setFieldError(phoneInput, t('login.validation.phone_required', 'يرجى إدخال رقم الهاتف المحمول.'));
                    phoneInput.focus();
                    return;
                } else if (normPhone.length !== 11 || !isValidEgyptianPhone(normPhone)) {
                    setFieldError(phoneInput, t('login.validation.phone_invalid', 'رقم الهاتف غير صالح. يجب أن يتكون من 11 رقماً ويبدأ بـ 01 (010، 011، 012، 015).'));
                    phoneInput.focus();
                    return;
                }

                // 1. Resolve Active Clinic ID context
                let clinicId = getClinicId();
                if (!clinicId) {
                    const metaClinic = document.querySelector('meta[name="clinic-id"]');
                    if (metaClinic && metaClinic.content) {
                        clinicId = metaClinic.content;
                        setClinicId(clinicId);
                    }
                }

                // Loading State
                this.isSubmitting = true;
                submitBtn.disabled = true;
                if (submitText) submitText.textContent = t('forgot_password.sending_code', 'جاري إرسال الكود...');
                if (submitIcon) {
                    submitIcon.textContent = 'progress_activity';
                    submitIcon.classList.remove('!hidden', 'hidden');
                    submitIcon.style.display = 'inline-block';
                    submitIcon.classList.add('animate-spin');
                }

                try {
                    sessionStorage.setItem(STORAGE_KEYS.SAVED_PHONE, normPhone);

                    const res = await authService.forgotPassword({
                        phone: normPhone,
                        clinic_id: clinicId,
                    });

                    if (res?.otp_debug_code) {
                        sessionStorage.setItem('myclinic_debug_otp', res.otp_debug_code);
                    } else {
                        sessionStorage.removeItem('myclinic_debug_otp');
                    }

                    showToast({
                        message: res?.message || t('forgot_password.code_sent_success', 'تم إرسال كود التحقق بنجاح! 📲'),
                        type: 'success'
                    });

                    setTimeout(() => {
                        window.location.href = `/mobile/login-otp?phone=${encodeURIComponent(normPhone)}&flow=reset_password&clinic_id=${clinicId}`;
                    }, 500);

                } catch (error) {
                    console.error('[ForgotPasswordPage] Error:', error);
                    let errMessage = error.message;

                    if (error.status === 422 && error.errors) {
                        applyBackendErrors(form, error.errors, { phone: phoneInput });
                        errMessage = error.message || t('common.review_inputs', 'يرجى مراجعة البيانات المدخلة.');
                    } else if (error.status === 404) {
                        setFieldError(phoneInput, t('forgot_password.phone_not_found', 'رقم الهاتف غير مسجل في هذه العيادة.'));
                        phoneInput.focus();
                        errMessage = t('forgot_password.phone_not_found', 'رقم الهاتف غير مسجل في هذه العيادة.');
                    } else if (error.status === 429) {
                        errMessage = t('otp.too_many_attempts', 'تجاوزت الحد المسموح لمحاولات إرسال الكود. يرجى الانتظار دقيقة والمحاولة لاحقاً.');
                    }
                    showToast({
                        message: errMessage || t('forgot_password.send_error', 'رقم الجوال غير مسجل لدينا أو حدث خطأ أثناء الإرسال.'),
                        type: 'error'
                    });
                } finally {
                    this.isSubmitting = false;
                    submitBtn.disabled = false;
                    if (submitText) submitText.textContent = t('forgot_password.btn_submit', 'إرسال كود التحقق');
                    if (submitIcon) {
                        submitIcon.textContent = '';
                        submitIcon.classList.remove('animate-spin');
                        submitIcon.classList.add('!hidden', 'hidden');
                        submitIcon.style.display = 'none';
                    }
                }
            });
        }
    }
}

export function initForgotPasswordPage() {
    const page = new ForgotPasswordPage();
    page.init();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initForgotPasswordPage);
} else {
    initForgotPasswordPage();
}

document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/forgot-password')) {
        initForgotPasswordPage();
    }
});

