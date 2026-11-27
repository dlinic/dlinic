@props([
    'policy' => null,
])
@php
    $policy = $policy ?? __('mobile.booking.reschedule_comp.default_policy');
@endphp

<div class="bg-clinic-card rounded-2xl border border-clinic-border/80 p-4 shadow-2xs flex items-center gap-3 select-none text-start">
    <span class="material-symbols-outlined text-[24px] text-clinic-primary shrink-0">verified_user</span>

    <p class="text-[11px] text-clinic-muted font-medium leading-relaxed flex-1">
        {{ $policy }}
    </p>
</div>
