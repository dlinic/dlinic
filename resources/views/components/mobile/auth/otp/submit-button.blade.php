@props([
    'text' => null,
])

@php
    $displayText = $text ?? __('mobile.otp.btn_submit');
@endphp

{{--
    ==============================================================================
    🌟 OTP Submit Action Button Component
    ==============================================================================
--}}
<div class="pt-2 select-none">
    <button type="button"
            id="otp-submit-btn"
            class="w-full py-3.5 px-4 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/25 transition-all cursor-pointer">
        <span id="otp-submit-text">{{ $displayText }}</span>
        <span class="material-symbols-outlined text-[18px]" id="otp-submit-icon" aria-hidden="true">verified</span>
    </button>
</div>
