/**
 * ==============================================================================
 * 🚀 inFrameNavigator.js — Zero-Flash Seamless In-Frame SPA Router
 * ==============================================================================
 *
 * Intercepts internal mobile navigations and swaps only the viewport content
 * inside the phone simulator, completely eliminating browser page reloads,
 * white flashes, FOUC, and desktop frame blinks.
 *
 * Includes short-lived, identity-scoped warm-page cache & idle prefetching
 * for instant (0ms) tab switches. Only stable top-level patient and doctor tabs
 * are cacheable.
 */
import {initTheme} from './themeManager.js';
import {initDrawer} from './drawerManager.js';
import {initSimulatorClock} from './simulatorClock.js';
import {isOffline, notifyOfflineAction} from './connectivityManager.js';

// A kept copy is shown at once and then refreshed from the server straight away,
// so it can be a couple of minutes old without anyone seeing old data for long.
const MAX_CACHE_AGE_MS = 120_000;
const MAX_CACHE_ENTRIES = 8;
const CACHEABLE_PATHS = new Set([
    '/mobile/home',
    '/mobile/appointments',
    '/mobile/profile',
    '/mobile/doctor-admin/dashboard',
    '/mobile/doctor-admin/patients',
    '/mobile/doctor-admin/settings',
    // The doctor's other bottom-bar tabs (not chat: its messages must never show an old copy).
    '/mobile/doctor-admin/schedules',
    '/mobile/doctor-admin/calendar',
    '/mobile/doctor-admin/video-calls',
]);

// A page that hasn't arrived by then is loaded normally (a stalled connection must not freeze the app).
const FOREGROUND_TIMEOUT_MS = 12_000;

const pageCache = new Map();
const pendingRequests = new Map();
const loadedScriptPromises = new Map();
let speculativeQueue = Promise.resolve();
let speculationGeneration = 0;
let navigationGeneration = 0;
let interactionGeneration = 0;
let currentContextIdentity = null;
let visibleContextIdentity = null;
let initializedWindow = null;
let initializedDocument = null;
const trackedInteractionDocuments = new WeakSet();
let wrappedFetch = null;

function isMobileUrl(url) {
    if (typeof window === 'undefined' || !window.location) return false;
    try {
        const parsed = new URL(url, window.location.origin);
        return parsed.origin === window.location.origin
            && (parsed.pathname === '/mobile' || parsed.pathname.startsWith('/mobile/'));
    } catch {
        return false;
    }
}

function isTrustedAndroid() {
    return window.location.protocol === 'https:' && navigator.userAgent.includes('NativePHP/Android DlinicApp');
}

// Kept copies are used in the Android app too: they live only in memory while the app is open,
// are tied to the account, clinic and branch, and are wiped on any save, logout or context change.
function isCacheableUrl(url) {
    if (!isMobileUrl(url)) return false;
    try {
        return CACHEABLE_PATHS.has(new URL(url, window.location.origin).pathname);
    } catch {
        return false;
    }
}

function safeStorageValue(storage, key) {
    try {
        return storage && storage.getItem(key);
    } catch {
        return null;
    }
}

function getContextInfo(url) {
    const parsed = new URL(url, window.location.origin);
    const token = safeStorageValue(globalThis.localStorage, 'myclinic_auth_token')
        || safeStorageValue(globalThis.localStorage, 'patient_token')
        || safeStorageValue(globalThis.localStorage, 'sanctum_token')
        || '';
    const rawUser = safeStorageValue(globalThis.localStorage, 'myclinic_auth_user') || '';
    let userId = '';
    try {
        const user = JSON.parse(rawUser);
        userId = String(user && (user.id || user.uuid || user.email) || '');
    } catch {
        userId = rawUser;
    }
    const role = safeStorageValue(globalThis.localStorage, 'myclinic_auth_guard') || '';
    const queryClinic = parsed.searchParams.get('clinic_id') || parsed.searchParams.get('doctor_id');
    const clinic = queryClinic
        || safeStorageValue(globalThis.localStorage, 'myclinic_clinic_id')
        || safeStorageValue(globalThis.localStorage, 'active_doctor_id')
        || safeStorageValue(globalThis.localStorage, 'myclinic_selected_doctor_id')
        || safeStorageValue(globalThis.sessionStorage, 'myclinic_clinic_id')
        || '';
    const branch = parsed.searchParams.get('branch_id')
        || safeStorageValue(globalThis.localStorage, 'myclinic_branch_id')
        || '';
    const identity = JSON.stringify([token, userId, role, clinic, branch]);
    if (currentContextIdentity !== null && currentContextIdentity !== identity) {
        clearPageCache();
    }
    currentContextIdentity = identity;
    return {
        identity,
        requestKey: identity + '|' + parsed.href,
        url: parsed.href,
    };
}

function abortPendingRequests(exceptKey = null) {
    for (const [key, request] of pendingRequests) {
        if (key !== exceptKey) request.controller.abort();
    }
}

export function clearPageCache() {
    pageCache.clear();
    speculationGeneration += 1;
    abortPendingRequests();
}

function clearPrivatePageDom() {
    if (typeof document === 'undefined') return;

    for (const id of [
        'mobile-main-viewport',
        'mobile-footer-container',
        'mobile-drawer-container',
        'mobile-modals-container',
        'desktop-screens-sidebar',
    ]) {
        const element = document.getElementById(id);
        if (element) element.innerHTML = '';
    }

    const viewport = document.getElementById('mobile-main-viewport');
    if (viewport && typeof viewport.setAttribute === 'function') {
        viewport.setAttribute('aria-busy', 'true');
    }
}

function getCachedPage(url) {
    if (!isCacheableUrl(url)) return null;
    const info = getContextInfo(url);
    const entry = pageCache.get(info.requestKey);
    if (!entry) return null;
    if (Date.now() - entry.timestamp >= MAX_CACHE_AGE_MS) {
        pageCache.delete(info.requestKey);
        return null;
    }
    pageCache.delete(info.requestKey);
    pageCache.set(info.requestKey, entry);
    return entry;
}

function cachePage(url, html, requestKey) {
    if (!html || !isCacheableUrl(url)) return;
    const current = getContextInfo(url);
    if (current.requestKey !== requestKey) return;
    pageCache.delete(requestKey);
    pageCache.set(requestKey, {html, timestamp: Date.now()});
    while (pageCache.size > MAX_CACHE_ENTRIES) {
        pageCache.delete(pageCache.keys().next().value);
    }
}

export function prioritizeNavigationRequest(url) {
    speculationGeneration += 1;
    const targetKey = url && isMobileUrl(url) ? getContextInfo(url).requestKey : null;
    abortPendingRequests(targetKey);
    const target = targetKey && pendingRequests.get(targetKey);
    if (target) target.kind = 'foreground';
}

export function prefetchUrl(url) {
    if (!url || !isCacheableUrl(url)) return Promise.resolve();
    const info = getContextInfo(url);
    const cached = pageCache.get(info.requestKey);
    if (cached && Date.now() - cached.timestamp < MAX_CACHE_AGE_MS) return Promise.resolve();
    const existing = pendingRequests.get(info.requestKey);
    if (existing) return existing.promise;

    const generation = speculationGeneration;
    const run = () => {
        if (generation !== speculationGeneration) return undefined;
        const warmPage = getCachedPage(url);
        if (warmPage) return undefined;
        return fetchPageHtml(url, 'speculative');
    };
    const task = speculativeQueue.then(run, run);
    speculativeQueue = task.catch(() => undefined);
    return task;
}

export async function prefetchUrlsSequentially(urls) {
    const generation = speculationGeneration;
    for (const url of urls || []) {
        if (generation !== speculationGeneration) break;
        await prefetchUrl(url).catch(() => undefined);
        if (generation !== speculationGeneration) break;
    }
}

function isAuthenticationRedirect(response) {
    if (response.redirected) return true;
    if (!response.url) return false;
    try {
        const path = new URL(response.url, window.location.origin).pathname;
        return /(^|\/)login(?:$|\/|-)/i.test(path);
    } catch {
        return false;
    }
}

function responseNonce(response) {
    try {
        const policy = response.headers && typeof response.headers.get === 'function'
            ? (response.headers.get('Content-Security-Policy') || response.headers.get('Content-Security-Policy-Report-Only') || '')
            : '';
        const match = policy.match(/'nonce-([A-Za-z0-9+/=]+)'/);
        return match ? match[1] : '';
    } catch {
        return '';
    }
}

/** The same page with a new security nonce (it changes on every response) is still the same page. */
function comparablePageHtml(html) {
    return String(html || '').replace(/^<!--dl-csp-nonce:[^>]*-->/, '').replace(/\snonce="[^"]*"/g, '');
}

function requestPageHtml(url, signal) {
    const token = safeStorageValue(globalThis.localStorage, 'myclinic_auth_token')
        || safeStorageValue(globalThis.localStorage, 'patient_token')
        || safeStorageValue(globalThis.localStorage, 'sanctum_token');
    const parsed = new URL(url, window.location.origin);
    const clinicId = parsed.searchParams.get('clinic_id')
        || parsed.searchParams.get('doctor_id')
        || safeStorageValue(globalThis.localStorage, 'myclinic_clinic_id')
        || safeStorageValue(globalThis.localStorage, 'active_doctor_id')
        || safeStorageValue(globalThis.localStorage, 'myclinic_selected_doctor_id')
        || safeStorageValue(globalThis.sessionStorage, 'myclinic_clinic_id');

    return globalThis.fetch(url, {
        cache: 'no-store',
        credentials: 'same-origin',
        signal,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            ...(token ? {'Authorization': 'Bearer ' + token} : {}),
            ...(clinicId && /^[1-9][0-9]*$/.test(clinicId) ? {'X-Clinic-ID': clinicId} : {}),
        },
    }).then(async response => {
        if (!response.ok || isAuthenticationRedirect(response)) return null;
        const html = await response.text();
        if (typeof html !== 'string' || !html.trim()) return null;
        // Remember the nonce this response's own policy allows: only its scripts may run (see copyScriptAttributes).
        const nonce = responseNonce(response);
        return nonce ? `<!--dl-csp-nonce:${nonce}-->${html}` : html;
    });
}

function fetchPageHtml(url, kind = 'foreground') {
    const info = getContextInfo(url);
    const existing = pendingRequests.get(info.requestKey);
    if (existing) {
        if (kind === 'foreground' || kind === 'revalidate') existing.kind = kind;
        return existing.promise;
    }

    const controller = new AbortController();
    const request = {controller, kind, promise: null};
    request.promise = requestPageHtml(info.url, controller.signal)
        .then(html => {
            if (html) cachePage(info.url, html, info.requestKey);
            return html;
        })
        .finally(() => {
            if (pendingRequests.get(info.requestKey) === request) {
                pendingRequests.delete(info.requestKey);
            }
        });
    pendingRequests.set(info.requestKey, request);
    return request.promise;
}

export function installPageCacheMutationInvalidation() {
    const currentFetch = globalThis.fetch;
    if (typeof currentFetch !== 'function' || currentFetch === wrappedFetch) return;
    wrappedFetch = function(input, init = {}) {
        const method = String(init.method || (input && input.method) || 'GET').toUpperCase();
        if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) clearPageCache();
        return currentFetch.apply(this, arguments);
    };
    globalThis.fetch = wrappedFetch;
    if (typeof window !== 'undefined') window.fetch = wrappedFetch;
}

function trackUserInteractions() {
    if (typeof document === 'undefined' || trackedInteractionDocuments.has(document)) return;
    trackedInteractionDocuments.add(document);
    const markInteraction = () => { interactionGeneration += 1; };
    ['pointerdown', 'touchstart', 'input', 'change', 'keydown', 'wheel'].forEach(type => {
        document.addEventListener(type, markInteraction, {capture: true, passive: true});
    });
    document.addEventListener('scroll', markInteraction, {capture: true, passive: true});
}

export function initInFrameNavigator() {
    if (typeof window === 'undefined' || typeof document === 'undefined') return;

    if (window.location && isMobileUrl(window.location.href)) {
        visibleContextIdentity = getContextInfo(window.location.href).identity;
    }
    if (initializedWindow === window && initializedDocument === document) return;

    initializedWindow = window;
    initializedDocument = document;
    installPageCacheMutationInvalidation();
    trackUserInteractions();
    document.addEventListener('click', handleLinkClick);
    window.addEventListener('popstate', () => {
        const url = window.location.href;
        // Back/forward: return to where the list was (saved by nativeFeel.js while scrolling).
        const state = window.history.state;
        const scrollTop = state && typeof state.scrollTop === 'number' ? state.scrollTop : 0;
        if (isMobileUrl(url)) navigateToUrl(url, false, {scrollTop});
    });
    window.addEventListener('mobile:session-invalidated', () => {
        navigationGeneration += 1;
        clearPageCache();
        clearPrivatePageDom();
        visibleContextIdentity = null;
    });
    if (isTrustedAndroid()) {
        window.addEventListener('pageshow', event => {
            if (event.persisted) window.location.reload();
        });
        window.addEventListener('storage', event => {
            if (event.key === null || /^myclinic_(auth_|clinic_id$|branch_id$)/.test(event.key)) {
                clearPageCache();
                window.location.reload();
            }
        });
    }
}

function handleLinkClick(event) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const anchor = event.target.closest('a[href]');
    if (!anchor) return;
    const href = anchor.getAttribute('href');
    if (!href || /^(#|javascript:|mailto:|tel:)/i.test(href)) return;
    // Inside the app there are no new windows: a target="_blank" link did nothing at all.
    // Open it in place instead. The app hands outside sites (WhatsApp, Maps) to the phone,
    // and file downloads go to the phone's downloads, so the current page stays.
    if (anchor.getAttribute('target') === '_blank' && /NativePHP/i.test(navigator.userAgent || '')) {
        event.preventDefault();
        window.location.href = new URL(href, window.location.href).href;
        return;
    }
    if (anchor.hasAttribute('download') || anchor.getAttribute('target') === '_blank'
        || anchor.hasAttribute('data-no-spa') || anchor.hasAttribute('data-mobile-logout') || href.includes('/logout')) return;

    let targetUrl;
    try {
        targetUrl = new URL(href, window.location.origin).href;
    } catch {
        return;
    }
    if (!isMobileUrl(targetUrl)) return;
    if (targetUrl === window.location.href) {
        event.preventDefault();
        return;
    }
    event.preventDefault();
    navigateToUrl(targetUrl, true);
}

function isCurrentUrl(url) {
    try {
        const current = new URL(window.location.href);
        const target = new URL(url, window.location.origin);
        return current.origin === target.origin && current.pathname === target.pathname
            && current.search === target.search;
    } catch {
        return false;
    }
}

function showProgress(progressBar, scale) {
    if (progressBar) progressBar.style.transform = 'scaleX(' + scale + ')';
}

const SKELETON_ID = 'mobile-navigation-skeleton';
const SKELETON_DELAY_MS = 120;

/** Placeholder blocks over the page while a page that is not saved yet loads (never on a fast load). */
function showNavigationSkeleton(mainViewport) {
    try {
        if (!mainViewport || typeof document.createElement !== 'function' || document.getElementById(SKELETON_ID)) return;
        const rect = mainViewport.getBoundingClientRect();
        const skeleton = document.createElement('div');
        skeleton.id = SKELETON_ID;
        skeleton.className = 'dl-nav-skeleton';
        skeleton.setAttribute('aria-hidden', 'true');
        skeleton.style.top = `${rect.top}px`;
        skeleton.style.left = `${rect.left}px`;
        skeleton.style.width = `${rect.width}px`;
        skeleton.style.height = `${rect.height}px`;
        skeleton.innerHTML = '<div class="dl-sk dl-sk-title"></div><div class="dl-sk dl-sk-card"></div>'
            + '<div class="dl-sk dl-sk-row"></div><div class="dl-sk dl-sk-row"></div><div class="dl-sk dl-sk-row"></div>';
        document.body.appendChild(skeleton);
    } catch {
        // Fake DOMs in tests have no layout.
    }
}

function hideNavigationSkeleton() {
    try {
        const skeleton = document.getElementById(SKELETON_ID);
        if (skeleton && typeof skeleton.remove === 'function') skeleton.remove();
    } catch {
        // ignore
    }
}

/** Pull-to-refresh: load the current page again from the server and swap it in place. */
export async function refreshCurrentPage() {
    const url = window.location.href;
    if (!isMobileUrl(url)) {
        window.location.reload();
        return false;
    }
    const html = await fetchPageHtml(url, 'foreground');
    if (!html || !isCurrentUrl(url)) return false;
    await applyPageHtml(html, url, false, {preserveScroll: true});
    return true;
}

export async function navigateToUrl(url, pushState = true, options = {}) {
    if (!isMobileUrl(url)) {
        if (typeof window !== 'undefined') window.location.href = url;
        return;
    }

    const targetUrl = new URL(url, window.location.origin).href;
    const generation = ++navigationGeneration;
    const {requestKey, identity} = getContextInfo(targetUrl);
    if (visibleContextIdentity !== null && visibleContextIdentity !== identity) {
        clearPrivatePageDom();
    }
    visibleContextIdentity = identity;
    const stillCurrent = () => generation === navigationGeneration && getContextInfo(targetUrl).requestKey === requestKey;
    prioritizeNavigationRequest(targetUrl);
    const progressBar = document.getElementById('simulator-progress-bar');
    const mainViewport = document.getElementById('mobile-main-viewport');
    const cached = getCachedPage(targetUrl);

    if (cached) {
        const interactionAtDisplay = interactionGeneration;
        const applied = applyPageHtml(cached.html, targetUrl, pushState, {scrollTop: options.scrollTop});
        fetchPageHtml(targetUrl, 'revalidate').then(async freshHtml => {
            if (generation !== navigationGeneration || !isCurrentUrl(targetUrl)) return;

            const currentContext = getContextInfo(targetUrl);
            if (currentContext.requestKey !== requestKey) {
                clearPageCache();
                clearPrivatePageDom();
                visibleContextIdentity = currentContext.identity;
                return;
            }

            if (!freshHtml) {
                clearPageCache();
                clearPrivatePageDom();
                window.location.href = targetUrl;
                return;
            }

            if (interactionAtDisplay !== interactionGeneration) return;
            // Nothing changed on the server: keep the page as shown (no second script run).
            if (comparablePageHtml(freshHtml) === comparablePageHtml(cached.html)) return;
            await applyPageHtml(freshHtml, targetUrl, false, {preserveScroll: true});
        }).catch(() => {
            if (generation !== navigationGeneration || !isCurrentUrl(targetUrl)) return;

            const currentContext = getContextInfo(targetUrl);
            if (currentContext.requestKey !== requestKey) {
                clearPageCache();
                clearPrivatePageDom();
                visibleContextIdentity = currentContext.identity;
            }
        });
        await applied;
        return;
    }

    showProgress(progressBar, 0.25);
    const skeletonTimer = setTimeout(() => {
        if (stillCurrent()) showNavigationSkeleton(mainViewport);
    }, SKELETON_DELAY_MS);
    const stalledTimer = setTimeout(() => {
        if (stillCurrent()) {
            navigationGeneration += 1;
            abortPendingRequests();
            window.location.href = targetUrl;
        }
    }, FOREGROUND_TIMEOUT_MS);
    try {
        const html = await fetchPageHtml(targetUrl, 'foreground');
        if (!stillCurrent()) return;
        if (!html) {
            window.location.href = targetUrl;
            return;
        }
        showProgress(progressBar, 0.8);
        await applyPageHtml(html, targetUrl, pushState, {scrollTop: options.scrollTop});
    } catch (error) {
        if (!error || error.name !== 'AbortError') {
            // Offline: stay on this page and say so, instead of loading the browser's error page.
            // With the offline page saved on the phone, open it (saved bookings, ticket scanner).
            if (isOffline()) {
                if (!stillCurrent()) return;
                if (navigator.serviceWorker?.controller) {
                    window.location.href = `/mobile/offline?return=${encodeURIComponent(new URL(targetUrl, location.href).pathname + new URL(targetUrl, location.href).search)}`;
                } else {
                    notifyOfflineAction();
                }
                return;
            }
            console.warn('[inFrameNavigator] Navigation failed; loading the destination normally.');
            if (stillCurrent()) window.location.href = targetUrl;
        }
    } finally {
        clearTimeout(stalledTimer);
        clearTimeout(skeletonTimer);
        if (generation === navigationGeneration) hideNavigationSkeleton();
        if (generation === navigationGeneration) {
            showProgress(progressBar, 0);
            if (mainViewport) mainViewport.style.opacity = '1';
        }
    }
}

async function applyPageHtml(html, url, pushState = true, options = {}) {
    const newDoc = new DOMParser().parseFromString(html, 'text/html');
    const mainViewport = document.getElementById('mobile-main-viewport');
    const previousScrollTop = mainViewport ? mainViewport.scrollTop : 0;
    const newMain = newDoc.getElementById('mobile-main-viewport');
    hideNavigationSkeleton();
    const restoreScrollTop = typeof options.scrollTop === 'number' && options.scrollTop > 0 ? options.scrollTop : 0;
    if (mainViewport && newMain) {
        mainViewport.innerHTML = newMain.innerHTML;
        mainViewport.scrollTop = options.preserveScroll ? previousScrollTop : restoreScrollTop;
        mainViewport.style.opacity = '1';
        if (typeof mainViewport.removeAttribute === 'function') {
            mainViewport.removeAttribute('aria-busy');
        }
    }

    const currentFooter = document.getElementById('mobile-footer-container');
    const newFooter = newDoc.getElementById('mobile-footer-container');
    if (currentFooter && newFooter) {
        currentFooter.innerHTML = newFooter.innerHTML;
        currentFooter.className = newFooter.className;
        // Page footers (buttons) stay while typing; the tab bar hides (see layout.blade.php).
        currentFooter.toggleAttribute('data-custom-footer', newFooter.hasAttribute('data-custom-footer'));
    } else if (newFooter && mainViewport) {
        mainViewport.insertAdjacentElement('afterend', newFooter.cloneNode(true));
    } else if (currentFooter && !newFooter) {
        currentFooter.innerHTML = '';
        currentFooter.classList.add('hidden');
    }

    const currentDrawer = document.getElementById('mobile-drawer-container');
    const newDrawer = newDoc.getElementById('mobile-drawer-container');
    if (currentDrawer && newDrawer) currentDrawer.innerHTML = newDrawer.innerHTML;

    const currentModals = document.getElementById('mobile-modals-container');
    const newModals = newDoc.getElementById('mobile-modals-container');
    if (currentModals && newModals) currentModals.innerHTML = newModals.innerHTML;

    const currentSidebar = document.getElementById('desktop-screens-sidebar');
    const newSidebar = newDoc.getElementById('desktop-screens-sidebar');
    if (currentSidebar && newSidebar) currentSidebar.innerHTML = newSidebar.innerHTML;

    if (newDoc.title) document.title = newDoc.title;
    if (pushState) window.history.pushState({url}, newDoc.title, url);

    // Inline scripts run now; already-loaded controllers receive the bubbling event.
    // Newly inserted route modules initialize on import and are awaited below.
    const scriptsReady = executePageScripts(newDoc);
    initTheme();
    initDrawer();
    initSimulatorClock();
    dispatchNavigationEvent(url);
    await scriptsReady;
    // Lists drawn by the page's own scripts make the page taller only now: scroll back again.
    if (restoreScrollTop && mainViewport && !options.preserveScroll && mainViewport.scrollTop < restoreScrollTop) {
        mainViewport.scrollTop = restoreScrollTop;
    }
}

export function dispatchNavigationEvent(url) {
    try {
        const baseUrl = typeof window !== 'undefined' && window.location ? window.location.origin : 'http://localhost';
        const parsedUrl = new URL(url, baseUrl);
        document.dispatchEvent(new CustomEvent('mobile:navigated', {
            bubbles: true,
            detail: {url, pathname: parsedUrl.pathname},
        }));
    } catch {
        // Some embedded test/document contexts do not provide CustomEvent.
    }
}

function resolveScriptSource(src) {
    try {
        return new URL(src, window.location.href).href;
    } catch {
        return src;
    }
}

function findExistingScript(src) {
    const absoluteSrc = resolveScriptSource(src);
    if (document.querySelectorAll) {
        return Array.from(document.querySelectorAll('script[src]')).find(script => {
            return resolveScriptSource(script.getAttribute('src')) === absoluteSrc;
        }) || null;
    }
    const escaped = src.replace(/\\/g, '\\\\').replace(/"/g, '\\"');
    return document.querySelector('script[src="' + escaped + '"]');
}

// "mobile:navigated" listeners added by the previous page's inline scripts. Every visit runs the
// page script again, so without this they piled up and each tab switch re-ran every old screen's setup.
let pageNavigationListeners = [];

function trackPageNavigationListeners(run) {
    const targets = [typeof document !== 'undefined' ? document : null, typeof window !== 'undefined' ? window : null]
        .filter(target => target && typeof target.addEventListener === 'function');
    const originals = targets.map(target => target.addEventListener);
    targets.forEach((target, index) => {
        target.addEventListener = function (type, listener, options) {
            if (type === 'mobile:navigated') pageNavigationListeners.push([target, listener, options]);
            // A page opened inside the app arrives after the document has loaded, so its
            // "on load" setup (the video room's buttons, for one) would never run: run it now.
            const alreadyFired = (type === 'DOMContentLoaded' && target === document && document.readyState !== 'loading')
                || (type === 'load' && target === window && document.readyState === 'complete');
            if (alreadyFired && listener) {
                const handler = typeof listener === 'function' ? listener : listener.handleEvent?.bind(listener);
                if (handler) {
                    setTimeout(() => {
                        try { handler.call(target, new Event(type)); } catch (error) { console.error('[inFrameNavigator] Page setup failed.', error); }
                    }, 0);
                }
                return undefined;
            }
            return originals[index].call(this, type, listener, options);
        };
    });
    try {
        run();
    } finally {
        targets.forEach((target, index) => { target.addEventListener = originals[index]; });
    }
}

/**
 * The Content-Security-Policy nonce of the page that is open. Each server response has its own
 * nonce, but the policy in force is the first page's: scripts of a page opened in-frame run with
 * this one — only those the server marked with a nonce (never a script injected without one).
 */
function documentNonce() {
    const tagged = typeof document.querySelector === 'function' ? document.querySelector('script[nonce]') : null;
    return (tagged && (tagged.nonce || tagged.getAttribute('nonce'))) || '';
}

/** The nonce the fetched response's own policy allowed (stored by requestPageHtml), or ''. */
function fetchedPageNonce(newDoc) {
    try {
        for (let node = newDoc.firstChild; node; node = node.nextSibling) {
            if (node.nodeType === 8 && String(node.data).startsWith('dl-csp-nonce:')) return String(node.data).slice(13);
            if (node.nodeType === 1) break;
        }
    } catch {
        // Fake DOMs in tests.
    }
    return '';
}

function copyScriptAttributes(oldScript, newScript, allowedNonce = '') {
    Array.from(oldScript.attributes).forEach(attribute => {
        if (attribute.name !== 'nonce') newScript.setAttribute(attribute.name, attribute.value);
    });
    // Only a script the server itself marked for this response gets the live page's nonce: a
    // <script nonce="anything"> slipped into page content (stored text) is not run.
    const oldNonce = oldScript.getAttribute ? oldScript.getAttribute('nonce') : null;
    if (oldNonce && allowedNonce && oldNonce === allowedNonce) {
        const nonce = documentNonce();
        if (nonce) newScript.setAttribute('nonce', nonce);
    }
}

export function executePageScripts(newDoc) {
    const allowedNonce = fetchedPageNonce(newDoc);
    const scripts = newDoc.querySelectorAll(
        'main script, #mobile-footer-container script, #mobile-modals-container script, #mobile-page-scripts script, script[data-page-script]'
    );
    const loading = [];

    pageNavigationListeners.forEach(([target, listener, options]) => {
        try { target.removeEventListener('mobile:navigated', listener, options); } catch (_) {}
    });
    pageNavigationListeners = [];

    scripts.forEach(oldScript => {
        const src = oldScript.getAttribute('src');
        if (src) {
            const existing = findExistingScript(src);
            const absoluteSrc = resolveScriptSource(src);
            if (existing) {
                const pending = loadedScriptPromises.get(absoluteSrc);
                if (pending) loading.push(pending);
                return;
            }

            const newScript = document.createElement('script');
            copyScriptAttributes(oldScript, newScript, allowedNonce);
            const hasAsyncAttribute = oldScript.hasAttribute ? oldScript.hasAttribute('async') : false;
            if (!hasAsyncAttribute) newScript.async = false;
            const loaded = new Promise(resolve => {
                const finish = () => resolve();
                if (newScript.addEventListener) {
                    newScript.addEventListener('load', finish, {once: true});
                    newScript.addEventListener('error', finish, {once: true});
                } else {
                    newScript.onload = finish;
                    newScript.onerror = finish;
                }
            });
            loadedScriptPromises.set(absoluteSrc, loaded);
            loading.push(loaded);
            document.body.appendChild(newScript);
            return;
        }

        const newScript = document.createElement('script');
        copyScriptAttributes(oldScript, newScript, allowedNonce);
        if (oldScript.textContent) newScript.textContent = oldScript.textContent;
        try {
            trackPageNavigationListeners(() => document.body.appendChild(newScript));
        } catch (error) {
            console.warn('[inFrameNavigator] Could not run an inline page script.', error);
        }
        setTimeout(() => newScript.remove(), 50);
    });

    return Promise.all(loading).then(() => undefined);
}
