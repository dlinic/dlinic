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
import { showToast } from './services/toastManager.js';
import { initTheme, toggleThemeMode, isDarkMode } from './services/themeManager.js';
import { initDrawer } from './services/drawerManager.js';
import { initSimulatorClock } from './services/simulatorClock.js';

// Expose showToast globally
window.showToast = showToast;
window.toggleThemeMode = toggleThemeMode;

// Automatically initialize core mobile systems on DOM Ready
function setupGlobalMobileBehaviors() {
    // 1. Initialize Theme (Dark/Light mode & custom branding)
    initTheme();

    // 2. Global Theme Toggle Button Handler
    const themeBtn = document.getElementById('theme-toggle-btn');
    const themeIcon = document.getElementById('theme-icon');

    const updateThemeIcon = () => {
        if (themeIcon) {
            themeIcon.textContent = isDarkMode() ? 'light_mode' : 'dark_mode';
        }
    };

    updateThemeIcon();

    document.addEventListener('click', (e) => {
        const toggleTrigger = e.target.closest('#theme-toggle-btn, [data-theme-toggle]');
        if (toggleTrigger) {
            toggleThemeMode();
            updateThemeIcon();
        }
    });

    // 3. Initialize Side Navigation Drawer
    initDrawer();

    // 4. Initialize Simulated Mobile Clock
    initSimulatorClock();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setupGlobalMobileBehaviors);
} else {
    setupGlobalMobileBehaviors();
}
