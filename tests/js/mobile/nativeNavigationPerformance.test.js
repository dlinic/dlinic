import { afterEach, describe, expect, it, vi } from 'vitest';

vi.mock('../../../resources/js/mobile/services/themeManager.js', () => ({ initTheme: vi.fn() }));
vi.mock('../../../resources/js/mobile/services/drawerManager.js', () => ({ initDrawer: vi.fn() }));
vi.mock('../../../resources/js/mobile/services/simulatorClock.js', () => ({ initSimulatorClock: vi.fn() }));

const navigator = await import('../../../resources/js/mobile/services/inFrameNavigator.js');
const {
  clearPageCache,
  dispatchNavigationEvent,
  executePageScripts,
  installPageCacheMutationInvalidation,
  prefetchUrl,
  prefetchUrlsSequentially,
  prioritizeNavigationRequest,
} = navigator;

function makeStorage(values = {}) {
  const data = new Map(Object.entries(values));
  return {
    getItem: key => data.get(key) ?? null,
    setItem: (key, value) => data.set(key, String(value)),
    removeItem: key => data.delete(key),
  };
}

function makeResponse(url, html = '<html><body><main>ok</main></body></html>', overrides = {}) {
  return {
    ok: true,
    status: 200,
    url: String(url),
    redirected: false,
    text: vi.fn().mockResolvedValue(html),
    ...overrides,
  };
}

function setupNativeContext({ user = 'patient-1', guard = 'patient', clinic = '12', token = 'token-1' } = {}) {
  const localStorage = makeStorage({
    myclinic_auth_token: token,
    myclinic_auth_guard: guard,
    myclinic_auth_user: JSON.stringify({ id: user }),
    myclinic_clinic_id: clinic,
  });
  const sessionStorage = makeStorage();
  const fetch = vi.fn(async url => makeResponse(url));

  vi.stubGlobal('navigator', { userAgent: 'Android WebView NativePHP/Android' });
  vi.stubGlobal('window', {
    location: { origin: 'http://localhost', href: 'http://localhost/mobile/home' },
  });
  vi.stubGlobal('localStorage', localStorage);
  vi.stubGlobal('sessionStorage', sessionStorage);
  vi.stubGlobal('fetch', fetch);

  return { fetch, localStorage, sessionStorage };
}

describe('NativePHP mobile navigation performance', () => {
  afterEach(() => {
    clearPageCache();
    vi.useRealTimers();
    vi.unstubAllGlobals();
  });

  it('warms eligible NativePHP tabs and reuses a fresh response', async () => {
    const { fetch } = setupNativeContext();
    const url = 'http://localhost/mobile/home';

    await prefetchUrl(url);
    await prefetchUrl(url);

    expect(fetch).toHaveBeenCalledTimes(1);
    expect(fetch).toHaveBeenCalledWith(url, expect.objectContaining({ cache: 'no-store' }));
  });

  it('keeps in-memory tab copies in the trusted Android app, scoped to the signed-in account', async () => {
    const { fetch, localStorage } = setupNativeContext();
    window.location = { protocol: 'https:', origin: 'https://clinic.example', href: 'https://clinic.example/mobile/home' };
    vi.stubGlobal('navigator', { userAgent: 'Android WebView NativePHP/Android DlinicApp' });
    const url = 'https://clinic.example/mobile/home';

    await prefetchUrl(url);
    await prefetchUrl(url);
    expect(fetch).toHaveBeenCalledTimes(1);

    localStorage.setItem('myclinic_auth_token', 'token-2');
    await prefetchUrl(url);
    expect(fetch).toHaveBeenCalledTimes(2);
  });

  it('never keeps chat or other sensitive screens in the trusted Android app', async () => {
    const { fetch } = setupNativeContext();
    window.location = { protocol: 'https:', origin: 'https://clinic.example', href: 'https://clinic.example/mobile/home' };
    vi.stubGlobal('navigator', { userAgent: 'Android WebView NativePHP/Android DlinicApp' });

    await prefetchUrl('https://clinic.example/mobile/chat');
    await prefetchUrl('https://clinic.example/mobile/doctor-admin/chat-inbox');
    await prefetchUrl('https://clinic.example/mobile/booking/payment');

    expect(fetch).not.toHaveBeenCalled();
  });

  it('expires warm pages after two minutes', async () => {
    const { fetch } = setupNativeContext();
    const url = 'http://localhost/mobile/home';
    vi.useFakeTimers();
    vi.setSystemTime(1000);

    await prefetchUrl(url);
    vi.advanceTimersByTime(120001);
    await prefetchUrl(url);

    expect(fetch).toHaveBeenCalledTimes(2);
  });

  it('does not cache an error response or a sign-in redirect', async () => {
    const { fetch } = setupNativeContext();
    const url = 'http://localhost/mobile/home';
    fetch
      .mockImplementationOnce(async requestUrl => makeResponse(requestUrl, '<html>login</html>', {
        url: 'http://localhost/mobile/login',
        redirected: true,
      }))
      .mockImplementationOnce(async requestUrl => makeResponse(requestUrl, 'error', { ok: false }))
      .mockImplementation(async requestUrl => makeResponse(requestUrl));

    await prefetchUrl(url);
    await prefetchUrl(url);
    await prefetchUrl(url);

    expect(fetch).toHaveBeenCalledTimes(3);
  });

  it('never warms authentication, chat, notifications, booking, payment, or queue screens', async () => {
    const { fetch } = setupNativeContext();
    const unsafePaths = [
      '/mobile/login',
      '/mobile/chat',
      '/mobile/notifications',
      '/mobile/booking',
      '/mobile/booking/payment',
      '/mobile/booking/queue-tracker',
      '/mobile/doctor-admin/chat-inbox',
    ];

    await Promise.all(unsafePaths.map(path => prefetchUrl(`http://localhost${path}`)));

    expect(fetch).not.toHaveBeenCalled();
  });

  it('does not share a warm page across users, roles, or clinics', async () => {
    const { fetch, localStorage } = setupNativeContext();
    const url = 'http://localhost/mobile/home';

    await prefetchUrl(url);
    localStorage.setItem('myclinic_auth_token', 'token-2');
    localStorage.setItem('myclinic_auth_guard', 'staff');
    localStorage.setItem('myclinic_auth_user', JSON.stringify({ id: 'doctor-1' }));
    localStorage.setItem('myclinic_clinic_id', '44');
    await prefetchUrl(url);

    expect(fetch).toHaveBeenCalledTimes(2);
  });

  it('does not share a warm page across branches', async () => {
    const { fetch, localStorage } = setupNativeContext({ user: 'doctor-branch', guard: 'staff', clinic: '41' });
    const url = 'http://localhost/mobile/doctor-admin/dashboard';

    await prefetchUrl(url);
    localStorage.setItem('myclinic_branch_id', '412');
    await prefetchUrl(url);

    expect(fetch).toHaveBeenCalledTimes(2);
  });

  it('clears cached private HTML when session revalidation fails', async () => {
    const { fetch } = setupNativeContext({ user: 'expired-patient', clinic: '41', token: 'expired-token' });
    const url = 'http://localhost/mobile/home';
    fetch.mockResolvedValueOnce(makeResponse(url, '<main>private cached html</main>'));
    await prefetchUrl(url);

    const viewport = { innerHTML: 'previous private page', scrollTop: 0, style: {}, setAttribute() {}, removeAttribute() {} };
    vi.stubGlobal('document', {
      title: 'Home',
      body: { appendChild() {} },
      querySelectorAll: () => [],
      addEventListener() {},
      dispatchEvent() {},
      getElementById(id) { return id === 'mobile-main-viewport' ? viewport : null; },
    });
    vi.stubGlobal('window', {
      location: { origin: 'http://localhost', href: url },
      history: { pushState: (_state, _title, nextUrl) => { window.location.href = nextUrl; } },
      addEventListener() {},
    });
    vi.stubGlobal('DOMParser', class {
      parseFromString(html) {
        return {
          title: 'Home',
          getElementById(id) { return id === 'mobile-main-viewport' ? { innerHTML: html } : null; },
          querySelectorAll: () => [],
        };
      }
    });
    navigator.initInFrameNavigator();
    fetch.mockResolvedValueOnce(makeResponse(url, '', { ok: false, status: 401 }));

    await navigator.navigateToUrl(url);
    await new Promise(resolve => setTimeout(resolve, 0));

    expect(viewport.innerHTML).toBe('');
    expect(window.location.href).toBe(url);
  });

  it('revalidates a restored URL under the current actor instead of replaying another actor cache', async () => {
    const { fetch, localStorage } = setupNativeContext({ user: 'patient-old', clinic: '41', token: 'token-old' });
    const url = 'http://localhost/mobile/home';
    fetch.mockResolvedValueOnce(makeResponse(url, '<main>old patient private data</main>'));
    await prefetchUrl(url);

    const viewport = { innerHTML: 'old patient private data', scrollTop: 0, style: {}, setAttribute() {}, removeAttribute() {} };
    vi.stubGlobal('document', {
      title: 'Home',
      body: { appendChild() {} },
      querySelectorAll: () => [],
      addEventListener() {},
      dispatchEvent() {},
      getElementById(id) { return id === 'mobile-main-viewport' ? viewport : null; },
    });
    vi.stubGlobal('window', {
      location: { origin: 'http://localhost', href: url },
      history: { pushState: (_state, _title, nextUrl) => { window.location.href = nextUrl; } },
      addEventListener() {},
    });
    vi.stubGlobal('DOMParser', class {
      parseFromString(html) {
        return {
          title: 'Home',
          getElementById(id) { return id === 'mobile-main-viewport' ? { innerHTML: html } : null; },
          querySelectorAll: () => [],
        };
      }
    });
    navigator.initInFrameNavigator();

    localStorage.setItem('myclinic_auth_token', 'token-new');
    localStorage.setItem('myclinic_auth_user', JSON.stringify({ id: 'patient-new' }));
    localStorage.setItem('myclinic_auth_guard', 'patient');
    localStorage.setItem('myclinic_clinic_id', '44');
    fetch.mockResolvedValueOnce(makeResponse(url, '<main>new patient data</main>'));
    const restoredNavigation = navigator.navigateToUrl(url, false);

    expect(viewport.innerHTML).toBe('');
    await restoredNavigation;

    expect(fetch).toHaveBeenCalledTimes(2);
    expect(viewport.innerHTML).toBe('<main>new patient data</main>');
  });

  it('limits the cache to eight recent pages', async () => {
    const { fetch } = setupNativeContext();
    const pages = [
      '/mobile/home',
      '/mobile/appointments',
      '/mobile/profile',
      '/mobile/doctor-admin/dashboard',
      '/mobile/doctor-admin/patients',
      '/mobile/doctor-admin/settings',
      '/mobile/doctor-admin/schedules',
      '/mobile/doctor-admin/calendar',
      '/mobile/doctor-admin/video-calls',
    ];

    for (const path of pages) await prefetchUrl(`http://localhost${path}`);
    await prefetchUrl('http://localhost/mobile/home');

    expect(fetch).toHaveBeenCalledTimes(10);
  });

  it('starts only one speculative page request at a time', async () => {
    const { fetch } = setupNativeContext();
    let finishFirst;
    fetch.mockImplementationOnce(() => new Promise(resolve => { finishFirst = resolve; }));
    const firstUrl = 'http://localhost/mobile/home';
    const secondUrl = 'http://localhost/mobile/appointments';

    const first = prefetchUrl(firstUrl);
    const second = prefetchUrl(secondUrl);
    await Promise.resolve();
    expect(fetch).toHaveBeenCalledTimes(1);

    finishFirst(makeResponse(firstUrl));
    await Promise.all([first, second]);

    expect(fetch).toHaveBeenCalledTimes(2);
  });

  it('sequentially warms idle tabs and stops when navigation takes priority', async () => {
    const { fetch } = setupNativeContext();
    const firstUrl = 'http://localhost/mobile/home';
    const secondUrl = 'http://localhost/mobile/profile';
    const pending = prefetchUrlsSequentially([firstUrl, secondUrl]);
    await Promise.resolve();
    expect(fetch).toHaveBeenCalledTimes(1);

    prioritizeNavigationRequest('http://localhost/mobile/appointments');
    await pending;

    expect(fetch).toHaveBeenCalledTimes(1);
  });

  it('invalidates warm pages when a non-GET request starts', async () => {
    const { fetch } = setupNativeContext();
    installPageCacheMutationInvalidation();
    for (const method of ['POST', 'PATCH', 'PUT', 'DELETE']) {
      const url = `http://localhost/mobile/home?mutation=${method}`;
      await prefetchUrl(url);
      await window.fetch('/api/v1/appointments', { method });
      await prefetchUrl(url);
    }

    expect(fetch).toHaveBeenCalledTimes(12);
  });

  it('waits for newly added external page scripts before initialization continues', async () => {
    let finishLoad;
    const script = {
      getAttribute: name => name === 'src' ? '/assets/doctor-page.js' : null,
      attributes: [{ name: 'src', value: '/assets/doctor-page.js' }, { name: 'type', value: 'module' }],
      textContent: '',
    };
    const newScript = {
      setAttribute() {},
      addEventListener(event, callback) {
        if (event === 'load') finishLoad = callback;
      },
    };
    vi.stubGlobal('document', {
      querySelector: () => null,
      createElement: () => newScript,
      body: { appendChild: vi.fn() },
    });

    let resolved = false;
    const loading = executePageScripts({ querySelectorAll: () => [script] }).then(() => { resolved = true; });
    await Promise.resolve();
    expect(resolved).toBe(false);
    finishLoad();
    await loading;
    expect(resolved).toBe(true);
  });

  it('runs an inline page script\'s on-load setup when the page is opened inside the app', async () => {
    const calls = [];
    const fakeDocument = {
      readyState: 'complete',
      querySelector: () => null,
      addEventListener: vi.fn(),
      removeEventListener: vi.fn(),
      createElement: () => ({ setAttribute() {}, remove() {}, textContent: '' }),
      body: {
        // The browser runs an inline script as it is appended: here, a page that waits for load.
        appendChild: () => {
          document.addEventListener('DOMContentLoaded', () => calls.push('ready'));
          document.addEventListener('click', () => calls.push('click'));
        },
      },
    };
    vi.stubGlobal('document', fakeDocument);
    vi.stubGlobal('window', { addEventListener: vi.fn(), removeEventListener: vi.fn() });
    vi.stubGlobal('Event', class { constructor(type) { this.type = type; } });
    const inline = { getAttribute: () => null, attributes: [], textContent: 'setup()' };

    await executePageScripts({ querySelectorAll: () => [inline] });
    await new Promise(resolve => setTimeout(resolve, 5));

    expect(calls).toEqual(['ready']);
    expect(fakeDocument.addEventListener).toHaveBeenCalledWith('click', expect.any(Function), undefined);
  });

  it('bubbles the navigation event to global page initializers', () => {
    const events = [];
    vi.stubGlobal('CustomEvent', class {
      constructor(type, init) { this.type = type; Object.assign(this, init); }
    });
    vi.stubGlobal('document', { dispatchEvent: event => events.push(event) });

    dispatchNavigationEvent('/mobile/home');

    expect(events).toHaveLength(1);
    expect(events[0].type).toBe('mobile:navigated');
    expect(events[0].bubbles).toBe(true);
  });

  it('keeps an interacted screen intact during refresh and applies a later safe refresh', async () => {
    let finishFirstRefresh;
    let finishSecondRefresh;
    const { fetch } = setupNativeContext();
    const url = 'http://localhost/mobile/home';
    fetch
      .mockImplementationOnce(async requestUrl => makeResponse(requestUrl, '<main>old</main>'))
      .mockImplementationOnce(() => new Promise(resolve => { finishFirstRefresh = resolve; }))
      .mockImplementationOnce(() => new Promise(resolve => { finishSecondRefresh = resolve; }));

    const listeners = new Map();
    const viewport = { innerHTML: '', scrollTop: 0, style: {} };
    const fakeDocument = {
      title: '',
      body: { appendChild() {} },
      addEventListener(type, callback) { listeners.set(type, callback); },
      dispatchEvent() {},
      getElementById(id) { return id === 'mobile-main-viewport' ? viewport : null; },
    };
    vi.stubGlobal('document', fakeDocument);
    vi.stubGlobal('window', {
      location: { origin: 'http://localhost', href: url },
      history: { pushState: (_state, _title, nextUrl) => { window.location.href = nextUrl; } },
      addEventListener() {},
    });
    vi.stubGlobal('DOMParser', class {
      parseFromString(html) {
        return {
          title: 'Home',
          getElementById(id) { return id === 'mobile-main-viewport' ? { innerHTML: html } : null; },
          querySelectorAll() { return []; },
        };
      }
    });
    vi.stubGlobal('CustomEvent', class { constructor(type, init) { this.type = type; Object.assign(this, init); } });

    navigator.initInFrameNavigator();
    await prefetchUrl(url);
    await navigator.navigateToUrl(url);
    viewport.innerHTML = 'user is editing';
    viewport.scrollTop = 73;
    listeners.get('input')();
    finishFirstRefresh(makeResponse(url, '<main>fresh but keep current input</main>'));
    await new Promise(resolve => setTimeout(resolve, 0));

    expect(viewport.innerHTML).toBe('user is editing');
    expect(viewport.scrollTop).toBe(73);

    await navigator.navigateToUrl(url);
    viewport.scrollTop = 29;
    finishSecondRefresh(makeResponse(url, '<main>fresh and applied</main>'));
    await new Promise(resolve => setTimeout(resolve, 0));

    expect(viewport.innerHTML).toBe('<main>fresh and applied</main>');
    expect(viewport.scrollTop).toBe(29);
  });

  it('clears prior private DOM and ignores an in-flight page after account or workspace change', async () => {
    let finishFirstResponse;
    let finishSecondResponse;
    const { fetch, localStorage } = setupNativeContext({ user: 'patient-old', clinic: '41', token: 'token-old' });
    const url = 'http://localhost/mobile/home';
    fetch
      .mockImplementationOnce(() => new Promise(resolve => { finishFirstResponse = resolve; }))
      .mockImplementationOnce(() => new Promise(resolve => { finishSecondResponse = resolve; }));

    const viewport = { innerHTML: 'old patient private data', scrollTop: 0, style: {}, setAttribute() {}, removeAttribute() {} };
    vi.stubGlobal('document', {
      title: 'Home',
      body: { appendChild() {} },
      querySelectorAll: () => [],
      addEventListener() {},
      dispatchEvent() {},
      getElementById(id) { return id === 'mobile-main-viewport' ? viewport : null; },
    });
    vi.stubGlobal('window', {
      location: { origin: 'http://localhost', href: url },
      history: { pushState: (_state, _title, nextUrl) => { window.location.href = nextUrl; } },
      addEventListener() {},
    });
    vi.stubGlobal('DOMParser', class {
      parseFromString(html) {
        return {
          title: 'Home',
          getElementById(id) { return id === 'mobile-main-viewport' ? { innerHTML: html } : null; },
          querySelectorAll: () => [],
        };
      }
    });
    navigator.initInFrameNavigator();

    const oldNavigation = navigator.navigateToUrl(url);
    await Promise.resolve();
    localStorage.setItem('myclinic_auth_token', 'token-new');
    localStorage.setItem('myclinic_auth_user', JSON.stringify({ id: 'patient-new' }));
    localStorage.setItem('myclinic_auth_guard', 'patient');
    localStorage.setItem('myclinic_clinic_id', '44');
    localStorage.setItem('myclinic_branch_id', '441');
    const newNavigation = navigator.navigateToUrl(url);

    await Promise.resolve();
    expect(viewport.innerHTML).toBe('');

    finishFirstResponse(makeResponse(url, '<main>old patient private data</main>'));
    await oldNavigation;
    expect(viewport.innerHTML).toBe('');

    finishSecondResponse(makeResponse(url, '<main>new patient data</main>'));
    await newNavigation;
    expect(viewport.innerHTML).toBe('<main>new patient data</main>');
  });

  it('clears private DOM and pending work when the authenticated session is invalidated', async () => {
    const { fetch, localStorage } = setupNativeContext({ user: 'expired-patient', clinic: '41', token: 'expired-token' });
    const url = 'http://localhost/mobile/home';
    let finishFetch;
    let requestSignal;
    fetch.mockImplementationOnce((_requestUrl, options) => {
      requestSignal = options.signal;
      return new Promise(resolve => { finishFetch = resolve; });
    });
    const pendingRequest = prefetchUrl(url);
    await Promise.resolve();

    const listeners = new Map();
    const viewport = { innerHTML: 'private patient data', scrollTop: 0, style: {}, setAttribute() {} };
    vi.stubGlobal('document', {
      getElementById(id) { return id === 'mobile-main-viewport' ? viewport : null; },
      addEventListener() {},
    });
    vi.stubGlobal('window', {
      location: { protocol: 'https:', origin: 'https://clinic.example', href: 'https://clinic.example/mobile/home' },
      addEventListener(type, callback) { listeners.set(type, callback); },
    });

    navigator.initInFrameNavigator();
    localStorage.removeItem('myclinic_auth_token');
    listeners.get('mobile:session-invalidated')();
    expect(requestSignal.aborted).toBe(true);

    finishFetch(makeResponse(url, '<main>old private response</main>'));
    await pendingRequest;

    expect(viewport.innerHTML).toBe('');
  });
});
