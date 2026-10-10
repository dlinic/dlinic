@props(['active' => 'home'])

<nav aria-label="شريط التنقل السفلي" class="w-full bg-dlinic-card/95 backdrop-blur-md border-t border-dlinic-border shadow-lg transition-colors select-none pb-2 sm:pb-0">
    <div class="flex items-center justify-around h-16 px-4 max-w-md mx-auto">
        
        <!-- 1. الرئيسية (Home) -->
        <a href="/dlinic/home" 
           aria-label="الرئيسية"
           aria-current="{{ $active === 'home' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $active === 'home' ? 'text-[#0875D1] font-black' : 'text-slate-400 dark:text-slate-500 hover:text-[#0875D1]' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'home' ? 'fill' : '' }}" aria-hidden="true">home</span>
            <span class="text-[11px] mt-0.5 font-bold">الرئيسية</span>
        </a>

        <!-- 2. المواعيد (Appointments) -->
        <a href="/mobile/appointments" 
           aria-label="المواعيد"
           aria-current="{{ $active === 'appointments' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $active === 'appointments' ? 'text-[#0875D1] font-black' : 'text-slate-400 dark:text-slate-500 hover:text-[#0875D1]' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'appointments' ? 'fill' : '' }}" aria-hidden="true">event_available</span>
            <span class="text-[11px] mt-0.5 font-bold">المواعيد</span>
        </a>

        <!-- 3. المحادثات (Messages) -->
        <a href="/mobile/chat" 
           aria-label="المحادثات"
           aria-current="{{ $active === 'chat' || $active === 'messages' ? 'page' : 'false' }}"
           class="relative flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $active === 'chat' || $active === 'messages' ? 'text-[#0875D1] font-black' : 'text-slate-400 dark:text-slate-500 hover:text-[#0875D1]' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'chat' || $active === 'messages' ? 'fill' : '' }}" aria-hidden="true">forum</span>
            <span class="text-[11px] mt-0.5 font-bold">الرسائل</span>
            <!-- Subtle message dot -->
            <span class="absolute top-1.5 right-1/4 w-2 h-2 bg-[#0875D1] rounded-full ring-2 ring-dlinic-card" title="رسائل جديدة"></span>
        </a>

        <!-- 4. حسابي (Profile) -->
        <a href="/mobile/profile" 
           aria-label="حسابي"
           aria-current="{{ $active === 'profile' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $active === 'profile' ? 'text-[#0875D1] font-black' : 'text-slate-400 dark:text-slate-500 hover:text-[#0875D1]' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'profile' ? 'fill' : '' }}" aria-hidden="true">person_outline</span>
            <span class="text-[11px] mt-0.5 font-bold">حسابي</span>
        </a>

    </div>
</nav>
