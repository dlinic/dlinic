<x-mobile.layout :activeTab="'booking'">
    <x-slot:title>تم تأكيد الحجز بنجاح - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="false" 
            title="تأكيد الحجز" 
            subtitle="تم اعتماد موعدك الطبي بنجاح" 
            :showMenu="false" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-center">
            
            <!-- أيقونة النجاح المتحركة -->
            <div class="pt-2 flex flex-col items-center space-y-2">
                <div class="w-16 h-16 rounded-3xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 flex items-center justify-center shadow-xs">
                    <span class="material-symbols-outlined text-[36px]">task_alt</span>
                </div>
                <h3 class="text-base font-black text-clinic-text">تم حجز موعدك بنجاح!</h3>
                <p class="text-xs text-clinic-muted font-medium">رقم الحجز المرجعي: <span class="font-mono font-bold text-clinic-primary">{{ $data['booking_id'] }}</span></p>
            </div>

            <!-- بطاقة التذكرة والباركود -->
            <div class="bg-clinic-card rounded-3xl border border-clinic-border p-5 shadow-xs space-y-4 text-right">
                
                <div class="flex items-center justify-between border-b border-clinic-border/50 pb-3">
                    <div>
                        <h4 class="text-xs font-black text-clinic-text">{{ $data['doctor_name'] }}</h4>
                        <span class="text-[10px] text-clinic-muted font-medium">{{ $data['service'] }}</span>
                    </div>
                    <span class="text-[9px] font-black text-emerald-700 dark:text-emerald-300 bg-emerald-500/10 px-2.5 py-1 rounded-full border border-emerald-500/20">
                        مؤكد رسمياً
                    </span>
                </div>

                <!-- تفاصيل الزيارة -->
                <div class="space-y-2 text-xs">
                    <div class="flex items-center justify-between text-clinic-muted">
                        <span>الموعد والتاريخ:</span>
                        <span class="font-bold text-clinic-text">{{ $data['date'] }} • <span class="font-mono text-clinic-primary font-black">{{ $data['time'] }}</span></span>
                    </div>
                    <div class="flex items-center justify-between text-clinic-muted">
                        <span>الفرع:</span>
                        <span class="font-bold text-clinic-text">{{ $data['branch'] }}</span>
                    </div>
                    <div class="flex items-center justify-between text-clinic-muted">
                        <span>حالة الدفع:</span>
                        <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ $data['payment_method'] }}</span>
                    </div>
                </div>

                <!-- رمز QR Code للدخول الفوري -->
                <div class="pt-3 border-t border-dashed border-clinic-border/60 flex flex-col items-center space-y-2 text-center">
                    <div class="p-3 bg-white rounded-2xl shadow-xs border border-slate-200">
                        <img src="{{ $data['qr_code_sample'] }}" alt="QR Code" class="w-32 h-32" />
                    </div>
                    <span class="text-[10px] text-clinic-muted font-bold">أظهر هذا الرمز لموظف الاستقبال عند الوصول لتسجيل حضورك فوراً</span>
                </div>
            </div>

            <!-- أزرار الإجراءات الرئيسية -->
            <div class="space-y-2 pt-1">
                <!-- زر عرض تفاصيل الموعد والتذكرة الكاملة -->
                <a href="{{ route('mobile.booking.appointment-details', ['appointment_id' => $data['appointment_id'] ?? request('appointment_id'), 'booking_code' => $data['booking_id'] ?? request('booking_code')]) }}" 
                   class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">confirmation_number</span>
                    <span>عرض تفاصيل الموعد</span>
                </a>

                <div class="grid grid-cols-2 gap-2">
                    <!-- زر إضافة للتقويم -->
                    <button type="button" 
                            id="add-to-calendar-btn"
                            class="bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-primary border border-clinic-primary/30 text-xs font-bold py-2.5 rounded-2xl transition-all shadow-2xs active:scale-95 flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">event</span>
                        <span>إضافة للتقويم</span>
                    </button>

                    <!-- زر العودة للرئيسية -->
                    <a href="{{ route('mobile.home') }}" 
                       class="bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border text-xs font-bold py-2.5 rounded-2xl transition-all shadow-2xs active:scale-95 flex items-center justify-center gap-1.5 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">home</span>
                        <span>العودة للرئيسية</span>
                    </a>
                </div>

                <!-- زر الذهاب إلى سجل المواعيد -->
                <a href="{{ route('mobile.appointments') }}" 
                   class="w-full bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-muted hover:text-clinic-text border border-clinic-border/60 text-xs font-medium py-2 rounded-2xl transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[15px]">event_note</span>
                    <span>الذهاب إلى سجل مواعيدي</span>
                </a>
            </div>

        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const calendarBtn = document.getElementById('add-to-calendar-btn');
            if (!calendarBtn) return;

            calendarBtn.addEventListener('click', () => {
                const title = "موعد كشف: {{ $data['doctor_name'] }}";
                const description = "كشف بالعيادة: {{ $data['service'] }} - رقم التذكرة: {{ $data['booking_id'] }}";
                const location = "{{ $data['branch'] }}";
                const rawDate = "{{ $data['raw_date'] ?? '2026-10-20' }}";
                const rawTime = "{{ $data['raw_time'] ?? '10:00:00' }}";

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

                const blob = new Blob([icsLines.join('\r\n')], { type: 'text/calendar;charset=utf-8' });
                const link = document.createElement('a');
                link.href = window.URL.createObjectURL(blob);
                link.setAttribute('download', `appointment-{{ $data['booking_id'] }}.ics`);
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            });
        });
    </script>
    @endpush
</x-mobile.layout>
