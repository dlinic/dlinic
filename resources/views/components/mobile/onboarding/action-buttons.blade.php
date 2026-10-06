@props([
    'registerUrl' => '/mobile/register',
    'loginUrl' => '/mobile/login',
])

{{--
    ==============================================================================
    🌟 Onboarding Action Buttons Component
    Main CTA to create account and secondary button to login.
    ==============================================================================
--}}
<div class="space-y-3 z-40 w-full pt-2">
    <!-- Primary CTA: Register -->
    <a href="{{ $registerUrl }}"
       class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white text-xs font-black shadow-md shadow-clinic-primary/25 flex items-center justify-center gap-2 transition-all">
        <span>{{ __('mobile.onboarding.start_now') }}</span>
        <span class="material-symbols-outlined text-[17px] rtl:rotate-0 ltr:rotate-180" aria-hidden="true">arrow_back</span>
    </a>

    <!-- Secondary CTA: Phone Login -->
    <a href="{{ $loginUrl }}"
       class="w-full py-3.5 px-4 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle active:scale-[0.98] text-clinic-text border border-clinic-border text-xs font-bold flex items-center justify-center gap-1.5 transition-all shadow-2xs">
        <span class="material-symbols-outlined text-[17px] text-clinic-muted" aria-hidden="true">phone_iphone</span>
        <span>{{ __('mobile.onboarding.login') }}</span>
    </a>
</div>
