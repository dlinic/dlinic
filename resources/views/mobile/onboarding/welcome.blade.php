<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>مرحباً بك في عيادة د. أحمد - البداية</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        
        <!-- 🔹 1. Unified Top Bar with Border -->
        <header class="bg-clinic-card border-b border-clinic-border px-5 py-3.5 flex items-center justify-between flex-shrink-0 z-40 select-none shadow-2xs">
            <!-- Doctor Brand & Status -->
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="relative shrink-0">
                    <div class="w-10 h-10 rounded-full overflow-hidden border-2 border-clinic-primary shadow-xs">
                        <img alt="د. أحمد خليل" class="w-full h-full object-cover rounded-full" src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=200&auto=format&fit=crop&q=80"/>
                    </div>
                    <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-clinic-success ring-2 ring-clinic-card flex items-center justify-center shadow-xs" title="متواجد بالعيادة">
                        <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
                    </span>
                </div>
                <div class="flex flex-col items-start min-w-0">
                    <h1 class="text-xs font-black text-clinic-text tracking-tight leading-tight truncate">عيادة د. أحمد خليل</h1>
                    <span class="text-clinic-muted text-[10px] font-bold truncate block mt-0.5">استشاري أمراض القلب</span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <!-- Quick Theme Toggle Button -->
                <button id="theme-toggle-btn" 
                        type="button" 
                        title="تبديل الوضع الليلي"
                        aria-label="تبديل الوضع الليلي"
                        class="w-8 h-8 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-xs cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]" id="theme-icon">dark_mode</span>
                </button>

                <!-- Skip Button -->
                <a href="/mobile/login" class="text-xs font-bold text-clinic-muted hover:text-clinic-primary transition-colors py-1 px-2.5 rounded-xl hover:bg-clinic-primary-light">
                    تخطي
                </a>
            </div>
        </header>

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
