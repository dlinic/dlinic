@props([
    'rating' => 4.9,
    'reviewsCount' => null,
    'reviewsLabel' => 'تقييم',
    'size' => 'md',
])

@php
    $iconSize = match($size) {
        'sm' => 'text-[14px]',
        'lg' => 'text-[20px]',
        default => 'text-[16px]',
    };

    $textSize = match($size) {
        'sm' => 'text-[11px]',
        'lg' => 'text-sm',
        default => 'text-xs',
    };
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 font-[\'Inter\'] select-none']) }}>
    <span class="material-symbols-outlined {{ $iconSize }} text-amber-400 fill-current">star</span>
    <span class="{{ $textSize }} font-black text-slate-800">{{ number_format((float)$rating, 1) }}</span>
    @if($reviewsCount !== null)
        <span class="text-[10px] text-slate-400 font-[\'Cairo\']">({{ number_format((int)$reviewsCount) }} {{ $reviewsLabel }})</span>
    @endif
</div>
