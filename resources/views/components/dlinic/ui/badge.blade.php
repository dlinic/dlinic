@props([
    'variant' => 'primary',
    'size' => 'md',
    'icon' => null,
    'dot' => false,
])

@php
    $baseClasses = 'inline-flex items-center font-bold select-none rounded-full transition-colors';

    $sizeClasses = match($size) {
        'sm' => 'px-2 py-0.5 text-[10px] gap-1',
        default => 'px-2.5 py-1 text-xs gap-1.5',
    };

    $variantClasses = match($variant) {
        'teal' => 'bg-[#DDF8F8] text-[#008A96] border border-[#12C2C9]/30',
        'success' => 'bg-emerald-50 text-emerald-700 border border-emerald-200/60',
        'warning' => 'bg-amber-50 text-amber-700 border border-amber-200/60',
        'error', 'danger' => 'bg-red-50 text-red-700 border border-red-200/60',
        'neutral' => 'bg-slate-100 text-slate-700 border border-slate-200',
        'outline' => 'bg-transparent border border-[#0875D1]/40 text-[#0875D1]',
        default => 'bg-[#EBF5FD] text-[#0759A8] border border-[#0875D1]/20',
    };

    $dotColor = match($variant) {
        'teal' => 'bg-[#00A6B5]',
        'success' => 'bg-emerald-500',
        'warning' => 'bg-amber-500',
        'error', 'danger' => 'bg-red-500',
        'neutral' => 'bg-slate-500',
        default => 'bg-[#0875D1]',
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
