/**
 * 🔬 LabReportsScreen Component for Storybook
 * شاشة الفحوصات ورسم القلب والتحاليل الطبية (Screen 10)
 */
export const createLabReportsScreen = ({
    totalReports = 4,
    lastUpdate = '12 أكتوبر 2026'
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
                    <h1 class="text-sm font-extrabold text-clinic-text">الفحوصات والتحاليل</h1>
                    <p class="text-[10px] text-clinic-muted">سجل الفحوصات والتقارير الطبية</p>
                </div>
            </div>

            <button type="button" class="bg-clinic-primary text-white text-xs font-bold px-3 py-1.5 rounded-xl flex items-center gap-1 shadow-xs hover:bg-clinic-primary-hover transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">upload_file</span>
                <span>رفع فحص</span>
            </button>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24">
            
            <!-- ملخص الفحوصات -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-bold text-clinic-text">إجمالي الفحوصات: ${totalReports} تقارير</h3>
                    <p class="text-[10px] text-clinic-muted mt-0.5">آخر تحديث: ${lastUpdate}</p>
                </div>
                <div class="w-9 h-9 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[20px]">biotech</span>
                </div>
            </div>

            <!-- فحص 1: رسم قلب كهربائي -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-3 transition-all hover:shadow-md">
                <div class="flex justify-between items-start">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                            <span class="material-symbols-outlined text-[20px]">monitor_heart</span>
                        </div>
                        <div class="text-right">
                            <h4 class="text-xs font-bold text-clinic-text">رسم قلب كهربائي (12-Lead ECG)</h4>
                            <p class="text-[11px] text-clinic-muted">د. أحمد خليل • فرع المعادي</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-success-light text-clinic-success border border-clinic-success/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-success"></span>
                        طبيعي وسليم
                    </span>
                </div>

                <div class="bg-clinic-bg-subtle p-2.5 rounded-xl space-y-1 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-clinic-muted flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">event</span>
                            12 أكتوبر 2026
                        </span>
                        <span class="font-mono text-clinic-muted text-[11px]">PDF • 2.4 MB</span>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <button type="button" class="flex-1 py-2 px-3 bg-clinic-primary/10 hover:bg-clinic-primary/20 text-clinic-primary font-bold text-xs rounded-xl transition-colors flex items-center justify-center gap-1 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">visibility</span>
                        معاينة التقرير
                    </button>
                    <button type="button" class="py-2 px-3 bg-clinic-bg-subtle hover:bg-clinic-card border border-clinic-border text-clinic-muted font-bold text-xs rounded-xl transition-colors flex items-center justify-center gap-1 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">download</span>
                        تحميل
                    </button>
                </div>
            </div>

            <!-- فحص 2: تحليل الدهون والكوليسترول -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-3 transition-all hover:shadow-md">
                <div class="flex justify-between items-start">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-clinic-accent-soft text-clinic-accent flex items-center justify-center border border-clinic-accent/20">
                            <span class="material-symbols-outlined text-[20px]">bloodtype</span>
                        </div>
                        <div class="text-right">
                            <h4 class="text-xs font-bold text-clinic-text">تحليل دهون الدم (Lipid Profile)</h4>
                            <p class="text-[11px] text-clinic-muted">معامل البرج التخصصية</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                        <span class="material-symbols-outlined text-[13px]">warning</span>
                        متابعة
                    </span>
                </div>

                <div class="bg-clinic-bg-subtle p-2.5 rounded-xl space-y-1 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-clinic-muted flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-clinic-accent">event</span>
                            05 أكتوبر 2026
                        </span>
                        <span class="font-mono text-clinic-muted text-[11px]">PDF • 1.1 MB</span>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <button type="button" class="flex-1 py-2 px-3 bg-clinic-accent/10 hover:bg-clinic-accent/20 text-clinic-accent font-bold text-xs rounded-xl transition-colors flex items-center justify-center gap-1 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">visibility</span>
                        معاينة التقرير
                    </button>
                    <button type="button" class="py-2 px-3 bg-clinic-bg-subtle hover:bg-clinic-card border border-clinic-border text-clinic-muted font-bold text-xs rounded-xl transition-colors flex items-center justify-center gap-1 cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">share</span>
                        مشاركة
                    </button>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Bottom Navigation Bar (Standard 5 Items) -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="home" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">home</span>
                <span class="text-[9px]">الرئيسية</span>
            </button>
            <button type="button" data-nav="appointments" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">calendar_today</span>
                <span class="text-[9px]">المواعيد</span>
            </button>
            <button type="button" data-nav="chat" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">chat</span>
                <span class="text-[9px]">المحادثة</span>
            </button>
            <button type="button" data-nav="notifications" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">notifications</span>
                <span class="text-[9px]">التنبيهات</span>
            </button>
            <button type="button" data-nav="profile" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px] fill">person</span>
                <span class="text-[9px]">حسابي</span>
            </button>
        </div>

    </div>
    `;
};
