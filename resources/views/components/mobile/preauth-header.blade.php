@props([
    'title' => null,
    'subtitle' => null,
    'backUrl' => null,
    'avatarImage' => null,
    'avatarIcon' => null,
    'actionText' => null,
    'actionUrl' => null,
    'actionIcon' => null,
    'showThemeToggle' => false,
    'showLanguageSwitcher' => false,
])

@php
    $appLogoPng = asset('images/dlinic/Dlinic_Symbol_Transparent.png');
    $isAr = app()->getLocale() === 'ar';
    $appName = 'Dlinic';
    $defaultSubtitle = $isAr ? 'منظومة الرعاية الصحية الذكية' : 'Smart Healthcare Platform';

    // Inside a clinic's own app, the default Dlinic identity becomes the clinic's.
    $whiteLabelBranding = app(\App\Services\Mobile\WhiteLabelAppResolver::class)->brandingForRequest(request());
    if ($whiteLabelBranding) {
        if ($avatarImage === $appLogoPng) {
            $avatarImage = null;
        }
        $appLogoPng = $whiteLabelBranding['logo_url'] ?? $appLogoPng;
        $appName = $whiteLabelBranding['name'];
        if ($title === 'Dlinic') {
            $title = null;
        }
    }

    $displayTitle = $title ?: $appName;
    $displaySubtitle = $subtitle ?: $defaultSubtitle;
    $displayAvatar = $avatarImage ?: ($avatarIcon ? null : $appLogoPng);
@endphp

{{--
    ==============================================================================
    🌟 Master Pre-Auth Unified Header Component
    Standardizes top navigation across all pre-login screens (Onboarding, Gateway,
    Workspaces, Scan QR, Login, Register, OTP, Password recovery).
    ==============================================================================
--}}
<header
    style="padding-top: max(2.75rem, calc(env(safe-area-inset-top, 0px) + 0.75rem));"
    class="bg-clinic-card/95 backdrop-blur-md border-b border-clinic-border px-3.5 pt-safe-header pb-2.5 flex items-center justify-between gap-2.5 flex-shrink-0 z-40 select-none w-full">

    <!-- Start Identity / Back Navigation (Start aligned) -->
    <div class="flex items-center gap-2.5 min-w-0 flex-1 overflow-hidden">
        @if($backUrl)
            <!-- Back Navigation Button (RTL/LTR Adaptive Arrow) -->
            <a href="{{ $backUrl }}"
               title="{{ __('mobile.common.back') }}"
               aria-label="{{ __('mobile.common.back') }}"
               class="w-8 h-8 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-text hover:text-clinic-primary flex items-center justify-center transition-colors active:scale-90 cursor-pointer shrink-0">
                <span class="material-symbols-outlined text-[18px] rtl:rotate-0 ltr:rotate-180" aria-hidden="true">arrow_forward</span>
            </a>
        @elseif($displayAvatar)
            <!-- Circular Avatar with Brand Ring -->
            <div class="relative shrink-0">
                <div class="w-9 h-9 rounded-full overflow-hidden border-2 border-clinic-primary shadow-xs bg-clinic-card flex items-center justify-center">
                    <img src="{{ $displayAvatar }}" alt="{{ $displayTitle }}" class="w-full h-full object-contain p-0.5 rounded-full"/>
                </div>
            </div>
        @elseif($avatarIcon)
            <!-- Circular Hub / Identity Icon -->
            <div class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[17px]" aria-hidden="true">{{ $avatarIcon }}</span>
            </div>
        @endif

        <!-- Title & Subtitle Meta with Guaranteed Truncation -->
        @if($displayTitle)
            <div class="flex flex-col min-w-0 flex-1 overflow-hidden text-start">
                <h1 class="text-xs sm:text-sm font-extrabold text-clinic-text leading-tight truncate block w-full" title="{{ $displayTitle }}">{{ $displayTitle }}</h1>
                @if($displaySubtitle)
                    <span class="text-clinic-muted text-[10px] font-medium truncate block mt-0.5 w-full">{{ $displaySubtitle }}</span>
                @endif
            </div>
        @endif
    </div>

    <!-- End Controls (Language Switcher + Theme Toggle + Action Buttons) -->
    <div class="flex items-center gap-1.5 shrink-0">
        @if($actionIcon && $actionUrl)
            <!-- Circular Icon Action (e.g. Scan QR) -->
            <a href="{{ $actionUrl }}"
               title="{{ $actionText ?? __('mobile.common.actions') }}"
               aria-label="{{ $actionText ?? __('mobile.common.actions') }}"
               class="w-8 h-8 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-xs cursor-pointer shrink-0">
                <span class="material-symbols-outlined text-[17px]" aria-hidden="true">{{ $actionIcon }}</span>
            </a>
        @elseif($actionText && $actionUrl)
            <!-- Text Button Action (e.g. Skip Pill) -->
            <a href="{{ $actionUrl }}"
               id="onboarding-skip-btn"
               data-skip-onboarding="true"
               class="text-[11px] font-bold text-clinic-muted hover:text-clinic-primary transition-all py-1 px-2.5 rounded-xl bg-clinic-bg-subtle/90 hover:bg-clinic-primary-light border border-clinic-border hover:border-clinic-primary/30 shadow-2xs cursor-pointer inline-flex items-center gap-0.5 shrink-0">
                <span>{{ $actionText }}</span>
                <span class="material-symbols-outlined text-[13px] rtl:rotate-0 ltr:rotate-180" aria-hidden="true">chevron_left</span>
            </a>
        @endif

        @if($showLanguageSwitcher && app(\App\Services\Admin\ClinicFeatureService::class)->isMultiLanguageEnabled())
            <!-- Language Switcher Trigger Modal Button -->
            <button id="language-switcher-btn"
                    data-open-language-modal
                    type="button"
                    title="{{ __('mobile.common.switch_language') }}"
                    aria-label="{{ __('mobile.common.switch_language') }}"
                    class="w-8 h-8 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-xs cursor-pointer shrink-0">
                <span class="material-symbols-outlined text-[16px]">translate</span>
            </button>
        @endif

        @if($showThemeToggle)
            <!-- Quick Theme Toggle Button -->
            <button id="theme-toggle-btn"
                    type="button"
                    title="{{ __('mobile.common.switch_theme') }}"
                    aria-label="{{ __('mobile.common.switch_theme') }}"
                    class="w-8 h-8 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-xs cursor-pointer shrink-0">
                <span class="material-symbols-outlined text-[15px]" id="theme-icon">dark_mode</span>
            </button>
        @endif
    </div>

</header>
