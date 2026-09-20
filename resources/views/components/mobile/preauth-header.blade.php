@props([
    'title' => null,
    'subtitle' => null,
    'backUrl' => null,
    'avatarImage' => null,
    'avatarIcon' => null,
    'actionText' => null,
    'actionUrl' => null,
    'actionIcon' => null,
    'showThemeToggle' => true,
])

{{--
    ==============================================================================
    🌟 Master Pre-Auth Unified Header Component
    Standardizes top navigation across all pre-login screens (Onboarding, Gateway,
    Workspaces, Scan QR, Login, Register, OTP, Password recovery).
    ==============================================================================
--}}
<header
    class="bg-clinic-card/95 backdrop-blur-md border-b border-clinic-border px-3.5 py-2.5 flex items-center justify-between gap-2.5 flex-shrink-0 z-40 select-none w-full">

    <!-- Right Identity / Back Navigation (RTL Start) -->
    <div class="flex items-center gap-2.5 min-w-0 flex-1 overflow-hidden">
        @if($backUrl)
            <!-- Back Navigation Button -->
            <a href="{{ $backUrl }}"
               title="الرجوع"
               aria-label="الرجوع"
               class="w-8 h-8 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-text hover:text-clinic-primary flex items-center justify-center transition-colors active:scale-90 cursor-pointer shrink-0">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
            </a>
        @elseif($avatarImage)
            <!-- Circular Avatar with Brand Ring -->
            <div class="relative shrink-0">
                <div class="w-9 h-9 rounded-full overflow-hidden border-2 border-clinic-primary shadow-xs bg-clinic-bg">
                    <img src="{{ $avatarImage }}" alt="{{ $title }}" class="w-full h-full object-cover rounded-full"/>
                </div>
            </div>
        @elseif($avatarIcon)
            <!-- Circular Hub / Identity Icon -->
            <div class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[17px]" aria-hidden="true">{{ $avatarIcon }}</span>
            </div>
        @endif

        <!-- Title & Subtitle Meta with Guaranteed Truncation -->
        @if($title)
            <div class="flex flex-col min-w-0 flex-1 overflow-hidden text-right">
                <h1 class="text-xs sm:text-sm font-extrabold text-clinic-text leading-tight truncate block w-full" title="{{ $title }}">{{ $title }}</h1>
                @if($subtitle)
                    <span class="text-clinic-muted text-[10px] font-medium truncate block mt-0.5 w-full">{{ $subtitle }}</span>
                @endif
            </div>
        @endif
    </div>

    <!-- Left Controls (Theme Toggle + Action Buttons) (RTL End) -->
    <div class="flex items-center gap-1.5 shrink-0">
        @if($actionText && $actionUrl)
            <!-- Text Button Action (e.g. Skip Pill) -->
            <a href="{{ $actionUrl }}"
               class="text-[11px] font-bold text-clinic-muted hover:text-clinic-primary transition-all py-1 px-2.5 rounded-xl bg-clinic-bg-subtle/90 hover:bg-clinic-primary-light border border-clinic-border hover:border-clinic-primary/30 shadow-2xs cursor-pointer inline-flex items-center gap-0.5 shrink-0">
                <span>{{ $actionText }}</span>
                <span class="material-symbols-outlined text-[13px]" aria-hidden="true">chevron_left</span>
            </a>
        @elseif($actionIcon && $actionUrl)
            <!-- Circular Icon Action (e.g. Scan QR) -->
            <a href="{{ $actionUrl }}"
               title="{{ $actionText ?? 'إجراء' }}"
               aria-label="{{ $actionText ?? 'إجراء' }}"
               class="w-8 h-8 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-xs cursor-pointer shrink-0">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">{{ $actionIcon }}</span>
            </a>
        @endif

        @if($showThemeToggle)
            <!-- Quick Theme Toggle Button -->
            <button id="theme-toggle-btn"
                    type="button"
                    title="تبديل الوضع الليلي"
                    aria-label="تبديل الوضع الليلي"
                    class="w-8 h-8 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-xs cursor-pointer shrink-0">
                <span class="material-symbols-outlined text-[15px]" id="theme-icon">dark_mode</span>
            </button>
        @endif
    </div>

</header>
