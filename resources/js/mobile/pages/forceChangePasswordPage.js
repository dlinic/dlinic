/**
 * Mandatory First-Login Password Change Page Controller
 */

import { initSimulatorClock } from '../services/simulatorClock.js';
import { initTheme } from '../services/themeManager.js';
import { showToast } from '../services/toastManager.js';
import { authService, getAuthToken, getClinicId, setClinicId } from '../services/apiService.js';
import { t } from '../services/i18n.js';
import { clearAllErrors, setFieldError, applyBackendErrors } from '../services/formValidation.js';

class ForceChangePasswordPage {
    constructor() {
        this.isSubmitting = false;
    }

    init() {
        initSimulatorClock();
        initTheme();

        const urlParams = new URLSearchParams(window.location.search);
        const queryClinic = urlParams.get('clinic_id');
        if (queryClinic) {
            setClinicId(queryClinic);
        }

        if (!getAuthToken()) {
            showToast({
                message: t('force_change_password.session_expired', 'انتهت صلاحية جلسة تغيير كلمة المرور، يرجى تسجيل الدخول مجدداً.'),
                type: 'error',
            });
            setTimeout(() => {
                window.location.href = '/mobile/login?role=doctor';
            }, 600);
            return;
        }

        this.setupPasswordToggles();
        this.setupStrengthMeter();
        this.setupForm();
    }

    setupPasswordToggles() {
        const toggles = [
            { btn: 'toggle-current-password-btn', input: 'current-password-input', icon: 'current-password-icon' },
            { btn: 'toggle-new-password-btn', input: 'new-password-input', icon: 'new-password-icon' },
            { btn: 'toggle-confirm-password-btn', input: 'confirm-password-input', icon: 'confirm-password-icon' },
        ];

        toggles.forEach(({ btn, input, icon }) => {
            const btnEl = document.getElementById(btn);
            const inputEl = document.getElementById(input);
            const iconEl = document.getElementById(icon);
            if (btnEl && inputEl && iconEl && btnEl.dataset.toggleBound !== 'true') {
                btnEl.dataset.toggleBound = 'true';
                btnEl.addEventListener('click', () => {
                    const visible = inputEl.type === 'text';
                    inputEl.type = visible ? 'password' : 'text';
                    iconEl.textContent = visible ? 'visibility' : 'visibility_off';
                });
            }
        });
    }

    setupStrengthMeter() {
        const newInput = document.getElementById('new-password-input');
        const strengthLabel = document.getElementById('strength-label');
        const strengthPercent = document.getElementById('strength-percent');
        const bars = [1, 2, 3, 4].map((i) => document.getElementById(`strength-bar-${i}`));

        const rules = [
            { el: document.getElementById('rule-length'), icon: document.getElementById('rule-length-icon'), test: (v) => v.length >= 8 },
            { el: document.getElementById('rule-number'), icon: document.getElementById('rule-number-icon'), test: (v) => /[0-9]/.test(v) },
            { el: document.getElementById('rule-case'), icon: document.getElementById('rule-case-icon'), test: (v) => /[a-z]/.test(v) && /[A-Z]/.test(v) },
            { el: document.getElementById('rule-special'), icon: document.getElementById('rule-special-icon'), test: (v) => /[^A-Za-z0-9]/.test(v) },
        ];

        if (!newInput) return;

        newInput.addEventListener('input', () => {
            const val = newInput.value;
            let score = 0;

            rules.forEach(({ el, icon, test }) => {
                const passed = test(val);
                if (passed) score++;
                if (el && icon) {
                    el.classList.toggle('text-emerald-600', passed);
                    el.classList.toggle('dark:text-emerald-400', passed);
                    el.classList.toggle('text-clinic-muted', !passed);
                    icon.textContent = passed ? 'check_circle' : 'radio_button_unchecked';
                }
            });

            if (strengthPercent) strengthPercent.textContent = `${score * 25}%`;

            const colorClasses = ['bg-rose-500', 'bg-amber-500', 'bg-sky-500', 'bg-emerald-500'];
            bars.forEach((bar, idx) => {
                if (!bar) return;
                bar.className = 'flex-1 h-full rounded-full transition-all duration-300';
                bar.classList.add(idx < score ? colorClasses[Math.max(0, score - 1)] : 'bg-clinic-border');
            });

            if (strengthLabel) {
                const labels = [
                    t('new_password.strength_needs_improvement', 'قوة كلمة المرور: بحاجة لتحسين'),
                    t('new_password.strength_weak', 'قوة كلمة المرور: ضعيفة'),
                    t('new_password.strength_medium', 'قوة كلمة المرور: متوسطة'),
                    t('new_password.strength_good', 'قوة كلمة المرور: جيدة جداً'),
                    t('new_password.strength_excellent', 'قوة كلمة المرور: ممتازة'),
                ];
                strengthLabel.textContent = labels[score];
            }
        });
    }

    setupForm() {
        const form = document.getElementById('force-change-password-form');
        const currentInput = document.getElementById('current-password-input');
        const newInput = document.getElementById('new-password-input');
        const confirmInput = document.getElementById('confirm-password-input');
        const submitBtn = document.getElementById('force-change-submit-btn');
        const submitText = document.getElementById('force-change-submit-text');
        const submitIcon = document.getElementById('force-change-submit-icon');

        if (!form || !submitBtn || form.dataset.forceChangeBound === 'true') return;
        form.dataset.forceChangeBound = 'true';

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (this.isSubmitting) return;

            const currentPassword = currentInput ? currentInput.value : '';
            const password = newInput ? newInput.value : '';
            const passwordConfirmation = confirmInput ? confirmInput.value : '';

            clearAllErrors(form);
            let hasError = false;

            if (!currentPassword) {
                setFieldError(currentInput, t('force_change_password.current_password_required', 'يرجى إدخال كلمة المرور المؤقتة أو الحالية.'));
                currentInput?.focus();
                hasError = true;
            }

            if (!password) {
                setFieldError(newInput, t('new_password.validation.password_required', 'يرجى إدخال كلمة المرور الجديدة.'));
                if (!hasError) newInput?.focus();
                hasError = true;
            } else if (password.length < 8) {
                setFieldError(newInput, t('new_password.rule_min_length_error', 'يجب أن لا تقل كلمة المرور عن 8 خانات'));
                if (!hasError) newInput?.focus();
                hasError = true;
            } else if (password === currentPassword) {
                setFieldError(newInput, t('force_change_password.same_password_error', 'يجب أن تختلف كلمة المرور الجديدة عن كلمة المرور المؤقتة.'));
                if (!hasError) newInput?.focus();
                hasError = true;
            }

            if (!passwordConfirmation) {
                setFieldError(confirmInput, t('new_password.validation.confirm_required', 'يرجى تأكيد كلمة المرور.'));
                if (!hasError) confirmInput?.focus();
                hasError = true;
            } else if (password !== passwordConfirmation) {
                setFieldError(confirmInput, t('new_password.validation.confirm_mismatch', 'كلمتا المرور غير متطابقتين.'));
                if (!hasError) confirmInput?.focus();
                hasError = true;
            }

            if (hasError) return;

            this.isSubmitting = true;
            submitBtn.disabled = true;
            if (submitText) submitText.textContent = t('force_change_password.updating', 'جاري تحديث كلمة المرور وتفعيل الجلسة...');
            if (submitIcon) {
                submitIcon.textContent = 'progress_activity';
                submitIcon.classList.remove('!hidden', 'hidden');
                submitIcon.style.display = 'inline-block';
                submitIcon.classList.add('animate-spin');
            }

            try {
                const res = await authService.changePassword({
                    current_password: currentPassword,
                    password,
                    password_confirmation: passwordConfirmation,
                });

                sessionStorage.removeItem('myclinic_force_password_change');
                const activeClinicId = res?.clinic_id || res?.user?.clinic_id || getClinicId();

                if (activeClinicId && res?.token) {
                    await authService.establishBrowserSession(res.token, activeClinicId, 'staff');
                }

                showToast({
                    message: t('force_change_password.success', 'تم تحديث كلمة المرور بنجاح! جاري تحويلك للوحة التحكم...'),
                    type: 'success',
                });

                setTimeout(() => {
                    window.location.href = activeClinicId
                        ? `/mobile/doctor-admin/dashboard?clinic_id=${activeClinicId}`
                        : '/mobile/doctor-admin/dashboard';
                }, 500);
            } catch (error) {
                if (error.status === 422 && error.errors) {
                    applyBackendErrors(form, error.errors, {
                        current_password: currentInput,
                        password: newInput,
                        password_confirmation: confirmInput,
                    });
                }
                showToast({
                    message: error.message || t('new_password.generic_error', 'حدث خطأ أثناء تحديث كلمة المرور، يرجى المحاولة لاحقاً.'),
                    type: 'error',
                });
            } finally {
                this.isSubmitting = false;
                submitBtn.disabled = false;
                if (submitText) submitText.textContent = t('force_change_password.btn_submit', 'تحديث كلمة المرور والدخول');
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

export function initForceChangePasswordPage() {
    const form = document.getElementById('force-change-password-form');
    if (!form || form.dataset.forceChangeInitialized === 'true') {
        return;
    }
    form.dataset.forceChangeInitialized = 'true';

    const page = new ForceChangePasswordPage();
    page.init();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initForceChangePasswordPage);
} else {
    initForceChangePasswordPage();
}

document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/force-change-password')) {
        initForceChangePasswordPage();
    }
});
