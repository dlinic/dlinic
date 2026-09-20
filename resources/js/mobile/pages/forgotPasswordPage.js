/**
 * 🔑 Forgot Password Screen Page Controller
 * Handles phone input validation, loading state, and live API request for password reset OTP.
 */

import { initSimulatorClock } from '../services/simulatorClock.js';
import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { showToast } from '../services/toastManager.js';
import { authService, getClinicId, STORAGE_KEYS } from '../services/apiService.js';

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

                const phone = phoneInput ? phoneInput.value.trim().replace(/\s+/g, '') : '';

                if (!phone || phone.length < 10) {
                    showToast({
                        message: 'يرجى إدخال رقم هاتف محمول صالح (11 رقم)',
                        type: 'warning'
                    });
                    if (phoneInput) phoneInput.focus();
                    return;
                }

                // Loading State
                this.isSubmitting = true;
                submitBtn.disabled = true;
                if (submitText) submitText.textContent = 'جاري إرسال الكود...';
                if (submitIcon) {
                    submitIcon.textContent = 'progress_activity';
                    submitIcon.classList.add('animate-spin');
                }

                try {
                    const clinicId = getClinicId();
                    sessionStorage.setItem(STORAGE_KEYS.SAVED_PHONE, phone);

                    const res = await authService.forgotPassword({
                        phone,
                        clinic_id: clinicId,
                    });

                    showToast({
                        message: res?.message || 'تم إرسال كود التحقق بنجاح! 📲',
                        type: 'success'
                    });

                    setTimeout(() => {
                        window.location.href = `/mobile/login-otp?phone=${encodeURIComponent(phone)}&flow=reset_password`;
                    }, 500);

                } catch (error) {
                    console.error('[ForgotPasswordPage] Error:', error);
                    showToast({
                        message: error.message || 'رقم الجوال غير مسجل لدينا أو حدث خطأ أثناء الإرسال.',
                        type: 'error'
                    });
                } finally {
                    this.isSubmitting = false;
                    submitBtn.disabled = false;
                    if (submitText) submitText.textContent = 'إرسال كود التحقق';
                    if (submitIcon) {
                        submitIcon.textContent = 'arrow_back';
                        submitIcon.classList.remove('animate-spin');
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

