<x-mobile.layout :hideBottomNav="true">
    @php
        $clinicId = $clinic->id ?? null;
        $docName = $clinic->doctor_name ?? null;
        if ($docName) {
            $clinicTitle = (str_starts_with($docName, 'د.') || str_starts_with($docName, 'أ.د.'))
                ? 'عيادة ' . $docName 
                : 'عيادة د. ' . $docName;
            $doctorSubtitle = $clinic->specialty->name ?? 'عيادة تخصصية معتمدة';
        } elseif ($clinic && $clinic->name) {
            $clinicTitle = $clinic->name;
            $doctorSubtitle = $clinic->specialty->name ?? 'العيادة الرقمية';
        } else {
            $clinicTitle = 'منصة العيادة الذكية';
            $doctorSubtitle = 'المنظومة الطبية لإدارة العيادات والمواعيد';
        }
        $clinicLogo = ($clinic && $clinic->logo)
            ? asset('storage/' . $clinic->logo)
            : null;
    @endphp

    <x-slot:title>{{ $clinic ? 'مرحباً بك في ' . $clinicTitle : 'مرحباً بك في منصة العيادة الذكية' }} - البداية</x-slot:title>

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
