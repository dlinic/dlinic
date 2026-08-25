/**
 * 🔐 Login OTP Screen Page Controller
 * Handles 4-digit auto-advancing OTP inputs, backspace, paste events, countdown timer, and submit.
 */

import { initSimulatorClock } from '../services/simulatorClock.js';
import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { showToast } from '../services/toastManager.js';

class LoginOtpPage {
    constructor() {
        this.countdownSeconds = 45;
        this.timerInterval = null;
        this.isSubmitting = false;
    }

    init() {
        // 1. Initialize Simulator Clock & Theme
        initSimulatorClock();
        initTheme();
        this.setupThemeToggle();

        // 2. Setup OTP Input Navigation
        this.setupOtpInputs();

        // 3. Start Resend Countdown Timer
        this.startCountdownTimer();

        // 4. Setup Resend Button Click
        this.setupResendAction();

        // 5. Setup Submit / Verify Button Click
        this.setupSubmitAction();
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

    setupOtpInputs() {
        const inputs = Array.from(document.querySelectorAll('.otp-digit-input'));
        if (!inputs.length) return;

        inputs.forEach((input, index) => {
            // Keydown navigation (Backspace & Arrows)
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace') {
                    if (!input.value && index > 0) {
                        inputs[index - 1].focus();
                        inputs[index - 1].value = '';
                    } else {
                        input.value = '';
                    }
                } else if (e.key === 'ArrowLeft' && index > 0) {
                    inputs[index - 1].focus();
                } else if (e.key === 'ArrowRight' && index < inputs.length - 1) {
                    inputs[index + 1].focus();
                }
            });

            // Input event (Auto advance)
            input.addEventListener('input', (e) => {
                const val = input.value.replace(/[^0-9]/g, '');
                input.value = val ? val.slice(-1) : '';

                if (input.value && index < inputs.length - 1) {
                    inputs[index + 1].focus();
                    inputs[index + 1].select();
                }
            });

            // Paste event (Auto populate all boxes)
            input.addEventListener('paste', (e) => {
                e.preventDefault();
                const pasteData = (e.clipboardData || window.clipboardData).getData('text').trim();
                const digits = pasteData.replace(/[^0-9]/g, '').split('');

                if (digits.length > 0) {
                    digits.slice(0, inputs.length).forEach((digit, i) => {
                        inputs[i].value = digit;
                    });
                    const lastIndex = Math.min(digits.length, inputs.length) - 1;
                    inputs[lastIndex].focus();
                    showToast({
                        message: 'تم لصق كود التحقق بنجاح 📋',
                        type: 'info'
                    });
                }
            });

            // Auto select on focus
            input.addEventListener('focus', () => {
                input.select();
            });
        });
    }

    startCountdownTimer() {
        if (this.timerInterval) clearInterval(this.timerInterval);

        const timerWrapper = document.getElementById('otp-timer-wrapper');
        const resendWrapper = document.getElementById('otp-resend-wrapper');
        const timerDisplay = document.getElementById('otp-timer-display');

        if (timerWrapper) timerWrapper.classList.remove('hidden');
        if (resendWrapper) resendWrapper.classList.add('hidden');

        let remaining = this.countdownSeconds;

        const updateDisplay = () => {
            if (timerDisplay) {
                const mins = String(Math.floor(remaining / 60)).padStart(2, '0');
                const secs = String(remaining % 60).padStart(2, '0');
                timerDisplay.textContent = `${mins}:${secs}`;
            }
        };

        updateDisplay();

        this.timerInterval = setInterval(() => {
            remaining--;
            updateDisplay();

            if (remaining <= 0) {
                clearInterval(this.timerInterval);
                if (timerWrapper) timerWrapper.classList.add('hidden');
                if (resendWrapper) resendWrapper.classList.remove('hidden');
            }
        }, 1000);
    }

    setupResendAction() {
        const resendBtn = document.getElementById('otp-resend-btn');
        if (resendBtn) {
            resendBtn.addEventListener('click', () => {
                showToast({
                    message: 'تم إرسال كود تحقق جديد إلى هاتفك 📩',
                    type: 'success'
                });
                this.startCountdownTimer();
            });
        }
    }

    setupSubmitAction() {
        const submitBtn = document.getElementById('otp-submit-btn');
        const submitText = document.getElementById('otp-submit-text');
        const submitIcon = document.getElementById('otp-submit-icon');
        const inputs = Array.from(document.querySelectorAll('.otp-digit-input'));

        if (submitBtn) {
            submitBtn.addEventListener('click', () => {
                if (this.isSubmitting) return;

                const code = inputs.map(i => i.value).join('');

                if (code.length < inputs.length) {
                    showToast({
                        message: 'يرجى إدخال جميع أرقام كود التحقق (4 أرقام)',
                        type: 'warning'
                    });
                    const firstEmpty = inputs.find(i => !i.value) || inputs[0];
                    firstEmpty.focus();
                    return;
                }

                // Loading State
                this.isSubmitting = true;
                submitBtn.disabled = true;
                if (submitText) submitText.textContent = 'جاري التحقق من الرمز...';
                if (submitIcon) {
                    submitIcon.textContent = 'progress_activity';
                    submitIcon.classList.add('animate-spin');
                }

                setTimeout(() => {
                    showToast({
                        message: 'تم التحقق بنجاح! جاري توجيهك لعيادتك... 🩺',
                        type: 'success'
                    });

                    setTimeout(() => {
                        const urlParams = new URLSearchParams(window.location.search);
                        const flow = urlParams.get('flow');

                        if (flow === 'reset_password') {
                            window.location.href = '/mobile/new-password';
                        } else if (flow === 'register') {
                            window.location.href = '/mobile/complete-profile';
                        } else {
                            const activeDoctorId = localStorage.getItem('active_doctor_id') || '1';
                            window.location.href = `/mobile/home?doctor_id=${activeDoctorId}`;
                        }
                    }, 500);
                }, 800);
            });
        }
    }
}

// 🚀 Boot Page Controller on DOM Ready
document.addEventListener('DOMContentLoaded', () => {
    const page = new LoginOtpPage();
    page.init();
});
