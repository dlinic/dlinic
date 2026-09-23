@props(['categories'])

<div class="flex items-center gap-2 overflow-x-auto hide-scrollbar py-1" dir="rtl">
    <button type="button"
            class="diet-filter-btn px-3.5 py-1.5 rounded-xl text-xs font-black transition-all shadow-2xs whitespace-nowrap bg-clinic-primary text-white border border-clinic-primary cursor-pointer"
            data-filter="all">
        الكل (3)
    </button>
    <button type="button"
            class="diet-filter-btn px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text cursor-pointer flex items-center gap-1.5"
            data-filter="الحمية والتغذية">
        <span class="material-symbols-outlined text-[16px] text-emerald-500">restaurant</span>
        <span>الحمية والتغذية</span>
    </button>
    <button type="button"
            class="diet-filter-btn px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text cursor-pointer flex items-center gap-1.5"
            data-filter="النشاط البدني">
        <span class="material-symbols-outlined text-[16px] text-blue-500">directions_walk</span>
        <span>النشاط البدني</span>
    </button>
    <button type="button"
            class="diet-filter-btn px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap bg-clinic-card text-clinic-muted border border-clinic-border hover:text-clinic-text cursor-pointer flex items-center gap-1.5"
            data-filter="الأدوية">
        <span class="material-symbols-outlined text-[16px] text-purple-500">medication</span>
        <span>الأدوية</span>
    </button>
</div>
