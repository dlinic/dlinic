/**
 * 🔐 Login Screen Page Controller
 * Handles password visibility toggling, input validation, theme management, and login submission.
 */

import { initSimulatorClock } from '../services/simulatorClock.js';
import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { showToast } from '../services/toastManager.js';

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

        // 3. Setup Form Submission & Validation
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
        const toggleBtn = document.getElementById('toggle-password-visibility-btn');
        const passwordInput = document.getElementById('login-password-input');
        const visibilityIcon = document.getElementById('password-visibility-icon');

        if (toggleBtn && passwordInput && visibilityIcon) {
            toggleBtn.addEventListener('click', () => {
                this.isPasswordVisible = !this.isPasswordVisible;
                passwordInput.type = this.isPasswordVisible ? 'text' : 'password';
                visibilityIcon.textContent = this.isPasswordVisible ? 'visibility_off' : 'visibility';
            });
        }
    }

    setupLoginForm() {
        const form = document.getElementById('login-form');
        const phoneInput = document.getElementById('login-phone-input');
        const passwordInput = document.getElementById('login-password-input');
        const submitBtn = document.getElementById('login-submit-btn');
        const submitText = document.getElementById('login-submit-text');
        const submitIcon = document.getElementById('login-submit-icon');

        if (form && phoneInput && passwordInput && submitBtn) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();

                if (this.isSubmitting) return;

                const phone = phoneInput.value.trim().replace(/\s+/g, '');
                const password = passwordInput.value;

                // Validation
                if (!phone) {
                    showToast({
                        message: 'يرجى إدخال رقم الهاتف المحمول',
                        type: 'warning'
                    });
                    phoneInput.focus();
                    return;
                }

                if (phone.length < 10) {
                    showToast({
                        message: 'يرجى إدخال رقم هاتف محمول صالح (11 رقم)',
                        type: 'error'
                    });
                    phoneInput.focus();
                    return;
                }

                if (!password || password.length < 4) {
                    showToast({
                        message: 'يرجى إدخال كلمة المرور بشكل صحيح',
                        type: 'warning'
                    });
                    passwordInput.focus();
                    return;
                }

                // Loading State
                this.isSubmitting = true;
                submitBtn.disabled = true;
                if (submitText) submitText.textContent = 'جاري تسجيل الدخول...';
                if (submitIcon) {
                    submitIcon.textContent = 'progress_activity';
                    submitIcon.classList.add('animate-spin');
                }

                showToast({
                    message: 'جاري التحقق من بيانات الدخول...',
                    type: 'info'
                });

                setTimeout(() => {
                    showToast({
                        message: 'تم تسجيل الدخول بنجاح! مرحباً بك 🩺',
                        type: 'success'
                    });

                    setTimeout(() => {
                        const activeDoctorId = localStorage.getItem('active_doctor_id') || '1';
                        window.location.href = `/mobile/home?doctor_id=${activeDoctorId}`;
                    }, 500);
                }, 800);
            });
        }
    }
}

// 🚀 Boot Page Controller on DOM Ready
document.addEventListener('DOMContentLoaded', () => {
    const page = new LoginPage();
    page.init();
});
