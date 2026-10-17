@props([
    'targetUrl' => '/mobile/home',
    'btnText' => null,
    'caption' => null,
])

@php
    $displayBtn = $btnText ?? __('mobile.common.continue');
    $displayCaption = $caption ?? __('mobile.workspaces.switch_anytime');
@endphp

{{--
    ==============================================================================
    🌟 Gateway Sticky Action Bottom Bar Component
    Primary action bar anchored at the bottom to enter selected doctor clinic.
    ==============================================================================
--}}
<div class="sticky bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-4 pb-safe-action z-40 shadow-lg flex flex-col gap-1.5 mt-auto">
    <a href="{{ $targetUrl }}"
       id="gateway-continue-btn"
       class="w-full h-13 min-h-[52px] px-4 rounded-2xl bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white text-sm font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
        <span id="gateway-continue-text">{{ $displayBtn }}</span>
        <span id="gateway-continue-icon" class="material-symbols-outlined text-[18px] rtl:rotate-0 ltr:rotate-180 transition-transform" aria-hidden="true">arrow_back</span>
    </a>
    <p id="gateway-continue-caption" class="text-[9px] text-clinic-muted text-center font-bold">{{ $displayCaption }}</p>
</div>
