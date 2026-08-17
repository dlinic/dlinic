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
export function initSimulatorClock() {
    // Step 1: Find the clock container element in the DOM
    const clockEl = document.getElementById('sim-clock');

    // Step 2: Guard clause — exit if the simulator clock element is not on the page
    if (!clockEl) return;

    // Step 3: Inner function that calculates and renders the current local time
    function updateTime() {
        // Create a new Date object representing the current instant
        const now = new Date();

        // Extract hour (0-23) and ensure 2 digits with padStart (e.g., '9' -> '09')
        const hours = String(now.getHours()).padStart(2, '0');

        // Extract minute (0-59) and ensure 2 digits with padStart (e.g., '5' -> '05')
        const minutes = String(now.getMinutes()).padStart(2, '0');

        // Inject the formatted 'HH:MM' string into the clock element's text content
        clockEl.textContent = `${hours}:${minutes}`;
    }

    // Step 4: Run once immediately so the user doesn't see a delay or placeholder
    updateTime();

    // Step 5: Start recurring interval timer to refresh every 1000ms (1 second)
    setInterval(updateTime, 1000);
}
