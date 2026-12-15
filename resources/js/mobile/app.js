/**
 * ==============================================================================
 * 📱 Mobile Application Base Entry Point
 * ==============================================================================
 *
 * Global bootstrap bundle for all mobile client views:
 * - Theme management & Dark/Light mode toggle
 * - Global Side Drawer interactions
 * - Toast manager & notification system
 * - Mobile simulator clock
 */

import '../bootstrap';
import '../echo.js';
import Alpine from 'alpinejs';
import { showToast } from './services/toastManager.js';
import { initTheme, toggleThemeMode, isDarkMode } from './services/themeManager.js';
import { initDrawer } from './services/drawerManager.js';
import { initSelectSheet } from './services/selectSheet.js';
import { initApiLocale } from './services/apiLocale.js';
import { initAppDialog } from './services/appDialog.js';
import { initSimulatorClock } from './services/simulatorClock.js';
import { initInFrameNavigator, prefetchUrl, prefetchUrlsSequentially, prioritizeNavigationRequest } from './services/inFrameNavigator.js';
import { initDesktopSidebar } from './services/sidebarManager.js';
import { initNativeFeel } from './services/nativeFeel.js';
import { api, getAuthToken, getAuthUser, getClinicId, authService, clearAuthData } from './services/apiService.js';
import { t, getLocale, getDirection, isRtl } from './services/i18n.js';
import {
    isPushNotificationSupported,
    requestNotificationPermission,
    initPushNotifications,
    registerDeviceTokenWithBackend,
    removeDeviceTokenFromBackend,
    syncDeviceTokenOnAuth
} from './services/notificationManager.js';
import { initLoginPage } from './pages/loginPage.js';
import { initForceChangePasswordPage } from './pages/forceChangePasswordPage.js';
import { initRegisterPage } from './pages/registerPage.js';
import { initGatewayPage } from './pages/gatewayPage.js';
import { initWorkspaceSelectorPage } from './pages/workspaceSelectorPage.js';
import { initScanWorkspaceQrPage } from './pages/scanWorkspaceQrPage.js';
import { initTelemetry, sendTelemetryPing, reportCrash } from './services/telemetryReporter.js';
import { initVersionChecker, checkAppVersion } from './services/versionChecker.js';
import { initConnectivity } from './services/connectivityManager.js';
import { initOfflineStore } from './services/offlineStore.js';
import { initOfflinePage } from './pages/offlinePage.js';
import { scanPatientForCheckIn } from './services/queueScan.js';

function routeCurrentPage() {
    const path = window.location.pathname;
    if (path.includes('/login') && !path.includes('/login-otp')) {
        initLoginPage();
    } else if (path.includes('/force-change-password')) {
        initForceChangePasswordPage();
    } else if (path.includes('/register')) {
        initRegisterPage();
    } else if (path.includes('/choose-doctor')) {
        initGatewayPage();
    } else if (path.includes('/workspaces')) {
        initWorkspaceSelectorPage();
    } else if (path.includes('/scan-qr')) {
        initScanWorkspaceQrPage();
    }
}

// Expose core utilities globally on window for seamless Blade scripts
window.showToast = showToast;
window.scanPatientForCheckIn = scanPatientForCheckIn;
window.toggleThemeMode = toggleThemeMode;
window.api = api;
window.clinicApi = api;
window.getAuthToken = getAuthToken;
window.getAuthUser = getAuthUser;
window.getClinicId = getClinicId;
window.authService = authService;
window.clearAuthData = clearAuthData;
window.t = t;
window.getLocale = getLocale;
window.getDirection = getDirection;
window.isRtl = isRtl;
window.isPushNotificationSupported = isPushNotificationSupported;
window.requestNotificationPermission = requestNotificationPermission;
window.initPushNotifications = initPushNotifications;
window.registerDeviceTokenWithBackend = registerDeviceTokenWithBackend;
window.removeDeviceTokenFromBackend = removeDeviceTokenFromBackend;
window.syncDeviceTokenOnAuth = syncDeviceTokenOnAuth;
window.syncFcmDeviceToken = syncDeviceTokenOnAuth;

// Some mobile screens (cancel booking, waitlist, doctor tools) use Alpine x-data.
window.Alpine = Alpine;
Alpine.start();
window.sendTelemetryPing = sendTelemetryPing;
window.reportCrash = reportCrash;
window.checkAppVersion = checkAppVersion;

// Automatically initialize core mobile systems on DOM Ready
/**
 * The server session says "signed in" but the app has no API token (it was cleared):
 * every action (booking, payment...) would fail with "please log in" while the screen
 * still shows the user's data. End the session and go to login instead.
 *
 * @returns {boolean} true when a redirect was started
 */
function endSessionWithoutApiToken() {
    const guard = document.querySelector('meta[name="mobile-session-guard"]')?.content;
    if (!guard || getAuthToken()) return false;

    const clinicId = getClinicId ? getClinicId() : null;
    window.location.replace(clinicId ? `/mobile/logout?clinic_id=${clinicId}` : '/mobile/logout');
    return true;
}

function setupGlobalMobileBehaviors() {
    if (endSessionWithoutApiToken()) return;

    if (window.__mobileBehaviorsInitialized) {
        routeCurrentPage();
        if (typeof window.updateThemeIcons === 'function') {
            window.updateThemeIcons();
        }
        return;
    }
    window.__mobileBehaviorsInitialized = true;

    // 1. Initialize Theme (Dark/Light mode & custom branding)
    initTheme();

    // 1b. Initialize Version Telemetry & Crash Reporting
    initTelemetry();

    // 1c. Initialize App Version Verification & Force Update Policy
    initVersionChecker();
    document.addEventListener('mobile:navigated', () => checkAppVersion());

    // 1d. Automatically sync FCM device token if authenticated
    try {
        if (getAuthToken() || localStorage.getItem('myclinic_device_token')) {
            syncDeviceTokenOnAuth();
        }
    } catch (_) {}

    // 2. Global Theme Toggle Button Handler (Resilient to InFrameNavigator DOM swaps)
    const updateThemeIcons = () => {
        const dark = isDarkMode();
        const iconName = dark ? 'light_mode' : 'dark_mode';
        document.querySelectorAll('#theme-icon, [data-theme-icon]').forEach(icon => {
            icon.textContent = iconName;
        });
    };

    window.updateThemeIcons = updateThemeIcons;
    updateThemeIcons();

    if (!window.__themeListenerAttached) {
        window.__themeListenerAttached = true;
        document.addEventListener('click', (e) => {
            const toggleTrigger = e.target.closest('#theme-toggle-btn, [data-theme-toggle]');
            if (toggleTrigger) {
                if (e.__themeHandled) return;
                e.__themeHandled = true;
                e.preventDefault();
                toggleThemeMode();
                updateThemeIcons();
            }
        });
    }

    // Re-sync theme icons whenever dynamic InFrameNavigator navigation occurs
    window.addEventListener('mobile:navigated', updateThemeIcons);

    // 3. Initialize Side Navigation Drawer
    initDrawer();

    // Confirm/alert boxes and select boxes open in the app's design, not the browser's
    initAppDialog();
    initSelectSheet();

    // API messages come back in the page's language, not the phone's
    initApiLocale();

    // A banner while offline, and server actions that say "no internet" instead of failing silently
    initConnectivity();

    // Bookings and check-in data kept on the phone for when there is no internet
    initOfflineStore();
    initOfflinePage();
    window.addEventListener('mobile:navigated', initOfflinePage);

    // 4. Initialize Simulated Mobile Clock
    initSimulatorClock();

    // 5. Intelligent Fast Prefetching on Hover/Touch (safely disabled on local dev to prevent choking single-threaded server)
    setupLinkPrefetcher();
    setupInstantTabFeedback();

    // 6. Zero-Flash In-Frame SPA Navigator
    initInFrameNavigator();

    // 7. Phone-app touches: haptics, back button, busy buttons, scroll memory, pull to refresh
    initNativeFeel();

    // Expired authenticated API sessions must stop private work and real-time
    // subscriptions before the user is sent back through sign-in.
    if (!window.__sessionInvalidationListenerAttached) {
        window.__sessionInvalidationListenerAttached = true;
        window.addEventListener('mobile:session-invalidated', (event) => {
            const echo = window.Echo;
            if (echo) {
                try { echo.leaveAllChannels?.(); } catch (_) {}
                try { echo.disconnect?.(); } catch (_) {}
                window.Echo = null;
                window.__echoReady = false;
            }

            const loginUrl = new URL('/mobile/login', window.location.origin);
            const clinicId = getClinicId();
            const role = event?.detail?.role;
            if (clinicId) loginUrl.searchParams.set('clinic_id', clinicId);
            if (role === 'doctor' || role === 'patient') loginUrl.searchParams.set('role', role);

            const currentPath = `${window.location.pathname}${window.location.search}`;
            if (!/^\/mobile\/login(?:\/|$)/.test(window.location.pathname)) {
                loginUrl.searchParams.set('return_to', currentPath);
            }

            if (typeof window.location.replace === 'function') {
                window.location.replace(loginUrl.toString());
            } else {
                window.location.href = loginUrl.toString();
            }
        });
    }

    // 7. Initialize Desktop Sidebar Accordion & Filter
    initDesktopSidebar();

    // 8. Global Mobile Logout Handler
    if (!window.__logoutListenerAttached) {
        window.__logoutListenerAttached = true;
        document.addEventListener('click', async (e) => {
            const logoutTrigger = e.target.closest('#logout-btn, [data-mobile-logout]');
            if (!logoutTrigger) return;

            e.preventDefault();
            e.stopPropagation();

            try {
                if (window.showToast) {
                    window.showToast(t('common.logging_out', 'جاري تسجيل الخروج...'), 'info');
                }
                // Attempt API logout with a tight 800ms race timeout to prevent any delay
                // The phone's push token goes with the logout, so this phone stops getting
                // the signed-out account's notifications.
                let deviceToken = null;
                try { deviceToken = localStorage.getItem('myclinic_device_token'); } catch (_) {}
                await Promise.race([
                    Promise.allSettled([
                        authService.logout(deviceToken),
                        removeDeviceTokenFromBackend(deviceToken),
                    ]),
                    new Promise(resolve => setTimeout(resolve, 800))
                ]);
            } catch (err) {
                console.warn('[Logout] Error during API logout:', err);
            } finally {
                clearAuthData();
                try {
                    localStorage.removeItem('active_doctor_id');
                    localStorage.removeItem('myclinic_selected_doctor_id');
                } catch (_) {}
                const clinicId = getClinicId ? getClinicId() : null;
                const logoutUrl = clinicId ? `/mobile/logout?clinic_id=${clinicId}` : '/mobile/logout';
                window.location.replace(logoutUrl);
            }
        });
    }

    // 9. Automatically bind active page controller
    routeCurrentPage();
    window.addEventListener('mobile:navigated', () => {
        routeCurrentPage();
    });
}

// Light up the bottom-bar tab the moment it is touched, so the tap feels instant
// even while the page is still on its way (the new page then redraws the bar).
function setupInstantTabFeedback() {
    if (window.__instantTabFeedback) return;
    window.__instantTabFeedback = true;
    document.addEventListener('pointerdown', event => {
        const tab = event.target.closest('#mobile-footer-container nav a[href]');
        if (!tab || tab.getAttribute('aria-current') === 'page') return;
        tab.closest('nav').querySelectorAll('a[href]').forEach(other => {
            const isTarget = other === tab;
            other.classList.toggle('text-clinic-primary', isTarget);
            other.classList.toggle('font-bold', isTarget);
            other.classList.toggle('text-slate-400', !isTarget);
            const icon = other.querySelector('.material-symbols-outlined');
            if (icon) icon.classList.toggle('fill', isTarget);
        });
    }, {passive: true});
}

function setupLinkPrefetcher() {
    if (window.__prefetcherInitialized) return;
    window.__prefetcherInitialized = true;

    // In single-threaded local development (php artisan serve), bypass prefetching to avoid locking PHP process
    const isSingleThreadDevServer = (window.location.port === '8000' || window.location.port === '8002') &&
                                    (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1');
    if (isSingleThreadDevServer) {
        return;
    }

    let idleCallbackId = null;
    let idleTimerId = null;

    const cancelScheduledWarmup = () => {
        if (idleCallbackId !== null && typeof cancelIdleCallback !== 'undefined') {
            cancelIdleCallback(idleCallbackId);
            idleCallbackId = null;
        }
        if (idleTimerId !== null) {
            clearTimeout(idleTimerId);
            idleTimerId = null;
        }
    };

    const prefetch = (anchor) => {
        if (!anchor) return;
        const href = anchor.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;
        try {
            prefetchUrl(new URL(href, window.location.origin).href);
        } catch (_) {}
    };

    const warmCurrentTabs = () => {
        idleCallbackId = null;
        idleTimerId = null;
        const urls = Array.from(document.querySelectorAll('#mobile-footer-container a[href]'))
            .map(anchor => {
                try {
                    return new URL(anchor.getAttribute('href'), window.location.origin).href;
                } catch (_) {
                    return null;
                }
            })
            .filter(Boolean);
        prefetchUrlsSequentially(urls);
    };

    const scheduleWarmup = () => {
        cancelScheduledWarmup();
        if (typeof requestIdleCallback !== 'undefined') {
            idleCallbackId = requestIdleCallback(warmCurrentTabs, {timeout: 1500});
        } else {
            idleTimerId = setTimeout(warmCurrentTabs, 700);
        }
    };

    // A real touch/click takes precedence over background work.
    document.addEventListener('pointerdown', () => {
        cancelScheduledWarmup();
        prioritizeNavigationRequest(window.location.href);
    }, {passive: true});

    document.addEventListener('mouseover', event => {
        prefetch(event.target.closest('a[href]'));
    }, {passive: true});

    document.addEventListener('touchstart', event => {
        prefetch(event.target.closest('a[href]'));
    }, {passive: true});

    window.addEventListener('mobile:navigated', scheduleWarmup);
    scheduleWarmup();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setupGlobalMobileBehaviors);
} else {
    setupGlobalMobileBehaviors();
}

// Returning to the app from the background does not reload the page, so re-check that
// a "signed in" screen still has its API token.
document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') {
        endSessionWithoutApiToken();
    }
});
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        endSessionWithoutApiToken();
    }
});
