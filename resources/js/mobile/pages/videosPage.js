/**
 * The patient's page of the clinic's videos: category filter, views and likes.
 */
import { initTheme } from '../services/themeManager.js';
import { initDrawer } from '../services/drawerManager.js';
import { initVideoLikesAndViews } from '../services/clinicMedia.js';

function initCategoryFilter() {
    const buttons = document.querySelectorAll('[data-video-filter]');
    buttons.forEach((btn) => btn.addEventListener('click', () => {
        const id = btn.dataset.videoFilter;
        buttons.forEach((b) => b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'));
        document.querySelectorAll('[data-video-card]').forEach((card) => {
            card.classList.toggle('hidden', id !== '' && card.dataset.category !== id);
        });
    }));
}

function focusLinkedVideo() {
    const id = new URLSearchParams(window.location.search).get('video');
    if (id) document.getElementById(`video-${id}`)?.scrollIntoView({ block: 'start' });
}

function init() {
    initTheme();
    initDrawer();
    initVideoLikesAndViews();
    initCategoryFilter();
    focusLinkedVideo();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
