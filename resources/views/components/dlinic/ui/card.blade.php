@props([
    'variant' => 'default',
    'padding' => 'md',
    'rounded' => '2xl',
    'interactive' => false,
])

@php
    $baseClasses = 'relative overflow-hidden transition-all duration-200';

    $paddingClasses = match($padding) {
        'none' => 'p-0',
        'sm' => 'p-3',
        'lg' => 'p-6',
        default => 'p-4',
    };

    $roundedClasses = match($rounded) {
        'xl' => 'rounded-[20px]',
        '3xl' => 'rounded-[28px]',
        default => 'rounded-[24px]',
    };

    $variantClasses = match($variant) {
        'elevated' => 'bg-white border border-slate-100 shadow-[0_6px_20px_rgba(6,43,99,0.08)]',
        'subtle' => 'bg-[#F8FBFD] border border-slate-200/80',
        'gradient' => 'bg-gradient-to-br from-[#0759A8] via-[#0875D1] to-[#00A6B5] text-white shadow-[0_8px_25px_rgba(8,117,209,0.22)]',
        default => 'bg-white border border-slate-100 shadow-[0_2px_12px_rgba(6,43,99,0.04)]',
    };

    $interactiveClasses = $interactive ? 'hover:shadow-[0_10px_28px_rgba(8,117,209,0.12)] hover:border-[#0875D1]/30 cursor-pointer active:scale-[0.99]' : '';

    $classes = "{$baseClasses} {$roundedClasses} {$paddingClasses} {$variantClasses} {$interactiveClasses}";
@endphp

<div {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</div>
