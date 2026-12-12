@props([
    'apt' => [],
])

@php
    $isAr = app()->getLocale() === 'ar';
    $appointmentId = $apt['appointment_id'] ?? $apt['id'] ?? 1;
    $bookingCode = $apt['booking_code'] ?? $apt['id'] ?? '';
    $serviceName = $apt['service_name'] ?? (is_array($apt['service'] ?? null) ? ($apt['service']['title'] ?? __('mobile.appointments.default_service')) : ($apt['service'] ?? __('mobile.appointments.default_service')));
    $branchName = $apt['branch_name'] ?? $apt['branch'] ?? __('mobile.appointments.default_branch');
    
    // Localized Date Formatter
    $rawDate = $apt['date'] ?? $apt['appointment_date'] ?? '';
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

    $rawStatus = $apt['status'] ?? 'completed';
    $status = $rawStatus === 'completed' ? __('mobile.appointments.status_completed') : $rawStatus;
    $badgeClass = $apt['badge_class'] ?? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20';
    $badgeIcon = $apt['badge_icon'] ?? 'task_alt';
    $diagnosis = $apt['diagnosis'] ?? null;
    $prescriptionId = $apt['prescription_id'] ?? null;
@endphp

<div
    class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-4 shadow-xs space-y-3 transition-all hover:border-clinic-primary/40 select-none text-start">
    <!-- الرأس: اسم الخدمة والحالة -->
    <x-mobile.appointments.for-member :apt="$apt"/>
    <div class="flex items-center justify-between gap-2 border-b border-clinic-border/50 pb-2.5">
        <div class="flex items-center gap-2.5 min-w-0">
            <div
                class="w-9 h-9 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                <span class="material-symbols-outlined text-[18px]">medical_services</span>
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

    <!-- تاريخ الزيارة والتوقيت (قابل للنقر لفتح التفاصيل) -->
    <a href="{{ route('mobile.booking.appointment-details', ['appointment_id' => $appointmentId, 'booking_code' => $bookingCode]) }}"
       class="block bg-clinic-bg-subtle/80 hover:bg-clinic-bg-subtle rounded-2xl p-2.5 border border-clinic-border/50 transition-colors cursor-pointer">
        <div class="flex items-center justify-between text-xs font-bold text-clinic-text">
            <div class="flex items-center gap-1.5 min-w-0 truncate">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0">event_available</span>
                <span class="truncate">{{ $date }}</span>
            </div>
            <span class="text-[10px] text-clinic-muted font-mono font-bold shrink-0 dir-ltr">{{ $time }}</span>
        </div>
    </a>

    @if (!empty($diagnosis))
        <div class="bg-clinic-bg-subtle/80 p-3 rounded-2xl text-[10px] border border-clinic-border/50 space-y-1">
            <span class="text-[9px] text-clinic-muted font-black block">{{ __('mobile.appointments.diagnosis_label') }}</span>
            <p class="font-bold text-clinic-text leading-relaxed">{{ $diagnosis }}</p>
        </div>
    @endif

    <div class="flex items-center justify-between pt-0.5 text-[10px] gap-2">
        @if (!empty($prescriptionId))
            <a href="{{ route('mobile.profile.prescriptions') }}"
               class="font-black text-clinic-primary hover:underline flex items-center gap-1 min-w-0 truncate cursor-pointer">
                <span class="material-symbols-outlined text-[15px] shrink-0">prescriptions</span>
                <span class="truncate">{{ __('mobile.appointments.issued_rx', ['id' => $prescriptionId]) }}</span>
            </a>
        @else
            <a href="{{ route('mobile.booking.appointment-details', ['appointment_id' => $appointmentId, 'booking_code' => $bookingCode]) }}"
               class="text-[10px] font-bold text-clinic-muted hover:text-clinic-text flex items-center gap-1 cursor-pointer">
                <span class="material-symbols-outlined text-[14px]">info</span>
                <span>{{ __('mobile.appointments.view_visit_details') }}</span>
            </a>
        @endif

        <a href="{{ route('mobile.booking') }}"
           class="font-black text-clinic-primary bg-clinic-primary-soft hover:bg-clinic-primary hover:text-white px-3 py-1.5 rounded-xl border border-clinic-primary/20 transition-all cursor-pointer flex items-center gap-1 shrink-0 active:scale-95 shadow-2xs">
            <span class="material-symbols-outlined text-[14px]">add</span>
            <span>{{ __('mobile.appointments.new_visit_btn') }}</span>
        </a>
    </div>
</div>
