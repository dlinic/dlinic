@props([
    'id' => null,
    'icon' => '',
    'title' => '',
    'href' => null,
    'badge' => false,
    'variant' => 'soft', // 'soft' (primary-soft bg) | 'subtle' (bg-subtle) | 'accent-soft'
])

@php
    $variantClasses = match($variant) {
        'accent-soft' => 'bg-clinic-accent-soft text-clinic-accent hover:bg-clinic-accent hover:text-white',
        'subtle' => 'bg-clinic-bg-subtle text-clinic-text hover:bg-clinic-border',
        default => 'bg-clinic-primary-soft text-clinic-primary hover:bg-clinic-primary hover:text-white',
    };
@endphp

@if ($href)
    <a href="{{ $href }}"
       @if($id) id="{{ $id }}" @endif
       title="{{ $title }}"
       aria-label="{{ $title }}"
       {{ $attributes->merge(['class' => "w-10 h-10 rounded-full flex items-center justify-center $variantClasses transition-all duration-200 active:scale-95 relative group"]) }}>
        <span class="material-symbols-outlined text-[20px] transition-transform duration-200 group-hover:scale-110" aria-hidden="true">{{ $icon }}</span>
        @if ($badge)
            <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-clinic-danger ring-2 ring-clinic-card animate-pulse"></span>
        @endif
    </a>
@else
    <button type="button"
            @if($id) id="{{ $id }}" @endif
            title="{{ $title }}"
            aria-label="{{ $title }}"
            {{ $attributes->merge(['class' => "w-10 h-10 rounded-full flex items-center justify-center $variantClasses transition-all duration-200 active:scale-95 relative group"]) }}>
        <span class="material-symbols-outlined text-[20px] transition-transform duration-200 group-hover:scale-110" @if($id) id="{{ $id }}-icon" @endif aria-hidden="true">{{ $icon }}</span>
        @if ($badge)
            <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-clinic-danger ring-2 ring-clinic-card animate-pulse"></span>
        @endif
    </button>
@endif
