/**
 * ==============================================================================
 * 💾 offlineStore.js — what the phone keeps for when there is no internet
 * ==============================================================================
 *
 * - Patient: upcoming bookings with their signed ticket QR (from /mobile/offline/snapshot).
 * - Clinic team: what the QR scanner needs to check tickets offline, plus check-ins made
 *   offline that wait for the internet and are then sent once.
 *
 * Everything belongs to the signed-in account: it is wiped when they sign out or another
 * account signs in on this phone.
 */

import { t } from './i18n.js';
import { showToast } from './toastManager.js';

const SNAPSHOT_KEY = 'dlinic_offline_v1';
const PENDING_KEY = 'dlinic_offline_checkins_v1';
const SCANNED_KEY = 'dlinic_offline_scanned_v1';
const REFRESH_EVERY_MS = 5 * 60 * 1000;

function read(key, fallback) {
    try {
        const raw = localStorage.getItem(key);
        return raw ? JSON.parse(raw) : fallback;
    } catch {
        return fallback;
    }
}

function write(key, value) {
    try {
        localStorage.setItem(key, JSON.stringify(value));
    } catch {
        // Storage full or blocked: offline copies are a convenience, never required.
    }
}

export function todayYmd() {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

export function currentIdentity() {
    return document.querySelector('meta[name="dlinic-identity"]')?.content || 'guest';
}

export function isOfflinePage() {
    return Boolean(document.querySelector('[data-offline-page]'));
}

export function getSnapshot() {
    const snapshot = read(SNAPSHOT_KEY, null);
    if (!snapshot) return null;
    // Bookings whose day has passed are no longer shown.
    if (Array.isArray(snapshot.bookings)) {
        const today = todayYmd();
        snapshot.bookings = snapshot.bookings.filter(b => (b.date || '') >= today);
    }
    return snapshot;
}

export function getPendingCheckIns() {
    return read(PENDING_KEY, []);
}

export function wipeOfflineData() {
    [SNAPSHOT_KEY, PENDING_KEY, SCANNED_KEY].forEach(key => localStorage.removeItem(key));
}

/** Tickets scanned today on this phone (to say "already scanned"). */
export function wasScannedToday(appointmentId) {
    const scanned = read(SCANNED_KEY, {});
    return scanned.date === todayYmd() && (scanned.ids || []).includes(appointmentId);
}

export function markScannedToday(appointmentId) {
    const today = todayYmd();
    const scanned = read(SCANNED_KEY, {});
    const ids = scanned.date === today ? (scanned.ids || []) : [];
    if (!ids.includes(appointmentId)) ids.push(appointmentId);
    write(SCANNED_KEY, { date: today, ids });
}

/** A ticket checked offline: kept until the internet is back, then sent once. */
export function queueOfflineCheckIn(entry) {
    const pending = getPendingCheckIns();
    if (pending.some(p => p.appointmentId === entry.appointmentId)) return;
    pending.push({ ...entry, identity: currentIdentity(), scannedAt: new Date().toISOString() });
    write(PENDING_KEY, pending);
}

async function refreshSnapshot(force = false) {
    const identity = currentIdentity();
    const saved = read(SNAPSHOT_KEY, null);
    const fresh = saved && saved.identity === identity
        && Date.now() - Date.parse(saved.saved_at || 0) < REFRESH_EVERY_MS;
    if (fresh && !force) return;

    const response = await fetch('/mobile/offline/snapshot', {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });
    if (!response.ok) return;
    const snapshot = await response.json();
    // The page may have changed account while this was loading.
    if (snapshot.identity !== currentIdentity() || snapshot.kind === 'guest') return;
    write(SNAPSHOT_KEY, snapshot);
}

/** Send check-ins made offline. Each one is removed once the server has answered it. */
export async function syncPendingCheckIns() {
    const identity = currentIdentity();
    const pending = getPendingCheckIns();
    if (!pending.length || !navigator.onLine) return;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const stillPending = [];
    let done = 0;

    for (const entry of pending) {
        // Made by another account on this phone: not this account's to send.
        if (entry.identity !== identity) continue;
        try {
            const response = await fetch('/mobile/doctor-admin/queue/scan', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ code: entry.code }),
            });
            if (response.status >= 500 || response.status === 419 || response.status === 429) {
                stillPending.push(entry);
                continue;
            }
            const body = await response.json().catch(() => ({}));
            if (response.ok) {
                done += 1;
            } else {
                // Cancelled, not this clinic, not today...: tell the team by name.
                showToast({
                    type: 'warning',
                    duration: 9000,
                    message: t('offline.sync_problem', 'Note about :name: :message', {
                        name: entry.name || '',
                        message: body.message || '',
                    }),
                });
            }
        } catch {
            stillPending.push(entry);
        }
    }

    write(PENDING_KEY, stillPending);
    if (done > 0) {
        showToast(t('offline.synced', ':count patients scanned offline are now checked in.', { count: done }), 'success');
        if (location.pathname.includes('/doctor-admin/queue-manager')) {
            setTimeout(() => location.reload(), 1200);
        }
    }
}

function afterPageSettles(fn) {
    const later = () => setTimeout(fn, 5000);
    if (document.readyState === 'complete') later();
    else window.addEventListener('load', later, { once: true });
}

function registerServiceWorker() {
    if (!('serviceWorker' in navigator)) return;
    const secure = location.protocol === 'https:' || ['localhost', '127.0.0.1'].includes(location.hostname);
    if (!secure) return;
    navigator.serviceWorker.register('/mobile-sw.js', { scope: '/mobile/' })
        .then(() => navigator.serviceWorker.ready)
        // Keep the stored offline page in step with new builds and the chosen language.
        // Only once this page has fully loaded and settled, so its own files come first.
        .then(registration => afterPageSettles(() => registration.active?.postMessage({ type: 'refresh-offline-page' })))
        .catch(() => undefined);
}

let started = false;

/** Keep the offline copy in step with the signed-in account (called on every page). */
export function initOfflineStore() {
    if (typeof window === 'undefined' || typeof localStorage === 'undefined') return;

    const run = () => {
        if (isOfflinePage() || !navigator.onLine) return;
        const identity = currentIdentity();
        const saved = read(SNAPSHOT_KEY, null);
        if (identity === 'guest') {
            // Signed out: nothing of the last account stays on the phone.
            wipeOfflineData();
            return;
        }
        if (saved && saved.identity !== identity) {
            wipeOfflineData();
        }
        // Booking pages may show a new or changed booking: refresh the copy right away.
        const bookingPage = /\/(booking|appointments|queue)(\/|$)/.test(location.pathname);
        refreshSnapshot(bookingPage).catch(() => undefined);
        if (identity.startsWith('staff:')) syncPendingCheckIns().catch(() => undefined);
    };

    if (!started) {
        started = true;
        registerServiceWorker();
        window.addEventListener('online', () => setTimeout(run, 800));
        window.addEventListener('mobile:navigated', run);
        // After a booking or a change, the next page load brings the new ticket.
        window.addEventListener('mobile:offline-refresh', () => refreshSnapshot(true).catch(() => undefined));
    }
    run();
}
