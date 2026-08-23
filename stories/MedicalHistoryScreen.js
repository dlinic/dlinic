/**
 * 📋 MedicalHistoryScreen Component for Storybook
 * شاشة السجل المرضي والحساسية والعمليات السابقة (Screen 12)
 */
export const createMedicalHistoryScreen = ({
    patientName = 'محمد عبد الله',
    fileNumber = '#8472',
    lastUpdated = '15 أكتوبر 2026'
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
                    <h1 class="text-sm font-extrabold text-clinic-text">السجل المرضي والحساسية</h1>
                    <p class="text-[10px] text-clinic-muted">التاريخ الصحي وملف المريض</p>
                </div>
            </div>

            <button type="button" data-nav="edit_profile" class="bg-clinic-primary text-white text-xs font-bold px-3 py-1.5 rounded-xl flex items-center gap-1 shadow-xs hover:bg-clinic-primary-hover transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">edit_note</span>
                <span>تحديث</span>
            </button>
        </header>

        <!-- 🔹 3. Scrollable Screen Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24">
            
            <!-- ملخص ملف المريض -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-bold text-clinic-text">${patientName}</h3>
                    <p class="text-[10px] text-clinic-muted mt-0.5">ملف طبي: <span class="font-mono text-clinic-primary font-bold">${fileNumber}</span> • تم التحديث: ${lastUpdated}</p>
                </div>
                <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-success-light text-clinic-success border border-clinic-success/20">
                    <span class="material-symbols-outlined text-[13px] fill">verified</span>
                    معتمد
                </span>
            </div>

            <!-- الحساسية الدوائية والغذائية -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-red-500/30 shadow-sm space-y-2.5">
                <h4 class="text-xs font-bold text-red-600 dark:text-red-400 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">emergency</span>
                    الحساسية الدوائية والغذائية (تحذير عالي)
                </h4>

                <div class="flex flex-wrap gap-2">
                    <span class="inline-flex items-center gap-1 text-xs font-bold px-3 py-1 rounded-xl bg-red-500/10 text-red-600 dark:text-red-400 border border-red-500/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                        حساسية البنسلين (Penicillin Allergy)
                    </span>
                    <span class="inline-flex items-center gap-1 text-xs font-bold px-3 py-1 rounded-xl bg-red-500/10 text-red-600 dark:text-red-400 border border-red-500/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                        أدوية السلفا (Sulfonamides)
                    </span>
                </div>
            </div>

            <!-- الأمراض المزمنة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-2.5">
                <h4 class="text-xs font-bold text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">cardiology</span>
                    الأمراض المزمنة المسجلة
                </h4>

                <div class="space-y-2 text-xs">
                    <div class="bg-clinic-bg-subtle p-2.5 rounded-xl flex items-center justify-between">
                        <div>
                            <span class="font-bold text-clinic-text block">ارتفاع ضغط الدم المزمن (Hypertension)</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">منذ 2021 • منتظم على العلاج الدوائي</span>
                        </div>
                        <span class="inline-flex items-center text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20">
                            مستقر
                        </span>
                    </div>

                    <div class="bg-clinic-bg-subtle p-2.5 rounded-xl flex items-center justify-between">
                        <div>
                            <span class="font-bold text-clinic-text block">ارتفاع نسبة الدهون الثلاثية (Hyperlipidemia)</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">منذ 2023 • حمية غذائية + علاج</span>
                        </div>
                        <span class="inline-flex items-center text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                            متابعة
                        </span>
                    </div>
                </div>
            </div>

            <!-- العمليات السابقة وقسطرة القلب -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-2.5">
                <h4 class="text-xs font-bold text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-clinic-accent">local_hospital</span>
                    التدخلات الجراحية وقسطرة القلب
                </h4>

                <div class="bg-clinic-bg-subtle p-2.5 rounded-xl flex items-start gap-2.5 text-xs">
                    <span class="text-[10px] font-mono text-clinic-primary bg-clinic-card px-2 py-0.5 rounded-md border border-clinic-border">2024</span>
                    <div>
                        <span class="font-bold text-clinic-text block">قسطرة تشخيصية للشرايين التاجية</span>
                        <span class="text-[10px] text-clinic-muted block mt-0.5">مستشفى دار الفؤاد • بإشراف د. أحمد خليل</span>
                    </div>
                </div>
            </div>

            <!-- التاريخ الطبي العائلي -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-1.5">
                <h4 class="text-xs font-bold text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">family_restroom</span>
                    التاريخ الطبي العائلي
                </h4>
                <p class="text-[11px] text-clinic-muted leading-relaxed">
                    تاريخ وراثي إيجابي لأمراض ضيق الشرايين التاجية وضغط الدم من الدرجة الأولى (الوالد).
                </p>
            </div>

        </div>

        <!-- 🔹 4. Bottom Navigation Bar (Active on Profile) -->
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
