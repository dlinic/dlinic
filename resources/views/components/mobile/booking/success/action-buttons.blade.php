@props([
    'appointmentId' => null,
    'bookingId' => 'APT-2026-0001',
    'doctorName' => 'د. سارة أحمد حسن',
    'service' => 'كشف أطفال عام واستشارة',
    'branch' => 'فرع الدقي - شارع مصدق',
    'rawDate' => '2026-10-19',
    'rawTime' => '10:00:00',
])

@php
    $cleanDate = str_replace('-', '', $rawDate ?: date('Ymd'));
    $timePart = preg_replace('/[^0-9]/', '', substr($rawTime ?: '10:00:00', 0, 5));
    if (strlen($timePart) < 4) {
        $timePart = '1000';
    }
    $startIso = $cleanDate . 'T' . str_pad($timePart, 4, '0', STR_PAD_RIGHT) . '00';

    $hour = (int) substr($startIso, 9, 2);
    $minute = (int) substr($startIso, 11, 2);
    $minute += 30;
    if ($minute >= 60) {
        $hour = ($hour + 1) % 24;
        $minute = $minute % 60;
    }
    $endIso = $cleanDate . 'T' . str_pad((string)$hour, 2, '0', STR_PAD_LEFT) . str_pad((string)$minute, 2, '0', STR_PAD_LEFT) . '00';

    $calTitle = 'موعد كشف: ' . $doctorName;
    $calDetails = 'كشف بالعيادة: ' . $service . ' | كود الحجز: ' . $bookingId . ' | الفرع: ' . $branch;
    $calLocation = $branch;

    $calendarUrl = 'https://calendar.google.com/calendar/render?action=TEMPLATE'
        . '&text=' . urlencode($calTitle)
        . '&dates=' . $startIso . '/' . $endIso
        . '&details=' . urlencode($calDetails)
        . '&location=' . urlencode($calLocation);
@endphp

{{--
    ==============================================================================
    🌟 Booking Success Action Buttons Component
    Branded gradient primary CTA, direct calendar intent, and home/history navigations.
    ==============================================================================
--}}
<div class="space-y-2.5 pt-1 select-none">
    <!-- 1. Primary Button: View Appointment Details & Full Ticket (Clean Branded Gradient without Icon) -->
    <a href="{{ route('mobile.booking.appointment-details', ['appointment_id' => $appointmentId, 'booking_code' => $bookingId]) }}"
       class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white py-3.5 px-4 rounded-2xl font-black text-xs shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center cursor-pointer text-center">
        <span>عرض تفاصيل الموعد</span>
    </a>

    <!-- 2. Secondary Dual Action Grid -->
    <div class="grid grid-cols-2 gap-2 text-xs">
        <!-- Add to Calendar (Direct Google Calendar Web Intent) -->
        <a href="{{ $calendarUrl }}"
           id="add-to-calendar-btn"
           class="bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-primary border border-clinic-border rounded-2xl py-2.5 px-3 font-bold transition-all shadow-2xs active:scale-95 flex items-center justify-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[17px]">calendar_month</span>
            <span>إضافة للتقويم</span>
        </a>

        <!-- Return to Home -->
        <a href="{{ route('mobile.home') }}"
           class="bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border rounded-2xl py-2.5 px-3 font-bold transition-all shadow-2xs active:scale-95 flex items-center justify-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[17px]">home</span>
            <span>العودة للرئيسية</span>
        </a>
    </div>

    <!-- 3. Tertiary History Link -->
    <a href="{{ route('mobile.appointments') }}"
       class="w-full bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-muted hover:text-clinic-text border border-clinic-border/60 text-xs font-bold py-2 px-3 rounded-2xl transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
        <span class="material-symbols-outlined text-[15px]">event_note</span>
        <span>الذهاب إلى سجل مواعيدي</span>
    </a>
</div>
