@props([
    'alertPolicy' => null,
])
@php
    $alertPolicy = $alertPolicy ?? __('mobile.booking.waitlist_comp.default_alert_policy');
@endphp

<div class="bg-clinic-card rounded-2xl border border-clinic-border/80 p-4 shadow-2xs space-y-2 select-none text-start">
    <div class="flex items-center justify-between text-clinic-primary">
        <h5 class="text-xs font-black">{{ __('mobile.booking.waitlist_comp.how_it_works_title') }}</h5>
        <span class="material-symbols-outlined text-[20px]">info</span>
    </div>
    <p class="text-[11px] text-clinic-muted leading-relaxed font-medium">
        {{ $alertPolicy }}
    </p>
</div>
