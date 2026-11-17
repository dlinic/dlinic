/**
 * ==============================================================================
 * 🔐 authWelcomePage.js — Auth Gateway & Identity Welcome Screen Controller
 * ==============================================================================
 */

import {initTheme, toggleThemeMode} from '../services/themeManager.js';
import {initSimulatorClock} from '../services/simulatorClock.js';
import {getAuthToken, getAuthGuard, fetchClinicConfig, STORAGE_KEYS, isPositiveInteger} from '../services/apiService.js';
import {t} from '../services/i18n.js';

export function initAuthWelcomePage() {
    // 1. Guard Check: If already authenticated, forward to appropriate screen
    if (getAuthToken()) {
        const guard = (typeof getAuthGuard === 'function' ? getAuthGuard() : null) || localStorage.getItem('myclinic_auth_guard');
        if (guard === 'staff') {
            window.location.href = '/mobile/doctor-admin/dashboard';
        } else {
            window.location.href = '/mobile/active-doctor';
        }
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
    const rootEl = document.getElementById('auth-welcome-page-root');
    const urlParams = new URLSearchParams(window.location.search);
    const rawId = urlParams.get('clinic_id')
        || (rootEl ? rootEl.dataset.clinicId : null);

    const activeWorkspaceBadge = document.getElementById('active-workspace-badge');
    const doctorBrandTitle = document.getElementById('auth-welcome-doctor-name');
    const doctorBrandDesc = document.getElementById('auth-welcome-doctor-desc');
    const statusContainer = document.getElementById('auth-welcome-status-container');

    if (!rawId) {
        return;
    }

    if (!isPositiveInteger(rawId)) {
        if (statusContainer) {
            statusContainer.innerHTML = `
                <div class="p-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-semibold flex items-center justify-between gap-2">
                    <span class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-rose-600">error</span>
                        <span>${t('auth_welcome.invalid_clinic_id', 'معرف العيادة غير صحيح.')}</span>
                    </span>
                    <a href="/mobile/workspaces" class="text-xs font-bold underline hover:opacity-80">${t('workspaces.title', 'اختيار عيادة')}</a>
                </div>
            `;
            statusContainer.classList.remove('hidden');
        }
        return;
    }

    try {
        if (statusContainer) {
            statusContainer.innerHTML = `
                <div class="p-2 rounded-xl bg-clinic-primary-light text-clinic-primary text-xs font-semibold flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-[15px] animate-spin">progress_activity</span>
                    <span>${t('common.loading', 'جاري تحميل بيانات العيادة...')}</span>
                </div>
            `;
            statusContainer.classList.remove('hidden');
        }

        const res = await fetchClinicConfig({clinic_id: rawId});
        const clinic = res?.clinic || res?.data?.clinic;

        if (statusContainer) {
            statusContainer.classList.add('hidden');
            statusContainer.innerHTML = '';
        }

        if (clinic) {
            const drPrefix = t('common.dr_prefix', 'د.');
            const displayName = clinic.name || (clinic.doctor_name ? `${drPrefix} ${clinic.doctor_name}` : null);
            if (doctorBrandTitle && displayName) {
                doctorBrandTitle.textContent = displayName;
            }
            if (doctorBrandDesc && clinic.description) {
                doctorBrandDesc.textContent = clinic.description;
            }
            if (activeWorkspaceBadge) {
                activeWorkspaceBadge.textContent = t('workspaces.active_workspace', 'العيادة النشطة المعتمدة');
            }
        }
    } catch (e) {
        if (statusContainer) {
            const isNotFound = e.response?.status === 404;
            const isInvalid = e.response?.status === 422;
            const msg = isNotFound ? t('auth_welcome.clinic_not_found', 'العيادة المحددة غير موجودة أو غير نشطة.') : (isInvalid ? t('auth_welcome.invalid_clinic_id', 'معرف العيادة غير صالح.') : t('common.error', 'تعذر تحميل بيانات العيادة.'));

            statusContainer.innerHTML = `
                <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200 text-xs font-semibold flex items-center justify-between gap-2">
                    <span class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-amber-600">warning</span>
                        <span>${msg}</span>
                    </span>
                    <a href="/mobile/workspaces" class="text-xs font-bold underline hover:opacity-80">${t('workspaces.title', 'اختيار عيادة')}</a>
                </div>
            `;
            statusContainer.classList.remove('hidden');
        }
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
    const dragArea = document.getElementById('terms-modal-drag-area');
    const dragHint = document.getElementById('terms-modal-drag-hint');

    if (!termsModal || !card) return;

    let isExpanded = false;

    const setExpandState = (expanded) => {
        isExpanded = expanded;
        if (isExpanded) {
            card.style.height = '94%';
            if (expandIcon) expandIcon.textContent = 'close_fullscreen';
            if (dragHint) dragHint.textContent = t('register.terms_drag_down', 'اسحب للأسفل للتصغير ⬇️');
        } else {
            card.style.height = '65%';
            if (expandIcon) expandIcon.textContent = 'open_in_full';
            if (dragHint) dragHint.textContent = t('register.terms_drag_up', 'اسحب للأعلى لتوسيع القراءة ⬆️');
        }
    };

    const openModal = (e) => {
        if (e) e.preventDefault();
        setExpandState(false);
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

    // 🔹 Touch drag gesture logic for expanding / collapsing / closing bottom sheet
    if (dragArea) {
        let startY = 0;
        let currentY = 0;

        dragArea.addEventListener('click', () => {
            setExpandState(!isExpanded);
        });

        dragArea.addEventListener('touchstart', (e) => {
            startY = e.touches[0].clientY;
            currentY = startY;
        }, { passive: true });

        dragArea.addEventListener('touchmove', (e) => {
            currentY = e.touches[0].clientY;
        }, { passive: true });

        dragArea.addEventListener('touchend', () => {
            const deltaY = currentY - startY;
            // Swiped UP significantly -> Expand modal
            if (deltaY < -25 && !isExpanded) {
                setExpandState(true);
            }
            // Swiped DOWN significantly
            else if (deltaY > 40) {
                if (isExpanded) {
                    setExpandState(false);
                } else {
                    closeModal();
                }
            }
        });
    }

    openTriggers.forEach(btn => btn.addEventListener('click', openModal));
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    const acceptBtn = document.getElementById('accept-terms-btn');
    if (acceptBtn) acceptBtn.addEventListener('click', closeModal);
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
