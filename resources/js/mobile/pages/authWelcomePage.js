/**
 * 🔐 Auth Welcome Page Controller
 * Manages theme switching, simulator clock, and active doctor workspace context.
 */

import { initSimulatorClock } from '../services/simulatorClock.js';
import { initTheme, toggleThemeMode } from '../services/themeManager.js';

class AuthWelcomePage {
    constructor() {
        this.activeDoctorId = '1';
    }

    init() {
        // 1. Initialize Simulator Clock
        initSimulatorClock();

        // 2. Initialize Theme Management
        initTheme();
        this.setupThemeToggle();

        // 3. Sync Active Doctor from Storage if present
        const storedId = localStorage.getItem('active_doctor_id');
        if (storedId) {
            this.activeDoctorId = storedId;
        }
    }

    setupThemeToggle() {
        const themeBtn = document.getElementById('theme-toggle-btn');
        const themeIcon = document.getElementById('theme-icon');

        const updateIcon = () => {
            const isDark = document.documentElement.classList.contains('dark');
            if (themeIcon) {
                themeIcon.textContent = isDark ? 'light_mode' : 'dark_mode';
            }
        };

        updateIcon();

        if (themeBtn) {
            themeBtn.addEventListener('click', () => {
                toggleThemeMode();
                updateIcon();
            });
        }
    }
}

// 🚀 Boot Page Controller on DOM Ready
document.addEventListener('DOMContentLoaded', () => {
    const page = new AuthWelcomePage();
    page.init();
});
