@props([
    'counts' => [
        'upcoming' => 0,
        'past' => 0,
        'cancelled' => 0,
    ],
])

{{--
    ==============================================================================
    🌟 Appointments Screen Segmented Control Tab Navigation (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card p-1 rounded-2xl border border-clinic-border/80 shadow-2xs flex items-center justify-between text-xs font-bold select-none gap-1">
    <button type="button"
            data-tab-target="upcoming"
            id="tab-btn-upcoming"
            class="tab-btn flex-1 py-2 px-2 rounded-xl transition-all duration-200 text-center cursor-pointer bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white shadow-xs font-black flex items-center justify-center gap-1.5">
        <span>القادمة</span>
        <span id="count-upcoming" class="tab-count bg-white/20 text-white text-[10px] font-mono font-black px-2 py-0.5 rounded-full min-w-[20px] text-center">
            {{ $counts['upcoming'] }}
        </span>
    </button>

    <button type="button"
            data-tab-target="past"
            id="tab-btn-past"
            class="tab-btn flex-1 py-2 px-2 rounded-xl transition-all duration-200 text-center cursor-pointer text-clinic-muted hover:text-clinic-text font-bold flex items-center justify-center gap-1.5">
        <span>السابقة</span>
        <span id="count-past"
              class="tab-count bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/50 text-[10px] font-mono font-bold px-2 py-0.5 rounded-full min-w-[20px] text-center">
            {{ $counts['past'] }}
        </span>
    </button>

    <button type="button"
            data-tab-target="cancelled"
            id="tab-btn-cancelled"
            class="tab-btn flex-1 py-2 px-2 rounded-xl transition-all duration-200 text-center cursor-pointer text-clinic-muted hover:text-clinic-text font-bold flex items-center justify-center gap-1.5">
        <span>الملغاة</span>
        <span id="count-cancelled"
              class="tab-count bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/50 text-[10px] font-mono font-bold px-2 py-0.5 rounded-full min-w-[20px] text-center">
            {{ $counts['cancelled'] }}
        </span>
    </button>
</div>
