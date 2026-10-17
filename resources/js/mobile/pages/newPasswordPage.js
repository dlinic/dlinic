/**
 * 🔒 New Password Screen Page Controller
 * Handles dynamic password strength estimation, visibility toggling, validation, and live API password reset.
 */

import { initSimulatorClock } from '../services/simulatorClock.js';
import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { showToast } from '../services/toastManager.js';
import { authService, getClinicId, setClinicId, normalizePhone, isValidEgyptianPhone, STORAGE_KEYS } from '../services/apiService.js';
import { t } from '../services/i18n.js';
import { setFieldError, clearFieldError, clearAllErrors, applyBackendErrors } from '../services/formValidation.js';

class NewPasswordPage {
    constructor() {
        this.isNewPassVisible = false;
        this.isConfirmPassVisible = false;
        this.isSubmitting = false;
        this.phone = '';
        this.otpCode = '';
        this.resetToken = '';
    }

    init() {
        // 1. Initialize Clock & Theme
        initSimulatorClock();
        initTheme();
        this.setupThemeToggle();

        // 2. Extract Query Parameters
        this.initParams();

        // 3. Setup Visibility Toggles
        this.setupToggles();

        // 4. Setup Dynamic Strength Meter
        this.setupStrengthMeter();

        // 5. Setup Form Submission & Validation
        this.setupForm();
    }

    initParams() {
        const urlParams = new URLSearchParams(window.location.search);
        const rawPhone = urlParams.get('phone') || sessionStorage.getItem(STORAGE_KEYS.SAVED_PHONE) || '';
        this.phone = normalizePhone(rawPhone);
        this.otpCode = urlParams.get('otp_code') || sessionStorage.getItem('myclinic_reset_otp') || '';
        this.resetToken = urlParams.get('reset_token') || sessionStorage.getItem('myclinic_reset_token') || '';

        const urlClinic = urlParams.get('clinic_id');
        if (urlClinic) {
            setClinicId(urlClinic);
        }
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

    setupToggles() {
        const toggleNewBtn = document.getElementById('toggle-new-password-btn');
        const newInput = document.getElementById('new-password-input');
        const newIcon = document.getElementById('new-password-icon');

        if (toggleNewBtn && newInput && newIcon) {
            toggleNewBtn.addEventListener('click', () => {
                this.isNewPassVisible = !this.isNewPassVisible;
                newInput.type = this.isNewPassVisible ? 'text' : 'password';
                newIcon.textContent = this.isNewPassVisible ? 'visibility_off' : 'visibility';
            });
        }

        const toggleConfirmBtn = document.getElementById('toggle-confirm-password-btn');
        const confirmInput = document.getElementById('confirm-password-input');
        const confirmIcon = document.getElementById('confirm-password-icon');

        if (toggleConfirmBtn && confirmInput && confirmIcon) {
            toggleConfirmBtn.addEventListener('click', () => {
                this.isConfirmPassVisible = !this.isConfirmPassVisible;
                confirmInput.type = this.isConfirmPassVisible ? 'text' : 'password';
                confirmIcon.textContent = this.isConfirmPassVisible ? 'visibility_off' : 'visibility';
            });
        }
    }

    setupStrengthMeter() {
        const newInput = document.getElementById('new-password-input');
        const strengthLabel = document.getElementById('strength-label');
        const strengthPercent = document.getElementById('strength-percent');
        const bar1 = document.getElementById('strength-bar-1');
        const bar2 = document.getElementById('strength-bar-2');
        const bar3 = document.getElementById('strength-bar-3');
        const bar4 = document.getElementById('strength-bar-4');

        const ruleLength = document.getElementById('rule-length');
        const ruleLengthIcon = document.getElementById('rule-length-icon');
        const ruleNumber = document.getElementById('rule-number');
        const ruleNumberIcon = document.getElementById('rule-number-icon');
        const ruleCase = document.getElementById('rule-case');
        const ruleCaseIcon = document.getElementById('rule-case-icon');
        const ruleSpecial = document.getElementById('rule-special');
        const ruleSpecialIcon = document.getElementById('rule-special-icon');

        const updateRule = (el, iconEl, isValid) => {
            if (!el || !iconEl) return;
            if (isValid) {
                el.classList.add('text-emerald-600', 'dark:text-emerald-400');
                el.classList.remove('text-clinic-muted');
                iconEl.textContent = 'check_circle';
            } else {
                el.classList.remove('text-emerald-600', 'dark:text-emerald-400');
                el.classList.add('text-clinic-muted');
                iconEl.textContent = 'radio_button_unchecked';
            }
        };

        if (newInput) {
            newInput.addEventListener('input', () => {
                const val = newInput.value;
                const hasLength = val.length >= 8;
                const hasNumber = /[0-9]/.test(val);
                const hasCase = /[a-z]/.test(val) && /[A-Z]/.test(val);
                const hasSpecial = /[^A-Za-z0-9]/.test(val);

                updateRule(ruleLength, ruleLengthIcon, hasLength);
                updateRule(ruleNumber, ruleNumberIcon, hasNumber);
                updateRule(ruleCase, ruleCaseIcon, hasCase);
                updateRule(ruleSpecial, ruleSpecialIcon, hasSpecial);

                let score = 0;
                if (hasLength) score++;
                if (hasNumber) score++;
                if (hasCase) score++;
                if (hasSpecial) score++;

                const percent = score * 25;
                if (strengthPercent) strengthPercent.textContent = `${percent}%`;

                // Update Bars
                const bars = [bar1, bar2, bar3, bar4];
                bars.forEach((bar, idx) => {
                    if (bar) {
                        bar.className = 'flex-1 h-full rounded-full transition-all duration-300';
                        if (idx < score) {
                            if (score === 1) bar.classList.add('bg-rose-500');
                            else if (score === 2) bar.classList.add('bg-amber-500');
                            else if (score === 3) bar.classList.add('bg-sky-500');
                            else bar.classList.add('bg-emerald-500');
                        } else {
                            bar.classList.add('bg-clinic-border');
                        }
                    }
                });

                // Update Label
                if (strengthLabel) {
                    if (score === 0) strengthLabel.textContent = t('new_password.strength_needs_improvement', 'قوة كلمة المرور: بحاجة لتحسين');
                    else if (score === 1) strengthLabel.textContent = t('new_password.strength_weak', 'قوة كلمة المرور: ضعيفة');
                    else if (score === 2) strengthLabel.textContent = t('new_password.strength_medium', 'قوة كلمة المرور: متوسطة');
                    else if (score === 3) strengthLabel.textContent = t('new_password.strength_good', 'قوة كلمة المرور: جيدة جداً');
                    else strengthLabel.textContent = t('new_password.strength_excellent', 'قوة كلمة المرور: ممتازة 🛡️');
                }
            });
        }
    }

    setupForm() {
        const form = document.getElementById('new-password-form');
        const newInput = document.getElementById('new-password-input');
        const confirmInput = document.getElementById('confirm-password-input');
        const submitBtn = document.getElementById('new-password-submit-btn');
        const submitText = document.getElementById('new-password-submit-text');
        const submitIcon = document.getElementById('new-password-submit-icon');

        if (form && submitBtn) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();

                if (this.isSubmitting) return;

                const pass1 = newInput ? newInput.value : '';
                const pass2 = confirmInput ? confirmInput.value : '';

                clearAllErrors(form);

                let hasClientError = false;
                if (!pass1) {
                    setFieldError(newInput, t('new_password.validation.password_required', 'يرجى إدخال كلمة المرور الجديدة.'));
                    newInput.focus();
                    hasClientError = true;
                } else if (pass1.length < 6) {
                    setFieldError(newInput, t('new_password.validation.password_min', 'يجب أن لا تقل كلمة المرور عن 6 أحرف.'));
                    newInput.focus();
                    hasClientError = true;
                }

                if (!pass2) {
                    setFieldError(confirmInput, t('new_password.validation.confirm_required', 'يرجى تأكيد كلمة المرور الجديدة.'));
                    if (!hasClientError) confirmInput.focus();
                    hasClientError = true;
                } else if (pass1 !== pass2) {
                    setFieldError(confirmInput, t('new_password.validation.confirm_mismatch', 'كلمتا المرور غير متطابقتين.'));
                    if (!hasClientError) confirmInput.focus();
                    hasClientError = true;
                }

                if (hasClientError) {
                    return;
                }

                if (!this.phone || (!this.otpCode && !this.resetToken)) {
                    showToast({
                        message: t('new_password.incomplete_reset_data', 'بيانات استعادة الحساب غير مكتملة، يرجى إعادة طلب كود التحقق.'),
                        type: 'error'
                    });
                    setTimeout(() => {
                        window.location.href = '/mobile/forgot-password';
                    }, 1000);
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
                if (submitText) submitText.textContent = t('new_password.updating_password', 'جاري تحديث كلمة المرور...');
                if (submitIcon) {
                    submitIcon.textContent = 'progress_activity';
                    submitIcon.classList.remove('!hidden', 'hidden');
                    submitIcon.style.display = 'inline-block';
                    submitIcon.classList.add('animate-spin');
                }

                try {
                    const res = await authService.resetPassword({
                        phone: this.phone,
                        otp_code: this.otpCode || undefined,
                        reset_token: this.resetToken || undefined,
                        password: pass1,
                        password_confirmation: pass2,
                        clinic_id: clinicId,
                    });

                    sessionStorage.removeItem('myclinic_reset_otp');
                    sessionStorage.removeItem('myclinic_reset_token');
                    sessionStorage.removeItem('myclinic_debug_otp');

                    showToast({
                        message: res?.message || t('new_password.reset_success', 'تم تحديث كلمة المرور بنجاح! يمكنك الدخول الآن 🔐'),
                        type: 'success'
                    });

                    setTimeout(() => {
                        window.location.href = `/mobile/login?phone=${encodeURIComponent(this.phone)}&clinic_id=${clinicId}`;
                    }, 600);

                } catch (error) {
                    console.error('[NewPasswordPage] Error:', error);
                    let errMessage = null;
                    if (error.status === 422 && error.errors) {
                        applyBackendErrors(form, error.errors, {
                            password: newInput,
                            password_confirmation: confirmInput,
                        });
                        errMessage = error.message || t('new_password.error_validation', 'يرجى مراجعة البيانات المدخلة.');
                    } else if (error.status === 422 || error.status === 400 || error.status === 404 || error.status === 409) {
                        errMessage = error.message || t('new_password.invalid_otp_error', 'فشل تحديث كلمة المرور، يرجى التأكد من صحة كود التحقق.');
                    } else if (error.status === 429) {
                        errMessage = t('otp.too_many_attempts', 'تجاوزت الحد المسموح لمحاولات التحديث. يرجى الانتظار دقيقة والمحاولة لاحقاً.');
                    } else {
                        errMessage = t('new_password.generic_error', 'حدث خطأ أثناء تحديث كلمة المرور، يرجى المحاولة لاحقاً.');
                    }
                    showToast({
                        message: errMessage || t('new_password.invalid_otp_error', 'فشل تحديث كلمة المرور، يرجى التأكد من كود التحقق والمحاولة مجدداً.'),
                        type: 'error'
                    });
                } finally {
                    this.isSubmitting = false;
                    submitBtn.disabled = false;
                    if (submitText) submitText.textContent = t('new_password.btn_submit', 'حفظ وتأكيد كلمة المرور');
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

export function initNewPasswordPage() {
    const page = new NewPasswordPage();
    page.init();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initNewPasswordPage);
} else {
    initNewPasswordPage();
}

document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/new-password')) {
        initNewPasswordPage();
    }
});

