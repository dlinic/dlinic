@props([
    'targetUrl' => '/mobile/home',
    'btnText' => null,
    'caption' => null,
])

@php
    $displayBtnText = $btnText ?? __('mobile.workspaces.btn_enter_clinic');
    $displayCaption = $caption ?? __('mobile.workspaces.switch_anytime');
@endphp

{{--
    ==============================================================================
    🌟 Workspace Bottom Action Bar Component
    Sticky bottom CTA to enter selected doctor workspace.
    ==============================================================================
--}}
<div class="bg-clinic-card border-t border-clinic-border p-4 z-40 shadow-lg flex flex-col gap-1.5 shrink-0 select-none">
    <button id="submit-workspace-btn"
            type="button"
            data-target-url="{{ $targetUrl }}"
            class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/25 transition-all cursor-pointer">
        <span>{{ $displayBtnText }}</span>
        <span class="material-symbols-outlined text-[18px] rtl:rotate-0 ltr:rotate-180" aria-hidden="true">arrow_back</span>
    </button>
    <p class="text-[10px] text-clinic-muted text-center font-bold">
        {{ $displayCaption }}
    </p>
</div>
