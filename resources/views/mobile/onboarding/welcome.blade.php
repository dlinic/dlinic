<x-mobile.layout :hideBottomNav="true">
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
            $doctorSubtitle = $clinic->specialty->name ?? __('mobile.onboarding.default_subtitle');
        } elseif ($clinic && $clinic->name) {
            $clinicTitle = $clinic->name;
            $doctorSubtitle = $clinic->specialty->name ?? __('mobile.onboarding.default_subtitle');
        } else {
            $clinicTitle = 'Dlinic';
            $doctorSubtitle = $isAr ? 'منظومة الرعاية الصحية الذكية' : 'Smart Healthcare Platform';
        }
        // A clinic's own app falls back to its store icon before the Dlinic symbol.
        $whiteLabelAppIcon = app(\App\Services\Mobile\WhiteLabelAppResolver::class)->forRequest(request())['icon'] ?? null;
        $clinicLogo = ($clinic && $clinic->logo)
            ? asset('storage/' . $clinic->logo)
            : ($whiteLabelAppIcon
                ? app(\App\Services\Storage\StorageConfigService::class)->resolvePublicAssetUrl($whiteLabelAppIcon)
                : asset('images/dlinic/Dlinic_Symbol_Transparent.png'));
    @endphp

    <x-slot:title>{{ $clinic ? __('mobile.onboarding.welcome_to', ['clinic' => $clinicTitle]) : __('mobile.onboarding.welcome_platform') }} - {{ __('mobile.onboarding.badge') }}</x-slot:title>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function() {
            try {
                var token = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('patient_token');
                if (token) {
                    window.location.replace('/mobile/active-doctor');
                    return;
                }
                var hasSeen = localStorage.getItem('myclinic_has_seen_onboarding');
                if (hasSeen === 'true' || hasSeen === '1') {
                    document.cookie = 'myclinic_has_seen_onboarding=1; path=/; max-age=31536000; SameSite=Lax';
                    window.location.replace('/mobile/auth-welcome');
                }
            } catch (e) {}
        })();
    </script>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" id="onboarding-page-root" data-clinic-id="{{ $clinicId }}">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            :avatarImage="$clinicLogo"
            :title="$clinic ? $clinicTitle : 'Dlinic'"
            :subtitle="$doctorSubtitle"
            :showThemeToggle="false"
            :showLanguageSwitcher="false"
        />

        <!-- 🔹 Optional Clinic Context Banner / State Notification -->
        <div id="onboarding-status-container" class="px-6 pt-2 hidden"></div>

        <!-- 🔹 2. Main Carousel & Content Container -->
        <div class="flex-1 flex flex-col justify-between p-6 overflow-hidden">
            <!-- Center Interactive Hero Carousel -->
            @php
                $slides = $slides ?? null;
                $slidesCount = $slides !== null ? count($slides) : 3;
            @endphp
            <div class="my-auto py-2 flex flex-col items-center justify-center space-y-4">
                <x-mobile.onboarding.hero-slide :slides="$slides"/>
                <x-mobile.onboarding.dots-indicator :count="$slidesCount" :active="0"/>
            </div>

            <!-- Bottom Action Buttons -->
            <x-mobile.onboarding.action-buttons
                :registerUrl="$clinicId ? '/mobile/auth-welcome?clinic_id=' . $clinicId : '/mobile/auth-welcome'"
                :skipUrl="$clinicId ? '/mobile/auth-welcome?clinic_id=' . $clinicId : '/mobile/auth-welcome'"
            />
        </div>

    </div>

    @push('scripts')
        @vite(['resources/js/mobile/pages/onboardingPage.js'])
    @endpush
</x-mobile.layout>
