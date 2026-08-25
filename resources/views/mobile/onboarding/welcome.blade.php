<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>مرحباً بك في عيادة د. أحمد - البداية</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        
        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header 
            avatarImage="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=200&auto=format&fit=crop&q=80"
            title="عيادة د. أحمد خليل"
            subtitle="استشاري أمراض القلب"
            actionText="تخطي"
            actionUrl="/mobile/login"
        />

        <!-- 🔹 2. Main Carousel & Content Container -->
        <div class="flex-1 flex flex-col justify-between p-6 overflow-hidden">
            <!-- Center Interactive Hero Carousel -->
            <div class="my-auto py-2 flex flex-col items-center justify-center space-y-4">
                <x-mobile.onboarding.hero-slide />
                <x-mobile.onboarding.dots-indicator :count="3" :active="0" />
            </div>

            <!-- Bottom Action Buttons -->
            <x-mobile.onboarding.action-buttons 
                registerUrl="/mobile/register"
                loginUrl="/mobile/login"
            />
        </div>

    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/onboardingPage.js'])
    @endpush
</x-mobile.layout>
