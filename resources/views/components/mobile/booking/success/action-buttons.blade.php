@props([
    'appointmentId' => null,
    'bookingId' => 'APT-2026-908',
    'doctorName' => 'د. أحمد خليل',
    'service' => 'كشف استشاري قلب وقسطرة',
    'branch' => 'الفرع الرئيسي - المعادي',
    'rawDate' => '2026-10-19',
    'rawTime' => '16:30:00',
])

{{--
    ==============================================================================
    🌟 Booking Success Action Buttons Component
    Branded gradient primary CTA, calendar integration, and home/history navigations.
    ==============================================================================
--}}
<div class="space-y-2.5 pt-1 select-none">
    <!-- 1. Primary Button: View Appointment Details & Full Ticket (Branded Gradient) -->
    <a href="{{ route('mobile.booking.appointment-details', ['appointment_id' => $appointmentId, 'booking_code' => $bookingId]) }}"
       class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white py-3.5 px-4 rounded-2xl font-black text-xs shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer">
        <span class="material-symbols-outlined text-[19px]">confirmation_number</span>
        <span>عرض تفاصيل الموعد</span>
    </a>

    <!-- 2. Secondary Dual Action Grid -->
    <div class="grid grid-cols-2 gap-2 text-xs">
        <!-- Add to Calendar (ICS Exporter) -->
        <button type="button"
                id="add-to-calendar-btn"
                class="bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-primary border border-clinic-border rounded-2xl py-2.5 px-3 font-bold transition-all shadow-2xs active:scale-95 flex items-center justify-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[17px]">calendar_month</span>
            <span>إضافة للتقويم</span>
        </button>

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

<script>
    (function () {
        const calendarBtn = document.getElementById('add-to-calendar-btn');
        if (!calendarBtn) return;

        calendarBtn.addEventListener('click', function () {
            const title = "موعد كشف: {{ $doctorName }}";
            const description = "كشف بالعيادة: {{ $service }} - كود الحجز: {{ $bookingId }}";
            const location = "{{ $branch }}";
            const rawDate = "{{ $rawDate }}";
            const rawTime = "{{ $rawTime }}";

            const dateFormatted = rawDate.replace(/-/g, '');
            const timeClean = rawTime.replace(/:/g, '').slice(0, 4) + '00';
            const startIso = `${dateFormatted}T${timeClean}`;

            const endH = String(parseInt(timeClean.slice(0, 2), 10) + (parseInt(timeClean.slice(2, 4), 10) >= 30 ? 1 : 0)).padStart(2, '0');
            const endM = String((parseInt(timeClean.slice(2, 4), 10) + 30) % 60).padStart(2, '0');
            const endIso = `${dateFormatted}T${endH}${endM}00`;

            const icsLines = [
                'BEGIN:VCALENDAR',
                'VERSION:2.0',
                'PRODID:-//MyClinic//Medical Appointments//AR',
                'CALSCALE:GREGORIAN',
                'BEGIN:VEVENT',
                `SUMMARY:${title}`,
                `DESCRIPTION:${description}`,
                `LOCATION:${location}`,
                `DTSTART:${startIso}`,
                `DTEND:${endIso}`,
                'STATUS:CONFIRMED',
                'BEGIN:VALARM',
                'TRIGGER:-PT60M',
                'ACTION:DISPLAY',
                'DESCRIPTION:تذكير بموعد الكشف بالعيادة',
                'END:VALARM',
                'END:VEVENT',
                'END:VCALENDAR'
            ];

            const blob = new Blob([icsLines.join('\r\n')], {type: 'text/calendar;charset=utf-8'});
            const link = document.createElement('a');
            link.href = window.URL.createObjectURL(blob);
            link.setAttribute('download', `appointment-{{ $bookingId }}.ics`);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        });
    })();
</script>
