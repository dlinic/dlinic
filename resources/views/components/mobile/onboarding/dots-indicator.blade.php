@props([
    'count' => 3,
    'active' => 0,
])

{{--
    ==============================================================================
    🌟 Onboarding Pagination Dots Indicator
    Interactive indicators that reflect the active slide.
    ==============================================================================
--}}
<div class="flex items-center justify-center gap-1.5 pt-2 {{ $count <= 1 ? 'hidden' : '' }}" id="onboarding-dots-container">
    @for($i = 0; $i < $count; $i++)
        <button type="button" 
                data-dot-index="{{ $i }}" 
                aria-label="{{ __('mobile.onboarding.dot_aria', ['number' => $i + 1]) }}"
                class="transition-all duration-300 rounded-full {{ $i === $active ? 'w-6 h-2 bg-clinic-primary' : 'w-2 h-2 bg-clinic-border hover:bg-clinic-muted/50' }} cursor-pointer"></button>
    @endfor
</div>
