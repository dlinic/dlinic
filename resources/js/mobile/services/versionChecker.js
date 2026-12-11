/**
 * ==============================================================================
 * 🚀 versionChecker.js — Mobile Client Version & Force Update Engine
 * ==============================================================================
 *
 * Checks active client app version against the central AppVersion policy
 * (GET /api/v1/app/version-check). Displays the app update modal and enforces
 * required updates on outdated mobile builds.
 */

import { getClientPlatform, getAppIdentity } from './telemetryReporter.js';
import { t } from './i18n.js';

let isChecking = false;

/**
 * Check if the active client app requires an update.
 */
export async function checkAppVersion() {
    if (isChecking) return;
    isChecking = true;

    try {
        const { appVersion } = getAppIdentity();
        let platform = getClientPlatform();
        if (platform === 'web') {
            platform = 'android';
        }
        const appType = window.location.pathname.includes('/doctor-admin') ? 'doctor' : 'patient';

        const url = `/api/v1/app/version-check?platform=${encodeURIComponent(platform)}&version=${encodeURIComponent(appVersion)}&app_type=${encodeURIComponent(appType)}`;

        const response = await fetch(url, {
            headers: {
                'Accept': 'application/json',
            },
        });

        if (!response.ok) return;

        const resData = await response.json();
        if (!resData || !resData.success || !resData.data) return;

        const {
            force_update: isForce,
            update_available: isAvailable,
            client_version: clientVer,
            latest_version: latestVer,
            store_url: storeUrl,
            title,
            message,
            maintenance_mode: maintenanceMode,
            maintenance_message: maintenanceMessage,
        } = resData.data;

        if (maintenanceMode) {
            showUpdateModal({
                isForce: true,
                clientVersion: clientVer || appVersion,
                latestVersion: latestVer || appVersion,
                storeUrl: '#',
                title: t('updates.maintenance_title', 'App Under Maintenance'),
                message: maintenanceMessage || t('updates.maintenance_msg', 'The application is temporarily unavailable for maintenance.'),
            });
            return;
        }

        if (!isAvailable && !isForce) {
            return;
        }

        // For non-force updates, respect user dismissal within the active session
        const sessionDismissedVer = sessionStorage.getItem('myclinic_dismissed_update_version');
        if (!isForce && sessionDismissedVer === latestVer) {
            return;
        }

        showUpdateModal({
            isForce: !!isForce,
            clientVersion: clientVer || appVersion,
            latestVersion: latestVer || appVersion,
            storeUrl: storeUrl || '#',
            title: title || (isForce
                ? t('updates.mandatory_update_title', 'Mandatory App Update')
                : t('updates.new_update_title', 'New Update Available')),
            message: message || (isForce
                ? t('updates.mandatory_update_msg', 'Please update the app immediately to continue using services and keep your medical data secure.')
                : t('updates.optional_update_msg', 'A newer app version with improvements and new features is available.')),
        });
    } catch (e) {
        // Silently skip on network glitch to ensure app continuity
        console.warn('[VersionChecker] App version verification skipped:', e);
    } finally {
        isChecking = false;
    }
}

/**
 * Render the update modal with live data.
 */
function showUpdateModal({ isForce, clientVersion, latestVersion, storeUrl, title, message }) {
    const modal = document.getElementById('app-update-modal');
    if (!modal) return;

    const titleEl = document.getElementById('app-update-modal-title');
    const msgEl = document.getElementById('app-update-modal-msg');
    const clientVerEl = document.getElementById('app-update-client-version');
    const latestVerEl = document.getElementById('app-update-latest-version');
    const storeBtn = document.getElementById('app-update-modal-store-btn');
    const dismissBtn = document.getElementById('app-update-modal-dismiss-btn');
    const forceBadge = document.getElementById('app-update-force-badge');
    const forceNotice = document.getElementById('app-update-force-notice');
    const icon = document.getElementById('app-update-icon');

    if (titleEl) titleEl.textContent = title;
    if (msgEl) msgEl.textContent = message;
    if (clientVerEl) clientVerEl.textContent = clientVersion;
    if (latestVerEl) latestVerEl.textContent = latestVersion;

    if (storeBtn) {
        storeBtn.href = storeUrl;
        if (!storeUrl || storeUrl === '#') {
            storeBtn.addEventListener('click', (e) => {
                e.preventDefault();
                (window.appAlert || window.alert)(t('updates.store_url_unavailable', 'App store link is currently unavailable. Please contact platform support.'));
            }, { once: true });
        }
    }

    if (isForce) {
        if (forceBadge) forceBadge.classList.remove('hidden');
        if (forceNotice) forceNotice.classList.remove('hidden');
        if (dismissBtn) dismissBtn.classList.add('hidden');
        if (icon) {
            icon.classList.remove('text-clinic-primary');
            icon.classList.add('text-rose-500');
        }
    } else {
        if (forceBadge) forceBadge.classList.add('hidden');
        if (forceNotice) forceNotice.classList.add('hidden');
        if (dismissBtn) {
            dismissBtn.classList.remove('hidden');
            dismissBtn.onclick = () => {
                sessionStorage.setItem('myclinic_dismissed_update_version', latestVersion);
                hideUpdateModal();
            };
        }
    }

    // Show modal
    modal.classList.remove('opacity-0', 'pointer-events-none');
    modal.classList.add('opacity-100', 'pointer-events-auto');
    modal.setAttribute('aria-hidden', 'false');

    const card = document.getElementById('app-update-modal-card');
    if (card) {
        card.classList.remove('scale-95');
        card.classList.add('scale-100');
    }
}

/**
 * Dismiss the update modal (only for non-force updates).
 */
export function hideUpdateModal() {
    const modal = document.getElementById('app-update-modal');
    if (!modal) return;

    modal.classList.remove('opacity-100', 'pointer-events-auto');
    modal.classList.add('opacity-0', 'pointer-events-none');
    modal.setAttribute('aria-hidden', 'true');

    const card = document.getElementById('app-update-modal-card');
    if (card) {
        card.classList.remove('scale-100');
        card.classList.add('scale-95');
    }
}

/**
 * Initialize version check on app launch.
 */
export function initVersionChecker() {
    // Run after a short delay so core critical render has occurred
    setTimeout(() => {
        checkAppVersion();
    }, 1200);
}
