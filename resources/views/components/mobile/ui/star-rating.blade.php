@props([
    'rating' => 4.9,
    'reviewsCount' => null,
    'reviewsLabel' => null,
    'size' => 'md',
])

@php
    $reviewsLabel = $reviewsLabel ?? __('mobile.common.reviews_label');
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

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 font-sans select-none']) }}>
    <span class="material-symbols-outlined {{ $iconSize }} text-amber-400 fill-current">star</span>
    <span class="{{ $textSize }} font-extrabold text-clinic-text font-mono">{{ number_format((float)$rating, 1) }}</span>
    @if($reviewsCount !== null)
        <span class="text-[10px] text-clinic-muted">({{ number_format((int)$reviewsCount) }} {{ $reviewsLabel }})</span>
    @endif
</div>
