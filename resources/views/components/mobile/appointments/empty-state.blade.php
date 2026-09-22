@props([
    'tab' => 'upcoming',
    'title' => 'لا توجد مواعيد قادمة',
    'message' => 'ليس لديك أي كشوفات أو مواعيد مجدولة حالياً. احجز موعدك الطبي الآن بكل سهولة.',
    'icon' => 'calendar_today',
    'showButton' => true,
    'buttonText' => 'احجز موعدك الآن',
    'buttonUrl' => '/mobile/booking',
])

@php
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
<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-7 text-center space-y-4 shadow-xs my-2 select-none">
    <!-- Icon Container with Soft Glow & 1px Border -->
    <div class="w-16 h-16 rounded-3xl {{ $iconStyles }} flex items-center justify-center mx-auto border shadow-2xs">
        <span class="material-symbols-outlined text-[32px]">{{ $icon }}</span>
    </div>

    <!-- Title & Explanation -->
    <div class="space-y-1 max-w-[280px] mx-auto">
        <h4 class="text-sm font-black text-clinic-text">{{ $title }}</h4>
        <p class="text-xs text-clinic-muted leading-relaxed font-medium">{{ $message }}</p>
    </div>

    <!-- Optional Branded Gradient CTA Button -->
    @if ($showButton)
        <a href="{{ $buttonUrl }}"
           class="inline-flex items-center justify-center gap-2 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white text-xs font-black px-6 py-3 rounded-2xl shadow-md shadow-clinic-primary/20 hover:shadow-lg active:scale-[0.98] transition-all cursor-pointer">
            <span class="material-symbols-outlined text-[18px]">add_circle</span>
            <span>{{ $buttonText }}</span>
        </a>
    @endif
</div>
