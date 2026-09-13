/**
 * ==============================================================================
 * 🩺 servicesPage.js — Clinic Services & Packages Screen Orchestrator
 * ==============================================================================
 */

import {initTheme} from '../services/themeManager.js';
import {initDrawer} from '../services/drawerManager.js';
import {initSimulatorClock} from '../services/simulatorClock.js';
import {initServiceModal} from '../services/serviceModalManager.js';

document.addEventListener('DOMContentLoaded', () => {
    // 1. Initialize Theme, Navigation Drawer & Simulator Clock
    initTheme();
    initDrawer();
    initSimulatorClock();

    // 2. Initialize Service Details Bottom Sheet Modal
    initServiceModal();

    // 3. Category Filter Chips Controller
    const filterButtons = document.querySelectorAll('.service-filter-btn');
    const serviceCards = document.querySelectorAll('[data-service-card]');

    if (filterButtons.length && serviceCards.length) {
        filterButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const targetFilter = btn.dataset.filter || 'all';

                // Update Active Tab Styling
                filterButtons.forEach(b => {
                    if (b === btn) {
                        b.className = 'service-filter-btn shrink-0 px-4 py-2 rounded-xl text-xs font-bold transition-all shadow-2xs active:scale-95 bg-clinic-primary text-white border-transparent cursor-pointer';
                    } else {
                        b.className = 'service-filter-btn shrink-0 px-4 py-2 rounded-xl text-xs font-bold transition-all shadow-2xs active:scale-95 bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-primary hover:border-clinic-primary/40 cursor-pointer';
                    }
                });

                // Filter Cards
                serviceCards.forEach(card => {
                    const cardCategory = card.dataset.category || '';
                    if (targetFilter === 'all' || cardCategory === targetFilter) {
                        card.classList.remove('hidden');
                    } else {
                        card.classList.add('hidden');
                    }
                });
            });
        });
    }

    // 4. Horizontal Drag-to-Scroll & Mouse-Wheel Navigation for Category Chips
    const scrollContainer = document.getElementById('category-filters-container');
    if (scrollContainer) {
        let isDown = false;
        let startX = 0;
        let initialScroll = 0;
        let isDragging = false;

        // Mouse Dragging
        scrollContainer.addEventListener('mousedown', (e) => {
            isDown = true;
            isDragging = false;
            startX = e.pageX - scrollContainer.offsetLeft;
            initialScroll = scrollContainer.scrollLeft;
            scrollContainer.classList.add('cursor-grabbing');
            scrollContainer.classList.remove('cursor-grab');
        });

        window.addEventListener('mouseup', () => {
            if (isDown) {
                isDown = false;
                scrollContainer.classList.remove('cursor-grabbing');
                scrollContainer.classList.add('cursor-grab');
                setTimeout(() => { isDragging = false; }, 50);
            }
        });

        scrollContainer.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - scrollContainer.offsetLeft;
            const walk = (x - startX) * 1.5;
            if (Math.abs(walk) > 3) {
                isDragging = true;
            }
            scrollContainer.scrollLeft = initialScroll - walk;
        });

        // Mouse Wheel Horizontal Scroll
        scrollContainer.addEventListener('wheel', (e) => {
            if (Math.abs(e.deltaY) > 0) {
                e.preventDefault();
                scrollContainer.scrollLeft += (e.deltaY > 0 ? 60 : -60);
            }
        }, { passive: false });

        // Prevent tab activation if user was dragging horizontally
        scrollContainer.addEventListener('click', (e) => {
            if (isDragging) {
                e.preventDefault();
                e.stopImmediatePropagation();
            }
        }, true);
    }
});
