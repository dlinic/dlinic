@props([
    'totalCount' => 3,
    'adultCount' => 1,
    'childCount' => 2,
])

<div class="flex items-center gap-2 overflow-x-auto hide-scrollbar py-1" id="family-category-tabs">
    <button type="button"
            class="family-tab-btn px-4 py-2 rounded-2xl text-xs font-black transition-all cursor-pointer bg-clinic-primary text-white border border-clinic-primary shadow-2xs flex items-center gap-1.5 shrink-0"
            data-filter="all">
        <span class="material-symbols-outlined text-[16px]">groups</span>
        <span>{{ __('mobile.profile.components.filter_all') }} ({{ $totalCount }})</span>
    </button>

    <button type="button"
            class="family-tab-btn px-4 py-2 rounded-2xl text-xs font-bold transition-all cursor-pointer bg-clinic-card text-clinic-muted border border-clinic-border hover:border-clinic-primary/40 flex items-center gap-1.5 shrink-0"
            data-filter="adult">
        <span class="material-symbols-outlined text-[16px]">person</span>
        <span>{{ __('mobile.profile.components.family_adults_tab', ['count' => $adultCount]) }}</span>
    </button>

    <button type="button"
            class="family-tab-btn px-4 py-2 rounded-2xl text-xs font-bold transition-all cursor-pointer bg-clinic-card text-clinic-muted border border-clinic-border hover:border-clinic-primary/40 flex items-center gap-1.5 shrink-0"
            data-filter="child">
        <span class="material-symbols-outlined text-[16px]">child_care</span>
        <span>{{ __('mobile.profile.components.family_children_tab', ['count' => $childCount]) }}</span>
    </button>
</div>
