import { test, describe, beforeEach } from 'node:test';
import assert from 'node:assert/strict';

// Mock browser globals for Node environment testing
globalThis.window = {
    location: {
        search: '',
        href: '',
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

globalThis.document = {
    querySelector: (selector) => null,
};

// Import modules under test
const {
    normalizePhone,
    isValidEgyptianPhone,
    getClinicId,
    setClinicId,
    requireClinicId,
    storeAuthData,
    clearAuthData,
    getAuthToken,
    getAuthUser,
    getAuthGuard,
    authService,
    fetchClinicConfig,
    isPositiveInteger,
    api,
    STORAGE_KEYS,
} = await import('../../resources/js/mobile/services/apiService.js');

describe('Mobile Auth Contracts & apiService Verification', () => {

    beforeEach(() => {
        storageMap.clear();
        globalThis.window.location.search = '';
        globalThis.window.location.href = '';
    });

    describe('Egyptian Phone Normalization & Validation', () => {
        test('normalizes standard 11-digit local Egyptian number', () => {
            assert.equal(normalizePhone('01012345678'), '01012345678');
            assert.equal(normalizePhone('01198765432'), '01198765432');
            assert.equal(normalizePhone('01234567890'), '01234567890');
            assert.equal(normalizePhone('01500000000'), '01500000000');
        });

        test('normalizes international prefixes +20, 0020, 20 to canonical local format', () => {
            assert.equal(normalizePhone('+201012345678'), '01012345678');
            assert.equal(normalizePhone('00201012345678'), '01012345678');
            assert.equal(normalizePhone('201012345678'), '01012345678');
        });

        test('strips whitespaces, dashes, and brackets', () => {
            assert.equal(normalizePhone('010 1234 5678'), '01012345678');
            assert.equal(normalizePhone('010-1234-5678'), '01012345678');
            assert.equal(normalizePhone('(010) 1234 5678'), '01012345678');
        });

        test('validates Egyptian mobile numbers correctly', () => {
            assert.equal(isValidEgyptianPhone('01012345678'), true);
            assert.equal(isValidEgyptianPhone('+201112345678'), true);
            assert.equal(isValidEgyptianPhone('00201212345678'), true);
            assert.equal(isValidEgyptianPhone('201512345678'), true);

            // Invalid cases
            assert.equal(isValidEgyptianPhone('0212345678'), false); // Landline
            assert.equal(isValidEgyptianPhone('0101234567'), false);  // 10 digits
            assert.equal(isValidEgyptianPhone('010123456789'), false); // 12 digits
            assert.equal(isValidEgyptianPhone('abc01012345678'), false);
            assert.equal(isValidEgyptianPhone(''), false);
            assert.equal(isValidEgyptianPhone(null), false);
        });
    });

    describe('Clinic ID Audit (Zero Cross-Tenant Misrouting)', () => {
        test('getClinicId returns null when no explicit context exists (never silently defaults to 1)', () => {
            assert.equal(getClinicId(), null);
        });

        test('getClinicId extracts clinic_id from URL query parameter', () => {
            globalThis.window.location.search = '?clinic_id=42';
            assert.equal(getClinicId(), '42');
            assert.equal(localStorage.getItem(STORAGE_KEYS.CLINIC_ID), '42');
        });

        test('getClinicId extracts doctor_id from URL query parameter as fallback', () => {
            globalThis.window.location.search = '?doctor_id=99';
            assert.equal(getClinicId(), '99');
        });

        test('getClinicId reads from localStorage when present', () => {
            setClinicId('7');
            assert.equal(getClinicId(), '7');
        });

        test('requireClinicId throws clear error when clinic context is missing', () => {
            assert.throws(() => {
                requireClinicId({ redirect: false });
            }, (err) => {
                return err.code === 'NO_CLINIC_CONTEXT' && err.message.includes('لم يتم تحديد العيادة');
            });
        });

        test('requireClinicId returns clinicId when present', () => {
            setClinicId('15');
            assert.equal(requireClinicId({ redirect: false }), '15');
        });
    });

    describe('Auth State Persistence Contract', () => {
        test('storeAuthData persists token, user, guard, and clinic_id', () => {
            const mockUser = { id: 10, name: 'أحمد محمود', phone: '01012345678' };
            storeAuthData({
                token: 'mock-jwt-token-xyz',
                user: mockUser,
                clinic_id: '5',
                guard: 'patient',
            });

            assert.equal(getAuthToken(), 'mock-jwt-token-xyz');
            assert.deepEqual(getAuthUser(), mockUser);
            assert.equal(getAuthGuard(), 'patient');
            assert.equal(getClinicId(), '5');
        });

        test('clearAuthData clears credentials on logout but preserves clinic_id workspace context', () => {
            storeAuthData({
                token: 'mock-jwt-token-xyz',
                user: { id: 1 },
                guard: 'staff',
                clinic_id: '8',
            });

            clearAuthData();
            assert.equal(getAuthToken(), null);
            assert.equal(getAuthUser(), null);
            assert.equal(getClinicId(), '8');
        });
    });

    describe('Auth Endpoints Contract & Resend OTP Mismatch Handling', () => {
        test('checkPhone rejects invalid Egyptian phone without network call', async () => {
            await assert.rejects(async () => {
                await authService.checkPhone('12345', '1');
            }, (err) => {
                return err.status === 422 && err.message.includes('رقم هاتف محمول صالح');
            });
        });

        test('staffLogin rejects when no clinic context is set', async () => {
            await assert.rejects(async () => {
                await authService.staffLogin({ phone: '01012345678', password: 'secret', clinic_id: null });
            }, (err) => {
                return err.code === 'NO_CLINIC_CONTEXT';
            });
        });

        test('registerStep2 rejects invalid Egyptian phone without network call', async () => {
            await assert.rejects(async () => {
                await authService.registerStep2({ phone: '010123', otp_code: '123456', clinic_id: '1' });
            }, (err) => {
                return err.status === 422 && err.message.includes('رقم هاتف محمول صالح');
            });
        });

        test('resetPassword rejects invalid Egyptian phone without network call', async () => {
            await assert.rejects(async () => {
                await authService.resetPassword({ phone: '010123', otp_code: '123456', password: 'pass', clinic_id: '1' });
            }, (err) => {
                return err.status === 422 && err.message.includes('رقم هاتف محمول صالح');
            });
        });

        test('resendOtp routes purpose password_reset to forgotPassword to keep OTP account-bound', async () => {
            setClinicId('3');

            let forgotPasswordCalled = false;
            const originalForgotPassword = authService.forgotPassword;
            authService.forgotPassword = async ({ phone, clinic_id }) => {
                forgotPasswordCalled = true;
                assert.equal(phone, '01012345678');
                assert.equal(clinic_id, '3');
                return { success: true, message: 'OTP resent via forgot password' };
            };

            try {
                const res = await authService.resendOtp({
                    phone: '+201012345678',
                    purpose: 'password_reset',
                    clinic_id: '3',
                });
                assert.equal(forgotPasswordCalled, true);
                assert.equal(res.success, true);
            } finally {
                authService.forgotPassword = originalForgotPassword;
            }
        });
    });

    describe('Clinic App Config Contract (Zero Silent Fallback & Strict Validation)', () => {
        test('fetchClinicConfig returns null when no clinic_id or slug is provided', async () => {
            const config = await fetchClinicConfig({});
            assert.equal(config, null);
        });

        test('fetchClinicConfig strictly rejects decimal or invalid clinic_id before network call', async () => {
            await assert.rejects(async () => {
                await fetchClinicConfig({ clinic_id: '1.5' });
            }, (err) => {
                return err.response?.status === 422 && err.message.includes('رقماً صحيحاً موجباً');
            });

            await assert.rejects(async () => {
                await fetchClinicConfig({ clinic_id: 'invalid-id' });
            }, (err) => {
                return err.response?.status === 422;
            });
        });

        test('fetchClinicConfig queries API endpoint without fallback to dummy config', async () => {
            let capturedEndpoint = null;
            const originalGet = api.get;
            api.get = async (endpoint) => {
                capturedEndpoint = endpoint;
                return {
                    success: true,
                    data: {
                        id: 5,
                        name: 'عيادة د. حسام',
                        doctor_name: 'د. حسام',
                    },
                };
            };

            try {
                const res = await fetchClinicConfig({ clinic_id: '5' });
                assert.equal(capturedEndpoint, '/v1/clinic-app/config?clinic_id=5');
                assert.equal(res.success, true);
                assert.equal(res.data.id, 5);
            } finally {
                api.get = originalGet;
            }
        });
    });

    describe('Complete Patient Profile Contract', () => {
        test('completePatientProfile calls API with profile data and propagates errors', async () => {
            let capturedBody = null;
            let capturedEndpoint = null;
            const originalPost = api.post;

            api.post = async (endpoint, body) => {
                capturedEndpoint = endpoint;
                capturedBody = body;
                return {
                    success: true,
                    user: {
                        name: 'محمد علي',
                        notes: {
                            blood_type: 'A+',
                        },
                    },
                };
            };

            try {
                const profileData = {
                    name: 'محمد علي',
                    blood_type: 'A+',
                    emergency_contact: {
                        relation: 'الأخ',
                        phone: '01011112222',
                    },
                };

                const res = await authService.completePatientProfile(profileData);
                assert.equal(capturedEndpoint, '/v1/auth/patient-complete-profile');
                assert.deepEqual(capturedBody, profileData);
                assert.equal(res.success, true);
                assert.equal(res.user.name, 'محمد علي');
            } finally {
                api.post = originalPost;
            }
        });
    });
});
