/**
 * 📬 PatientFeedbackManagementScreen Component for Storybook
 * شاشة متابعة ملاحظات ومقترحات المرضى لإدارة العيادة (SRS Section 2.10)
 */
export const createPatientFeedbackManagementScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">صندوق ملاحظات ومقترحات المرضى</h1>
                    <p class="text-[10px] text-clinic-muted">تطوير تجربة العيادة والخدمة</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">feedback</span>
            </div>
        </header>

        <!-- 🔹 3. Feedbacks Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3 pb-28 text-right">
            
            <!-- ملخص مؤشرات رضا المرضى -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs flex items-center justify-between">
                <div class="space-y-0.5">
                    <span class="text-xs font-black text-clinic-text">مؤشر الرضا العام عن خدمات العيادة</span>
                    <p class="text-[10px] text-clinic-muted">بناءً على ملاحظات 184 مريضاً هذا الشهر</p>
                </div>
                <div class="text-left">
                    <span class="text-base font-black font-mono text-emerald-600">98.5%</span>
                    <span class="text-[9px] text-clinic-muted block">انطباع ممتاز</span>
                </div>
            </div>

            <!-- قائمة الملاحظات الواردة -->
            <div class="space-y-3">
                
                <!-- ملاحظة 1 -->
                <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary font-bold text-xs flex items-center justify-center">م.ع</span>
                            <div>
                                <h3 class="text-xs font-bold text-clinic-text">محمد عبد الله محمود</h3>
                                <span class="text-[10px] text-clinic-muted">فرع المعادي • كشف عيادة</span>
                            </div>
                        </div>
                        <span class="text-[9px] font-bold text-emerald-600 bg-emerald-500/10 px-2 py-0.5 rounded-full">دقة مواعيد ممتازة</span>
                    </div>
                    <p class="text-[11px] text-clinic-text leading-relaxed bg-clinic-bg-subtle p-2.5 rounded-xl">
                        "الاستقبال متعاون جداً ودخلت في ميعادي بالدقيقة. شكراً لدكتور أحمد على اهتمامه وشرحه الدقيق لحالتي."
                    </p>
                </div>

                <!-- ملاحظة 2 -->
                <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 font-bold text-xs flex items-center justify-center">س.ح</span>
                            <div>
                                <h3 class="text-xs font-bold text-clinic-text">سارة حسام</h3>
                                <span class="text-[10px] text-clinic-muted">فرع التجمع الخامس</span>
                            </div>
                        </div>
                        <span class="text-[9px] font-bold text-amber-600 bg-amber-500/10 px-2 py-0.5 rounded-full">اقتراح تحسين</span>
                    </div>
                    <p class="text-[11px] text-clinic-text leading-relaxed bg-clinic-bg-subtle p-2.5 rounded-xl">
                        "الخدمة ممتازة، ونقترح زيادة عدد المقاعد المخصصة لكبار السن في صالة الانتظار بفرع التجمع."
                    </p>
                </div>

            </div>

        </div>

    </div>
    `;
};
