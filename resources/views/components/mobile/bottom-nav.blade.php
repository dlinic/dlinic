@props(['active' => 'home', 'clinic' => null])

@php
    if (! $clinic) {
        $clinic = app(\App\Services\Tenancy\TenantManager::class)->getTenant();
    }
    if (! $clinic) {
        $resolvedClinicId = request('clinic_id')
            ?? session('active_clinic_id')
            ?? session(\App\Services\Mobile\MobileBrowserSession::CLINIC_ID_KEY)
            ?? (auth('patient')->check() ? auth('patient')->user()?->clinic_id : null)
            ?? (auth('staff')->check() ? auth('staff')->user()?->clinic_id : null);
        if ($resolvedClinicId && is_numeric($resolvedClinicId)) {
            $clinic = \App\Models\Clinic::find((int) $resolvedClinicId);
        }
    }
    $isChatEnabled = $clinic ? $clinic->hasFeature('medical-chat') : true;

    // Dot on the chat tab only when the clinic sent messages the patient has not read.
    $hasUnreadChat = false;
    if ($isChatEnabled && $active !== 'chat') {
        try {
            $navPatient = app(\App\Services\Mobile\MobileBrowserSession::class)->resolvePatient(request());
            if ($navPatient) {
                $hasUnreadChat = \App\Models\ChatMessage::query()
                    ->where('sender_type', 'staff')
                    ->where('is_read', false)
                    ->whereHas('conversation', fn ($q) => $q->where('patient_id', $navPatient->id))
                    ->exists();
            }
        } catch (\Throwable) {
            $hasUnreadChat = false;
        }
    }
@endphp

{{-- 
    ==============================================================================
    🌟 Unified Mobile Bottom Navigation Bar
    Fixed mobile navigation with active state indicators & dynamic feature flags.
    ==============================================================================
--}}
<nav aria-label="{{ __('mobile.nav.bottom_nav_aria') }}" class="w-full transition-colors">
    <div class="flex items-center justify-around h-14 px-2">
        
        <!-- 1. Home -->
        <a href="/mobile/home" 
           aria-label="{{ __('mobile.common.home') }}"
           aria-current="{{ $active === 'home' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $active === 'home' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'home' ? 'fill' : '' }}" aria-hidden="true">home</span>
            <span class="text-[11px] mt-0.5">{{ __('mobile.common.home') }}</span>
        </a>

        <!-- 2. Appointments / Booking -->
        <a href="/mobile/appointments" 
           aria-label="{{ __('mobile.nav.appointments') }}"
           aria-current="{{ $active === 'appointments' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $active === 'appointments' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'appointments' ? 'fill' : '' }}" aria-hidden="true">event_available</span>
            <span class="text-[11px] mt-0.5">{{ __('mobile.nav.appointments') }}</span>
        </a>

        @if($isChatEnabled)
        <!-- 3. Medical Chat (Dynamic Feature Flag) -->
        <a href="/mobile/chat" 
           aria-label="{{ __('mobile.nav.chat_aria') }}"
           aria-current="{{ $active === 'chat' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $active === 'chat' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <div class="relative inline-flex items-center justify-center">
                <span class="material-symbols-outlined text-[24px] {{ $active === 'chat' ? 'fill' : '' }}" aria-hidden="true">forum</span>
                @if ($hasUnreadChat)
                <span class="absolute -top-0.5 -end-1 w-2 h-2 bg-clinic-warning rounded-full ring-2 ring-clinic-card" title="{{ __('mobile.nav.new_messages') }}"></span>
                @endif
            </div>
            <span class="text-[11px] mt-0.5 whitespace-nowrap">{{ __('mobile.nav.chat') }}</span>
        </a>
        @endif

        <!-- 4. Notifications -->
        <a href="/mobile/notifications" 
           aria-label="{{ __('mobile.nav.notifications_aria') }}"
           aria-current="{{ $active === 'notifications' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $active === 'notifications' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'notifications' ? 'fill' : '' }}" aria-hidden="true">notifications</span>
            <span class="text-[11px] mt-0.5">{{ __('mobile.nav.notifications') }}</span>
        </a>

        <!-- 5. Profile & Medical Records -->
        <a href="/mobile/profile" 
           aria-label="{{ __('mobile.nav.profile_aria') }}"
           aria-current="{{ $active === 'profile' ? 'page' : 'false' }}"
           class="flex flex-col items-center justify-center flex-1 py-1 transition-colors {{ $active === 'profile' ? 'text-clinic-primary font-bold' : 'text-slate-400 dark:text-slate-500 hover:text-clinic-primary' }}">
            <span class="material-symbols-outlined text-[24px] {{ $active === 'profile' ? 'fill' : '' }}" aria-hidden="true">person</span>
            <span class="text-[11px] mt-0.5">{{ __('mobile.nav.my_account') }}</span>
        </a>

    </div>
</nav>
