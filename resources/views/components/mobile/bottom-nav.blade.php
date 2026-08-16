@props(['active' => 'home'])

{{-- 
    الشريط السفلي الموحد (Bottom Navigation Bar)
    متوافق تماماً مع محاكي الموبايل والوضع الليلي/الفاتح
--}}
<nav class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border shadow-lg transition-colors">
    <div class="flex items-center justify-around h-16 px-2">
        
        <!-- 1. الرئيسية (Home) -->
        <a href="/home" 
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $active === 'home' ? 'text-clinic-primary font-bold' : 'text-clinic-muted hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'home' ? 'fill' : '' }}">home</span>
            <span class="text-[11px] mt-0.5">الرئيسية</span>
        </a>

        <!-- 2. المواعيد (Appointments) -->
        <a href="/booking" 
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $active === 'appointments' ? 'text-clinic-primary font-bold' : 'text-clinic-muted hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'appointments' ? 'fill' : '' }}">calendar_today</span>
            <span class="text-[11px] mt-0.5">المواعيد</span>
        </a>

        <!-- 3. المحادثة (Chat) -->
        <a href="/chat" 
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors relative {{ $active === 'chat' ? 'text-clinic-primary font-bold' : 'text-clinic-muted hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'chat' ? 'fill' : '' }}">chat</span>
            <span class="text-[11px] mt-0.5">المحادثة</span>
            <span class="absolute top-1 right-1/4 w-2 h-2 bg-clinic-warning rounded-full ring-2 ring-clinic-card"></span>
        </a>

        <!-- 4. التنبيهات (Notifications) -->
        <a href="/notifications" 
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $active === 'notifications' ? 'text-clinic-primary font-bold' : 'text-clinic-muted hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'notifications' ? 'fill' : '' }}">notifications</span>
            <span class="text-[11px] mt-0.5">التنبيهات</span>
        </a>

        <!-- 5. حسابي (Profile) -->
        <a href="/profile" 
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $active === 'profile' ? 'text-clinic-primary font-bold' : 'text-clinic-muted hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'profile' ? 'fill' : '' }}">person</span>
            <span class="text-[11px] mt-0.5">حسابي</span>
        </a>

    </div>
</nav>
