@props([
    'title' => 'عنوان الصفحة',
    'subtitle' => null,
    'icon' => null,
    'backUrl' => 'javascript:history.back()',
    'showHome' => true,
    'showThemeToggle' => false,
    'showMenu' => false,
])

{{-- 
    ==============================================================================
    🌟 Inner Subpage Header Component (Mobile-First)
    Dedicated 100% solid opaque header for internal workflow screens.
    ==============================================================================
--}}
<header class="sticky top-0 z-40 bg-white dark:bg-slate-900 border-b border-clinic-border shadow-xs w-full flex-shrink-0 select-none transition-colors">
    <div class="flex justify-between items-center h-16 px-4 w-full gap-3">
        
        <!-- Right: Back Button & Page Title / Subtitle -->
        <div class="flex items-center gap-3 min-w-0 flex-1">
            <!-- Modern Stable Back Action Button -->
            <a href="{{ $backUrl }}" 
               title="الرجوع"
               aria-label="الرجوع للصفحة السابقة"
               class="w-10 h-10 rounded-2xl bg-clinic-card hover:bg-clinic-primary-soft hover:border-clinic-primary/40 border border-clinic-border text-clinic-text hover:text-clinic-primary flex items-center justify-center transition-colors active:scale-95 shrink-0 shadow-2xs cursor-pointer">
                <span class="material-symbols-outlined text-[26px] font-bold leading-none">chevron_right</span>
            </a>

            <!-- Title & Context Meta -->
            <div class="flex flex-col min-w-0 flex-1 justify-center">
                <div class="flex items-center gap-1.5 min-w-0">
                    @if ($icon)
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0">{{ $icon }}</span>
                    @endif
                    <h1 class="text-sm font-black text-clinic-text tracking-tight leading-tight truncate">
                        {{ $title }}
                    </h1>
                </div>

                @if ($subtitle)
                    <span class="text-[10px] text-clinic-muted font-bold truncate block mt-0.5">
                        {{ $subtitle }}
                    </span>
                @endif
            </div>
        </div>

        <!-- Left: Action Buttons (Home, Theme Toggle, Drawer or Custom Slot) -->
        <div class="flex items-center gap-2 shrink-0">
            {{ $actions ?? '' }}

            @if ($showThemeToggle)
                <!-- Dark / Light Mode Toggle -->
                <button id="theme-toggle-btn"
                        type="button"
                        title="تبديل الوضع الليلي"
                        aria-label="تبديل الوضع الليلي"
                        class="w-10 h-10 rounded-2xl flex items-center justify-center bg-clinic-card hover:bg-clinic-primary-soft hover:border-clinic-primary/40 text-clinic-text hover:text-clinic-primary border border-clinic-border transition-colors active:scale-95 shadow-2xs cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" id="theme-icon">dark_mode</span>
                </button>
            @endif

            @if ($showHome)
                <!-- Refined Quick Home Button -->
                <a href="/home" 
                   title="الرئيسية"
                   aria-label="الذهاب للصفحة الرئيسية"
                   class="w-10 h-10 rounded-2xl bg-clinic-card hover:bg-clinic-primary-soft hover:border-clinic-primary/40 text-clinic-text hover:text-clinic-primary border border-clinic-border flex items-center justify-center transition-colors active:scale-95 shadow-2xs cursor-pointer">
                    <span class="material-symbols-outlined text-[19px] leading-none">home</span>
                </a>
            @endif

            @if ($showMenu)
                <!-- Side Drawer Toggle -->
                <button id="menu-drawer-btn"
                        data-drawer-toggle
                        type="button"
                        title="القائمة"
                        aria-label="فتح القائمة الجانبية"
                        class="w-10 h-10 rounded-2xl flex items-center justify-center bg-clinic-card hover:bg-clinic-primary-soft hover:border-clinic-primary/40 text-clinic-text hover:text-clinic-primary border border-clinic-border transition-colors active:scale-95 shadow-2xs cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">menu</span>
                </button>
            @endif
        </div>

    </div>
</header>
