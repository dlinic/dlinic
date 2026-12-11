/**
 * App-styled replacements for the browser's confirm() and alert().
 *
 * The browser box shows the site address ("The page at https://dlinic.tech says") with
 * English OK / CANCEL buttons and looks nothing like the app. These open a bottom sheet in
 * the app's design instead and return a Promise, so callers wait for the answer:
 *
 *   if (!(await appConfirm('حذف التصنيف؟'))) return;
 *   await appAlert('تم الحفظ');
 *
 * Both are also on window (window.appConfirm / window.appAlert) for inline page scripts.
 */

import { t } from './i18n.js';

let openState = null;

function dialogHost() {
    // Same container as the select sheet and toasts: the phone frame on desktop, the screen on a phone.
    const toastHost = document.getElementById('toast-container')?.parentElement;
    const viewport = document.getElementById('mobile-main-viewport');
    return toastHost || viewport?.parentElement || document.body;
}

function close(result) {
    if (!openState) return;
    const { root, resolve, onKey, previousFocus } = openState;
    openState = null;
    document.removeEventListener('keydown', onKey, true);
    root.querySelector('[data-dialog-panel]')?.classList.add('translate-y-full');
    root.querySelector('[data-dialog-backdrop]')?.classList.add('opacity-0');
    setTimeout(() => root.remove(), 200);
    if (previousFocus && typeof previousFocus.focus === 'function') {
        try { previousFocus.focus({ preventScroll: true }); } catch (e) { /* element gone */ }
    }
    resolve(result);
}

function open({ message, title = '', confirmText, cancelText = null, danger = false }) {
    // A second dialog while one is open answers the first with "no".
    if (openState) close(false);

    return new Promise((resolve) => {
        const root = document.createElement('div');
        root.className = 'absolute inset-0 z-[110] flex items-end justify-center';
        root.setAttribute('role', 'alertdialog');
        root.setAttribute('aria-modal', 'true');
        root.dataset.appDialog = '';

        const backdrop = document.createElement('div');
        backdrop.dataset.dialogBackdrop = '';
        backdrop.className = 'absolute inset-0 bg-slate-950/70 backdrop-blur-xs transition-opacity duration-200 opacity-0';

        const panel = document.createElement('div');
        panel.dataset.dialogPanel = '';
        panel.className = 'relative w-full bg-clinic-card border-t border-clinic-border rounded-t-[2rem] shadow-2xl transform transition-transform duration-200 translate-y-full pb-safe-nav';

        const body = document.createElement('div');
        body.className = 'px-5 pt-5 pb-3 space-y-2 text-start';

        if (title) {
            const heading = document.createElement('h3');
            heading.className = 'text-sm font-black text-clinic-text';
            heading.textContent = title;
            body.appendChild(heading);
        }

        const text = document.createElement('p');
        text.className = `${title ? 'text-xs text-clinic-muted font-bold' : 'text-sm text-clinic-text font-black'} leading-relaxed whitespace-pre-line`;
        text.textContent = String(message ?? '');
        body.appendChild(text);

        const actions = document.createElement('div');
        actions.className = 'flex items-center gap-2 px-5 pt-2 pb-5';

        const confirmBtn = document.createElement('button');
        confirmBtn.type = 'button';
        confirmBtn.dataset.dialogConfirm = '';
        confirmBtn.className = [
            'flex-1 py-3 rounded-2xl text-xs font-black text-white shadow-sm active:scale-[0.98] transition-all cursor-pointer',
            danger ? 'bg-rose-600 hover:bg-rose-700' : 'bg-clinic-primary hover:bg-clinic-primary-hover',
        ].join(' ');
        confirmBtn.textContent = confirmText;
        confirmBtn.addEventListener('click', () => close(true));

        if (cancelText) {
            const cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.dataset.dialogCancel = '';
            cancelBtn.className = 'flex-1 py-3 rounded-2xl text-xs font-black bg-clinic-bg-subtle border border-clinic-border text-clinic-text active:scale-[0.98] transition-all cursor-pointer';
            cancelBtn.textContent = cancelText;
            cancelBtn.addEventListener('click', () => close(false));
            actions.append(confirmBtn, cancelBtn);
        } else {
            actions.append(confirmBtn);
        }

        // Tapping outside cancels a question and closes a notice.
        backdrop.addEventListener('click', () => close(!cancelText));

        panel.append(body, actions);
        root.append(backdrop, panel);
        dialogHost().appendChild(root);

        const onKey = (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                close(!cancelText);
            }
        };
        document.addEventListener('keydown', onKey, true);

        openState = { root, resolve, onKey, previousFocus: document.activeElement };

        requestAnimationFrame(() => {
            backdrop.classList.remove('opacity-0');
            panel.classList.remove('translate-y-full');
            // No focus on a field, so the keyboard stays down; the button is ready for Enter.
            try { confirmBtn.focus({ preventScroll: true }); } catch (e) { /* ignore */ }
        });
    });
}

/** Ask a yes/no question. Resolves true on confirm, false on cancel, Escape or a tap outside. */
export function appConfirm(message, options = {}) {
    return open({
        message,
        title: options.title || '',
        confirmText: options.confirmText || t('common.confirm', 'تأكيد'),
        cancelText: options.cancelText || t('common.cancel', 'إلغاء'),
        danger: options.danger ?? false,
    });
}

/** Show a notice with one button. Resolves when it is closed. */
export function appAlert(message, options = {}) {
    return open({
        message,
        title: options.title || '',
        confirmText: options.buttonText || t('common.close', 'إغلاق'),
        cancelText: null,
    }).then(() => undefined);
}

/**
 * Confirm before a form submits: <form data-app-confirm="رسالة" data-app-confirm-danger>.
 * Replaces onsubmit="return confirm(...)" so forms keep working with the app's dialog.
 */
function onConfirmFormSubmit(event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-app-confirm')) return;
    if (form.dataset.appConfirmed === '1') {
        delete form.dataset.appConfirmed;
        return;
    }
    event.preventDefault();
    event.stopImmediatePropagation();
    const submitter = event.submitter || null;
    appConfirm(form.getAttribute('data-app-confirm'), {
        danger: form.hasAttribute('data-app-confirm-danger'),
    }).then((ok) => {
        if (!ok) return;
        form.dataset.appConfirmed = '1';
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit(submitter && form.contains(submitter) ? submitter : undefined);
        } else {
            form.submit();
        }
    });
}

export function initAppDialog() {
    if (typeof window === 'undefined') return;
    window.appConfirm = appConfirm;
    window.appAlert = appAlert;
    if (!window.__appDialogFormHook) {
        window.__appDialogFormHook = true;
        document.addEventListener('submit', onConfirmFormSubmit, true);
    }
}
