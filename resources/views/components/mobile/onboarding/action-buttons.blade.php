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
<div class="space-y-3 z-40 w-full pt-2 flex flex-col items-center">
    <!-- Primary CTA: Start Now -->
    <a href="{{ $registerUrl }}"
       class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white text-xs font-black shadow-md shadow-clinic-primary/25 flex items-center justify-center gap-2 transition-all">
        <span>{{ __('mobile.onboarding.start_now') }}</span>
        <span class="material-symbols-outlined text-[17px] rtl:rotate-0 ltr:rotate-180" aria-hidden="true">arrow_back</span>
    </a>

    <!-- Subtle In-Page Skip Link -->
    <a href="{{ $skipUrl ?: ($loginUrl ?: '/mobile/login') }}"
       id="onboarding-skip-btn"
       data-skip-onboarding="true"
       class="text-xs text-clinic-muted hover:text-clinic-primary font-bold underline underline-offset-4 transition-colors py-1 cursor-pointer">
        {{ __('mobile.common.skip') }}
    </a>
</div>
