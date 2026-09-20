/**
 * ==============================================================================
 * 🏥 doctorProfilePage.js — Doctor Profile & Branches Screen Orchestrator
 * ==============================================================================
 */

import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { initDrawer } from '../services/drawerManager.js';
import { initSimulatorClock } from '../services/simulatorClock.js';
import { initServiceModal } from '../services/serviceModalManager.js';
import { initBranchMapModal } from '../services/branchMapModalManager.js';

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

export function initDoctorProfilePage() {
    // 1. Initialize Theme (Dark/Light Mode)
    initTheme();
    setupThemeToggleButton();

    // 2. Initialize Side Navigation Drawer
    initDrawer();

    // 3. Initialize Simulator Clock
    initSimulatorClock();

    // 4. Initialize Specialized Services Bottom Sheet Modal
    initServiceModal();

    // 5. Initialize In-App Google Maps & GPS Route Modal
    initBranchMapModal();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDoctorProfilePage);
} else {
    initDoctorProfilePage();
}

document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/doctor-profile')) {
        initDoctorProfilePage();
    }
});
