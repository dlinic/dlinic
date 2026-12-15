@props([
    'id' => null,
    'name' => null,
    'type' => 'text',
    'value' => '',
    'label' => null,
    'hideLabel' => false,
    'placeholder' => null,
    'icon' => null,
    'iconPosition' => 'start',
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'error' => null,
    'hint' => null,
    'autocomplete' => null,
    'inputmode' => null,
    'maxlength' => null,
    'minlength' => null,
    'pattern' => null,
    'min' => null,
    'max' => null,
    'step' => null,
    'oninput' => null,
    'dir' => null,
    'wrapperClass' => '',
])

@php
    $inputId = $id ?? ($name ?? 'auth_input_' . uniqid());
    $displayLabel = $hideLabel ? null : ($label ? ($label . ($required ? ' *' : '')) : null);
@endphp

{{--
    ==============================================================================
    🌟 Master Shared Auth Input Field Component
    General-purpose input supporting text, email, number, tel, search, etc.
    Matches the exact design system of Login & Register forms.
    ==============================================================================
--}}
<div class="space-y-1 text-start select-none w-full">
    @if($displayLabel)
        <label for="{{ $inputId }}" class="text-xs font-bold text-clinic-text block">
            {{ $displayLabel }}
        </label>
    @endif

    <div id="{{ $inputId }}-wrapper"
         data-input-wrapper="true"
         class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-0 transition-all @if($disabled) opacity-60 bg-clinic-bg-subtle/50 cursor-not-allowed @endif @if($error) input-field-error border-rose-500 @endif {{ $wrapperClass }}">

        @if($icon && $iconPosition === 'start')
            <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0 pointer-events-none select-none" aria-hidden="true">{{ $icon }}</span>
        @endif

        <input type="{{ $type }}"
               id="{{ $inputId }}"
               name="{{ $name }}"
               placeholder="{{ $placeholder }}"
               value="{{ $value }}"
               @disabled($disabled)
               @readonly($readonly)
               @if($required) required @endif
               @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
               @if($inputmode) inputmode="{{ $inputmode }}" @endif
               @if($maxlength) maxlength="{{ $maxlength }}" @endif
               @if($minlength) minlength="{{ $minlength }}" @endif
               @if($pattern) pattern="{{ $pattern }}" @endif
               @if($min !== null) min="{{ $min }}" @endif
               @if($max !== null) max="{{ $max }}" @endif
               @if($step !== null) step="{{ $step }}" @endif
               @if($oninput) data-on-input="{{ $oninput }}" @endif
               @if($dir) dir="{{ $dir }}" @endif
               {{ $attributes->merge([
                   'class' => 'w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-start placeholder:text-clinic-muted disabled:cursor-not-allowed'
               ]) }} />

        @if($icon && $iconPosition === 'end')
            <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0 pointer-events-none select-none" aria-hidden="true">{{ $icon }}</span>
        @endif
    </div>

    <p id="{{ $inputId }}-error" data-field-error="{{ $name }}" class="@if($error) flex @else hidden @endif text-[11px] font-bold text-rose-500 text-start select-none transition-all items-center gap-1 mt-1" role="alert">
        <span class="material-symbols-outlined text-[14px] shrink-0" aria-hidden="true">error</span>
        <span class="error-text">{{ $error }}</span>
    </p>

    @if($hint)
        <p id="{{ $inputId }}-hint" class="text-[10px] text-clinic-muted font-medium pt-0.5">
            {{ $hint }}
        </p>
    @endif
</div>
