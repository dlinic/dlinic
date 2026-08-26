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

let selectedDoctorId = '1';

/**
 * Initializes the gateway interactions upon DOM readiness.
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Initialize Clock & Theme
    initSimulatorClock();
    initTheme();
    setupThemeToggleButton();

    // 2. Initialize Doctor Selection Logic
    initDoctorSelector();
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
        localStorage.setItem('myclinic_selected_doctor_id', docId);

        cards.forEach(c => {
            c.classList.remove('border-2', 'border-clinic-primary', 'shadow-xs');
            c.classList.add('border', 'border-clinic-border', 'shadow-2xs', 'opacity-90');
        });

        activeCard.classList.remove('border', 'border-clinic-border', 'shadow-2xs', 'opacity-90');
        activeCard.classList.add('border-2', 'border-clinic-primary', 'shadow-xs');

        // Update target URL with doctor parameter
        if (continueBtn) {
            continueBtn.setAttribute('href', `/mobile/home?doctor_id=${docId}`);
        }
    }
}
