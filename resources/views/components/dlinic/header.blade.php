@props([
    'userName' => 'محمد عبد الله',
    'unreadNotifications' => true,
])

<header class="sticky top-0 z-40 bg-dlinic-bg dark:bg-[#0B172A] px-4 pt-4 pb-2.5 flex items-center justify-between w-full transition-colors select-none border-b border-dlinic-border/30">
    
    <!-- Right (RTL Start): Greeting & Patient Name -->
    <div class="flex flex-col text-right">
        <span class="text-xs font-medium text-dlinic-muted">
            صباح الخير
        </span>
        <div class="flex items-center gap-1.5 mt-0.5">
            <h1 class="text-lg font-black text-dlinic-text tracking-tight">
                {{ $userName }}
            </h1>
            <span class="text-lg">👋</span>
        </div>
    </div>

    <!-- Left (RTL End): Notification Bell & Theme Toggle -->
    <div class="flex items-center gap-2">
        <!-- Theme Toggle (Subtle Pill) -->
        <button id="theme-toggle-btn"
                type="button"
                title="تبديل الوضع الليلي"
                aria-label="تبديل الوضع الليلي"
                class="w-10 h-10 rounded-full bg-dlinic-card hover:bg-slate-100 dark:hover:bg-slate-800 text-dlinic-muted hover:text-[#0875D1] border border-dlinic-border transition-all active:scale-95 flex items-center justify-center shadow-2xs cursor-pointer">
            <span class="material-symbols-outlined text-[19px]" id="theme-icon">dark_mode</span>
        </button>

        <!-- Notification Bell with Active Dot -->
        <a href="/mobile/notifications" 
           title="التنبيهات"
           aria-label="التنبيهات"
           class="relative w-10 h-10 rounded-full bg-dlinic-card hover:bg-slate-100 dark:hover:bg-slate-800 text-dlinic-text hover:text-[#0875D1] border border-dlinic-border transition-all active:scale-95 flex items-center justify-center shadow-2xs cursor-pointer">
            <span class="material-symbols-outlined text-[21px]">notifications</span>
            @if ($unreadNotifications)
                <span class="absolute top-2 right-2 w-2 h-2 rounded-full bg-red-500 ring-2 ring-dlinic-card" title="تنبيهات جديدة"></span>
            @endif
        </a>
    </div>

</header>
