import { beforeEach, describe, expect, it, vi } from 'vitest';

const storage = new Map();
globalThis.localStorage = {
  getItem: (key) => storage.get(key) ?? null,
  setItem: (key, value) => storage.set(key, String(value)),
  removeItem: (key) => storage.delete(key),
};
globalThis.sessionStorage = globalThis.localStorage;
globalThis.window = { location: { search: '', href: '' } };
globalThis.document = { querySelector: () => null };

const apiService = await import('../../../resources/js/mobile/services/apiService.js');

describe('clinic flow mobile contracts', () => {
  beforeEach(() => storage.clear());

  it('keeps role specific auth state and clinic context', () => {
    apiService.storeAuthData({ token: 'secret', user: { id: 1 }, guard: 'patient', clinic_id: '7' });
    expect(apiService.getAuthGuard()).toBe('patient');
    expect(apiService.getClinicId()).toBe('7');
    apiService.clearAuthData();
    expect(apiService.getAuthToken()).toBeNull();
    expect(apiService.getClinicId()).toBe('7');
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
});
