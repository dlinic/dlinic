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
import { t } from '../services/i18n.js';

export class ScanWorkspaceQrPage {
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
            torchBtn.addEventListener('click', async (e) => {
                e.stopPropagation();
                this.isTorchOn = !this.isTorchOn;
                torchBtn.classList.toggle('bg-yellow-500', this.isTorchOn);
                torchBtn.classList.toggle('text-black', this.isTorchOn);
                torchBtn.classList.toggle('bg-white/10', !this.isTorchOn);
                torchBtn.classList.toggle('text-white', !this.isTorchOn);

                const torchSuccess = await platformCamera.setTorch(this.isTorchOn);
                showToast({
                    message: this.isTorchOn
                        ? (torchSuccess
                            ? t('scan_qr.torch_on', 'تم تشغيل فلاش الكاميرا 💡')
                            : t('scan_qr.torch_unsupported', 'الفلاش غير مدعوم على هذه الكاميرا'))
                        : t('scan_qr.torch_off', 'تم إيقاف الفلاش'),
                    type: 'info'
                });
            });
        }

        if (switchCamBtn) {
            switchCamBtn.addEventListener('click', async (e) => {
                e.stopPropagation();
                this.isFrontCamera = !this.isFrontCamera;
                showToast({
                    message: this.isFrontCamera
                        ? t('scan_qr.camera_switched_front', 'تم التبديل للكاميرا الأمامية 🔄')
                        : t('scan_qr.camera_switched_back', 'تم التبديل للكاميرا الخلفية 🔄'),
                    type: 'info'
                });

                // If camera is currently actively streaming, restart with the new facingMode
                if (this.isScanning) {
                    platformCamera.stopScanning();
                    this.isScanning = false;
                    await this.triggerNativeScanner();
                }
            });
        }

        // Cleanup camera stream on page navigation or hide
        if (typeof window !== 'undefined' && typeof window.addEventListener === 'function') {
            window.addEventListener('pagehide', () => platformCamera.stopScanning());
            window.addEventListener('beforeunload', () => platformCamera.stopScanning());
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
            if (this.isScanning) {
                this.stopCurrentScan();
            } else {
                this.triggerNativeScanner();
            }
        };

        if (targetFrame) {
            targetFrame.addEventListener('click', handleScanClick);
        } else if (viewportContainer) {
            viewportContainer.addEventListener('click', handleScanClick);
        }
    }

    stopCurrentScan() {
        platformCamera.stopScanning();
        this.isScanning = false;
        this.updateCameraBadge('AUTO-DETECT ACTIVE', false);
        const video = document.getElementById('camera-preview-video');
        if (video) video.classList.add('hidden');
        showToast({
            message: t('scan_qr.camera_stopped', 'تم إيقاف الكاميرا.'),
            type: 'info'
        });
    }

    updateCameraBadge(text, isActive = false) {
        const badge = document.getElementById('camera-status-badge');
        if (badge) {
            badge.textContent = text;
            badge.classList.toggle('text-emerald-400', isActive);
            badge.classList.toggle('border-emerald-500/40', isActive);
            badge.classList.toggle('text-slate-300', !isActive);
            badge.classList.toggle('border-white/10', !isActive);
        }
    }

    async triggerNativeScanner() {
        if (this.isScanning) return;
        this.isScanning = true;

        this.updateCameraBadge('CONNECTING CAMERA...', true);
        showToast({
            message: t('scan_qr.camera_starting', 'جاري تشغيل ماسح الكاميرا...'),
            type: 'info'
        });

        const video = document.getElementById('camera-preview-video');
        if (video) video.classList.remove('hidden');

        try {
            const result = await platformCamera.scanQr({
                videoElement: video,
                facingMode: this.isFrontCamera ? 'user' : 'environment',
                prompt: t('scan_qr.camera_instructions', 'وجه الكاميرا نحو باركود عيادة الطبيب')
            });

            if (result.status === 'unsupported') {
                this.updateCameraBadge('CAMERA UNSUPPORTED', false);
                if (video) video.classList.add('hidden');
                showToast({
                    message: result.error || t('scan_qr.camera_unsupported', 'الماسح الضوئي للكاميرا غير مدعوم في هذا المتصفح. يرجى إدخال الكود يدوياً.'),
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
                this.updateCameraBadge('PERMISSION DENIED', false);
                if (video) video.classList.add('hidden');
                showToast({
                    message: result.error || t('scan_qr.camera_denied', 'تم رفض إذن الكاميرا. يرجى تفعيل إذن الكاميرا من إعدادات المتصفح أو الهاتف.'),
                    type: 'error'
                });
                return;
            }

            if (result.status === 'cancelled') {
                this.updateCameraBadge('AUTO-DETECT ACTIVE', false);
                if (video) video.classList.add('hidden');
                showToast({
                    message: t('scan_qr.camera_cancelled', 'تم إلغاء عملية المسح الضوئي.'),
                    type: 'info'
                });
                return;
            }

            if (result.success && result.code) {
                this.updateCameraBadge('QR DETECTED ✓', true);
                if (video) video.classList.add('hidden');
                await this.processScannedCode(result.code);
            } else if (result.error) {
                this.updateCameraBadge('ERROR', false);
                if (video) video.classList.add('hidden');
                showToast({
                    message: result.error,
                    type: 'error'
                });
            }
        } catch (_) {
            this.updateCameraBadge('ERROR', false);
            if (video) video.classList.add('hidden');
            showToast({
                message: t('scan_qr.camera_error', 'حدث خطأ غير متوقع أثناء تشغيل الكاميرا.'),
                type: 'error'
            });
        } finally {
            this.isScanning = false;
        }
    }

    parseScannedCode(rawCode) {
        if (!rawCode || typeof rawCode !== 'string') {
            return { valid: false, error: t('scan_qr.code_empty', 'رمز QR المقروء فارغ أو غير صالح.') };
        }

        const trimmed = rawCode.trim();
        if (!trimmed) {
            return { valid: false, error: t('scan_qr.code_empty', 'رمز QR المقروء فارغ.') };
        }

        // Detect if input has a URI scheme (e.g. scheme:...)
        const schemeMatch = trimmed.match(/^([a-zA-Z][a-zA-Z0-9+.-]*):/);

        if (schemeMatch) {
            const scheme = schemeMatch[1].toLowerCase();
            const ALLOWED_SCHEMES = ['myclinicapp', 'dlinic', 'http', 'https'];

            // Strictly reject unknown or dangerous schemes (javascript:, data:, file:, etc.)
            if (!ALLOWED_SCHEMES.includes(scheme)) {
                return { valid: false, error: t('scan_qr.scheme_unauthorized', 'مخطط الرابط غير مدعوم أو غير مصرح به.') };
            }

            try {
                let token = null;
                let code = null;
                let parsedUrl = null;

                try {
                    parsedUrl = new URL(trimmed);
                    token = parsedUrl.searchParams.get('token');
                    code = parsedUrl.searchParams.get('code') || parsedUrl.searchParams.get('short_code');
                    if (code && parsedUrl.hash) {
                        code = `${code}${parsedUrl.hash}`;
                    }
                } catch (_) {
                    // Fallback URL parameter parsing for custom non-standard URI schemes
                    const qIdx = trimmed.indexOf('?');
                    if (qIdx !== -1) {
                        const params = new URLSearchParams(trimmed.substring(qIdx));
                        token = params.get('token');
                        code = params.get('code') || params.get('short_code');
                    }
                }

                // For custom schemes (myclinicapp and dlinic), verify exact path segment or host targets join-workspace
                const isCustomScheme = scheme === 'myclinicapp' || scheme === 'dlinic';
                if (isCustomScheme) {
                    let hasJoinWorkspace = false;
                    if (parsedUrl) {
                        const host = (parsedUrl.host || '').toLowerCase();
                        const pathSegments = (parsedUrl.pathname || '').toLowerCase().split('/').filter(Boolean);
                        hasJoinWorkspace = host === 'join-workspace' || pathSegments.includes('join-workspace');
                    } else {
                        const withoutScheme = trimmed.split('?')[0].replace(/^([a-zA-Z][a-zA-Z0-9+.-]*):(\/\/)?/i, '').toLowerCase();
                        const fallbackSegments = withoutScheme.split('/').filter(Boolean);
                        hasJoinWorkspace = fallbackSegments.includes('join-workspace');
                    }

                    if (!hasJoinWorkspace) {
                        return { valid: false, error: t('scan_qr.path_not_join', 'مسار الرابط غير مخصص للانضمام إلى مساحة العمل (join-workspace).') };
                    }
                }

                // For http and https schemes: Strictly restrict to same origin/hostname with trusted join-workspace full path segment
                const isHttpScheme = scheme === 'http' || scheme === 'https';
                if (isHttpScheme) {
                    if (!parsedUrl) {
                        return { valid: false, error: t('scan_qr.invalid_url', 'صيغة رابط HTTP غير صالحة.') };
                    }

                    const appHostname = (typeof window !== 'undefined' && window.location?.hostname)
                        ? window.location.hostname.toLowerCase()
                        : '';
                    const urlHostname = (parsedUrl.hostname || '').toLowerCase();

                    // Trusted hostnames: strictly matching application hostname or local development
                    const isTrustedHost = (appHostname && urlHostname === appHostname) ||
                        urlHostname === 'localhost' ||
                        urlHostname === '127.0.0.1';

                    if (!isTrustedHost) {
                        return { valid: false, error: t('scan_qr.untrusted_host', 'النطاق الخارجي للرابط غير موثوق أو غير مصرح به.') };
                    }

                    const pathSegments = (parsedUrl.pathname || '').toLowerCase().split('/').filter(Boolean);
                    if (!pathSegments.includes('join-workspace')) {
                        return { valid: false, error: t('scan_qr.path_not_join', 'مسار الرابط غير مخصص للانضمام إلى مساحة العمل (join-workspace).') };
                    }
                }

                if (token && token.trim()) {
                    return { valid: true, type: 'token', value: token.trim() };
                }

                if (code && code.trim()) {
                    return { valid: true, type: 'short_code', value: code.trim() };
                }

                // If it is an allowed URL but has no token or code query param, NEVER send the full URL as short_code!
                return { valid: false, error: t('scan_qr.no_valid_code_in_url', 'رابط QR غير معروف أو لا يحتوي على رمز عيادة صالح.') };
            } catch (_) {
                return { valid: false, error: t('scan_qr.invalid_qr_url', 'صيغة رابط QR غير صالحة.') };
            }
        }

        // Plain string (not a URL/URI)
        // If alphanumeric token (e.g. 32-64 chars):
        if (/^[A-Za-z0-9]{32,64}$/.test(trimmed)) {
            return { valid: true, type: 'token', value: trimmed };
        }

        // Otherwise short_code matching Backend regex: ^[\p{L}\p{N}\s#-]+$ max 50
        if (/^[\p{L}\p{N}\s#-]{1,50}$/u.test(trimmed)) {
            return { valid: true, type: 'short_code', value: trimmed };
        }

        return { valid: false, error: t('scan_qr.unsupported_characters', 'رمز QR غير صالح أو يحتوي على أحرف غير مدعومة.') };
    }

    async processScannedCode(rawCode) {
        const parsed = this.parseScannedCode(rawCode);
        if (!parsed.valid) {
            showToast({
                message: parsed.error || t('scan_qr.code_empty', 'رمز QR المقروء فارغ أو غير صالح.'),
                type: 'error'
            });
            return;
        }

        const payload = parsed.type === 'token'
            ? { token: parsed.value }
            : { short_code: parsed.value };

        showToast({
            message: t('scan_qr.code_captured', 'تم التقاط الرمز، جاري التحقق من بيانات العيادة...'),
            type: 'info'
        });

        try {
            const res = await workspaceService.resolveWorkspace(payload);
            const clinic = res?.clinic || res?.data?.clinic;

            if (clinic && clinic.id) {
                this.resolvedClinic = clinic;
                this.lastResolvedCode = parsed.type === 'short_code' ? parsed.value : null;
                this.lastResolvedToken = parsed.type === 'token' ? parsed.value : null;

                const clinicName = clinic.name || clinic.doctor_name || '';
                showToast({
                    message: t('scan_qr.clinic_recognized_toast', 'تم التعرف على العيادة: :clinic', {clinic: clinicName, name: clinicName}),
                    type: 'success'
                });

                this.renderPreviewCard(clinic, this.lastResolvedCode || clinic.short_code);
            } else {
                throw new Error(t('scan_qr.clinic_not_found', 'لم يتم العثور على العيادة المرتبطة بهذا الرمز.'));
            }
        } catch (error) {
            const status = error.status || error.response?.status;
            let message = t('scan_qr.invalid_or_expired', 'رمز QR غير صالح أو منتهي الصلاحية.');

            if (status === 404) {
                message = t('scan_qr.qr_not_linked', 'رمز QR غير مرتبط بأي عيادة نشطة.');
            } else if (status === 422) {
                message = t('scan_qr.qr_format_invalid', 'صيغة رمز QR غير صالحة.');
            } else if (status === 429) {
                message = t('scan_qr.too_many_attempts', 'تجاوزت الحد المسموح من المحاولات، يرجى الانتظار قليلاً.');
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
                const code = input.value.trim();

                // Validate code format matching Backend ResolveWorkspaceQrRequest: max 50, Unicode letters, numbers, spaces, #, -
                const codeRegex = /^[\p{L}\p{N}\s#-]{1,50}$/u;

                if (!code) {
                    input.setAttribute('aria-invalid', 'true');
                    showToast({
                        message: t('scan_qr.enter_code_warning', 'يرجى إدخال كود الطبيب أو العيادة'),
                        type: 'warning'
                    });
                    input.focus();
                    return;
                }

                if (!codeRegex.test(code)) {
                    input.setAttribute('aria-invalid', 'true');
                    showToast({
                        message: t('scan_qr.invalid_code_format', 'صيغة كود العيادة غير صالحة. يجب ألا يتجاوز 50 حرفاً ويحتوي فقط على حروف، أرقام، مسافات، أو علامات - و #.'),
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
                    message: t('scan_qr.verifying_code', 'جاري التحقق من كود العيادة...'),
                    type: 'info'
                });

                try {
                    const res = await workspaceService.resolveWorkspace({ short_code: code });
                    const clinic = res?.clinic || res?.data?.clinic;

                    if (clinic && clinic.id) {
                        this.resolvedClinic = clinic;
                        this.lastResolvedCode = code;
                        this.lastResolvedToken = null;

                        const clinicName = clinic.name || clinic.doctor_name || '';
                        showToast({
                            message: t('scan_qr.clinic_recognized_toast', 'تم التعرف على العيادة: :clinic', {clinic: clinicName, name: clinicName}),
                            type: 'success'
                        });

                        // Render preview card dynamically
                        this.renderPreviewCard(clinic, code);

                    } else {
                        throw new Error(t('scan_qr.clinic_not_found', 'لم يتم العثور على العيادة المطلوبة.'));
                    }
                } catch (error) {
                    const status = error.status || error.response?.status;
                    let message = t('scan_qr.clinic_not_found_retry', 'لم يتم العثور على العيادة، تأكد من الكود وحاول مجدداً.');

                    if (status === 404) {
                        message = t('scan_qr.no_matching_clinic', 'لم يتم العثور على عيادة مطابقة لهذا الكود.');
                    } else if (status === 422) {
                        message = error.message || t('scan_qr.invalid_code_input', 'كود العيادة غير صالح، يرجى التحقق من المدخلات.');
                    } else if (status === 429) {
                        message = t('scan_qr.too_many_attempts', 'تجاوزت الحد المسموح من المحاولات، يرجى الانتظار قليلاً.');
                    } else if (status >= 500) {
                        message = t('scan_qr.server_error', 'حدث خطأ في الخادم أثناء التحقق، يرجى المحاولة لاحقاً.');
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

        if (nameEl) nameEl.textContent = clinic.doctor_name || clinic.name || t('workspaces.specialist_doctor', 'طبيب متخصص');
        if (specialtyEl) specialtyEl.textContent = clinic.specialty || t('workspaces.specialized_clinic', 'عيادة تخصصية');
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
                    message: t('scan_qr.scan_or_enter_first', 'يرجى مسح رمز QR أو إدخال كود العيادة أولاً'),
                    type: 'warning'
                });
                return;
            }

            const clinic = this.resolvedClinic;
            const clinicId = clinic.id;

            // If user is unauthenticated, save context in sessionStorage and redirect to login
            if (!isAuthenticated()) {
                const pendingContext = {
                    clinic_id: clinicId,
                    token: this.lastResolvedToken || null,
                    short_code: this.lastResolvedCode || null,
                    timestamp: Date.now()
                };
                try {
                    if (typeof sessionStorage !== 'undefined') {
                        sessionStorage.setItem('myclinic_pending_workspace_join', JSON.stringify(pendingContext));
                    }
                } catch (_) {}

                // Clear resolved credentials immediately to avoid in-memory lingering
                this.lastResolvedToken = null;
                this.lastResolvedCode = null;

                setClinicId(clinicId);
                showToast({
                    message: t('scan_qr.login_to_join', 'يرجى تسجيل الدخول أو إنشاء حساب للانضمام للعيادة'),
                    type: 'info'
                });
                setTimeout(() => {
                    // Do NOT put sensitive token in URL!
                    window.location.href = `/mobile/login?clinic_id=${clinicId}`;
                }, 500);
                return;
            }

            // Authenticated: Join workspace via API
            const originalContent = confirmBtn.innerHTML;
            confirmBtn.setAttribute('aria-busy', 'true');
            confirmBtn.innerHTML = `
                <span class="inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                <span>${t('scan_qr.joining_clinic', 'جاري الانضمام للعيادة...')}</span>
            `;

            const codeToJoin = this.lastResolvedCode;
            const tokenToJoin = this.lastResolvedToken;

            try {
                const res = await workspaceService.joinWorkspace({
                    short_code: codeToJoin,
                    token: tokenToJoin,
                    clinic_id: clinicId,
                });

                // Clear resolved credentials immediately after join attempt
                this.lastResolvedToken = null;
                this.lastResolvedCode = null;
                this.resolvedClinic = null;

                if (res && res.success) {
                    setClinicId(clinicId);
                    const clinicName = clinic.name || clinic.doctor_name || t('workspaces.patient', 'الطبيب');
                    showToast({
                        message: t('scan_qr.join_success', 'تم الانضمام إلى :clinic بنجاح 🏥', {clinic: clinicName, name: clinicName}),
                        type: 'success'
                    });

                    setTimeout(() => {
                        window.location.href = `/mobile/home?clinic_id=${clinicId}`;
                    }, 500);
                } else {
                    throw new Error(res?.message || t('scan_qr.join_failed', 'تعذر الانضمام للعيادة حالياً.'));
                }
            } catch (err) {
                // Clear resolved credentials on failure as well
                this.lastResolvedToken = null;
                this.lastResolvedCode = null;

                confirmBtn.removeAttribute('aria-busy');
                confirmBtn.innerHTML = originalContent;

                showToast({
                    message: err.message || t('scan_qr.join_error', 'حدث خطأ أثناء الانضمام للعيادة، حاول مرة أخرى.'),
                    type: 'error'
                });
            }
        });
    }

    formatBranches(branches) {
        if (!branches) return t('workspaces.main_branch', 'الفرع الرئيسي');
        if (Array.isArray(branches)) {
            if (branches.length === 0) return t('workspaces.main_branch', 'الفرع الرئيسي');
            return branches.map(b => b.name || b).join(' • ');
        }
        return String(branches);
    }
}

export function initScanWorkspaceQrPage() {
    const page = new ScanWorkspaceQrPage();
    page.init();
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener?.('DOMContentLoaded', initScanWorkspaceQrPage);
    } else if (typeof window !== 'undefined' && window.location?.pathname?.includes('/scan-qr')) {
        initScanWorkspaceQrPage();
    }

    document.addEventListener?.('mobile:navigated', () => {
        if (typeof window !== 'undefined' && window.location?.pathname?.includes('/scan-qr')) {
            initScanWorkspaceQrPage();
        }
    });
}

