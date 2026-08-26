@props([
    'title' => '',
    'description' => '',
])

{{--
    ==============================================================================
    🌟 Master Shared Auth Intro Heading Component
    ==============================================================================
--}}
<div {{ $attributes->merge(['class' => 'space-y-1 pt-1 text-center select-none']) }}>
    <h2 class="text-xl font-black text-clinic-text">{{ $title }}</h2>
    @if($description)
        <p class="text-xs text-clinic-muted font-bold leading-relaxed">{{ $description }}</p>
    @endif
</div>
