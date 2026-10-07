/**
 * ==============================================================================
 * 👨‍⚕️ activeDoctorPage.js — Active Doctor & Clinic Showcase Controller
 * ==============================================================================
 *
 * Controls dynamic fetch of the patient's currently active clinic workspace
 * via workspaceService.getCurrentClinic(), provides unauthenticated guards,
 * and updates live medical file details and doctor profile.
 */

import { initSimulatorClock } from '../services/simulatorClock.js';
import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import {
    workspaceService,
    isAuthenticated,
    getAuthUser,
    getClinicId,
    setClinicId
} from '../services/apiService.js';
import { showToast } from '../services/toastManager.js';
import { t } from '../services/i18n.js';

/**
 * Initializes active doctor page.
 */
export function initActiveDoctorPage() {
    initSimulatorClock();
    initTheme();
    setupThemeToggleButton();
    loadActiveDoctorData();
    setupRetryButton();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initActiveDoctorPage);
} else {
    initActiveDoctorPage();
}

document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/active-doctor')) {
        initActiveDoctorPage();
    }
});

/**
 * Sets up theme toggle in the header.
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
 * Fetches and displays the active clinic data for the authenticated patient.
 */
async function loadActiveDoctorData() {
    const skeleton = document.getElementById('active-doctor-skeleton');
    const unauthState = document.getElementById('active-doctor-unauth');
    const errorState = document.getElementById('active-doctor-error');
    const content = document.getElementById('active-doctor-content');
    const enterBtn = document.getElementById('active-enter-clinic-btn');

    // Reset visibility
    if (unauthState) unauthState.classList.add('hidden');
    if (errorState) errorState.classList.add('hidden');
    if (content) content.classList.add('hidden');

    // 1. Immediate redirect for unauthenticated visitor (No content leakage)
    if (!isAuthenticated()) {
        if (skeleton) skeleton.classList.add('hidden');
        if (unauthState) unauthState.classList.remove('hidden');
        window.location.replace('/mobile/login');
        return;
    }

    // 2. Authenticated Patient: Show Loading Skeleton
    if (skeleton) skeleton.classList.remove('hidden');

    try {
        const res = await workspaceService.getCurrentClinic();
        const data = res?.data || res;
        const clinic = data?.clinic;
        const patient = data?.patient;

        if (!clinic || !clinic.id) {
            throw new Error(t('active_doctor.no_active_clinic', 'لم يتم العثور على عيادة نشطة بحسابك.'));
        }

        // Keep context in sync
        setClinicId(clinic.id);

        // Update DOM elements with live backend data
        const greetingEl = document.getElementById('active-patient-greeting');
        const user = getAuthUser();
        const patientName = patient?.name || user?.name;
        if (greetingEl && patientName) {
            const firstName = patientName.split(' ')[0];
            greetingEl.textContent = t('active_doctor.welcome_patient', `أهلاً بك يا ${firstName}`, {name: firstName});
        }

        const nameEl = document.getElementById('active-doctor-name');
        if (nameEl) {
            nameEl.textContent = clinic.doctor_name || clinic.name || t('workspaces.specialist_doctor', 'طبيب متخصص');
        }

        const specialtyEl = document.getElementById('active-doctor-specialty');
        if (specialtyEl) {
            specialtyEl.textContent = clinic.specialty || t('active_doctor.default_specialty', 'استشاري أمراض الباطنة والقلب');
        }

        const branchEl = document.getElementById('active-doctor-branch');
        if (branchEl) {
            branchEl.textContent = formatBranches(clinic.branches);
        }

        const fileEl = document.getElementById('active-doctor-file-number');
        if (fileEl && patient?.file_number) {
            fileEl.textContent = `${t('active_doctor.file_prefix', 'ملف')}: #${patient.file_number}`;
        }

        const imgEl = document.getElementById('active-doctor-image');
        const iconPlaceholder = document.getElementById('active-doctor-icon-placeholder');
        if (imgEl && clinic.logo_url) {
            imgEl.src = clinic.logo_url;
            imgEl.alt = clinic.doctor_name || clinic.name;
            imgEl.classList.remove('hidden');
            if (iconPlaceholder) iconPlaceholder.classList.add('hidden');
        }

        if (enterBtn) {
            enterBtn.setAttribute('href', `/mobile/home?clinic_id=${clinic.id}`);
            const span = enterBtn.querySelector('span:first-child');
            if (span) span.textContent = t('active_doctor.btn_enter_clinic', 'دخول للعيادة');
        }

        if (skeleton) skeleton.classList.add('hidden');
        if (content) content.classList.remove('hidden');

    } catch (err) {
        if (skeleton) skeleton.classList.add('hidden');

        const status = err.status || err.response?.status;
        if (status === 401) {
            // Token expired or invalid -> redirect to login immediately
            window.location.replace('/mobile/login');
            return;
        }

        let friendlyMessage = t('active_doctor.error_load', 'تعذر تحميل بيانات العيادة الحالية.');
        if (status === 403) {
            friendlyMessage = t('active_doctor.error_unauthorized', 'غير مصرح بهذا الحساب بالوصول لبيانات هذه العيادة.');
        } else if (status === 404) {
            friendlyMessage = t('active_doctor.error_not_found', 'لم يتم العثور على العيادة المطلوبة أو أنها غير نشطة حالياً.');
        } else if (status === 422) {
            friendlyMessage = err.message || t('active_doctor.error_invalid_clinic', 'معرف العيادة غير صالح.');
        } else if (err.message) {
            friendlyMessage = err.message;
        }

        if (errorState) {
            errorState.classList.remove('hidden');
            const msgEl = document.getElementById('active-doctor-error-message');
            if (msgEl) {
                msgEl.textContent = friendlyMessage;
            }
        }

        showToast({
            message: friendlyMessage,
            type: 'error'
        });
    }
}

/**
 * Sets up retry button on error state.
 */
function setupRetryButton() {
    const retryBtn = document.getElementById('active-retry-btn');
    if (retryBtn) {
        retryBtn.addEventListener('click', () => {
            loadActiveDoctorData();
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
