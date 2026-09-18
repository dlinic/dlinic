@props([
    'variant' => 'primary',
    'size' => 'md',
    'icon' => null,
    'iconPosition' => 'start',
    'href' => null,
    'type' => 'button',
    'disabled' => false,
    'fullWidth' => false,
])

@php
    $baseClasses = 'inline-flex items-center justify-center font-bold font-[\'Cairo\'] transition-all duration-200 select-none disabled:opacity-50 disabled:pointer-events-none active:scale-[0.98]';

    $sizeClasses = match($size) {
        'sm' => 'px-3 py-1.5 text-xs rounded-xl gap-1.5',
        'lg' => 'px-6 py-3.5 text-base rounded-2xl gap-2.5',
        'icon' => 'w-10 h-10 rounded-xl p-0',
        default => 'px-4 py-2.5 text-sm rounded-2xl gap-2',
    };

    $variantClasses = match($variant) {
        'accent' => 'bg-clinic-accent hover:bg-clinic-accent-hover text-white shadow-xs',
        'secondary' => 'bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border',
        'outline' => 'bg-transparent border border-clinic-primary text-clinic-primary hover:bg-clinic-primary-light',
        'ghost' => 'bg-transparent text-clinic-muted hover:text-clinic-text hover:bg-clinic-bg-subtle',
        'danger' => 'bg-rose-50 text-rose-600 hover:bg-rose-100 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300',
        default => 'bg-clinic-primary hover:bg-clinic-primary-hover text-white shadow-xs',
    };

    $widthClass = $fullWidth ? 'w-full' : '';
    $classes = "{$baseClasses} {$sizeClasses} {$variantClasses} {$widthClass}";
@endphp

@if($href && !$disabled)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if($icon && $iconPosition === 'start')
            <span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>
        @endif
        
        <span>{{ $slot }}</span>

        @if($icon && $iconPosition === 'end')
            <span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>
        @endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }} @disabled($disabled)>
        @if($icon && $iconPosition === 'start')
            <span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>
        @endif
        
        <span>{{ $slot }}</span>

        @if($icon && $iconPosition === 'end')
            <span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>
        @endif
    </button>
@endif
