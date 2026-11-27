@props([
    'placeholder' => null,
])

@php
    $placeholder = $placeholder ?? __('mobile.telehealth.qa.search_placeholder');
@endphp

<div class="relative w-full">
    <div class="relative flex items-center">
        <span class="material-symbols-outlined absolute start-3.5 text-clinic-muted text-[20px] pointer-events-none">search</span>
        <input type="text" 
               id="qa-search-input" 
               placeholder="{{ $placeholder }}"
               class="w-full bg-clinic-card text-clinic-text placeholder:text-clinic-muted/70 text-xs rounded-2xl border border-clinic-border ps-10 pe-10 py-3 focus:outline-none focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary/20 transition-all shadow-xs" />
        <button type="button" 
                id="btn-clear-qa-search" 
                class="hidden absolute end-3 w-5 h-5 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text items-center justify-center transition-all cursor-pointer">
            <span class="material-symbols-outlined text-[14px]">close</span>
        </button>
    </div>
</div>
