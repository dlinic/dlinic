/**
 * ==============================================================================
 * 🔔 toastManager.js — Mobile Native-Styled Toast & Alert System
 * ==============================================================================
 *
 * Provides sleek, animated, in-app alerts and notifications matching the clinic's
 * design system (replacing native browser alerts).
 */

export function clearToasts() {
    const container = document.getElementById('toast-container');
    if (container) {
        container.innerHTML = '';
    }
}

export function showToast(options) {
    // Support string or object signature
    const config = typeof options === 'string' 
        ? { message: options, type: 'info' } 
        : {
            type: options.type || 'info', // 'success' | 'warning' | 'error' | 'info'
            title: options.title || null,
            message: options.message || '',
            duration: options.duration || 4000,
            icon: options.icon || null,
        };

    // Find or create toast container inside the mobile frame with highest z-index
    let container = document.getElementById('toast-container');
    if (!container) {
        const mobileShell = document.querySelector('.relative.w-full.sm\\:w-\\[412px\\]') || document.body;
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'absolute top-12 left-3 right-3 z-[100] pointer-events-none flex flex-col gap-2 items-center';
        mobileShell.appendChild(container);
    }

    // Limit maximum stacked toasts to 2 to prevent screen clutter
    if (container.children.length >= 2) {
        container.firstElementChild.remove();
    }

    // Type configuration & theme tokens
    const typeThemes = {
        success: {
            bg: 'bg-emerald-500/15 border-emerald-500/30 text-emerald-950 dark:text-emerald-100',
            iconBg: 'bg-emerald-500 text-white',
            icon: 'check_circle',
            titleDefault: 'تم بنجاح',
        },
        warning: {
            bg: 'bg-amber-500/15 border-amber-500/30 text-amber-950 dark:text-amber-100',
            iconBg: 'bg-amber-500 text-white',
            icon: 'warning',
            titleDefault: 'تنبيه',
        },
        error: {
            bg: 'bg-rose-500/15 border-rose-500/30 text-rose-950 dark:text-rose-100',
            iconBg: 'bg-rose-500 text-white',
            icon: 'error',
            titleDefault: 'خطأ',
        },
        info: {
            bg: 'bg-sky-500/15 border-sky-500/30 text-sky-950 dark:text-sky-100',
            iconBg: 'bg-clinic-primary text-white',
            icon: 'info',
            titleDefault: 'معلومة',
        }
    };

    const theme = typeThemes[config.type] || typeThemes.info;
    const toastIcon = config.icon || theme.icon;
    const toastTitle = config.title || theme.titleDefault;

    // Build Toast Element with elevated shadow & backdrop
    const toast = document.createElement('div');
    toast.className = `w-full max-w-[370px] ${theme.bg} bg-clinic-card border rounded-2xl p-3 shadow-[0_15px_35px_-5px_rgba(0,0,0,0.35)] flex items-start gap-2.5 pointer-events-auto transform -translate-y-4 opacity-0 transition-all duration-300 ease-out select-none z-[100]`;

    toast.innerHTML = `
        <div class="w-8 h-8 rounded-xl ${theme.iconBg} flex items-center justify-center shrink-0 shadow-xs mt-0.5">
            <span class="material-symbols-outlined text-[17px]">${toastIcon}</span>
        </div>
        <div class="flex-1 min-w-0 pr-0.5">
            <h4 class="text-xs font-black text-clinic-text leading-tight">${toastTitle}</h4>
            <p class="text-[11px] text-clinic-muted font-medium mt-0.5 leading-relaxed">${config.message}</p>
        </div>
        <button type="button" aria-label="إغلاق التنبيه" class="toast-close-btn w-6 h-6 rounded-full hover:bg-black/5 dark:hover:bg-white/10 text-clinic-muted flex items-center justify-center transition-colors shrink-0 cursor-pointer">
            <span class="material-symbols-outlined text-[14px]">close</span>
        </button>
    `;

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

    // Manual close button
    const closeBtn = toast.querySelector('.toast-close-btn');
    if (closeBtn) {
        closeBtn.addEventListener('click', dismissToast);
    }
}
