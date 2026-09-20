/**
 * ==============================================================================
 * 🔐 authWelcomePage.js — Auth Gateway & Identity Welcome Screen Controller
 * ==============================================================================
 */

import {initTheme, toggleThemeMode} from '../services/themeManager.js';
import {initSimulatorClock} from '../services/simulatorClock.js';
import {getAuthToken, fetchClinicConfig, STORAGE_KEYS} from '../services/apiService.js';

export function initAuthWelcomePage() {
    // 1. Guard Check: If already authenticated, forward to home
    if (getAuthToken()) {
        window.location.href = '/mobile/home';
        return;
    }

    // 2. Initialize Simulator Phone Header Clock & Theme
    initSimulatorClock();
    initTheme();
    setupThemeToggleButton();

    // 3. Mark Onboarding as Seen (Since user reached Auth Gateway)
    localStorage.setItem('myclinic_has_seen_onboarding', 'true');
    try {
        document.cookie = 'myclinic_has_seen_onboarding=1; path=/; max-age=31536000';
    } catch (_) {
    }

    // 4. Dynamic Active Workspace Resolver
    syncActiveWorkspaceBranding();

    // 6. Terms & Privacy Policy Bottom Sheet Modal Handlers
    setupTermsModal();
}

/**
 * Synchronizes clinic branding if user switched workspaces in /mobile/workspaces.
 */
async function syncActiveWorkspaceBranding() {
    const savedClinicId = localStorage.getItem(STORAGE_KEYS.CLINIC_ID)
        || localStorage.getItem(STORAGE_KEYS.SELECTED_DOCTOR);

    const activeWorkspaceLabel = document.getElementById('active-workspace-name');
    const doctorBrandTitle = document.getElementById('auth-welcome-doctor-name');

    if (!savedClinicId) return;

    try {
        const res = await fetchClinicConfig({clinic_id: savedClinicId});
        const clinic = res?.clinic || res?.data?.clinic;
        if (clinic) {
            const displayName = clinic.name || `د. ${clinic.doctor_name}`;
            if (activeWorkspaceLabel) {
                activeWorkspaceLabel.textContent = `العيادة النشطة: ${displayName}`;
            }
            if (doctorBrandTitle && clinic.name) {
                doctorBrandTitle.textContent = clinic.name;
            }
        }
    } catch (e) {
        console.info('[authWelcomePage] Workspace sync fallback to default:', e.message);
    }
}

/**
 * Configures the dark/light mode toggle button in the header.
 */
function setupThemeToggleButton() {
    const toggleBtn = document.getElementById('theme-toggle-btn');
    const themeIcon = document.getElementById('theme-icon');
    if (!toggleBtn) return;

    const updateIcon = () => {
        const isDark = document.documentElement.classList.contains('dark');
        if (themeIcon) {
            themeIcon.textContent = isDark ? 'light_mode' : 'dark_mode';
        }
    };

    updateIcon();

    toggleBtn.addEventListener('click', () => {
        toggleThemeMode();
        updateIcon();
    });
}

/**
 * Binds events for terms and privacy bottom sheet modal.
 */
function setupTermsModal() {
    const termsModal = document.getElementById('terms-modal-container');
    const backdrop = document.getElementById('terms-modal-backdrop');
    const card = document.getElementById('terms-modal-card');
    const closeBtn = document.getElementById('close-terms-modal-btn');
    const expandBtn = document.getElementById('expand-terms-modal-btn');
    const expandIcon = document.getElementById('expand-terms-icon');

    const openTriggers = document.querySelectorAll('[data-open-terms-modal]');

    if (!termsModal || !card) return;

    let isExpanded = false;

    const openModal = (e) => {
        if (e) e.preventDefault();
        termsModal.classList.remove('hidden', 'pointer-events-none');
        requestAnimationFrame(() => {
            if (backdrop) backdrop.classList.remove('opacity-0');
            card.classList.remove('translate-y-full');
            card.classList.add('translate-y-0');
        });
    };

    const closeModal = () => {
        if (backdrop) backdrop.classList.add('opacity-0');
        card.classList.remove('translate-y-0');
        card.classList.add('translate-y-full');
        setTimeout(() => {
            termsModal.classList.add('hidden', 'pointer-events-none');
            setExpandState(false);
        }, 300);
    };

    const setExpandState = (expanded) => {
        isExpanded = expanded;
        if (isExpanded) {
            card.style.height = '94%';
            if (expandIcon) expandIcon.textContent = 'close_fullscreen';
        } else {
            card.style.height = '';
            if (expandIcon) expandIcon.textContent = 'open_in_full';
        }
    };

    openTriggers.forEach(btn => btn.addEventListener('click', openModal));
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (backdrop) backdrop.addEventListener('click', closeModal);
    if (expandBtn) expandBtn.addEventListener('click', () => setExpandState(!isExpanded));
}

// Bootstrap execution: supports direct page load and in-frame SPA navigation
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAuthWelcomePage);
} else {
    initAuthWelcomePage();
}

document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/auth-welcome')) {
        initAuthWelcomePage();
    }
});
