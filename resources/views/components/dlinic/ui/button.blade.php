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
        default => 'px-4 py-2.5 text-sm rounded-xl gap-2',
    };

    $variantClasses = match($variant) {
        'teal' => 'bg-gradient-to-r from-[#00A6B5] to-[#12C2C9] hover:from-[#008A96] hover:to-[#00A6B5] text-white shadow-md shadow-teal-500/20 hover:shadow-lg hover:shadow-teal-500/30',
        'secondary' => 'bg-dlinic-neutral-100 hover:bg-dlinic-neutral-200 text-dlinic-neutral-800 border border-dlinic-neutral-200',
        'outline' => 'bg-transparent border border-[#0875D1] text-[#0875D1] hover:bg-[#F2F8FF]',
        'ghost' => 'bg-transparent text-dlinic-neutral-700 hover:bg-dlinic-neutral-100 hover:text-dlinic-neutral-900',
        'danger' => 'bg-red-50 text-red-600 hover:bg-red-100 border border-red-200',
        default => 'bg-gradient-to-r from-[#0759A8] to-[#0875D1] hover:from-[#062B63] hover:to-[#0759A8] text-white shadow-md shadow-blue-500/20 hover:shadow-lg hover:shadow-blue-500/30',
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
