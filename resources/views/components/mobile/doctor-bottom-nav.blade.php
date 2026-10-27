@props(['active' => 'dashboard'])

@php
    // Map any sub-screen cleanly to its parent navigation group
    $normalizedActive = match ($active) {
        'dashboard', 'video-calls', 'finance', 'revenue-report', 'audit-logs' => 'dashboard',
        'patients', 'medical-reports', 'vaccines', 'vaccines-tracker' => 'patients',
        'chat', 'qa', 'qa-management' => 'chat',
        'rx', 'refill', 'refill-approvals', 'medicines-bank', 'printable-rx' => 'rx',
        'settings', 'staff', 'schedules', 'services', 'branding', 'features', 'broadcast', 'stories', 'coupons', 'store' => 'settings',
        default => in_array($active, ['dashboard', 'patients', 'chat', 'rx', 'settings']) ? $active : 'dashboard',
    };
@endphp

{{-- 
    ==============================================================================
    🌟 Unified Mobile Doctor Hub Bottom Navigation Bar
    Matches the exact design, height, font, and active states of Section 2.
    ==============================================================================
--}}
<nav aria-label="شريط تحكم الطبيب السفلي" class="w-full transition-colors">
    <div class="flex items-center justify-around h-14 px-2">
        
        <!-- 1. Doctor Dashboard -->
        <a href="/mobile/doctor-admin/dashboard" 
           aria-label="لوحة التحكم"
           aria-current="{{ $normalizedActive === 'dashboard' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $normalizedActive === 'dashboard' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $normalizedActive === 'dashboard' ? 'fill' : '' }}" aria-hidden="true">dashboard</span>
            <span class="text-[11px] mt-0.5">الرئيسية</span>
        </a>

        <!-- 2. Patients Directory -->
        <a href="/mobile/doctor-admin/patients" 
           aria-label="سجل المرضى"
           aria-current="{{ $normalizedActive === 'patients' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $normalizedActive === 'patients' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $normalizedActive === 'patients' ? 'fill' : '' }}" aria-hidden="true">folder_shared</span>
            <span class="text-[11px] mt-0.5">المرضى</span>
        </a>

        <!-- 3. Medical Chat Inbox -->
        <a href="/mobile/doctor-admin/chat-inbox" 
           aria-label="شات واستشارات المرضى"
           aria-current="{{ $normalizedActive === 'chat' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors relative {{ $normalizedActive === 'chat' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $normalizedActive === 'chat' ? 'fill' : '' }}" aria-hidden="true">chat</span>
            <span class="text-[11px] mt-0.5">الشات</span>
            <span class="absolute top-1 right-1/4 w-2 h-2 bg-rose-500 rounded-full ring-2 ring-clinic-card animate-pulse" title="رسائل جديدة"></span>
        </a>

        <!-- 4. Smart Rx Builder -->
        <a href="/mobile/doctor-admin/rx-builder" 
           aria-label="الروشتة الإلكترونية"
           aria-current="{{ $normalizedActive === 'rx' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $normalizedActive === 'rx' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $normalizedActive === 'rx' ? 'fill' : '' }}" aria-hidden="true">edit_document</span>
            <span class="text-[11px] mt-0.5">الروشتة</span>
        </a>

        <!-- 5. Clinic Settings -->
        <a href="/mobile/doctor-admin/settings" 
           aria-label="إعدادات العيادة"
           aria-current="{{ $normalizedActive === 'settings' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $normalizedActive === 'settings' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $normalizedActive === 'settings' ? 'fill' : '' }}" aria-hidden="true">tune</span>
            <span class="text-[11px] mt-0.5">الإعدادات</span>
        </a>

    </div>
</nav>
