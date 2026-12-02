import { beforeEach, describe, expect, it, vi } from 'vitest';

const storage = new Map();
const session = new Map();
globalThis.localStorage = {
  getItem: (key) => storage.get(key) ?? null,
  setItem: (key, value) => storage.set(key, String(value)),
  removeItem: (key) => storage.delete(key),
};
globalThis.sessionStorage = {
  getItem: (key) => session.get(key) ?? null,
  setItem: (key, value) => session.set(key, String(value)),
  removeItem: (key) => session.delete(key),
};
globalThis.location = { origin: 'https://clinic.example.test', search: '', href: '', pathname: '/mobile/appointments' };
globalThis.window = { location: globalThis.location };
globalThis.document = { querySelector: () => null };
vi.stubGlobal('navigator', { userAgent: 'Vitest browser fixture' });

const apiService = await import('../../../resources/js/mobile/services/apiService.js');

describe('clinic flow mobile contracts', () => {
  beforeEach(() => {
    storage.clear();
    session.clear();
  });

  it('keeps role specific auth state and clinic context', () => {
    apiService.storeAuthData({ token: 'secret', user: { id: 1 }, guard: 'patient', clinic_id: '7' });
    expect(apiService.getAuthGuard()).toBe('patient');
    expect(apiService.getClinicId()).toBe('7');
    localStorage.setItem('myclinic_branch_id', '17');
    apiService.clearAuthData();
    expect(apiService.getAuthToken()).toBeNull();
    expect(apiService.getClinicId()).toBe('7');
    expect(localStorage.getItem('myclinic_branch_id')).toBeNull();
  });

  it('clears clinic and branch context when a workspace is explicitly invalidated', () => {
    apiService.setClinicId('7');
    localStorage.setItem('myclinic_branch_id', '17');
    sessionStorage.setItem('myclinic_branch_id', '17');

    apiService.clearClinicContext();

    expect(apiService.getClinicId()).toBeNull();
    expect(localStorage.getItem('myclinic_branch_id')).toBeNull();
    expect(sessionStorage.getItem('myclinic_branch_id')).toBeNull();
  });

  it('clears a branch selection when the active clinic changes', () => {
    apiService.setClinicId('7');
    localStorage.setItem('myclinic_branch_id', '17');
    sessionStorage.setItem('myclinic_branch_id', '17');

    apiService.setClinicId('8');

    expect(apiService.getClinicId()).toBe('8');
    expect(localStorage.getItem('myclinic_branch_id')).toBeNull();
    expect(sessionStorage.getItem('myclinic_branch_id')).toBeNull();
  });

  it('rejects a booking request without an explicit clinic', () => {
    expect(() => apiService.requireClinicId()).toThrow(/لم يتم تحديد العيادة/);
  });

  it('normalizes the baseline Egyptian phone numbers', () => {
    expect(apiService.normalizePhone('+201099248764')).toBe('01099248764');
    expect(apiService.isValidEgyptianPhone('01099248764')).toBe(true);
  });

  it('exposes stable API error fields for failed requests', async () => {
    const original = globalThis.fetch;
    globalThis.fetch = vi.fn().mockResolvedValue({ ok: false, status: 409, json: async () => ({ success: false, error_code: 'SLOT_UNAVAILABLE', errors: [] }) });
    await expect(apiService.api.post('/v1/appointments', {})).rejects.toMatchObject({ status: 409 });
    globalThis.fetch = original;
  });

  it('invalidates an unchanged expired token after an authenticated API response', async () => {
    const originalFetch = globalThis.fetch;
    const originalDispatch = window.dispatchEvent;
    let invalidationEvent = null;
    window.dispatchEvent = event => { invalidationEvent = event; return true; };
    apiService.storeAuthData({ token: 'expired-session', user: { id: 1 }, guard: 'patient', clinic_id: '7' });
    globalThis.fetch = vi.fn().mockResolvedValue({ ok: false, status: 401, json: async () => ({}) });

    try {
      await expect(apiService.api.get('/v1/patient/profile')).rejects.toMatchObject({ status: 401 });

      expect(apiService.getAuthToken()).toBeNull();
      expect(invalidationEvent?.type).toBe('mobile:session-invalidated');
    } finally {
      globalThis.fetch = originalFetch;
      window.dispatchEvent = originalDispatch;
    }
  });

  it('does not clear a newer login when an older request returns unauthorized', async () => {
    const originalFetch = globalThis.fetch;
    const originalDispatch = window.dispatchEvent;
    let invalidationEvent = null;
    window.dispatchEvent = event => { invalidationEvent = event; return true; };
    apiService.storeAuthData({ token: 'old-session', user: { id: 1 }, guard: 'patient', clinic_id: '7' });
    globalThis.fetch = vi.fn(async () => {
      apiService.storeAuthData({ token: 'new-session', user: { id: 2 }, guard: 'patient', clinic_id: '8' });
      return { ok: false, status: 401, json: async () => ({}) };
    });

    try {
      await expect(apiService.api.get('/v1/patient/profile')).rejects.toMatchObject({ status: 401 });

      expect(apiService.getAuthToken()).toBe('new-session');
      expect(invalidationEvent).toBeNull();
    } finally {
      globalThis.fetch = originalFetch;
      window.dispatchEvent = originalDispatch;
    }
  });
});
