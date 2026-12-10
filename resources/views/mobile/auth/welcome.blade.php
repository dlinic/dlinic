@php
    $clinicId = $clinic->id ?? null;
    $docName = $clinic->doctor_name ?? null;
    $clinicPrefix = __('mobile.auth_welcome.clinic_prefix');
    $docPrefix = __('mobile.auth_welcome.doctor_prefix');

    if ($docName) {
        $clinicTitle = (str_starts_with($docName, 'د.') || str_starts_with($docName, 'أ.د.') || str_starts_with($docName, 'Dr.'))
            ? $clinicPrefix . $docName
            : $docPrefix . $docName;
        $doctorSubtitle = $clinic->specialty->name ?? __('mobile.auth_welcome.accredited_specialist');
        $clinicHeroTitle = $clinicTitle;
        $clinicHeroSubtitle = __('mobile.auth_welcome.hero_subtitle');
    } elseif ($clinic && $clinic->name) {
        $clinicTitle = $clinic->name;
        $doctorSubtitle = $clinic->specialty->name ?? __('mobile.auth_welcome.digital_clinic');
        $clinicHeroTitle = $clinicTitle;
        $clinicHeroSubtitle = __('mobile.auth_welcome.hero_subtitle');
    } else {
        $clinicTitle = __('mobile.onboarding.default_title');
        $doctorSubtitle = __('mobile.onboarding.default_subtitle');
        $clinicHeroTitle = \App\Services\AppContentService::text('auth_welcome_title') ?? __('mobile.auth_welcome.default_hero_title');
        $clinicHeroSubtitle = \App\Services\AppContentService::text('auth_welcome_subtitle') ?? __('mobile.auth_welcome.default_hero_subtitle');
    }
    $clinicLogo = ($clinic && $clinic->logo)
        ? asset('storage/' . $clinic->logo)
        : null;
@endphp

<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>{{ __('mobile.auth_welcome.page_title', ['clinic' => $clinicTitle]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" id="auth-welcome-page-root" data-clinic-id="{{ $clinicId }}">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            :avatarImage="asset('images/dlinic/Dlinic_Symbol_Transparent.png')"
            :title="'Dlinic'"
            :subtitle="__('mobile.common.platform_subtitle')"
            :showThemeToggle="false"
            :showLanguageSwitcher="false"
        />

        <!-- 🔹 Optional Clinic Context Banner / State Notification -->
        <div id="auth-welcome-status-container" class="px-6 pt-2 hidden"></div>

        <!-- 🔹 2. Main Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-6 flex flex-col justify-between text-center">

            <!-- Hero Graphic & Doctor Brand -->
            <div class="space-y-6 pt-2 my-auto">
                <!-- Large Official Dlinic Logo without Box -->
                <div class="flex items-center justify-center pt-2">
                    @php($whiteLabelBranding = app(\App\Services\Mobile\WhiteLabelAppResolver::class)->brandingForRequest(request()))
                    <img src="{{ $whiteLabelBranding['logo_url'] ?? asset('images/dlinic/Dlinic_Logo_Transparent.png') }}"
                         alt="{{ $whiteLabelBranding['name'] ?? 'Dlinic Logo' }}"
                         class="h-32 sm:h-36 w-auto object-contain drop-shadow-sm select-none" />
                </div>

                <div class="space-y-3">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-clinic-primary-soft text-clinic-primary text-[11px] font-bold">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span id="active-workspace-badge">{{ __('mobile.common.smart_medical_system') }}</span>
                    </div>
                    <p class="text-xs text-clinic-muted leading-relaxed px-4 font-medium max-w-[320px] mx-auto" id="auth-welcome-doctor-desc">
                        {{ __('mobile.auth_welcome.welcome_portal_desc') }}
                    </p>
                </div>
            </div>

            <!-- Action Buttons Group & Compliance -->
            <div class="space-y-4 pt-4 pb-2">
                <div class="space-y-3">
                    <!-- Login Button (Standardized Unified Height: 52px) -->
                    <a data-testid="patient-login-link" data-role="patient" href="{{ $clinicId ? '/mobile/login?clinic_id=' . $clinicId . '&role=patient' : '/mobile/login?role=patient' }}"
                       class="w-full h-13 min-h-[52px] px-5 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white font-black text-sm rounded-2xl flex items-center justify-center shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer text-center">
                        <span>{{ __('mobile.auth_welcome.patient_login_btn') }}</span>
                    </a>

                    <a data-testid="doctor-login-link" data-role="doctor" href="{{ $clinicId ? '/mobile/login?clinic_id=' . $clinicId . '&role=doctor' : '/mobile/login?role=doctor' }}"
                       class="w-full h-13 min-h-[52px] px-5 bg-clinic-card hover:bg-clinic-bg-subtle active:scale-[0.98] text-clinic-primary border-2 border-clinic-primary/30 font-black text-sm rounded-2xl flex items-center justify-center shadow-xs transition-all cursor-pointer text-center">
                        <span>{{ __('mobile.auth_welcome.doctor_login_btn') }}</span>
                    </a>

                    <!-- Register Button (Standardized Unified Height: 52px) -->
                    <a href="{{ $clinicId ? '/mobile/register?clinic_id=' . $clinicId : '/mobile/register' }}"
                       class="w-full h-13 min-h-[52px] px-5 bg-clinic-card hover:bg-clinic-bg-subtle active:scale-[0.98] text-clinic-primary border-2 border-clinic-primary/30 font-black text-sm rounded-2xl flex items-center justify-center shadow-xs transition-all cursor-pointer text-center">
                        <span>{{ __('mobile.auth_welcome.register_new') }}</span>
                    </a>

                    <a href="/mobile/scan-qr" class="inline-flex items-center justify-center gap-1 text-[10px] font-bold text-clinic-primary hover:underline">
                        <span class="material-symbols-outlined text-[15px]">qr_code_scanner</span>
                        {{ __('mobile.auth_welcome.scan_clinic_qr_short') }}
                    </a>
                </div>

                <!-- Footer Compliance -->
                <div class="pt-2 text-[10px] text-clinic-muted leading-relaxed">
                    {{ __('mobile.register.terms_agree') }}
                    <button type="button" data-open-terms-modal
                            class="text-clinic-primary font-bold hover:underline cursor-pointer bg-transparent border-0 p-0 inline">{{ __('mobile.register.terms_link') }}
                    </button>
                </div>
            </div>

        </div>

    </div>

    <!-- Specialized Terms Bottom Sheet Modal -->
    <x-slot:modals>
        <x-mobile.auth.register.terms-modal :doctorName="$clinicTitle" :content="$termsContent ?? null"/>
    </x-slot:modals>

    @push('scripts')
        @vite(['resources/js/mobile/pages/authWelcomePage.js'])
    @endpush
</x-mobile.layout>
