/**
 * 📝 Register Screen Page Controller
 * Handles registration form validation, password visibility toggle, terms modal drawer, and OTP redirection.
 */

import { initSimulatorClock } from '../services/simulatorClock.js';
import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { showToast } from '../services/toastManager.js';

class RegisterPage {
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

        // 3. Setup Terms & Medical Consent Drawer
        this.setupTermsModal();

        // 4. Setup Form Submission & Validation
        this.setupRegisterForm();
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
        const toggleBtn = document.getElementById('toggle-register-password-btn');
        const passwordInput = document.getElementById('register-password-input');
        const visibilityIcon = document.getElementById('register-password-icon');

        if (toggleBtn && passwordInput && visibilityIcon) {
            toggleBtn.addEventListener('click', () => {
                this.isPasswordVisible = !this.isPasswordVisible;
                passwordInput.type = this.isPasswordVisible ? 'text' : 'password';
                visibilityIcon.textContent = this.isPasswordVisible ? 'visibility_off' : 'visibility';
            });
        }
    }

    setupTermsModal() {
        const openTermsBtn = document.getElementById('open-terms-btn');
        const openConsentBtn = document.getElementById('open-consent-btn');
        const closeTermsBtn = document.getElementById('close-terms-modal-btn');
        const acceptTermsBtn = document.getElementById('accept-terms-btn');
        const termsContainer = document.getElementById('terms-modal-container');
        const termsBackdrop = document.getElementById('terms-modal-backdrop');
        const termsCard = document.getElementById('terms-modal-card');
        const checkbox = document.getElementById('terms-checkbox');

        const openModal = () => {
            if (termsContainer && termsCard && termsBackdrop) {
                termsContainer.classList.remove('pointer-events-none');
                termsBackdrop.classList.remove('opacity-0');
                termsBackdrop.classList.add('opacity-100');
                termsCard.classList.remove('translate-y-full');
                termsCard.classList.add('translate-y-0');
            }
        };

        const closeModal = () => {
            if (termsContainer && termsCard && termsBackdrop) {
                termsContainer.classList.add('pointer-events-none');
                termsBackdrop.classList.add('opacity-0');
                termsBackdrop.classList.remove('opacity-100');
                termsCard.classList.add('translate-y-full');
                termsCard.classList.remove('translate-y-0');
            }
        };

        if (openTermsBtn) openTermsBtn.addEventListener('click', openModal);
        if (openConsentBtn) openConsentBtn.addEventListener('click', openModal);
        if (closeTermsBtn) closeTermsBtn.addEventListener('click', closeModal);
        if (termsBackdrop) termsBackdrop.addEventListener('click', closeModal);
        if (acceptTermsBtn) {
            acceptTermsBtn.addEventListener('click', () => {
                if (checkbox) checkbox.checked = true;
                showToast({
                    message: 'تمت الموافقة على الشروط والأحكام الطبية ✅',
                    type: 'success'
                });
                closeModal();
            });
        }
    }

    setupRegisterForm() {
        const form = document.getElementById('register-form');
        const nameInput = document.getElementById('register-name-input');
        const phoneInput = document.getElementById('register-phone-input');
        const ageInput = document.getElementById('register-age-input');
        const passwordInput = document.getElementById('register-password-input');
        const termsCheckbox = document.getElementById('terms-checkbox');
        const submitBtn = document.getElementById('register-submit-btn');
        const submitText = document.getElementById('register-submit-text');
        const submitIcon = document.getElementById('register-submit-icon');

        if (form && submitBtn) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();

                if (this.isSubmitting) return;

                const name = nameInput ? nameInput.value.trim() : '';
                const phone = phoneInput ? phoneInput.value.trim().replace(/\s+/g, '') : '';
                const age = ageInput ? parseInt(ageInput.value, 10) : 0;
                const password = passwordInput ? passwordInput.value : '';
                const isTermsChecked = termsCheckbox ? termsCheckbox.checked : false;

                // Validation
                if (!name || name.length < 3) {
                    showToast({
                        message: 'يرجى إدخال اسم المريض ثلاثياً بشكل صحيح',
                        type: 'warning'
                    });
                    if (nameInput) nameInput.focus();
                    return;
                }

                if (!phone || phone.length < 10) {
                    showToast({
                        message: 'يرجى إدخال رقم هاتف محمول صالح (11 رقم)',
                        type: 'warning'
                    });
                    if (phoneInput) phoneInput.focus();
                    return;
                }

                if (!age || age < 1 || age > 120) {
                    showToast({
                        message: 'يرجى إدخال العمر بالسنين بشكل صحيح',
                        type: 'warning'
                    });
                    if (ageInput) ageInput.focus();
                    return;
                }

                if (!password || password.length < 6) {
                    showToast({
                        message: 'كلمة المرور يجب أن لا تقل عن 6 أحرف',
                        type: 'warning'
                    });
                    if (passwordInput) passwordInput.focus();
                    return;
                }

                if (!isTermsChecked) {
                    showToast({
                        message: 'يرجى الموافقة على الشروط والأحكام الطبية للمتابعة',
                        type: 'error'
                    });
                    return;
                }

                // Loading State
                this.isSubmitting = true;
                submitBtn.disabled = true;
                if (submitText) submitText.textContent = 'جاري إنشاء الملف وإرسال الـ OTP...';
                if (submitIcon) {
                    submitIcon.textContent = 'progress_activity';
                    submitIcon.classList.add('animate-spin');
                }

                showToast({
                    message: 'جاري إنشاء ملفك الطبي وإرسال كود التحقق...',
                    type: 'info'
                });

                setTimeout(() => {
                    showToast({
                        message: 'تم إنشاء الحساب بنجاح! جاري التحقق من الهاتف 📲',
                        type: 'success'
                    });

                    setTimeout(() => {
                        window.location.href = `/mobile/login-otp?phone=${encodeURIComponent(phone)}&flow=register`;
                    }, 500);
                }, 900);
            });
        }
    }
}

// 🚀 Boot Page Controller on DOM Ready
document.addEventListener('DOMContentLoaded', () => {
    const page = new RegisterPage();
    page.init();
});
