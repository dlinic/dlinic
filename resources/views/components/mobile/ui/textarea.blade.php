@props([
    'name',
    'id' => null,
    'label' => null,
    'placeholder' => null,
    'value' => null,
    'rows' => 2,
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'hint' => null,
    'error' => null,
    'icon' => null,
])

@php
    $textareaId = $id ?? ($name ?? 'textarea_' . uniqid());
@endphp

<div class="space-y-1 text-right select-none">
    @if($label)
        <label for="{{ $textareaId }}" class="text-xs font-bold text-clinic-text block">
            {{ $label }}
            @if($required)
                <span class="text-rose-500">*</span>
            @endif
        </label>
    @endif

    <div
        class="bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary shadow-xs transition-all flex items-start gap-2">
        @if($icon)
            <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0 mt-0.5" aria-hidden="true">{{ $icon }}</span>
        @endif
        <textarea id="{{ $textareaId }}"
                  name="{{ $name }}"
                  rows="{{ $rows }}"
                  placeholder="{{ $placeholder }}"
                  @if($required) required @endif
            @disabled($disabled)
            @readonly($readonly)
            {{ $attributes->merge([
                'class' => 'w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-none focus:ring-0 p-0 text-right resize-none leading-relaxed placeholder:text-clinic-muted'
            ]) }}>{{ $value ?? $slot }}</textarea>
    </div>

    @if($error)
        <p class="text-[10px] text-rose-500 font-bold flex items-center gap-1 pt-0.5">
            <span class="material-symbols-outlined text-[12px]">error</span>
            <span>{{ $error }}</span>
        </p>
    @elseif($hint)
        <span class="text-[9px] text-clinic-muted block font-medium">{{ $hint }}</span>
    @endif
</div>
