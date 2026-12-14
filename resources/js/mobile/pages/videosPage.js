/**
 * The patient's page of the clinic's videos: category filter, "عرض المزيد", views and likes.
 * The first page comes with the screen; more pages (and a category's own list) are
 * fetched from /mobile/videos/more as ready-made cards.
 */
import { initTheme } from '../services/themeManager.js';
import { initDrawer } from '../services/drawerManager.js';
import { initVideoLikesAndViews } from '../services/clinicMedia.js';

let currentCategory = '';

function moreButton() {
    return document.getElementById('videos-more');
}

async function fetchPage(page, category) {
    const btn = moreButton();
    const url = new URL(btn.dataset.url, window.location.origin);
    url.searchParams.set('page', String(page));
    if (category) url.searchParams.set('category', category);
    else url.searchParams.delete('category');
    const res = await fetch(url.toString(), {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });
    if (!res.ok) throw new Error(String(res.status));
    return res.json();
}

/** Adds the cards to the list (or replaces it) and wires their likes and views. */
function placeCards(html, replace) {
    const list = document.getElementById('video-list');
    if (!list) return;
    const holder = document.createElement('div');
    holder.innerHTML = html;
    const cards = Array.from(holder.children);
    if (replace) list.replaceChildren();
    const seen = new Set(Array.from(list.querySelectorAll('[data-video-card]')).map((c) => c.id));
    cards.forEach((card) => {
        if (card.id && seen.has(card.id)) return;
        list.appendChild(card);
        initVideoLikesAndViews(card);
    });
}

function setMore(data) {
    const btn = moreButton();
    btn.classList.toggle('hidden', !data.has_more);
    if (data.next_page) btn.dataset.nextPage = String(data.next_page);
}

function showError() {
    const message = moreButton()?.dataset.error || '';
    if (typeof window.showToast === 'function') window.showToast(message, 'error');
}

async function loadInto(page, replace) {
    const btn = moreButton();
    if (!btn || btn.dataset.loading === '1') return;
    btn.dataset.loading = '1';
    btn.disabled = true;
    btn.classList.add('opacity-60');
    try {
        const data = await fetchPage(page, currentCategory);
        placeCards(data.html || '', replace);
        setMore(data);
    } catch {
        showError();
    } finally {
        btn.dataset.loading = '';
        btn.disabled = false;
        btn.classList.remove('opacity-60');
    }
}

function initLoadMore() {
    moreButton()?.addEventListener('click', () => loadInto(Number(moreButton().dataset.nextPage || 2), false));
}

function initCategoryFilter() {
    const buttons = document.querySelectorAll('[data-video-filter]');
    buttons.forEach((btn) => btn.addEventListener('click', () => {
        const id = btn.dataset.videoFilter;
        if (id === currentCategory) return;
        buttons.forEach((b) => b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'));
        currentCategory = id;
        // The category's own first page from the server: older videos of it are not
        // hidden behind "عرض المزيد" of the full list.
        if (moreButton()) {
            loadInto(1, true);
            return;
        }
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
    initLoadMore();
    focusLinkedVideo();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
