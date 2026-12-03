@props(['active' => 'dashboard'])

@php
    // Map any sub-screen cleanly to its parent navigation group
    $normalizedActive = match ($active) {
        'dashboard', 'finance', 'revenue-report' => 'dashboard',
        'schedules', 'schedule', 'appointments', 'calendar', 'pending-approvals' => 'schedules',
        'chat', 'qa', 'qa-management' => 'chat',
        'video-calls', 'telehealth' => 'video-calls',
        'settings', 'staff', 'services', 'branding', 'features', 'broadcast', 'stories', 'coupons', 'store', 'subscription' => 'settings',
        default => in_array($active, ['dashboard', 'schedules', 'chat', 'video-calls', 'settings']) ? $active : 'dashboard',
    };

    $doctorClinic = null;
    try {
        $doctorClinic = app(\App\Services\Mobile\DoctorAdminHubService::class)->getActiveClinic();
    } catch (\Throwable $e) {}
    if (! $doctorClinic) {
        $doctorClinic = app(\App\Services\Tenancy\TenantManager::class)->getTenant();
    }
    $isChatEnabled = $doctorClinic ? $doctorClinic->hasFeature('medical-chat') : true;
    $isVideoEnabled = $doctorClinic ? ($doctorClinic->hasFeature('video-consultations') || $doctorClinic->hasVideoConsultationsEnabled()) : true;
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

        <!-- 2. Schedules & Appointments -->
        <a href="/mobile/doctor-admin/schedules" 
           aria-label="جدول ومواعيد العمل"
           aria-current="{{ $normalizedActive === 'schedules' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $normalizedActive === 'schedules' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $normalizedActive === 'schedules' ? 'fill' : '' }}" aria-hidden="true">calendar_month</span>
            <span class="text-[11px] mt-0.5">المواعيد</span>
        </a>

        @if($isChatEnabled)
        <!-- 3. Medical Chat Inbox -->
        <a href="/mobile/doctor-admin/chat-inbox" 
           aria-label="شات واستشارات المرضى"
           aria-current="{{ $normalizedActive === 'chat' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors relative {{ $normalizedActive === 'chat' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $normalizedActive === 'chat' ? 'fill' : '' }}" aria-hidden="true">chat</span>
            <span class="text-[11px] mt-0.5">الشات</span>
            <span class="absolute top-1 right-1/4 w-2 h-2 bg-rose-500 rounded-full ring-2 ring-clinic-card animate-pulse" title="رسائل جديدة"></span>
        </a>
        @endif

        @if($isVideoEnabled)
        <!-- 4. Video Consultations -->
        <a href="/mobile/doctor-admin/video-calls" 
           aria-label="استشارات الفيديو"
           aria-current="{{ $normalizedActive === 'video-calls' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $normalizedActive === 'video-calls' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $normalizedActive === 'video-calls' ? 'fill' : '' }}" aria-hidden="true">videocam</span>
            <span class="text-[11px] mt-0.5">الفيديو</span>
        </a>
        @endif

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
