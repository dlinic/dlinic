/**
 * ==============================================================================
 * 🚀 gatewayPage.js — Choose Doctor & Workspace Gateway Screen Controller
 * ==============================================================================
 *
 * Controls interactive doctor selection, radio state styling, theme switching,
 * and routing to the selected doctor's clinic environment.
 */

import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { initSimulatorClock } from '../services/simulatorClock.js';
import { setClinicId } from '../services/apiService.js';

let selectedDoctorId = '1';

/**
 * Initializes the gateway interactions upon DOM readiness or SPA navigation.
 */
export function initGatewayPage() {
    // 1. Initialize Clock & Theme
    initSimulatorClock();
    initTheme();
    setupThemeToggleButton();

    // 2. Initialize Doctor Selection Logic
    initDoctorSelector();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initGatewayPage);
} else {
    initGatewayPage();
}

document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/choose-doctor')) {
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
 * Manages doctor card radio selection and UI highlights.
 */
function initDoctorSelector() {
    const cards = document.querySelectorAll('.gateway-doctor-card');
    const continueBtn = document.getElementById('gateway-continue-btn');

    cards.forEach(card => {
        const radio = card.querySelector('input[type="radio"]');
        const docId = card.getAttribute('data-doctor-id');

        card.addEventListener('click', () => {
            if (radio) radio.checked = true;
            selectDoctor(docId, card);
        });

        if (radio) {
            radio.addEventListener('change', () => {
                selectDoctor(docId, card);
            });
        }
    });

    /**
     * Updates visual active states and stores preference.
     * @param {string} docId
     * @param {HTMLElement} activeCard
     */
    function selectDoctor(docId, activeCard) {
        selectedDoctorId = docId;
        setClinicId(docId);

        cards.forEach(c => {
            c.classList.remove('border-2', 'border-clinic-primary', 'bg-clinic-primary-light/15', 'shadow-sm', 'shadow-clinic-primary/10');
            c.classList.add('border', 'border-clinic-border', 'shadow-2xs');
            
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

        const activeRadioIcon = activeCard.querySelector('.gateway-radio-icon span');
        const activeRadioWrapper = activeCard.querySelector('.gateway-radio-icon');
        if (activeRadioIcon) activeRadioIcon.textContent = 'radio_button_checked';
        if (activeRadioWrapper) {
            activeRadioWrapper.classList.remove('text-slate-300', 'dark:text-slate-600');
            activeRadioWrapper.classList.add('text-clinic-primary', 'scale-105');
        }

        // Update target URL with doctor parameter
        if (continueBtn) {
            continueBtn.setAttribute('href', `/mobile/home?clinic_id=${docId}`);
        }
    }
}

