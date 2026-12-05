@props([
    'variant' => 'widget',
    'hidden' => true,
    'persist' => false,
])

@php
    $variantClass = $variant === 'compact' ? ' admin-skeleton-card--compact' : '';
    $hiddenClass = $hidden ? ' is-skeleton-hidden' : '';
@endphp

<div {{ $attributes->merge(['class' => 'admin-skeleton-card' . $variantClass . $hiddenClass]) }}
     @if($persist) data-skeleton-persist="true" @endif
     aria-hidden="true">
    @if($variant === 'compact')
        <div class="d-flex align-items-center justify-content-between gap-2">
            <div class="flex-grow-1 min-w-0">
                <span class="skeleton skeleton-text-sm w-50 mb-2"></span>
                <span class="skeleton skeleton-title w-75"></span>
            </div>
            <span class="skeleton skeleton-avatar"></span>
        </div>
    @else
        <div>
            <div class="admin-skeleton-card__top">
                <div class="admin-skeleton-card__info">
                    <span class="skeleton skeleton-text-sm w-50 mb-2"></span>
                    <span class="skeleton skeleton-title w-75 mt-1"></span>
                </div>
                <span class="skeleton skeleton-avatar"></span>
            </div>
            @if($variant === 'kpi')
                <span class="skeleton skeleton-text-sm w-100 mt-2"></span>
            @endif
        </div>
        <div class="admin-skeleton-card__footer">
            <span class="skeleton skeleton-badge"></span>
            <span class="skeleton skeleton-text-sm w-25"></span>
        </div>
    @endif
</div>
