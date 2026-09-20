/**
 * 📷 Scan Workspace QR Page Controller
 * Handles camera controls simulation, manual code verification, theme toggle, and live workspace resolution.
 */

import { initSimulatorClock } from '../services/simulatorClock.js';
import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { showToast } from '../services/toastManager.js';
import { authService, setClinicId, getClinicId } from '../services/apiService.js';

class ScanWorkspaceQrPage {
    constructor() {
        this.isTorchOn = false;
        this.isFrontCamera = false;
        this.resolvedClinic = null;
    }

    init() {
        // 1. Initialize Simulator Clock
        initSimulatorClock();

        // 2. Initialize Theme Management
        initTheme();
        this.setupThemeToggle();

        // 3. Setup Camera Interactive Controls
        this.setupCameraControls();

        // 4. Setup Manual Code Form with Live API
        this.setupManualCodeForm();

        // 5. Setup Confirm Add Doctor CTA
        this.setupConfirmAction();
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

    setupCameraControls() {
        const torchBtn = document.getElementById('toggle-torch-btn');
        const switchCamBtn = document.getElementById('switch-camera-btn');

        if (torchBtn) {
            torchBtn.addEventListener('click', () => {
                this.isTorchOn = !this.isTorchOn;
                torchBtn.classList.toggle('bg-yellow-500', this.isTorchOn);
                torchBtn.classList.toggle('text-black', this.isTorchOn);
                torchBtn.classList.toggle('bg-white/10', !this.isTorchOn);
                torchBtn.classList.toggle('text-white', !this.isTorchOn);
                showToast({
                    message: this.isTorchOn ? 'تم تشغيل فلاش الكاميرا 💡' : 'تم إيقاف الفلاش',
                    type: 'info'
                });
            });
        }

        if (switchCamBtn) {
            switchCamBtn.addEventListener('click', () => {
                this.isFrontCamera = !this.isFrontCamera;
                showToast({
                    message: this.isFrontCamera ? 'تم التبديل للكاميرا الأمامية 🔄' : 'تم التبديل للكاميرا الخلفية 🔄',
                    type: 'info'
                });
            });
        }
    }

    setupManualCodeForm() {
        const form = document.getElementById('manual-code-form');
        const input = document.getElementById('manual-doctor-code-input');

        if (form && input) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const code = input.value.trim().toUpperCase();

                if (!code) {
                    showToast({
                        message: 'يرجى إدخال كود الطبيب أو العيادة',
                        type: 'warning'
                    });
                    input.focus();
                    return;
                }

                if (code.length < 3) {
                    showToast({
                        message: 'كود الطبيب غير صالح، تأكد من الكود وحاول مجدداً',
                        type: 'error'
                    });
                    return;
                }

                showToast({
                    message: `جاري التحقق من كود الطبيب [${code}]...`,
                    type: 'info'
                });

                try {
                    const res = await authService.resolveWorkspace({ short_code: code });
                    const clinic = res?.clinic || res?.data?.clinic;

                    if (clinic && clinic.id) {
                        this.resolvedClinic = clinic;
                        setClinicId(clinic.id);

                        showToast({
                            message: `تم العثور على عيادة (${clinic.name || clinic.doctor_name}) بنجاح! 👨‍⚕️`,
                            type: 'success'
                        });

                        // Update confirm button target & dataset if present
                        const confirmBtn = document.getElementById('confirm-add-doctor-btn');
                        if (confirmBtn) {
                            confirmBtn.setAttribute('data-doctor-id', clinic.id);
                        }

                        setTimeout(() => {
                            window.location.href = `/mobile/login?clinic_id=${clinic.id}`;
                        }, 800);
                    } else {
                        throw new Error('لم يتم العثور على العيادة المطلوبة.');
                    }
                } catch (error) {
                    console.error('[ScanWorkspaceQrPage] Error:', error);
                    showToast({
                        message: error.message || 'لم يتم العثور على العيادة، تأكد من الكود وحاول مجدداً.',
                        type: 'error'
                    });
                }
            });
        }
    }

    setupConfirmAction() {
        const confirmBtn = document.getElementById('confirm-add-doctor-btn');
        if (confirmBtn) {
            confirmBtn.addEventListener('click', (e) => {
                const doctorId = confirmBtn.getAttribute('data-doctor-id') || getClinicId();
                setClinicId(doctorId);
                window.location.href = `/mobile/login?clinic_id=${doctorId}`;
            });
        }
    }
}

export function initScanWorkspaceQrPage() {
    const page = new ScanWorkspaceQrPage();
    page.init();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initScanWorkspaceQrPage);
} else {
    initScanWorkspaceQrPage();
}

document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/scan-qr')) {
        initScanWorkspaceQrPage();
    }
});

