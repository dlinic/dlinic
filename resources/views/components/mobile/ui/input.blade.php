@props([
    'type' => 'text',
    'icon' => null,
    'iconPosition' => 'start',
    'placeholder' => null,
    'value' => null,
    'name' => null,
    'id' => null,
    'disabled' => false,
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
@endphp

<div class="relative w-full font-[\'Cairo\']">
    @if($icon && $iconPosition === 'start')
        <div class="absolute inset-y-0 start-0 flex items-center ps-3 pointer-events-none text-clinic-muted">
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
        {{ $attributes->merge([
            'class' => "w-full bg-clinic-bg-subtle border border-clinic-border text-clinic-text placeholder-clinic-muted focus:outline-none focus:ring-2 focus:ring-clinic-primary/20 focus:border-clinic-primary focus:bg-clinic-card transition-all disabled:opacity-50 disabled:bg-clinic-bg-subtle/50 {$sizeClasses} {$paddingClasses}"
        ]) }}
    />

    @if($icon && $iconPosition === 'end')
        <div class="absolute inset-y-0 end-0 flex items-center pe-3 pointer-events-none text-clinic-muted">
            <span class="material-symbols-outlined text-[20px]">{{ $icon }}</span>
        </div>
    @endif
</div>
