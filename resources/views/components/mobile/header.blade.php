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
    🌟 مكوّن الهيدر الطبي الفاخر الموحد (Unified Dynamic Theme-Ready Header)
    ==============================================================================
--}}
<header class="bg-clinic-card/95 backdrop-blur-md shadow-xs w-full relative z-40 border-b border-clinic-border transition-colors">
    <div class="flex justify-between items-center h-16 px-4 w-full">
        <!-- اليمين: صورة الدكتور مع هالة تدرج (أزرق ملكي + تيل) ومؤشر التواجد + الاسم -->
        <div class="flex items-center gap-3">
            @if ($showBack)
                <!-- زر الرجوع (RTL Arrow) -->
                <button type="button" onclick="{{ $backUrl ? "window.location.href='$backUrl'" : 'window.history.back()' }}" class="w-10 h-10 rounded-full bg-clinic-primary-soft text-clinic-primary hover:bg-clinic-primary hover:text-white flex items-center justify-center transition-all duration-200 active:scale-95 shrink-0">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div class="flex flex-col items-start">
                    <h1 class="text-sm font-black text-clinic-text tracking-tight leading-tight">{{ $title }}</h1>
                    @if ($subtitle)
                        <span class="text-clinic-muted text-[11px] font-medium truncate max-w-[200px]">{{ $subtitle }}</span>
                    @endif
                </div>
            @else
                <!-- أفاتار الطبيب مع هالة التدرج الموحدة -->
                <div class="relative shrink-0">
                    <div class="w-11 h-11 rounded-full p-[2px] bg-gradient-to-tr from-clinic-primary via-[#0284C7] to-clinic-accent shadow-sm flex items-center justify-center">
                        <img alt="{{ $title }}" class="w-full h-full object-cover rounded-full border-2 border-white dark:border-slate-900" src="{{ $avatar }}"/>
                    </div>
                    <!-- مؤشر التواجد الحي الأخضر -->
                    <span class="absolute bottom-0 right-0 w-3.5 h-3.5 rounded-full bg-clinic-success ring-2 ring-clinic-card flex items-center justify-center shadow-xs" title="متواجد بالعيادة">
                        <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
                    </span>
                </div>

                <div class="flex flex-col items-start">
                    <div class="flex items-center gap-1.5">
                        <span id="clinic-name" class="text-sm font-black text-clinic-text tracking-tight leading-tight">{{ $title }}</span>
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary fill">verified</span>
                    </div>
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-accent shrink-0"></span>
                        <span id="clinic-specialty" class="text-clinic-muted text-[11px] font-medium truncate max-w-[185px]">{{ $subtitle }}</span>
                    </div>
                </div>
            @endif
        </div>

        <!-- اليسار: أزرار التحكم الدائرية الموحدة -->
        <div class="flex items-center gap-2">
            @if ($showThemeToggle)
                <!-- زر تبديل الوضع الليلي (Dark Mode) -->
                <button id="theme-toggle-btn" type="button" title="تبديل الوضع الليلي"
                        class="w-10 h-10 rounded-full flex items-center justify-center bg-clinic-primary-soft text-clinic-primary hover:bg-clinic-primary hover:text-white transition-all duration-200 active:scale-95 group">
                    <span class="material-symbols-outlined text-[20px] group-hover:rotate-12 transition-transform duration-300" id="theme-icon">dark_mode</span>
                </button>
            @endif

            @if ($showNotifications)
                <!-- زر الإشعارات -->
                <a href="/notifications" title="الإشعارات"
                   class="w-10 h-10 rounded-full flex items-center justify-center bg-clinic-primary-soft text-clinic-primary hover:bg-clinic-primary hover:text-white transition-all duration-200 active:scale-95 relative group">
                    <span class="material-symbols-outlined text-[20px]">notifications</span>
                    <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-clinic-warning ring-2 ring-clinic-card animate-pulse"></span>
                </a>
            @endif

            @if ($showMenu)
                <!-- زر القائمة (Menu) -->
                <button id="menu-drawer-btn" type="button" title="القائمة" onclick="window.toggleClinicDrawer ? window.toggleClinicDrawer() : (window.openClinicDrawer && window.openClinicDrawer())"
                        class="w-10 h-10 rounded-full flex items-center justify-center bg-clinic-primary-soft text-clinic-primary hover:bg-clinic-primary hover:text-white transition-all duration-200 active:scale-95 group cursor-pointer">
                    <span class="material-symbols-outlined text-[20px] group-hover:scale-110 transition-transform duration-300">menu</span>
                </button>
            @endif
        </div>
    </div>
</header>
