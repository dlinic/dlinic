@props([
    'myTurn' => 15,
])

@php
    $alertTurn = max(1, $myTurn - 1);
@endphp

{{--
    ==============================================================================
    🌟 Smart Audio & Vibration Alert Banner (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-4 shadow-xs flex items-start gap-3 select-none text-start">
    <div
        class="w-9 h-9 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0 mt-0.5 shadow-2xs">
        <span class="material-symbols-outlined text-[19px]">notifications_active</span>
    </div>
    <div class="min-w-0 space-y-1">
        <h5 class="text-xs font-black text-clinic-text">{{ __('mobile.booking.queue_comp.smart_alert_title') }}</h5>
        <p class="text-[11px] text-clinic-muted leading-relaxed font-medium">
            {{ __('mobile.booking.queue_comp.smart_alert_desc_prefix') }} <span class="font-mono font-bold text-clinic-primary">#{{ $alertTurn }}</span> {{ __('mobile.booking.queue_comp.smart_alert_desc_suffix') }}
        </p>
    </div>
</div>
