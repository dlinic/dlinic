@props([
    'bookingId' => '',
    'status' => null,
    'statusKey' => 'unknown',
    'doctorName' => null,
    'doctorSpecialty' => null,
    'avatar' => '',
    'service' => null,
    'patientName' => null,
    'patientPhone' => '',
    'date' => null,
    'time' => '--',
    'timeLabel' => null,
    'queueNumber' => null,
    'fee' => null,
    'paidStatus' => null,
    'qrCode' => '',
    'isOnline' => false,
])

@php
    $status = $status ?? __('mobile.booking.not_specified');
    $doctorName = $doctorName ?? __('mobile.booking.not_specified');
    $doctorSpecialty = $doctorSpecialty ?? __('mobile.booking.not_specified');
    $service = $service ?? __('mobile.booking.not_specified');
    $patientName = $patientName ?? __('mobile.booking.not_specified');
    $date = $date ?? __('mobile.booking.not_specified');
    $fee = $fee ?? __('mobile.booking.appointment_details.not_available');
    $paidStatus = $paidStatus ?? __('mobile.booking.not_specified');
    $resolvedAvatar = $avatar ?: null;
    $statusBadgeClass = match($statusKey) {
        'confirmed' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
        'cancelled', 'rejected' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20',
        'rescheduled', 'pending' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
        default => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
    };
@endphp

{{--
    ==============================================================================
    🌟 Digital Boarding Pass Ticket Component (Clean Unified Style)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 overflow-hidden shadow-sm relative select-none text-start">
    <!-- 1. Ticket Header Row (Clean unified card style without gradient) -->
    <div class="p-3.5 border-b border-clinic-border/60 flex items-center justify-between gap-2 bg-clinic-bg-subtle/40">
        <div class="flex items-center gap-2 min-w-0">
            <div class="w-8 h-8 rounded-xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/15">
                <span class="material-symbols-outlined text-[18px]">confirmation_number</span>
            </div>
            <div class="min-w-0">
                <span class="text-[10px] text-clinic-muted font-bold block">{{ __('mobile.booking.appointment_details.electronic_ticket_label') }}</span>
                <span class="text-xs font-mono font-black tracking-wider text-clinic-primary truncate block dir-ltr" id="ticket-booking-code">{{ $bookingId }}</span>
            </div>
        </div>

        <span class="{{ $statusBadgeClass }} text-[11px] font-black px-2.5 py-1 rounded-xl border shadow-2xs shrink-0 flex items-center gap-1.5" id="appointment-status-badge">
            <span class="w-1.5 h-1.5 rounded-full bg-current animate-pulse"></span>
            <span>{{ $status }}</span>
        </span>
    </div>

    <!-- 2. Doctor & Service Identity -->
    <div class="p-4 border-b border-clinic-border/60">
        <div class="flex items-center gap-3.5">
            <div class="relative shrink-0 w-14 h-14">
                @if ($resolvedAvatar)
                    <img src="{{ $resolvedAvatar }}"
                         alt="{{ $doctorName }}"
                         class="w-14 h-14 rounded-2xl object-cover border border-clinic-border shadow-2xs"/>
                @else
                    <div class="w-14 h-14 rounded-2xl bg-clinic-primary/10 text-clinic-primary border border-clinic-border flex items-center justify-center">
                        <span class="material-symbols-outlined text-[24px]">medical_services</span>
                    </div>
                @endif
            </div>
            <div class="min-w-0 flex-1">
                <h4 class="text-sm font-black text-clinic-text truncate">{{ $doctorName }}</h4>
                <p class="text-[11px] text-clinic-muted font-medium truncate mt-0.5">{{ $doctorSpecialty }}</p>
                <div class="inline-flex items-center gap-1 mt-1 text-[11px] font-bold text-clinic-primary bg-clinic-primary/10 px-2.5 py-0.5 rounded-full">
                    <span class="material-symbols-outlined text-[13px]">medical_services</span>
                    <span class="truncate">{{ $service }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Ticket Notch Divider (Boarding Pass Perforation) -->
    <div class="relative py-2 flex items-center justify-center">
        <!-- Left Notch -->
        <div class="absolute -left-3 w-6 h-6 rounded-full bg-clinic-bg border-r border-clinic-border/80"></div>
        <!-- Right Notch -->
        <div class="absolute -right-3 w-6 h-6 rounded-full bg-clinic-bg border-l border-clinic-border/80"></div>
        <!-- Perforated Line -->
        <div class="w-full mx-6 border-t-2 border-dashed border-clinic-border/70"></div>
    </div>

    <!-- 4. Patient & Booking Information Grid -->
    <div class="p-4 pt-1 space-y-3.5">
        <!-- Patient Info Strip -->
        <div class="flex items-center justify-between bg-clinic-bg-subtle/70 px-3.5 py-2.5 rounded-2xl border border-clinic-border/50 text-xs">
            <div class="flex items-center gap-2 min-w-0">
                <div class="w-6 h-6 rounded-lg bg-clinic-primary/10 text-clinic-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[15px]">person</span>
                </div>
                <span class="font-black text-clinic-text truncate">{{ $patientName }}</span>
            </div>
            <span class="font-mono font-bold text-clinic-muted text-xs shrink-0 dir-ltr">{{ $patientPhone }}</span>
        </div>

        <!-- Cohesive Key-Value Grid -->
        <div class="bg-clinic-bg-subtle/60 rounded-2xl border border-clinic-border/50 divide-y divide-clinic-border/40 text-xs overflow-hidden">
            <div class="grid grid-cols-2 divide-x divide-x-reverse divide-clinic-border/40 p-3">
                <div class="pe-1 ps-2 space-y-0.5">
                    <span class="text-[10px] text-clinic-muted font-bold block flex items-center gap-1">
                        <span class="material-symbols-outlined text-[13px] text-clinic-primary">calendar_today</span>
                        <span>{{ __('mobile.booking.appointment_details.date_and_day') }}</span>
                    </span>
                    <span class="font-black text-clinic-text text-xs block leading-tight truncate">{{ $date }}</span>
                </div>
                <div class="ps-1 pe-2 space-y-0.5">
                    <span class="text-[10px] text-clinic-muted font-bold block flex items-center gap-1">
                        <span class="material-symbols-outlined text-[13px] text-clinic-primary">schedule</span>
                        <span>{{ $timeLabel ?? __('mobile.booking.appointment_details.scheduled_time') }}</span>
                    </span>
                    <span class="font-mono font-black text-clinic-primary text-xs block leading-tight">{{ $time }}</span>
                    @if ($queueNumber)
                        <span class="text-[10px] font-black text-clinic-text block">{{ __('mobile.booking.appointment_details.your_queue_number', ['number' => $queueNumber]) }}</span>
                    @endif
                </div>
            </div>
            <div class="grid grid-cols-2 divide-x divide-x-reverse divide-clinic-border/40 p-3">
                <div class="pe-1 ps-2 space-y-0.5">
                    <span class="text-[10px] text-clinic-muted font-bold block flex items-center gap-1">
                        <span class="material-symbols-outlined text-[13px] text-clinic-primary">payments</span>
                        <span>{{ __('mobile.booking.appointment_details.consultation_fee') }}</span>
                    </span>
                    <span class="font-mono font-black text-clinic-text text-xs block leading-tight">{{ $fee }}</span>
                </div>
                <div class="ps-1 pe-2 space-y-0.5">
                    <span class="text-[10px] text-clinic-muted font-bold block flex items-center gap-1">
                        @php($bookingOff = in_array($statusKey, ['cancelled', 'rejected'], true))
                        <span class="material-symbols-outlined text-[13px] {{ $bookingOff ? 'text-clinic-muted' : 'text-emerald-500' }}">{{ $bookingOff ? 'money_off' : 'check_circle' }}</span>
                        <span>{{ __('mobile.booking.appointment_details.payment_status') }}</span>
                    </span>
                    <span class="font-bold {{ $bookingOff ? 'text-clinic-muted' : 'text-emerald-600 dark:text-emerald-400' }} text-[11px] block leading-tight">{{ $paidStatus }}</span>
                </div>
            </div>
        </div>

        <!-- 5. VIP Framed QR Scanner Pass (a cancelled booking has nothing to scan; an online one has no check-in) -->
        @if ($isOnline)
        @elseif (in_array($statusKey, ['cancelled', 'rejected'], true))
        <div class="pt-3 border-t border-clinic-border/50 flex items-center justify-center gap-1.5 text-center text-[11px] font-bold text-clinic-muted">
            <span class="material-symbols-outlined text-[16px] text-rose-500">qr_code_2</span>
            <span>{{ __('الحجز ده ملغي، فمفيش رمز حضور.') }}</span>
        </div>
        @else
        <!-- 5. VIP Framed QR Scanner Pass -->
        <div class="pt-3 border-t border-clinic-border/50 flex flex-col items-center space-y-2 text-center">
            <div class="p-3 bg-white rounded-2xl shadow-sm border border-slate-200 relative group">
                <!-- Viewfinder Corner Accents -->
                <div class="absolute top-1 right-1 w-3 h-3 border-t-2 border-r-2 border-clinic-primary rounded-tr-md"></div>
                <div class="absolute top-1 left-1 w-3 h-3 border-t-2 border-l-2 border-clinic-primary rounded-tl-md"></div>
                <div class="absolute bottom-1 right-1 w-3 h-3 border-b-2 border-r-2 border-clinic-primary rounded-br-md"></div>
                <div class="absolute bottom-1 left-1 w-3 h-3 border-b-2 border-l-2 border-clinic-primary rounded-bl-md"></div>

                @if($qrCode)
                    <img src="{{ $qrCode }}" alt="QR Code" class="w-36 h-36 object-contain" />
                @else
                    <div class="w-36 h-36 flex items-center justify-center text-center text-[10px] text-slate-500 font-bold">{{ $bookingId ?: __('mobile.booking.appointment_details.booking_code_placeholder') }}</div>
                @endif
            </div>
            <span class="text-[10px] text-clinic-muted font-bold block leading-relaxed max-w-[270px]">
                {{ __('mobile.booking.appointment_details.scan_kiosk_note') }}
            </span>
        </div>
        @endif
    </div>
</div>
