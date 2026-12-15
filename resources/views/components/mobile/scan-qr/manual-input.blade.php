@props([
    'title' => null,
    'placeholder' => null,
])

@php
    $displayTitle = $title ?? __('mobile.scan_qr.manual_title');
    $displayPlaceholder = $placeholder ?? __('mobile.scan_qr.manual_placeholder');
@endphp

{{--
    ==============================================================================
    🌟 Manual Code Input Fallback Component
    Allows patients to manually type clinic code when camera is not accessible.
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5 select-none">
    <div class="flex items-center gap-2.5">
        <div class="w-7 h-7 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">keyboard</span>
        </div>
        <h4 class="text-xs font-black text-clinic-text">{{ $displayTitle }}</h4>
    </div>

    <form id="manual-code-form" class="flex items-center gap-2" data-on-submit="return false;">
        <div class="relative flex-1">
            <input type="text"
                   id="manual-doctor-code-input"
                   placeholder="{{ $displayPlaceholder }}"
                   dir="ltr"
                   class="w-full py-2.5 px-3.5 rounded-xl bg-clinic-bg border border-clinic-border text-xs font-mono font-bold text-clinic-text outline-none focus:outline-none focus:ring-0 focus:border-clinic-primary placeholder:text-clinic-muted/60 text-center tracking-wider uppercase transition-all"
                   style="outline: none !important; box-shadow: none !important; -webkit-tap-highlight-color: transparent;" />
        </div>

        <button type="submit"
                id="manual-code-submit-btn"
                class="py-2.5 px-5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-95 text-white text-xs font-black transition-all shadow-xs flex items-center justify-center cursor-pointer shrink-0">
            <span>{{ __('mobile.scan_qr.btn_verify') }}</span>
        </button>
    </form>
</div>
