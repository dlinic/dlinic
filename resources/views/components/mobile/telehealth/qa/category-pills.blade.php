@props([
    'categories' => [],
    'activeCategory' => 'all',
])

<!-- 🌟 فلاتر التبويب السريع المتناسقة تماماً مع صفحات العيادة -->
<div class="flex items-center gap-2 overflow-x-auto hide-scrollbar pb-1 text-xs font-bold select-none" id="qa-category-filters">
    @foreach ($categories as $index => $cat)
        @php
            $catId = is_array($cat) ? ($cat['id'] ?? 'all') : 'all';
            $catName = is_array($cat) ? ($cat['name'] ?? $cat) : $cat;
            $catCount = is_array($cat) ? ($cat['count'] ?? null) : null;
            $isActive = $catId === $activeCategory;
        @endphp
        <button type="button" 
                data-category-id="{{ $catId }}"
                class="qa-category-pill px-3.5 py-1.5 rounded-xl border transition-all cursor-pointer whitespace-nowrap active:scale-95 {{ $isActive ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:border-clinic-primary/40' }}">
            <span>{{ $catName }}</span>
            @if ($catCount)
                <span class="ms-1 text-[10px] {{ $isActive ? 'text-white/80' : 'text-clinic-muted' }}">({{ $catCount }})</span>
            @endif
        </button>
    @endforeach
</div>
