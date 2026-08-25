/**
 * ==============================================================================
 * 🚀 onboardingPage.js — Mobile Onboarding & Welcome Screen Controller
 * ==============================================================================
 *
 * Controls interactive slides, pagination dots, touch swipes, and navigation.
 */

import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { initSimulatorClock } from '../services/simulatorClock.js';

let currentSlide = 0;
const totalSlides = 3;

/**
 * Initializes the onboarding screen interactions.
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Initialize Simulator Phone Header Clock & Theme
    initSimulatorClock();
    initTheme();
    setupThemeToggleButton();

    // 2. Initialize Slider Engine
    initOnboardingSlider();
});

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
        }, { passive: true });

        wrapper.addEventListener('touchend', (e) => {
            endX = e.changedTouches[0].clientX;
            handleSwipe();
        }, { passive: true });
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
        wrapper.addEventListener('touchstart', () => clearInterval(autoTimer), { passive: true });
    }
}
