/**
 * ==============================================================================
 * 🏥 doctorProfilePage.js — Doctor Profile & Branches Screen Orchestrator
 * ==============================================================================
 */

import { initTheme } from '../services/themeManager.js';
import { initDrawer } from '../services/drawerManager.js';
import { initSimulatorClock } from '../services/simulatorClock.js';
import { initServiceModal } from '../services/serviceModalManager.js';
import { initBranchMapModal } from '../services/branchMapModalManager.js';

document.addEventListener('DOMContentLoaded', () => {
    // 1. Initialize Theme (Dark/Light Mode)
    initTheme();

    // 2. Initialize Side Navigation Drawer
    initDrawer();

    // 3. Initialize Simulator Clock
    initSimulatorClock();

    // 4. Initialize Specialized Services Bottom Sheet Modal
    initServiceModal();

    // 5. Initialize In-App Google Maps & GPS Route Modal
    initBranchMapModal();
});
