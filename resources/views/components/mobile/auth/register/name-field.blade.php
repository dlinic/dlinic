@props([
    'name' => 'name',
    'value' => '',
    'label' => null,
    'placeholder' => null,
])

@php
    $displayLabel = $label ?? (__('mobile.register.name_label') . ' *');
    $displayPlaceholder = $placeholder ?? __('mobile.register.name_placeholder');
@endphp

{{--
    ==============================================================================
    🌟 Patient Full Name Input Field Component
    ==============================================================================
--}}
<div class="space-y-1 text-start select-none">
    <label for="register-name-input" class="text-xs font-bold text-clinic-text block">
        {{ $displayLabel }}
    </label>
    <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-xs transition-all">
        <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0" aria-hidden="true">person</span>
        <input type="text"
               id="register-name-input"
               name="{{ $name }}"
               placeholder="{{ $displayPlaceholder }}"
               value="{{ $value }}"
               autocomplete="name"
               required
               class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-start" />
    </div>
</div>
