@props([
    'variant' => 'default',
    'padding' => 'md',
    'rounded' => '2xl',
    'interactive' => false,
    'title' => null,
    'subtitle' => null,
    'icon' => null,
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
    @if($title || isset($header))
        <div class="border-b border-clinic-border/60 pb-3 mb-3 flex items-center justify-between gap-2">
            @if(isset($header))
                {{ $header }}
            @else
                <div class="flex items-center gap-2">
                    @if($icon)
                        <div class="w-7 h-7 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[16px]">{{ $icon }}</span>
                        </div>
                    @endif
                    <div>
                        <h4 class="text-xs font-black text-clinic-text leading-tight">{{ $title }}</h4>
                        @if($subtitle)
                            <p class="text-[10px] text-clinic-muted font-medium mt-0.5">{{ $subtitle }}</p>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{ $slot }}

    @if(isset($footer))
        <div class="border-t border-clinic-border/60 pt-3 mt-3 flex items-center justify-between">
            {{ $footer }}
        </div>
    @endif
</div>
