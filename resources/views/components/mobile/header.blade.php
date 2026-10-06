@props([
    'title' => 'عيادة د. أحمد',
    'subtitle' => 'استشاري أمراض القلب والأوعية الدموية',
    'avatar' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuDOkLAK62f-ga52uhN07N-9FxCeIMpG5JPBEYtMDeOiCL3jX5sjik-OA6Ol8ck61gE7FoqzGI9PIkbd6VTvtvIxQucdItgI3pZa0Pgqjamf5OGltb85jwZnzzLYMhSJxwcwbRSzSQgW8KOY727fpl50BpXUDiykvSyiMNJjIrDUav-YScOJJXauknUDfS14dfBgldY6qIWaJIWnfHuWCBwTlo3oQH3XAVkw89sEjuqDuW6JbxUHSqFWkA',
    'showBack' => false,
    'backUrl' => null,
    'showMenu' => true,
    'showThemeToggle' => true,
    'showNotifications' => false,
])

{{--
    ==============================================================================
    🌟 Unified Dynamic Clinic Header Component
    Theme-ready, brand-adaptive header supporting status indicator & drawer toggle.
    ==============================================================================
--}}
<header class="bg-clinic-card sticky top-0 z-40 border-b border-clinic-border transition-colors shadow-xs w-full flex-shrink-0 px-4 pb-3 pt-safe-header sm:pt-safe-header-reset">
    <div class="flex items-center justify-between w-full">
        <!-- Right: Doctor Avatar / Presence Indicator or Back Button -->
        <div class="flex items-center gap-2.5 min-w-0 flex-1">
            @if ($showBack)
                <!-- Back Button (RTL-aware Anchor) -->
                <a href="{{ $backUrl ?? 'javascript:history.back()' }}"
                   aria-label="{{ __('mobile.common.back', 'الرجوع للخلف') }}"
                   class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-clinic-text hover:text-clinic-primary hover:bg-clinic-primary-light flex items-center justify-center transition-all active:scale-90 shadow-2xs shrink-0 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                </a>
                <div class="flex flex-col items-start min-w-0 flex-1">
                    <h1 class="text-xs font-black text-clinic-text tracking-tight leading-tight truncate w-full">{{ $title }}</h1>
                    @if ($subtitle)
                        <span class="text-clinic-muted text-[9px] font-bold truncate w-full block mt-0.5">{{ $subtitle }}</span>
                    @endif
                </div>
            @else
                <!-- Doctor Avatar with Dynamic Primary Ring (Clickable to Doctor Profile) -->
                <a href="/mobile/doctor-profile" class="flex items-center gap-2.5 min-w-0 flex-1 group" title="عرض بروفايل الطبيب وفروع العيادة">
                    <div class="relative shrink-0">
                        <div class="w-11 h-11 rounded-full overflow-hidden border-2 border-clinic-primary shadow-xs">
                            <img alt="{{ $title }}" class="w-full h-full object-cover rounded-full" src="{{ $avatar }}"/>
                        </div>
                        <!-- Live Clinic Presence Dot -->
                        <span class="absolute bottom-0 right-0 w-3.5 h-3.5 rounded-full bg-clinic-success ring-2 ring-clinic-card flex items-center justify-center shadow-xs" title="متواجد بالعيادة">
                            <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
                        </span>
                    </div>

                    <!-- Clinic & Doctor Meta -->
                    <div class="flex flex-col items-start min-w-0 flex-1 justify-center">
                        <div class="flex items-center gap-1 min-w-0 w-full">
                            <span id="clinic-name" class="text-xs font-black text-clinic-text tracking-tight truncate max-w-[145px]" title="{{ $title }}">{{ $title }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 mt-0.5 min-w-0 w-full">
                            <span id="clinic-specialty" class="text-[10px] text-clinic-muted font-bold truncate max-w-[145px]" title="{{ $subtitle }}">{{ $subtitle }}</span>
                        </div>
                    </div>
                </a>
            @endif
        </div>

        <!-- Left: Action Buttons (QR Scanner, Theme Toggle, Drawer Menu) -->
        <div class="flex items-center gap-1.5 shrink-0">
            @if ($showNotifications)
                <!-- Notifications Button -->
                <a href="/mobile/notifications"
                   title="الإشعارات"
                   aria-label="الإشعارات"
                   class="w-9 h-9 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-xs relative group cursor-pointer">
                    <span class="material-symbols-outlined text-[19px]">notifications</span>
                    <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-clinic-warning ring-2 ring-clinic-card animate-pulse"></span>
                </a>
            @endif

            @if ($showThemeToggle)
                <!-- Dark / Light Mode Toggle Button -->
                <button id="theme-toggle-btn"
                        type="button"
                        title="{{ __('mobile.common.switch_theme') }}"
                        aria-label="{{ __('mobile.common.switch_theme') }}"
                        class="w-9 h-9 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-xs cursor-pointer">
                    <span class="material-symbols-outlined text-[19px] transition-transform duration-300" id="theme-icon">dark_mode</span>
                </button>
            @endif

            @if ($showMenu)
                <!-- Side Drawer Toggle Button (Clean Event-Delegated) -->
                <button id="hamburger-menu-btn"
                        data-drawer-toggle
                        type="button"
                        title="{{ __('mobile.common.menu') }}"
                        aria-label="{{ __('mobile.common.menu') }}"
                        class="w-9 h-9 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-xs group cursor-pointer">
                    <span class="material-symbols-outlined text-[20px] transition-transform group-hover:scale-110" aria-hidden="true">menu</span>
                </button>
            @endif
        </div>
    </div>
</header>
