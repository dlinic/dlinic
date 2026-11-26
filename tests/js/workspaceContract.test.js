import { test, describe, beforeEach } from 'node:test';
import assert from 'node:assert/strict';

// Mock browser globals for Node environment testing
let replacedUrl = null;
globalThis.window = {
    location: {
        hostname: 'myclinic.app',
        search: '',
        href: '',
        pathname: '/active-doctor',
        replace: (url) => {
            replacedUrl = url;
            globalThis.window.location.href = url;
        },
    },
    addEventListener: () => {},
    removeEventListener: () => {},
};

globalThis.requestAnimationFrame = (fn) => setTimeout(fn, 0);
globalThis.cancelAnimationFrame = (id) => clearTimeout(id);

const storageMap = new Map();
globalThis.localStorage = {
    getItem: (key) => storageMap.get(key) || null,
    setItem: (key, val) => storageMap.set(key, String(val)),
    removeItem: (key) => storageMap.delete(key),
    clear: () => storageMap.clear(),
};

globalThis.sessionStorage = {
    getItem: (key) => storageMap.get(`session_${key}`) || null,
    setItem: (key, val) => storageMap.set(`session_${key}`, String(val)),
    removeItem: (key) => storageMap.delete(`session_${key}`),
    clear: () => storageMap.clear(),
};

const domElements = new Map();
function createMockElement(id) {
    return {
        id,
        textContent: '',
        src: '',
        alt: '',
        attributes: {},
        setAttribute(k, v) { this.attributes[k] = String(v); },
        getAttribute(k) { return this.attributes[k] || null; },
        classList: {
            classes: new Set(),
            add(...c) { c.forEach(cls => this.classes.add(cls)); },
            remove(...c) { c.forEach(cls => this.classes.delete(cls)); },
            contains(cls) { return this.classes.has(cls); },
            toggle(cls, force) {
                if (force === undefined) {
                    this.contains(cls) ? this.classes.delete(cls) : this.classes.add(cls);
                } else if (force) {
                    this.classes.add(cls);
                } else {
                    this.classes.delete(cls);
                }
            },
        },
        children: [],
        appendChild(child) { this.children.push(child); },
        firstElementChild: { remove() {} },
        listeners: {},
        addEventListener(event, fn) { this.listeners[event] = fn; },
        dispatchEvent(event) {
            const name = typeof event === 'string' ? event : event.type;
            const fn = this.listeners[name];
            if (fn) fn(event);
        },
        querySelector() { return createMockElement('child'); },
    };
}

globalThis.document = {
    readyState: 'complete',
    addEventListener() {},
    createElement: (tag) => createMockElement(tag),
    querySelector: (selector) => null,
    querySelectorAll: (selector) => [],
    getElementById: (id) => {
        if (id === 'sim-clock') return null;
        if (!domElements.has(id)) {
            domElements.set(id, createMockElement(id));
        }
        return domElements.get(id);
    },
    documentElement: {
        classList: {
            contains: () => false,
            add: () => {},
            remove: () => {},
        },
        style: {
            removeProperty: () => {},
            setProperty: () => {},
            getPropertyValue: () => '',
        },
    },
};

// Import modules under test
const {
    workspaceService,
    storeAuthData,
    clearAuthData,
    getClinicId,
    setClinicId,
    getAuthUser,
    isPositiveInteger,
    STORAGE_KEYS,
    processPendingWorkspaceJoin,
    default: api,
} = await import('../../resources/js/mobile/services/apiService.js');

const {
    initActiveDoctorPage,
} = await import('../../resources/js/mobile/pages/activeDoctorPage.js');

const {
    ScanWorkspaceQrPage,
} = await import('../../resources/js/mobile/pages/scanWorkspaceQrPage.js');

describe('Mobile Workspace Contracts & Service Verification', () => {

    beforeEach(() => {
        storageMap.clear();
        domElements.clear();
        replacedUrl = null;
        globalThis.window.location.search = '';
        globalThis.window.location.href = '';
    });

    describe('isPositiveInteger Validation Helper', () => {
        test('accepts valid positive integers as number or string', () => {
            assert.equal(isPositiveInteger(1), true);
            assert.equal(isPositiveInteger(42), true);
            assert.equal(isPositiveInteger('1'), true);
            assert.equal(isPositiveInteger('42'), true);
            assert.equal(isPositiveInteger(' 42 '), true);
        });

        test('strictly rejects decimal numbers and decimal strings before network', () => {
            assert.equal(isPositiveInteger(1.5), false);
            assert.equal(isPositiveInteger('1.5'), false);
            assert.equal(isPositiveInteger('1.0'), false);
            assert.equal(isPositiveInteger(0.5), false);
        });

        test('strictly rejects zero, negative numbers, and non-numeric values', () => {
            assert.equal(isPositiveInteger(0), false);
            assert.equal(isPositiveInteger('0'), false);
            assert.equal(isPositiveInteger(-1), false);
            assert.equal(isPositiveInteger('-5'), false);
            assert.equal(isPositiveInteger('abc'), false);
            assert.equal(isPositiveInteger('1a'), false);
            assert.equal(isPositiveInteger(''), false);
            assert.equal(isPositiveInteger(null), false);
            assert.equal(isPositiveInteger(undefined), false);
            assert.equal(isPositiveInteger(true), false);
            assert.equal(isPositiveInteger(false), false);
            assert.equal(isPositiveInteger({}), false);
            assert.equal(isPositiveInteger([]), false);
        });
    });

    describe('getClinicId URL & Storage Tampering Protection', () => {
        test('ignores decimal clinic_id in URL query parameter (e.g. ?clinic_id=1.5)', () => {
            globalThis.window.location.search = '?clinic_id=1.5';
            assert.equal(getClinicId(), null);
        });

        test('ignores non-numeric clinic_id in URL query parameter (e.g. ?clinic_id=abc)', () => {
            globalThis.window.location.search = '?clinic_id=abc';
            assert.equal(getClinicId(), null);
        });

        test('accepts valid integer clinic_id in URL query parameter', () => {
            globalThis.window.location.search = '?clinic_id=7';
            assert.equal(getClinicId(), '7');
        });

        test('setClinicId only stores positive integers and ignores decimals', () => {
            setClinicId('1.5');
            assert.equal(localStorage.getItem(STORAGE_KEYS.CLINIC_ID), null);

            setClinicId(2.5);
            assert.equal(localStorage.getItem(STORAGE_KEYS.CLINIC_ID), null);

            setClinicId(10);
            assert.equal(localStorage.getItem(STORAGE_KEYS.CLINIC_ID), '10');
        });
    });

    describe('resolveWorkspace Contract', () => {
        test('rejects with 422 when neither token nor short_code is provided', async () => {
            await assert.rejects(async () => {
                await workspaceService.resolveWorkspace({});
            }, (err) => {
                return err.status === 422 && err.message.includes('كود العيادة');
            });
        });

        test('normalizes lowercase short_code to uppercase and invokes API', async () => {
            let capturedBody = null;
            const originalPost = api.post;
            api.post = async (url, body) => {
                capturedBody = body;
                return { success: true, clinic: { id: 2, name: 'عيادة د. طارق' } };
            };

            try {
                const res = await workspaceService.resolveWorkspace({ short_code: 'dr-88219' });
                assert.equal(capturedBody.short_code, 'DR-88219');
                assert.equal(res.success, true);
                assert.equal(res.clinic.id, 2);
            } finally {
                api.post = originalPost;
            }
        });

        test('strictly rejects token longer than 64 characters before network call', async () => {
            await assert.rejects(async () => {
                await workspaceService.resolveWorkspace({ token: 'a'.repeat(65) });
            }, (err) => {
                return err.status === 422 && err.message.includes('رمز الـ QR غير صالح');
            });
        });

        test('strictly rejects token with invalid characters before network call', async () => {
            await assert.rejects(async () => {
                await workspaceService.resolveWorkspace({ token: 'invalid_token_with_symbols!@#$' });
            }, (err) => {
                return err.status === 422 && err.message.includes('رمز الـ QR غير صالح');
            });
        });

        test('strictly rejects short_code longer than 50 characters before network call', async () => {
            await assert.rejects(async () => {
                await workspaceService.resolveWorkspace({ short_code: 'A'.repeat(51) });
            }, (err) => {
                return err.status === 422 && err.message.includes('كود العيادة القصير');
            });
        });

        test('strictly rejects short_code with invalid characters before network call', async () => {
            await assert.rejects(async () => {
                await workspaceService.resolveWorkspace({ short_code: 'amal@742!' });
            }, (err) => {
                return err.status === 422 && err.message.includes('كود العيادة القصير');
            });
        });
    });

    describe('getMyClinics Contract', () => {
        test('throws 401 UNAUTHORIZED when called by unauthenticated visitor', async () => {
            await assert.rejects(async () => {
                await workspaceService.getMyClinics();
            }, (err) => {
                return err.status === 401 && err.code === 'UNAUTHORIZED';
            });
        });

        test('returns clinics array when authenticated', async () => {
            storeAuthData({
                token: 'mock-token',
                user: { id: 1, name: 'أحمد' },
                guard: 'patient',
                clinic_id: '1',
            });

            const mockClinics = [
                { clinic_id: 1, clinic_name: 'عيادة د. أحمد', is_current: true },
                { clinic_id: 2, clinic_name: 'عيادة د. طارق', is_current: false },
            ];

            const originalGet = api.get;
            api.get = async (url) => {
                assert.equal(url, '/v1/workspace/my-clinics');
                return { success: true, data: mockClinics };
            };

            try {
                const clinics = await workspaceService.getMyClinics();
                assert.equal(clinics.length, 2);
                assert.equal(clinics[0].clinic_id, 1);
                assert.equal(clinics[1].clinic_id, 2);
            } finally {
                api.get = originalGet;
            }
        });
    });

    describe('getCurrentClinic Contract & Strict Positive Integer Validation', () => {
        test('throws 401 UNAUTHORIZED when unauthenticated', async () => {
            await assert.rejects(async () => {
                await workspaceService.getCurrentClinic();
            }, (err) => {
                return err.status === 401 && err.code === 'UNAUTHORIZED';
            });
        });

        test('strictly rejects decimal clinicId (1.5) before network call with 422', async () => {
            storeAuthData({
                token: 'mock-token',
                user: { id: 1 },
                guard: 'patient',
            });

            await assert.rejects(async () => {
                await workspaceService.getCurrentClinic(1.5);
            }, (err) => {
                return err.status === 422 && err.message.includes('رقماً صحيحاً موجباً');
            });
        });

        test('strictly rejects decimal string clinicId ("1.5") before network call with 422', async () => {
            storeAuthData({
                token: 'mock-token',
                user: { id: 1 },
                guard: 'patient',
            });

            await assert.rejects(async () => {
                await workspaceService.getCurrentClinic('1.5');
            }, (err) => {
                return err.status === 422 && err.message.includes('رقماً صحيحاً موجباً');
            });
        });

        test('strictly rejects non-numeric string clinicId ("abc") before network call with 422', async () => {
            storeAuthData({
                token: 'mock-token',
                user: { id: 1 },
                guard: 'patient',
            });

            await assert.rejects(async () => {
                await workspaceService.getCurrentClinic('abc');
            }, (err) => {
                return err.status === 422 && err.message.includes('رقماً صحيحاً موجباً');
            });
        });

        test('injects X-Clinic-ID header and clinic_id query parameter when specified with valid integer', async () => {
            storeAuthData({
                token: 'mock-token',
                user: { id: 1 },
                guard: 'patient',
                clinic_id: '3',
            });

            let capturedUrl = null;
            let capturedOptions = null;
            const originalGet = api.get;
            api.get = async (url, options) => {
                capturedUrl = url;
                capturedOptions = options;
                return {
                    success: true,
                    data: {
                        clinic: { id: 3, name: 'عيادة د. سارة' },
                        patient: { id: 10, file_number: '10' },
                    },
                };
            };

            try {
                const res = await workspaceService.getCurrentClinic(3);
                assert.equal(capturedUrl, '/v1/workspace/current?clinic_id=3');
                assert.equal(capturedOptions?.headers?.['X-Clinic-ID'], '3');
                assert.equal(res.data.clinic.id, 3);
            } finally {
                api.get = originalGet;
            }
        });
    });

    describe('switchClinic Context Switching & Strict Positive Integer Validation', () => {
        test('throws 401 when unauthenticated', async () => {
            await assert.rejects(async () => {
                await workspaceService.switchClinic(2);
            }, (err) => {
                return err.status === 401 && err.code === 'UNAUTHORIZED';
            });
        });

        test('strictly rejects decimal clinicId (1.5) before network call with 422', async () => {
            storeAuthData({
                token: 'mock-token',
                user: { id: 1 },
                guard: 'patient',
            });

            await assert.rejects(async () => {
                await workspaceService.switchClinic(1.5);
            }, (err) => {
                return err.status === 422 && err.message.includes('رقم صحيح موجب');
            });
        });

        test('strictly rejects decimal string clinicId ("1.5") before network call with 422', async () => {
            storeAuthData({
                token: 'mock-token',
                user: { id: 1 },
                guard: 'patient',
            });

            await assert.rejects(async () => {
                await workspaceService.switchClinic('1.5');
            }, (err) => {
                return err.status === 422 && err.message.includes('رقم صحيح موجب');
            });
        });

        test('strictly rejects zero or negative clinicId before network call with 422', async () => {
            storeAuthData({
                token: 'mock-token',
                user: { id: 1 },
                guard: 'patient',
            });

            await assert.rejects(async () => {
                await workspaceService.switchClinic(0);
            }, (err) => {
                return err.status === 422 && err.message.includes('رقم صحيح موجب');
            });

            await assert.rejects(async () => {
                await workspaceService.switchClinic(-5);
            }, (err) => {
                return err.status === 422 && err.message.includes('رقم صحيح موجب');
            });
        });

        test('only updates localStorage context upon API success', async () => {
            storeAuthData({
                token: 'mock-token',
                user: { id: 1, name: 'أحمد', clinic_id: 1, current_patient_id: 5, file_number: '5' },
                guard: 'patient',
                clinic_id: '1',
            });

            const originalPost = api.post;
            api.post = async (url, body) => {
                assert.equal(url, '/v1/workspace/switch');
                assert.equal(body.clinic_id, 2);
                return {
                    success: true,
                    clinic: { id: 2, name: 'عيادة د. طارق' },
                    patient: { id: 12, name: 'أحمد', clinic_id: 2, file_number: '12' },
                };
            };

            try {
                const res = await workspaceService.switchClinic(2);
                assert.equal(res.success, true);
                assert.equal(getClinicId(), '2');
                const updatedUser = getAuthUser();
                assert.equal(updatedUser.clinic_id, 2);
                assert.equal(updatedUser.current_patient_id, 12);
                assert.equal(updatedUser.file_number, '12');
            } finally {
                api.post = originalPost;
            }
        });

        test('does NOT update localStorage context when API call fails', async () => {
            storeAuthData({
                token: 'mock-token',
                user: { id: 1, clinic_id: 1 },
                guard: 'patient',
                clinic_id: '1',
            });

            const originalPost = api.post;
            api.post = async () => {
                const err = new Error('العيادة غير متاحة');
                err.status = 422;
                throw err;
            };

            try {
                await assert.rejects(async () => {
                    await workspaceService.switchClinic(99);
                });

                // Context MUST remain unchanged
                assert.equal(getClinicId(), '1');
            } finally {
                api.post = originalPost;
            }
        });
    });

    describe('joinWorkspace Contract & clinic_id Validation', () => {
        test('throws 401 when unauthenticated', async () => {
            await assert.rejects(async () => {
                await workspaceService.joinWorkspace({ short_code: 'CODE123' });
            }, (err) => {
                return err.status === 401 && err.code === 'UNAUTHORIZED';
            });
        });

        test('strictly rejects decimal clinic_id (1.5) before network call with 422', async () => {
            storeAuthData({
                token: 'mock-token',
                user: { id: 1 },
                guard: 'patient',
            });

            await assert.rejects(async () => {
                await workspaceService.joinWorkspace({ clinic_id: 1.5 });
            }, (err) => {
                return err.status === 422 && err.message.includes('رقماً صحيحاً موجباً');
            });
        });

        test('throws 422 when neither token nor short_code nor clinic_id is supplied', async () => {
            storeAuthData({
                token: 'mock-token',
                user: { id: 1 },
                guard: 'patient',
            });

            await assert.rejects(async () => {
                await workspaceService.joinWorkspace({});
            }, (err) => {
                return err.status === 422 && err.message.includes('كود العيادة');
            });
        });

        test('persists clinic_id on successful workspace join', async () => {
            storeAuthData({
                token: 'mock-token',
                user: { id: 1 },
                guard: 'patient',
                clinic_id: '1',
            });

            const originalPost = api.post;
            api.post = async (url, body) => {
                assert.equal(url, '/v1/auth/workspace/join');
                assert.equal(body.short_code, 'NEWCLINIC');
                return {
                    success: true,
                    clinic: { id: 5, name: 'عيادة جديدة' },
                };
            };

            try {
                const res = await workspaceService.joinWorkspace({ short_code: 'newclinic' });
                assert.equal(res.success, true);
                assert.equal(getClinicId(), '5');
            } finally {
                api.post = originalPost;
            }
        });

        test('strictly rejects token longer than 64 characters before network call', async () => {
            storeAuthData({
                token: 'mock-token',
                user: { id: 1 },
                guard: 'patient',
            });

            await assert.rejects(async () => {
                await workspaceService.joinWorkspace({ token: 't'.repeat(65) });
            }, (err) => {
                return err.status === 422 && err.message.includes('رمز الـ QR غير صالح');
            });
        });

        test('strictly rejects short_code with invalid characters before network call', async () => {
            storeAuthData({
                token: 'mock-token',
                user: { id: 1 },
                guard: 'patient',
            });

            await assert.rejects(async () => {
                await workspaceService.joinWorkspace({ short_code: 'code@invalid!' });
            }, (err) => {
                return err.status === 422 && err.message.includes('كود العيادة القصير');
            });
        });
    });

    describe('activeDoctorPage Guest Redirection & Security Isolation', () => {
        test('unauthenticated guest is immediately redirected to /mobile/login without showing content', () => {
            clearAuthData();
            assert.equal(replacedUrl, null);

            initActiveDoctorPage();

            assert.equal(replacedUrl, '/mobile/login');
            // Assert content was NOT shown
            const content = domElements.get('active-doctor-content');
            assert.equal(content?.classList.contains('hidden'), true);
        });

        test('authenticated patient loads active workspace data safely', async () => {
            storeAuthData({
                token: 'valid-bearer-token',
                user: { id: 1, name: 'محمد علي' },
                guard: 'patient',
                clinic_id: '3',
            });

            const originalGet = api.get;
            api.get = async (url) => {
                return {
                    success: true,
                    data: {
                        clinic: {
                            id: 3,
                            name: 'عيادة د. حسام',
                            doctor_name: 'د. حسام السعيد',
                            specialty: 'استشاري أمراض القلب',
                            logo_url: '/logo.png',
                            branches: [{ name: 'فرع المعادي' }],
                        },
                        patient: {
                            id: 10,
                            name: 'محمد علي',
                            file_number: '10',
                        },
                    },
                };
            };

            try {
                initActiveDoctorPage();
                // Allow microtask resolution
                await new Promise(r => setTimeout(r, 10));

                const nameEl = domElements.get('active-doctor-name');
                const fileEl = domElements.get('active-doctor-file-number');
                assert.equal(nameEl?.textContent, 'د. حسام السعيد');
                assert.equal(fileEl?.textContent, 'ملف: #10');
            } finally {
                api.get = originalGet;
            }
        });

        test('missing specialty and schedule metadata render neutral states instead of invented data', async () => {
            storeAuthData({
                token: '[REDACTED:API key param]',
                user: { id: 1, name: 'مريض محلي' },
                guard: 'patient',
                clinic_id: '3',
            });

            const originalGet = api.get;
            api.get = async () => ({
                success: true,
                data: {
                    clinic: {
                        id: 3,
                        name: 'عيادة بلا تخصص أو جدول',
                        doctor_name: 'د. بلا جدول',
                        branches: [],
                    },
                    patient: { id: 10, name: 'مريض محلي' },
                },
            });

            try {
                initActiveDoctorPage();
                await new Promise(r => setTimeout(r, 10));

                const specialtyEl = domElements.get('active-doctor-specialty');
                const statusBadge = domElements.get('clinic-availability-badge');
                const statusText = domElements.get('clinic-availability-text');

                assert.notEqual(specialtyEl?.textContent, 'Consultant Internal Medicine/Cardiology');
                assert.ok(specialtyEl?.textContent, 'missing specialty should have a localized fallback');
                assert.notEqual(statusText?.textContent, 'متاح اليوم');
                assert.match(statusBadge?.className || '', /bg-clinic-bg-subtle/);
            } finally {
                api.get = originalGet;
            }
        });

        test('401 response from workspace/current immediately redirects patient to /mobile/login', async () => {
            storeAuthData({
                token: 'expired-token',
                user: { id: 1 },
                guard: 'patient',
                clinic_id: '3',
            });

            const originalGet = api.get;
            api.get = async () => {
                const err = new Error('Unauthenticated');
                err.status = 401;
                throw err;
            };

            try {
                initActiveDoctorPage();
                await new Promise(r => setTimeout(r, 10));

                assert.equal(replacedUrl, '/mobile/login');
            } finally {
                api.get = originalGet;
            }
        });
    });

    describe('QR Parsing & Custom URI Schemes Contract (parseScannedCode)', () => {
        const scannerPage = new ScanWorkspaceQrPage();

        test('parses official myclinicapp://join-workspace scheme extracting token', () => {
            const res = scannerPage.parseScannedCode('myclinicapp://join-workspace?token=WORKSPACE_TOKEN_123456');
            assert.equal(res.valid, true);
            assert.equal(res.type, 'token');
            assert.equal(res.value, 'WORKSPACE_TOKEN_123456');
        });

        test('parses official myclinicapp://join-workspace scheme extracting code', () => {
            const res = scannerPage.parseScannedCode('myclinicapp://join-workspace?code=عيادة-القلب-#7');
            assert.equal(res.valid, true);
            assert.equal(res.type, 'short_code');
            assert.equal(res.value, 'عيادة-القلب-#7');
        });

        test('parses official dlinic://join-workspace scheme extracting token', () => {
            const res = scannerPage.parseScannedCode('dlinic://join-workspace?token=DLINICTOKEN123');
            assert.equal(res.valid, true);
            assert.equal(res.type, 'token');
            assert.equal(res.value, 'DLINICTOKEN123');
        });

        test('parses official dlinic://join-workspace scheme extracting code', () => {
            const res = scannerPage.parseScannedCode('dlinic://join-workspace?code=عيادة-القلب-#7');
            assert.equal(res.valid, true);
            assert.equal(res.type, 'short_code');
            assert.equal(res.value, 'عيادة-القلب-#7');
        });

        test('strictly rejects dangerous schemes (javascript:, data:, file:) even when token is supplied', () => {
            const xssRes = scannerPage.parseScannedCode('javascript:alert(1)?token=EVILTOKEN123');
            assert.equal(xssRes.valid, false);
            assert.ok(xssRes.error.includes('غير مدعوم أو غير مصرح به'));

            const dataRes = scannerPage.parseScannedCode('data:text/html,<script>alert(1)</script>?token=EVILTOKEN123');
            assert.equal(dataRes.valid, false);
            assert.ok(dataRes.error.includes('غير مدعوم أو غير مصرح به'));

            const fileRes = scannerPage.parseScannedCode('file:///etc/passwd?token=EVILTOKEN123');
            assert.equal(fileRes.valid, false);
            assert.ok(fileRes.error.includes('غير مدعوم أو غير مصرح به'));
        });

        test('strictly rejects unknown arbitrary schemes even with valid parameters', () => {
            const res = scannerPage.parseScannedCode('unknownapp://join-workspace?token=VALIDTOKEN123');
            assert.equal(res.valid, false);
            assert.ok(res.error.includes('غير مدعوم أو غير مصرح به'));
        });

        test('strictly rejects custom schemes (myclinicapp, dlinic) targeting actions other than join-workspace', () => {
            const res1 = scannerPage.parseScannedCode('myclinicapp://view-profile?token=VALIDTOKEN123');
            assert.equal(res1.valid, false);
            assert.ok(res1.error.includes('join-workspace'));

            const res2 = scannerPage.parseScannedCode('dlinic://other-action?code=CLINIC-1');
            assert.equal(res2.valid, false);
            assert.ok(res2.error.includes('join-workspace'));
        });

        test('parses trusted app domain http/https URLs extracting token parameter', () => {
            const res = scannerPage.parseScannedCode('https://myclinic.app/join-workspace?token=ABCDEF1234567890');
            assert.equal(res.valid, true);
            assert.equal(res.type, 'token');
            assert.equal(res.value, 'ABCDEF1234567890');
        });

        test('parses localhost http/https URLs with join-workspace extracting short_code', () => {
            const res = scannerPage.parseScannedCode('http://localhost/join-workspace?short_code=CLINIC-7');
            assert.equal(res.valid, true);
            assert.equal(res.type, 'short_code');
            assert.equal(res.value, 'CLINIC-7');
        });

        test('parses http/https URLs extracting short_code parameter without uppercasing Unicode', () => {
            const res = scannerPage.parseScannedCode('https://myclinic.app/join-workspace?short_code=عيادة-الشفاء-1');
            assert.equal(res.valid, true);
            assert.equal(res.type, 'short_code');
            assert.equal(res.value, 'عيادة-الشفاء-1');
        });

        test('strictly rejects external untrusted HTTP/HTTPS domains even with join-workspace path and token', () => {
            const res = scannerPage.parseScannedCode('https://external-phishing-clinic.com/join-workspace?token=ABCDEF1234567890');
            assert.equal(res.valid, false);
            assert.equal(res.type, undefined);
            assert.ok(res.error.includes('النطاق الخارجي للرابط غير موثوق أو غير مصرح به'));
        });

        test('strictly rejects trusted domain when URL path does not target join-workspace', () => {
            const res = scannerPage.parseScannedCode('https://myclinic.app/unrelated-page?token=ABCDEF1234567890');
            assert.equal(res.valid, false);
            assert.equal(res.type, undefined);
            assert.ok(res.error.includes('join-workspace'));
        });

        test('strictly rejects join-workspace-invalid and partial matches across all schemes (exact path segment enforcement)', () => {
            // Custom scheme: myclinicapp with invalid partial segment
            const res1 = scannerPage.parseScannedCode('myclinicapp://join-workspace-invalid?token=VALIDTOKEN123');
            assert.equal(res1.valid, false);
            assert.ok(res1.error.includes('join-workspace'));

            // Custom scheme: dlinic with invalid partial segment
            const res2 = scannerPage.parseScannedCode('dlinic://join-workspace-invalid?token=VALIDTOKEN123');
            assert.equal(res2.valid, false);
            assert.ok(res2.error.includes('join-workspace'));

            // HTTP: trusted domain with join-workspace-invalid suffix
            const res3 = scannerPage.parseScannedCode('https://myclinic.app/join-workspace-invalid?token=VALIDTOKEN123');
            assert.equal(res3.valid, false);
            assert.ok(res3.error.includes('join-workspace'));

            // HTTP: trusted domain with prefix match fake-join-workspace
            const res4 = scannerPage.parseScannedCode('https://myclinic.app/fake-join-workspace?token=VALIDTOKEN123');
            assert.equal(res4.valid, false);
            assert.ok(res4.error.includes('join-workspace'));

            // Exact match must still be accepted
            const validRes = scannerPage.parseScannedCode('https://myclinic.app/join-workspace?token=VALIDTOKEN123');
            assert.equal(validRes.valid, true);
            assert.equal(validRes.value, 'VALIDTOKEN123');
        });

        test('rejects arbitrary URLs missing token or code parameters and NEVER returns URL as short_code', () => {
            const res = scannerPage.parseScannedCode('https://myclinic.app/join-workspace?ref=123');
            assert.equal(res.valid, false);
            assert.equal(res.type, undefined);
            assert.ok(res.error.includes('رابط QR غير معروف أو لا يحتوي على رمز عيادة صالح'));
        });

        test('parses plain 32-64 character token strings', () => {
            const rawToken = 'A1B2C3D4E5F6G7H8I9J0K1L2M3N4O5P6';
            const res = scannerPage.parseScannedCode(rawToken);
            assert.equal(res.valid, true);
            assert.equal(res.type, 'token');
            assert.equal(res.value, rawToken);
        });

        test('parses Unicode Arabic short_code with spaces and # and - up to 50 chars', () => {
            const arabicCode = 'عيادة النور التخصصية #42';
            const res = scannerPage.parseScannedCode(arabicCode);
            assert.equal(res.valid, true);
            assert.equal(res.type, 'short_code');
            assert.equal(res.value, arabicCode);
        });

        test('rejects empty or whitespace-only scanned input', () => {
            assert.equal(scannerPage.parseScannedCode('').valid, false);
            assert.equal(scannerPage.parseScannedCode('   ').valid, false);
            assert.equal(scannerPage.parseScannedCode(null).valid, false);
        });

        test('rejects short_code containing invalid symbols (@, $, %)', () => {
            const invalidCode = 'clinic@invalid!';
            const res = scannerPage.parseScannedCode(invalidCode);
            assert.equal(res.valid, false);
        });
    });

    describe('Guest Handoff & Auto-Join Persistence Contract', () => {
        test('guest handoff stores pending context in sessionStorage and redirects without token in URL', async () => {
            // Setup DOM elements for ScanWorkspaceQrPage confirm action
            const confirmBtn = domElements.get('confirm-add-doctor-btn') || createMockElement('confirm-add-doctor-btn');
            domElements.set('confirm-add-doctor-btn', confirmBtn);

            const scannerPage = new ScanWorkspaceQrPage();
            scannerPage.resolvedClinic = { id: 7, name: 'عيادة الرحمة', doctor_name: 'د. طارق' };
            scannerPage.lastResolvedToken = 'CONFIDENTIAL_QR_TOKEN_SECRET_999';
            scannerPage.lastResolvedCode = 'CLINIC-7';

            scannerPage.setupConfirmAction();

            // Click confirm button as unauthenticated guest
            confirmBtn.dispatchEvent({ type: 'click', preventDefault() {} });

            const pendingRaw = globalThis.sessionStorage.getItem('myclinic_pending_workspace_join');
            assert.ok(pendingRaw, 'Pending context must be stored in sessionStorage');

            const pending = JSON.parse(pendingRaw);
            assert.equal(pending.clinic_id, 7);
            assert.equal(pending.token, 'CONFIDENTIAL_QR_TOKEN_SECRET_999');
            assert.equal(pending.short_code, 'CLINIC-7');

            // Tokens must be wiped from page memory immediately
            assert.equal(scannerPage.lastResolvedToken, null);
            assert.equal(scannerPage.lastResolvedCode, null);
        });

        test('processPendingWorkspaceJoin executes joinWorkspace on authenticated user and clears storage', async () => {
            storeAuthData({
                token: 'valid-patient-jwt',
                user: { id: 10, name: 'المريض عمر' },
                guard: 'patient',
                clinic_id: 1,
            });

            globalThis.sessionStorage.setItem('myclinic_pending_workspace_join', JSON.stringify({
                clinic_id: 7,
                token: 'TESTTOKENJOIN123',
                short_code: null,
            }));

            let capturedPayload = null;
            const originalPost = api.post;
            api.post = async (url, payload) => {
                if (url.includes('/workspace/join')) {
                    capturedPayload = payload;
                    return {
                        success: true,
                        clinic: { id: 7, name: 'عيادة الأمل' }
                    };
                }
                return { success: true };
            };

            try {
                const res = await processPendingWorkspaceJoin();
                assert.ok(res?.success);
                assert.equal(capturedPayload.clinic_id, 7);
                assert.equal(capturedPayload.token, 'TESTTOKENJOIN123');

                // Must be removed from sessionStorage after fulfillment
                assert.equal(globalThis.sessionStorage.getItem('myclinic_pending_workspace_join'), null);
            } finally {
                api.post = originalPost;
            }
        });

        test('processPendingWorkspaceJoin clears storage on failure to prevent persistent retries', async () => {
            storeAuthData({
                token: 'valid-patient-jwt',
                user: { id: 10 },
                guard: 'patient',
                clinic_id: 1,
            });

            globalThis.sessionStorage.setItem('myclinic_pending_workspace_join', JSON.stringify({
                clinic_id: 999,
                token: 'EXPIRED_TOKEN',
            }));

            const originalPost = api.post;
            api.post = async () => {
                const err = new Error('Token expired');
                err.status = 422;
                throw err;
            };

            try {
                const res = await processPendingWorkspaceJoin();
                assert.equal(res, null);

                // Must be removed from sessionStorage on failure to prevent loops
                assert.equal(globalThis.sessionStorage.getItem('myclinic_pending_workspace_join'), null);
            } finally {
                api.post = originalPost;
            }
        });

        test('processPendingWorkspaceJoin retains storage on network error (no status)', async () => {
            storeAuthData({
                token: 'valid-patient-jwt',
                user: { id: 10 },
                guard: 'patient',
                clinic_id: 1,
            });

            globalThis.sessionStorage.setItem('myclinic_pending_workspace_join', JSON.stringify({
                clinic_id: 88,
                token: 'NETTOKEN123',
            }));

            const originalPost = api.post;
            api.post = async () => {
                const err = new Error('Network timeout');
                // No status code on network failure
                throw err;
            };

            try {
                const res = await processPendingWorkspaceJoin();
                assert.equal(res, null);

                // Context MUST be retained on network failure for later retry
                assert.ok(globalThis.sessionStorage.getItem('myclinic_pending_workspace_join'));
            } finally {
                api.post = originalPost;
            }
        });

        test('processPendingWorkspaceJoin retains storage on 429 rate limit or 5xx server errors', async () => {
            storeAuthData({
                token: 'valid-patient-jwt',
                user: { id: 10 },
                guard: 'patient',
                clinic_id: 1,
            });

            // Test 429
            globalThis.sessionStorage.setItem('myclinic_pending_workspace_join', JSON.stringify({
                clinic_id: 88,
                token: 'RATELIMIT123',
            }));

            const originalPost = api.post;
            api.post = async () => {
                const err = new Error('Too Many Requests');
                err.status = 429;
                throw err;
            };

            try {
                await processPendingWorkspaceJoin();
                assert.ok(globalThis.sessionStorage.getItem('myclinic_pending_workspace_join'), 'Must retain on 429');
            } finally {
                api.post = originalPost;
            }

            // Test 503
            api.post = async () => {
                const err = new Error('Service Unavailable');
                err.status = 503;
                throw err;
            };

            try {
                await processPendingWorkspaceJoin();
                assert.ok(globalThis.sessionStorage.getItem('myclinic_pending_workspace_join'), 'Must retain on 503');
            } finally {
                api.post = originalPost;
            }
        });

        test('processPendingWorkspaceJoin clears storage on 401, 403, 404, or 422 permanent client errors', async () => {
            storeAuthData({
                token: 'valid-patient-jwt',
                user: { id: 10 },
                guard: 'patient',
                clinic_id: 1,
            });

            const originalPost = api.post;
            for (const permanentStatus of [401, 403, 404, 422]) {
                globalThis.sessionStorage.setItem('myclinic_pending_workspace_join', JSON.stringify({
                    clinic_id: 999,
                    token: `FAIL_TOKEN_${permanentStatus}`,
                }));

                api.post = async () => {
                    const err = new Error(`Error ${permanentStatus}`);
                    err.status = permanentStatus;
                    throw err;
                };

                try {
                    const res = await processPendingWorkspaceJoin();
                    assert.equal(res, null);
                    assert.equal(
                        globalThis.sessionStorage.getItem('myclinic_pending_workspace_join'),
                        null,
                        `Storage must be cleared on status ${permanentStatus}`
                    );
                } finally {
                    api.post = originalPost;
                }
            }
        });

        test('processPendingWorkspaceJoin clears expired storage and returns null when TTL exceeded', async () => {
            storeAuthData({
                token: 'valid-patient-jwt',
                user: { id: 10 },
                guard: 'patient',
                clinic_id: 1,
            });

            // Set timestamp 25 hours ago (> 24h TTL)
            const twentyFiveHoursAgo = Date.now() - (25 * 60 * 60 * 1000);
            globalThis.sessionStorage.setItem('myclinic_pending_workspace_join', JSON.stringify({
                clinic_id: 42,
                token: 'EXPIRED_TTL_TOKEN',
                timestamp: twentyFiveHoursAgo,
            }));

            let apiCalled = false;
            const originalPost = api.post;
            api.post = async () => {
                apiCalled = true;
                return { success: true };
            };

            try {
                const res = await processPendingWorkspaceJoin();
                assert.equal(res, null);
                assert.equal(apiCalled, false, 'API must not be called when TTL expired');
                assert.equal(globalThis.sessionStorage.getItem('myclinic_pending_workspace_join'), null);
            } finally {
                api.post = originalPost;
            }
        });

        test('processPendingWorkspaceJoin strictly bypasses auto-join for staff accounts (patient-only endpoint)', async () => {
            // Staff authenticated via staff guard
            storeAuthData({
                token: 'staff-secret-token',
                user: { id: 99, name: 'د. مصطفى' },
                guard: 'staff',
                clinic_id: 2,
            });

            globalThis.sessionStorage.setItem('myclinic_pending_workspace_join', JSON.stringify({
                clinic_id: 3,
                token: 'PATIENT_ONLY_TOKEN',
            }));

            let apiCalled = false;
            const originalPost = api.post;
            api.post = async () => {
                apiCalled = true;
                return { success: true };
            };

            try {
                const res = await processPendingWorkspaceJoin();
                assert.equal(res, null);
                assert.equal(apiCalled, false, 'API must NOT be called for staff users');
            } finally {
                api.post = originalPost;
            }
        });

        test('processPendingWorkspaceJoin returns null when unauthenticated without clearing context', async () => {
            clearAuthData();

            globalThis.sessionStorage.setItem('myclinic_pending_workspace_join', JSON.stringify({
                clinic_id: 5,
                token: 'WAITING_AUTH_TOKEN',
            }));

            const res = await processPendingWorkspaceJoin();
            assert.equal(res, null);

            // Context must be retained in storage awaiting successful login
            assert.ok(globalThis.sessionStorage.getItem('myclinic_pending_workspace_join'));
        });
    });
});
