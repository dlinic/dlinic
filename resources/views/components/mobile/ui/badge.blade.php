@props([
    'variant' => 'primary',
    'size' => 'md',
    'icon' => null,
    'dot' => false,
])

@php
    $baseClasses = 'inline-flex items-center font-bold select-none rounded-full transition-colors font-[\'Cairo\']';

    $sizeClasses = match($size) {
        'sm' => 'px-2 py-0.5 text-[10px] gap-1',
        default => 'px-2.5 py-1 text-xs gap-1.5',
    };

    $variantClasses = match($variant) {
        'accent' => 'bg-clinic-accent-soft text-clinic-accent border border-clinic-accent/20',
        'success' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-300 border border-emerald-500/20',
        'warning' => 'bg-amber-500/10 text-amber-600 dark:text-amber-300 border border-amber-500/20',
        'error', 'danger' => 'bg-rose-500/10 text-rose-600 dark:text-rose-300 border border-rose-500/20',
        'neutral' => 'bg-clinic-bg-subtle text-clinic-text border border-clinic-border',
        'outline' => 'bg-transparent border border-clinic-primary/40 text-clinic-primary',
        default => 'bg-clinic-primary-light text-clinic-primary border border-clinic-primary/20',
    };

    $dotColor = match($variant) {
        'accent' => 'bg-clinic-accent',
        'success' => 'bg-emerald-500',
        'warning' => 'bg-amber-500',
        'error', 'danger' => 'bg-rose-500',
        'neutral' => 'bg-slate-400',
        default => 'bg-clinic-primary',
    };

    $classes = "{$baseClasses} {$sizeClasses} {$variantClasses}";
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ $dotColor }} animate-pulse"></span>
    @endif

    @if($icon)
        <span class="material-symbols-outlined text-[14px]">{{ $icon }}</span>
    @endif

    <span>{{ $slot }}</span>
</span>
