/**
 * 🔐 Login OTP Screen Page Controller
 * Handles 6-digit auto-advancing OTP inputs, backspace, paste events, countdown timer, and live API submit.
 */

import {initSimulatorClock} from '../services/simulatorClock.js';
import {initTheme, toggleThemeMode} from '../services/themeManager.js';
import {showToast} from '../services/toastManager.js';
import {authService, getClinicId, setClinicId, normalizePhone, isValidEgyptianPhone, isPositiveInteger, STORAGE_KEYS, processPendingWorkspaceJoin} from '../services/apiService.js';
import { t } from '../services/i18n.js';
import { registerDeviceTokenWithBackend, syncDeviceTokenOnAuth } from '../services/notificationManager.js';

class LoginOtpPage {
    constructor() {
        this.countdownSeconds = 60;
        this.timerInterval = null;
        this.isSubmitting = false;
        this.phone = '';
        this.flow = 'login';
    }

    init() {
        // 1. Initialize Simulator Clock & Theme
        initSimulatorClock();
        initTheme();
        this.setupThemeToggle();

        // 2. Extract Query Parameters & Phone Info
        this.initParams();

        // 3. Setup OTP Input Navigation
        this.setupOtpInputs();

        // 4. Start Resend Countdown Timer
        this.startCountdownTimer();

        // 5. Setup Resend Button Click
        this.setupResendAction();

        // 6. Setup Submit / Verify Button Click
        this.setupSubmitAction();
    }

    initParams() {
        const urlParams = new URLSearchParams(window.location.search);
        this.flow = urlParams.get('flow') || 'login';
        const rawPhone = urlParams.get('phone') || sessionStorage.getItem(STORAGE_KEYS.SAVED_PHONE) || '';
        this.phone = normalizePhone(rawPhone);

        const urlClinic = urlParams.get('clinic_id');
        if (urlClinic) {
            setClinicId(urlClinic);
        }

        // Display phone in subtitle / intro if element exists
        const phoneLabel = document.getElementById('otp-phone-display') || document.querySelector('.otp-phone-text');
        if (phoneLabel && this.phone) {
            phoneLabel.textContent = this.phone;
        }

        // Support dev/local debug OTP autofill if present
        const debugOtp = sessionStorage.getItem('myclinic_debug_otp');
        if (debugOtp && debugOtp.length === 6) {
            setTimeout(() => {
                const inputs = Array.from(document.querySelectorAll('.otp-digit-input'));
                if (inputs.length === 6 && !inputs[0].value) {
                    debugOtp.split('').forEach((digit, i) => {
                        if (inputs[i]) inputs[i].value = digit;
                    });
                    inputs[5].focus();
                    showToast({
                        message: t('otp.debug_autofill', 'تم ملء رمز التحقق التجريبي تلقائياً: :otp 🔑', { otp: debugOtp }),
                        type: 'info',
                        duration: 5000
                    });
                }
            }, 300);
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
                        message: t('otp.pasted_success', 'تم لصق كود التحقق بنجاح 📋'),
                        type: 'info'
                    });
                }
            });

            // Auto select on focus
            input.addEventListener('focus', () => {
                input.select();
            });
        });

        // Focus first input automatically
        if (inputs[0] && !inputs[0].value) {
            setTimeout(() => inputs[0].focus(), 200);
        }
    }

    startCountdownTimer(seconds = 60) {
        if (this.timerInterval) clearInterval(this.timerInterval);

        const timerWrapper = document.getElementById('otp-timer-wrapper');
        const resendWrapper = document.getElementById('otp-resend-wrapper');
        const timerDisplay = document.getElementById('otp-timer-display');

        if (timerWrapper) timerWrapper.classList.remove('hidden');
        if (resendWrapper) resendWrapper.classList.add('hidden');

        let remaining = seconds;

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
            resendBtn.addEventListener('click', async () => {
                if (!this.phone) {
                    showToast({
                        message: t('otp.phone_missing', 'رقم الهاتف غير محدد، يرجى العودة لخطوة تسجيل الدخول.'),
                        type: 'error'
                    });
                    return;
                }

                let clinicId = getClinicId();
                if (!clinicId) {
                    const metaClinic = document.querySelector('meta[name="clinic-id"]');
                    if (metaClinic && metaClinic.content) {
                        clinicId = metaClinic.content;
                        setClinicId(clinicId);
                    }
                }

                try {
                    // CRITICAL CONTRACT: For password_reset, resend via forgotPassword (account-bound)!
                    let res;
                    if (this.flow === 'reset_password') {
                        res = await authService.forgotPassword({
                            phone: this.phone,
                            clinic_id: clinicId,
                        });
                    } else {
                        res = await authService.resendOtp({
                            phone: this.phone,
                            purpose: 'registration',
                            clinic_id: clinicId,
                        });
                    }

                    if (res?.otp_debug_code) {
                        sessionStorage.setItem('myclinic_debug_otp', res.otp_debug_code);
                        const inputs = Array.from(document.querySelectorAll('.otp-digit-input'));
                        if (inputs.length === 6) {
                            res.otp_debug_code.split('').forEach((digit, i) => {
                                if (inputs[i]) inputs[i].value = digit;
                            });
                        }
                    }

                    showToast({
                        message: res?.message || t('otp.new_code_sent', 'تم إرسال كود تحقق جديد إلى هاتفك 📩'),
                        type: 'success'
                    });

                    const waitSecs = res?.resend_available_in_seconds || 60;
                    this.startCountdownTimer(waitSecs);
                } catch (error) {
                    showToast({
                        message: error.message || t('otp.resend_error', 'تعذر إعادة إرسال كود التحقق حالياً.'),
                        type: 'error'
                    });
                }
            });
        }
    }

    setupSubmitAction() {
        const submitBtn = document.getElementById('otp-submit-btn');
        const submitText = document.getElementById('otp-submit-text');
        const submitIcon = document.getElementById('otp-submit-icon');
        const inputs = Array.from(document.querySelectorAll('.otp-digit-input'));

        if (submitBtn) {
            submitBtn.addEventListener('click', async () => {
                if (this.isSubmitting) return;

                const code = inputs.map(i => i.value).join('');

                if (code.length < inputs.length) {
                    showToast({
                        message: t('otp.enter_all_digits', `يرجى إدخال جميع أرقام كود التحقق (${inputs.length} أرقام)`, {count: inputs.length}),
                        type: 'warning'
                    });
                    const firstEmpty = inputs.find(i => !i.value) || inputs[0];
                    if (firstEmpty) firstEmpty.focus();
                    return;
                }

                if (!this.phone) {
                    showToast({
                        message: t('otp.phone_missing', 'رقم الهاتف غير متوفر، يرجى إعادة تسجيل الدخول.'),
                        type: 'error'
                    });
                    return;
                }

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
                if (submitText) submitText.textContent = t('otp.verifying', 'جاري التحقق من الرمز...');
                if (submitIcon) {
                    submitIcon.textContent = 'progress_activity';
                    submitIcon.classList.remove('!hidden', 'hidden');
                    submitIcon.style.display = 'inline-block';
                    submitIcon.classList.add('animate-spin');
                }

                try {
                    if (this.flow === 'reset_password') {
                        // Password reset flow: verify code with backend first!
                        const verifyRes = await authService.verifyResetOtp({
                            phone: this.phone,
                            otp_code: code,
                            clinic_id: clinicId,
                        });

                        sessionStorage.setItem('myclinic_reset_otp', code);
                        sessionStorage.setItem('myclinic_reset_clinic_id', String(clinicId));
                        if (verifyRes?.reset_token) {
                            sessionStorage.setItem('myclinic_reset_token', verifyRes.reset_token);
                        }

                        showToast({
                            message: verifyRes?.message || t('otp.code_verified', 'تم تأكيد الكود بنجاح! يرجى إدخال كلمة المرور الجديدة 🔒'),
                            type: 'success'
                        });
                        setTimeout(() => {
                            window.location.href = '/mobile/new-password';
                        }, 500);
                    } else {
                        // Register / Login OTP verification
                        const verifyRes = await authService.registerStep2({
                            phone: this.phone,
                            otp_code: code,
                            clinic_id: clinicId,
                        });

                        // Automatically fulfill any pending workspace join from guest handoff
                        try {
                            await processPendingWorkspaceJoin();
                        } catch (_) {}

                        // Automatically register FCM device token with backend
                        try {
                            await syncDeviceTokenOnAuth();
                        } catch (_) {}

                        showToast({
                            message: verifyRes?.message || t('otp.verified_welcome', 'تم التحقق بنجاح! مرحباً بك 🩺'),
                            type: 'success'
                        });

                        setTimeout(() => {
                            const urlParams = new URLSearchParams(window.location.search);
                            const rawReturnTo = urlParams.get('return_to');
                            let safeReturn = null;
                            if (rawReturnTo) {
                                try {
                                    const parsed = new URL(rawReturnTo, window.location.origin);
                                    if (parsed.origin === window.location.origin && parsed.pathname.startsWith('/mobile/')) {
                                        safeReturn = parsed.pathname + parsed.search;
                                    }
                                } catch (_) {}
                            }

                            if (this.flow === 'register') {
                                const baseTarget = (clinicId && isPositiveInteger(clinicId))
                                    ? `/mobile/complete-profile?clinic_id=${clinicId}`
                                    : '/mobile/complete-profile';
                                const targetUrl = safeReturn
                                    ? `${baseTarget}${baseTarget.includes('?') ? '&' : '?'}return_to=${encodeURIComponent(safeReturn)}`
                                    : baseTarget;
                                window.location.href = targetUrl;
                            } else {
                                if (safeReturn) {
                                    window.location.href = safeReturn;
                                } else {
                                    const targetUrl = (clinicId && isPositiveInteger(clinicId))
                                        ? `/mobile/active-doctor?clinic_id=${clinicId}`
                                        : '/mobile/scan-qr';
                                    window.location.href = targetUrl;
                                }
                            }
                        }, 600);
                    }

                } catch (error) {
                    console.error('[LoginOtpPage] Verification error:', error);
                    let errMessage = error.message;
                    if (error.status === 422 || error.status === 400) {
                        errMessage = error.message || t('otp.invalid_code', 'كود التحقق غير صحيح أو منتهي الصلاحية.');
                    } else if (error.status === 429) {
                        errMessage = t('otp.too_many_attempts', 'تجاوزت الحد المسموح لمحاولات التحقق. يرجى الانتظار دقيقة والمحاولة لاحقاً.');
                    }
                    showToast({
                        message: errMessage || t('otp.invalid_code', 'كود التحقق غير صحيح أو منتهي الصلاحية.'),
                        type: 'error'
                    });
                } finally {
                    this.isSubmitting = false;
                    submitBtn.disabled = false;
                    if (submitText) submitText.textContent = t('otp.btn_submit', 'تأكيد الدخول والمتابعة');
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

export function initLoginOtpPage() {
    const page = new LoginOtpPage();
    page.init();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLoginOtpPage);
} else {
    initLoginOtpPage();
}

document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/login-otp')) {
        initLoginOtpPage();
    }
});

