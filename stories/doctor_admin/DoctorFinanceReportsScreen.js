/**
 * 📊 DoctorFinanceReportsScreen Component for Storybook
 * شاشة تقارير الإيرادات، الخزينة، وطرق الدفع (Financial Analytics & Cashier Hub)
 */
export const createDoctorFinanceReportsScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">التقارير المالية والخزينة</h1>
                    <p class="text-[10px] text-clinic-muted">إيرادات الكشوفات والتحصيلات اليومية</p>
                </div>
            </div>

            <button type="button" class="px-2.5 py-1.5 rounded-xl bg-clinic-bg border border-clinic-border text-clinic-text text-xs font-bold flex items-center gap-1 shadow-xs hover:bg-clinic-primary-light transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary">download</span>
                <span>تصدير PDF</span>
            </button>
        </header>

        <!-- 🔹 3. Period Filter Tabs -->
        <div class="p-4 pb-1 flex items-center gap-1.5 flex-shrink-0 bg-clinic-bg text-right">
            <button class="flex-1 py-1.5 rounded-xl bg-clinic-primary text-white text-xs font-bold">اليوم</button>
            <button class="flex-1 py-1.5 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-xs font-bold">هذا الأسبوع</button>
            <button class="flex-1 py-1.5 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-xs font-bold">هذا الشهر</button>
        </div>

        <!-- 🔹 4. Scrollable Finance Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-24 text-right">
            
            <!-- كارت الإجمالي المالي الرئيسي -->
            <div class="bg-gradient-to-l from-emerald-700 via-emerald-600 to-teal-800 text-white rounded-3xl p-5 shadow-md space-y-3.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-white/90">إجمالي إيراد اليوم (18 كشف وفحص)</span>
                    <span class="px-2 py-0.5 rounded-full bg-white/20 text-white text-[9px] font-mono shrink-0">25 أغسطس</span>
                </div>

                <div>
                    <h2 class="text-2xl font-black text-white font-mono flex items-baseline gap-1" dir="ltr">
                        <span>7,450</span>
                        <span class="text-xs font-normal">ج.م</span>
                    </h2>
                    <span class="text-[10px] text-emerald-200 block mt-1">زيادة +18% مقارنة بالأسبوع الماضي</span>
                </div>

                <!-- تقسيم طرق الدفع السريعة -->
                <div class="grid grid-cols-3 gap-2 pt-2.5 border-t border-white/20 text-center">
                    <div class="bg-white/10 rounded-xl p-2">
                        <span class="text-[8px] text-white/80 block">نقدي (كاش)</span>
                        <span class="text-xs font-bold text-white font-mono">4,200 ج.م</span>
                    </div>
                    <div class="bg-white/10 rounded-xl p-2">
                        <span class="text-[8px] text-white/80 block">فيزا / محافظ</span>
                        <span class="text-xs font-bold text-white font-mono">2,350 ج.م</span>
                    </div>
                    <div class="bg-white/10 rounded-xl p-2">
                        <span class="text-[8px] text-white/80 block">تأمين طبي</span>
                        <span class="text-xs font-bold text-white font-mono">900 ج.م</span>
                    </div>
                </div>
            </div>

            <!-- تفصيل الإيرادات حسب الفرع -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <span class="text-xs font-black text-clinic-primary flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">domain</span>
                    <span>توزيع الدخل حسب الفروع</span>
                </span>

                <div class="space-y-2">
                    <div class="p-2.5 rounded-xl bg-clinic-bg border border-clinic-border flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold text-clinic-text block">فرع المعادي الرئيسي</span>
                            <span class="text-[9px] text-clinic-muted">12 مريض اليوم</span>
                        </div>
                        <span class="text-xs font-black text-clinic-primary font-mono">5,100 ج.م</span>
                    </div>

                    <div class="p-2.5 rounded-xl bg-clinic-bg border border-clinic-border flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold text-clinic-text block">فرع التجمع الخامس</span>
                            <span class="text-[9px] text-clinic-muted">6 مرضى اليوم</span>
                        </div>
                        <span class="text-xs font-black text-indigo-600 font-mono">2,350 ج.م</span>
                    </div>
                </div>
            </div>

            <!-- سجل العمليات والتحصيلات الأخيرة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-primary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">receipt_long</span>
                        <span>آخر الحركات والتحصيلات</span>
                    </span>
                    <span class="text-[9px] text-clinic-muted">مباشر</span>
                </div>

                <div class="space-y-2.5 divide-y divide-clinic-border/40">
                    <div class="flex items-center justify-between pt-1">
                        <div>
                            <span class="text-xs font-bold text-clinic-text block">محمود سعيد إبراهيم</span>
                            <span class="text-[9px] text-clinic-muted">كشف عيادة + رسم قلب • نورهان (استقبال)</span>
                        </div>
                        <div class="text-left shrink-0">
                            <span class="text-xs font-black text-emerald-600 font-mono block" dir="ltr">+750 EGP</span>
                            <span class="text-[8px] px-1.5 py-0.2 rounded bg-emerald-500/10 text-emerald-600 font-bold block text-center mt-0.5">فيزا</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-2">
                        <div>
                            <span class="text-xs font-bold text-clinic-text block">فاطمة حسن عبد الله</span>
                            <span class="text-[9px] text-clinic-muted">استشارة وإعادة • نورهان (استقبال)</span>
                        </div>
                        <div class="text-left shrink-0">
                            <span class="text-xs font-black text-clinic-text font-mono block" dir="ltr">+200 EGP</span>
                            <span class="text-[8px] px-1.5 py-0.2 rounded bg-slate-500/10 text-clinic-muted font-bold block text-center mt-0.5">نقدي</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-2">
                        <div>
                            <span class="text-xs font-bold text-clinic-text block">حسام الدين مصطفى</span>
                            <span class="text-[9px] text-clinic-muted">أشعة إيكو على القلب • أسامة (خزينة)</span>
                        </div>
                        <div class="text-left shrink-0">
                            <span class="text-xs font-black text-emerald-600 font-mono block" dir="ltr">+750 EGP</span>
                            <span class="text-[8px] px-1.5 py-0.2 rounded bg-indigo-500/10 text-indigo-600 font-bold block text-center mt-0.5">فودافون كاش</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- 🔹 5. Bottom Navigation Bar for Doctor Admin -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="admin_dashboard" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">dashboard</span>
                <span class="text-[9px]">الرئيسية</span>
            </button>
            <button type="button" data-nav="admin_staff_list" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">badge</span>
                <span class="text-[9px]">الموظفين</span>
            </button>
            <button type="button" data-nav="admin_features" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">toggle_on</span>
                <span class="text-[9px]">الميزات</span>
            </button>
            <button type="button" data-nav="admin_branding" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">palette</span>
                <span class="text-[9px]">الهوية</span>
            </button>
            <button type="button" data-nav="admin_finance" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px] fill">account_balance_wallet</span>
                <span class="text-[9px]">الماليات</span>
            </button>
        </div>

    </div>
    `;
};
