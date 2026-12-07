/**
 * ==============================================================================
 * 🚪 drawerManager.js — Mobile Side Drawer Controller
 * ==============================================================================
 *
 * This service manages the opening, closing, and toggling of the sliding side navigation drawer.
 *
 * Key Architectural Decisions:
 * 1. Event Delegation: Instead of placing inline `onclick` handlers on every button in HTML,
 *    we attach a single listener on `document` that detects data attributes (`data-drawer-*`).
 * 2. Pure Tailwind Transitions: Controls open/close states via standard Tailwind utility classes
 *    (`translate-x-0`, `translate-x-full`, `opacity-100`, `opacity-0`, `pointer-events-auto/none`).
 * 3. Accessibility: Automatically keeps `aria-hidden` and `aria-modal` attributes updated for screen readers.
 * 4. Keyboard Navigation: Closes the drawer immediately when the user presses the `Escape` key.
 */

// Target HTML ID of the outer side-drawer wrapper element
const DRAWER_ID = 'side-drawer-container';

// Classes that keep the panel off-screen (see side-drawer.blade.php).
const PANEL_HIDDEN_CLASSES = ['translate-x-full', 'rtl:translate-x-full', 'ltr:-translate-x-full'];

/**
 * Opens the sliding side drawer.
 *
 * Execution Steps:
 * 1. Locates `#side-drawer-container` element in the DOM.
 * 2. Enables mouse/touch interaction by swapping `pointer-events-none` for `pointer-events-auto`.
 * 3. Fades in the dark background overlay (`opacity-0` -> `opacity-100`).
 * 4. Slides the drawer panel in from the right edge (`translate-x-full` -> `translate-x-0`).
 * 5. Updates accessibility status to `aria-hidden="false"`.
 *
 * @returns {void}
 */
export function openDrawer() {
    // 1. Get the main outer drawer container
    const container = document.getElementById(DRAWER_ID);
    if (!container) return;

    // 2. Unhide container and allow user interactions
    container.classList.remove('hidden');
    
    setTimeout(() => {
        container.classList.remove('pointer-events-none');
        container.classList.add('pointer-events-auto');

        // 3. Find the backdrop overlay and the sliding drawer aside panel
        const backdrop = container.querySelector('[data-drawer-backdrop]');
        const panel = container.querySelector('[data-drawer-panel]');

        // 4. Fade in the darkened backdrop overlay
        if (backdrop) {
            backdrop.classList.remove('opacity-0', 'pointer-events-none');
            backdrop.classList.add('opacity-100', 'pointer-events-auto');
        }

        // 5. Slide the drawer panel smoothly into view from the right
        // The panel is hidden with direction-aware classes (rtl:/ltr:), which win over a
        // plain translate-x-0, so they have to be removed for the panel to appear.
        if (panel) {
            panel.classList.remove(...PANEL_HIDDEN_CLASSES);
            panel.classList.add('translate-x-0');
        }

        // 6. Notify assistive technologies that the drawer modal is now active and visible
        container.setAttribute('aria-hidden', 'false');
    }, 10);
}

/**
 * Closes the sliding side drawer.
 *
 * Execution Steps:
 * 1. Locates `#side-drawer-container` element in the DOM.
 * 2. Fades out the dark background overlay (`opacity-100` -> `opacity-0`).
 * 3. Slides the drawer panel offscreen to the right (`translate-x-0` -> `translate-x-full`).
 * 4. Disables mouse/touch interaction on the container (`pointer-events-none`).
 * 5. Updates accessibility status to `aria-hidden="true"`.
 *
 * @returns {void}
 */
export function closeDrawer() {
    // 1. Get the main outer drawer container
    const container = document.getElementById(DRAWER_ID);
    if (!container) return;

    // 2. Find the backdrop overlay and the sliding drawer aside panel
    const backdrop = container.querySelector('[data-drawer-backdrop]');
    const panel = container.querySelector('[data-drawer-panel]');

    // 3. Fade out the dark backdrop overlay
    if (backdrop) {
        backdrop.classList.remove('opacity-100', 'pointer-events-auto');
        backdrop.classList.add('opacity-0', 'pointer-events-none');
    }

    // 4. Slide the drawer panel back off the right side of the screen
    if (panel) {
        panel.classList.remove('translate-x-0');
        panel.classList.add('rtl:translate-x-full', 'ltr:-translate-x-full');
    }

    // 5. Prevent clicks on hidden invisible drawer elements
    container.classList.remove('pointer-events-auto');
    container.classList.add('pointer-events-none');

    // 6. Notify assistive technologies that the drawer modal is now closed
    container.setAttribute('aria-hidden', 'true');

    // 7. Hide container completely after transition finishes
    setTimeout(() => {
        container.classList.add('hidden');
    }, 300);
}

/**
 * Toggles the drawer between open and closed state based on current visibility.
 *
 * @returns {void}
 */
export function toggleDrawer() {
    // 1. Find the drawer container
    const container = document.getElementById(DRAWER_ID);
    if (!container) return;

    // 2. Check if currently closed/hidden
    const isHidden = container.getAttribute('aria-hidden') === 'true' || 
                     container.classList.contains('pointer-events-none');

    // 3. Toggle to opposite state
    if (isHidden) {
        openDrawer();
    } else {
        closeDrawer();
    }
}

/**
 * Initializes global event delegation listeners for drawer triggers.
 *
 * This function is called once when the DOM is ready.
 * It listens to all clicks on the document and intercepts any element containing:
 * - `data-drawer-toggle`: Hamburger menu button in header -> toggles open/close
 * - `data-drawer-open`: Any specific trigger button -> opens drawer
 * - `data-drawer-close`: 'X' close button inside drawer -> closes drawer
 * - `data-drawer-backdrop`: Darkened background area -> closes drawer
 *
 * Also registers a keydown listener for the `Escape` key.
 *
 * @returns {void}
 */
let drawerInitialized = false;

export function initDrawer() {
    if (drawerInitialized || typeof document === 'undefined') return;
    drawerInitialized = true;
    // --------------------------------------------------------------------------
    // 1. Global Click Event Delegation
    // --------------------------------------------------------------------------
    document.addEventListener('click', (e) => {
        // Case A: User clicked a Toggle trigger (e.g. Hamburger button in header)
        const toggleBtn = e.target.closest('[data-drawer-toggle]');
        if (toggleBtn) {
            e.preventDefault(); // Stop default anchor or form behavior
            toggleDrawer();
            return;
        }

        // Case B: User clicked an explicit Open trigger
        const openBtn = e.target.closest('[data-drawer-open]');
        if (openBtn) {
            e.preventDefault();
            openDrawer();
            return;
        }

        // Case C: User clicked a Close button (the 'X' button in the drawer header)
        const closeBtn = e.target.closest('[data-drawer-close]');
        if (closeBtn) {
            e.preventDefault();
            closeDrawer();
            return;
        }

        // Case D: User clicked on the darkened backdrop outside the sliding menu
        const backdrop = e.target.closest('[data-drawer-backdrop]');
        if (backdrop) {
            e.preventDefault();
            closeDrawer();
            return;
        }
    });

    // --------------------------------------------------------------------------
    // 2. Keyboard Dismissal (Escape Key Support)
    // --------------------------------------------------------------------------
    document.addEventListener('keydown', (e) => {
        // When user hits Escape on their keyboard, close the drawer modal
        if (e.key === 'Escape') {
            closeDrawer();
        }
    });
}
