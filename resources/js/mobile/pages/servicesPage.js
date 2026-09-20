/**
 * ==============================================================================
 * 🩺 servicesPage.js — Clinic Services & Packages Screen Orchestrator
 * ==============================================================================
 */

import {initTheme} from '../services/themeManager.js';
import {initDrawer} from '../services/drawerManager.js';
import {initSimulatorClock} from '../services/simulatorClock.js';
import {initServiceModal} from '../services/serviceModalManager.js';

export function initServicesPage() {
    // 1. Initialize Theme, Navigation Drawer & Simulator Clock
    initTheme();
    initDrawer();
    initSimulatorClock();

    // 2. Initialize Service Details Bottom Sheet Modal
    initServiceModal();

    // 3. Category Filter Chips Controller
    const scrollContainer = document.getElementById('category-filters-container');
    const serviceCards = document.querySelectorAll('[data-service-card]');
    const filterButtons = document.querySelectorAll('.service-filter-btn');

    if (!scrollContainer || !filterButtons.length) return;

    // Clean up previous event listeners if re-initializing
    if (scrollContainer._servicesCleanup) {
        scrollContainer._servicesCleanup();
    }

    /**
     * Applies category filter and updates UI states.
     * @param {string} targetFilter
     * @param {HTMLElement} activeBtn
     */
    function applyFilter(targetFilter, activeBtn) {
        // Update Filter Button Styling
        filterButtons.forEach(btn => {
            if (btn === activeBtn) {
                btn.className = 'service-filter-btn shrink-0 px-4 py-2 rounded-xl text-xs font-bold transition-all shadow-2xs active:scale-95 bg-clinic-primary text-white border-transparent cursor-pointer';
            } else {
                btn.className = 'service-filter-btn shrink-0 px-4 py-2 rounded-xl text-xs font-bold transition-all shadow-2xs active:scale-95 bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-primary hover:border-clinic-primary/40 cursor-pointer';
            }
        });

        // Show/Hide Service Cards based on target category
        serviceCards.forEach(card => {
            const cardCategory = card.dataset.category || '';
            if (targetFilter === 'all' || cardCategory === targetFilter) {
                card.classList.remove('hidden');
            } else {
                card.classList.add('hidden');
            }
        });
    }

    // Attach click listener to each filter button
    filterButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const targetFilter = btn.dataset.filter || 'all';
            applyFilter(targetFilter, btn);
        });
    });

    // 4. Horizontal Mouse-Drag & Wheel Scrolling for Desktop Simulator
    let isMouseDown = false;
    let startX = 0;
    let initialScroll = 0;
    let hasDragged = false;

    const onMouseDown = (e) => {
        if (e.button !== 0) return; // Left click only
        isMouseDown = true;
        hasDragged = false;
        startX = e.pageX - scrollContainer.offsetLeft;
        initialScroll = scrollContainer.scrollLeft;
        scrollContainer.classList.add('cursor-grabbing');
        scrollContainer.classList.remove('cursor-grab');
    };

    const onMouseMove = (e) => {
        if (!isMouseDown) return;
        const x = e.pageX - scrollContainer.offsetLeft;
        const walk = x - startX;
        // Require at least 10px drag distance before considering it a swipe
        if (Math.abs(walk) > 10) {
            hasDragged = true;
            scrollContainer.scrollLeft = initialScroll - walk;
        }
    };

    const onMouseUp = () => {
        if (!isMouseDown) return;
        isMouseDown = false;
        scrollContainer.classList.remove('cursor-grabbing');
        scrollContainer.classList.add('cursor-grab');
        // Reset hasDragged after click dispatch window
        setTimeout(() => {
            hasDragged = false;
        }, 50);
    };

    const onWheel = (e) => {
        if (Math.abs(e.deltaY) > 0) {
            e.preventDefault();
            scrollContainer.scrollLeft += (e.deltaY > 0 ? 60 : -60);
        }
    };

    scrollContainer.addEventListener('mousedown', onMouseDown);
    window.addEventListener('mousemove', onMouseMove);
    window.addEventListener('mouseup', onMouseUp);
    scrollContainer.addEventListener('wheel', onWheel, {passive: false});

    // Store cleanup method for SPA navigations
    scrollContainer._servicesCleanup = () => {
        scrollContainer.removeEventListener('mousedown', onMouseDown);
        window.removeEventListener('mousemove', onMouseMove);
        window.removeEventListener('mouseup', onMouseUp);
        scrollContainer.removeEventListener('wheel', onWheel);
    };
}

// 5. Bootstrap Trigger: Works seamlessly on direct page load & SPA in-frame navigation
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initServicesPage);
} else {
    initServicesPage();
}

// React to in-frame SPA navigation events
document.addEventListener('mobile:navigated', () => {
    if (window.location.pathname.includes('/services')) {
        initServicesPage();
    }
});
