/**
 * ==============================================================================
 * 🚀 bookingPage.js — Mobile Booking Screen Entrypoint
 * ==============================================================================
 */

import { initTheme } from '../services/themeManager.js';
import { initDrawer } from '../services/drawerManager.js';
import { initSimulatorClock } from '../services/simulatorClock.js';
import { initBookingManager } from '../services/bookingManager.js';

document.addEventListener('DOMContentLoaded', () => {
    // 1. Initialize Simulator Phone Header Clock
    initSimulatorClock();

    // 2. Initialize Theme Toggle (Light / Dark)
    initTheme();

    // 3. Initialize Side Navigation Drawer
    initDrawer();

    // 4. Initialize Booking Wizard Engine
    initBookingManager();
});
