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
                    <span class="text-xl shrink-0" role="img" aria-label="العربية">🇸🇦</span>
                    <div class="text-start">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-black text-clinic-text">{{ __('mobile.switcher.ar_name') }}</span>
                            @if($currentLocale === 'ar')
                                <span class="px-2 py-0.5 text-[9px] font-black rounded-full bg-clinic-primary text-white">
                                    {{ __('mobile.common.confirm') }}
                                </span>
                            @endif
                        </div>
                        <span class="text-[10px] text-clinic-muted block mt-0.5">{{ __('mobile.switcher.ar_desc') }}</span>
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
                    <span class="text-xl shrink-0" role="img" aria-label="English">🇬🇧</span>
                    <div class="text-start">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-black text-clinic-text">{{ __('mobile.switcher.en_name') }}</span>
                            @if($currentLocale === 'en')
                                <span class="px-2 py-0.5 text-[9px] font-black rounded-full bg-clinic-primary text-white">
                                    {{ __('mobile.common.confirm') }}
                                </span>
                            @endif
                        </div>
                        <span class="text-[10px] text-clinic-muted block mt-0.5">{{ __('mobile.switcher.en_desc') }}</span>
                    </div>
                </div>
                <div class="w-6 h-6 rounded-full flex items-center justify-center {{ $currentLocale === 'en' ? 'bg-clinic-primary text-white' : 'border border-clinic-border text-transparent' }}">
                    <span class="material-symbols-outlined text-[14px]">check</span>
                </div>
            </a>
        </div>

    </div>
</div>

<script>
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
                    const chosen = localeLink.getAttribute('data-locale-choice');
                    if (chosen) {
                        try {
                            localStorage.setItem('myclinic_locale', chosen);
                        } catch (err) {}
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
