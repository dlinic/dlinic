@props([
    'categories' => ['الكل (5)', 'تحاليل دم (3)', 'أشعة وموجات (1)', 'رسم قلب (1)'],
    'activeIndex' => 0
])

<!-- 🌟 شريط فلاتر التصنيف السريع للتحاليل والأشعة -->
<div class="flex items-center gap-2 overflow-x-auto hide-scrollbar pb-1 text-xs font-bold select-none" id="lab-report-filters" dir="rtl">
    @foreach ($categories as $index => $category)
        @php
            $filterKey = match($index) {
                1 => 'blood',
                2 => 'radiology',
                3 => 'ecg',
                default => 'all',
            };
        @endphp
        <button type="button" 
                data-filter="{{ $filterKey }}"
                class="lab-filter-pill px-3.5 py-1.5 rounded-xl border transition-all cursor-pointer whitespace-nowrap active:scale-95 {{ $index === $activeIndex ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:border-clinic-primary/40' }}">
            {{ $category }}
        </button>
    @endforeach
</div>
