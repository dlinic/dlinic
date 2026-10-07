@props([
    'buttonId' => null,
    'buttonTextId' => null,
    'buttonIconId' => null,
    'btnText' => null,
    'btnIcon' => 'arrow_back',
    'type' => 'submit',
    'formId' => null,
    'switchText' => null,
    'switchActionText' => null,
    'switchActionUrl' => null,
    'caption' => null,
    'securityText' => null,
])

@php
    $displayBtnText = $btnText ?? __('mobile.common.continue');
    $isDirectionalIcon = in_array($btnIcon, ['arrow_back', 'arrow_forward', 'chevron_left', 'chevron_right', 'arrow_right_alt']);
@endphp

{{--
    ==============================================================================
    🌟 Unified Pre-Auth Sticky Bottom Action Component
    Standardizes bottom actions across all authentication & gateway screens
    with the exact layout pattern of the choose-doctor gateway screen.
    ==============================================================================
--}}
<div
    class="sticky bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-4 pb-safe-action z-40 shadow-lg flex flex-col gap-1.5 mt-auto select-none">
    <!-- Main Primary CTA Button -->
    <button type="{{ $type }}"
            @if($formId) form="{{ $formId }}" @endif
            @if($buttonId) id="{{ $buttonId }}" @endif
            class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
        <span @if($buttonTextId) id="{{ $buttonTextId }}" @endif>{{ $displayBtnText }}</span>
        <span class="material-symbols-outlined text-[18px] {{ $isDirectionalIcon ? 'rtl:scale-x-100 ltr:-scale-x-100' : '' }}" @if($buttonIconId) id="{{ $buttonIconId }}" @endif aria-hidden="true">{{ $btnIcon }}</span>
    </button>

    <!-- Sub-Action (Switch Link or Caption) -->
    @if($switchText && $switchActionText && $switchActionUrl)
        <div class="text-center pt-0.5">
            <p class="text-[11px] text-clinic-muted font-bold">
                {{ $switchText }}
                <a href="{{ $switchActionUrl }}" class="text-clinic-primary font-black hover:underline mx-1 cursor-pointer">{{ $switchActionText }}</a>
            </p>
        </div>
    @elseif($caption)
        <p class="text-[9px] text-clinic-muted text-center font-bold">{{ $caption }}</p>
    @elseif(isset($slot) && $slot->isNotEmpty())
        <div class="text-center pt-0.5">
            {{ $slot }}
        </div>
    @endif

    <!-- Security Trust Note -->
    @if($securityText)
        <div class="flex items-center justify-center gap-1.5 text-center text-clinic-muted/70 pt-0.5">
            <span class="material-symbols-outlined text-[13px] text-clinic-primary shrink-0" aria-hidden="true">verified_user</span>
            <span class="text-[9px] font-bold">{{ $securityText }}</span>
        </div>
    @endif
</div>
