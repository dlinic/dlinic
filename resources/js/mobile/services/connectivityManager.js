/**
 * ==============================================================================
 * 📶 connectivityManager.js — what the app does when the internet drops
 * ==============================================================================
 *
 * - A small banner at the top while the phone is offline ("connection lost"),
 *   and a short "back online" once it returns.
 * - An action that needs the server (POST/PUT/PATCH/DELETE) says "no internet,
 *   try again" instead of failing silently. Background reads (polling, version
 *   checks) stay quiet: the banner already tells the user.
 */

import { t } from './i18n.js';
import { showToast } from './toastManager.js';

const BANNER_ID = 'connectivity-banner';
const WRITE_METHODS = new Set(['POST', 'PUT', 'PATCH', 'DELETE']);
let backOnlineTimer = null;
let installed = false;

export function isOffline() {
    return typeof navigator !== 'undefined' && navigator.onLine === false;
}

export function offlineActionMessage() {
    return t('common.offline_action', 'No internet connection. Please try again.');
}

/** Tell the user an action could not reach the server for lack of internet. */
export function notifyOfflineAction() {
    // The offline page already says there is no internet.
    if (document.querySelector("[data-offline-page]")) return;
    const message = offlineActionMessage();
    window.__lastOfflineNoticeAt = Date.now();
    window.__lastOfflineNoticeMessage = message;
    showToast(message, 'error');
}

function bannerHost() {
    return document.getElementById('toast-container')?.parentElement || document.body;
}

function renderBanner(state) {
    let banner = document.getElementById(BANNER_ID);
    if (state === 'hidden') {
        banner?.remove();
        return;
    }
    if (!banner) {
        banner = document.createElement('div');
        banner.id = BANNER_ID;
        banner.setAttribute('role', 'status');
        banner.setAttribute('aria-live', 'polite');
        banner.className = 'absolute left-3 right-3 z-[115] pointer-events-none flex justify-center';
        banner.style.top = 'calc(max(env(safe-area-inset-top, 0px), 0.5rem) + 0.25rem)';
        bannerHost().appendChild(banner);
    }

    const offline = state === 'offline';
    const pill = document.createElement('div');
    pill.className = offline
        ? 'flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-black shadow-md bg-rose-600 text-white'
        : 'flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-black shadow-md bg-emerald-600 text-white';
    const icon = document.createElement('span');
    icon.className = 'material-symbols-outlined text-[15px]';
    icon.setAttribute('aria-hidden', 'true');
    icon.textContent = offline ? 'wifi_off' : 'wifi';
    const text = document.createElement('span');
    text.textContent = offline
        ? t('common.offline_banner', 'No internet connection')
        : t('common.online_again', 'Back online');
    pill.append(icon, text);
    banner.replaceChildren(pill);
}

function showOffline() {
    clearTimeout(backOnlineTimer);
    renderBanner('offline');
}

function showBackOnline() {
    if (!document.getElementById(BANNER_ID)) return;
    renderBanner('online');
    clearTimeout(backOnlineTimer);
    backOnlineTimer = setTimeout(() => renderBanner('hidden'), 2000);
}

function requestMethod(input, init) {
    const method = init?.method || (input instanceof Request ? input.method : 'GET');
    return String(method || 'GET').toUpperCase();
}

/** Wrap fetch once so every server action reports a missing connection the same way. */
function wrapFetch() {
    const originalFetch = window.fetch.bind(window);
    window.fetch = async function connectivityAwareFetch(input, init) {
        // A caller that handles no connection itself (the queue scan checks the ticket on the
        // phone instead) passes { offlineHandled: true }: no notice from here.
        const isWrite = WRITE_METHODS.has(requestMethod(input, init)) && !init?.offlineHandled;
        if (isWrite && isOffline()) {
            notifyOfflineAction();
            showOffline();
            throw new TypeError('offline');
        }
        try {
            return await originalFetch(input, init);
        } catch (error) {
            // A network failure (not a cancelled request): the connection is gone.
            if (isWrite && error?.name !== 'AbortError') {
                notifyOfflineAction();
            }
            throw error;
        }
    };
}

export function initConnectivity() {
    if (installed || typeof window === 'undefined') return;
    installed = true;

    wrapFetch();
    window.addEventListener('offline', showOffline);
    window.addEventListener('online', showBackOnline);
    // The page swaps its content on in-app navigation; keep the banner on the new page.
    window.addEventListener('mobile:navigated', () => {
        if (isOffline()) showOffline();
    });
    if (isOffline()) showOffline();
}
