/**
 * ==============================================================================
 * 🔔 toastManager.js — Mobile Native-Styled Toast & Alert System
 * ==============================================================================
 *
 * Provides sleek, solid, high-contrast in-app alerts and notifications
 * with 100% opaque background to prevent any background bleed.
 */

import { t } from './i18n.js';

/**
 * Escapes HTML characters in untrusted strings to prevent XSS.
 * @param {any} str
 * @returns {string}
 */
export function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

export function clearToasts() {
    const container = document.getElementById('toast-container');
    if (container) {
        container.innerHTML = '';
    }
}

let lastToastMessage = '';
let lastToastTimestamp = 0;

export function showToast(options, legacyType = 'info', legacyDuration = 3500) {
    // Support string or object signature
    let config;
    if (typeof options === 'string') {
        config = {
            message: options,
            type: typeof legacyType === 'string' ? legacyType : 'info',
            duration: typeof legacyDuration === 'number' ? legacyDuration : 3500,
            title: null,
            icon: null,
        };
    } else {
        config = {
            type: options.type || 'info', // 'success' | 'warning' | 'error' | 'info'
            title: options.title || null,
            message: options.message || '',
            duration: typeof options.duration === 'number' ? options.duration : 3500,
            icon: options.icon || null,
        };
    }

    // Suppress rapid identical toasts within 1500ms to guarantee single alert
    const now = Date.now();
    if (config.message && config.message === lastToastMessage && (now - lastToastTimestamp < 1500)) {
        return;
    }
    // Right after the "no internet" notice, the page's own generic error for the same failure adds nothing.
    if (config.type === 'error' && now - (window.__lastOfflineNoticeAt || 0) < 2500 && config.message !== window.__lastOfflineNoticeMessage) {
        return;
    }
    lastToastMessage = config.message;
    lastToastTimestamp = now;

    // Dismiss any previously showing toast immediately to avoid multiple stacked banners
    clearToasts();

    // Find or create toast container inside the mobile frame with highest z-index
    let container = document.getElementById('toast-container');
    if (!container) {
        const mobileShell = document.querySelector('.relative.w-full.sm\\:w-\\[412px\\]') || document.body;
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'absolute top-12 left-3 right-3 z-[100] pointer-events-none flex flex-col gap-2 items-center';
        mobileShell.appendChild(container);
    }

    // Type configuration & theme tokens (100% Solid Opaque Backgrounds)
    const typeThemes = {
        success: {
            border: 'border-emerald-500/60 dark:border-emerald-500/70',
            iconBg: 'bg-emerald-500 text-white',
            titleColor: 'text-emerald-700 dark:text-emerald-400',
            icon: 'check_circle',
            titleDefault: () => t('common.success', 'تم بنجاح'),
        },
        warning: {
            border: 'border-amber-500/60 dark:border-amber-500/70',
            iconBg: 'bg-amber-500 text-white',
            titleColor: 'text-amber-700 dark:text-amber-400',
            icon: 'warning',
            titleDefault: () => t('common.warning', 'تنبيه'),
        },
        error: {
            border: 'border-rose-500/60 dark:border-rose-500/70',
            iconBg: 'bg-rose-500 text-white',
            titleColor: 'text-rose-700 dark:text-rose-400',
            icon: 'error',
            titleDefault: () => t('common.toast_error', 'خطأ'),
        },
        info: {
            border: 'border-clinic-primary/60 dark:border-clinic-primary/70',
            iconBg: 'bg-clinic-primary text-white',
            titleColor: 'text-clinic-primary',
            icon: 'info',
            titleDefault: () => t('common.info', 'معلومة'),
        }
    };

    const theme = typeThemes[config.type] || typeThemes.info;
    const toastIcon = config.icon || theme.icon;
    const defaultTitle = typeof theme.titleDefault === 'function' ? theme.titleDefault() : theme.titleDefault;
    const toastTitle = config.title || defaultTitle;
    const closeAriaLabel = t('common.close_alert', 'إغلاق التنبيه');

    // Build Toast Element with 100% Solid Opaque Background and elevated shadow
    const toast = document.createElement('div');
    toast.className = `w-full max-w-[370px] bg-white dark:bg-slate-900 border-2 ${theme.border} rounded-2xl p-3.5 shadow-[0_20px_50px_-5px_rgba(0,0,0,0.4)] flex items-start gap-3 pointer-events-auto transform -translate-y-4 opacity-0 transition-all duration-300 ease-out select-none z-[100]`;

    toast.innerHTML = `
        <div class="w-8 h-8 rounded-xl ${theme.iconBg} flex items-center justify-center shrink-0 shadow-xs mt-0.5">
            <span class="material-symbols-outlined text-[18px]">${toastIcon}</span>
        </div>
        <div class="flex-1 min-w-0 pr-0.5">
            <h4 class="toast-title text-xs font-black ${theme.titleColor} leading-tight"></h4>
            <p class="toast-message text-[11px] text-slate-700 dark:text-slate-200 font-semibold mt-1 leading-relaxed"></p>
        </div>
        <button type="button" aria-label="${closeAriaLabel}" class="toast-close-btn w-6 h-6 rounded-full hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 flex items-center justify-center transition-colors shrink-0 cursor-pointer">
            <span class="material-symbols-outlined text-[15px]">close</span>
        </button>
    `;

    const titleEl = toast.querySelector('.toast-title');
    const msgEl = toast.querySelector('.toast-message');
    if (titleEl) titleEl.textContent = toastTitle;
    if (msgEl) msgEl.textContent = config.message;

    container.appendChild(toast);

    // Trigger Entrance Animation
    requestAnimationFrame(() => {
        toast.classList.remove('-translate-y-4', 'opacity-0');
        toast.classList.add('translate-y-0', 'opacity-100');
    });

    let dismissTimer = null;

    function dismissToast() {
        if (dismissTimer) clearTimeout(dismissTimer);
        toast.classList.remove('translate-y-0', 'opacity-100');
        toast.classList.add('-translate-y-4', 'opacity-0');
        setTimeout(() => {
            if (toast.parentElement) {
                toast.remove();
            }
        }, 300);
    }

    // Auto dismiss
    if (config.duration > 0) {
        dismissTimer = setTimeout(dismissToast, config.duration);
    }

    // Dismiss on click anywhere on toast or close button
    toast.addEventListener('click', dismissToast);
    const closeBtn = toast.querySelector('.toast-close-btn');
    if (closeBtn) {
        closeBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            dismissToast();
        });
    }
}
