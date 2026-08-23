/**
 * 🔄 RescheduleCancelAppointmentScreen Component for Storybook
 * شاشة تعديل أو إلغاء موعد الكشف (SRS Section 2.5)
 */
export const createRescheduleCancelAppointmentScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">تعديل أو إلغاء الموعد</h1>
                    <p class="text-[10px] text-clinic-muted">طلب تغيير ميعاد الكشف (SRS 2.5)</p>
                </div>
            </div>

            <button type="button" class="w-8 h-8 rounded-full bg-amber-500/10 text-amber-600 flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">edit_calendar</span>
            </button>
        </header>

        <!-- 🔹 3. Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- كارت تفاصيل الموعد الحالي -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-2">
                <span class="text-[10px] font-bold text-clinic-muted block">الموعد المحجوز حالياً:</span>
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-bold text-clinic-text">كشف استشاري قلب وأوعية دموية</h3>
                        <p class="text-[10px] text-clinic-muted mt-0.5">الخميس 28 أغسطس 2026 • 06:30 م</p>
                    </div>
                    <span class="text-xs font-mono font-bold text-clinic-primary bg-clinic-primary-soft px-2.5 py-1 rounded-xl">#CL-94218</span>
                </div>
                <div class="text-[10px] text-clinic-muted bg-clinic-bg-subtle p-2 rounded-xl flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[14px] text-clinic-primary">location_on</span>
                    <span>فرع المعادي الرئيسي • برج الأطباء</span>
                </div>
            </div>

            <!-- اختيار الإجراء المطلوب: تعديل أم إلغاء -->
            <div class="grid grid-cols-2 gap-2">
                <button type="button" class="py-2.5 px-3 rounded-2xl bg-clinic-primary text-white text-xs font-bold flex items-center justify-center gap-1 shadow-xs">
                    <span class="material-symbols-outlined text-[16px]">update</span>
                    <span>تعديل الموعد (جديد)</span>
                </button>
                <button type="button" class="py-2.5 px-3 rounded-2xl bg-rose-500/10 text-rose-600 border border-rose-500/20 text-xs font-bold flex items-center justify-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">cancel</span>
                    <span>إلغاء الحجز نهائياً</span>
                </button>
            </div>

            <!-- اختيار الموعد البديل المقترح -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <h4 class="text-xs font-extrabold text-clinic-text">اختر الميعاد البديل الأنسب لك</h4>
                
                <div class="space-y-1.5">
                    <label class="text-[11px] font-bold text-clinic-muted">اليوم والتاريخ الجديد</label>
                    <div class="grid grid-cols-3 gap-2 text-center text-xs font-bold">
                        <div class="p-2.5 rounded-xl border-2 border-clinic-primary bg-clinic-primary-soft/40 cursor-pointer">
                            <span class="text-[10px] text-clinic-muted block">السبت</span>
                            <span class="text-xs text-clinic-primary font-mono font-black">30 أغسطس</span>
                        </div>
                        <div class="p-2.5 rounded-xl border border-clinic-border bg-clinic-card cursor-pointer">
                            <span class="text-[10px] text-clinic-muted block">الإثنين</span>
                            <span class="text-xs text-clinic-text font-mono font-black">01 سبتمبر</span>
                        </div>
                        <div class="p-2.5 rounded-xl border border-clinic-border bg-clinic-card cursor-pointer">
                            <span class="text-[10px] text-clinic-muted block">الأربعاء</span>
                            <span class="text-xs text-clinic-text font-mono font-black">03 سبتمبر</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="text-[11px] font-bold text-clinic-muted">الساعة المتاحة</label>
                    <div class="grid grid-cols-3 gap-2 text-center text-xs font-bold">
                        <div class="p-2 rounded-xl border-2 border-clinic-primary bg-clinic-primary-soft/40 text-clinic-primary font-mono">05:30 م</div>
                        <div class="p-2 rounded-xl border border-clinic-border bg-clinic-card text-clinic-muted font-mono">06:00 م</div>
                        <div class="p-2 rounded-xl border border-clinic-border bg-clinic-card text-clinic-muted font-mono">07:30 م</div>
                    </div>
                </div>
            </div>

            <!-- سبب التعديل -->
            <div class="space-y-1">
                <label class="text-xs font-bold text-clinic-text">سبب التعديل أو الإلغاء (اختياري)</label>
                <select class="w-full bg-clinic-card border border-clinic-border rounded-xl p-2.5 text-xs font-bold text-clinic-text">
                    <option>تغيير في مواعيد العمل</option>
                    <option>ظروف سفر طارئة</option>
                    <option>تأجيل الفحوصات والتحاليل</option>
                    <option>أخرى</option>
                </select>
            </div>

            <!-- زر التأكيد -->
            <button type="button" data-nav="appointments" class="w-full py-3 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold shadow-xs flex items-center justify-center gap-1.5 transition-colors">
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                <span>تأكيد الموعد الجديد وإرسال إشعار للعيادة</span>
            </button>

        </div>

    </div>
    `;
};
