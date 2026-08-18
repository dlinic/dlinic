/**
 * ==============================================================================
 * 🎨 themeManager.js — Dynamic Theme & White-Label Clinic Branding Engine
 * ==============================================================================
 *
 * This module handles two critical responsibilities:
 * 1. Dark/Light Theme Switching: Toggles the `.dark` Tailwind root class and persists
 *    the user preference in browser `localStorage`.
 * 2. White-Label Dynamic Branding: Injects CSS Custom Properties (e.g. `--clinic-primary`)
 *    directly into the DOM `:root` element. This allows every clinic to have its own
 *    custom primary, secondary, and accent colors delivered from the database without
 *    needing to rebuild CSS files with Vite.
 */

/**
 * Converts a hexadecimal color string into RGB numerical channels (0-255).
 * 
 * Supports both 3-digit shorthand (e.g. `#03F`) and standard 6-digit (e.g. `#0033FF`).
 *
 * @param {string} hex - The hex color string (e.g., '#0050CB')
 * @returns {{r: number, g: number, b: number}|null} RGB object or null if input is invalid
 */
export function hexToRgb(hex) {
    // 1. Validation guard: return null if input is empty or not a string
    if (!hex || typeof hex !== 'string') return null;

    // 2. Remove leading '#' and trim surrounding whitespace
    let cleanHex = hex.replace('#', '').trim();
    
    // 3. Expand 3-digit shorthand (e.g. "F00" -> "FF0000") by duplicating each character
    if (cleanHex.length === 3) {
        cleanHex = cleanHex.split('').map(c => c + c).join('');
    }
    
    // 4. Verify that we now have an exact 6-character hex string
    if (cleanHex.length !== 6) return null;
    
    // 5. Parse the hexadecimal string as a 24-bit integer
    const num = parseInt(cleanHex, 16);

    // 6. Extract individual 8-bit color channels via bitwise shift and mask operations
    return {
        r: (num >> 16) & 255, // Extract Red channel (bits 16-23)
        g: (num >> 8) & 255,  // Extract Green channel (bits 8-15)
        b: num & 255          // Extract Blue channel (bits 0-7)
    };
}

/**
 * Adjusts the brightness of a hex color up or down by a given percentage.
 *
 * Used dynamically to calculate accessible hover and active states:
 * - In Dark mode: Brightens the color (+15%) so button hovers stand out clearly.
 * - In Light mode: Darkens the color (-15%) for crisp contrast against white backgrounds.
 *
 * @param {string} hex - The base hex color code (e.g., '#0050CB')
 * @param {number} percent - Percentage delta between -100 and +100
 * @returns {string} New hex color code (e.g., '#1a6ae5')
 */
export function adjustBrightness(hex, percent) {
    // 1. Convert hex input to RGB components
    const rgb = hexToRgb(hex);
    if (!rgb) return hex; // Fallback to original color if parsing fails
    
    // 2. Convert percentage integer to a decimal factor (e.g. 15 -> 0.15)
    const factor = percent / 100;

    // 3. Calculate new channel values clamped between 0 and 255
    const r = Math.min(255, Math.max(0, Math.round(rgb.r + (factor > 0 ? (255 - rgb.r) * factor : rgb.r * factor))));
    const g = Math.min(255, Math.max(0, Math.round(rgb.g + (factor > 0 ? (255 - rgb.g) * factor : rgb.g * factor))));
    const b = Math.min(255, Math.max(0, Math.round(rgb.b + (factor > 0 ? (255 - rgb.b) * factor : rgb.b * factor))));
    
    // 4. Convert channels back into standard 6-character hex format
    return `#${((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1)}`;
}

/**
 * Initializes theme preferences on application startup.
 *
 * Sequence:
 * 1. Checks `localStorage` for saved user theme mode (`dark` or `light`).
 * 2. If unset, queries browser system preference (`prefers-color-scheme: dark`).
 * 3. Applies the `.dark` class to `document.documentElement` if dark mode is active.
 * 4. Checks `localStorage` for cached clinic branding payload and applies it immediately
 *    to prevent any visual flicker before the API response completes.
 *
 * @returns {void}
 */
export function initTheme() {
    // --------------------------------------------------------------------------
    // 1. Dark / Light Mode Evaluation
    // --------------------------------------------------------------------------
    const savedMode = localStorage.getItem('myclinic_theme_mode');
    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;

    // Apply dark class if saved as 'dark' or if system preference is dark and no override exists
    if (savedMode === 'dark' || (!savedMode && prefersDark)) {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }

    // --------------------------------------------------------------------------
    // 2. Restore Cached Clinic Branding
    // --------------------------------------------------------------------------
    const cachedBranding = localStorage.getItem('myclinic_custom_branding');
    if (cachedBranding) {
        try {
            // Apply cached colors immediately without rewriting to storage
            applyClinicColors(JSON.parse(cachedBranding), false);
        } catch (e) {
            console.error('[themeManager] Failed to parse cached clinic branding:', e);
        }
    }
}

/**
 * Toggles the interface between Dark and Light mode.
 *
 * Actions:
 * 1. Toggles `.dark` class on the root HTML element.
 * 2. Saves the new mode string (`'dark'` or `'light'`) into `localStorage`.
 * 3. Re-applies active clinic branding to recalculate hover brightness and contrast.
 *
 * @returns {'dark'|'light'} The newly active theme mode
 */
export function toggleThemeMode() {
    // 1. Toggle root class and determine new state
    const isDark = document.documentElement.classList.toggle('dark');
    const newMode = isDark ? 'dark' : 'light';

    // 2. Persist user choice in localStorage
    localStorage.setItem('myclinic_theme_mode', newMode);
    
    // 3. Re-evaluate dynamic color adjustments for the new contrast background
    const cachedBranding = localStorage.getItem('myclinic_custom_branding');
    if (cachedBranding) {
        try {
            applyClinicColors(JSON.parse(cachedBranding), false);
        } catch (e) {}
    }
    
    return newMode;
}

/**
 * Checks if dark mode is currently active on the root document.
 *
 * @returns {boolean} True if `.dark` class is present on `<html>`
 */
export function isDarkMode() {
    return document.documentElement.classList.contains('dark');
}

/**
 * Injects custom clinic branding colors into CSS variables on `:root`.
 *
 * Dynamically generated design tokens:
 * - `--clinic-primary`: Core brand color (e.g. Royal Blue `#0050CB`)
 * - `--clinic-primary-hover`: Adjusted shade for button hover/active states
 * - `--clinic-primary-soft`: Translucent container background (12-15% opacity)
 * - `--clinic-primary-ghost`: Subtle border/glow accent (5-8% opacity)
 * - `--clinic-primary-ring`: Accessible outline ring (25% opacity)
 * - `--clinic-accent`: Secondary highlight color (e.g. Emerald/Teal `#0D9488`)
 * - `--clinic-border`: Custom theme border color
 *
 * @param {Object} branding - Clinic colors payload from backend
 * @param {string} [branding.primary_color] - Hex code for primary brand color
 * @param {string} [branding.secondary_color] - Hex code for border/secondary color
 * @param {string} [branding.accent_color] - Hex code for accent color
 * @param {boolean} [saveToStorage=true] - Whether to cache payload in localStorage
 * @returns {void}
 */
export function applyClinicColors(branding = {}, saveToStorage = true) {
    // 1. Guard against empty or invalid payloads
    if (!branding || typeof branding !== 'object') return;
    
    const root = document.documentElement;
    const dark = isDarkMode();

    // --------------------------------------------------------------------------
    // 1. Primary Brand Color Processing
    // --------------------------------------------------------------------------
    if (branding.primary_color) {
        const primary = branding.primary_color;
        const rgb = hexToRgb(primary);
        
        // Set solid primary color and calculated hover brightness
        root.style.setProperty('--clinic-primary', primary);
        root.style.setProperty('--clinic-primary-hover', adjustBrightness(primary, dark ? 15 : -15));
        
        // Generate translucent alpha variants for soft badge and card backgrounds
        if (rgb) {
            root.style.setProperty('--clinic-primary-soft', `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, ${dark ? 0.15 : 0.12})`);
            root.style.setProperty('--clinic-primary-ghost', `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, ${dark ? 0.08 : 0.05})`);
            root.style.setProperty('--clinic-primary-ring', `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.25)`);
        }
    }

    // --------------------------------------------------------------------------
    // 2. Accent / Teal Highlight Color Processing
    // --------------------------------------------------------------------------
    if (branding.accent_color) {
        const accent = branding.accent_color;
        const rgb = hexToRgb(accent);
        
        // Set solid accent color and calculated hover state
        root.style.setProperty('--clinic-accent', accent);
        root.style.setProperty('--clinic-accent-hover', adjustBrightness(accent, dark ? 15 : -15));
        
        // Generate translucent alpha variants for accent highlights
        if (rgb) {
            root.style.setProperty('--clinic-accent-soft', `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, ${dark ? 0.15 : 0.12})`);
            root.style.setProperty('--clinic-accent-ghost', `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, ${dark ? 0.08 : 0.05})`);
        }
    }

    // --------------------------------------------------------------------------
    // 3. Secondary / Border Color Processing
    // --------------------------------------------------------------------------
    if (branding.secondary_color) {
        if (!dark) {
            // Light Mode: Apply custom soft border color
            root.style.setProperty('--clinic-border', branding.secondary_color);
        } else {
            // Dark Mode: Remove inline override to let dark tokens / borderless styles apply naturally
            root.style.removeProperty('--clinic-border');
        }
    }

    // --------------------------------------------------------------------------
    // 4. Persistence in Browser Storage
    // --------------------------------------------------------------------------
    if (saveToStorage) {
        localStorage.setItem('myclinic_custom_branding', JSON.stringify(branding));
    }
}

/**
 * Resets all injected CSS variables back to stylesheet defaults and clears storage.
 *
 * @returns {void}
 */
export function resetClinicColors() {
    const root = document.documentElement;

    // List of all CSS Custom Properties managed dynamically by themeManager
    const properties = [
        '--clinic-primary',
        '--clinic-primary-hover',
        '--clinic-primary-soft',
        '--clinic-primary-ghost',
        '--clinic-primary-ring',
        '--clinic-accent',
        '--clinic-accent-hover',
        '--clinic-accent-soft',
        '--clinic-accent-ghost',
        '--clinic-border'
    ];
    
    // Remove each inline style property from the :root element
    properties.forEach(prop => root.style.removeProperty(prop));

    // Clear cached branding from localStorage
    localStorage.removeItem('myclinic_custom_branding');
}

/**
 * Retrieves the currently saved branding configuration from LocalStorage.
 *
 * @returns {Object|null} Stored branding payload or null if empty
 */
export function getAppliedBranding() {
    const saved = localStorage.getItem('myclinic_custom_branding');
    return saved ? JSON.parse(saved) : null;
}
