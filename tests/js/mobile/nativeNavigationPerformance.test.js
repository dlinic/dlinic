import { afterEach, describe, expect, it, vi } from 'vitest';

vi.mock('../../../resources/js/mobile/services/themeManager.js', () => ({ initTheme: vi.fn() }));
vi.mock('../../../resources/js/mobile/services/drawerManager.js', () => ({ initDrawer: vi.fn() }));
vi.mock('../../../resources/js/mobile/services/simulatorClock.js', () => ({ initSimulatorClock: vi.fn() }));

const { clearPageCache, prefetchUrl } = await import('../../../resources/js/mobile/services/inFrameNavigator.js');

describe('mobile navigation prefetching', () => {
  afterEach(() => {
    clearPageCache();
    vi.unstubAllGlobals();
  });

  it('does not issue speculative page requests inside NativePHP', async () => {
    const fetch = vi.fn();
    vi.stubGlobal('navigator', { userAgent: 'Android WebView NativePHP/Android' });
    vi.stubGlobal('fetch', fetch);

    await prefetchUrl('http://localhost/mobile/home');

    expect(fetch).not.toHaveBeenCalled();
  });

  it('shares an in-flight prefetch between concurrent requests on the web', async () => {
    let finish;
    const fetch = vi.fn(() => new Promise(resolve => { finish = resolve; }));
    vi.stubGlobal('navigator', { userAgent: 'Desktop Chrome' });
    vi.stubGlobal('window', { location: { origin: 'http://localhost' } });
    vi.stubGlobal('localStorage', { getItem: () => null });
    vi.stubGlobal('sessionStorage', { getItem: () => null });
    vi.stubGlobal('fetch', fetch);

    const first = prefetchUrl('http://localhost/mobile/home');
    const second = prefetchUrl('http://localhost/mobile/home');
    expect(fetch).toHaveBeenCalledTimes(1);
    finish({ ok: true, text: async () => '<main>home</main>' });
    await Promise.all([first, second]);
  });
});
