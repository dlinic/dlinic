@props(['categories' => []])
<div class="flex items-center gap-2 overflow-x-auto hide-scrollbar py-1" dir="rtl">
    <button type="button"
            class="history-filter-btn px-3.5 py-1.5 rounded-xl text-xs font-black transition-all shadow-2xs whitespace-nowrap bg-clinic-primary text-white border border-clinic-primary cursor-pointer"
            data-filter="all">
        {{ $categories[0] ?? 'الكل (0)' }}
    </button>
    <button type="button"
            class="history-filter-btn px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text cursor-pointer flex items-center gap-1.5"
            data-filter="allergies">
        <span class="material-symbols-outlined text-[15px] text-rose-500">emergency</span>
        <span>{{ $categories[1] ?? 'الحساسية (0)' }}</span>
    </button>
    <button type="button"
            class="history-filter-btn px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text cursor-pointer flex items-center gap-1.5"
            data-filter="chronic">
        <span class="material-symbols-outlined text-[15px] text-blue-500">cardiology</span>
        <span>{{ $categories[2] ?? 'الأمراض المزمنة (0)' }}</span>
    </button>
    <button type="button"
            class="history-filter-btn px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text cursor-pointer flex items-center gap-1.5"
            data-filter="surgeries">
        <span class="material-symbols-outlined text-[15px] text-purple-500">medical_services</span>
        <span>{{ $categories[3] ?? 'العمليات (0)' }}</span>
    </button>
    <button type="button"
            class="history-filter-btn px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text cursor-pointer flex items-center gap-1.5"
            data-filter="family">
        <span class="material-symbols-outlined text-[15px] text-amber-500">family_history</span>
        <span>{{ $categories[4] ?? 'التاريخ العائلي (0)' }}</span>
    </button>
</div>
