@props([
    'currentTurn' => null,
    'currentTurnDisplay' => null,
    'currentTurnSubtitle' => null,
    'myTurn' => null,
    'remainingPatients' => null,
    'remainingLabel' => null,
    'estimatedWaitTime' => null,
    'isToday' => false,
    'isFuture' => false,
    'appointmentDateFormatted' => '',
    'appointmentTimeFormatted' => '',
])
@php
    $estimatedWaitTime = $estimatedWaitTime ?? __('mobile.booking.queue_comp.default_wait');
@endphp

{{--
    ==============================================================================
    🌟 Realtime Queue Tracker Hero Card Component (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-4 sm:p-5 shadow-xs text-center space-y-3.5 relative overflow-hidden select-none">
    <!-- Top Context Badge -->
    <div class="flex items-center justify-center">
        @if ($isToday)
            <div class="inline-flex items-center gap-2 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 px-3.5 py-1.5 rounded-full text-xs font-bold border border-emerald-500/20">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                </span>
                <span>{{ __('mobile.booking.queue_comp.live_today') }}</span>
            </div>
        @elseif ($isFuture)
            <div class="inline-flex items-center gap-1.5 bg-clinic-primary-light/70 dark:bg-clinic-primary/10 text-clinic-primary px-3.5 py-1.5 rounded-full text-xs font-bold border border-clinic-primary/25">
                <span class="material-symbols-outlined text-[15px]">event</span>
                <span>{{ __('mobile.booking.queue_comp.upcoming_appt_badge', ['date' => $appointmentDateFormatted]) }}</span>
            </div>
        @else
            <div class="inline-flex items-center gap-1.5 bg-clinic-bg-subtle text-clinic-muted px-3.5 py-1.5 rounded-full text-xs font-bold border border-clinic-border">
                <span class="material-symbols-outlined text-[15px]">info</span>
                <span>{{ __('mobile.booking.queue_comp.latest_queue_data') }}</span>
            </div>
        @endif
    </div>

    @if ($isFuture)
        <!-- Future Appointment Informational Guidance Card -->
        <div class="bg-clinic-primary-light/40 dark:bg-clinic-primary/10 border border-clinic-primary/20 rounded-2xl p-3 text-start flex items-start gap-2.5">
            <span class="material-symbols-outlined text-[18px] text-clinic-primary shrink-0 mt-0.5">verified</span>
            <div class="text-[11px] text-clinic-text leading-relaxed font-medium">
                <span class="font-black block text-clinic-primary">{{ __('mobile.booking.queue_comp.confirmed_appt_banner', ['date' => $appointmentDateFormatted, 'time' => $appointmentTimeFormatted ? '— '.$appointmentTimeFormatted : '']) }}</span>
                {{ __('mobile.booking.queue_comp.queue_auto_activate_note') }}
            </div>
        </div>
    @endif

    <!-- Dual Turn Numbers Grid (High Contrast & Distinct Visual Hierarchy) -->
    <div class="grid grid-cols-2 gap-2.5 pt-0.5">
        <div class="bg-gradient-to-b from-emerald-500/10 to-emerald-500/5 p-3.5 rounded-2xl border border-emerald-500/25 flex flex-col justify-between text-center transition-all shadow-2xs min-w-0">
            <span class="text-[10px] text-emerald-700 dark:text-emerald-300 font-bold block">{{ __('mobile.booking.queue_comp.current_turn_label') }}</span>
            <div class="my-1.5 flex items-center justify-center min-h-[38px]">
                @if ($currentTurn && is_numeric($currentTurn))
                    <span class="text-3xl font-black text-emerald-600 dark:text-emerald-400 font-mono tracking-tight" id="current-turn-num">#{{ $currentTurn }}</span>
                @else
                    <span class="text-sm font-black text-emerald-600 dark:text-emerald-400 font-sans tracking-normal leading-snug px-1" id="current-turn-num">
                        {{ $currentTurnDisplay ?? ($isFuture ? __('mobile.booking.queue_comp.activates_visit_day') : __('mobile.booking.queue_comp.waiting_status')) }}
                    </span>
                @endif
            </div>
            <span class="text-[9.5px] font-bold text-clinic-muted block leading-tight px-0.5" title="{{ $currentTurnSubtitle ?? '' }}">
                {{ $currentTurnSubtitle ?? ($isFuture ? __('mobile.booking.queue_comp.when_doctor_starts') : __('mobile.booking.queue_comp.waiting_consult_start')) }}
            </span>
        </div>

        <div class="bg-gradient-to-b from-clinic-primary/15 to-clinic-primary/5 p-3.5 rounded-2xl border-2 border-clinic-primary/40 flex flex-col justify-between text-center shadow-xs transition-all relative min-w-0">
            <span class="text-[10px] text-clinic-primary font-black block">{{ __('mobile.booking.queue_comp.your_turn_label') }}</span>
            <div class="my-1.5 flex items-center justify-center min-h-[38px]">
                @if ($myTurn && is_numeric($myTurn))
                    <span class="text-3xl font-black text-clinic-primary font-mono tracking-tight" id="my-turn-num">#{{ $myTurn }}</span>
                @else
                    <span class="text-sm font-black text-clinic-primary font-sans tracking-normal leading-snug px-1" id="my-turn-num">
                        {{ $myTurn ? '#'.$myTurn : __('mobile.booking.queue_comp.confirmed_short') }}
                    </span>
                @endif
            </div>
            <div class="w-full min-w-0 flex justify-center">
                <span class="w-full max-w-full text-[9.5px] text-clinic-primary font-bold bg-clinic-primary/10 px-1.5 py-0.5 rounded-full block text-center min-w-0" title="{{ $remainingLabel ?? '' }}">
                    {{ $remainingLabel ?? ($isToday ? __('mobile.booking.queue_comp.you_are_next') : __('mobile.booking.queue_comp.per_confirmed_booking')) }}
                </span>
            </div>
        </div>
    </div>

    <div class="bg-clinic-bg-subtle/80 p-3 rounded-2xl border border-clinic-border/60 text-xs">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 text-clinic-muted font-bold text-[11px] shrink-0">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0">timer</span>
                <span>{{ __('mobile.booking.queue_comp.estimated_wait_label') }}</span>
            </div>
            <span class="font-sans font-black text-clinic-primary text-xs shrink-0 text-end" id="estimated-wait-time">
                {{ $estimatedWaitTime }}
            </span>
        </div>
    </div>
</div>
