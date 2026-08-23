/**
 * 🏠 HomeVisitBookingScreen Component for Storybook
 * شاشة طلب زيارة وكشف منزلي متخصص ورسم قلب متنقل (Screen 26)
 */
export const createHomeVisitBookingScreen = ({
    doctorName = 'د. أحمد خليل',
    visitFee = 900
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
                <button type="button" data-nav-back class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">طلب زيارة منزلية</h1>
                    <p class="text-[10px] text-clinic-muted">كشف استشاري ورسم قلب بالمنزل</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-clinic-accent-soft text-clinic-accent flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">home_health</span>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-28 text-right">
            
            <!-- بطاقة تعريف الخدمة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-3">
                <div class="flex items-start gap-3">
                    <div class="w-11 h-11 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                        <span class="material-symbols-outlined text-[24px]">medical_information</span>
                    </div>
                    <div class="text-right">
                        <h3 class="text-xs font-black text-clinic-text">كشف استشاري قلب منزلي شامل</h3>
                        <p class="text-[11px] text-clinic-muted mt-0.5">يشمل فحص سريري كامل، جهاز رسم قلب متنقل، وقياس السكر والضغط والأكسجين.</p>
                    </div>
                </div>

                <div class="bg-clinic-bg-subtle p-2.5 rounded-xl flex items-center justify-between text-xs font-bold">
                    <span class="text-clinic-muted">تكلفة الزيارة والفحص:</span>
                    <span class="text-clinic-primary font-mono text-sm font-black">${visitFee} ج.م</span>
                </div>
            </div>

            <!-- تحديد عنوان الزيارة المنزلية -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-2.5">
                <div class="flex items-center justify-between">
                    <button type="button" class="text-xs text-clinic-primary font-bold hover:underline">تغيير</button>
                    <h4 class="text-xs font-bold text-clinic-text flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary">location_on</span>
                        عنوان الزيارة
                    </h4>
                </div>

                <div class="bg-clinic-bg-subtle p-3 rounded-xl border border-clinic-border/60 text-xs">
                    <span class="font-bold text-clinic-text block">المعادي الجديدة - شارع النصر</span>
                    <span class="text-[10px] text-clinic-muted block mt-0.5">عمارة 14، الدور الثالث، شقة 7</span>
                </div>
            </div>

            <!-- اختيار موعد وتوقيت الزيارة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-2.5">
                <h4 class="text-xs font-bold text-clinic-text flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">calendar_today</span>
                    الموعد المفضل للزيارة
                </h4>

                <div class="grid grid-cols-2 gap-2 text-xs">
                    <button type="button" class="py-2.5 px-3 rounded-xl bg-clinic-primary text-white font-bold text-center shadow-xs">
                        اليوم (فترة مسائية 06:00 م)
                    </button>
                    <button type="button" class="py-2.5 px-3 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-clinic-muted font-bold text-center">
                        غداً (صباحاً 11:00 ص)
                    </button>
                </div>
            </div>

            <!-- ملاحظات الحالة الصحية -->
            <div class="space-y-1">
                <label class="text-xs font-bold text-clinic-text block px-1">ملاحظات أو أعراض المريض للطبيب</label>
                <textarea rows="2" placeholder="المريض يشعر بإرهاق وصعوبة في الحركة للعيادة..." class="w-full bg-clinic-card border border-clinic-border rounded-xl p-3 text-xs text-clinic-text placeholder:text-clinic-muted focus:outline-none focus:border-clinic-primary transition-all resize-none shadow-sm"></textarea>
            </div>

        </div>

        <!-- 🔹 Sticky Confirm Action Bar -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3 shadow-lg z-50">
            <button type="button" data-nav="home" class="w-full py-3 px-4 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-xs transition-colors">
                <span class="material-symbols-outlined text-[18px]">verified</span>
                <span>تأكيد طلب الزيارة المنزلية (${visitFee} ج.م)</span>
            </button>
        </div>

    </div>
    `;
};
