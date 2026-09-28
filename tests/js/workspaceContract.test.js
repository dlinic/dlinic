import { test, describe, beforeEach } from 'node:test';
import assert from 'node:assert/strict';

// Mock browser globals for Node environment testing
let replacedUrl = null;
globalThis.window = {
    location: {
        search: '',
        href: '',
        pathname: '/active-doctor',
        replace: (url) => {
            replacedUrl = url;
            globalThis.window.location.href = url;
        },
    },
};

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
        addEventListener() {},
        querySelector() { return createMockElement('child'); },
    };
}

globalThis.document = {
    readyState: 'complete',
    addEventListener() {},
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
    default: api,
} = await import('../../resources/js/mobile/services/apiService.js');

const {
    initActiveDoctorPage,
} = await import('../../resources/js/mobile/pages/activeDoctorPage.js');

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
});
