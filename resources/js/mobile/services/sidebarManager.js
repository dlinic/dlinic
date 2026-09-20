/**
 * ==============================================================================
 * 🖥️ sidebarManager.js — Desktop Screens Sidebar Controller
 * ==============================================================================
 *
 * Manages accordion collapse/expand and real-time screen search filtering
 * using document-level event delegation so that SPA DOM swaps never break
 * interactivity.
 */

let initialized = false;

export function initDesktopSidebar() {
    if (initialized || typeof document === 'undefined') return;
    initialized = true;

    // 1. Accordion Toggle via Global Click Delegation
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.desktop-section-btn');
        if (!btn) return;
        e.preventDefault();

        const group = btn.closest('.desktop-section-group');
        if (!group) return;

        const content = group.querySelector('.desktop-section-content');
        const chevron = group.querySelector('.desktop-section-chevron');
        if (!content) return;

        if (content.classList.contains('hidden')) {
            content.classList.remove('hidden');
            if (chevron) chevron.classList.add('rotate-180');
        } else {
            content.classList.add('hidden');
            if (chevron) chevron.classList.remove('rotate-180');
        }
    });

    // 2. Real-time Search Filter via Global Input Delegation
    document.addEventListener('input', (e) => {
        if (e.target && e.target.id === 'desktop-screens-search') {
            const query = e.target.value.trim().toLowerCase();
            document.querySelectorAll('.desktop-section-group').forEach(group => {
                let matchCount = 0;
                const items = group.querySelectorAll('.desktop-screen-item');
                const content = group.querySelector('.desktop-section-content');
                const chevron = group.querySelector('.desktop-section-chevron');

                items.forEach(item => {
                    const text = (item.getAttribute('data-screen-name') || '').toLowerCase();
                    if (!query || text.includes(query)) {
                        item.classList.remove('hidden');
                        matchCount++;
                    } else {
                        item.classList.add('hidden');
                    }
                });

                if (query) {
                    if (matchCount > 0) {
                        group.classList.remove('hidden');
                        if (content) content.classList.remove('hidden');
                        if (chevron) chevron.classList.add('rotate-180');
                    } else {
                        group.classList.add('hidden');
                    }
                } else {
                    group.classList.remove('hidden');
                }
            });
        }
    });
}
