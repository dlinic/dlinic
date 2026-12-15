import { test, describe, beforeEach } from 'node:test';
import assert from 'node:assert/strict';

// Setup Mock Environment
const storageMap = new Map();
globalThis.localStorage = {
    getItem: (key) => storageMap.get(key) || null,
    setItem: (key, val) => storageMap.set(key, String(val)),
    removeItem: (key) => storageMap.delete(key),
    clear: () => storageMap.clear(),
};

globalThis.window = {};
globalThis.document = {
    querySelector: () => null,
    getElementById: () => null
};

// Import module under test
const {
    isNativePlatform,
    platformStorage,
    platformCamera
} = await import('../../resources/js/mobile/services/nativePlatformAdapter.js');

describe('NativePHP Mobile Platform Adapter (Truthful Zero-Network Contract)', () => {

    beforeEach(() => {
        storageMap.clear();
        delete globalThis.window.__nativephp;
    });

    test('isNativePlatform returns false in standard web browser environment', () => {
        assert.equal(isNativePlatform(), false);
    });

    test('isNativePlatform returns true when __nativephp global is present', () => {
        globalThis.window.__nativephp = true;
        assert.equal(isNativePlatform(), true);
    });

    test('platformStorage uses localStorage transparently', async () => {
        await platformStorage.set('current_clinic_id', '42');
        const retrieved = await platformStorage.get('current_clinic_id');
        assert.equal(retrieved, '42');

        await platformStorage.remove('current_clinic_id');
        assert.equal(await platformStorage.get('current_clinic_id'), null);
    });

    test('platformCamera.checkAvailability returns UNSUPPORTED when navigator.mediaDevices is absent', async () => {
        delete globalThis.navigator;
        const check = await platformCamera.checkAvailability();
        assert.equal(check.available, false);
        assert.equal(check.code, 'UNSUPPORTED');
    });

    test('platformCamera.checkAvailability returns AVAILABLE when navigator.mediaDevices.getUserMedia is present', async () => {
        globalThis.navigator = {
            mediaDevices: {
                getUserMedia: async () => ({})
            }
        };
        const check = await platformCamera.checkAvailability();
        assert.equal(check.available, true);
        assert.equal(check.code, 'AVAILABLE');
    });

    test('platformCamera.scanQr returns status unsupported when navigator.mediaDevices is absent', async () => {
        delete globalThis.navigator;
        const result = await platformCamera.scanQr();
        assert.equal(result.success, false);
        assert.equal(result.status, 'unsupported');
        assert.equal(result.code, 'UNSUPPORTED');
    });

    test('platformCamera.scanQr returns status denied when camera permission is rejected', async () => {
        globalThis.navigator = {
            mediaDevices: {
                getUserMedia: async () => {
                    const err = new Error('Permission denied by user');
                    err.name = 'NotAllowedError';
                    throw err;
                }
            }
        };

        const result = await platformCamera.scanQr();
        assert.equal(result.success, false);
        assert.equal(result.status, 'denied');
        assert.equal(result.code, 'PERMISSION_DENIED');
        assert.equal(result.error.includes('تم رفض إذن الوصول للكاميرا'), true);
    });

    test('platformCamera.scanQr returns status unsupported when no camera hardware is found', async () => {
        globalThis.navigator = {
            mediaDevices: {
                getUserMedia: async () => {
                    const err = new Error('Requested device not found');
                    err.name = 'NotFoundError';
                    throw err;
                }
            }
        };

        const result = await platformCamera.scanQr();
        assert.equal(result.success, false);
        assert.equal(result.status, 'unsupported');
        assert.equal(result.code, 'NO_CAMERA_DEVICE');
        assert.equal(result.error.includes('لم يتم العثور على جهاز كاميرا'), true);
    });

    test('platformCamera.scanQr returns status cancelled on AbortError', async () => {
        globalThis.navigator = {
            mediaDevices: {
                getUserMedia: async () => {
                    const err = new Error('Scan aborted');
                    err.name = 'AbortError';
                    throw err;
                }
            }
        };

        const result = await platformCamera.scanQr();
        assert.equal(result.success, false);
        assert.equal(result.status, 'cancelled');
        assert.equal(result.code, 'CANCELLED');
    });

    test('platformCamera.scanQr successfully decodes QR, delivers result exactly once, stops controls and video tracks', async () => {
        const { BrowserQRCodeReader } = await import('@zxing/browser');

        globalThis.navigator = {
            mediaDevices: {
                getUserMedia: async () => mockStream
            }
        };

        let track1Stopped = false;
        let track2Stopped = false;
        const mockTracks = [
            { stop: () => { track1Stopped = true; } },
            { stop: () => { track2Stopped = true; } }
        ];
        const mockStream = {
            getTracks: () => mockTracks
        };
        const mockVideo = {
            srcObject: mockStream
        };

        let controlsStopCount = 0;
        const mockControls = {
            stop: () => { controlsStopCount++; }
        };

        let capturedCallback = null;
        const originalDecode = BrowserQRCodeReader.prototype.decodeFromStream;
        BrowserQRCodeReader.prototype.decodeFromStream = async function (constraints, video, callback) {
            capturedCallback = callback;
            return mockControls;
        };

        try {
            const scanPromise = platformCamera.scanQr({ videoElement: mockVideo });

            // Allow promise microtasks to run so decodeFromStream is invoked
            await new Promise((r) => setTimeout(r, 10));

            assert.equal(platformCamera.isScanning(), true);
            assert.equal(typeof capturedCallback, 'function');

            // Simulate frame scan results: first valid code, followed by repeat calls
            const firstResult = { getText: () => 'VALID_WORKSPACE_QR_TOKEN_999' };
            const secondResult = { getText: () => 'DUPLICATE_WORKSPACE_QR_TOKEN_888' };

            capturedCallback(firstResult, null, mockControls);
            capturedCallback(secondResult, null, mockControls);
            capturedCallback(firstResult, null, mockControls);

            const outcome = await scanPromise;

            // Single delivery guarantee: first token only
            assert.equal(outcome.success, true);
            assert.equal(outcome.status, 'success');
            assert.equal(outcome.code, 'VALID_WORKSPACE_QR_TOKEN_999');

            // Controls and tracks must be stopped
            assert.ok(controlsStopCount >= 1, 'activeControls.stop() must be invoked');
            assert.equal(track1Stopped, true, 'Video track 1 must be stopped');
            assert.equal(track2Stopped, true, 'Video track 2 must be stopped');
            assert.equal(mockVideo.srcObject, null, 'video.srcObject must be reset to null');
            assert.equal(platformCamera.isScanning(), false, 'isScanning must be false after completion');
        } finally {
            BrowserQRCodeReader.prototype.decodeFromStream = originalDecode;
            platformCamera.stopScanning();
        }
    });

    test('platformCamera.stopScanning stops active controls and tracks when called during active scan', async () => {
        const { BrowserQRCodeReader } = await import('@zxing/browser');

        globalThis.navigator = {
            mediaDevices: {
                getUserMedia: async () => mockStream
            }
        };

        let trackStopped = false;
        const mockStream = {
            getTracks: () => [{ stop: () => { trackStopped = true; } }]
        };
        const mockVideo = {
            srcObject: mockStream
        };

        let controlsStopCount = 0;
        const mockControls = {
            stop: () => { controlsStopCount++; }
        };

        const originalDecode = BrowserQRCodeReader.prototype.decodeFromStream;
        BrowserQRCodeReader.prototype.decodeFromStream = async function () {
            return mockControls;
        };

        try {
            platformCamera.scanQr({ videoElement: mockVideo });
            await new Promise((r) => setTimeout(r, 10));

            assert.equal(platformCamera.isScanning(), true);

            // User clicks close or navigates away
            platformCamera.stopScanning();

            assert.equal(controlsStopCount, 1, 'controls.stop() must be invoked on explicit stopScanning');
            assert.equal(trackStopped, true, 'Hardware stream tracks must be stopped');
            assert.equal(mockVideo.srcObject, null, 'video.srcObject must be cleared');
            assert.equal(platformCamera.isScanning(), false, 'isScanning must be reset to false');
        } finally {
            BrowserQRCodeReader.prototype.decodeFromStream = originalDecode;
        }
    });

    test('platformCamera.stopScanning immediately settles pending scan Promise with status cancelled', async () => {
        const { BrowserQRCodeReader } = await import('@zxing/browser');

        globalThis.navigator = {
            mediaDevices: {
                getUserMedia: async () => ({ getTracks: () => [] })
            }
        };

        let resolveDecode = null;
        const originalDecode = BrowserQRCodeReader.prototype.decodeFromStream;
        BrowserQRCodeReader.prototype.decodeFromStream = function () {
            return new Promise((resolve) => {
                resolveDecode = resolve;
            });
        };

        try {
            const scanPromise = platformCamera.scanQr();

            // Wait a tick for scanQr promise to initialize
            await new Promise((r) => setTimeout(r, 10));
            assert.equal(platformCamera.isScanning(), true);

            // User cancels / closes scanner while pending
            platformCamera.stopScanning();

            const outcome = await scanPromise;
            assert.equal(outcome.success, false);
            assert.equal(outcome.status, 'cancelled');
            assert.equal(outcome.code, 'CANCELLED');
            assert.equal(platformCamera.isScanning(), false);
        } finally {
            BrowserQRCodeReader.prototype.decodeFromStream = originalDecode;
            platformCamera.stopScanning();
        }
    });

    test('session guard discards late controls and stops stream tracks if user cancelled during pending permission', async () => {
        const { BrowserQRCodeReader } = await import('@zxing/browser');

        globalThis.navigator = {
            mediaDevices: {
                getUserMedia: async () => ({ getTracks: () => [{ stop: () => { lateTrackStopped = true; } }] })
            }
        };

        let lateControlsStopped = false;
        let lateTrackStopped = false;
        const mockControls = {
            stop: () => { lateControlsStopped = true; }
        };

        const mockVideo = {
            srcObject: {
                getTracks: () => [{ stop: () => { lateTrackStopped = true; } }]
            }
        };

        let resolveDecode = null;
        const originalDecode = BrowserQRCodeReader.prototype.decodeFromStream;
        BrowserQRCodeReader.prototype.decodeFromStream = function () {
            return new Promise((resolve) => {
                resolveDecode = resolve;
            });
        };

        try {
            const scanPromise = platformCamera.scanQr({ videoElement: mockVideo });
            await new Promise((r) => setTimeout(r, 10));

            // User cancels / stops scanning BEFORE permission is granted
            platformCamera.stopScanning();

            // Later, permission prompt finishes and decodeFromStream resolves
            resolveDecode(mockControls);
            await new Promise((r) => setTimeout(r, 10));

            const outcome = await scanPromise;
            assert.equal(outcome.status, 'cancelled');
            assert.equal(lateControlsStopped, true, 'Late controls must be immediately stopped');
            assert.equal(lateTrackStopped, true, 'Late video tracks must be immediately stopped');
            assert.equal(mockVideo.srcObject, null, 'Video srcObject must be cleared');
        } finally {
            BrowserQRCodeReader.prototype.decodeFromStream = originalDecode;
            platformCamera.stopScanning();
        }
    });

    test('platformCamera.stopScanning handles idle state safely without throwing', () => {
        platformCamera.stopScanning();
        assert.equal(platformCamera.isScanning(), false);
    });

    test('the Android app asks for the camera and the iOS app carries the camera reason', async () => {
        const fs = await import('node:fs/promises');
        const path = await import('node:path');
        const manifest = await fs.readFile(path.resolve(process.cwd(), 'resources/nativephp/android-source/app/src/main/AndroidManifest.xml'), 'utf8');
        // iOS texts live in config/nativephp.php (written into Info.plist by native:sync-ios-permissions).
        const nativeConfig = await fs.readFile(path.resolve(process.cwd(), 'config/nativephp.php'), 'utf8');

        assert.ok(manifest.includes('android.permission.CAMERA'), 'Missing android.permission.CAMERA');
        assert.ok(nativeConfig.includes("'NSCameraUsageDescription' =>"), 'Missing iOS NSCameraUsageDescription');
        assert.ok(nativeConfig.includes("'NSMicrophoneUsageDescription' =>"), 'Missing iOS NSMicrophoneUsageDescription');
    });
});
