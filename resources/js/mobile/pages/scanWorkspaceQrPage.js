/**
 * ==============================================================================
 * 📷 scanWorkspaceQrPage.js — Scan Workspace QR & Code Resolution Controller
 * ==============================================================================
 *
 * Handles camera controls simulation, manual code verification, theme toggle,
 * secure workspace resolution (resolveWorkspace), interactive preview card display,
 * and authenticated joining via joinWorkspace().
 */

import { initSimulatorClock } from '../services/simulatorClock.js';
import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { showToast } from '../services/toastManager.js';
import {
    workspaceService,
    isAuthenticated,
    setClinicId,
    getClinicId
} from '../services/apiService.js';
import { platformCamera } from '../services/nativePlatformAdapter.js';

class ScanWorkspaceQrPage {
    constructor() {
        this.isTorchOn = false;
        this.isFrontCamera = false;
        this.resolvedClinic = null;
        this.lastResolvedCode = null;
        this.lastResolvedToken = null;
        this.isScanning = false;
    }

    init() {
        // 1. Initialize Simulator Clock & Theme
        initSimulatorClock();
        initTheme();
        this.setupThemeToggle();

        // 2. Setup Camera Interactive Controls & Real Scanner Trigger
        this.setupCameraControls();
        this.setupScannerTrigger();

        // 3. Setup Manual Code Form with Live API
        this.setupManualCodeForm();

        // 4. Setup Confirm Action CTA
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

    setupScannerTrigger() {
        const targetFrame = document.getElementById('camera-viewfinder-target');
        const viewportContainer = document.getElementById('camera-viewport-container');

        const handleScanClick = (e) => {
            // Avoid triggering when tapping torch or flip camera buttons
            if (e.target.closest('#toggle-torch-btn') || e.target.closest('#switch-camera-btn')) {
                return;
            }
            this.triggerNativeScanner();
        };

        if (targetFrame) {
            targetFrame.addEventListener('click', handleScanClick);
        } else if (viewportContainer) {
            viewportContainer.addEventListener('click', handleScanClick);
        }
    }

    async triggerNativeScanner() {
        if (this.isScanning) return;
        this.isScanning = true;

        showToast({
            message: 'جاري تشغيل ماسح الكاميرا...',
            type: 'info'
        });

        try {
            const result = await platformCamera.scanQr({
                prompt: 'وجه الكاميرا نحو باركود عيادة الطبيب'
            });

            if (result.status === 'unavailable') {
                showToast({
                    message: result.error || 'الماسح الضوئي للكاميرا غير متاح (nativephp/mobile-scanner غير مثبت). يرجى إدخال الكود يدوياً.',
                    type: 'warning'
                });
                const manualInput = document.getElementById('manual-doctor-code-input');
                if (manualInput) {
                    manualInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    manualInput.focus();
                }
                return;
            }

            if (result.status === 'denied') {
                showToast({
                    message: result.error || 'تم رفض إذن الكاميرا. يرجى تفعيل إذن الكاميرا من إعدادات الهاتف.',
                    type: 'error'
                });
                return;
            }

            if (result.status === 'cancelled') {
                showToast({
                    message: 'تم إلغاء عملية المسح الضوئي.',
                    type: 'info'
                });
                return;
            }

            if (result.success && result.code) {
                await this.processScannedCode(result.code);
            } else if (result.error) {
                showToast({
                    message: result.error,
                    type: 'error'
                });
            }
        } catch (_) {
            showToast({
                message: 'حدث خطأ غير متوقع أثناء تشغيل الكاميرا.',
                type: 'error'
            });
        } finally {
            this.isScanning = false;
        }
    }

    async processScannedCode(rawCode) {
        if (!rawCode || typeof rawCode !== 'string') {
            showToast({
                message: 'رمز QR المقروء فارغ أو غير صالح.',
                type: 'error'
            });
            return;
        }

        let cleanCode = rawCode.trim();
        let token = null;

        // If raw code is a full URL containing query parameters
        try {
            if (cleanCode.startsWith('http://') || cleanCode.startsWith('https://')) {
                const parsedUrl = new URL(cleanCode);
                token = parsedUrl.searchParams.get('token');
                cleanCode = parsedUrl.searchParams.get('code')
                    || parsedUrl.searchParams.get('short_code')
                    || cleanCode;
            }
        } catch (_) {
            // Keep cleanCode as-is
        }

        const payload = token ? { token } : { short_code: cleanCode.toUpperCase() };

        showToast({
            message: 'تم التقاط الرمز، جاري التحقق من بيانات العيادة...',
            type: 'info'
        });

        try {
            const res = await workspaceService.resolveWorkspace(payload);
            const clinic = res?.clinic || res?.data?.clinic;

            if (clinic && clinic.id) {
                this.resolvedClinic = clinic;
                this.lastResolvedCode = token ? null : cleanCode.toUpperCase();
                this.lastResolvedToken = token || null;

                showToast({
                    message: `تم التعرف على عيادة (${clinic.name || clinic.doctor_name}) بنجاح! 👨‍⚕️`,
                    type: 'success'
                });

                this.renderPreviewCard(clinic, this.lastResolvedCode);
            } else {
                throw new Error('لم يتم العثور على العيادة المرتبطة بهذا الرمز.');
            }
        } catch (error) {
            const status = error.status || error.response?.status;
            let message = 'رمز QR غير صالح أو منتهي الصلاحية.';

            if (status === 404) {
                message = 'رمز QR غير مرتبط بأي عيادة نشطة.';
            } else if (status === 422) {
                message = 'صيغة رمز QR غير صالحة.';
            } else if (status === 429) {
                message = 'تجاوزت الحد المسموح من المحاولات، يرجى الانتظار قليلاً.';
            } else if (error.message) {
                message = error.message;
            }

            showToast({
                message,
                type: 'error'
            });
        }
    }

    setupManualCodeForm() {
        const form = document.getElementById('manual-code-form');
        const input = document.getElementById('manual-doctor-code-input');
        const submitBtn = document.getElementById('manual-code-submit-btn');

        if (form && input) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const code = input.value.trim().toUpperCase();

                // Validate code format safely without logging secrets
                const codeRegex = /^[A-Z0-9_-]{3,20}$/i;

                if (!code) {
                    input.setAttribute('aria-invalid', 'true');
                    showToast({
                        message: 'يرجى إدخال كود الطبيب أو العيادة',
                        type: 'warning'
                    });
                    input.focus();
                    return;
                }

                if (!codeRegex.test(code)) {
                    input.setAttribute('aria-invalid', 'true');
                    showToast({
                        message: 'صيغة كود العيادة غير صالحة. يجب أن يتكون من 3 إلى 20 حرفاً أو رقماً.',
                        type: 'error'
                    });
                    input.focus();
                    return;
                }

                input.setAttribute('aria-invalid', 'false');
                if (submitBtn) {
                    submitBtn.setAttribute('aria-busy', 'true');
                    submitBtn.disabled = true;
                }

                showToast({
                    message: 'جاري التحقق من كود العيادة...',
                    type: 'info'
                });

                try {
                    const res = await workspaceService.resolveWorkspace({ short_code: code });
                    const clinic = res?.clinic || res?.data?.clinic;

                    if (clinic && clinic.id) {
                        this.resolvedClinic = clinic;
                        this.lastResolvedCode = code;
                        this.lastResolvedToken = null;

                        showToast({
                            message: `تم التعرف على عيادة (${clinic.name || clinic.doctor_name}) بنجاح! 👨‍⚕️`,
                            type: 'success'
                        });

                        // Render preview card dynamically
                        this.renderPreviewCard(clinic, code);

                    } else {
                        throw new Error('لم يتم العثور على العيادة المطلوبة.');
                    }
                } catch (error) {
                    // Safe error mapping without token/secret logging
                    const status = error.status || error.response?.status;
                    let message = 'لم يتم العثور على العيادة، تأكد من الكود وحاول مجدداً.';

                    if (status === 404) {
                        message = 'لم يتم العثور على عيادة مطابقة لهذا الكود.';
                    } else if (status === 422) {
                        message = error.message || 'كود العيادة غير صالح، يرجى التحقق من المدخلات.';
                    } else if (status === 429) {
                        message = 'تجاوزت الحد المسموح من المحاولات، يرجى الانتظار قليلاً.';
                    } else if (status >= 500) {
                        message = 'حدث خطأ في الخادم أثناء التحقق، يرجى المحاولة لاحقاً.';
                    } else if (error.message) {
                        message = error.message;
                    }

                    input.setAttribute('aria-invalid', 'true');
                    showToast({
                        message,
                        type: 'error'
                    });
                } finally {
                    if (submitBtn) {
                        submitBtn.removeAttribute('aria-busy');
                        submitBtn.disabled = false;
                    }
                }
            });
        }
    }

    renderPreviewCard(clinic, code) {
        const previewWrapper = document.getElementById('scanned-doctor-preview-wrapper');
        if (!previewWrapper) return;

        const nameEl = document.getElementById('scanned-doctor-name');
        const specialtyEl = document.getElementById('scanned-doctor-specialty');
        const branchesEl = document.getElementById('scanned-doctor-branches');
        const codeEl = document.getElementById('scanned-doctor-code');
        const avatarEl = document.getElementById('scanned-doctor-avatar');
        const confirmBtn = document.getElementById('confirm-add-doctor-btn');

        if (nameEl) nameEl.textContent = clinic.doctor_name || clinic.name || 'طبيب متخصص';
        if (specialtyEl) specialtyEl.textContent = clinic.specialty || 'عيادة تخصصية';
        if (branchesEl) branchesEl.textContent = this.formatBranches(clinic.branches);
        if (codeEl) codeEl.textContent = code || clinic.short_code || `CLINIC-#${clinic.id}`;

        if (avatarEl && clinic.logo_url) {
            avatarEl.src = clinic.logo_url;
            avatarEl.alt = clinic.doctor_name || clinic.name;
        }

        if (confirmBtn) {
            confirmBtn.setAttribute('data-doctor-id', clinic.id);
            confirmBtn.setAttribute('data-clinic-id', clinic.id);
        }

        previewWrapper.classList.remove('hidden');
        previewWrapper.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    setupConfirmAction() {
        const confirmBtn = document.getElementById('confirm-add-doctor-btn');
        if (!confirmBtn) return;

        confirmBtn.addEventListener('click', async (e) => {
            e.preventDefault();

            if (!this.resolvedClinic || !this.resolvedClinic.id) {
                showToast({
                    message: 'يرجى مسح رمز QR أو إدخال كود العيادة أولاً',
                    type: 'warning'
                });
                return;
            }

            const clinicId = this.resolvedClinic.id;

            // If user is unauthenticated, save context and redirect to login
            if (!isAuthenticated()) {
                setClinicId(clinicId);
                showToast({
                    message: 'يرجى تسجيل الدخول أو إنشاء حساب للانضمام للعيادة',
                    type: 'info'
                });
                setTimeout(() => {
                    window.location.href = `/mobile/login?clinic_id=${clinicId}`;
                }, 500);
                return;
            }

            // Authenticated: Join workspace via API
            const originalContent = confirmBtn.innerHTML;
            confirmBtn.setAttribute('aria-busy', 'true');
            confirmBtn.innerHTML = `
                <span class="inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                <span>جاري الانضمام للعيادة...</span>
            `;

            try {
                const res = await workspaceService.joinWorkspace({
                    short_code: this.lastResolvedCode,
                    token: this.lastResolvedToken,
                });

                if (res && res.success) {
                    setClinicId(clinicId);
                    showToast({
                        message: `تم الانضمام لعيادة (${this.resolvedClinic.name || this.resolvedClinic.doctor_name}) بنجاح! 👨‍⚕️`,
                        type: 'success'
                    });

                    setTimeout(() => {
                        window.location.href = `/mobile/home?clinic_id=${clinicId}`;
                    }, 500);
                } else {
                    throw new Error(res?.message || 'تعذر الانضمام للعيادة حالياً.');
                }
            } catch (err) {
                confirmBtn.removeAttribute('aria-busy');
                confirmBtn.innerHTML = originalContent;

                showToast({
                    message: err.message || 'حدث خطأ أثناء الانضمام للعيادة، حاول مرة أخرى.',
                    type: 'error'
                });
            }
        });
    }

    formatBranches(branches) {
        if (!branches) return 'الفرع الرئيسي';
        if (Array.isArray(branches)) {
            if (branches.length === 0) return 'الفرع الرئيسي';
            return branches.map(b => b.name || b).join(' • ');
        }
        return String(branches);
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

