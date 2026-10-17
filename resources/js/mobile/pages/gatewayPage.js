/**
 * ==============================================================================
 * 🚀 gatewayPage.js — Choose Doctor & Workspace Gateway Screen Controller
 * ==============================================================================
 *
 * Controls dynamic workspace fetching via workspaceService.getMyClinics(),
 * multi-state rendering (loading, unauthenticated, empty, error),
 * active clinic selection, and seamless context switching via switchClinic().
 */

import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { initSimulatorClock } from '../services/simulatorClock.js';
import {
    workspaceService,
    isAuthenticated,
    getAuthUser,
    getClinicId,
    setClinicId
} from '../services/apiService.js';
import { showToast } from '../services/toastManager.js';
import { t } from '../services/i18n.js';

let selectedClinicId = null;
let clinicsData = [];

/**
 * Initializes the gateway page on DOM readiness or client navigation.
 */
export function initGatewayPage() {
    initSimulatorClock();
    initTheme();
    setupThemeToggleButton();
    loadWorkspaceClinics();
    setupContinueButton();
    setupRetryButton();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initGatewayPage);
} else {
    initGatewayPage();
}

document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/choose-doctor') || window.location.pathname.includes('/workspaces')) {
        initGatewayPage();
    }
});

/**
 * Sets up theme toggle button in the header.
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
 * Loads patient workspaces dynamically or shows unauthenticated protection.
 */
async function loadWorkspaceClinics() {
    const skeleton = document.getElementById('gateway-loading-skeleton');
    const unauthState = document.getElementById('gateway-unauth-state');
    const emptyState = document.getElementById('gateway-empty-state');
    const errorState = document.getElementById('gateway-error-state');
    const doctorsList = document.getElementById('gateway-doctors-list');
    const continueBtn = document.getElementById('gateway-continue-btn');

    // Hide all dynamic states initially
    if (unauthState) unauthState.classList.add('hidden');
    if (emptyState) emptyState.classList.add('hidden');
    if (errorState) errorState.classList.add('hidden');
    if (doctorsList) doctorsList.classList.add('hidden');

    // 1. Guard against unauthenticated visitors: zero doctor data leakage
    if (!isAuthenticated()) {
        if (skeleton) skeleton.classList.add('hidden');
        if (unauthState) unauthState.classList.remove('hidden');
        if (continueBtn) {
            continueBtn.setAttribute('href', '/mobile/login');
            const textSpan = document.getElementById('gateway-continue-text') || continueBtn.querySelector('span:first-child');
            if (textSpan) textSpan.textContent = t('workspaces.login_to_continue', 'تسجيل الدخول للمتابعة');
            const iconSpan = document.getElementById('gateway-continue-icon') || continueBtn.querySelector('.material-symbols-outlined');
            if (iconSpan) {
                iconSpan.textContent = 'login';
                iconSpan.className = 'material-symbols-outlined text-[18px] transition-transform';
            }
            const captionEl = document.getElementById('gateway-continue-caption');
            if (captionEl) captionEl.textContent = t('workspaces.login_required_caption', 'يرجى تسجيل الدخول لعرض أطبائك وعياداتك');
        }
        return;
    }

    // 2. Show loading skeleton for authenticated patient
    if (skeleton) skeleton.classList.remove('hidden');

    try {
        const clinics = await workspaceService.getMyClinics();
        clinicsData = Array.isArray(clinics) ? clinics : [];

        if (skeleton) skeleton.classList.add('hidden');

        // Update welcome banner with authentic patient details
        updateWelcomeBanner(clinicsData.length);

        if (clinicsData.length === 0) {
            if (emptyState) emptyState.classList.remove('hidden');
            if (continueBtn) {
                continueBtn.setAttribute('href', '/mobile/scan-qr');
                const textSpan = document.getElementById('gateway-continue-text') || continueBtn.querySelector('span:first-child');
                if (textSpan) textSpan.textContent = t('workspaces.scan_new_clinic', 'مسح كود عيادة جديدة');
                const iconSpan = document.getElementById('gateway-continue-icon') || continueBtn.querySelector('.material-symbols-outlined');
                if (iconSpan) {
                    iconSpan.textContent = 'qr_code_scanner';
                    iconSpan.className = 'material-symbols-outlined text-[18px] transition-transform';
                }
                const captionEl = document.getElementById('gateway-continue-caption');
                if (captionEl) captionEl.textContent = t('workspaces.scan_qr_to_add', 'امسح رمز QR الخاص بالعيادة لإضافتها');
            }
            return;
        }

        // Render dynamic clinics list
        renderClinicsList(clinicsData);
        if (doctorsList) doctorsList.classList.remove('hidden');

    } catch (err) {
        if (skeleton) skeleton.classList.add('hidden');
        if (errorState) {
            errorState.classList.remove('hidden');
            const msgEl = document.getElementById('gateway-error-message');
            if (msgEl) {
                msgEl.textContent = err.message || t('workspaces.error_load', 'تعذر تحميل قائمة العيادات حالياً.');
            }
        }
        showToast({
            message: err.message || t('workspaces.error_load_retry', 'فشل تحميل العيادات، يرجى إعادة المحاولة'),
            type: 'error'
        });
    }
}

/**
 * Updates welcome banner user greeting and clinics count.
 * @param {number} count
 */
function updateWelcomeBanner(count) {
    const bannerWrapper = document.getElementById('gateway-welcome-banner-wrapper');
    if (!bannerWrapper) return;

    const user = getAuthUser();
    const userName = user?.name ? user.name.split(' ')[0] : t('workspace.patient_default', t('workspaces.patient', 'المريض'));
    const isEn = (window.__locale || document.documentElement.lang) === 'en';
    const descText = isEn
        ? t('workspaces.banner_desc', 'Choose the doctor you want to follow up with, or scan a QR code to add a new doctor.')
        : t('workspaces.banner_desc', 'اختر الطبيب الذي ترغب في متابعة رعايتك الطبية معه الآن، أو قم بمسح كود الـ QR لإضافة طبيب جديد لحسابك.');

    bannerWrapper.innerHTML = `
        <div class="bg-gradient-to-l from-clinic-primary-light/70 via-clinic-card to-clinic-card p-3.5 rounded-2xl border border-clinic-primary/20 space-y-1.5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-black text-clinic-text flex items-center gap-1">
                    <span>${escapeHtml(t('workspaces.welcome_user', `أهلاً بك يا ${userName}`, {name: userName}))}</span>
                    <span>👋</span>
                </span>
                <span class="text-[10px] font-black px-2.5 py-0.5 rounded-full bg-clinic-primary text-white shadow-2xs">
                    ${escapeHtml(t('workspaces.registered_count', `${count} أطباء مسجلين`, {count}))}
                </span>
            </div>
            <p class="text-[11px] text-clinic-muted font-medium leading-relaxed">
                ${escapeHtml(descText)}
            </p>
        </div>
    `;
}

/**
 * Renders clinics as interactive selectable cards.
 * @param {Array} clinics
 */
function renderClinicsList(clinics) {
    const container = document.getElementById('gateway-doctors-list');
    if (!container) return;

    container.innerHTML = '';

    const currentContextId = String(getClinicId() || '');
    const currentJoined = clinics.find(c => String(c.clinic_id) === currentContextId);
    const defaultClinic = currentJoined || clinics.find(c => c.is_current) || clinics[0];

    selectedClinicId = defaultClinic ? String(defaultClinic.clinic_id) : null;

    clinics.forEach(clinic => {
        const id = String(clinic.clinic_id);
        const isSelected = (id === selectedClinicId);
        // Dynamic DB data preserved untouched
        const docName = clinic.doctor_name || clinic.clinic_name || t('workspaces.specialist_doctor', 'طبيب متخصص');
        const specialty = clinic.specialty || t('workspaces.specialized_clinic', 'عيادة تخصصية');
        const fileNumber = clinic.file_number || '';
        const branches = formatBranches(clinic.branches);
        const image = clinic.logo_url;

        const card = document.createElement('label');
        card.setAttribute('data-clinic-id', id);
        card.setAttribute('data-doctor-id', id);
        card.className = `gateway-doctor-card block bg-clinic-card rounded-2xl p-3.5 ${
            isSelected
                ? 'border-2 border-clinic-primary bg-clinic-primary-light/15 shadow-sm shadow-clinic-primary/10'
                : 'border border-clinic-border shadow-2xs hover:bg-clinic-bg-subtle/80 hover:border-clinic-primary/30'
        } cursor-pointer transition-all duration-200`;

        card.innerHTML = `
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <div class="relative shrink-0">
                        <div class="w-12 h-12 rounded-full overflow-hidden border-2 ${
                            isSelected ? 'border-clinic-primary shadow-xs' : 'border-clinic-border'
                        } bg-clinic-bg">
                            ${
                                image
                                    ? `<img src="${escapeHtml(image)}" alt="${escapeHtml(docName)}" class="w-full h-full object-cover rounded-full" />`
                                    : `<div class="w-full h-full bg-clinic-primary-light text-clinic-primary flex items-center justify-center font-bold">
                                         <span class="material-symbols-outlined text-[22px]" aria-hidden="true">stethoscope</span>
                                       </div>`
                            }
                        </div>
                        <span class="absolute bottom-0 right-0 w-3.5 h-3.5 rounded-full bg-clinic-success border-2 border-clinic-card" title="${escapeHtml(t('common.available_now', 'متاح الآن'))}"></span>
                    </div>

                    <div class="text-start min-w-0 flex-1 space-y-0.5">
                        <div class="flex items-center gap-1.5">
                            <h3 class="text-xs ${isSelected ? 'font-black text-clinic-text' : 'font-bold text-clinic-text'} truncate">${escapeHtml(docName)}</h3>
                            <span class="material-symbols-outlined text-[15px] text-clinic-primary fill shrink-0" aria-hidden="true">verified</span>
                        </div>
                        <p class="text-[10px] ${isSelected ? 'text-clinic-primary font-bold' : 'text-clinic-muted font-medium'} truncate">
                            ${escapeHtml(specialty)}
                        </p>
                        <div class="flex items-center gap-1.5 text-[9px] pt-0.5 flex-wrap">
                            ${
                                fileNumber
                                    ? `<span class="px-1.5 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-muted font-mono font-bold border border-clinic-border/60">#${escapeHtml(fileNumber)}</span>`
                                    : ''
                            }
                            ${
                                branches
                                    ? `<span class="px-1.5 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-text font-bold border border-clinic-border/60 truncate">${escapeHtml(branches)}</span>`
                                    : ''
                            }
                        </div>
                    </div>
                </div>

                <div class="shrink-0 flex items-center justify-center">
                    <input type="radio"
                           name="gateway_doctor"
                           value="${escapeHtml(id)}"
                           ${isSelected ? 'checked' : ''}
                           class="sr-only gateway-radio-input">
                    <div class="gateway-radio-icon w-6 h-6 rounded-full flex items-center justify-center transition-all ${
                        isSelected ? 'text-clinic-primary scale-105' : 'text-slate-300 dark:text-slate-600 hover:text-clinic-primary/60'
                    }">
                        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">
                            ${isSelected ? 'radio_button_checked' : 'radio_button_unchecked'}
                        </span>
                    </div>
                </div>
            </div>
        `;

        card.addEventListener('click', () => {
            selectDoctor(id, card);
        });

        container.appendChild(card);
    });

    updateContinueButtonState();
}

/**
 * Handles selecting a doctor card and updating visual styles.
 * @param {string} id
 * @param {HTMLElement} activeCard
 */
function selectDoctor(id, activeCard) {
    selectedClinicId = id;

    const cards = document.querySelectorAll('.gateway-doctor-card');
    cards.forEach(c => {
        c.classList.remove('border-2', 'border-clinic-primary', 'bg-clinic-primary-light/15', 'shadow-sm', 'shadow-clinic-primary/10');
        c.classList.add('border', 'border-clinic-border', 'shadow-2xs');

        const title = c.querySelector('h3');
        if (title) {
            title.classList.remove('font-black');
            title.classList.add('font-bold');
        }

        const subtitle = c.querySelector('p');
        if (subtitle) {
            subtitle.classList.remove('text-clinic-primary', 'font-bold');
            subtitle.classList.add('text-clinic-muted', 'font-medium');
        }

        const avatarWrapper = c.querySelector('.w-12.h-12');
        if (avatarWrapper) {
            avatarWrapper.classList.remove('border-clinic-primary', 'shadow-xs');
            avatarWrapper.classList.add('border-clinic-border');
        }

        const radio = c.querySelector('input[type="radio"]');
        if (radio) radio.checked = false;

        const radioIcon = c.querySelector('.gateway-radio-icon span');
        const radioWrapper = c.querySelector('.gateway-radio-icon');
        if (radioIcon) radioIcon.textContent = 'radio_button_unchecked';
        if (radioWrapper) {
            radioWrapper.classList.remove('text-clinic-primary', 'scale-105');
            radioWrapper.classList.add('text-slate-300', 'dark:text-slate-600');
        }
    });

    activeCard.classList.remove('border', 'border-clinic-border', 'shadow-2xs');
    activeCard.classList.add('border-2', 'border-clinic-primary', 'bg-clinic-primary-light/15', 'shadow-sm', 'shadow-clinic-primary/10');

    const activeTitle = activeCard.querySelector('h3');
    if (activeTitle) {
        activeTitle.classList.remove('font-bold');
        activeTitle.classList.add('font-black');
    }

    const activeSubtitle = activeCard.querySelector('p');
    if (activeSubtitle) {
        activeSubtitle.classList.remove('text-clinic-muted', 'font-medium');
        activeSubtitle.classList.add('text-clinic-primary', 'font-bold');
    }

    const activeAvatar = activeCard.querySelector('.w-12.h-12');
    if (activeAvatar) {
        activeAvatar.classList.remove('border-clinic-border');
        activeAvatar.classList.add('border-clinic-primary', 'shadow-xs');
    }

    const activeRadio = activeCard.querySelector('input[type="radio"]');
    if (activeRadio) activeRadio.checked = true;

    const activeRadioIcon = activeCard.querySelector('.gateway-radio-icon span');
    const activeRadioWrapper = activeCard.querySelector('.gateway-radio-icon');
    if (activeRadioIcon) activeRadioIcon.textContent = 'radio_button_checked';
    if (activeRadioWrapper) {
        activeRadioWrapper.classList.remove('text-slate-300', 'dark:text-slate-600');
        activeRadioWrapper.classList.add('text-clinic-primary', 'scale-105');
    }

    updateContinueButtonState();
}

/**
 * Updates continue button href and visual state.
 */
function updateContinueButtonState() {
    const continueBtn = document.getElementById('gateway-continue-btn');
    if (!continueBtn) return;

    if (selectedClinicId) {
        continueBtn.setAttribute('href', `/mobile/home?clinic_id=${selectedClinicId}`);
        const textSpan = document.getElementById('gateway-continue-text') || continueBtn.querySelector('span:first-child');
        if (textSpan) textSpan.textContent = t('workspaces.btn_enter_clinic', 'دخول للعيادة');
        const iconSpan = document.getElementById('gateway-continue-icon') || continueBtn.querySelector('.material-symbols-outlined');
        if (iconSpan) {
            iconSpan.textContent = 'arrow_back';
            iconSpan.className = 'material-symbols-outlined text-[18px] rtl:rotate-0 ltr:rotate-180 transition-transform';
        }
        const captionEl = document.getElementById('gateway-continue-caption');
        if (captionEl) captionEl.textContent = t('workspaces.switch_anytime', 'يمكنك التبديل بين العيادات في أي وقت');
    }
}

/**
 * Sets up continue button click event to trigger switchClinic() before navigation.
 */
function setupContinueButton() {
    const continueBtn = document.getElementById('gateway-continue-btn');
    if (!continueBtn) return;

    continueBtn.addEventListener('click', async (e) => {
        if (!isAuthenticated()) {
            return; // Let native link navigate to login
        }

        // If user has 0 clinics or is directed to scan QR, let native navigation handle it
        if (clinicsData.length === 0 || continueBtn.getAttribute('href') === '/mobile/scan-qr') {
            return;
        }

        if (!selectedClinicId) {
            e.preventDefault();
            showToast({
                message: t('workspaces.select_doctor_first', 'يرجى اختيار العيادة أو الطبيب أولاً'),
                type: 'warning'
            });
            return;
        }

        e.preventDefault();

        // Loading state on button
        const originalContent = continueBtn.innerHTML;
        continueBtn.setAttribute('aria-busy', 'true');
        continueBtn.innerHTML = `
            <span class="inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
            <span>${escapeHtml(t('workspaces.switching_clinic', 'جاري التبديل للعيادة...'))}</span>
        `;

        try {
            const res = await workspaceService.switchClinic(selectedClinicId);
            if (res && res.success) {
                showToast({
                    message: t('workspaces.switch_success', 'تم التبديل إلى العيادة بنجاح 👨‍⚕️'),
                    type: 'success'
                });
                setTimeout(() => {
                    window.location.href = `/mobile/home?clinic_id=${selectedClinicId}`;
                }, 400);
            } else {
                throw new Error(res?.message || t('workspaces.switch_failed', 'تعذر التبديل إلى العيادة المختارة.'));
            }
        } catch (err) {
            continueBtn.removeAttribute('aria-busy');
            continueBtn.innerHTML = originalContent;
            showToast({
                message: err.message || t('common.general_error', 'حدث خطأ أثناء التبديل، يرجى المحاولة مرة أخرى.'),
                type: 'error'
            });
        }
    });
}

/**
 * Sets up retry button on error state.
 */
function setupRetryButton() {
    const retryBtn = document.getElementById('gateway-retry-btn');
    if (retryBtn) {
        retryBtn.addEventListener('click', () => {
            loadWorkspaceClinics();
        });
    }
}

/**
 * Formats branches array into readable string.
 * @param {Array|string} branches
 * @returns {string}
 */
function formatBranches(branches) {
    if (!branches) return t('workspaces.main_branch', 'الفرع الرئيسي');
    if (Array.isArray(branches)) {
        if (branches.length === 0) return t('workspaces.main_branch', 'الفرع الرئيسي');
        return branches.map(b => b.name || b).join(' • ');
    }
    return String(branches);
}

/**
 * Escapes HTML characters to prevent XSS.
 * @param {string} str
 * @returns {string}
 */
function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

