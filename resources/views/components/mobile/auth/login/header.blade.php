@props([
    'title' => 'تسجيل الدخول',
    'subtitle' => 'الوصول لملفك الطبي ومواعيدك',
    'backUrl' => '/mobile/workspaces',
])

{{--
    ==============================================================================
    🌟 Login Header Component
    Top bar with back button, page title, and circular theme toggle.
    ==============================================================================
--}}
<!-- 🔹 Seamless Floating Auth Top Bar -->
<div class="flex justify-between items-center w-full px-5 pt-4 pb-1 z-40 select-none">
    <!-- Back Action Button -->
    <a href="{{ $backUrl }}" 
       title="الرجوع" 
       aria-label="الرجوع"
       class="w-9 h-9 rounded-xl bg-clinic-card border border-clinic-border text-clinic-text hover:text-clinic-primary hover:bg-clinic-primary-light flex items-center justify-center transition-all active:scale-90 cursor-pointer shadow-2xs">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_forward</span>
    </a>

    <!-- Theme Toggle Button -->
    <button id="theme-toggle-btn" 
            type="button" 
            title="تبديل الوضع الليلي"
            aria-label="تبديل الوضع الليلي"
            class="w-8 h-8 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-xs cursor-pointer">
        <span class="material-symbols-outlined text-[16px]" id="theme-icon">dark_mode</span>
    </button>
</div>
