@props([
    'doctorName' => null,
    'service' => null,
    'date' => null,
    'time' => '--',
    'branch' => null,
    'paymentMethod' => null,
    'qrCode' => '',
    'awaitingApproval' => false,
    'isOnline' => false,
])
@php
    $doctorName = $doctorName ?? __('mobile.booking.not_specified');
    $service = $service ?? __('mobile.booking.not_specified');
    $date = $date ?? __('mobile.booking.not_specified');
    $branch = $branch ?? __('mobile.booking.not_specified');
    $paymentMethod = $paymentMethod ?: __('mobile.booking.appointment_details.not_available');
@endphp

<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-4 shadow-xs space-y-3 text-start relative overflow-hidden select-none">
    <!-- Doctor & Specialty Row with Official Badge -->
    <div class="flex items-center justify-between border-b border-clinic-border/50 pb-2.5 gap-2">
        <div class="min-w-0">
            <h4 class="text-xs font-black text-clinic-text truncate">{{ $doctorName }}</h4>
            <span class="text-[10px] text-clinic-muted font-bold block mt-0.5 truncate">{{ $service }}</span>
        </div>
        @if ($awaitingApproval)
            <span class="text-[10px] font-black text-amber-600 dark:text-amber-400 bg-amber-500/10 px-2.5 py-1 rounded-full border border-amber-500/20 shrink-0 flex items-center gap-1">
                <span class="material-symbols-outlined text-[13px]">hourglass_top</span>
                <span>{{ __('mobile.booking.success_comp.awaiting_badge') }}</span>
            </span>
        @else
        <span
            class="text-[10px] font-black text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2.5 py-1 rounded-full border border-emerald-500/20 shrink-0 flex items-center gap-1">
            <span class="material-symbols-outlined text-[13px]">verified</span>
            <span>{{ __('mobile.booking.success_comp.official_confirmed') }}</span>
        </span>
        @endif
    </div>

    <!-- Appointment Key Details Section (Well Structured Cards) -->
    <div class="space-y-2 text-xs">
        <!-- Date & Time Row -->
        <div class="flex items-center justify-between bg-clinic-bg-subtle/70 p-2.5 rounded-2xl border border-clinic-border/50">
            <div class="flex items-center gap-2 text-clinic-muted">
                <div class="w-7 h-7 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[16px]">calendar_today</span>
                </div>
                <span class="font-bold">{{ __('mobile.booking.success_comp.date_time_label') }}</span>
            </div>
            <div class="text-end font-black text-clinic-text flex items-center gap-1.5">
                <span>{{ $date }}</span>
                <span class="text-clinic-muted font-normal">•</span>
                <span class="font-mono text-clinic-primary font-black">{{ $time }}</span>
            </div>
        </div>

        <!-- Branch Row -->
        <div class="flex items-start justify-between bg-clinic-bg-subtle/70 p-2.5 rounded-2xl border border-clinic-border/50 gap-2">
            <div class="flex items-center gap-2 text-clinic-muted shrink-0">
                <div class="w-7 h-7 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[16px]">{{ $isOnline ? 'videocam' : 'location_on' }}</span>
                </div>
                <span class="font-bold">{{ $isOnline ? __('mobile.home.online_place_label') : __('mobile.booking.success_comp.branch_label') }}</span>
            </div>
            <div class="text-end font-bold text-clinic-text text-[11px] leading-snug">
                {{ $branch }}
            </div>
        </div>

        <!-- Payment Status Row -->
        <div class="flex items-center justify-between gap-2 bg-clinic-bg-subtle/70 p-2.5 rounded-2xl border border-clinic-border/50">
            <div class="flex items-center gap-2 text-clinic-muted shrink-0">
                <div class="w-7 h-7 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[16px]">payments</span>
                </div>
                <span class="font-bold">{{ __('mobile.booking.success_comp.payment_status_label') }}</span>
            </div>
            <span class="font-black text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2.5 py-1 rounded-xl border border-emerald-500/20 text-xs text-center leading-snug min-w-0">
                {{ $paymentMethod }}
            </span>
        </div>
    </div>

    <!-- QR Code Section with Dotted Ticket Separator (none until the clinic approves the booking).
         An online consultation has no check-in: it says when the room opens instead. -->
    @if ($isOnline)
    <div class="pt-2.5 border-t border-dashed border-clinic-border/70 flex items-center justify-center gap-1.5 text-center text-[11px] font-bold text-clinic-muted">
        <span class="material-symbols-outlined text-[16px] text-clinic-primary">videocam</span>
        <span>{{ __('mobile.booking.guidelines_card.online_room_opens') }}</span>
    </div>
    @elseif ($awaitingApproval)
    <div class="pt-2.5 border-t border-dashed border-clinic-border/70 flex items-center justify-center gap-1.5 text-center text-[11px] font-bold text-clinic-muted">
        <span class="material-symbols-outlined text-[16px] text-amber-500">qr_code_2</span>
        <span>{{ __('mobile.booking.success_comp.qr_after_approval') }}</span>
    </div>
    @else
    <div class="pt-2.5 border-t border-dashed border-clinic-border/70 flex flex-col items-center space-y-1.5 text-center">
        <div class="p-2 bg-white dark:bg-white rounded-2xl shadow-xs border border-slate-200">
            @if($qrCode)
                <img src="{{ $qrCode }}" alt="QR Code" class="w-28 h-28 object-contain" />
            @else
                <div class="w-28 h-28 flex items-center justify-center text-center text-[10px] text-slate-500 font-bold">{{ __('mobile.booking.success_comp.ticket_code_alt') }}</div>
            @endif
        </div>
        <span class="text-[10px] text-clinic-muted font-bold block leading-relaxed max-w-[260px]">
            {{ __('mobile.booking.success_comp.reception_scan_note') }}
        </span>
    </div>
    @endif
</div>
