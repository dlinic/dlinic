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
    <div id="register-name-input-wrapper" data-input-wrapper="true" class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-0 transition-all @error($name) input-field-error @enderror">
        <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0" aria-hidden="true">person</span>
        <input type="text"
               id="register-name-input"
               name="{{ $name }}"
               placeholder="{{ $displayPlaceholder }}"
               value="{{ $value }}"
               autocomplete="name"
               class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-start" />
    </div>
    <p id="register-name-input-error" data-field-error="{{ $name }}" class="@error($name) flex @else hidden @enderror text-[11px] font-bold text-clinic-danger text-start select-none transition-all items-center gap-1 mt-1">
        <span class="material-symbols-outlined text-[14px] shrink-0" aria-hidden="true">error</span>
        <span class="error-text">@error($name){{ $message }}@enderror</span>
    </p>
</div>
