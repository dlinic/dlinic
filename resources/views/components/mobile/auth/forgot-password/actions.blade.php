@props([
    'loginUrl' => '/mobile/login',
    'btnText' => null,
])

@php
    $displayBtnText = $btnText ?? __('mobile.forgot_password.btn_submit');
@endphp

{{--
    ==============================================================================
    🌟 Forgot Password Actions & Back Link Component
    ==============================================================================
--}}
<div class="space-y-4 pt-1 select-none">
    <!-- Submit Button with RTL Forward Direction Icon -->
    <button type="submit"
            id="forgot-submit-btn"
            class="w-full py-3.5 px-4 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/25 transition-all cursor-pointer">
        <span id="forgot-submit-text">{{ $displayBtnText }}</span>
        <span class="material-symbols-outlined text-[18px] -scale-x-100" id="forgot-submit-icon" aria-hidden="true">send</span>
    </button>

    <!-- Return to Login Link (Unified Auth Pattern) -->
    <div class="pt-2 text-center">
        <p class="text-xs text-clinic-muted font-bold">
            {{ __('mobile.forgot_password.remember_text') }}
            <a href="{{ $loginUrl }}" class="text-clinic-primary font-black hover:underline mr-1 cursor-pointer">{{ __('mobile.new_password.login_action') }}</a>
        </p>
    </div>
</div>
