/**
 * 💰 ClinicRevenueReportScreen Component for Storybook
 * شاشة تقرير الدخل والإيرادات والتحصيلات للطبيب والسكرتارية (SRS Section 2.8)
 */
export const createClinicRevenueReportScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">تقرير الإيرادات والدخل</h1>
                    <p class="text-[10px] text-clinic-muted">المدفوعات الإلكترونية والنقدية (SRS 2.8)</p>
                </div>
            </div>

            <button type="button" class="w-8 h-8 rounded-full bg-emerald-500/10 text-emerald-600 flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">payments</span>
            </button>
        </header>

        <!-- 🔹 3. Revenue Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- إجمالي دخل الشهر الحالي -->
            <div class="bg-gradient-to-br from-emerald-600 to-teal-800 rounded-3xl p-5 text-white shadow-lg space-y-2">
                <span class="text-xs text-emerald-100 font-bold">إجمالي إيرادات شهر أغسطس 2026</span>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-2xl font-black font-mono">148,500</span>
                    <span class="text-xs text-emerald-200">ج.م</span>
                </div>
                <div class="grid grid-cols-2 gap-2 pt-2 border-t border-white/20 text-xs">
                    <div>
                        <span class="text-[10px] text-emerald-200 block">إلكتروني (Paymob)</span>
                        <b class="font-mono">86,200 ج.م</b>
                    </div>
                    <div>
                        <span class="text-[10px] text-emerald-200 block">نقدي بالاستقبال</span>
                        <b class="font-mono">62,300 ج.م</b>
                    </div>
                </div>
            </div>

            <!-- تفصيل الدخل حسب الفروع -->
            <div class="space-y-2">
                <h3 class="text-xs font-extrabold text-clinic-text px-1">توزيع الإيرادات حسب الفروع</h3>
                
                <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-clinic-text">فرع المعادي (الرئيسي)</span>
                        <span class="font-bold text-clinic-primary font-mono">92,400 ج.م (62%)</span>
                    </div>
                    <div class="w-full bg-clinic-bg-subtle h-2 rounded-full overflow-hidden">
                        <div class="bg-clinic-primary h-full rounded-full" style="width: 62%"></div>
                    </div>
                </div>

                <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-clinic-text">فرع التجمع الخامس</span>
                        <span class="font-bold text-teal-600 font-mono">56,100 ج.م (38%)</span>
                    </div>
                    <div class="w-full bg-clinic-bg-subtle h-2 rounded-full overflow-hidden">
                        <div class="bg-teal-600 h-full rounded-full" style="width: 38%"></div>
                    </div>
                </div>
            </div>

            <!-- آخر المعاملات المالية المسجلة -->
            <div class="space-y-2">
                <div class="flex items-center justify-between px-1">
                    <h3 class="text-xs font-extrabold text-clinic-text">أحدث عمليات السداد</h3>
                    <span class="text-[10px] text-clinic-muted font-bold">اليوم</span>
                </div>

                <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/60 overflow-hidden shadow-2xs">
                    <!-- عملية 1 -->
                    <div class="p-3 flex items-center justify-between">
                        <div>
                            <h4 class="text-xs font-bold text-clinic-text">محمد عبد الله محمود</h4>
                            <p class="text-[10px] text-clinic-muted">كشف عيادة • فيزا (Paymob)</p>
                        </div>
                        <div class="text-left">
                            <span class="text-xs font-black text-emerald-600 font-mono block">+450 ج.م</span>
                            <span class="text-[9px] font-bold text-emerald-600">ناجحة</span>
                        </div>
                    </div>

                    <!-- عملية 2 -->
                    <div class="p-3 flex items-center justify-between">
                        <div>
                            <h4 class="text-xs font-bold text-clinic-text">محمود عثمان السيد</h4>
                            <p class="text-[10px] text-clinic-muted">إيكو ورسم قلب • نقدي (Cash)</p>
                        </div>
                        <div class="text-left">
                            <span class="text-xs font-black text-emerald-600 font-mono block">+850 ج.م</span>
                            <span class="text-[9px] font-bold text-emerald-600">تم التحصيل</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>
    `;
};
