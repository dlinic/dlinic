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
            $clinicTitle = __('mobile.onboarding.default_title');
            $doctorSubtitle = __('mobile.onboarding.default_subtitle');
        }
        $clinicLogo = ($clinic && $clinic->logo)
            ? asset('storage/' . $clinic->logo)
            : null;
    @endphp

    <x-slot:title>{{ $clinic ? __('mobile.onboarding.welcome_to', ['clinic' => $clinicTitle]) : __('mobile.onboarding.welcome_platform') }} - {{ __('mobile.onboarding.badge') }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" id="onboarding-page-root" data-clinic-id="{{ $clinicId }}">

        <!-- 🔹 1. Unified Master Pre-Auth Header with Dynamic Clinic -->
        <x-mobile.preauth-header
            :avatarImage="$clinicLogo"
            :avatarIcon="$clinicLogo ? null : 'local_hospital'"
            :title="$clinicTitle"
            :subtitle="$doctorSubtitle"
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
                :registerUrl="$clinicId ? '/mobile/register?clinic_id=' . $clinicId : '/mobile/register'"
                :loginUrl="$clinicId ? '/mobile/login?clinic_id=' . $clinicId : '/mobile/login'"
            />
        </div>

    </div>

    @push('scripts')
        @vite(['resources/js/mobile/pages/onboardingPage.js'])
    @endpush
</x-mobile.layout>
