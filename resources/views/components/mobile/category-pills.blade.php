@props([
    'categories' => [],
    'activeIndex' => 0
])

<div class="flex items-center gap-2 overflow-x-auto hide-scrollbar pb-1 text-xs font-bold select-none">
    @foreach ($categories as $index => $category)
        <button type="button" 
                class="px-3.5 py-1.5 rounded-xl border transition-all cursor-pointer whitespace-nowrap {{ $index === $activeIndex ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:border-clinic-primary/40' }}">
            {{ $category }}
        </button>
    @endforeach
</div>
