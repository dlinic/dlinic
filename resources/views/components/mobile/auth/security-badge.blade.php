@props([
    'text' => null,
])

@php
    $displayText = $text ?? __('mobile.login.security_badge');
@endphp

{{--
    ==============================================================================
    🌟 Master Shared Security Trust Badge Component
    ==============================================================================
--}}
<div class="flex items-center justify-center gap-1.5 text-center text-clinic-muted py-2 select-none">
    <span class="material-symbols-outlined text-[15px] text-clinic-primary shrink-0" aria-hidden="true">verified_user</span>
    <span class="text-[10px] font-bold">{{ $displayText }}</span>
</div>
