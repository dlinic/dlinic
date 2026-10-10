/**
 * ==============================================================================
 * 🎨 themeManager.js — Dynamic Theme, Typography & White-Label Branding Engine
 * ==============================================================================
 *
 * This module handles:
 * 1. Dark/Light Theme Switching: Toggles the `.dark` Tailwind root class and persists
 *    the user preference in browser `localStorage`.
 * 2. White-Label Dynamic Branding: Injects CSS Custom Properties (e.g. `--clinic-primary`,
 *    `--clinic-accent`) directly into DOM `:root`.
 * 3. Dynamic Typography & Font Control: Injects `--clinic-font-family`, `--clinic-font-heading`,
 *    and `--clinic-font-body` supporting top Arabic fonts (Cairo, Tajawal, Almarai, etc.).
 * 4. Dynamic Font Scaling: Injects `--clinic-font-scale` multiplier for complete font
 *    size adjustments (Accessibility & Customization).
 */

/**
 * 🔤 Supported Arabic Font Presets
 */
export const FONT_PRESETS = [
    {id: 'Cairo', name: 'Cairo (القاهرة - الخط الطبي المعتمد)', family: "'Cairo', sans-serif"},
    {id: 'Tajawal', name: 'Tajawal (تجوال - حديث وواضح)', family: "'Tajawal', sans-serif"},
    {id: 'Almarai', name: 'Almarai (المراعي - فائق الوضوح والأناقة)', family: "'Almarai', sans-serif"},
    {id: 'Alexandria', name: 'Alexandria (الإسكندرية - عصري هندسي)', family: "'Alexandria', sans-serif"},
    {id: 'Readex Pro', name: 'Readex Pro (ريديكس - شاشات طبية دقيقة)', family: "'Readex Pro', sans-serif"},
    {id: 'IBM Plex Sans Arabic', name: 'IBM Plex Sans (تقني وطبي رصين)', family: "'IBM Plex Sans Arabic', sans-serif"},
];

/**
 * 🎨 Supported Brand Color Palettes
 */
export const COLOR_PRESETS = [
    {id: 'dlinic', name: 'هوية Dlinic الرسمية (أزرق وتيل طبي)', primary: '#0875D1', accent: '#00A6B5'},
    {id: 'classic_clinic', name: 'الأزرق الياقوتي الكلاسيكي (القديم)', primary: '#1E6BFF', accent: '#0D9488'},
    {id: 'royal_blue', name: 'أزرق ملكي كلاسيكي', primary: '#0D6EFD', accent: '#10B981'},
    {id: 'emerald', name: 'أخضر زمردي وصحي', primary: '#10B981', accent: '#0D9488'},
    {id: 'indigo', name: 'نيلي سريري راقي', primary: '#4F46E5', accent: '#06B6D4'},
    {id: 'purple', name: 'بنفسجي استشاري فخم', primary: '#7C3AED', accent: '#EC4899'},
    {id: 'cyan', name: 'سماوي بحري هادئ', primary: '#0891B2', accent: '#10B981'},
    {id: 'rose', name: 'وردي عناية ونساء وتوليد', primary: '#E11D48', accent: '#F59E0B'},
];

/**
 * 📏 Supported Font Scale Multipliers
 */
export const FONT_SCALE_PRESETS = [
    {id: 'compact', name: 'مدمج (90%)', scale: 0.9},
    {id: 'standard', name: 'قياسي (100%)', scale: 1.0},
    {id: 'large', name: 'كبير ومريح (110%)', scale: 1.1},
    {id: 'xlarge', name: 'كبير جداً لكبار السن (120%)', scale: 1.2},
];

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
    if (isNaN(num)) return null;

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
 * @param {string} hex - The base hex color code (e.g., '#0050CB')
 * @param {number} percent - Percentage delta between -100 and +100
 * @returns {string} New hex color code (e.g., '#1a6ae5')
 */
export function adjustBrightness(hex, percent) {
    const rgb = hexToRgb(hex);
    if (!rgb) return hex;

    const factor = percent / 100;
    const r = Math.min(255, Math.max(0, Math.round(rgb.r + (factor > 0 ? (255 - rgb.r) * factor : rgb.r * factor))));
    const g = Math.min(255, Math.max(0, Math.round(rgb.g + (factor > 0 ? (255 - rgb.g) * factor : rgb.g * factor))));
    const b = Math.min(255, Math.max(0, Math.round(rgb.b + (factor > 0 ? (255 - rgb.b) * factor : rgb.b * factor))));

    return `#${((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1)}`;
}

/**
 * Applies a specific Arabic font family to the entire application.
 *
 * @param {string} fontName - Font family name (e.g., 'Cairo', 'Tajawal', 'Almarai')
 * @param {boolean} [saveToStorage=true] - Whether to persist in localStorage
 */
export function applyClinicFont(fontName, saveToStorage = true) {
    if (!fontName) return;

    const root = document.documentElement;
    const preset = FONT_PRESETS.find(f => f.id.toLowerCase() === fontName.toLowerCase());
    const familyValue = preset ? preset.family : (fontName.includes(',') ? fontName : `'${fontName}', sans-serif`);

    root.style.setProperty('--clinic-font-family', familyValue);
    root.style.setProperty('--clinic-font-heading', familyValue);
    root.style.setProperty('--clinic-font-body', familyValue);

    if (saveToStorage) {
        const config = getAppliedThemeConfig();
        config.font_family = fontName;
        localStorage.setItem('myclinic_custom_branding', JSON.stringify(config));
    }
}

/**
 * Applies a dynamic font scale multiplier for accessibility & size tuning.
 *
 * @param {number|string} scale - Scale multiplier (e.g., 0.9, 1.0, 1.1, 1.2)
 * @param {boolean} [saveToStorage=true] - Whether to persist in localStorage
 */
export function applyClinicFontScale(scale, saveToStorage = true) {
    const numericScale = parseFloat(scale);
    if (isNaN(numericScale) || numericScale <= 0) return;

    const root = document.documentElement;
    root.style.setProperty('--clinic-font-scale', numericScale.toString());

    if (saveToStorage) {
        const config = getAppliedThemeConfig();
        config.font_scale = numericScale;
        localStorage.setItem('myclinic_custom_branding', JSON.stringify(config));
    }
}

/**
 * Injects custom clinic branding colors into CSS variables on `:root`.
 *
 * @param {Object} branding - Clinic colors payload from backend or preset
 * @param {string} [branding.primary_color] - Hex code for primary brand color
 * @param {string} [branding.secondary_color] - Hex code for border/secondary color
 * @param {string} [branding.accent_color] - Hex code for accent color
 * @param {boolean} [saveToStorage=true] - Whether to cache payload in localStorage
 * @returns {void}
 */
export function applyClinicColors(branding = {}, saveToStorage = true) {
    if (!branding || typeof branding !== 'object') return;

    // In Aggregator Mode (Dlinic), lock the theme palette to official Dlinic branding (#0875D1 / #00A6B5)
    // Custom clinic branding is strictly reserved for dedicated White-Label builds
    const appMode = (typeof window !== 'undefined' && window.__appMode) ? window.__appMode : 'aggregator';
    if (appMode === 'aggregator') {
        branding = {
            ...branding,
            primary_color: '#0875D1',
            accent_color: '#00A6B5',
            secondary_color: 'default'
        };
    }

    const root = document.documentElement;
    const dark = isDarkMode();

    // 1. Primary Brand Color Processing
    if (branding.primary_color) {
        const primary = branding.primary_color;
        const rgb = hexToRgb(primary);

        root.style.setProperty('--clinic-primary', primary);
        root.style.setProperty('--clinic-primary-hover', adjustBrightness(primary, dark ? 15 : -15));

        if (rgb) {
            root.style.setProperty('--clinic-primary-soft', `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, ${dark ? 0.15 : 0.12})`);
            root.style.setProperty('--clinic-primary-ghost', `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, ${dark ? 0.08 : 0.05})`);
            root.style.setProperty('--clinic-primary-light', `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, ${dark ? 0.10 : 0.08})`);
            root.style.setProperty('--clinic-primary-ring', `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.25)`);
        }
    }

    // 2. Accent / Teal Highlight Color Processing
    if (branding.accent_color) {
        const accent = branding.accent_color;
        const rgb = hexToRgb(accent);

        root.style.setProperty('--clinic-accent', accent);
        root.style.setProperty('--clinic-accent-hover', adjustBrightness(accent, dark ? 15 : -15));

        if (rgb) {
            root.style.setProperty('--clinic-accent-soft', `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, ${dark ? 0.15 : 0.12})`);
            root.style.setProperty('--clinic-accent-ghost', `rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, ${dark ? 0.08 : 0.05})`);
        }
    }

    // 3. Secondary / Border Color Processing
    if (branding.secondary_color && branding.secondary_color !== '#E2E8F0' && branding.secondary_color !== 'default') {
        const secRgb = hexToRgb(branding.secondary_color);
        if (!dark && secRgb) {
            root.style.setProperty('--clinic-border', `${secRgb.r} ${secRgb.g} ${secRgb.b}`);
        } else {
            root.style.removeProperty('--clinic-border');
        }
    } else {
        // Clean default: Remove any inline style so CSS :root --clinic-border (#E2E8F0) takes standard effect
        root.style.removeProperty('--clinic-border');
        root.style.removeProperty('--clinic-border-subtle');
    }

    // 4. Persistence in Browser Storage
    if (saveToStorage) {
        const config = getAppliedThemeConfig();
        Object.assign(config, branding);
        if (!branding.secondary_color || branding.secondary_color === '#E2E8F0' || branding.secondary_color === 'default') {
            delete config.secondary_color;
        }
        localStorage.setItem('myclinic_custom_branding', JSON.stringify(config));
    }
}

/**
 * Applies a full theme configuration package (Colors + Font Family + Font Scale).
 *
 * @param {Object} config - Complete theme configuration
 * @param {string} [config.primary_color]
 * @param {string} [config.accent_color]
 * @param {string} [config.secondary_color]
 * @param {string} [config.font_family]
 * @param {number} [config.font_scale]
 * @param {boolean} [saveToStorage=true]
 */
export function applyClinicThemeConfig(config = {}, saveToStorage = true) {
    if (!config || typeof config !== 'object') return;

    applyClinicColors(config, false);

    if (config.font_family) {
        applyClinicFont(config.font_family, false);
    }

    if (config.font_scale) {
        applyClinicFontScale(config.font_scale, false);
    }

    if (saveToStorage) {
        localStorage.setItem('myclinic_custom_branding', JSON.stringify(config));
    }
}

/**
 * Initializes theme preferences on application startup.
 *
 * @returns {void}
 */
export function initTheme() {
    if (typeof window === 'undefined' || typeof document === 'undefined') return;

    const root = document.documentElement;
    // Always start with clean border properties from stylesheet
    root.style.removeProperty('--clinic-border');
    root.style.removeProperty('--clinic-border-subtle');

    // 1. Dark / Light Mode Evaluation
    const savedMode = localStorage.getItem('myclinic_theme_mode');
    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;

    if (savedMode === 'dark' || (!savedMode && prefersDark)) {
        root.classList.add('dark');
        syncNativeStatusBar(true);
    } else {
        root.classList.remove('dark');
        syncNativeStatusBar(false);
    }

    // 2. Restore Cached Clinic Branding, Fonts & Scales
    const appMode = (typeof window !== 'undefined' && window.__appMode) ? window.__appMode : 'aggregator';
    const cachedBranding = localStorage.getItem('myclinic_custom_branding');
    if (cachedBranding && appMode === 'white_label') {
        try {
            const parsed = JSON.parse(cachedBranding);
            if (!parsed.primary_color) {
                parsed.primary_color = '#0875D1';
                parsed.accent_color = '#00A6B5';
            }
            if (parsed.secondary_color === '#BBDEFB' || parsed.secondary_color === '#D9E3F3' || parsed.secondary_color === '#93C5FD' || parsed.secondary_color === '#DBEAFE' || parsed.secondary_color === '#E2E8F0' || parsed.secondary_color === 'default') {
                delete parsed.secondary_color;
            }
            localStorage.setItem('myclinic_custom_branding', JSON.stringify(parsed));
            applyClinicThemeConfig(parsed, false);
        } catch (e) {
            console.error('[themeManager] Failed to parse cached clinic branding:', e);
        }
    } else {
        // Apply default Dlinic theme
        applyClinicThemeConfig({
            primary_color: '#0875D1',
            accent_color: '#00A6B5',
            font_family: 'Cairo',
            font_scale: 1.0,
        }, false);
    }
}

/**
 * Syncs native Android status bar icon colors and web theme-color meta tag.
 *
 * @param {boolean|null} isDark - Explicit dark mode flag, or auto-detect from DOM
 */
export function syncNativeStatusBar(isDark = null) {
    if (typeof document === 'undefined') return;
    const dark = isDark !== null ? isDark : document.documentElement.classList.contains('dark');

    // 1. Android Native Bridge synchronization
    if (typeof window !== 'undefined' && window.AndroidBridge && typeof window.AndroidBridge.setStatusBarStyle === 'function') {
        try {
            window.AndroidBridge.setStatusBarStyle(dark ? 'light' : 'dark');
        } catch (e) {
            console.warn('[themeManager] Failed to call AndroidBridge.setStatusBarStyle:', e);
        }
    }

    // 2. Standard Web theme-color meta synchronization
    const metaThemeColor = document.querySelector('meta[name="theme-color"]');
    if (metaThemeColor) {
        metaThemeColor.setAttribute('content', dark ? '#020617' : '#FFFFFF');
    }
}

/**
 * Toggles the interface between Dark and Light mode.
 *
 * @returns {'dark'|'light'} The newly active theme mode
 */
export function toggleThemeMode() {
    document.documentElement.classList.add('theme-transitioning');
    const isDark = document.documentElement.classList.toggle('dark');
    const newMode = isDark ? 'dark' : 'light';

    syncNativeStatusBar(isDark);

    setTimeout(() => {
        document.documentElement.classList.remove('theme-transitioning');
    }, 350);

    localStorage.setItem('myclinic_theme_mode', newMode);

    // Synchronize icon state across any theme toggle icons in DOM
    const iconName = isDark ? 'light_mode' : 'dark_mode';
    if (typeof document !== 'undefined') {
        document.querySelectorAll('#theme-icon, [data-theme-icon]').forEach(icon => {
            icon.textContent = iconName;
        });
    }

    const cachedBranding = localStorage.getItem('myclinic_custom_branding');
    if (cachedBranding) {
        try {
            applyClinicThemeConfig(JSON.parse(cachedBranding), false);
        } catch (e) {
        }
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
 * Resets all injected CSS variables back to stylesheet defaults and clears storage.
 *
 * @returns {void}
 */
export function resetClinicColors() {
    resetClinicTheme();
}

/**
 * Full reset of colors, typography and scaling back to default CSS.
 */
export function resetClinicTheme() {
    const root = document.documentElement;

    const properties = [
        '--clinic-primary',
        '--clinic-primary-hover',
        '--clinic-primary-soft',
        '--clinic-primary-ghost',
        '--clinic-primary-light',
        '--clinic-primary-ring',
        '--clinic-accent',
        '--clinic-accent-hover',
        '--clinic-accent-soft',
        '--clinic-accent-ghost',
        '--clinic-border',
        '--clinic-font-family',
        '--clinic-font-heading',
        '--clinic-font-body',
        '--clinic-font-scale',
    ];

    properties.forEach(prop => root.style.removeProperty(prop));
    localStorage.removeItem('myclinic_custom_branding');
}

/**
 * Retrieves the currently saved branding & typography configuration.
 *
 * @returns {Object} Stored theme config or default object
 */
export function getAppliedThemeConfig() {
    const saved = localStorage.getItem('myclinic_custom_branding');
    if (saved) {
        try {
            return JSON.parse(saved);
        } catch (e) {
        }
    }
    return {
        primary_color: '#0875D1',
        accent_color: '#00A6B5',
        font_family: 'Cairo',
        font_scale: 1.0,
    };
}

/**
 * Alias for backward compatibility
 */
export function getAppliedBranding() {
    return getAppliedThemeConfig();
}
