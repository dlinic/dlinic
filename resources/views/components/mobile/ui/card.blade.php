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
        'lg' => 'p-5',
        default => 'p-4',
    };

    $roundedClasses = match($rounded) {
        'xl' => 'rounded-xl',
        '3xl' => 'rounded-3xl',
        default => 'rounded-2xl',
    };

    $variantClasses = match($variant) {
        'elevated' => 'bg-clinic-card border border-clinic-border shadow-md',
        'glow-primary' => 'clinic-glow-primary shadow-xs',
        'glow-accent' => 'clinic-glow-accent shadow-xs',
        'patient-gradient' => 'clinic-patient-gradient text-white shadow-md',
        default => 'bg-clinic-card border border-clinic-border shadow-xs',
    };

    $interactiveClasses = $interactive ? 'hover:border-clinic-primary/40 hover:-translate-y-0.5 active:scale-[0.99] cursor-pointer' : '';

    $classes = "{$baseClasses} {$roundedClasses} {$paddingClasses} {$variantClasses} {$interactiveClasses}";
@endphp

<div {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</div>
