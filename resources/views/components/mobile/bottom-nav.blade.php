@props(['active' => 'home'])

{{-- 
    ==============================================================================
    🌟 Unified Mobile Bottom Navigation Bar
    Fixed mobile navigation with active state indicators & accessibility support.
    ==============================================================================
--}}
<nav aria-label="شريط التنقل السفلي" class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border shadow-lg transition-colors pb-2 sm:pb-0">
    <div class="flex items-center justify-around h-16 px-2">
        
        <!-- 1. Home -->
        <a href="/mobile/home" 
           aria-label="الرئيسية"
           aria-current="{{ $active === 'home' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $active === 'home' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'home' ? 'fill' : '' }}" aria-hidden="true">home</span>
            <span class="text-[11px] mt-0.5">الرئيسية</span>
        </a>

        <!-- 2. Appointments / Booking -->
        <a href="/mobile/appointments" 
           aria-label="المواعيد"
           aria-current="{{ $active === 'appointments' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $active === 'appointments' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'appointments' ? 'fill' : '' }}" aria-hidden="true">event_available</span>
            <span class="text-[11px] mt-0.5">المواعيد</span>
        </a>

        <!-- 3. Medical Chat -->
        <a href="/mobile/chat" 
           aria-label="المحادثة والدردشة الطبية"
           aria-current="{{ $active === 'chat' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors relative {{ $active === 'chat' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'chat' ? 'fill' : '' }}" aria-hidden="true">forum</span>
            <span class="text-[11px] mt-0.5">المحادثة</span>
            <span class="absolute top-1 right-1/4 w-2 h-2 bg-clinic-warning rounded-full ring-2 ring-clinic-card" title="رسائل جديدة"></span>
        </a>

        <!-- 4. Notifications -->
        <a href="/mobile/notifications" 
           aria-label="التنبيهات والإشعارات"
           aria-current="{{ $active === 'notifications' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $active === 'notifications' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'notifications' ? 'fill' : '' }}" aria-hidden="true">notifications</span>
            <span class="text-[11px] mt-0.5">التنبيهات</span>
        </a>

        <!-- 5. Profile & Medical Records -->
        <a href="/mobile/profile" 
           aria-label="الملف الشخصي والحساب"
           aria-current="{{ $active === 'profile' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $active === 'profile' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'profile' ? 'fill' : '' }}" aria-hidden="true">person</span>
            <span class="text-[11px] mt-0.5">حسابي</span>
        </a>

    </div>
</nav>
