/**
 * ==============================================================================
 * 🚀 onboardingPage.js — Mobile Onboarding & Welcome Screen Controller
 * ==============================================================================
 *
 * Controls interactive slides, pagination dots, touch swipes, and navigation.
 */

import {initTheme, toggleThemeMode} from '../services/themeManager.js';
import {initSimulatorClock} from '../services/simulatorClock.js';
import {getAuthToken} from '../services/apiService.js';

let currentSlide = 0;
const totalSlides = 3;

export function initOnboardingPage() {
    // 1. Guard Check: If already authenticated, forward to active doctor screen
    if (getAuthToken()) {
        window.location.href = '/mobile/active-doctor';
        return;
    }

    // 2. Guard Check: If user has already seen onboarding and not forced, forward to login screen
    const urlParams = new URLSearchParams(window.location.search);
    if (localStorage.getItem('myclinic_has_seen_onboarding') === 'true' && !urlParams.has('force')) {
        window.location.href = '/mobile/login';
        return;
    }

    // 3. Mark seen on clicking any CTA or Skip button
    document.querySelectorAll('a[href*="/mobile/register"], a[href*="/mobile/login"], a[href*="/mobile/auth-welcome"]').forEach(btn => {
        btn.addEventListener('click', () => {
            localStorage.setItem('myclinic_has_seen_onboarding', 'true');
            try {
                document.cookie = 'myclinic_has_seen_onboarding=1; path=/; max-age=31536000';
            } catch (_) {
            }
        });
    });

    // 4. Initialize Simulator Phone Header Clock & Theme
    initSimulatorClock();
    initTheme();
    setupThemeToggleButton();

    // 5. Initialize Slider Engine
    initOnboardingSlider();
}

/**
 * Configures the dark/light mode toggle button in the header.
 */
function setupThemeToggleButton() {
    const toggleBtn = document.getElementById('theme-toggle-btn');
    const themeIcon = document.getElementById('theme-icon');
    if (!toggleBtn) return;

    const updateIcon = () => {
        const isDark = document.documentElement.classList.contains('dark');
        if (themeIcon) {
            themeIcon.textContent = isDark ? 'light_mode' : 'dark_mode';
        }
    };

    // Initialize icon glyph
    updateIcon();

    toggleBtn.addEventListener('click', () => {
        toggleThemeMode();
        updateIcon();
    });
}

/**
 * Sets up slider navigation, dot indicators, and touch swipe gestures.
 */
function initOnboardingSlider() {
    const container = document.getElementById('onboarding-slides-container');
    const dots = document.querySelectorAll('#onboarding-dots-container [data-dot-index]');
    if (!container) return;

    /**
     * Moves to specific slide index (0-indexed).
     * @param {number} index
     */
    function goToSlide(index) {
        currentSlide = Math.max(0, Math.min(index, totalSlides - 1));

        // In RTL, sliding to index N requires translating by + (index * 100)%
        container.style.transform = `translateX(${currentSlide * 100}%)`;

        // Update Dots styling
        dots.forEach((dot, i) => {
            if (i === currentSlide) {
                dot.className = 'transition-all duration-300 rounded-full w-6 h-2 bg-clinic-primary cursor-pointer';
            } else {
                dot.className = 'transition-all duration-300 rounded-full w-2 h-2 bg-clinic-border hover:bg-clinic-muted/50 cursor-pointer';
            }
        });
    }

    // Attach click listeners to pagination dots
    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => goToSlide(index));
    });

    // Touch Swipe Gestures for Mobile Frame
    let startX = 0;
    let endX = 0;
    const wrapper = document.getElementById('onboarding-slider-wrapper');

    if (wrapper) {
        wrapper.addEventListener('touchstart', (e) => {
            startX = e.touches[0].clientX;
        }, {passive: true});

        wrapper.addEventListener('touchend', (e) => {
            endX = e.changedTouches[0].clientX;
            handleSwipe();
        }, {passive: true});
    }

    function handleSwipe() {
        const threshold = 40; // minimum swipe distance
        const diff = endX - startX;

        // In RTL:
        // Swiping Left (diff < -threshold) -> Next slide (increment)
        // Swiping Right (diff > threshold) -> Prev slide (decrement)
        if (diff < -threshold && currentSlide < totalSlides - 1) {
            goToSlide(currentSlide + 1);
        } else if (diff > threshold && currentSlide > 0) {
            goToSlide(currentSlide - 1);
        }
    }

    // Auto Advance every 5 seconds if not touched
    let autoTimer = setInterval(() => {
        const next = (currentSlide + 1) % totalSlides;
        goToSlide(next);
    }, 5000);

    // Pause on interaction
    if (wrapper) {
        wrapper.addEventListener('touchstart', () => clearInterval(autoTimer), {passive: true});
    }
}

// Bootstrap execution: supports direct page load and in-frame SPA navigation
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initOnboardingPage);
} else {
    initOnboardingPage();
}

document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/onboarding')) {
        initOnboardingPage();
    }
});
