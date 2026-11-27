@props(['categories'])

@php
    $allLabel = $categories[0] ?? __('mobile.profile.components.filter_all');
    $allCount = null;
    if (preg_match('/\((\d+)\)/u', (string) $allLabel, $matches)) {
        $allCount = $matches[1];
    }
    $categoryLabels = array_slice($categories, 1);
    $categoryIcons = [
        'الحمية والتغذية' => ['restaurant', 'text-emerald-500'],
        'Diet & Nutrition' => ['restaurant', 'text-emerald-500'],
        'النشاط البدني' => ['directions_walk', 'text-blue-500'],
        'Physical Activity' => ['directions_walk', 'text-blue-500'],
        'الأدوية' => ['medication', 'text-purple-500'],
        'Medications' => ['medication', 'text-purple-500'],
    ];
@endphp

<div class="flex items-center gap-2 overflow-x-auto hide-scrollbar py-1" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <button type="button"
            class="diet-filter-btn px-3.5 py-1.5 rounded-xl text-xs font-black transition-all shadow-2xs whitespace-nowrap bg-clinic-primary text-white border border-clinic-primary cursor-pointer"
            data-filter="all">
        {{ __('mobile.profile.components.filter_all') }}@if($allCount !== null) ({{ $allCount }})@endif
    </button>
    @foreach ($categoryLabels as $category)
        @php [$icon, $iconColor] = $categoryIcons[$category] ?? ['category', 'text-clinic-primary']; @endphp
        <button type="button"
                class="diet-filter-btn px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text cursor-pointer flex items-center gap-1.5"
                data-filter="{{ $category }}">
            <span class="material-symbols-outlined text-[16px] {{ $iconColor }}">{{ $icon }}</span>
            <span>{{ $category }}</span>
        </button>
    @endforeach
</div>
