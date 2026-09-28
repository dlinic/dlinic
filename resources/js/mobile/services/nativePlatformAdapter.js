/**
 * ==============================================================================
 * 📱 nativePlatformAdapter.js — NativePHP Mobile Platform & Hardware Adapter
 * ==============================================================================
 *
 * Real in-WebView camera scanner powered by @zxing/browser (MIT License).
 * Provides truthful hardware access, single-delivery guarantee, active controls
 * cancellation, and local client-side QR decoding with zero network overhead.
 */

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
let isCurrentlyScanning = false;
let currentVideoElement = null;
let currentSessionId = 0;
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
                reason: 'الوصول للكاميرا غير مدعوم في هذا المتصفح/الجهاز (يتطلب دعم navigator.mediaDevices).'
            };
        }

        return {
            available: true,
            code: 'AVAILABLE',
            reason: 'الكاميرا مدعومة ومتاحة للاستخدام.'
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
                    error: 'تم إلغاء تشغيل الكاميرا.'
                });
            } catch (_) {}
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
                    stream.getTracks().forEach((track) => track.stop());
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
        const constraints = {
            video: {
                facingMode: { ideal: facingMode },
                width: { ideal: 1280 },
                height: { ideal: 720 }
            }
        };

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

                // decodeFromConstraints prompts for user camera permission on demand
                const controls = await reader.decodeFromConstraints(
                    constraints,
                    video,
                    (result, error, ctrls) => {
                        // Session guard: discard frame results if session was stopped or superseded
                        if (sessionId !== currentSessionId) {
                            try { ctrls?.stop(); } catch (_) {}
                            return;
                        }

                        if (result && !hasDeliveredResult) {
                            hasDeliveredResult = true;
                            const text = result.getText();

                            // Immediately stop camera controls and release video stream
                            try {
                                ctrls?.stop();
                            } catch (_) {}

                            const currentResolve = pendingResolve;
                            pendingResolve = null;

                            this.stopScanning();

                            if (currentResolve) {
                                currentResolve({
                                    success: true,
                                    status: 'success',
                                    code: text
                                });
                            }
                        }
                    }
                );

                // Race condition check: If user stopped scanning while waiting for permission or decode
                if (sessionId !== currentSessionId) {
                    try { controls?.stop(); } catch (_) {}
                    if (video && video.srcObject) {
                        try {
                            const stream = video.srcObject;
                            if (stream.getTracks) stream.getTracks().forEach((track) => track.stop());
                            video.srcObject = null;
                        } catch (_) {}
                    }
                    return;
                }

                activeControls = controls;
            } catch (err) {
                if (sessionId !== currentSessionId) {
                    return; // Already resolved / cancelled by stopScanning
                }

                const currentResolve = pendingResolve;
                pendingResolve = null;

                this.stopScanning();

                const errName = err?.name || '';
                const errMsg = err?.message || '';

                let outcome;
                if (errName === 'NotAllowedError' || errName === 'PermissionDeniedError') {
                    outcome = {
                        success: false,
                        status: 'denied',
                        code: 'PERMISSION_DENIED',
                        error: 'تم رفض إذن الوصول للكاميرا. يرجى تفعيل إذن الكاميرا من إعدادات المتصفح أو الهاتف.'
                    };
                } else if (errName === 'NotFoundError' || errName === 'DevicesNotFoundError') {
                    outcome = {
                        success: false,
                        status: 'unsupported',
                        code: 'NO_CAMERA_DEVICE',
                        error: 'لم يتم العثور على جهاز كاميرا متصل.'
                    };
                } else if (errName === 'AbortError') {
                    outcome = {
                        success: false,
                        status: 'cancelled',
                        code: 'CANCELLED',
                        error: 'تم إلغاء تشغيل الكاميرا.'
                    };
                } else {
                    outcome = {
                        success: false,
                        status: 'error',
                        code: 'SCAN_FAILED',
                        error: errMsg || 'تعذر تشغيل ماسح الكاميرا.'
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
        if (!currentVideoElement || !currentVideoElement.srcObject) {
            return false;
        }

        try {
            const stream = currentVideoElement.srcObject;
            const track = stream.getVideoTracks ? stream.getVideoTracks()[0] : null;
            if (track && typeof track.applyConstraints === 'function') {
                const capabilities = track.getCapabilities ? track.getCapabilities() : {};
                if (capabilities.torch) {
                    await track.applyConstraints({
                        advanced: [{ torch: enable }]
                    });
                    return true;
                }
            }
        } catch (_) {
            // Torch constraint unsupported or failed
        }

        return false;
    }
};
