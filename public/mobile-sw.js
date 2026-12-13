/*
 * Dlinic app service worker (scope /mobile/).
 *
 * Keeps one page on the phone: /mobile/offline, with the scripts and styles it needs.
 * When a page cannot load (no internet), that page is shown in its place. Other pages are
 * never stored: they may hold private data.
 */

const VERSION = 'dlinic-offline-v1';
const OFFLINE_URL = '/mobile/offline';
const NAVIGATION_TIMEOUT_MS = 15000;
const NEVER_INTERCEPT = [/^\/mobile\/logout/, /^\/mobile\/set-locale\//];

async function cacheOfflinePage() {
    const cache = await caches.open(VERSION);
    const response = await fetch(OFFLINE_URL, { credentials: 'same-origin', cache: 'no-store' });
    if (!response.ok) return;
    const html = await response.clone().text();
    await cache.put(OFFLINE_URL, response);

    // The page lists the files it needs to open with no internet.
    const match = html.match(/<script type="application\/json" id="offline-precache">([\s\S]*?)<\/script>/);
    let files = [];
    try { files = match ? JSON.parse(match[1]) : []; } catch (_) { files = []; }
    const fonts = (html.match(/https:\/\/fonts\.googleapis\.com\/css2\?[^"']+/g) || []).map(u => u.replace(/&amp;/g, '&'));
    // Drop scripts/styles from older builds.
    const keep = new Set(files.map(f => new URL(f, location.origin).href));
    for (const req of await cache.keys()) {
        const u = new URL(req.url);
        if (u.pathname.startsWith("/build/") && !keep.has(u.href)) await cache.delete(req);
    }
    await Promise.all([...files, ...fonts].map(async url => {
        try {
            if (await cache.match(new URL(url, location.origin).href)) return;
            const res = await fetch(url, { credentials: 'same-origin' });
            if (res.ok) await cache.put(url, res);
        } catch (_) { /* best effort */ }
    }));
}

self.addEventListener('install', event => {
    event.waitUntil(cacheOfflinePage().catch(() => undefined).then(() => self.skipWaiting()));
});

self.addEventListener('activate', event => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(keys.filter(k => k !== VERSION).map(k => caches.delete(k)));
        await self.clients.claim();
    })());
});

// The app asks for a fresh copy now and then (new build, language change).
let lastRefresh = 0;
self.addEventListener('message', event => {
    if (event.data && event.data.type === 'refresh-offline-page' && Date.now() - lastRefresh > 10 * 60 * 1000) {
        lastRefresh = Date.now();
        event.waitUntil(cacheOfflinePage().catch(() => undefined));
    }
});

function withTimeout(promise, ms) {
    return new Promise((resolve, reject) => {
        const timer = setTimeout(() => reject(new Error('timeout')), ms);
        promise.then(v => { clearTimeout(timer); resolve(v); }, e => { clearTimeout(timer); reject(e); });
    });
}

self.addEventListener('fetch', event => {
    const request = event.request;
    if (request.method !== 'GET') return;
    const url = new URL(request.url);

    // Pages: always from the internet; with no internet, the offline page.
    if (request.mode === 'navigate') {
        if (url.origin !== location.origin || !url.pathname.startsWith('/mobile') ) return;
        if (NEVER_INTERCEPT.some(rx => rx.test(url.pathname))) return;
        event.respondWith((async () => {
            try {
                return await withTimeout(fetch(request), NAVIGATION_TIMEOUT_MS);
            } catch (_) {
                const cached = await caches.match(OFFLINE_URL);
                return cached || Response.error();
            }
        })());
        return;
    }

    // Built scripts/styles (names change with each build) and fonts: stored copy first.
    const isBuild = url.origin === location.origin && url.pathname.startsWith('/build/');
    const isI18n = url.origin === location.origin && url.pathname.startsWith('/mobile-i18n/');
    const isFont = url.hostname === 'fonts.googleapis.com' || url.hostname === 'fonts.gstatic.com';
    if (!isBuild && !isI18n && !isFont) return;

    event.respondWith((async () => {
        const cache = await caches.open(VERSION);
        const cached = await cache.match(request);
        if (cached) return cached;
        try {
            const response = await fetch(request);
            if (response.ok || response.type === 'opaque') cache.put(request, response.clone());
            return response;
        } catch (e) {
            if (isI18n) {
                // Any saved copy of the translations beats none.
                const keys = await cache.keys();
                const any = keys.find(k => new URL(k.url).pathname === url.pathname);
                if (any) return cache.match(any);
            }
            throw e;
        }
    })());
});
