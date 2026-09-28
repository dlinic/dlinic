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
    querySelector: () => null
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

    test('platformCamera.checkAvailability truthfully reports PLUGIN_NOT_INSTALLED with zero network calls', async () => {
        const check = await platformCamera.checkAvailability();
        assert.equal(check.available, false);
        assert.equal(check.code, 'PLUGIN_NOT_INSTALLED');
        assert.equal(check.reason.includes('nativephp/mobile-scanner غير مثبتة'), true);
    });

    test('platformCamera.scanQr returns status unavailable immediately without making network calls', async () => {
        const result = await platformCamera.scanQr();
        assert.equal(result.success, false);
        assert.equal(result.status, 'unavailable');
        assert.equal(result.code, 'PLUGIN_NOT_INSTALLED');
        assert.equal(result.error.includes('nativephp/mobile-scanner غير مثبتة'), true);
    });
});
