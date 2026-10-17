@props([
    'registerUrl' => '/mobile/register',
    'skipUrl' => '/mobile/login',
    'loginUrl' => null,
])

{{--
    ==============================================================================
    🌟 Onboarding Action Buttons Component
    Main CTA "ابدأ الآن" and subtle inline text link for "تخطي".
    ==============================================================================
--}}
<div class="z-40 w-full pt-2 flex flex-col items-center">
    <!-- Primary CTA: Start Now (Standardized height 52px, no icon) -->
    <a href="{{ $registerUrl }}"
       class="w-full h-13 min-h-[52px] px-5 rounded-2xl bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white text-sm font-black shadow-md shadow-clinic-primary/25 flex items-center justify-center transition-all text-center">
        <span>{{ __('mobile.onboarding.start_now') }}</span>
    </a>
</div>
