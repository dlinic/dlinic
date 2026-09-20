/**
 * ==============================================================================
 * 🚀 bookingPage.js — Mobile Booking Screen Entrypoint
 * ==============================================================================
 */

import { initTheme } from '../services/themeManager.js';
import { initDrawer } from '../services/drawerManager.js';
import { initSimulatorClock } from '../services/simulatorClock.js';
import { initBookingManager } from '../services/bookingManager.js';

export function initBookingPage() {
    // 1. Initialize Simulator Phone Header Clock
    initSimulatorClock();

    // 2. Initialize Theme Toggle (Light / Dark)
    initTheme();

    // 3. Initialize Side Navigation Drawer
    initDrawer();

    // 4. Initialize Booking Wizard Engine
    initBookingManager();
}

// 🚀 Boot Page Controller on DOM Ready or immediate if already interactive
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initBookingPage);
} else {
    initBookingPage();
}

// 🚀 Re-initialize on In-Frame SPA Seamless Navigation
document.addEventListener('mobile:navigated', (e) => {
    const pathname = e.detail?.pathname || window.location.pathname;
    if (pathname.includes('/booking')) {
        initBookingPage();
    }
});

