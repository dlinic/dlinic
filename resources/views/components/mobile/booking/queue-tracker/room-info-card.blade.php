@props([
    'clinicRoom' => null,
    'doctorStatus' => null,
    'doctorName' => null,
])
@php
    $clinicRoom = $clinicRoom ?? __('mobile.booking.not_specified');
    $doctorStatus = $doctorStatus ?? __('mobile.booking.queue_comp.default_wait');
    $doctorName = $doctorName ?? __('mobile.booking.not_specified');
@endphp

<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-4 shadow-xs space-y-2.5 select-none text-start">
    <div class="flex items-center justify-between text-xs gap-3">
        <span class="text-clinic-muted font-bold shrink-0">{{ __('mobile.booking.queue_comp.clinic_room_label') }}</span>
        <span class="font-bold text-clinic-text text-end">{{ $clinicRoom }}</span>
    </div>

    <div class="pt-2 border-t border-clinic-border/50 flex items-center justify-between text-xs gap-3">
        <span class="text-clinic-muted font-bold shrink-0">{{ __('mobile.booking.queue_comp.doctor_status_label') }}</span>
        <span class="font-bold text-emerald-600 dark:text-emerald-400 text-end">{{ $doctorStatus }}</span>
    </div>
</div>
