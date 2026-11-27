@props([
    'tab' => 'upcoming',
    'title' => null,
    'message' => null,
    'icon' => 'calendar_today',
    'showButton' => true,
    'buttonText' => null,
    'buttonUrl' => '/mobile/booking',
])

@php
    $title = $title ?? __('mobile.appointments.empty_upcoming_title');
    $message = $message ?? __('mobile.appointments.empty_upcoming_msg');
    $buttonText = $buttonText ?? __('mobile.appointments.book_now_btn');
    $iconStyles = match($tab) {
        'upcoming' => 'bg-clinic-primary-soft text-clinic-primary border-clinic-primary/20',
        'past' => 'bg-slate-500/10 text-slate-500 dark:text-slate-400 border-slate-500/20',
        'cancelled' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
        default => 'bg-clinic-primary-soft text-clinic-primary border-clinic-primary/20',
    };
@endphp

{{--
    ==============================================================================
    🌟 Appointments Tab Empty State Card Component (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-6 text-center space-y-5 shadow-xs my-3 select-none relative overflow-hidden">
    <!-- Ambient subtle background glow -->
    <div class="absolute -top-12 -right-12 w-32 h-32 bg-clinic-primary/10 rounded-full blur-2xl pointer-events-none"></div>

    <!-- Icon Container with Soft Dual-Tone Glow -->
    <div class="relative w-20 h-20 mx-auto flex items-center justify-center">
        <div class="absolute inset-0 rounded-3xl bg-clinic-primary/10 animate-pulse"></div>
        <div class="relative w-16 h-16 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shadow-xs">
            <span class="material-symbols-outlined text-[32px]">{{ $icon }}</span>
        </div>
    </div>

    <!-- Title & Explanation -->
    <div class="space-y-1.5 max-w-[280px] mx-auto">
        <h4 class="text-base font-black text-clinic-text tracking-tight">{{ $title }}</h4>
        <p class="text-xs text-clinic-muted leading-relaxed font-medium">{{ $message }}</p>
    </div>

    <!-- Optional Branded Gradient CTA Button -->
    @if ($showButton)
        <a href="{{ $buttonUrl }}"
           class="inline-flex items-center justify-center gap-2 bg-gradient-to-r from-clinic-primary via-clinic-primary to-clinic-accent text-white text-xs font-black px-6 py-3.5 rounded-2xl shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all cursor-pointer">
            <span class="material-symbols-outlined text-[18px]">add_circle</span>
            <span>{{ $buttonText }}</span>
        </a>
    @endif

    <!-- 🌟 Helpful Features Strip to enrich the screen -->
    <div class="pt-4 border-t border-clinic-border/50 grid grid-cols-3 gap-2 text-center">
        <div class="p-2 rounded-xl bg-clinic-bg-subtle/70 border border-clinic-border/40">
            <span class="material-symbols-outlined text-[16px] text-clinic-primary block mx-auto mb-1">flash_on</span>
            <span class="text-[9px] font-bold text-clinic-text block">{{ __('mobile.appointments.feature_instant_confirm') }}</span>
        </div>
        <div class="p-2 rounded-xl bg-clinic-bg-subtle/70 border border-clinic-border/40">
            <span class="material-symbols-outlined text-[16px] text-emerald-500 block mx-auto mb-1">radar</span>
            <span class="text-[9px] font-bold text-clinic-text block">{{ __('mobile.appointments.feature_live_queue') }}</span>
        </div>
        <div class="p-2 rounded-xl bg-clinic-bg-subtle/70 border border-clinic-border/40">
            <span class="material-symbols-outlined text-[16px] text-sky-500 block mx-auto mb-1">notifications_active</span>
            <span class="text-[9px] font-bold text-clinic-text block">{{ __('mobile.appointments.feature_reminders') }}</span>
        </div>
    </div>
</div>
