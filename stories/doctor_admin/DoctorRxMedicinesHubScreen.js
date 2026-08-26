/**
 * 💊 DoctorRxMedicinesHubScreen Component for Storybook
 * شاشة إدارة بنك الأدوية والروشتة الإلكترونية (Rx & Medications Management Hub)
 */
export const createDoctorRxMedicinesHubScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">بنك الأدوية والروشتة</h1>
                    <p class="text-[10px] text-clinic-muted">الجرعات الافتراضية وترويسة الروشتات</p>
                </div>
            </div>

            <button type="button" class="px-2.5 py-1.5 rounded-xl bg-clinic-primary text-white text-xs font-bold flex items-center gap-1 shadow-xs cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">add</span>
                <span>دواء جديد</span>
            </button>
        </header>

        <!-- 🔹 3. Search & Tabs -->
        <div class="p-4 pb-1 space-y-2.5 flex-shrink-0 bg-clinic-bg text-right">
            <div class="relative">
                <input type="text" placeholder="ابحث في بنك أدوية العيادة..." class="w-full bg-clinic-card border border-clinic-border rounded-xl py-2.5 pr-10 pl-4 text-xs text-clinic-text placeholder:text-clinic-muted focus:outline-none focus:border-clinic-primary">
                <span class="material-symbols-outlined absolute right-3 top-2.5 text-[18px] text-clinic-muted">search</span>
            </div>

            <div class="flex items-center gap-2">
                <button class="flex-1 py-1.5 rounded-xl bg-clinic-primary text-white text-xs font-bold">الأدوية الشائعة (14)</button>
                <button class="flex-1 py-1.5 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-xs font-bold">إعدادات الروشتة PDF</button>
            </div>
        </div>

        <!-- 🔹 4. Scrollable Medicines Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3 pb-28 text-right">
            
            <!-- دواء 1: Concor 5mg -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-teal-500/10 text-teal-600 flex items-center justify-center border border-teal-500/20 shrink-0">
                            <span class="material-symbols-outlined text-[22px]">pill</span>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs font-black text-clinic-text font-mono" dir="ltr">Concor 5mg</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-teal-500/10 text-teal-600 text-[8px] font-bold">أقراص</span>
                            </div>
                            <span class="text-[10px] text-clinic-muted">Bisoprolol Fumarate • منظم ضربات وضغط</span>
                        </div>
                    </div>

                    <button type="button" class="w-7 h-7 rounded-lg bg-clinic-bg border border-clinic-border flex items-center justify-center text-clinic-muted hover:text-clinic-primary">
                        <span class="material-symbols-outlined text-[15px]">edit</span>
                    </button>
                </div>

                <div class="p-2 rounded-xl bg-clinic-bg border border-clinic-border text-[10px] flex items-center justify-between">
                    <span class="text-clinic-muted font-bold">الجرعة الافتراضية:</span>
                    <span class="text-clinic-text font-bold">قرص واحد صباحاً بعد الإفطار يومياً</span>
                </div>
            </div>

            <!-- دواء 2: Plavix 75mg -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-rose-500/10 text-rose-600 flex items-center justify-center border border-rose-500/20 shrink-0">
                            <span class="material-symbols-outlined text-[22px]">medication</span>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs font-black text-clinic-text font-mono" dir="ltr">Plavix 75mg</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-rose-500/10 text-rose-600 text-[8px] font-bold">مضاد تجلط</span>
                            </div>
                            <span class="text-[10px] text-clinic-muted">Clopidogrel • لحماية الشرايين والدعامات</span>
                        </div>
                    </div>

                    <button type="button" class="w-7 h-7 rounded-lg bg-clinic-bg border border-clinic-border flex items-center justify-center text-clinic-muted hover:text-clinic-primary">
                        <span class="material-symbols-outlined text-[15px]">edit</span>
                    </button>
                </div>

                <div class="p-2 rounded-xl bg-clinic-bg border border-clinic-border text-[10px] flex items-center justify-between">
                    <span class="text-clinic-muted font-bold">الجرعة الافتراضية:</span>
                    <span class="text-clinic-text font-bold">قرص واحد يومياً بعد الغداء باستمرار</span>
                </div>
            </div>

            <!-- دواء 3: Lipitor 20mg -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center border border-indigo-500/20 shrink-0">
                            <span class="material-symbols-outlined text-[22px]">pill</span>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs font-black text-clinic-text font-mono" dir="ltr">Lipitor 20mg</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-indigo-500/10 text-indigo-600 text-[8px] font-bold">خفض دهون</span>
                            </div>
                            <span class="text-[10px] text-clinic-muted">Atorvastatin • خفض الكوليسترول الضار</span>
                        </div>
                    </div>

                    <button type="button" class="w-7 h-7 rounded-lg bg-clinic-bg border border-clinic-border flex items-center justify-center text-clinic-muted hover:text-clinic-primary">
                        <span class="material-symbols-outlined text-[15px]">edit</span>
                    </button>
                </div>

                <div class="p-2 rounded-xl bg-clinic-bg border border-clinic-border text-[10px] flex items-center justify-between">
                    <span class="text-clinic-muted font-bold">الجرعة الافتراضية:</span>
                    <span class="text-clinic-text font-bold">قرص واحد مساءً قبل النوم</span>
                </div>
            </div>

            <!-- كارت تخصيص الروشتة والتوقيع الرقمي -->
            <div class="bg-clinic-primary-light/40 border border-clinic-primary/20 rounded-2xl p-3.5 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-primary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">draw</span>
                        <span>التوقيع والختم الرقمي للطبيب</span>
                    </span>
                    <span class="text-[9px] text-emerald-600 font-bold">مفعل</span>
                </div>
                <p class="text-[10px] text-clinic-muted leading-relaxed">
                    يتم إدراج توقيعك وختم العيادة المرخص تلقائياً على ملفات PDF الصادرة للروشتات وتذاكر الكشف.
                </p>
            </div>

        </div>

        <!-- 🔹 4. Sticky Bottom Save -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3.5 z-40 shadow-lg">
            <button type="button" data-nav="admin_dashboard" class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                <span>حفظ بنك الأدوية والروشتات</span>
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
            </button>
        </div>

    </div>
    `;
};
