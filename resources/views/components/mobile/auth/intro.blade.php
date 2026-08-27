@props([
    'title' => '',
    'description' => '',
])

{{--
    ==============================================================================
    🌟 Master Shared Auth Intro Heading Component
    ==============================================================================
--}}
<div {{ $attributes->merge(['class' => 'space-y-1.5 select-none text-center px-2']) }}>
    <h2 class="text-lg sm:text-xl font-black text-clinic-text leading-snug">{{ $title }}</h2>
    @if($description)
        <p class="text-xs text-clinic-muted font-medium leading-relaxed max-w-[92%] mx-auto">{{ $description }}</p>
    @endif
</div>
