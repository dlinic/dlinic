/**
 * 🎫 AppointmentDetailsScreen Component for Storybook
 * شاشة تفاصيل تذكرة الموعد والباركود ومسار الوصول (Screen 30)
 */
export const createAppointmentDetailsScreen = ({
    doctorName = 'د. أحمد خليل',
    doctorSpecialty = 'استشاري أمراض القلب والأوعية الدموية',
    appointmentDate = 'الخميس 19 أكتوبر 2026',
    appointmentTime = '04:30 م',
    ticketNumber = '#CL-94218',
    branch = 'فرع المعادي (شارع النصر)'
} = {}) => {
    return `
    <!-- 📱 Real Mobile Simulator Frame -->
    <div class="relative w-[390px] h-[844px] bg-clinic-bg rounded-[44px] shadow-[0_25px_70px_rgba(0,0,0,0.4)] border-[10px] border-slate-800 flex flex-col overflow-hidden text-clinic-text font-cairo select-none">
        
        <!-- 🔹 1. Phone Dynamic Island -->
        <div class="flex items-center justify-between px-6 pt-3 pb-2 w-full bg-clinic-card border-b border-clinic-border/40 flex-shrink-0 z-50">
            <span class="text-xs font-bold text-clinic-text font-mono">09:41</span>
            <div class="w-24 h-5 bg-slate-900 rounded-full flex items-center justify-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-slate-800 border border-slate-700"></span>
                <span class="w-2 h-2 rounded-full bg-blue-950"></span>
            </div>
            <div class="flex items-center gap-1.5 text-clinic-text">
                <span class="material-symbols-outlined text-[14px]">signal_cellular_4_bar</span>
                <span class="material-symbols-outlined text-[14px]">wifi</span>
                <span class="material-symbols-outlined text-[16px]">battery_full</span>
            </div>
        </div>

        <!-- 🔹 2. Header Bar -->
        <header class="bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <button type="button" data-nav="appointments" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">تذكرة الموعد</h1>
                    <p class="text-[10px] text-clinic-muted">رمز الحضور وتفاصيل الزيارة</p>
                </div>
            </div>

            <button type="button" class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">share</span>
            </button>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-28 text-right">
            
            <!-- تذكرة الكشف الرقمية والـ QR Code -->
            <div class="bg-clinic-card rounded-3xl p-5 border-2 border-clinic-primary/30 shadow-md space-y-4 text-center relative overflow-hidden">
                <span class="inline-block px-3 py-0.5 rounded-full bg-clinic-success-light text-clinic-success text-[10px] font-bold border border-clinic-success/20">
                    موعد مؤكد رسمياً
                </span>

                <!-- QR Visual -->
                <div class="w-32 h-32 bg-white p-2 rounded-2xl mx-auto border border-slate-200 shadow-sm flex items-center justify-center">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=CLINIC-APPT-94218" alt="QR Code" class="w-full h-full object-contain" />
                </div>

                <div class="space-y-0.5">
                    <span class="text-[10px] text-clinic-muted">رقم التذكرة (Queue Ticket)</span>
                    <span class="text-lg font-black text-clinic-primary font-mono block">${ticketNumber}</span>
                </div>

                <!-- تفاصيل الطبيب والوقت -->
                <div class="pt-3 border-t border-dashed border-clinic-border/80 space-y-2 text-right text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-clinic-muted">الطبيب المعالج:</span>
                        <span class="font-bold text-clinic-text">${doctorName}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-clinic-muted">تاريخ ووقت الكشف:</span>
                        <span class="font-bold text-clinic-text">${appointmentDate} (${appointmentTime})</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-clinic-muted">الفرع والعيادة:</span>
                        <span class="font-bold text-clinic-text">${branch} - عيادة 4B</span>
                    </div>
                </div>
            </div>

            <!-- أزرار الإجراءات السريعة -->
            <div class="grid grid-cols-2 gap-2.5">
                <button type="button" class="py-2.5 px-3 rounded-xl bg-clinic-card border border-clinic-border hover:border-clinic-primary text-clinic-primary text-xs font-bold flex items-center justify-center gap-1.5 shadow-xs transition-colors">
                    <span class="material-symbols-outlined text-[16px]">edit_calendar</span>
                    إضافة للتقويم
                </button>

                <button type="button" class="py-2.5 px-3 rounded-xl bg-clinic-card border border-clinic-border hover:border-clinic-primary text-clinic-primary text-xs font-bold flex items-center justify-center gap-1.5 shadow-xs transition-colors">
                    <span class="material-symbols-outlined text-[16px]">directions</span>
                    موقع الفرع (GPS)
                </button>
            </div>

            <!-- أزرار تتبع الطابور الحي -->
            <button type="button" data-nav="queue_tracker" class="w-full py-3 px-4 bg-emerald-600 hover:bg-emerald-700 active:scale-98 text-white rounded-2xl font-bold text-xs flex items-center justify-center gap-2 shadow-md shadow-emerald-600/20 transition-all">
                <span class="material-symbols-outlined text-[18px]">airline_stops</span>
                <span>متابعة طابور العيادة اللحظي (دوري في الانتظار)</span>
            </button>

            <!-- تعليمات قبل الحضور -->
            <div class="bg-clinic-warning-light border border-clinic-warning/20 rounded-2xl p-3.5 space-y-1.5">
                <h4 class="text-xs font-bold text-clinic-warning flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">info</span>
                    تعليمات هامة قبل الحضور:
                </h4>
                <ul class="text-[11px] text-clinic-text space-y-1 list-disc list-inside leading-relaxed text-right">
                    <li>يرجى التواجد بالعيادة قبل الموعد بـ 15 دقيقة لتأكيد الحضور.</li>
                    <li>إحضار كافة الروشتات السابقة وتقارير رسم القلب أو التحاليل.</li>
                </ul>
            </div>

        </div>

        <!-- 🔹 Sticky Actions Bar -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3 shadow-lg z-50 flex items-center gap-2">
            <button type="button" data-nav="reschedule" class="flex-1 py-3 px-3 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-xs transition-colors">
                <span class="material-symbols-outlined text-[16px]">update</span>
                <span>تعديل الموعد (إعادة جدولة)</span>
            </button>
            <button type="button" data-nav="reschedule" class="py-3 px-4 rounded-xl bg-red-500/10 hover:bg-red-500/20 text-red-600 dark:text-red-400 text-xs font-bold transition-colors">
                إلغاء
            </button>
        </div>

    </div>
    `;
};
