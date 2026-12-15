/**
 * Small touches that make the WebView app feel like a phone app:
 *
 * - haptic(): a light system tick through the APK bridge (window.DlinicNative, trusted origin only)
 * - the page's background colour is reported to the APK, so it paints the same colour behind the
 *   page before the next start (no white frame between the splash and the page, light or dark)
 * - window.__dlinicHandleBack(): the Android back button first closes an open sheet, dialog or menu,
 *   and on the home tab leaves the app instead of walking back into sign-in pages
 * - submit buttons show a spinner and lock at once, so a form is never sent twice
 * - the list keeps its scroll position for back/forward (saved in history.state)
 * - pull to refresh on the home, appointments and queue screens
 * - a focused text box scrolls above the keyboard
 *
 * The APK side is resources/nativephp/android-source/.../ui/DlinicNativeFeelBridge.kt and the back
 * handling in MainActivity.kt. In a normal browser the bridge is missing and haptics do nothing.
 */
import { refreshCurrentPage } from './inFrameNavigator.js';

const PULL_REFRESH_PATHS = /\/mobile\/(home|appointments|booking\/queue-tracker|doctor-admin\/dashboard|doctor-admin\/queue-manager)\/?$/;
const PULL_TRIGGER_PX = 72;
const PULL_MAX_PX = 110;
const BUSY_RELEASE_MS = 8000;

function bridge() {
    const native = typeof window !== 'undefined' ? window.DlinicNative : null;
    return native && typeof native.postMessage === 'function' ? native : null;
}

/** kind: 'tap' (tabs, small actions) | 'confirm' (send, book, save) | 'error'. */
export function haptic(kind = 'tap') {
    const native = bridge();
    if (!native) return;
    try {
        native.postMessage(JSON.stringify({type: 'haptic', kind}));
    } catch {
        // The bridge is optional.
    }
}

// ---------------------------------------------------------------------------------------------
// Background colour for the APK
// ---------------------------------------------------------------------------------------------
function toHex(color) {
    const match = String(color || '').match(/rgba?\(\s*(\d+)[,\s]+(\d+)[,\s]+(\d+)(?:[,\s/]+([\d.]+))?/);
    if (!match) return null;
    if (match[4] !== undefined && Number(match[4]) === 0) return null; // transparent
    return '#' + [match[1], match[2], match[3]].map(n => Number(n).toString(16).padStart(2, '0')).join('');
}

let lastReportedBackground = null;
function reportBackground() {
    const native = bridge();
    if (!native || !document.body) return;
    const color = toHex(getComputedStyle(document.body).backgroundColor);
    if (!color || color === lastReportedBackground) return;
    lastReportedBackground = color;
    try {
        native.postMessage(JSON.stringify({type: 'background', color}));
    } catch {
        // optional
    }
}

// ---------------------------------------------------------------------------------------------
// Android back button
// ---------------------------------------------------------------------------------------------
function drawerIsOpen() {
    const panel = document.querySelector('#mobile-drawer-container [data-drawer-panel]');
    return !!panel && panel.classList.contains('translate-x-0');
}

function isHomeTab() {
    const home = document.querySelector('#mobile-footer-container nav a[href]');
    if (!home) return false;
    try {
        return new URL(home.getAttribute('href'), window.location.href).pathname.replace(/\/$/, '')
            === window.location.pathname.replace(/\/$/, '');
    } catch {
        return false;
    }
}

function handleBack() {
    // App dialogs, select sheets and page sheets close on Escape (and say so with preventDefault).
    const escape = new KeyboardEvent('keydown', {key: 'Escape', bubbles: true, cancelable: true});
    const target = document.activeElement && document.activeElement !== document.body ? document.activeElement : document;
    const wasOpen = drawerIsOpen();
    target.dispatchEvent(escape);
    if (escape.defaultPrevented || wasOpen) return 'handled';

    return isHomeTab() ? 'exit' : 'none';
}

// ---------------------------------------------------------------------------------------------
// Submit buttons: lock and show a spinner at once
// ---------------------------------------------------------------------------------------------
function releaseBusy(button) {
    if (!button || !button.dataset.dlBusy) return;
    delete button.dataset.dlBusy;
    button.disabled = button.dataset.dlWasDisabled === '1';
    delete button.dataset.dlWasDisabled;
    button.removeAttribute('aria-busy');
    button.classList.remove('dl-busy');
    button.querySelector(':scope > .dl-busy-spinner')?.remove();
}

function onSubmit(event) {
    // Runs last (window, bubble phase): forms whose own script took over (fetch, confirm box)
    // have called preventDefault and manage their own button.
    if (event.defaultPrevented) return;
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-no-busy') || form.target === '_blank') return;
    const button = event.submitter || form.querySelector('button[type="submit"], button:not([type])');
    if (!button || button.dataset.dlBusy || !(button instanceof HTMLButtonElement)) return;

    haptic('confirm');
    button.dataset.dlBusy = '1';
    button.dataset.dlWasDisabled = button.disabled ? '1' : '0';
    button.setAttribute('aria-busy', 'true');
    button.classList.add('dl-busy');
    const spinner = document.createElement('span');
    spinner.className = 'dl-busy-spinner';
    spinner.setAttribute('aria-hidden', 'true');
    button.prepend(spinner);
    // Disable only after the browser has read the button's name/value into the form data.
    setTimeout(() => { if (button.dataset.dlBusy) button.disabled = true; }, 0);
    // A download or a server answer that stays on this page: give the button back.
    setTimeout(() => releaseBusy(button), BUSY_RELEASE_MS);
}

// ---------------------------------------------------------------------------------------------
// Scroll position per history entry
// ---------------------------------------------------------------------------------------------
function trackScrollPosition() {
    const viewport = document.getElementById('mobile-main-viewport');
    if (!viewport || viewport.__dlScrollTracked) return;
    viewport.__dlScrollTracked = true;
    let timer = null;
    viewport.addEventListener('scroll', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            try {
                const state = window.history.state && typeof window.history.state === 'object' ? window.history.state : {};
                window.history.replaceState({...state, url: state.url || window.location.href, scrollTop: viewport.scrollTop}, '');
            } catch {
                // History may refuse while the page unloads.
            }
        }, 150);
    }, {passive: true});
}

// ---------------------------------------------------------------------------------------------
// Pull to refresh
// ---------------------------------------------------------------------------------------------
function pullRefreshAllowed() {
    return PULL_REFRESH_PATHS.test(window.location.pathname);
}

function scrolledInside(target, viewport) {
    for (let node = target; node && node !== viewport; node = node.parentElement) {
        if (node.scrollTop > 0) return true;
    }
    return viewport.scrollTop > 0;
}

function setupPullToRefresh() {
    const viewport = document.getElementById('mobile-main-viewport');
    if (!viewport || viewport.__dlPullRefresh) return;
    viewport.__dlPullRefresh = true;

    const indicator = document.createElement('div');
    indicator.className = 'dl-pull-indicator';
    indicator.setAttribute('aria-hidden', 'true');
    indicator.innerHTML = '<span class="material-symbols-outlined">refresh</span>';
    document.body.appendChild(indicator);

    let startY = null;
    let distance = 0;
    let refreshing = false;
    let armed = false;

    const place = () => {
        const rect = viewport.getBoundingClientRect();
        indicator.style.top = `${rect.top}px`;
        indicator.style.left = `${rect.left + rect.width / 2}px`;
    };
    const show = (px) => {
        indicator.style.opacity = String(Math.min(1, px / PULL_TRIGGER_PX));
        indicator.style.transform = `translate(-50%, ${px - 44}px) rotate(${px * 3}deg)`;
    };
    const reset = () => {
        indicator.classList.remove('is-refreshing');
        indicator.style.opacity = '0';
        indicator.style.transform = 'translate(-50%, -44px)';
    };
    reset();

    viewport.addEventListener('touchstart', (event) => {
        if (refreshing || event.touches.length !== 1 || !pullRefreshAllowed()
            || scrolledInside(event.target, viewport)) {
            startY = null;
            return;
        }
        startY = event.touches[0].clientY;
        distance = 0;
        armed = false;
        place();
    }, {passive: true});

    viewport.addEventListener('touchmove', (event) => {
        if (startY === null) return;
        const dy = event.touches[0].clientY - startY;
        if (dy <= 0 || viewport.scrollTop > 0) {
            if (distance) reset();
            distance = 0;
            return;
        }
        // Resistance: the circle follows the finger more slowly the further it goes.
        distance = Math.min(PULL_MAX_PX, dy * 0.5);
        show(distance);
        if (!armed && distance >= PULL_TRIGGER_PX) {
            armed = true;
            haptic('tap');
        } else if (armed && distance < PULL_TRIGGER_PX) {
            armed = false;
        }
    }, {passive: true});

    const finish = async () => {
        if (startY === null) return;
        startY = null;
        if (!armed) {
            reset();
            return;
        }
        refreshing = true;
        indicator.classList.add('is-refreshing');
        indicator.style.opacity = '1';
        indicator.style.transform = `translate(-50%, ${PULL_TRIGGER_PX - 44}px)`;
        try {
            await refreshCurrentPage();
        } catch {
            // Offline or server error: the page stays as it was.
        } finally {
            refreshing = false;
            armed = false;
            reset();
        }
    };
    viewport.addEventListener('touchend', finish, {passive: true});
    viewport.addEventListener('touchcancel', () => { startY = null; armed = false; reset(); }, {passive: true});
}

// ---------------------------------------------------------------------------------------------
// Keyboard: keep the focused text box visible
// ---------------------------------------------------------------------------------------------
function keepFocusedFieldVisible() {
    const field = document.activeElement;
    if (!field || !field.matches || !field.matches('input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]), textarea, [contenteditable="true"]')) return;
    const visibleBottom = window.visualViewport ? window.visualViewport.height + window.visualViewport.offsetTop : window.innerHeight;
    const rect = field.getBoundingClientRect();
    if (rect.bottom > visibleBottom - 12 || rect.top < 0) {
        field.scrollIntoView({block: 'center', behavior: 'smooth'});
    }
}

// ---------------------------------------------------------------------------------------------
export function initNativeFeel() {
    if (typeof window === 'undefined' || window.__dlinicNativeFeel) return;
    window.__dlinicNativeFeel = true;

    window.__dlinicHandleBack = handleBack;
    window.dlHaptic = haptic;

    // Tabs and anything marked data-haptic tick on touch.
    document.addEventListener('pointerdown', (event) => {
        if (!event.target || typeof event.target.closest !== 'function') return;
        const tab = event.target.closest('#mobile-footer-container nav a[href]');
        if (tab && tab.getAttribute('aria-current') !== 'page') {
            haptic('tap');
            return;
        }
        const marked = event.target.closest('[data-haptic]');
        if (marked && !marked.disabled) haptic(marked.getAttribute('data-haptic') || 'tap');
    }, {passive: true});

    window.addEventListener('submit', onSubmit);
    // Back from the next page (bfcache) or a new page: no button stays locked.
    window.addEventListener('pageshow', () => document.querySelectorAll('[data-dl-busy]').forEach(releaseBusy));

    let keyboardTimer = null;
    document.addEventListener('focusin', () => {
        clearTimeout(keyboardTimer);
        keyboardTimer = setTimeout(keepFocusedFieldVisible, 350);
    });
    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', () => {
            clearTimeout(keyboardTimer);
            keyboardTimer = setTimeout(keepFocusedFieldVisible, 120);
        });
    }

    const refresh = () => {
        trackScrollPosition();
        setupPullToRefresh();
        reportBackground();
    };
    refresh();
    window.addEventListener('mobile:navigated', refresh);
    // Theme switch (html.dark) changes the background.
    if (typeof MutationObserver !== 'undefined') {
        new MutationObserver(() => requestAnimationFrame(reportBackground))
            .observe(document.documentElement, {attributes: true, attributeFilter: ['class']});
    }
}
