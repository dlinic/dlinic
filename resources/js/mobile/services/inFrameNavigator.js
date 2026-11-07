/**
 * ==============================================================================
 * 🚀 inFrameNavigator.js — Zero-Flash Seamless In-Frame SPA Router
 * ==============================================================================
 *
 * Intercepts internal mobile navigations and swaps only the viewport content
 * inside the phone simulator, completely eliminating browser page reloads,
 * white flashes, FOUC, and desktop frame blinks.
 *
 * Includes ultra-fast in-memory page caching & idle prefetching for instant (0ms)
 * tab switches and fluid native feel.
 */

import {initTheme} from './themeManager.js';
import {initDrawer} from './drawerManager.js';
import {initSimulatorClock} from './simulatorClock.js';

let isNavigating = false;
const pageCache = new Map();
const pendingRequests = new Map();
const MAX_CACHE_AGE_MS = 60000; // 60 seconds fresh cache

function isNativeWebView() {
    return typeof navigator !== 'undefined' && /NativePHP/i.test(navigator.userAgent);
}

export function clearPageCache() {
    pageCache.clear();
}

export function initInFrameNavigator() {
    if (typeof window === 'undefined' || typeof document === 'undefined') return;

    // 1. Intercept all internal mobile link clicks
    document.addEventListener('click', handleLinkClick);

    // 2. Handle browser Back / Forward history events smoothly
    window.addEventListener('popstate', (e) => {
        const url = window.location.href;
        if (isMobileUrl(url)) {
            navigateToUrl(url, false);
        }
    });
}

function isMobileUrl(url) {
    try {
        const parsed = new URL(url, window.location.origin);
        return parsed.origin === window.location.origin && parsed.pathname.startsWith('/mobile');
    } catch {
        return false;
    }
}

function handleLinkClick(e) {
    // If click was with modifier keys (Ctrl/Cmd/Shift/Alt) or right click, allow default behavior
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
        return;
    }

    const anchor = e.target.closest('a[href]');
    if (!anchor) return;

    const href = anchor.getAttribute('href');
    if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
        return;
    }

    if (anchor.hasAttribute('download') || anchor.getAttribute('target') === '_blank' || anchor.hasAttribute('data-no-spa') || anchor.hasAttribute('data-mobile-logout') || href.includes('/logout')) {
        return;
    }

    const targetUrl = new URL(href, window.location.origin).href;
    if (!isMobileUrl(targetUrl)) {
        return;
    }

    // Do nothing if already on the exact same full URL
    if (targetUrl === window.location.href) {
        e.preventDefault();
        return;
    }

    e.preventDefault();
    navigateToUrl(targetUrl, true);
}

/**
 * Prefetch a URL into the in-memory cache for instant navigation on tap
 */
export async function prefetchUrl(url) {
    // NativePHP renders each page through the embedded PHP runtime. Background
    // page requests compete with the screen the user actually wants to open.
    if (isNativeWebView()) return;
    if (!url || !isMobileUrl(url)) return;
    if (url.includes('/logout') || url.includes('/payment') || url.includes('/booking/payment')) return;

    const cached = pageCache.get(url);
    if (cached && (Date.now() - cached.timestamp < MAX_CACHE_AGE_MS)) {
        return;
    }

    try {
        const html = await fetchPageHtml(url);
        if (html) {
            pageCache.set(url, { html, timestamp: Date.now() });
        }
    } catch (_) {}
}

/**
 * Fetch raw page HTML with proper authorization & clinic context headers
 */
async function fetchPageHtml(url) {
    if (pendingRequests.has(url)) {
        return pendingRequests.get(url);
    }

    const request = requestPageHtml(url);
    pendingRequests.set(url, request);
    try {
        return await request;
    } finally {
        if (pendingRequests.get(url) === request) pendingRequests.delete(url);
    }
}

async function requestPageHtml(url) {
    const token = localStorage.getItem('myclinic_auth_token')
        || localStorage.getItem('patient_token')
        || localStorage.getItem('sanctum_token');
    const clinicId = localStorage.getItem('myclinic_clinic_id')
        || sessionStorage.getItem('myclinic_clinic_id');

    const response = await fetch(url, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            ...(token ? {'Authorization': `Bearer ${token}`} : {}),
            ...(clinicId && /^[1-9][0-9]*$/.test(clinicId) ? {'X-Clinic-ID': clinicId} : {}),
        }
    });

    if (!response.ok) {
        return null;
    }

    return await response.text();
}

/**
 * Main in-frame navigation orchestrator
 */
export async function navigateToUrl(url, pushState = true) {
    if (isNavigating) return;
    isNavigating = true;

    const progressBar = document.getElementById('simulator-progress-bar');
    const mainViewport = document.getElementById('mobile-main-viewport');

    // 1. Instant Cache Hit Check (0ms switch)
    const cached = isNativeWebView() ? null : pageCache.get(url);
    if (cached && (Date.now() - cached.timestamp < MAX_CACHE_AGE_MS)) {
        applyPageHtml(cached.html, url, pushState);

        // Background silent revalidation
        fetchPageHtml(url).then(freshHtml => {
            if (freshHtml) {
                pageCache.set(url, { html: freshHtml, timestamp: Date.now() });
            }
        }).catch(() => {});

        isNavigating = false;
        return;
    }

    // 2. Cache Miss: Immediate subtle top loading bar
    if (progressBar) {
        progressBar.style.transform = 'scaleX(0.4)';
    }

    // Subtle gentle fade for responsive feedback
    if (mainViewport) {
        mainViewport.style.transition = 'opacity 0.1s ease';
        mainViewport.style.opacity = '0.65';
    }

    try {
        const html = await fetchPageHtml(url);

        if (!html) {
            window.location.href = url;
            return;
        }

        // Cache the fetched page
        if (!isNativeWebView()) pageCache.set(url, { html, timestamp: Date.now() });

        if (progressBar) {
            progressBar.style.transform = 'scaleX(0.85)';
        }

        applyPageHtml(html, url, pushState);

    } catch (err) {
        console.warn('[inFrameNavigator] Navigation error, falling back:', err);
        window.location.href = url;
    } finally {
        if (progressBar) {
            progressBar.style.transform = 'scaleX(1)';
            setTimeout(() => {
                progressBar.style.transform = 'scaleX(0)';
            }, 150);
        }

        if (mainViewport) {
            mainViewport.style.opacity = '1';
        }

        isNavigating = false;
    }
}

/**
 * Apply parsed HTML into the DOM viewports
 */
function applyPageHtml(html, url, pushState = true) {
    const parser = new DOMParser();
    const newDoc = parser.parseFromString(html, 'text/html');
    const mainViewport = document.getElementById('mobile-main-viewport');

    // 1. Swap Main Viewport
    const newMain = newDoc.getElementById('mobile-main-viewport');
    if (mainViewport && newMain) {
        mainViewport.innerHTML = newMain.innerHTML;
        mainViewport.scrollTop = 0;
        mainViewport.style.opacity = '1';
    }

    // 2. Swap Footer Container (Bottom Nav / Custom Footer)
    const currentFooter = document.getElementById('mobile-footer-container');
    const newFooter = newDoc.getElementById('mobile-footer-container');
    if (currentFooter && newFooter) {
        currentFooter.innerHTML = newFooter.innerHTML;
        currentFooter.className = newFooter.className;
    } else if (newFooter && mainViewport) {
        mainViewport.insertAdjacentElement('afterend', newFooter.cloneNode(true));
    } else if (currentFooter && !newFooter) {
        currentFooter.innerHTML = '';
        currentFooter.classList.add('hidden');
    }

    // 3. Swap Drawer Container
    const currentDrawer = document.getElementById('mobile-drawer-container');
    const newDrawer = newDoc.getElementById('mobile-drawer-container');
    if (currentDrawer && newDrawer) {
        currentDrawer.innerHTML = newDrawer.innerHTML;
    }

    // 4. Swap Modals Container
    const currentModals = document.getElementById('mobile-modals-container');
    const newModals = newDoc.getElementById('mobile-modals-container');
    if (currentModals && newModals) {
        currentModals.innerHTML = newModals.innerHTML;
    }

    // 5. Update Desktop Sidebar Active Link State
    const currentSidebar = document.getElementById('desktop-screens-sidebar');
    const newSidebar = newDoc.getElementById('desktop-screens-sidebar');
    if (currentSidebar && newSidebar) {
        currentSidebar.innerHTML = newSidebar.innerHTML;
    }

    // 6. Update Document Title
    if (newDoc.title) {
        document.title = newDoc.title;
    }

    // 7. Update History
    if (pushState) {
        window.history.pushState({url}, newDoc.title, url);
    }

    // 8. Execute any embedded scripts in the newly loaded main/body
    executePageScripts(newDoc);

    // 9. Reinitialize global widgets (Theme, Clock, Drawer)
    initTheme();
    initDrawer();
    initSimulatorClock();

    // 10. Notify document of seamless in-frame SPA navigation
    try {
        const parsedUrl = new URL(url, window.location.origin);
        document.dispatchEvent(new CustomEvent('mobile:navigated', {
            detail: {url, pathname: parsedUrl.pathname}
        }));
    } catch (_) {
    }
}

/**
 * Execute script tags found in the fetched page that are not yet loaded.
 */
function executePageScripts(newDoc) {
    const scripts = newDoc.querySelectorAll('main script, #mobile-footer-container script, #mobile-modals-container script, #mobile-page-scripts script, script[data-page-script]');

    scripts.forEach((oldScript) => {
        const src = oldScript.getAttribute('src');
        if (src) {
            const existing = document.querySelector(`script[src="${src}"]`);
            if (!existing) {
                const newScript = document.createElement('script');
                Array.from(oldScript.attributes).forEach((attr) => {
                    newScript.setAttribute(attr.name, attr.value);
                });
                document.body.appendChild(newScript);
            }
        } else {
            const newScript = document.createElement('script');
            Array.from(oldScript.attributes).forEach((attr) => {
                newScript.setAttribute(attr.name, attr.value);
            });
            if (oldScript.textContent) {
                newScript.textContent = oldScript.textContent;
            }
            try {
                document.body.appendChild(newScript);
            } catch (err) {
                console.warn('[inFrameNavigator] Error executing page script:', err);
            }
            setTimeout(() => newScript.remove(), 50);
        }
    });
}
