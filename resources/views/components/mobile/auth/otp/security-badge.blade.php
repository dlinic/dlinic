@props([
    'text' => null,
])

@php
    $displayText = $text ?? __('mobile.login.security_badge');
@endphp

{{--
    ==============================================================================
    🌟 OTP Privacy & Security Badge Component
    ==============================================================================
--}}
<div class="pt-3 pb-1 text-center select-none">
    <div class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-clinic-bg-subtle text-[10px] text-clinic-muted font-bold border border-clinic-border shadow-2xs">
        <span class="material-symbols-outlined text-[14px] text-clinic-success shrink-0" aria-hidden="true">verified_user</span>
        <span>{{ $displayText }}</span>
    </div>
</div>
