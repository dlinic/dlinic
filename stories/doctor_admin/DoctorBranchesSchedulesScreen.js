/**
 * 🏢 DoctorBranchesSchedulesScreen Component for Storybook
 * شاشة إدارة فروع العيادة ومواعيد العمل والاستثناءات (Branches & Schedules Management)
 */
export const createDoctorBranchesSchedulesScreen = () => {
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

        <!-- 🔹 2. Top Header Bar -->
        <header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <button type="button" data-nav="admin_dashboard" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">الفروع ومواعيد العمل</h1>
                    <p class="text-[10px] text-clinic-muted">ضبط الجداول الأسبوعية والاستثناءات</p>
                </div>
            </div>

            <button type="button" class="px-2.5 py-1.5 rounded-xl bg-clinic-primary text-white text-xs font-bold flex items-center gap-1 shadow-xs cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">add_business</span>
                <span>فرع جديد</span>
            </button>
        </header>

        <!-- 🔹 3. Scrollable Branches Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- 🏢 فرع 1: المعادي (الفرع الرئيسي) -->
            <div class="bg-clinic-card rounded-2xl p-4 border-2 border-clinic-primary/40 shadow-2xs space-y-3">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                            <span class="material-symbols-outlined text-[22px]">domain</span>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs font-black text-clinic-text">الفرع الرئيسي - المعادي</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-clinic-primary text-white text-[8px] font-bold">الرئيسي</span>
                            </div>
                            <p class="text-[10px] text-clinic-muted mt-0.5">شارع النصر، أمام جراند مول، الدور الرابع</p>
                        </div>
                    </div>

                    <button type="button" class="w-7 h-7 rounded-lg bg-clinic-bg border border-clinic-border flex items-center justify-center text-clinic-muted hover:text-clinic-primary">
                        <span class="material-symbols-outlined text-[15px]">edit</span>
                    </button>
                </div>

                <!-- جدول العمل الأسبوعي للفرع -->
                <div class="pt-2 border-t border-clinic-border/60 space-y-2">
                    <span class="text-[10px] font-bold text-clinic-primary block">الأيام وساعات العمل المعتمدة:</span>
                    
                    <div class="grid grid-cols-2 gap-2 text-[10px]">
                        <div class="p-2.5 rounded-xl bg-clinic-bg border border-clinic-border text-center space-y-1">
                            <span class="font-bold text-clinic-text block text-[11px]">السبت والاثنين</span>
                            <span class="text-clinic-primary font-mono font-bold block text-[10px]" dir="ltr">04:00 PM - 09:00 PM</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-clinic-bg border border-clinic-border text-center space-y-1">
                            <span class="font-bold text-clinic-text block text-[11px]">الأربعاء</span>
                            <span class="text-clinic-primary font-mono font-bold block text-[10px]" dir="ltr">05:00 PM - 10:00 PM</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-[10px] pt-1 text-clinic-muted">
                        <span>مدة الكشف: <b class="text-clinic-text">20 دقيقة</b></span>
                        <span>أقصى سعة: <b class="text-clinic-text">25 كشف/يوم</b></span>
                    </div>
                </div>
            </div>

            <!-- 🏢 فرع 2: التجمع الخامس -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center border border-indigo-500/20 shrink-0">
                            <span class="material-symbols-outlined text-[22px]">location_city</span>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">فرع التجمع الخامس (CMC Mall)</h3>
                            <p class="text-[10px] text-clinic-muted mt-0.5">مركز القاهرة الطبي، عيادة 302</p>
                        </div>
                    </div>

                    <button type="button" class="w-7 h-7 rounded-lg bg-clinic-bg border border-clinic-border flex items-center justify-center text-clinic-muted hover:text-clinic-primary">
                        <span class="material-symbols-outlined text-[15px]">edit</span>
                    </button>
                </div>

                <div class="pt-2 border-t border-clinic-border/60 space-y-2">
                    <span class="text-[10px] font-bold text-indigo-600 block">الأيام وساعات العمل المعتمدة:</span>
                    
                    <div class="grid grid-cols-2 gap-2 text-[10px]">
                        <div class="p-2.5 rounded-xl bg-clinic-bg border border-clinic-border text-center space-y-1">
                            <span class="font-bold text-clinic-text block text-[11px]">الأحد والثلاثاء</span>
                            <span class="text-indigo-600 font-mono font-bold block text-[10px]" dir="ltr">06:00 PM - 10:00 PM</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-clinic-bg border border-clinic-border text-center space-y-1">
                            <span class="font-bold text-clinic-text block text-[11px]">الخميس</span>
                            <span class="text-indigo-600 font-mono font-bold block text-[10px]" dir="ltr">02:00 PM - 06:00 PM</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-[10px] pt-1 text-clinic-muted">
                        <span>مدة الكشف: <b class="text-clinic-text">25 دقيقة</b></span>
                        <span>أقصى سعة: <b class="text-clinic-text">18 كشف/يوم</b></span>
                    </div>
                </div>
            </div>

            <!-- 🚫 قسم العطلات والاستثناءات الطارئة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-rose-500/30 shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-rose-600 flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">event_busy</span>
                        <span>الإجازات والاستثناءات الطارئة</span>
                    </span>
                    <button type="button" class="text-[10px] font-bold text-rose-600 hover:underline">
                        + إضافة عطلة
                    </button>
                </div>

                <div class="p-2.5 rounded-xl bg-rose-500/5 border border-rose-500/20 flex items-center justify-between text-xs">
                    <div>
                        <span class="font-bold text-clinic-text block text-[11px]">مؤتمر القلب الدولي (دبي)</span>
                        <span class="text-[9px] text-clinic-muted block">من 15 سبتمبر إلى 18 سبتمبر 2026</span>
                    </div>
                    <span class="px-2 py-0.5 rounded-md bg-rose-500/10 text-rose-600 text-[9px] font-bold">إيقاف الحجز</span>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Sticky Bottom Action -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3.5 z-40 shadow-lg">
            <button type="button" data-nav="admin_dashboard" class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                <span>حفظ وتحديث جداول الفروع</span>
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
            </button>
        </div>

    </div>
    `;
};
