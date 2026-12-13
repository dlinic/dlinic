/**
 * ==============================================================================
 * 📱 nativePlatformAdapter.js — NativePHP Mobile Platform & Hardware Adapter
 * ==============================================================================
 *
 * Real in-WebView camera scanner powered by @zxing/browser (MIT License).
 * Provides truthful hardware access, single-delivery guarantee, active controls
 * cancellation, and local client-side QR decoding with zero network overhead.
 */

import { t } from './i18n.js';

/**
 * Checks if the current execution context is running inside NativePHP mobile runtime.
 * @returns {boolean}
 */
export function isNativePlatform() {
    if (typeof window === 'undefined') return false;
    return Boolean(
        window.__nativephp ||
        (typeof document !== 'undefined' && document.querySelector('meta[name="nativephp"]') !== null)
    );
}

/**
 * Platform Storage Interface
 * Uses localStorage in web/browser runtime.
 */
export const platformStorage = {
    async get(key) {
        if (typeof localStorage !== 'undefined') {
            return localStorage.getItem(key);
        }
        return null;
    },

    async set(key, value) {
        if (typeof localStorage !== 'undefined') {
            localStorage.setItem(key, String(value));
        }
    },

    async remove(key) {
        if (typeof localStorage !== 'undefined') {
            localStorage.removeItem(key);
        }
    }
};

/**
 * Camera & Scanner Platform Interface
 * Real WebView QR Camera Scanner powered by @zxing/browser (MIT License).
 * Decodes locally via client canvas/camera stream with ZERO network calls.
 * Lazy-loads @zxing/browser dynamically on-demand to keep initial bundle ultra-light.
 */
let activeControls = null;
let activeReader = null;
let activeMediaStream = null;
let knownBackCameraId = null;
let knownFrontCameraId = null;
let isCurrentlyScanning = false;
let currentVideoElement = null;
let currentSessionId = 0;

/** "camera 2, facing back" -> 2; a label without a number sorts last. */
function cameraIndex(label) {
    const m = /camera\s*(\d+)/i.exec(label || '');
    return m ? Number(m[1]) : 99;
}
function canAutofocus(track) {
    try {
        const modes = track?.getCapabilities?.().focusMode;
        return Array.isArray(modes) && modes.includes('continuous');
    } catch (_) {
        return true; // Cannot tell: keep the camera we have.
    }
}

async function switchToAutofocusBackCamera(stream) {
    const current = stream?.getVideoTracks?.()[0];
    if (!current || canAutofocus(current) || typeof current.getCapabilities !== 'function') return stream;
    try {
        const currentId = current.getSettings?.().deviceId;
        const backs = (await navigator.mediaDevices.enumerateDevices())
            .filter((d) => d.kind === 'videoinput' && d.deviceId !== currentId && /back|rear|environment/i.test(d.label || ''))
            .sort((a, b) => cameraIndex(a.label) - cameraIndex(b.label));
        if (!backs.length) return stream;
        for (const device of backs) {
            stream.getTracks().forEach((t) => t.stop());
            await new Promise((r) => setTimeout(r, 150));
            let next = null;
            try {
                next = await navigator.mediaDevices.getUserMedia({
                    audio: false,
                    video: { deviceId: { exact: device.deviceId }, width: { ideal: 1920 }, height: { ideal: 1080 } },
                });
            } catch (_) {}
            if (next && canAutofocus(next.getVideoTracks()[0])) return next;
            if (next) next.getTracks().forEach((t) => t.stop());
        }
        // None better: reopen the first one.
        return await navigator.mediaDevices.getUserMedia({
            audio: false,
            video: { deviceId: { exact: currentId }, width: { ideal: 1920 }, height: { ideal: 1080 } },
        });
    } catch (_) {
        return stream;
    }
}

let pendingResolve = null;

export const platformCamera = {
    /**
     * Checks if camera API (navigator.mediaDevices.getUserMedia) is available in current environment.
     * @returns {Promise<{ available: boolean, code: string, reason: string }>}
     */
    async checkAvailability() {
        if (typeof navigator === 'undefined' || !navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
            return {
                available: false,
                code: 'UNSUPPORTED',
                reason: t('js.camera_adapter.unsupported', 'Camera access is not supported on this browser/device.')
            };
        }

        return {
            available: true,
            code: 'AVAILABLE',
            reason: t('js.camera_adapter.available', 'Camera is supported and ready to use.')
        };
    },

    /**
     * Checks if scanner is currently active.
     * @returns {boolean}
     */
    isScanning() {
        return isCurrentlyScanning;
    },

    /**
     * Stops any ongoing camera scanning session and releases media hardware tracks immediately.
     * Immediately settles any pending scan Promise with a cancelled status and prevents late callbacks.
     */
    stopScanning() {
        currentSessionId++; // Invalidate active session immediately

        if (pendingResolve) {
            const resolve = pendingResolve;
            pendingResolve = null;
            try {
                resolve({
                    success: false,
                    status: 'cancelled',
                    code: 'CANCELLED',
                    error: t('js.camera_adapter.cancelled', 'Camera operation cancelled.')
                });
            } catch (_) {}
        }

        if (activeMediaStream) {
            try {
                activeMediaStream.getTracks().forEach((track) => {
                    track.enabled = false;
                    track.stop();
                });
            } catch (_) {}
            activeMediaStream = null;
        }

        if (activeControls) {
            try {
                activeControls.stop();
            } catch (_) {}
            activeControls = null;
        }

        if (currentVideoElement && currentVideoElement.srcObject) {
            try {
                const stream = currentVideoElement.srcObject;
                if (stream.getTracks) {
                    stream.getTracks().forEach((track) => {
                        track.enabled = false;
                        track.stop();
                    });
                }
                currentVideoElement.srcObject = null;
            } catch (_) {}
        }

        activeReader = null;
        isCurrentlyScanning = false;
        currentVideoElement = null;
    },

    /**
     * Starts QR scanning on the provided or default video element using @zxing/browser.
     * Prompts for user camera permission on demand without making any stray network requests.
     * Enforces single-delivery of decoded result and calls controls.stop() immediately.
     *
     * @param {object} [options={}]
     * @param {HTMLVideoElement} [options.videoElement] - Target video element to stream camera feed
     * @param {string} [options.facingMode='environment'] - Camera facing mode ('environment' for back, 'user' for front)
     * @param {string} [options.prompt] - Optional prompt message
     * @returns {Promise<{ success: boolean, status: string, code?: string, error?: string }>}
     */
    async scanQr(options = {}) {
        // 1. Check media device availability
        const availability = await this.checkAvailability();
        if (!availability.available) {
            return {
                success: false,
                status: 'unsupported',
                code: availability.code,
                error: availability.reason
            };
        }

        // 2. Stop any existing session (cancels previous pending promises cleanly)
        this.stopScanning();

        // 3. Resolve target video element
        let video = options.videoElement || null;
        if (!video && typeof document !== 'undefined' && typeof document.getElementById === 'function') {
            video = document.getElementById('camera-preview-video');
        }

        const facingMode = options.facingMode || 'environment';

        const sessionId = ++currentSessionId;
        isCurrentlyScanning = true;
        currentVideoElement = video;
        let hasDeliveredResult = false;

        return new Promise(async (resolve) => {
            pendingResolve = resolve;

            try {
                // Lazy-load @zxing/browser dynamically on demand
                const { BrowserQRCodeReader } = await import('@zxing/browser');

                // Check session guard after async import
                if (sessionId !== currentSessionId) {
                    return;
                }

                const reader = new BrowserQRCodeReader();
                activeReader = reader;

                const handleScanResult = (result, error, ctrls) => {
                    // Session guard: discard frame results if session was stopped or superseded
                    if (sessionId !== currentSessionId) {
                        try { ctrls?.stop(); } catch (_) {}
                        return;
                    }

                    if (result && !hasDeliveredResult) {
                        hasDeliveredResult = true;
                        const text = result.getText();

                        let detectedBox = null;
                        try {
                            const points = typeof result.getResultPoints === 'function' ? result.getResultPoints() : null;
                            if (Array.isArray(points) && points.length > 0) {
                                const xs = points.map(p => (typeof p.getX === 'function' ? p.getX() : p.x));
                                const ys = points.map(p => (typeof p.getY === 'function' ? p.getY() : p.y));
                                const minX = Math.min(...xs);
                                const maxX = Math.max(...xs);
                                const minY = Math.min(...ys);
                                const maxY = Math.max(...ys);
                                const spanX = Math.max(50, maxX - minX);
                                const spanY = Math.max(50, maxY - minY);
                                const padX = spanX * 0.25;
                                const padY = spanY * 0.25;
                                detectedBox = {
                                    x: Math.max(0, minX - padX),
                                    y: Math.max(0, minY - padY),
                                    width: spanX + (padX * 2),
                                    height: spanY + (padY * 2),
                                    videoWidth: video?.videoWidth || 480,
                                    videoHeight: video?.videoHeight || 640
                                };
                            }
                        } catch (_) {}

                        // Immediately stop camera controls and release video stream
                        try { ctrls?.stop(); } catch (_) {}

                        const currentResolve = pendingResolve;
                        pendingResolve = null;

                        this.stopScanning();

                        if (currentResolve) {
                            currentResolve({
                                success: true,
                                status: 'success',
                                code: text,
                                box: detectedBox
                            });
                        }
                    }
                };

                let stream = null;
                const requestedMode = facingMode === 'user' ? 'user' : 'environment';

                // Resolve target camera device ID deterministically
                let targetDeviceId = null;
                try {
                    if (navigator.mediaDevices?.enumerateDevices) {
                        let devices = await navigator.mediaDevices.enumerateDevices();
                        // Camera names stay hidden until the page has used the camera once; without
                        // them the main lens cannot be told from the wide fixed-focus one. Open the
                        // camera briefly to reveal them, then choose.
                        if (requestedMode === 'environment'
                            && devices.filter((d) => d.kind === 'videoinput').length > 1
                            && devices.some((d) => d.kind === 'videoinput' && !d.label)) {
                            try {
                                const probe = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                                probe.getTracks().forEach((t) => t.stop());
                                await new Promise((r) => setTimeout(r, 150));
                                devices = await navigator.mediaDevices.enumerateDevices();
                            } catch (_) {}
                        }
                        const videoDevices = devices.filter((d) => d.kind === 'videoinput');

                        if (videoDevices.length > 1) {
                            const frontMatch = videoDevices.find((d) => {
                                const l = (d.label || '').toLowerCase();
                                return /front|user|selfie/i.test(l) || l.includes('facing front') || l.includes('1');
                            });
                            const backMatch = videoDevices.find((d) => {
                                const l = (d.label || '').toLowerCase();
                                return /back|rear|environment/i.test(l) || l.includes('facing back') || l.includes('0');
                            });

                            if (requestedMode === 'user') {
                                targetDeviceId = frontMatch?.deviceId || (backMatch ? videoDevices.find(d => d.deviceId !== backMatch.deviceId)?.deviceId : null);
                            } else {
                                // Phones list several back lenses; the first one found is often the
                                // wide lens with fixed focus, which cannot read a code up close.
                                // Android numbers the main back camera lowest ("camera 0, facing back").
                                const backs = videoDevices
                                    .filter((d) => /back|rear|environment/i.test(d.label || ''))
                                    .sort((a, b) => cameraIndex(a.label) - cameraIndex(b.label));
                                targetDeviceId = backs[0]?.deviceId || backMatch?.deviceId || (frontMatch ? videoDevices.find(d => d.deviceId !== frontMatch.deviceId)?.deviceId : null);
                            }
                        }
                    }
                } catch (_) {}

                // Build flexible constraints that Chromium Android accepts without OverconstrainedError
                // Full HD gives the reader enough detail for a dense code on another screen.
                const videoConstraints = {
                    width: { ideal: 1920 },
                    height: { ideal: 1080 }
                };

                if (targetDeviceId) {
                    videoConstraints.deviceId = { exact: targetDeviceId };
                }
                videoConstraints.facingMode = { ideal: requestedMode };

                try {
                    stream = await navigator.mediaDevices.getUserMedia({
                        video: videoConstraints,
                        audio: false
                    });
                } catch (e1) {
                    try {
                        stream = await navigator.mediaDevices.getUserMedia({
                            video: { facingMode: requestedMode },
                            audio: false
                        });
                    } catch (e2) {
                        stream = await navigator.mediaDevices.getUserMedia({
                            video: true,
                            audio: false
                        });
                    }
                }

                // Camera names stay hidden until the page has used the camera once, so the first
                // scan may get the wide lens with fixed focus. Now that names are visible: if this
                // lens cannot autofocus, move to a back camera that can (tried in camera order).
                if (requestedMode === 'environment') {
                    stream = await switchToAutofocusBackCamera(stream);
                }

                // Record active track's deviceId to lock in knownBackCameraId / knownFrontCameraId
                try {
                    const activeTrack = stream?.getVideoTracks ? stream.getVideoTracks()[0] : null;
                    if (activeTrack && typeof activeTrack.getSettings === 'function') {
                        const s = activeTrack.getSettings();
                        if (s?.deviceId) {
                            if (requestedMode === 'user') {
                                knownFrontCameraId = s.deviceId;
                            } else {
                                knownBackCameraId = s.deviceId;
                            }
                        }
                    }
                } catch (_) {}

                if (sessionId !== currentSessionId) {
                    if (stream) {
                        stream.getTracks().forEach((track) => {
                            track.enabled = false;
                            track.stop();
                        });
                    }
                    return;
                }

                activeMediaStream = stream;

                // Keep the picture sharp: continuous autofocus where the lens has it.
                try {
                    const track = stream?.getVideoTracks?.()[0];
                    const caps = track?.getCapabilities?.() || {};
                    if (Array.isArray(caps.focusMode) && caps.focusMode.includes('continuous')) {
                        await track.applyConstraints({ advanced: [{ focusMode: 'continuous' }] });
                    }
                } catch (_) {}

                const controls = await reader.decodeFromStream(
                    stream,
                    video,
                    handleScanResult
                );

                // Race condition check: If user stopped scanning while waiting for decode
                if (sessionId !== currentSessionId) {
                    try { controls?.stop(); } catch (_) {}
                    if (activeMediaStream) {
                        try {
                            activeMediaStream.getTracks().forEach((track) => {
                                track.enabled = false;
                                track.stop();
                            });
                        } catch (_) {}
                        activeMediaStream = null;
                    }
                    if (video && video.srcObject) {
                        video.srcObject = null;
                    }
                    return;
                }

                activeControls = controls;
            } catch (err) {
                if (sessionId !== currentSessionId) {
                    return; // Already resolved / cancelled by stopScanning
                }

                // Clean up hardware & controls without falsely settling as cancelled
                if (activeControls) {
                    try { activeControls.stop(); } catch (_) {}
                    activeControls = null;
                }
                if (currentVideoElement && currentVideoElement.srcObject) {
                    try {
                        const stream = currentVideoElement.srcObject;
                        if (stream.getTracks) stream.getTracks().forEach((track) => track.stop());
                        currentVideoElement.srcObject = null;
                    } catch (_) {}
                }
                activeReader = null;
                isCurrentlyScanning = false;
                currentVideoElement = null;

                const currentResolve = pendingResolve;
                pendingResolve = null;

                const errName = err?.name || '';
                const errMsg = err?.message || '';

                let outcome;
                if (errName === 'NotAllowedError' || errName === 'PermissionDeniedError') {
                    outcome = {
                        success: false,
                        status: 'denied',
                        code: 'PERMISSION_DENIED',
                        error: t('js.camera_adapter.denied', 'Camera permission denied. Please enable camera access in settings.')
                    };
                } else if (errName === 'NotFoundError' || errName === 'DevicesNotFoundError') {
                    outcome = {
                        success: false,
                        status: 'unsupported',
                        code: 'NO_CAMERA_DEVICE',
                        error: t('js.camera_adapter.not_found', 'No connected camera device was found.')
                    };
                } else if (errName === 'AbortError') {
                    outcome = {
                        success: false,
                        status: 'cancelled',
                        code: 'CANCELLED',
                        error: t('js.camera_adapter.cancelled', 'Camera operation cancelled.')
                    };
                } else {
                    outcome = {
                        success: false,
                        status: 'error',
                        code: 'SCAN_FAILED',
                        error: errMsg || t('js.camera_adapter.scan_failed', 'Unable to start camera scanner.')
                    };
                }

                if (currentResolve) {
                    currentResolve(outcome);
                }
            }
        });
    },

    /**
     * Toggles hardware torch/flashlight if supported by active video track.
     * @param {boolean} enable
     * @returns {Promise<boolean>}
     */
    async setTorch(enable = true) {
        const stream = activeMediaStream || (currentVideoElement && currentVideoElement.srcObject);
        if (!stream) {
            return false;
        }

        try {
            const tracks = stream.getVideoTracks ? stream.getVideoTracks() : [];
            const track = tracks[0];
            if (!track || typeof track.applyConstraints !== 'function') {
                return false;
            }

            await track.applyConstraints({
                advanced: [{ torch: Boolean(enable) }]
            });
            return true;
        } catch (_) {
            // Torch constraint unsupported or failed
            return false;
        }
    }
};
