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
        this.isSwitchingCamera = false;
        this.scanSequence = 0;
        this.isInitialized = false;
    }

    init() {
        if (this.isInitialized) return;
        this.isInitialized = true;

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

        // Opened from a clinic QR scanned with the phone camera (dlinic://join-workspace?code=…):
        // check that code straight away instead of opening the camera.
        const linkedCode = new URLSearchParams(window.location.search).get('code');
        const manualForm = document.getElementById('manual-code-form');
        const manualInput = document.getElementById('manual-doctor-code-input');
        if (linkedCode && manualForm && manualInput) {
            manualInput.value = linkedCode.trim().slice(0, 50);
            manualForm.requestSubmit ? manualForm.requestSubmit() : manualForm.dispatchEvent(new Event('submit', { cancelable: true }));
            return;
        }

        // 5. Automatically start live camera scanner on page open
        setTimeout(() => {
            this.triggerNativeScanner();
        }, 200);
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

                // Front camera does not have a hardware torch
                if (this.isFrontCamera) {
                    showToast({
                        message: t('scan_qr.torch_unsupported', 'الفلاش غير مدعوم على هذه الكاميرا'),
                        type: 'warning'
                    });
                    return;
                }

                this.isTorchOn = !this.isTorchOn;
                torchBtn.classList.toggle('bg-yellow-500', this.isTorchOn);
                torchBtn.classList.toggle('text-black', this.isTorchOn);
                torchBtn.classList.toggle('bg-white/10', !this.isTorchOn);
                torchBtn.classList.toggle('text-white', !this.isTorchOn);

                const torchSuccess = await platformCamera.setTorch(this.isTorchOn);
                if (!torchSuccess && this.isTorchOn) {
                    // Revert visual toggle if hardware doesn't support torch
                    this.isTorchOn = false;
                    torchBtn.classList.remove('bg-yellow-500', 'text-black');
                    torchBtn.classList.add('bg-white/10', 'text-white');
                    showToast({
                        message: t('scan_qr.torch_unsupported', 'الفلاش غير مدعوم على هذه الكاميرا'),
                        type: 'warning'
                    });
                }
            });
        }

        if (switchCamBtn) {
            switchCamBtn.addEventListener('click', async (e) => {
                e.stopPropagation();
                if (this.isSwitchingCamera) return;
                this.isSwitchingCamera = true;

                // Visual button rotation
                switchCamBtn.classList.add('transition-transform', 'duration-300', 'rotate-180');
                setTimeout(() => switchCamBtn.classList.remove('rotate-180'), 350);

                this.isFrontCamera = !this.isFrontCamera;

                // Reset torch state if on
                if (this.isTorchOn) {
                    this.isTorchOn = false;
                    if (torchBtn) {
                        torchBtn.classList.remove('bg-yellow-500', 'text-black');
                        torchBtn.classList.add('bg-white/10', 'text-white');
                    }
                }

                // Cleanly release active camera before opening the other sensor
                platformCamera.stopScanning();
                this.isScanning = false;

                // Brief delay to let Android camera driver release the sensor
                await new Promise((r) => setTimeout(r, 200));

                // Launch new camera stream without awaiting indefinite scan completion
                this.triggerNativeScanner();

                // Unlock switch button after debounce
                setTimeout(() => {
                    this.isSwitchingCamera = false;
                }, 400);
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
            if (!this.isScanning) {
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
        this.updateCameraBadge('TAP TO SCAN', false);
        const video = document.getElementById('camera-preview-video');
        if (video) video.classList.add('hidden');
        const placeholderIcon = document.getElementById('camera-placeholder-icon');
        if (placeholderIcon) placeholderIcon.classList.remove('opacity-0');
        const laserLine = document.getElementById('camera-laser-line');
        if (laserLine) laserLine.classList.remove('qr-laser-active');
    }

    updateCameraBadge(text, isActive = false) {
        const badge = document.getElementById('camera-status-badge');
        if (badge) {
            badge.textContent = text;
            badge.classList.toggle('text-clinic-primary', isActive);
            badge.classList.toggle('border-clinic-primary/40', isActive);
            badge.classList.toggle('text-slate-300', !isActive);
            badge.classList.toggle('border-white/10', !isActive);
        }
    }

    async triggerNativeScanner() {
        if (this.isScanning) return;
        this.isScanning = true;
        const currentSeq = ++this.scanSequence;

        this.updateCameraBadge('AUTO-DETECT ACTIVE', true);

        const video = document.getElementById('camera-preview-video');
        if (video) video.classList.remove('hidden');

        const laserLine = document.getElementById('camera-laser-line');
        if (laserLine) laserLine.classList.add('qr-laser-active');

        const boxEl = document.getElementById('qr-bounding-box');
        if (boxEl) {
            boxEl.classList.remove('opacity-100', 'scale-100');
            boxEl.classList.add('opacity-0', 'scale-95');
        }

        try {
            const result = await platformCamera.scanQr({
                videoElement: video,
                facingMode: this.isFrontCamera ? 'user' : 'environment',
                prompt: t('scan_qr.camera_instructions', 'وجه الكاميرا نحو باركود عيادة الطبيب')
            });

            if (this.scanSequence !== currentSeq) {
                return;
            }

            if (result.status === 'unsupported') {
                this.updateCameraBadge('CAMERA UNSUPPORTED', false);
                if (video) video.classList.add('hidden');
                if (laserLine) laserLine.classList.remove('qr-laser-active');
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
                if (laserLine) laserLine.classList.remove('qr-laser-active');
                showToast({
                    message: result.error || t('scan_qr.camera_denied', 'تم رفض إذن الكاميرا. يرجى تفعيل إذن الكاميرا من إعدادات المتصفح أو الهاتف.'),
                    type: 'error'
                });
                return;
            }

            if (result.status === 'cancelled') {
                if (this.isSwitchingCamera) {
                    return;
                }
                this.updateCameraBadge('TAP TO SCAN', false);
                if (video) video.classList.add('hidden');
                if (laserLine) laserLine.classList.remove('qr-laser-active');
                return;
            }

            if (result.success && result.code) {
                this.updateCameraBadge('QR DETECTED', true);
                this.highlightDetectedQr(result.box);

                // Give user smooth visual feedback of the locked bounding box
                await new Promise(r => setTimeout(r, 400));

                if (video) video.classList.add('hidden');
                if (boxEl) {
                    boxEl.classList.remove('opacity-100', 'scale-100');
                    boxEl.classList.add('opacity-0', 'scale-95');
                }
                if (laserLine) laserLine.classList.remove('qr-laser-active');
                await this.processScannedCode(result.code);
            } else if (result.error) {
                this.updateCameraBadge('ERROR', false);
                if (video) video.classList.add('hidden');
                if (laserLine) laserLine.classList.remove('qr-laser-active');
                showToast({
                    message: result.error,
                    type: 'error'
                });
            }
        } catch (_) {
            if (this.scanSequence !== currentSeq) {
                return;
            }
            this.updateCameraBadge('ERROR', false);
            if (video) video.classList.add('hidden');
            if (laserLine) laserLine.classList.remove('qr-laser-active');
            showToast({
                message: t('scan_qr.camera_error', 'حدث خطأ غير متوقع أثناء تشغيل الكاميرا.'),
                type: 'error'
            });
        } finally {
            if (this.scanSequence === currentSeq) {
                this.isScanning = false;
            }
        }
    }

    highlightDetectedQr(box) {
        const boxEl = document.getElementById('qr-bounding-box');
        const container = document.getElementById('camera-viewport-container');
        const laserLine = document.getElementById('camera-laser-line');
        if (laserLine) laserLine.classList.remove('qr-laser-active');

        if (!boxEl || !container) return;

        if (box && box.videoWidth && box.videoHeight && box.width > 0 && box.height > 0) {
            const cWidth = container.clientWidth;
            const cHeight = container.clientHeight;

            const videoRatio = box.videoWidth / box.videoHeight;
            const containerRatio = cWidth / cHeight;

            let renderW, renderH, offsetX, offsetY;
            if (containerRatio > videoRatio) {
                renderW = cWidth;
                renderH = cWidth / videoRatio;
                offsetX = 0;
                offsetY = (cHeight - renderH) / 2;
            } else {
                renderH = cHeight;
                renderW = cHeight * videoRatio;
                offsetX = (cWidth - renderW) / 2;
                offsetY = 0;
            }

            const scaleX = renderW / box.videoWidth;
            const scaleY = renderH / box.videoHeight;

            const top = Math.max(54, Math.min(cHeight - 70, offsetY + (box.y * scaleY)));
            const left = Math.max(16, Math.min(cWidth - 70, offsetX + (box.x * scaleX)));
            const width = Math.min(cWidth - left - 16, Math.max(60, box.width * scaleX));
            const height = Math.min(cHeight - top - 54, Math.max(60, box.height * scaleY));

            boxEl.style.top = `${top}px`;
            boxEl.style.left = `${left}px`;
            boxEl.style.width = `${width}px`;
            boxEl.style.height = `${height}px`;
        } else {
            // Default center highlight box if coordinates were unavailable
            boxEl.style.top = '25%';
            boxEl.style.left = '15%';
            boxEl.style.width = '70%';
            boxEl.style.height = '50%';
        }

        boxEl.classList.remove('opacity-0', 'scale-95');
        boxEl.classList.add('opacity-100', 'scale-100');
    }

    parseScannedCode(rawCode) {
        if (!rawCode || typeof rawCode !== 'string') {
            return { valid: false, error: t('scan_qr.code_empty', 'رمز QR المقروء فارغ أو غير صالح.') };
        }

        const trimmed = rawCode.trim();
        if (!trimmed) {
            return { valid: false, error: t('scan_qr.code_empty', 'رمز QR المقروء فارغ.') };
        }

        const invalidScheme = () => ({
            valid: false,
            error: t('scan_qr.scheme_unauthorized', 'مخطط الرابط غير مدعوم أو غير مصرح به.')
        });
        const invalidPath = () => ({
            valid: false,
            error: t('scan_qr.path_not_join', 'مسار الرابط غير مخصص للانضمام إلى مساحة العمل (join-workspace).')
        });
        const invalidUrl = () => ({
            valid: false,
            error: t('scan_qr.no_valid_code_in_url', 'رابط QR غير معروف أو لا يحتوي على رمز عيادة صالح.')
        });

        // 1. Try URL / Deep Link parsing. Only the official app schemes and the
        // trusted web host may carry workspace credentials.
        const schemeMatch = trimmed.match(/^([a-zA-Z][a-zA-Z0-9+.-]*):/);
        if (schemeMatch) {
            const scheme = schemeMatch[1].toLowerCase();
            if (!['myclinicapp', 'dlinic', 'http', 'https'].includes(scheme)) {
                return invalidScheme();
            }

            let parsedUrl;
            try {
                parsedUrl = new URL(trimmed);
            } catch (_) {
                return invalidUrl();
            }

            let isTrustedWorkspaceUrl = false;
            if (scheme === 'myclinicapp' || scheme === 'dlinic') {
                // In custom app links, the authority is the action name:
                // myclinicapp://join-workspace?... . Require an exact match.
                isTrustedWorkspaceUrl = parsedUrl.hostname === 'join-workspace'
                    && parsedUrl.pathname.replace(/^\/+|\/+$/g, '') === '';
                if (!isTrustedWorkspaceUrl) return invalidPath();
            } else {
                const currentHost = typeof window !== 'undefined' && window.location
                    ? String(window.location.hostname || '').toLowerCase()
                    : '';
                const allowedHosts = new Set(['localhost', '127.0.0.1', '::1']);
                if (currentHost) allowedHosts.add(currentHost);

                const hostname = parsedUrl.hostname.toLowerCase();
                const pathSegments = parsedUrl.pathname.split('/').filter(Boolean);
                isTrustedWorkspaceUrl = allowedHosts.has(hostname)
                    && pathSegments.length === 1
                    && pathSegments[0] === 'join-workspace';

                if (!allowedHosts.has(hostname)) {
                    return {
                        valid: false,
                        error: t('scan_qr.untrusted_host', 'النطاق الخارجي للرابط غير موثوق أو غير مصرح به.')
                    };
                }
                if (!isTrustedWorkspaceUrl) return invalidPath();
            }

            const token = parsedUrl.searchParams.get('token');
            let code = parsedUrl.searchParams.get('code') || parsedUrl.searchParams.get('short_code');
            // QR payloads sometimes contain an unencoded # in the short code.
            // URL treats that suffix as a fragment, so restore it only for the
            // explicit code parameter (never for tokens).
            const queryIndex = trimmed.indexOf('?');
            const hashIndex = trimmed.indexOf('#', queryIndex + 1);
            if (code && queryIndex !== -1 && hashIndex > queryIndex) {
                const rawQuery = trimmed.slice(queryIndex + 1, hashIndex);
                if (/(^|&)(code|short_code)=/i.test(rawQuery) && parsedUrl.hash) {
                    code += parsedUrl.hash;
                }
            }
            if (token && token.trim()) return { valid: true, type: 'token', value: token.trim() };
            if (code && code.trim()) return { valid: true, type: 'short_code', value: code.trim() };
            return invalidUrl();
        }

        // 2. Direct alphanumeric token (32-64 chars)
        if (/^[A-Za-z0-9]{32,64}$/.test(trimmed)) {
            return { valid: true, type: 'token', value: trimmed };
        }

        // 3. Direct short code matching Backend regex: ^[\p{L}\p{N}\s#-]+$ max 50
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
                        message: t('scan_qr.join_success', 'تم الانضمام إلى :clinic بنجاح', {clinic: clinicName, name: clinicName}),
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

let activeScanPageInstance = null;

export function initScanWorkspaceQrPage() {
    if (activeScanPageInstance && activeScanPageInstance.isInitialized) {
        return activeScanPageInstance;
    }
    if (!activeScanPageInstance) {
        activeScanPageInstance = new ScanWorkspaceQrPage();
    }
    activeScanPageInstance.init();
    if (typeof window !== 'undefined') {
        window.__scanPage = activeScanPageInstance;
    }
    return activeScanPageInstance;
}

if (typeof document !== 'undefined') {
    document.addEventListener?.('mobile:navigated', () => {
        if (typeof window !== 'undefined' && window.location?.pathname?.includes('/scan-qr')) {
            initScanWorkspaceQrPage();
        }
    });
}

