@php
    $clinicId = $clinic->id ?? null;
    $docName = $clinic->doctor_name ?? null;
    $isAr = app()->getLocale() === 'ar';
    $clinicPrefix = $isAr ? 'عيادة ' : 'Clinic ';
    $docPrefix = $isAr ? 'عيادة د. ' : 'Dr. ';

    if ($docName) {
        $clinicTitle = (str_starts_with($docName, 'د.') || str_starts_with($docName, 'أ.د.') || str_starts_with($docName, 'Dr.'))
            ? $clinicPrefix . $docName
            : $docPrefix . $docName;
        $doctorSubtitle = $clinic->specialty->name ?? ($isAr ? 'عيادة تخصصية معتمدة' : 'Accredited Specialist Clinic');
        $clinicHeroTitle = $clinicTitle;
        $clinicHeroSubtitle = __('mobile.auth_welcome.hero_subtitle');
    } elseif ($clinic && $clinic->name) {
        $clinicTitle = $clinic->name;
        $doctorSubtitle = $clinic->specialty->name ?? ($isAr ? 'العيادة الرقمية' : 'Digital Clinic');
        $clinicHeroTitle = $clinicTitle;
        $clinicHeroSubtitle = __('mobile.auth_welcome.hero_subtitle');
    } else {
        $clinicTitle = __('mobile.onboarding.default_title');
        $doctorSubtitle = __('mobile.onboarding.default_subtitle');
        $clinicHeroTitle = __('mobile.auth_welcome.default_hero_title');
        $clinicHeroSubtitle = __('mobile.auth_welcome.default_hero_subtitle');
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
            :avatarImage="$clinicLogo"
            :avatarIcon="$clinicLogo ? null : 'local_hospital'"
            :title="$clinicTitle"
            :subtitle="$doctorSubtitle"
            actionIcon="qr_code_scanner"
            actionUrl="/mobile/scan-qr"
            :actionText="__('mobile.auth_welcome.scan_clinic_qr')"
        />

        <!-- 🔹 Optional Clinic Context Banner / State Notification -->
        <div id="auth-welcome-status-container" class="px-6 pt-2 hidden"></div>

        <!-- 🔹 2. Main Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-6 flex flex-col justify-between text-center">

            <!-- Hero Graphic & Doctor Brand -->
            <div class="space-y-6 pt-2 my-auto">
                <!-- Branding Card with ambient glow -->
                <div class="relative flex items-center justify-center">
                    <div class="absolute -inset-2 bg-clinic-primary/20 rounded-[32px] blur-xl pointer-events-none"></div>
                    <div
                        class="relative w-24 h-24 rounded-[28px] p-2 bg-gradient-to-b from-clinic-primary/20 via-clinic-card to-clinic-bg-subtle border border-clinic-primary/30 shadow-xl shadow-clinic-primary/15 flex items-center justify-center">
                        <div class="w-full h-full rounded-[20px] bg-clinic-card flex items-center justify-center text-clinic-primary shadow-inner">
                            <span class="material-symbols-outlined text-[44px]">local_hospital</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-3">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-clinic-primary-soft text-clinic-primary text-[11px] font-bold">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span id="active-workspace-badge">{{ $clinic ? ($isAr ? 'العيادة الرقمية المعتمدة' : 'Authorized Digital Clinic') : ($isAr ? 'المنظومة الطبية الموحدة' : 'Unified Medical System') }}</span>
                    </div>
                    <h1 class="text-2xl font-black text-clinic-text leading-tight" id="auth-welcome-doctor-name">{{ $clinicHeroTitle }}</h1>
                    <p class="text-xs text-clinic-muted leading-relaxed px-4 font-medium max-w-[320px] mx-auto" id="auth-welcome-doctor-desc">
                        {{ $clinicHeroSubtitle }}
                    </p>

                </div>
            </div>

            <!-- Action Buttons Group & Compliance -->
            <div class="space-y-4 pt-4 pb-2">
                <div class="space-y-3">
                    <!-- Login Button -->
                    <a href="{{ $clinicId ? '/mobile/login?clinic_id=' . $clinicId : '/mobile/login' }}"
                       class="w-full py-4 px-5 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">login</span>
                        <span>{{ __('mobile.auth_welcome.login_account') }}</span>
                    </a>

                    <!-- Register Button -->
                    <a href="{{ $clinicId ? '/mobile/register?clinic_id=' . $clinicId : '/mobile/register' }}"
                       class="w-full py-4 px-5 bg-clinic-card hover:bg-clinic-bg-subtle active:scale-[0.98] text-clinic-primary border-2 border-clinic-primary/30 font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-xs transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">person_add</span>
                        <span>{{ __('mobile.auth_welcome.register_new') }}</span>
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
        <x-mobile.auth.register.terms-modal :doctorName="$clinicTitle"/>
    </x-slot:modals>

    @push('scripts')
        @vite(['resources/js/mobile/pages/authWelcomePage.js'])
    @endpush
</x-mobile.layout>
