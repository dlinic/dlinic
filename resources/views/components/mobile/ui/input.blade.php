@props([
    'type' => 'text',
    'label' => null,
    'icon' => null,
    'iconPosition' => 'start',
    'placeholder' => null,
    'value' => null,
    'name' => null,
    'id' => null,
    'disabled' => false,
    'readonly' => false,
    'error' => null,
    'hint' => null,
    'size' => 'md',
])

@php
    $inputId = $id ?? ($name ?? 'mobile_input_' . uniqid());

    $sizeClasses = match($size) {
        'sm' => 'py-2 text-xs rounded-xl',
        default => 'py-2.5 text-sm rounded-2xl',
    };

    $paddingClasses = match(true) {
        $icon && $iconPosition === 'start' => 'ps-10 pe-4',
        $icon && $iconPosition === 'end' => 'ps-4 pe-10',
        default => 'px-4',
    };

    $stateClasses = match(true) {
        (bool)$error => 'border-rose-400 focus:border-rose-500 bg-rose-50/30 dark:bg-rose-950/20',
        (bool)$readonly => 'border-clinic-border bg-clinic-bg-subtle/70 select-all cursor-default focus:border-clinic-border',
        default => 'border-clinic-border focus:border-clinic-primary focus:bg-clinic-card',
    };
@endphp

<div class="w-full font-sans space-y-1 text-right">
    @if($label)
        <label for="{{ $inputId }}" class="text-[11px] font-bold text-clinic-text block">
            {{ $label }}
        </label>
    @endif

    <div class="relative w-full">
        @if($icon && $iconPosition === 'start')
            <div class="absolute inset-y-0 start-0 flex items-center ps-3 pointer-events-none {{ $error ? 'text-rose-400' : 'text-clinic-muted' }}">
                <span class="material-symbols-outlined text-[20px]">{{ $icon }}</span>
            </div>
        @endif

        <input
            type="{{ $type }}"
            name="{{ $name }}"
            id="{{ $inputId }}"
            value="{{ $value }}"
            placeholder="{{ $placeholder }}"
            @disabled($disabled)
            @readonly($readonly)
            {{ $attributes->merge([
                'class' => "w-full border bg-clinic-bg-subtle text-clinic-text placeholder-clinic-muted outline-none focus:outline-none focus:ring-0 transition-colors disabled:opacity-50 disabled:bg-clinic-bg-subtle/50 {$sizeClasses} {$paddingClasses} {$stateClasses}"
            ]) }}
        />

        @if($icon && $iconPosition === 'end')
            <div class="absolute inset-y-0 end-0 flex items-center pe-3 pointer-events-none {{ $error ? 'text-rose-400' : 'text-clinic-muted' }}">
                <span class="material-symbols-outlined text-[20px]">{{ $icon }}</span>
            </div>
        @endif
    </div>

    <p id="{{ $inputId }}-error" class="@if($error) flex @else hidden @endif text-[10px] text-rose-500 font-bold items-center gap-1 pt-0.5" role="alert">
        <span class="material-symbols-outlined text-[12px]">error</span>
        <span class="error-text">{{ $error }}</span>
    </p>
    @if($hint)
        <p class="text-[10px] text-clinic-muted font-medium pt-0.5">
            {{ $hint }}
        </p>
    @endif
</div>
