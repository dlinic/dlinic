/**
 * ==============================================================================
 * 🚀 homePage.js — Patient Mobile Home Screen Orchestrator
 * ==============================================================================
 *
 * This script controls all dynamic interactions on the mobile patient home screen:
 * 1. Initializing UI components (real-time clock, theme toggle, sliding side drawer).
 * 2. Fetching clinic branding from API and applying custom CSS variables on the fly.
 * 3. Fetching patient health overview and upcoming appointment data to hydrate the DOM.
 */

// Import services for theme, branding, API consumer, side drawer, and simulator clock
import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { fetchClinicBranding, fetchPatientHomeData } from '../services/apiService.js';
import { initDrawer } from '../services/drawerManager.js';
import { initSimulatorClock } from '../services/simulatorClock.js';

/**
 * Local reactive state storing active screen data
 */
const state = {
    isLoading: true,              // Tracks network loading state
    clinic: null,                 // Holds clinic identity & contact info
    patient: null,                // Holds patient name & health overview
    upcomingAppointment: null,    // Holds next scheduled consultation details
};

/**
 * Main Page Entry: Runs automatically once the browser has parsed the HTML DOM
 */
export async function initHomePage() {
    // --------------------------------------------------------------------------
    // Step 1: Initialize Local UI Controls & Services
    // --------------------------------------------------------------------------
    
    // 1.1 Restore saved dark/light theme mode from localStorage
    initTheme();

    // 1.2 Attach click listener to the header's dark/light toggle button
    setupThemeToggleButton();

    // 1.3 Register global click delegation for the sliding side drawer
    initDrawer();

    // 1.4 Start real-time digital clock ticker for the mobile simulator status bar
    initSimulatorClock();

    // --------------------------------------------------------------------------
    // Step 2: Load Dynamic Branding (Theme Injection)
    // --------------------------------------------------------------------------
    
    // Fetch clinic colors from API and update CSS variables (:root)
    await loadClinicBranding();

    // --------------------------------------------------------------------------
    // Step 3: Load Patient Home Dashboard Feed
    // --------------------------------------------------------------------------
    
    // Fetch patient vitals and upcoming appointment to populate DOM elements
    await loadHomeData();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initHomePage);
} else {
    initHomePage();
}

document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/home')) {
        initHomePage();
    }
});

/**
 * Configures the dark/light mode toggle button in the header.
 *
 * Behavior:
 * - Syncs the icon with current document state ('light_mode' when in dark mode, 'dark_mode' when in light mode).
 * - On click, calls `toggleThemeMode()` to toggle root `.dark` class and update localStorage.
 *
 * @returns {void}
 */
function setupThemeToggleButton() {
    // Look up the button and icon elements in the header
    const toggleBtn = document.getElementById('theme-toggle-btn');
    const themeIcon = document.getElementById('theme-icon');

    // Guard clause: exit if toggle button is not on this page
    if (!toggleBtn) return;

    /**
     * Helper to update the icon glyph depending on current theme mode
     */
    const updateIcon = () => {
        const isDark = document.documentElement.classList.contains('dark');
        if (themeIcon) {
            // Show sun icon if currently dark (so clicking switches to light), else show moon icon
            themeIcon.textContent = isDark ? 'light_mode' : 'dark_mode';
        }
    };

    // Run once on load to ensure icon matches the current theme
    updateIcon();

    // Attach click event listener to toggle theme mode
    toggleBtn.addEventListener('click', () => {
        toggleThemeMode();
        updateIcon();
    });
}

/**
 * Fetches clinic branding configuration from the API and updates the header.
 *
 * Actions:
 * 1. Calls `fetchClinicBranding()` to retrieve primary/accent/border colors.
 * 2. `themeManager` automatically injects CSS Custom Properties into `:root`.
 * 3. Updates the `#clinic-name` text in the header and adds a `title` tooltip.
 *
 * @async
 * @returns {Promise<void>}
 */
async function loadClinicBranding() {
    try {
        // 1. Fetch clinic configuration (from API or smart mock fallback)
        const { config } = await fetchClinicBranding();
        const clinic = config.data?.clinic || config.clinic;

        if (clinic) {
            // 2. Save clinic object into local state
            state.clinic = clinic;
            
            // 3. Find clinic title element in header
            const clinicNameEl = document.getElementById('clinic-name');
            if (clinicNameEl && clinic.name) {
                // Populate text content
                clinicNameEl.textContent = clinic.name;
                // Add title attribute so full name is visible on hover/tap
                clinicNameEl.setAttribute('title', clinic.name);
            }

            const clinicSpecialtyEl = document.getElementById('clinic-specialty');
            if (clinicSpecialtyEl) {
                const specName = typeof clinic.specialty === 'object' ? clinic.specialty?.name : clinic.specialty;
                if (specName) {
                    clinicSpecialtyEl.textContent = specName;
                    clinicSpecialtyEl.setAttribute('title', specName);
                }
            }

            // 4. Update clinic avatar / logo in header
            const clinicAvatarImg = document.getElementById('clinic-header-avatar');
            if (clinicAvatarImg && clinic.logo_url) {
                clinicAvatarImg.src = clinic.logo_url;
                if (clinic.name) {
                    clinicAvatarImg.alt = clinic.name;
                }
            }

            // 5. Update clinic header link
            const clinicHeaderLink = document.getElementById('clinic-header-link');
            if (clinicHeaderLink && clinic.id) {
                clinicHeaderLink.href = `/mobile/doctor-profile?clinic_id=${clinic.id}`;
            }
        }
    } catch (e) {
        console.warn('[homePage] Could not load clinic branding:', e);
    }
}

/**
 * Fetches patient dashboard data and populates screen cards.
 *
 * Elements Hydrated:
 * - `#patient-greeting`: Patient personalized greeting (e.g. "أهلاً بك، محمد عبد الله 👋")
 * - `#patient-status-summary`: Medical health status summary box
 * - `#apt-type`: Appointment specialty/type title
 * - `#apt-doctor`: Doctor consultation modality info
 * - `#apt-time`: Formatted date and time string
 * - `#apt-branch`: Clinic branch location name
 *
 * @async
 * @returns {Promise<void>}
 */
async function loadHomeData() {
    try {
        state.isLoading = true;

        // 1. Fetch patient home feed from apiService (with automatic fallback to mock)
        const response = await fetchPatientHomeData();
        const homeData = response.data || response;

        // ----------------------------------------------------------------------
        // 2. Populate Patient Health Card
        // ----------------------------------------------------------------------
        if (homeData.patient) {
            state.patient = homeData.patient;

            const greetingEl = document.getElementById('patient-greeting');
            const statusEl = document.getElementById('patient-status-summary');

            // Set greeting text
            if (greetingEl) {
                greetingEl.textContent = `أهلاً بك، ${homeData.patient.name} 👋`;
            }

            // Set medical summary text
            if (statusEl && homeData.patient.health_status_summary) {
                statusEl.textContent = homeData.patient.health_status_summary;
            }

            // Hydrate vitals if present
            const vitalBp = document.getElementById('vital-bp');
            if (vitalBp && homeData.patient.bp) vitalBp.textContent = homeData.patient.bp;
            
            const vitalHr = document.getElementById('vital-hr');
            if (vitalHr && homeData.patient.hr) vitalHr.textContent = homeData.patient.hr;

            const vitalRx = document.getElementById('vital-rx');
            if (vitalRx && homeData.patient.rx) vitalRx.textContent = homeData.patient.rx;
        }

        // ----------------------------------------------------------------------
        // 3. Populate Upcoming Appointment Spotlight Card
        // ----------------------------------------------------------------------
        const apt = homeData.upcoming_appointment;
        if (apt) {
            state.upcomingAppointment = apt;

            const aptTypeEl = document.getElementById('apt-type');
            const aptDoctorEl = document.getElementById('apt-doctor');
            const aptTimeEl = document.getElementById('apt-time');
            const aptBranchEl = document.getElementById('apt-branch');

            // Hydrate appointment type
            if (aptTypeEl && apt.type) {
                aptTypeEl.textContent = apt.type;
            }

            // Hydrate doctor name / modality
            if (aptDoctorEl && apt.doctor) {
                aptDoctorEl.textContent = apt.doctor;
            }

            // Hydrate formatted date and time
            if (aptTimeEl) {
                const datePart = apt.date_formatted || apt.date || '';
                const timePart = apt.time || '';
                aptTimeEl.textContent = `${datePart} - ${timePart}`.trim().replace(/^-|-$/, '');
            }

            // Hydrate branch name
            if (aptBranchEl && apt.branch) {
                aptBranchEl.textContent = apt.branch;
            }
        }
    } catch (error) {
        console.error('[homePage] Failed to fetch home data:', error);
    } finally {
        state.isLoading = false;
    }
}
