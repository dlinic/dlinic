/*
 * Dlinic app service worker (scope /mobile/).
 *
 * Keeps one page on the phone: /mobile/offline, with the scripts and styles it needs.
 *
 * It never loads the app's other pages itself: requests a service worker sends do not carry
 * the app's User-Agent, so the server would take them for a browser and refuse them. Pages
 * load as usual; when one cannot load, the Android app opens /mobile/offline, which this
 * worker serves from the phone.
 */

const VERSION = 'dlinic-offline-v2';
// Worker revision: 3 (only the offline page's own files, from the browser cache).
const OFFLINE_PATH = '/mobile/offline';
// Marks this worker's own requests as the app's (its requests lack the app's User-Agent).
const APP_HEADERS = { 'X-Native-App': '1' };

function sameOriginRequest(url) {
    // Built files never change under the same name: the copy the browser already has is fine
    // (no second download). The offline page and translations are always fetched fresh.
    const immutable = new URL(url, location.origin).pathname.startsWith('/build/');
    return new Request(url, { credentials: 'same-origin', headers: APP_HEADERS, cache: immutable ? 'default' : 'no-store' });
}

async function cacheOfflinePage() {
    const cache = await caches.open(VERSION);
    const response = await fetch(sameOriginRequest(OFFLINE_PATH));
    if (!response.ok) return;
    const html = await response.clone().text();
    if (!html.includes('id="offline-page-root"')) return;
    await cache.put(OFFLINE_PATH, response);

    // The page lists the files it needs to open with no internet.
    const match = html.match(/<script type="application\/json" id="offline-precache">([\s\S]*?)<\/script>/);
    let files = [];
    try { files = match ? JSON.parse(match[1]) : []; } catch (_) { files = []; }
    const fonts = (html.match(/https:\/\/fonts\.googleapis\.com\/css2\?[^"']+/g) || []).map(u => u.replace(/&amp;/g, '&'));

    // Drop scripts/styles from older builds.
    const keep = new Set(files.map(f => new URL(f, location.origin).href));
    for (const req of await cache.keys()) {
        const u = new URL(req.url);
        if (u.pathname.startsWith('/build/') && !keep.has(u.href)) await cache.delete(req);
    }

    // One file at a time: this runs while the app is open, and on a weak connection a burst
    // of downloads would hold up the page the user is waiting for.
    for (const file of files) {
        const url = new URL(file, location.origin).href;
        try {
            if (await cache.match(url)) continue;
            const res = await fetch(sameOriginRequest(url));
            if (res.ok) await cache.put(url, res);
        } catch (_) { /* best effort */ }
    }
    await Promise.all(fonts.map(async url => {
        try {
            if (await cache.match(url)) return;
            const res = await fetch(url);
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

self.addEventListener('fetch', event => {
    const request = event.request;
    if (request.method !== 'GET') return;
    const url = new URL(request.url);

    // Only the offline page is served by this worker: the stored copy (it shows data kept on
    // the phone, so an old copy is fine). Every other page goes straight to the network.
    if (request.mode === 'navigate') {
        if (url.origin !== location.origin || url.pathname !== OFFLINE_PATH) return;
        event.respondWith((async () => {
            const cached = await caches.match(OFFLINE_PATH, { ignoreSearch: true });
            if (cached) return cached;
            return fetch(sameOriginRequest(request.url));
        })());
        return;
    }

    // Scripts/styles/fonts: the stored copy when there is one (only files the offline page
    // needs are stored), otherwise the network as usual.
    const isFont = url.hostname === 'fonts.googleapis.com' || url.hostname === 'fonts.gstatic.com';
    const isOwnAsset = url.origin === location.origin
        && (url.pathname.startsWith('/build/') || url.pathname.startsWith('/mobile-i18n/'));
    if (!isFont && !isOwnAsset) return;

    event.respondWith((async () => {
        const cached = await caches.match(request.url);
        if (cached) return cached;
        try {
            return await fetch(isOwnAsset ? sameOriginRequest(request.url) : request);
        } catch (e) {
            if (url.pathname.startsWith('/mobile-i18n/')) {
                // Any stored copy of the translations beats none.
                const cache = await caches.open(VERSION);
                const any = (await cache.keys()).find(k => new URL(k.url).pathname === url.pathname);
                if (any) return cache.match(any);
            }
            throw e;
        }
    })());
});
