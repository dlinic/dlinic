@php
    $currentLocale = app()->getLocale();
@endphp

{{--
    ==============================================================================
    🌐 Language Switcher Modal Component (Mobile-First Bottom Sheet)
    ==============================================================================
--}}
<div id="language-switcher-modal"
     class="fixed inset-0 z-[70] flex items-end justify-center bg-black/60 backdrop-blur-xs opacity-0 pointer-events-none transition-opacity duration-300 select-none"
     role="dialog"
     aria-modal="true"
     aria-labelledby="language-modal-title">

    <!-- Modal Card (Bottom Sheet) -->
    <div id="language-modal-card"
         class="w-full sm:max-w-[412px] bg-clinic-card rounded-t-3xl border-t border-x border-clinic-border p-5 pb-8 sm:pb-6 space-y-3 transform translate-y-full transition-transform duration-300 shadow-2xl max-h-[85vh] overflow-y-auto pointer-events-auto">

        <!-- 1. Top Drag Pill Handle (Cleanly separated above header) -->
        <div class="w-full flex items-center justify-center pt-0 pb-1 cursor-grab select-none shrink-0" id="language-modal-drag-handle">
            <div class="w-12 h-1.5 bg-slate-300 dark:bg-slate-600 rounded-full"></div>
        </div>

        <!-- 2. Header: Title & Close Button -->
        <div class="w-full flex items-center justify-between pb-1 relative shrink-0">
            <!-- Title -->
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                    <span class="material-symbols-outlined text-[18px]">translate</span>
                </div>
                <div>
                    <h3 id="language-modal-title" class="text-xs sm:text-sm font-black text-clinic-text leading-tight">
                        {{ __('mobile.switcher.title') }}
                    </h3>
                    <p class="text-[10px] text-clinic-muted font-bold leading-tight mt-0.5">
                        {{ __('mobile.switcher.subtitle') }}
                    </p>
                </div>
            </div>

            <!-- Close Button -->
            <button type="button"
                    id="close-language-modal-btn"
                    title="{{ __('mobile.common.close') }}"
                    aria-label="{{ __('mobile.common.close') }}"
                    class="w-8 h-8 rounded-full bg-clinic-bg-subtle hover:bg-rose-500/10 hover:text-rose-500 text-clinic-muted flex items-center justify-center transition-colors cursor-pointer border border-clinic-border/60 shadow-2xs shrink-0">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>

        <!-- Language Options -->
        <div class="space-y-2.5 pt-1 pb-1">
            <!-- Arabic Option -->
            <a href="{{ route('mobile.set-locale', ['locale' => 'ar']) }}"
               data-locale-choice="ar"
               data-no-spa
               class="flex items-center justify-between p-3.5 rounded-2xl border transition-all cursor-pointer {{ $currentLocale === 'ar' ? 'bg-clinic-primary-light/40 border-clinic-primary shadow-xs' : 'bg-clinic-bg-subtle hover:bg-clinic-primary-light/20 border-clinic-border' }}">
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center justify-center shrink-0 w-6 h-4 rounded-xs overflow-hidden shadow-2xs border border-clinic-border/40">
                        <svg viewBox="0 0 30 20" class="w-full h-full block" aria-hidden="true">
                            <rect width="30" height="20" fill="#006c35"/>
                            <rect x="6" y="13" width="18" height="1.8" rx="0.5" fill="#ffffff"/>
                            <text x="15" y="10" font-size="7" font-weight="bold" fill="#ffffff" text-anchor="middle" font-family="sans-serif">عربي</text>
                        </svg>
                    </span>
                    <div class="text-start">
                        <span class="text-xs font-black text-clinic-text">{{ __('mobile.switcher.ar_name') }}</span>
                    </div>
                </div>
                <div class="w-6 h-6 rounded-full flex items-center justify-center {{ $currentLocale === 'ar' ? 'bg-clinic-primary text-white' : 'border border-clinic-border text-transparent' }}">
                    <span class="material-symbols-outlined text-[14px]">check</span>
                </div>
            </a>

            <!-- English Option -->
            <a href="{{ route('mobile.set-locale', ['locale' => 'en']) }}"
               data-locale-choice="en"
               data-no-spa
               class="flex items-center justify-between p-3.5 rounded-2xl border transition-all cursor-pointer {{ $currentLocale === 'en' ? 'bg-clinic-primary-light/40 border-clinic-primary shadow-xs' : 'bg-clinic-bg-subtle hover:bg-clinic-primary-light/20 border-clinic-border' }}">
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center justify-center shrink-0 w-6 h-4 rounded-xs overflow-hidden shadow-2xs border border-clinic-border/40">
                        <svg viewBox="0 0 60 40" class="w-full h-full block" aria-hidden="true">
                            <clipPath id="uk-clip"><path d="M0 0v40h60V0z"/></clipPath>
                            <g clip-path="url(#uk-clip)">
                                <path d="M0 0v40h60V0z" fill="#012169"/>
                                <path d="M0 0l60 40m0-40L0 40" stroke="#fff" stroke-width="8"/>
                                <path d="M0 0l60 40m0-40L0 40" stroke="#c8102e" stroke-width="4"/>
                                <path d="M30 0v40M0 20h60" stroke="#fff" stroke-width="12"/>
                                <path d="M30 0v40M0 20h60" stroke="#c8102e" stroke-width="7"/>
                            </g>
                        </svg>
                    </span>
                    <div class="text-start">
                        <span class="text-xs font-black text-clinic-text">{{ __('mobile.switcher.en_name') }}</span>
                    </div>
                </div>
                <div class="w-6 h-6 rounded-full flex items-center justify-center {{ $currentLocale === 'en' ? 'bg-clinic-primary text-white' : 'border border-clinic-border text-transparent' }}">
                    <span class="material-symbols-outlined text-[14px]">check</span>
                </div>
            </a>
        </div>

    </div>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
    (function () {
        function initLanguageModal() {
            const modal = document.getElementById('language-switcher-modal');
            const card = document.getElementById('language-modal-card');

            if (!modal || !card) return;

            function openModal() {
                card.style.transform = '';
                modal.classList.remove('opacity-0', 'pointer-events-none');
                modal.classList.add('opacity-100', 'pointer-events-auto');
                setTimeout(() => {
                    card.classList.remove('translate-y-full');
                    card.classList.add('translate-y-0');
                }, 10);
            }

            function closeModal() {
                card.style.transform = '';
                card.classList.remove('translate-y-0');
                card.classList.add('translate-y-full');
                setTimeout(() => {
                    modal.classList.remove('opacity-100', 'pointer-events-auto');
                    modal.classList.add('opacity-0', 'pointer-events-none');
                }, 300);
            }

            // Global delegation resilient to InFrameNavigator DOM swaps
            document.addEventListener('click', (e) => {
                const trigger = e.target.closest('[data-open-language-modal], #language-switcher-btn');
                if (trigger) {
                    e.preventDefault();
                    openModal();
                    return;
                }

                const close = e.target.closest('#close-language-modal-btn');
                if (close) {
                    e.preventDefault();
                    closeModal();
                    return;
                }

                const localeLink = e.target.closest('[data-locale-choice]');
                if (localeLink) {
                    e.preventDefault();
                    const chosen = localeLink.getAttribute('data-locale-choice');
                    if (chosen) {
                        try {
                            localStorage.setItem('myclinic_locale', chosen);
                        } catch (err) {}

                        try {
                            const targetUrl = new URL(window.location.href);
                            targetUrl.searchParams.set('lang', chosen);
                            targetUrl.searchParams.delete('locale');
                            window.location.href = targetUrl.toString();
                        } catch (_) {
                            window.location.href = localeLink.getAttribute('href');
                        }
                    }
                }
            });

            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    closeModal();
                }
            });

            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !modal.classList.contains('pointer-events-none')) {
                    e.preventDefault(); // tells the Android back button the sheet was closed
                    closeModal();
                }
            });

            // Mobile Bottom Sheet Touch Swipe-Down to Dismiss
            let startY = 0;
            let currentY = 0;
            let isDragging = false;

            card.addEventListener('touchstart', (e) => {
                if (card.scrollTop > 0) return;
                startY = e.touches[0].clientY;
                isDragging = true;
            }, { passive: true });

            card.addEventListener('touchmove', (e) => {
                if (!isDragging) return;
                currentY = e.touches[0].clientY;
                const diff = currentY - startY;
                if (diff > 0) {
                    card.style.transform = `translateY(${diff}px)`;
                    card.style.transition = 'none';
                }
            }, { passive: true });

            card.addEventListener('touchend', () => {
                if (!isDragging) return;
                isDragging = false;
                card.style.transition = '';
                const diff = currentY - startY;
                if (diff > 80) {
                    closeModal();
                } else {
                    card.style.transform = '';
                }
                startY = 0;
                currentY = 0;
            });

            // Expose globally
            window.openLanguageModal = openModal;
            window.closeLanguageModal = closeModal;
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initLanguageModal);
        } else {
            initLanguageModal();
        }
    })();
</script>
