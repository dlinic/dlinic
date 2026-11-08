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
import { showToast } from './services/toastManager.js';
import { initTheme, toggleThemeMode, isDarkMode } from './services/themeManager.js';
import { initDrawer } from './services/drawerManager.js';
import { initSimulatorClock } from './services/simulatorClock.js';
import { initInFrameNavigator } from './services/inFrameNavigator.js';
import { initDesktopSidebar } from './services/sidebarManager.js';
import { api, getAuthToken, getAuthUser, getClinicId, authService, clearAuthData } from './services/apiService.js';
import { t, getLocale, getDirection, isRtl } from './services/i18n.js';
import {
    isPushNotificationSupported,
    requestNotificationPermission,
    initPushNotifications,
    registerDeviceTokenWithBackend,
    removeDeviceTokenFromBackend
} from './services/notificationManager.js';
import { initLoginPage } from './pages/loginPage.js';
import { initRegisterPage } from './pages/registerPage.js';
import { initGatewayPage } from './pages/gatewayPage.js';
import { initWorkspaceSelectorPage } from './pages/workspaceSelectorPage.js';
import { initScanWorkspaceQrPage } from './pages/scanWorkspaceQrPage.js';
import { initTelemetry, sendTelemetryPing, reportCrash } from './services/telemetryReporter.js';

function routeCurrentPage() {
    const path = window.location.pathname;
    if (path.includes('/login') && !path.includes('/login-otp')) {
        initLoginPage();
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
window.sendTelemetryPing = sendTelemetryPing;
window.reportCrash = reportCrash;

// Automatically initialize core mobile systems on DOM Ready
function setupGlobalMobileBehaviors() {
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

    // 4. Initialize Simulated Mobile Clock
    initSimulatorClock();

    // 5. Intelligent Fast Prefetching on Hover/Touch (safely disabled on local dev to prevent choking single-threaded server)
    setupLinkPrefetcher();

    // 6. Zero-Flash In-Frame SPA Navigator
    initInFrameNavigator();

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
                await Promise.race([
                    authService.logout(),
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

function setupLinkPrefetcher() {
    if (window.__prefetcherInitialized) return;
    window.__prefetcherInitialized = true;

    // In local development, completely bypass document prefetching.
    // The PHP built-in web server (php artisan serve) is single-threaded.
    // Prefetching dozens of sidebar links on hover locks the PHP process and causes severe lag/freezing.
    const isLocalDev = window.location.hostname === 'localhost' ||
                       window.location.hostname === '127.0.0.1' ||
                       window.location.hostname === '10.0.2.2' ||
                       window.location.port === '8000' ||
                       window.location.port === '8002' ||
                       window.location.port === '5173';

    if (isLocalDev) {
        return;
    }

    const prefetchedUrls = new Set();
    let hoverTimer = null;

    const prefetch = (url) => {
        if (!url || prefetchedUrls.has(url)) return;
        if (!url.startsWith('/mobile') && !url.startsWith(window.location.origin + '/mobile')) return;
        prefetchedUrls.add(url);

        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.href = url;
        link.as = 'document';
        document.head.appendChild(link);
    };

    document.addEventListener('mouseover', (e) => {
        const anchor = e.target.closest('a[href]');
        if (anchor) {
            clearTimeout(hoverTimer);
            hoverTimer = setTimeout(() => {
                prefetch(anchor.getAttribute('href'));
            }, 300);
        }
    }, { passive: true });

    document.addEventListener('mouseout', () => {
        clearTimeout(hoverTimer);
    }, { passive: true });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setupGlobalMobileBehaviors);
} else {
    setupGlobalMobileBehaviors();
}
