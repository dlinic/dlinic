/**
 * 📅 DoctorScheduleExceptionsScreen Component for Storybook
 * شاشة جداول عمل الطبيب وإدارة الاستثناءات والإجازات الطارئة (SRS Section 2.2 & 2.3)
 */
export const createDoctorScheduleExceptionsScreen = () => {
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
                <button type="button" data-nav-back class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">جداول العمل والاستثناءات</h1>
                    <p class="text-[10px] text-clinic-muted">تحديد مواعيد الفروع والإجازات (SRS 2.2)</p>
                </div>
            </div>

            <button type="button" class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">event_busy</span>
            </button>
        </header>

        <!-- 🔹 3. Schedules & Exceptions Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- أوقات العمل الأسبوعية المنتظمة -->
            <div class="space-y-2">
                <div class="flex items-center justify-between px-1">
                    <h3 class="text-xs font-extrabold text-clinic-text">الجدول الأسبوعي المعتمد</h3>
                    <span class="text-[10px] text-clinic-primary font-bold">تعديل الأوقات</span>
                </div>

                <!-- فرع المعادي -->
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-clinic-text">فرع المعادي (الرئيسي)</span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary">20 دقيقة / كشف</span>
                    </div>
                    <div class="text-[11px] text-clinic-muted space-y-1">
                        <div class="flex items-center justify-between bg-clinic-bg-subtle p-1.5 rounded-lg">
                            <span>السبت، الإثنين، الأربعاء</span>
                            <b class="text-clinic-text font-mono">05:00 م - 09:00 م</b>
                        </div>
                    </div>
                </div>

                <!-- فرع التجمع الخامس -->
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-clinic-text">فرع التجمع الخامس (ميديكال بارك)</span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary">30 دقيقة / كشف</span>
                    </div>
                    <div class="text-[11px] text-clinic-muted space-y-1">
                        <div class="flex items-center justify-between bg-clinic-bg-subtle p-1.5 rounded-lg">
                            <span>الأحد، الثلاثاء</span>
                            <b class="text-clinic-text font-mono">06:00 م - 10:00 م</b>
                        </div>
                    </div>
                </div>
            </div>

            <!-- الاستثناءات والإجازات الطارئة (SRS 2.3) -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <h3 class="text-xs font-extrabold text-clinic-text flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px] text-amber-500">warning</span>
                        <span>الاستثناءات والإجازات المسجلة</span>
                    </h3>
                </div>

                <!-- استثناء مسجل -->
                <div class="bg-amber-500/10 border border-amber-500/30 rounded-2xl p-3 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-amber-800 dark:text-amber-300">مؤتمر الجمعية الأوروبية للقلب</span>
                        <span class="text-[10px] font-bold text-amber-700 bg-amber-200/50 px-2 py-0.5 rounded-md">إجازة عمل</span>
                    </div>
                    <p class="text-[10px] text-clinic-muted">من 15 سبتمبر إلى 18 سبتمبر 2026 • تم قفل الحجوزات تلقائياً</p>
                </div>
            </div>

            <!-- بطاقة إضافة استثناء / إلغاء يوم عمل طارئ -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border-2 border-dashed border-rose-500/40 shadow-xs space-y-2.5">
                <h4 class="text-xs font-bold text-rose-600 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">cancel</span>
                    <span>إلغاء يوم عمل طارئ أو إضافة إجازة</span>
                </h4>
                <div class="grid grid-cols-2 gap-2">
                    <select class="bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2 text-xs font-bold text-clinic-text">
                        <option>فرع المعادي</option>
                        <option>فرع التجمع</option>
                        <option>جميع الفروع</option>
                    </select>
                    <input type="date" value="2026-08-25" class="bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2 text-xs font-bold text-clinic-text">
                </div>
                <input type="text" placeholder="سبب الإلغاء (سيصل في إشعار المرضى)..." class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2 text-xs font-bold text-clinic-text">
                <div class="flex items-center gap-2 p-2 rounded-xl bg-rose-500/10 text-[10px] text-rose-600 font-bold">
                    <input type="checkbox" checked class="w-3.5 h-3.5 text-rose-600 rounded">
                    <span>إرسال إشعار فوري + واتساب لجميع المرضى المحجوزين بهذا اليوم</span>
                </div>
                <button type="button" class="w-full py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition-colors">
                    تأكيد إلغاء اليوم وإشعار المرضى
                </button>
            </div>

        </div>

    </div>
    `;
};
