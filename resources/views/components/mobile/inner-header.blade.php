@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'backUrl' => null,
    'showHome' => true,
    'showThemeToggle' => false,
    'showLanguageSwitcher' => false,
    'showMenu' => false,
])

@php
    $displayTitle = $title ?: __('mobile.common.page_title');
@endphp

{{-- 
    ==============================================================================
    🌟 Inner Subpage Header Component (Mobile-First)
    Dedicated 100% solid opaque header for internal workflow screens.
    ==============================================================================
--}}
<header class="bg-clinic-card sticky top-0 z-40 border-b border-clinic-border shadow-xs w-full flex-shrink-0 select-none transition-colors pt-safe-header" style="padding-top: max(2.75rem, calc(env(safe-area-inset-top, 0px) + 0.75rem));">
    <div class="flex justify-between items-center h-16 px-4 w-full gap-3">
        
        <!-- Start: Back Button & Page Title / Subtitle -->
        <div class="flex items-center gap-3 min-w-0 flex-1">
            <!-- Modern Stable Back Action Button -->
            <a href="{{ $backUrl ?? url()->previous() }}"@if(empty($backUrl)) data-on-click="dlBackIfHistory(event)"@endif
               title="{{ __('mobile.common.back') }}"
               aria-label="{{ __('mobile.common.back') }}"
               class="w-10 h-10 rounded-2xl bg-clinic-card hover:bg-clinic-primary-light hover:border-clinic-primary/40 border border-clinic-border text-clinic-text hover:text-clinic-primary flex items-center justify-center transition-colors active:scale-95 shrink-0 shadow-2xs cursor-pointer">
                <span class="material-symbols-outlined text-[26px] font-bold leading-none rtl:rotate-0 ltr:rotate-180">chevron_right</span>
            </a>

            <!-- Title & Context Meta -->
            <div class="flex flex-col min-w-0 flex-1 justify-center text-start">
                <div class="flex items-center gap-1.5 min-w-0">
                    @if ($icon)
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0">{{ $icon }}</span>
                    @endif
                    <h1 class="text-sm font-black text-clinic-text tracking-tight leading-tight truncate">
                        {{ $displayTitle }}
                    </h1>
                </div>

                @if ($subtitle)
                    <span class="text-[10px] text-clinic-muted font-bold truncate block mt-0.5">
                        {{ $subtitle }}
                    </span>
                @endif
            </div>
        </div>

        <!-- End: Action Buttons (Home, Theme Toggle, Language Switcher, Drawer or Custom Slot) -->
        <div class="flex items-center gap-2 shrink-0">
            {{ $actions ?? '' }}

            @if ($showLanguageSwitcher && app(\App\Services\Admin\ClinicFeatureService::class)->isMultiLanguageEnabled())
                <!-- Language Switcher Trigger Modal Button -->
                <button data-open-language-modal
                        type="button"
                        title="{{ __('mobile.common.switch_language') }}"
                        aria-label="{{ __('mobile.common.switch_language') }}"
                        class="w-10 h-10 rounded-2xl flex items-center justify-center bg-clinic-card hover:bg-clinic-primary-light hover:border-clinic-primary/40 text-clinic-text hover:text-clinic-primary border border-clinic-border transition-colors active:scale-95 shadow-2xs cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">translate</span>
                </button>
            @endif

            @if ($showThemeToggle)
                <!-- Dark / Light Mode Toggle -->
                <button id="theme-toggle-btn"
                        type="button"
                        title="{{ __('mobile.common.switch_theme') }}"
                        aria-label="{{ __('mobile.common.switch_theme') }}"
                        class="w-10 h-10 rounded-2xl flex items-center justify-center bg-clinic-card hover:bg-clinic-primary-light hover:border-clinic-primary/40 text-clinic-text hover:text-clinic-primary border border-clinic-border transition-colors active:scale-95 shadow-2xs cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" id="theme-icon">dark_mode</span>
                </button>
            @endif

            @if ($showHome)
                <!-- Refined Quick Home Button -->
                <a href="/mobile/home" 
                   title="{{ __('mobile.common.home') }}"
                   aria-label="{{ __('mobile.common.home') }}"
                   class="w-10 h-10 rounded-2xl bg-clinic-card hover:bg-clinic-primary-light hover:border-clinic-primary/40 text-clinic-text hover:text-clinic-primary border border-clinic-border flex items-center justify-center transition-colors active:scale-95 shadow-2xs cursor-pointer">
                    <span class="material-symbols-outlined text-[19px] leading-none">home</span>
                </a>
            @endif

            @if ($showMenu)
                <!-- Side Drawer Toggle -->
                <button id="menu-drawer-btn"
                        data-drawer-toggle
                        type="button"
                        title="{{ __('mobile.common.menu') }}"
                        aria-label="{{ __('mobile.common.menu') }}"
                        class="w-10 h-10 rounded-2xl flex items-center justify-center bg-clinic-card hover:bg-clinic-primary-light hover:border-clinic-primary/40 text-clinic-text hover:text-clinic-primary border border-clinic-border transition-colors active:scale-95 shadow-2xs cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">menu</span>
                </button>
            @endif
        </div>

    </div>
</header>
