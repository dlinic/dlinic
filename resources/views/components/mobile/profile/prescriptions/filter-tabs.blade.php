@props([
    'categories' => null,
    'activeIndex' => 0
])

@php
    $categories = $categories ?? [
        __('mobile.profile.components.rx_filter_default_all'),
        __('mobile.profile.components.rx_filter_default_active'),
        __('mobile.profile.components.rx_filter_default_digital'),
        __('mobile.profile.components.rx_filter_default_scanned'),
    ];
@endphp

<!-- 🌟 شريط التبويب والتصفية السريعة -->
<div class="flex items-center gap-2 overflow-x-auto hide-scrollbar pb-1 text-xs font-bold select-none" id="prescription-filters">
    @foreach ($categories as $index => $category)
        @php
            $filterKey = match($index) {
                1 => 'active',
                2 => 'digital',
                3 => 'scanned',
                default => 'all',
            };
        @endphp
        <button type="button" 
                data-filter="{{ $filterKey }}"
                class="rx-filter-pill px-3.5 py-1.5 rounded-xl border transition-all cursor-pointer whitespace-nowrap active:scale-95 {{ $index === $activeIndex ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:border-clinic-primary/40' }}">
            {{ $category }}
        </button>
    @endforeach
</div>
