@props([
    'counts' => [
        'upcoming' => 0,
        'past' => 0,
        'cancelled' => 0,
    ],
])

{{--
    ==============================================================================
    🌟 Appointments Screen Segmented Control Tab Navigation (Vibrant Blue per user request)
    ==============================================================================
--}}
<div class="bg-clinic-card p-1 rounded-2xl border border-clinic-border/80 shadow-2xs flex items-center justify-between text-xs font-bold select-none gap-1">
    <button type="button"
            data-tab-target="upcoming"
            id="tab-btn-upcoming"
            class="tab-btn flex-1 py-2 px-2 rounded-xl transition-all duration-200 text-center cursor-pointer bg-clinic-primary text-white shadow-sm shadow-clinic-primary/25 font-black flex items-center justify-center gap-1.5">
        <span>{{ __('mobile.appointments.tab_upcoming') }}</span>
        <span id="count-upcoming" class="tab-count bg-white/20 text-white text-[10px] font-mono font-black px-2 py-0.5 rounded-full min-w-[20px] text-center">
            {{ $counts['upcoming'] }}
        </span>
    </button>

    <button type="button"
            data-tab-target="past"
            id="tab-btn-past"
            class="tab-btn flex-1 py-2 px-2 rounded-xl transition-all duration-200 text-center cursor-pointer text-clinic-muted hover:text-clinic-primary font-bold flex items-center justify-center gap-1.5">
        <span>{{ __('mobile.appointments.tab_past') }}</span>
        <span id="count-past"
              class="tab-count bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/50 text-[10px] font-mono font-bold px-2 py-0.5 rounded-full min-w-[20px] text-center">
            {{ $counts['past'] }}
        </span>
    </button>

    <button type="button"
            data-tab-target="cancelled"
            id="tab-btn-cancelled"
            class="tab-btn flex-1 py-2 px-2 rounded-xl transition-all duration-200 text-center cursor-pointer text-clinic-muted hover:text-clinic-primary font-bold flex items-center justify-center gap-1.5">
        <span>{{ __('mobile.appointments.tab_cancelled') }}</span>
        <span id="count-cancelled"
              class="tab-count bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/50 text-[10px] font-mono font-bold px-2 py-0.5 rounded-full min-w-[20px] text-center">
            {{ $counts['cancelled'] }}
        </span>
    </button>
</div>
