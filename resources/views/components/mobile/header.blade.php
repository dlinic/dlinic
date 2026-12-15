@props([
    'title' => null,
    'subtitle' => null,
    'avatar' => null,
    'showBack' => false,
    'backUrl' => null,
    'showMenu' => true,
    'showThemeToggle' => false,
    'showNotifications' => false,
])

@php
    $appLogoPng = asset('images/dlinic/dlinic_logo.png');
    $appName = config('app.name', 'Dlinic');
    $appMode = config('clinicapps.app_mode', 'aggregator');

    // 1. Resolve active clinic from request or session or cookie
    // A clinic's own (white-label) app is always that clinic.
    $activeClinicId = (app(\App\Services\Mobile\WhiteLabelAppResolver::class)->forRequest(request())['clinic_id'] ?? null)
        ?? request('clinic_id')
        ?? request('doctor_id')
        ?? session('active_clinic_id')
        ?? request()->cookie('active_clinic_id')
        ?? (auth()->guard('patient')->check() ? auth()->guard('patient')->user()?->clinic_id : null);
    $activeClinic = null;

    if ($activeClinicId && \App\Support\SchemaCache::hasTable('clinics', (new \App\Models\Clinic)->getConnectionName())) {
        try {
            $activeClinic = \App\Models\Clinic::where('id', $activeClinicId)->where('status', 'active')->first();
        } catch (\Throwable $e) {}
    }

    // In White-Label mode only, default to the dedicated clinic if not explicitly set
    if (! $activeClinic && $appMode === 'white_label' && \App\Support\SchemaCache::hasTable('clinics', (new \App\Models\Clinic)->getConnectionName())) {
        try {
            $activeClinic = \App\Models\Clinic::where('app_type', 'white_label')->where('status', 'active')->first()
                ?? \App\Models\Clinic::where('status', 'active')->first();
        } catch (\Throwable $e) {}
    }

    // In doctor admin hub routes, resolve active clinic from hub service if not set
    if (! $activeClinic && request()->is('mobile/doctor-admin*')) {
        try {
            $activeClinic = app(\App\Services\Mobile\DoctorAdminHubService::class)->getActiveClinic();
        } catch (\Throwable $e) {}
    }

    $hasActiveClinic = ($activeClinic !== null);

    // If active clinic is chosen: display doctor/clinic name and logo
    // If NO clinic is chosen (or unauthenticated): ALWAYS display official Dlinic branding
    $localizedClinicName = $hasActiveClinic ? $activeClinic->localized('name') : null;
    $localizedDoctorName = $hasActiveClinic ? $activeClinic->localized('doctor_name') : null;
    $displayTitle = $title ?: ($hasActiveClinic ? ($localizedClinicName ?: $localizedDoctorName) : $appName);
    $specialtyName = $hasActiveClinic
        ? (is_object($activeClinic->specialty) ? ($activeClinic->specialty->localized('name') ?? null) : (is_string($activeClinic->specialty) ? $activeClinic->specialty : null))
        : null;
    $clinicFallbackSubtitle = ($hasActiveClinic && $localizedDoctorName && $localizedClinicName !== $localizedDoctorName)
        ? ($localizedDoctorName ?: __('mobile.auth_welcome.accredited_specialist'))
        : __('mobile.auth_welcome.accredited_specialist');
    $displaySubtitle = $subtitle ?: ($specialtyName ?: ($hasActiveClinic ? $clinicFallbackSubtitle : 'Care Closer To You'));
    $clinicLogo = $hasActiveClinic ? ($activeClinic->logo_url ?: ($activeClinic->logo ? asset('storage/'.ltrim($activeClinic->logo, '/')) : null)) : null;
    $displayAvatar = $avatar ?: ($clinicLogo ?: $appLogoPng);
    if (! $displayAvatar) {
        $displayAvatar = $appLogoPng;
    }
@endphp

{{--
    ==============================================================================
    🌟 Unified Dynamic Clinic Header Component
    Theme-ready, brand-adaptive header supporting status indicator & drawer toggle.
    ==============================================================================
--}}
<header class="bg-clinic-card sticky top-0 z-40 border-b border-clinic-border transition-colors shadow-xs w-full flex-shrink-0 px-4 pb-3 pt-safe-header" style="padding-top: max(2.75rem, calc(env(safe-area-inset-top, 0px) + 0.75rem));">
    <div class="flex items-center justify-between w-full">
        <!-- Right: Doctor Avatar / Presence Indicator or Back Button -->
        <div class="flex items-center gap-2.5 min-w-0 flex-1">
            @if ($showBack)
                <!-- Back Button (RTL-aware Anchor) -->
                <a href="{{ $backUrl ?? url()->previous() }}"@if(empty($backUrl)) data-on-click="dlBackIfHistory(event)"@endif
                   id="header-back-btn"
                   data-header-back="true"
                   title="{{ __('mobile.common.back') }}"
                   aria-label="{{ __('mobile.common.back') }}"
                   class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-clinic-text hover:text-clinic-primary hover:bg-clinic-primary-light flex items-center justify-center transition-all active:scale-90 shadow-2xs shrink-0 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px] rtl:rotate-0 ltr:rotate-180" aria-hidden="true">arrow_forward</span>
                </a>
                <div class="flex flex-col items-start min-w-0 flex-1">
                    <h1 class="text-xs font-black text-clinic-text tracking-tight leading-tight truncate w-full">{{ $displayTitle }}</h1>
                    @if ($displaySubtitle)
                        <span class="text-clinic-muted text-[9px] font-bold truncate w-full block mt-0.5">{{ $displaySubtitle }}</span>
                    @endif
                </div>
            @else
                <!-- Doctor Avatar / Dlinic Logo (Clickable to Profile if clinic active, or Choose Doctor) -->
                <a href="{{ $hasActiveClinic ? '/mobile/doctor-profile?clinic_id='.$activeClinic->id : '/mobile/choose-doctor' }}" 
                   id="clinic-header-link"
                   class="flex items-center gap-2.5 min-w-0 flex-1 group" 
                   title="{{ $hasActiveClinic ? __('mobile.home.view_doctor_profile') : __('mobile.home.select_clinic_or_doctor') }}">
                    <div class="relative shrink-0">
                        <div id="clinic-avatar-container" class="w-11 h-11 {{ $hasActiveClinic ? 'rounded-full border-2 border-clinic-primary' : 'rounded-2xl border border-clinic-border' }} overflow-hidden shadow-xs bg-clinic-card flex items-center justify-center">
                            <img id="clinic-header-avatar" alt="{{ $displayTitle }}" class="w-full h-full object-contain p-1 {{ $hasActiveClinic ? 'rounded-full' : 'rounded-xl' }}" src="{{ $displayAvatar }}"/>
                        </div>
                        @if($hasActiveClinic)
                            <!-- Live Clinic Presence Dot -->
                            <span id="clinic-presence-dot" class="absolute bottom-0 right-0 w-3.5 h-3.5 rounded-full bg-clinic-success ring-2 ring-clinic-card flex items-center justify-center shadow-xs" title="{{ __('mobile.home.present_at_clinic') }}">
                                <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
                            </span>
                        @endif
                    </div>

                    <!-- Clinic & Doctor Meta -->
                    <div class="flex flex-col items-start min-w-0 flex-1 justify-center">
                        <div class="flex items-center gap-1 min-w-0 w-full">
                            <span id="clinic-name" class="text-xs font-black text-clinic-text tracking-tight leading-snug line-clamp-2 break-words" title="{{ $displayTitle }}">{{ $displayTitle }}</span>
                        </div>
                        @if($displaySubtitle)
                            <div class="flex items-center gap-1.5 mt-0.5 min-w-0 w-full">
                                <span id="clinic-specialty" class="text-[10px] text-clinic-muted font-bold truncate block w-full leading-tight" title="{{ $displaySubtitle }}">{{ $displaySubtitle }}</span>
                            </div>
                        @endif
                    </div>
                </a>
            @endif
        </div>

        <!-- Left: Action Buttons (QR Scanner, Theme Toggle, Drawer Menu) -->
        <div class="flex items-center gap-1.5 shrink-0">
            @if ($showNotifications)
                @php
                    $isStaff = auth('staff')->check() || request()->is('mobile/doctor-admin*');
                    $notificationsUrl = $isStaff ? route('mobile.doctor-admin.notifications') : '/mobile/notifications';
                @endphp
                <!-- Notifications Button -->
                <a href="{{ $notificationsUrl }}"
                   title="{{ __('mobile.common.notifications') }}"
                   aria-label="{{ __('mobile.common.notifications') }}"
                   class="w-9 h-9 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-xs relative group cursor-pointer">
                    <span class="material-symbols-outlined text-[19px]">notifications</span>
                    <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-clinic-warning ring-2 ring-clinic-card animate-pulse"></span>
                </a>
            @endif

            @if ($showMenu)
                <!-- Side Drawer Toggle Button (Clean Event-Delegated) -->
                <button id="hamburger-menu-btn"
                        data-drawer-toggle
                        type="button"
                        title="{{ __('mobile.common.menu') }}"
                        aria-label="{{ __('mobile.common.menu') }}"
                        class="w-9 h-9 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-xs group cursor-pointer">
                    <span class="material-symbols-outlined text-[20px] transition-transform group-hover:scale-110" aria-hidden="true">menu</span>
                </button>
            @endif
        </div>
    </div>
</header>
