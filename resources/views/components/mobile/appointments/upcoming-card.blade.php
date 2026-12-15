@props([
    'apt' => [],
    'hasQueueEnabled' => true,
    'hasVideoEnabled' => true,
])

@php
    $isAr = app()->getLocale() === 'ar';
    $appointmentId = $apt['appointment_id'] ?? $apt['id'] ?? 1;
    $bookingCode = $apt['booking_code'] ?? $apt['id'] ?? '';
    
    // Doctor Details & High-Res Avatar Fallback
    $doctorName = !empty($apt['doctor_name']) ? $apt['doctor_name'] : __('mobile.common.treating_doctor');
    $doctorSpecialty = !empty($apt['doctor_specialty']) ? $apt['doctor_specialty'] : __('mobile.appointments.default_specialty');
    $defaultAvatar = asset('images/default-doctor.svg');
    $rawAvatar = $apt['avatar'] ?? null;
    $avatar = (!empty($rawAvatar) && !str_contains($rawAvatar, 'localhost/images')) ? $rawAvatar : $defaultAvatar;

    // Status Label & Styling
    $statusKey = $apt['status_key'] ?? 'confirmed';
    $rawStatus = $apt['status'] ?? $statusKey;
    $statusTranslations = [
        'confirmed' => __('mobile.appointments.status_confirmed'),
        'pending' => __('mobile.appointments.status_pending'),
        'rescheduled' => __('mobile.appointments.status_rescheduled'),
        'completed' => __('mobile.appointments.status_completed'),
        'cancelled' => __('mobile.appointments.status_cancelled'),
        'rejected' => __('mobile.appointments.status_rejected'),
    ];
    $status = $statusTranslations[$statusKey] ?? $statusTranslations[$rawStatus] ?? ($apt['status_label'] ?? $rawStatus);
    $badgeClass = $apt['badge_class'] ?? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20';
    $badgeIcon = $apt['badge_icon'] ?? 'check_circle';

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

    $branch = $apt['branch_name'] ?? $apt['branch'] ?? __('mobile.appointments.default_branch');
    $serviceTitle = $apt['service_name'] ?? (is_array($apt['service'] ?? null) ? ($apt['service']['title'] ?? null) : null) ?? __('mobile.appointments.default_service');
    $cost = $apt['cost'] ?? $apt['service_price'] ?? null;
    if (is_numeric($cost)) {
        $cost = number_format((float)$cost) . ' ' . __('mobile.common.egp');
    } elseif (! $isAr && str_contains((string) $cost, 'ج.م')) {
        $cost = str_replace('ج.م', __('mobile.common.egp'), (string) $cost);
    }
    $isCheckedIn = ($statusKey === 'checked_in') || isset($apt['queue_note']);
    $isOnline = ($apt['consultation_type'] ?? null) === 'video_call' || (!empty($apt['video_call']['is_video_call']));
    $videoCall = $apt['video_call'] ?? [];
    $videoCallUrl = $videoCall['call_url'] ?? (!empty($videoCall['room_id']) ? route('mobile.telehealth.video-call.room', ['roomId' => $videoCall['room_id']]) : null);
    // The room opens an hour before the consultation (reminders go out the day before and that morning).
    $roomOpensAt = !empty($videoCall['room_opens_at']) ? \Illuminate\Support\Carbon::parse($videoCall['room_opens_at']) : null;
    $videoCallReady = $hasVideoEnabled
        && $isOnline
        && in_array($statusKey, ['confirmed', 'rescheduled'], true)
        && !in_array(($videoCall['status'] ?? null), ['ended', 'missed'], true)
        && ($roomOpensAt === null || now()->gte($roomOpensAt));
@endphp

<div
    class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-4 shadow-xs space-y-3 relative overflow-hidden transition-all hover:border-clinic-primary/40 select-none text-start">
    <!-- الرأس: بيانات الطبيب والحالة -->
    <x-mobile.appointments.for-member :apt="$apt"/>
    <div class="flex items-center justify-between gap-2 border-b border-clinic-border/50 pb-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="relative shrink-0">
                <img src="{{ $avatar }}"
                     alt="{{ $doctorName }}"
                     class="w-12 h-12 rounded-2xl object-cover border border-clinic-border shadow-2xs"
                     data-on-error="this.src={{ Js::from((string) (asset('images/default-doctor.svg'))) }}"/>
                @if ($isCheckedIn)
                    <span class="absolute -top-0.5 -right-0.5 w-3.5 h-3.5 bg-emerald-500 rounded-full ring-2 ring-clinic-card animate-pulse"></span>
                @endif
            </div>
            <div class="min-w-0">
                <h4 class="text-xs font-black text-clinic-text truncate">{{ $doctorName }}</h4>
                <p class="text-[10px] text-clinic-muted font-bold block truncate mt-0.5">{{ $doctorSpecialty }}</p>
            </div>
        </div>

        <div class="flex items-center gap-1.5 shrink-0">
            @if ($isOnline)
                <span class="inline-flex items-center gap-1 text-[9px] font-black px-2 py-0.5 rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/25">
                    <span class="material-symbols-outlined text-[13px]">videocam</span>
                    <span>{{ __('mobile.appointments.online_consultation') }}</span>
                </span>
            @endif
            <span
                class="inline-flex items-center gap-1.5 text-[10px] font-black px-3 py-1 rounded-full {{ $badgeClass }} border whitespace-nowrap shadow-2xs">
                <span class="w-1.5 h-1.5 rounded-full bg-current animate-pulse"></span>
                <span>{{ $status }}</span>
            </span>
        </div>
    </div>

    <!-- شريط الطابور اللحظي في حال وصول المريض وتسجيل الحضور -->
    @if ($isCheckedIn)
        <div class="bg-clinic-primary-soft/60 border border-clinic-primary/30 p-3 rounded-2xl flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="relative flex h-3 w-3 shrink-0">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500"></span>
                </span>
                <div class="min-w-0">
                    <span class="text-xs font-black text-clinic-primary block truncate">
                        {{ __('mobile.appointments.your_queue_turn') }} <span class="font-mono text-sm">#{{ $apt['queue_number'] ?? 3 }}</span>
                    </span>
                    <span class="text-[9px] text-clinic-muted font-bold block truncate">{{ __('mobile.appointments.waiting_lounge_note') }}</span>
                </div>
            </div>
            <span
                class="text-[9px] font-black text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-lg border border-emerald-500/20 shrink-0">
                {{ __('mobile.appointments.live_queue_badge') }}
            </span>
        </div>
    @endif

    <!-- كارت الموعد والمكان الموحد (قابل للنقر لفتح التذكرة) -->
    <a href="{{ route('mobile.booking.appointment-details', ['appointment_id' => $appointmentId, 'booking_code' => $bookingCode]) }}"
       class="block bg-clinic-bg-subtle/80 hover:bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/60 space-y-2 transition-colors cursor-pointer">
        <!-- التاريخ والتوقيت والسعر -->
        <div class="flex items-center justify-between text-xs">
            <div class="flex items-center gap-1.5 text-clinic-text font-black min-w-0 truncate">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0">event_available</span>
                <span class="truncate">{{ $date }}</span>
            </div>
            @if (filled($time))
            <span
                class="font-mono font-black text-clinic-primary bg-clinic-card px-2.5 py-0.5 rounded-lg border border-clinic-border/60 shadow-2xs shrink-0 dir-ltr">
                {{ $time }}
            </span>
            @endif
        </div>

        <!-- تفاصيل الفرع والخدمة والسعر -->
        <div class="pt-1.5 border-t border-clinic-border/40 flex items-center justify-between text-[11px] text-clinic-muted font-bold">
            <div class="flex items-center gap-1 min-w-0 truncate">
                @if ($isOnline)
                    <span class="material-symbols-outlined text-[14px] text-emerald-500 shrink-0">video_camera_front</span>
                    <span class="truncate text-emerald-600 dark:text-emerald-400 font-bold">{{ __('mobile.appointments.remote_video_desc') }}</span>
                @else
                    <span class="material-symbols-outlined text-[14px] text-clinic-primary shrink-0">near_me</span>
                    <span class="truncate">{{ $branch }}</span>
                @endif
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="text-[10px] bg-clinic-card px-2 py-0.5 rounded-md border border-clinic-border/50 text-clinic-text">{{ $serviceTitle }}</span>
                <span class="font-mono font-black text-clinic-primary">{{ $cost }}</span>
            </div>
        </div>
    </a>

    @if ($videoCallReady)
        <a href="{{ $videoCallUrl ?: route('mobile.telehealth.video-call') }}" 
           style="background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;"
           class="w-full text-white text-xs font-black py-3 rounded-2xl shadow-md shadow-emerald-600/30 transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer border border-emerald-400/30">
            <span class="material-symbols-outlined text-[18px]">video_camera_front</span>
            <span>{{ __('mobile.appointments.enter_video_room') }}</span>
        </a>
    @endif

    <div class="flex items-center gap-2 pt-0.5">
        @if ($isCheckedIn && $hasQueueEnabled)
            <a href="{{ route('mobile.booking.queue-tracker', ['appointment_id' => $appointmentId]) }}"
               class="flex-1 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white text-xs font-black py-3 rounded-2xl shadow-sm transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">hourglass_top</span>
                <span>{{ __('mobile.appointments.track_live_queue') }}</span>
            </a>
        @else
            <a href="{{ route('mobile.booking.appointment-details', ['appointment_id' => $appointmentId, 'booking_code' => $bookingCode]) }}"
               class="flex-1 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white text-xs font-black py-3 px-3 rounded-2xl shadow-sm hover:shadow-md transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">confirmation_number</span>
                <span>{{ __('mobile.appointments.view_ticket_qr') }}</span>
            </a>

            <a href="{{ route('mobile.booking.reschedule-cancel', ['appointment_id' => $appointmentId, 'booking_code' => $bookingCode, 'action' => 'reschedule']) }}"
               class="bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border text-xs font-bold py-3 px-4 rounded-2xl transition-all active:scale-95 flex items-center justify-center gap-1.5 cursor-pointer shadow-2xs shrink-0">
                <span class="material-symbols-outlined text-[17px] text-clinic-primary">edit_calendar</span>
                <span>{{ __('mobile.appointments.reschedule_btn') }}</span>
            </a>
        @endif
    </div>
</div>
