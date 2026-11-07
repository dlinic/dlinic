/**
 * ==============================================================================
 * ⏰ simulatorClock.js — Mobile Device Frame Real-Time Clock Service
 * ==============================================================================
 *
 * This service powers the digital clock displayed in the mobile simulator frame's
 * status bar (dynamic island area at the top of the desktop preview).
 * It reads the user's local operating system time and updates the UI every second.
 */

/**
 * Initializes and starts the real-time clock ticker.
 * 
 * Step-by-step logic:
 * 1. Looks up the `#sim-clock` DOM element in the status bar.
 * 2. If not found (e.g. on actual mobile screens where the simulator frame is hidden), it exits cleanly.
 * 3. Defines `updateTime()` to format current hours and minutes into `HH:MM` (with leading zeros).
 * 4. Executes `updateTime()` immediately to prevent any initial lag/empty clock.
 * 5. Schedules `setInterval` to repeat the update every 1000 milliseconds (1 second).
 *
 * @returns {void}
 */
let clockInterval = null;

export function initSimulatorClock() {
    const clockEl = document.getElementById('sim-clock');

    if (!clockEl) {
        if (clockInterval) {
            clearInterval(clockInterval);
            clockInterval = null;
        }
        return;
    }

    function updateTime() {
        const el = document.getElementById('sim-clock');
        if (!el) {
            if (clockInterval) {
                clearInterval(clockInterval);
                clockInterval = null;
            }
            return;
        }
        const now = new Date();
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        el.textContent = `${hours}:${minutes}`;
    }

    updateTime();

    if (!clockInterval) {
        clockInterval = setInterval(updateTime, 1000);
    }
}
