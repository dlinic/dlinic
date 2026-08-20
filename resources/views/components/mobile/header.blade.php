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
<header class="sticky top-0 z-40 bg-white dark:bg-slate-900 shadow-xs w-full border-b border-clinic-border transition-colors flex-shrink-0">
    <div class="flex justify-between items-center h-16 px-3.5 w-full gap-2">
        <!-- Right: Doctor Avatar / Presence Indicator or Back Button -->
        <div class="flex items-center gap-2.5 min-w-0 flex-1">
            @if ($showBack)
                <!-- Back Button (RTL-aware Anchor) -->
                <a href="{{ $backUrl ?? 'javascript:history.back()' }}"
                   aria-label="الرجوع للخلف"
                   class="w-9 h-9 rounded-full bg-clinic-primary-soft text-clinic-primary hover:bg-clinic-primary hover:text-white flex items-center justify-center transition-all duration-200 active:scale-95 shrink-0">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                </a>
                <div class="flex flex-col items-start min-w-0 flex-1">
                    <h1 class="text-xs font-black text-clinic-text tracking-tight leading-tight truncate w-full">{{ $title }}</h1>
                    @if ($subtitle)
                        <span class="text-clinic-muted text-[10px] font-medium truncate w-full block mt-0.5">{{ $subtitle }}</span>
                    @endif
                </div>
            @else
                <!-- Doctor Avatar with Gradient Ring (Clickable to Doctor Profile) -->
                <a href="/doctor-profile" class="flex items-center gap-2.5 min-w-0 flex-1 group" title="عرض بروفايل الطبيب وفروع العيادة">
                    <div class="relative shrink-0">
                        <div class="w-10 h-10 rounded-full p-[2px] bg-gradient-to-tr from-clinic-primary via-[#0284C7] to-clinic-accent shadow-sm flex items-center justify-center group-hover:scale-105 transition-transform">
                            <img alt="{{ $title }}" class="w-full h-full object-cover rounded-full border-2 border-white dark:border-slate-900" src="{{ $avatar }}"/>
                        </div>
                        <!-- Live Clinic Presence Dot -->
                        <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-clinic-success ring-2 ring-clinic-card flex items-center justify-center shadow-xs" title="متواجد بالعيادة">
                            <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
                        </span>
                    </div>

                    <!-- Clinic & Doctor Meta -->
                    <div class="flex flex-col items-start min-w-0 flex-1 justify-center">
                        <div class="flex items-center gap-1 min-w-0 w-full">
                            <span id="clinic-name" class="text-xs font-black text-clinic-text group-hover:text-clinic-primary transition-colors tracking-tight leading-tight truncate block max-w-[170px]" title="{{ $title }}">{{ $title }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 mt-0.5 min-w-0 w-full">
                            <span id="clinic-specialty" class="text-clinic-muted text-[10px] font-medium truncate block max-w-[170px]" title="{{ $subtitle }}">{{ $subtitle }}</span>
                        </div>
                    </div>
                </a>
            @endif
        </div>

        <!-- Left: Action Buttons (Theme Toggle, Notifications, Drawer Menu) -->
        <div class="flex items-center gap-1.5 shrink-0">
            @if ($showThemeToggle)
                <!-- Dark / Light Mode Toggle Button -->
                <button id="theme-toggle-btn"
                        type="button"
                        title="تبديل الوضع الليلي"
                        aria-label="تبديل الوضع الليلي"
                        class="w-9 h-9 rounded-full flex items-center justify-center bg-clinic-primary-soft text-clinic-primary hover:bg-clinic-primary hover:text-white transition-all duration-200 active:scale-95 group">
                    <span class="material-symbols-outlined text-[18px] group-hover:rotate-12 transition-transform duration-300" id="theme-icon">dark_mode</span>
                </button>
            @endif

            @if ($showNotifications)
                <!-- Notifications Button -->
                <a href="/notifications"
                   title="الإشعارات"
                   aria-label="الإشعارات"
                   class="w-9 h-9 rounded-full flex items-center justify-center bg-clinic-primary-soft text-clinic-primary hover:bg-clinic-primary hover:text-white transition-all duration-200 active:scale-95 relative group">
                    <span class="material-symbols-outlined text-[18px]">notifications</span>
                    <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-clinic-warning ring-2 ring-clinic-card animate-pulse"></span>
                </a>
            @endif

            @if ($showMenu)
                <!-- Side Drawer Toggle Button (Clean Event-Delegated) -->
                <button id="menu-drawer-btn"
                        data-drawer-toggle
                        type="button"
                        title="القائمة"
                        aria-label="فتح القائمة الجانبية"
                        class="w-9 h-9 rounded-full flex items-center justify-center bg-clinic-primary-soft text-clinic-primary hover:bg-clinic-primary hover:text-white transition-all duration-200 active:scale-95 group cursor-pointer">
                    <span class="material-symbols-outlined text-[18px] group-hover:scale-110 transition-transform duration-300" aria-hidden="true">menu</span>
                </button>
            @endif
        </div>
    </div>
</header>
