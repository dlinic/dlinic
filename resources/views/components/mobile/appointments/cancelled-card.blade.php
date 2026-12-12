@props([
    'apt' => [],
])

@php
    $isAr = app()->getLocale() === 'ar';
    $appointmentId = $apt['appointment_id'] ?? $apt['id'] ?? null;
    $bookingCode = $apt['booking_code'] ?? $apt['id'] ?? '';
    $detailsUrl = $appointmentId
        ? route('mobile.booking.appointment-details', ['appointment_id' => $appointmentId, 'booking_code' => $bookingCode])
        : null;
    $serviceName = $apt['service_name'] ?? (is_array($apt['service'] ?? null) ? ($apt['service']['title'] ?? __('mobile.appointments.default_service')) : ($apt['service'] ?? __('mobile.appointments.default_service')));
    $branchName = $apt['branch_name'] ?? $apt['branch'] ?? __('mobile.appointments.default_branch');
    
    // Localized Date Formatter
    $rawDate = (string) ($apt['date'] ?? $apt['appointment_date'] ?? '');
    $timestamp = $rawDate !== '' ? strtotime($rawDate) : false;
    $days = ['Sunday' => 'الأحد', 'Monday' => 'الإثنين', 'Tuesday' => 'الثلاثاء', 'Wednesday' => 'الأربعاء', 'Thursday' => 'الخميس', 'Friday' => 'الجمعة', 'Saturday' => 'السبت'];
    $months = [
        'January' => 'يناير', 'February' => 'فبراير', 'March' => 'مارس', 'April' => 'أبريل',
        'May' => 'مايو', 'June' => 'يونيو', 'July' => 'يوليو', 'August' => 'أغسطس',
        'September' => 'سبتمبر', 'October' => 'أكتوبر', 'November' => 'نوفمبر', 'December' => 'ديسمبر'
    ];
    if ($timestamp) {
        if ($isAr) {
            $dayName = $days[date('l', $timestamp)] ?? '';
            $monthName = $months[date('F', $timestamp)] ?? '';
            $date = $dayName . ' ' . date('j', $timestamp) . ' ' . $monthName . ' ' . date('Y', $timestamp);
        } else {
            $date = date('l j F Y', $timestamp);
        }
    } else {
        $date = $rawDate;
    }

    $rawTime = $apt['time_display'] ?? $apt['time'] ?? $apt['start_time'] ?? '';
    $time = $isAr ? str_replace(['AM', 'PM', 'am', 'pm'], ['ص', 'م', 'ص', 'م'], $rawTime) : $rawTime;

    $rawStatus = $apt['status'] ?? 'cancelled';
    // Unpaid bookings that hit the payment deadline are stored as "rejected" (the repeat
    // non-payment check relies on it), but nobody rejected them: show them as cancelled.
    $reasonText = (string) ($apt['rejection_reason'] ?? $apt['cancel_reason'] ?? '');
    if ($rawStatus === 'rejected' && (str_contains($reasonText, 'مهلة السداد') || str_contains(strtolower($reasonText), 'payment deadline'))) {
        $rawStatus = 'cancelled';
    }
    $status = match ($rawStatus) {
        'cancelled' => __('mobile.appointments.status_cancelled'),
        'rejected' => __('mobile.appointments.status_rejected'),
        default => $rawStatus,
    };
    $badgeClass = $apt['badge_class'] ?? 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20';
    $badgeIcon = $apt['badge_icon'] ?? 'cancel';
    $cancelReason = $apt['cancel_reason'] ?? $apt['rejection_reason'] ?? __('mobile.appointments.default_cancel_reason');
    $canInstantReschedule = !empty($apt['can_instant_reschedule']);
@endphp

<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-4 shadow-xs space-y-3 select-none text-start">
    <!-- الرأس: اسم الخدمة والحالة -->
    <x-mobile.appointments.for-member :apt="$apt"/>
    <div class="flex items-center justify-between gap-2 border-b border-clinic-border/50 pb-2.5">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-rose-500/10 text-rose-500 flex items-center justify-center shrink-0 border border-rose-500/20">
                <span class="material-symbols-outlined text-[18px]">event_busy</span>
            </div>
            <div class="min-w-0">
                <h5 class="text-xs font-black text-clinic-text truncate">{{ $serviceName }}</h5>
                <span class="text-[10px] text-clinic-muted font-bold block truncate mt-0.5">{{ $branchName }}</span>
            </div>
        </div>

        <span
            class="inline-flex items-center gap-1 text-[9px] font-black px-2.5 py-1 rounded-full {{ $badgeClass }} border shrink-0 whitespace-nowrap shadow-2xs">
            <span class="material-symbols-outlined text-[13px]">{{ $badgeIcon }}</span>
            <span>{{ $status }}</span>
        </span>
    </div>

    <!-- تاريخ الموعد الملغي (قابل للنقر) -->
    <a href="{{ $detailsUrl ?? '#' }}"
       class="block bg-clinic-bg-subtle/80 hover:bg-clinic-bg-subtle rounded-2xl p-2.5 border border-clinic-border/50 transition-colors cursor-pointer">
        <div class="flex items-center justify-between text-xs font-bold text-clinic-text">
            <div class="flex items-center gap-1.5 min-w-0 truncate">
                <span class="material-symbols-outlined text-[16px] text-clinic-muted shrink-0">schedule</span>
                <span class="truncate">{{ $date }}</span>
            </div>
            <span class="text-[10px] text-clinic-muted font-mono font-bold shrink-0 dir-ltr">{{ $time }}</span>
        </div>
    </a>

    <div class="bg-clinic-bg-subtle/80 p-3 rounded-2xl text-[10px] border border-clinic-border/50 space-y-1">
        <span class="text-[9px] text-clinic-muted font-black block">{{ __('mobile.appointments.cancel_details_label') }}</span>
        <p class="font-medium text-clinic-text leading-relaxed">{{ $cancelReason }}</p>
    </div>

    <div class="flex items-center justify-between pt-0.5 gap-2">
        @if ($canInstantReschedule)
            <a href="{{ route('mobile.booking') }}"
               class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white text-xs font-black py-2.5 rounded-xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">event_repeat</span>
                <span>{{ __('mobile.appointments.choose_alternative_slot') }}</span>
            </a>
        @else
            <span class="text-[10px] text-clinic-muted font-mono font-bold dir-ltr shrink-0">{{ $bookingCode }}</span>
            <a href="{{ route('mobile.booking') }}"
               class="text-[11px] font-black text-clinic-primary bg-clinic-primary-soft hover:bg-clinic-primary hover:text-white px-3.5 py-1.5 rounded-xl border border-clinic-primary/20 transition-all cursor-pointer shadow-2xs active:scale-95">
                {{ __('mobile.appointments.book_new_visit') }}
            </a>
        @endif
    </div>

    @if ($detailsUrl)
        <a href="{{ $detailsUrl }}"
           class="w-full text-[11px] font-black text-clinic-text bg-clinic-bg-subtle hover:bg-clinic-bg-subtle/60 py-2 rounded-xl border border-clinic-border/70 transition-all cursor-pointer active:scale-[0.98] flex items-center justify-center gap-1.5">
            <span class="material-symbols-outlined text-[16px]">receipt_long</span>
            <span>{{ __('mobile.appointments.view_cancelled_details') }}</span>
        </a>
    @endif
</div>
