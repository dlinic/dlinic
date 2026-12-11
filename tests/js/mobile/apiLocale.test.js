import { afterEach, describe, expect, it, vi } from 'vitest';

async function setup(lang) {
  vi.resetModules();
  const originalFetch = vi.fn(() => Promise.resolve('ok'));
  const win = { location: { href: 'https://dlinic.tech/mobile/doctor-admin/services-pricing', origin: 'https://dlinic.tech' }, fetch: originalFetch };
  vi.stubGlobal('window', win);
  vi.stubGlobal('document', { documentElement: { getAttribute: () => lang } });
  vi.stubGlobal('fetch', originalFetch);
  const { initApiLocale } = await import('../../../resources/js/mobile/services/apiLocale.js');
  initApiLocale();
  return { win, originalFetch };
}

describe('API requests carry the page language', () => {
  afterEach(() => {
    vi.unstubAllGlobals();
  });

  it('adds Accept-Language to the app\'s own API requests', async () => {
    const { win, originalFetch } = await setup('ar');
    await win.fetch('/api/v1/services/16', { method: 'PUT', headers: { 'Content-Type': 'application/json' } });

    const [, init] = originalFetch.mock.calls[0];
    expect(init.method).toBe('PUT');
    expect(init.headers.get('Accept-Language')).toBe('ar');
    expect(init.headers.get('Content-Type')).toBe('application/json');
  });

  it('keeps a language the request already chose', async () => {
    const { win, originalFetch } = await setup('ar');
    await win.fetch('/api/v1/services', { headers: { 'Accept-Language': 'en' } });

    expect(originalFetch.mock.calls[0][1].headers).toEqual({ 'Accept-Language': 'en' });
  });

  it('leaves pages and other sites alone', async () => {
    const { win, originalFetch } = await setup('ar');
    await win.fetch('/mobile/home');
    await win.fetch('https://example.com/api/x');

    expect(originalFetch.mock.calls[0]).toEqual(['/mobile/home']);
    expect(originalFetch.mock.calls[1]).toEqual(['https://example.com/api/x']);
  });
});
