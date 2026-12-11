/**
 * App-styled picker for every <select> in the mobile app.
 *
 * Tapping a select box used to open the phone's own grey picker, which looks nothing like
 * the app. This opens a bottom sheet in the app's design instead. The real <select> still
 * holds the value: picking an option sets it and fires the usual input/change events, so
 * forms, Alpine bindings and page scripts keep working unchanged.
 *
 * A select is left alone when it is disabled, `multiple`, shown as a list (size > 1), or
 * marked with data-native-select.
 */

import { t } from './i18n.js';

let openState = null;

function isEnhanceable(select) {
    return select instanceof HTMLSelectElement
        && !select.disabled
        && !select.multiple
        && !(select.size > 1)
        && !select.hasAttribute('data-native-select')
        && !select.closest('[data-native-select]');
}

function labelFor(select) {
    if (select.dataset.sheetTitle) return select.dataset.sheetTitle;
    if (select.id) {
        const label = document.querySelector(`label[for="${CSS.escape(select.id)}"]`);
        if (label && label.textContent.trim()) return label.textContent.replace(/[*:]\s*$/, '').trim();
    }
    const wrapping = select.closest('label');
    if (wrapping) {
        const text = [...wrapping.childNodes]
            .filter((n) => n.nodeType === Node.TEXT_NODE || (n.nodeType === Node.ELEMENT_NODE && n !== select && !n.contains(select)))
            .map((n) => n.textContent)
            .join(' ')
            .trim();
        if (text) return text.replace(/[*:]\s*$/, '').trim();
    }
    return select.getAttribute('aria-label') || '';
}

function sheetHost() {
    // Inside the phone frame on desktop, the whole screen on a phone.
    // Same container as the toasts, so the sheet also covers the header and bottom bar.
    const toastHost = document.getElementById('toast-container')?.parentElement;
    const viewport = document.getElementById('mobile-main-viewport');
    return toastHost || viewport?.parentElement || document.body;
}

function closeSheet(restoreFocus = true) {
    if (!openState) return;
    const { root, select, onKey } = openState;
    openState = null;
    document.removeEventListener('keydown', onKey, true);
    root.querySelector('[data-sheet-panel]')?.classList.add('translate-y-full');
    root.querySelector('[data-sheet-backdrop]')?.classList.add('opacity-0');
    setTimeout(() => root.remove(), 200);
    if (restoreFocus) {
        try { select.focus({ preventScroll: true }); } catch (e) { /* ignore */ }
    }
}

function choose(select, value) {
    if (select.value !== value) {
        select.value = value;
        select.dispatchEvent(new Event('input', { bubbles: true }));
        select.dispatchEvent(new Event('change', { bubbles: true }));
    }
    closeSheet();
}

function optionButton(select, option) {
    const selected = option.value === select.value && option.selected;
    const button = document.createElement('button');
    button.type = 'button';
    button.disabled = option.disabled;
    button.dataset.value = option.value;
    button.className = [
        'w-full flex items-center justify-between gap-3 px-4 py-3.5 rounded-2xl text-start text-sm font-bold transition-colors border',
        selected
            ? 'bg-clinic-primary-soft text-clinic-primary border-clinic-primary/30'
            : 'bg-clinic-bg-subtle text-clinic-text border-clinic-border hover:border-clinic-primary/30',
        option.disabled ? 'opacity-40 cursor-not-allowed' : 'cursor-pointer active:scale-[0.99]',
    ].join(' ');

    const text = document.createElement('span');
    text.className = 'min-w-0 flex-1 leading-relaxed';
    text.dir = 'auto';
    text.textContent = option.textContent.trim();
    button.appendChild(text);

    const mark = document.createElement('span');
    mark.className = `material-symbols-outlined text-[20px] shrink-0 ${selected ? 'text-clinic-primary' : 'text-clinic-muted/40'}`;
    mark.textContent = selected ? 'check_circle' : 'radio_button_unchecked';
    button.appendChild(mark);

    if (!option.disabled) {
        button.addEventListener('click', () => choose(select, option.value));
    }
    return button;
}

function openSheet(select) {
    closeSheet(false);

    const rtl = (document.documentElement.getAttribute('dir') || getComputedStyle(select).direction) === 'rtl';
    const root = document.createElement('div');
    root.className = 'absolute inset-0 z-[105] flex items-end justify-center';
    root.dir = rtl ? 'rtl' : 'ltr';
    root.setAttribute('role', 'dialog');
    root.setAttribute('aria-modal', 'true');

    const backdrop = document.createElement('div');
    backdrop.dataset.sheetBackdrop = '';
    backdrop.className = 'absolute inset-0 bg-slate-950/70 backdrop-blur-xs transition-opacity duration-200 opacity-0';
    backdrop.addEventListener('click', () => closeSheet());
    root.appendChild(backdrop);

    const panel = document.createElement('div');
    panel.dataset.sheetPanel = '';
    panel.className = 'relative w-full bg-clinic-card border-t border-clinic-border rounded-t-[2rem] shadow-2xl flex flex-col max-h-[75%] transform transition-transform duration-200 translate-y-full pb-safe-nav';

    const header = document.createElement('div');
    header.className = 'flex items-center justify-between gap-3 px-5 pt-4 pb-3 border-b border-clinic-border/60 shrink-0';
    const title = document.createElement('h3');
    title.className = 'text-sm font-black text-clinic-text min-w-0 flex-1';
    title.textContent = labelFor(select);
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'w-9 h-9 rounded-full bg-clinic-bg-subtle border border-clinic-border text-clinic-muted flex items-center justify-center shrink-0';
    close.setAttribute('aria-label', t('common.close', 'Close'));
    close.innerHTML = '<span class="material-symbols-outlined text-[20px]">close</span>';
    close.addEventListener('click', () => closeSheet());
    header.append(title, close);
    panel.appendChild(header);

    const list = document.createElement('div');
    list.className = 'overflow-y-auto overscroll-contain px-4 py-3 space-y-2';

    const groups = [...select.children];
    groups.forEach((child) => {
        if (child instanceof HTMLOptGroupElement) {
            const heading = document.createElement('div');
            heading.className = 'px-1 pt-2 text-[11px] font-black text-clinic-muted';
            heading.textContent = child.label;
            list.appendChild(heading);
            [...child.children].forEach((opt) => {
                if (opt instanceof HTMLOptionElement && !opt.hidden) list.appendChild(optionButton(select, opt));
            });
        } else if (child instanceof HTMLOptionElement && !child.hidden) {
            list.appendChild(optionButton(select, child));
        }
    });

    // Long lists get a search box.
    if (select.options.length > 8) {
        const searchWrap = document.createElement('div');
        searchWrap.className = 'px-4 pt-3 shrink-0';
        const search = document.createElement('input');
        search.type = 'search';
        search.dir = 'auto';
        search.className = 'w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl px-4 py-3 text-sm text-clinic-text focus:outline-none focus:border-clinic-primary';
        search.placeholder = t('common.search', 'Search');
        search.addEventListener('input', () => {
            const q = search.value.trim().toLowerCase();
            list.querySelectorAll('button[data-value]').forEach((b) => {
                b.classList.toggle('hidden', q !== '' && !b.textContent.toLowerCase().includes(q));
            });
        });
        searchWrap.appendChild(search);
        panel.appendChild(searchWrap);
    }

    panel.appendChild(list);
    root.appendChild(panel);
    sheetHost().appendChild(root);

    const onKey = (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeSheet();
        }
    };
    document.addEventListener('keydown', onKey, true);
    openState = { root, select, onKey };

    requestAnimationFrame(() => {
        backdrop.classList.remove('opacity-0');
        panel.classList.remove('translate-y-full');
        list.querySelector('button[data-value].text-clinic-primary')?.scrollIntoView({ block: 'nearest' });
    });
}

function interceptPointer(event) {
    const select = event.target instanceof Element ? event.target.closest('select') : null;
    if (!select || !isEnhanceable(select)) return;
    // Stops the phone's own picker from opening.
    event.preventDefault();
    if (event.type === 'click') {
        openSheet(select);
    }
}

function interceptKey(event) {
    const select = event.target;
    if (!(select instanceof HTMLSelectElement) || !isEnhanceable(select)) return;
    if ([' ', 'Enter', 'ArrowDown', 'ArrowUp'].includes(event.key) && (event.key !== 'ArrowDown' && event.key !== 'ArrowUp' || event.altKey)) {
        event.preventDefault();
        openSheet(select);
    }
}

export function initSelectSheet() {
    if (window.__dlinicSelectSheet) return;
    window.__dlinicSelectSheet = true;
    document.addEventListener('mousedown', interceptPointer, true);
    document.addEventListener('touchend', (event) => {
        const select = event.target instanceof Element ? event.target.closest('select') : null;
        if (!select || !isEnhanceable(select)) return;
        // touchend + preventDefault stops the native picker and the synthetic click,
        // so open the sheet here.
        event.preventDefault();
        openSheet(select);
    }, { capture: true, passive: false });
    document.addEventListener('click', interceptPointer, true);
    document.addEventListener('keydown', interceptKey, true);
    // A page swap in the app should never leave a sheet open.
    window.addEventListener('popstate', () => closeSheet(false));
    document.addEventListener('mobile:navigated', () => closeSheet(false));
}
