/**
 * ==============================================================================
 * 🚀 onboardingPage.js — Mobile Onboarding & Welcome Screen Controller
 * ==============================================================================
 *
 * Controls dynamic interactive slides, pagination dots, touch swipes, and navigation.
 * Supports 0, 1, or N slides smoothly with neutral fallback and dynamic API feeds.
 */

import {initTheme, toggleThemeMode} from '../services/themeManager.js';
import {initSimulatorClock} from '../services/simulatorClock.js';
import {getAuthToken, fetchClinicConfig, STORAGE_KEYS, isPositiveInteger} from '../services/apiService.js';
import {t, isRtl} from '../services/i18n.js';

let currentSlide = 0;
let totalSlides = 0;
let autoTimer = null;

export function initOnboardingPage() {
    // 1. Guard Check: If already authenticated, forward to active doctor screen
    if (getAuthToken()) {
        window.location.href = '/mobile/active-doctor';
        return;
    }

    // 2. Guard Check: If user has already seen onboarding and not forced, forward to login screen
    const urlParams = new URLSearchParams(window.location.search);
    if (localStorage.getItem('myclinic_has_seen_onboarding') === 'true' && !urlParams.has('force')) {
        window.location.href = '/mobile/login';
        return;
    }

    // 3. Mark seen on clicking any CTA or Skip button
    document.querySelectorAll('a[href*="/mobile/register"], a[href*="/mobile/login"], a[href*="/mobile/auth-welcome"]').forEach(btn => {
        btn.addEventListener('click', () => {
            localStorage.setItem('myclinic_has_seen_onboarding', 'true');
            try {
                document.cookie = 'myclinic_has_seen_onboarding=1; path=/; max-age=31536000';
            } catch (_) {
            }
        });
    });

    // 4. Initialize Simulator Phone Header Clock & Theme
    initSimulatorClock();
    initTheme();
    setupThemeToggleButton();

    // 5. Initialize Slider Engine with initial DOM state
    initOnboardingSlider();

    // 6. Dynamic Active Workspace Resolver & Optional Custom Slides Feed
    syncOnboardingClinicBranding();
}

/**
 * Synchronizes clinic branding and optional custom onboarding slides if explicit clinic context exists.
 */
export async function syncOnboardingClinicBranding() {
    const rootEl = document.getElementById('onboarding-page-root');
    const urlParams = new URLSearchParams(window.location.search);
    const rawId = urlParams.get('clinic_id')
        || (rootEl?.dataset?.clinicId ?? null)
        || localStorage.getItem(STORAGE_KEYS.CLINIC_ID);

    const statusContainer = document.getElementById('onboarding-status-container');

    if (!rawId) {
        return;
    }

    if (!isPositiveInteger(rawId)) {
        if (statusContainer) {
            statusContainer.innerHTML = `
                <div class="p-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-semibold flex items-center justify-between gap-2">
                    <span class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-rose-600">error</span>
                        <span>${t('onboarding.invalid_clinic_id', 'معرف العيادة غير صحيح.')}</span>
                    </span>
                    <a href="/mobile/workspaces" class="text-xs font-bold underline hover:opacity-80">${t('onboarding.choose_clinic', 'اختيار عيادة')}</a>
                </div>
            `;
            statusContainer.classList.remove('hidden');
        }
        return;
    }

    try {
        if (statusContainer) {
            statusContainer.innerHTML = `
                <div class="p-2 rounded-xl bg-clinic-primary-light text-clinic-primary text-xs font-semibold flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-[15px] animate-spin">progress_activity</span>
                    <span>${t('onboarding.loading_clinic_data', 'جاري تحميل بيانات العيادة...')}</span>
                </div>
            `;
            statusContainer.classList.remove('hidden');
        }

        const res = await fetchClinicConfig({clinic_id: rawId});
        const clinic = res?.clinic || res?.data?.clinic;

        if (statusContainer) {
            statusContainer.classList.add('hidden');
            statusContainer.innerHTML = '';
        }

        if (clinic) {
            const headerTitle = document.querySelector('header h1');
            const drPrefix = t('common.dr_prefix', 'د.');
            const clinicPrefix = t('common.clinic_prefix', 'عيادة');
            const displayName = clinic.name || (clinic.doctor_name ? `${drPrefix} ${clinic.doctor_name}` : null);
            if (headerTitle && displayName) {
                headerTitle.textContent = `${clinicPrefix} ${displayName}`;
            }

            // Check if backend payload provides custom onboarding slides
            const dynamicSlides = res?.onboarding_slides
                || res?.data?.onboarding_slides
                || clinic?.onboarding_slides
                || res?.app_config?.onboarding_slides;

            if (dynamicSlides && Array.isArray(dynamicSlides)) {
                renderDynamicSlides(dynamicSlides);
            }
        }
    } catch (e) {
        if (statusContainer) {
            const isNotFound = e.response?.status === 404;
            const isInvalid = e.response?.status === 422;
            const msg = isNotFound
                ? t('onboarding.clinic_not_found', 'العيادة المحددة غير موجودة أو غير نشطة.')
                : (isInvalid
                    ? t('onboarding.invalid_clinic_id', 'معرف العيادة غير صالح.')
                    : t('onboarding.load_failed', 'تعذر تحميل بيانات العيادة.'));

            statusContainer.innerHTML = `
                <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200 text-xs font-semibold flex items-center justify-between gap-2">
                    <span class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-amber-600">warning</span>
                        <span>${msg}</span>
                    </span>
                    <a href="/mobile/workspaces" class="text-xs font-bold underline hover:opacity-80">${t('onboarding.choose_clinic', 'اختيار عيادة')}</a>
                </div>
            `;
            statusContainer.classList.remove('hidden');
        }
    }
}

/**
 * Dynamically renders slides and re-indexes dots without remote dependencies.
 * @param {Array<Object>} slides
 */
export function renderDynamicSlides(slides) {
    const container = document.getElementById('onboarding-slides-container');
    const dotsContainer = document.getElementById('onboarding-dots-container');
    if (!container) return;

    container.innerHTML = '';

    if (!Array.isArray(slides) || slides.length === 0) {
        container.innerHTML = `
            <div class="w-full flex flex-col items-center justify-center text-center p-8 text-clinic-muted text-xs font-medium" id="onboarding-no-slides">
                <div class="w-16 h-16 rounded-2xl bg-clinic-card text-clinic-primary flex items-center justify-center shadow-md border border-clinic-primary/20 mb-3">
                    <span class="material-symbols-outlined text-[32px]">local_hospital</span>
                </div>
                <span>${t('onboarding.welcome_platform', 'مرحباً بك في المنظومة الطبية الموحدة')}</span>
            </div>
        `;
        if (dotsContainer) dotsContainer.classList.add('hidden');
        initOnboardingSlider();
        return;
    }

    slides.forEach((slide, index) => {
        const slideEl = document.createElement('div');
        slideEl.className = 'w-full flex-shrink-0 flex flex-col items-center justify-center text-center space-y-5 px-2';
        slideEl.setAttribute('data-slide-index', index);

        // Visual frame
        const visualWrapper = document.createElement('div');
        visualWrapper.className = 'relative flex items-center justify-center';

        const glow = document.createElement('div');
        glow.className = 'absolute -inset-3 bg-clinic-primary/15 rounded-[36px] blur-2xl pointer-events-none';
        visualWrapper.appendChild(glow);

        const card = document.createElement('div');
        card.className = 'relative w-56 h-56 sm:w-64 sm:h-64 rounded-[32px] p-2 bg-gradient-to-b from-clinic-primary/20 via-clinic-card to-clinic-bg-subtle border border-clinic-primary/25 shadow-xl shadow-clinic-primary/15 flex items-center justify-center';

        if (slide.image) {
            const inner = document.createElement('div');
            inner.className = 'w-full h-full rounded-[24px] overflow-hidden bg-clinic-bg shadow-inner';
            const img = document.createElement('img');
            img.src = slide.image;
            img.alt = slide.featureName || t('onboarding.slide_alt', 'شريحة تعريفية');
            img.className = 'w-full h-full object-cover rounded-[24px]';
            inner.appendChild(img);
            card.appendChild(inner);
        } else {
            const inner = document.createElement('div');
            inner.className = 'w-full h-full rounded-[24px] bg-gradient-to-b from-clinic-primary/10 via-clinic-card to-clinic-bg-subtle border border-clinic-primary/20 flex flex-col items-center justify-center p-6 text-center space-y-3 shadow-inner';

            const iconBox = document.createElement('div');
            iconBox.className = 'w-16 h-16 rounded-2xl bg-clinic-card text-clinic-primary flex items-center justify-center shadow-md shadow-clinic-primary/10 border border-clinic-primary/20';
            const iconSpan = document.createElement('span');
            iconSpan.className = 'material-symbols-outlined text-[36px]';
            iconSpan.textContent = slide.icon || 'health_and_safety';
            iconBox.appendChild(iconSpan);
            inner.appendChild(iconBox);

            if (slide.featureName) {
                const badge = document.createElement('span');
                badge.className = 'text-xs font-bold text-clinic-primary px-3 py-1 rounded-full bg-clinic-primary-soft';
                badge.textContent = slide.featureName;
                inner.appendChild(badge);
            }
            card.appendChild(inner);
        }
        visualWrapper.appendChild(card);
        slideEl.appendChild(visualWrapper);

        // Text wrapper
        const textWrapper = document.createElement('div');
        textWrapper.className = 'space-y-2 max-w-[330px] px-1';

        const h2 = document.createElement('h2');
        h2.className = 'text-lg sm:text-xl font-black text-clinic-text leading-snug tracking-tight';
        h2.textContent = slide.title || '';
        textWrapper.appendChild(h2);

        if (slide.description) {
            const p = document.createElement('p');
            p.className = 'text-xs text-clinic-muted font-medium leading-relaxed';
            p.textContent = slide.description;
            textWrapper.appendChild(p);
        }
        slideEl.appendChild(textWrapper);
        container.appendChild(slideEl);
    });

    // Rebuild pagination dots
    if (dotsContainer) {
        dotsContainer.innerHTML = '';
        if (slides.length > 1) {
            dotsContainer.classList.remove('hidden');
            for (let i = 0; i < slides.length; i++) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('data-dot-index', i);
                btn.setAttribute('aria-label', `${t('common.next', 'الانتقال للشريحة')} ${i + 1}`);
                btn.className = `transition-all duration-300 rounded-full ${i === 0 ? 'w-6 h-2 bg-clinic-primary' : 'w-2 h-2 bg-clinic-border hover:bg-clinic-muted/50'} cursor-pointer`;
                dotsContainer.appendChild(btn);
            }
        } else {
            dotsContainer.classList.add('hidden');
        }
    }

    initOnboardingSlider();
}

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

    updateIcon();

    toggleBtn.addEventListener('click', () => {
        toggleThemeMode();
        updateIcon();
    });
}

/**
 * Sets up slider navigation, dot indicators, and touch swipe gestures dynamically.
 */
export function initOnboardingSlider() {
    const container = document.getElementById('onboarding-slides-container');
    const dotsContainer = document.getElementById('onboarding-dots-container');
    if (!container) return;

    // Reset previous timer if active
    if (autoTimer) {
        clearInterval(autoTimer);
        autoTimer = null;
    }

    const slideEls = container.querySelectorAll('[data-slide-index]');
    totalSlides = slideEls.length;
    currentSlide = 0;

    // 0 Slides Case
    if (totalSlides === 0) {
        if (dotsContainer) dotsContainer.classList.add('hidden');
        container.style.transform = 'translateX(0%)';
        return;
    }

    // 1 Slide Case
    if (totalSlides === 1) {
        if (dotsContainer) dotsContainer.classList.add('hidden');
        container.style.transform = 'translateX(0%)';
        return;
    }

    // N > 1 Slides Case
    if (dotsContainer) dotsContainer.classList.remove('hidden');

    const dots = document.querySelectorAll('#onboarding-dots-container [data-dot-index]');

    /**
     * Moves to specific slide index (0-indexed).
     * @param {number} index
     */
    function goToSlide(index) {
        currentSlide = Math.max(0, Math.min(index, totalSlides - 1));

        // In RTL, sliding to index N requires translating by + (index * 100)%, in LTR by - (index * 100)%
        const sign = isRtl() ? 1 : -1;
        container.style.transform = `translateX(${sign * currentSlide * 100}%)`;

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
        }, {passive: true});

        wrapper.addEventListener('touchend', (e) => {
            endX = e.changedTouches[0].clientX;
            handleSwipe();
        }, {passive: true});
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

    // Auto Advance every 5 seconds if multiple slides
    autoTimer = setInterval(() => {
        const next = (currentSlide + 1) % totalSlides;
        goToSlide(next);
    }, 5000);

    // Pause on interaction
    if (wrapper) {
        wrapper.addEventListener('touchstart', () => {
            if (autoTimer) clearInterval(autoTimer);
        }, {passive: true});
    }
}

// Bootstrap execution: supports direct page load and in-frame SPA navigation
if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initOnboardingPage);
    } else {
        initOnboardingPage();
    }

    document.addEventListener('mobile:navigated', () => {
        if (window.location.pathname.includes('/onboarding')) {
            initOnboardingPage();
        }
    });
}
