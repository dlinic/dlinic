/**
 * 🗂️ StaffPatientsListScreen Component for Storybook
 * شاشة سجل مرضى العيادة والملفات الطبية للطاقم (SRS Section 2.4)
 */
export const createStaffPatientsListScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">سجل مرضى العيادة</h1>
                    <p class="text-[10px] text-clinic-muted">الملفات الطبية والتاريخ المرضي (SRS 2.4)</p>
                </div>
            </div>

            <button type="button" class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">folder_shared</span>
            </button>
        </header>

        <!-- 🔹 3. Search & Patients List Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- حقل البحث الذكي -->
            <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 shadow-xs">
                <span class="material-symbols-outlined text-[18px] text-clinic-muted">search</span>
                <input type="text" placeholder="ابحث باسم المريض أو الهاتف أو #8472..." class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:ring-0 p-0">
            </div>

            <!-- تصنيفات الفلترة السريعة -->
            <div class="flex items-center gap-2 overflow-x-auto hide-scrollbar pb-1 text-xs font-bold">
                <button type="button" class="px-3 py-1.5 rounded-xl bg-clinic-primary text-white shadow-2xs whitespace-nowrap">الكل (1,248)</button>
                <button type="button" class="px-3 py-1.5 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted whitespace-nowrap">فرع المعادي</button>
                <button type="button" class="px-3 py-1.5 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted whitespace-nowrap">مرضى الضغط</button>
                <button type="button" class="px-3 py-1.5 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted whitespace-nowrap">قسطرة سابقة</button>
            </div>

            <!-- قائمة كروت المرضى -->
            <div class="space-y-2.5">
                
                <!-- مريض 1 -->
                <div data-nav="doctor_rx" class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border hover:border-clinic-primary/40 shadow-2xs space-y-2 cursor-pointer transition-all">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-clinic-primary-soft text-clinic-primary font-bold text-xs flex items-center justify-center">م.ع</span>
                            <div>
                                <h3 class="text-xs font-bold text-clinic-text">محمد عبد الله محمود</h3>
                                <p class="text-[10px] text-clinic-muted mt-0.5">01001234567 • 45 سنة • ذكر</p>
                            </div>
                        </div>
                        <span class="text-xs font-mono font-bold text-clinic-primary bg-clinic-primary-soft px-2 py-0.5 rounded-md">#8472</span>
                    </div>
                    <div class="flex items-center justify-between text-[10px] bg-clinic-bg-subtle p-2 rounded-xl text-clinic-muted">
                        <span>التشخيص: <b class="text-clinic-text">ارتفاع ضغط الدم (HTN)</b></span>
                        <span class="text-clinic-primary font-bold">آخر كشف: منذ أسبوعين</span>
                    </div>
                </div>

                <!-- مريض 2 -->
                <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border hover:border-clinic-primary/40 shadow-2xs space-y-2 cursor-pointer transition-all">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-purple-500/10 text-purple-600 font-bold text-xs flex items-center justify-center">ف.ح</span>
                            <div>
                                <h3 class="text-xs font-bold text-clinic-text">فاطمة حسن إبراهيم</h3>
                                <p class="text-[10px] text-clinic-muted mt-0.5">01123456789 • 58 سنة • أنثى</p>
                            </div>
                        </div>
                        <span class="text-xs font-mono font-bold text-clinic-muted bg-clinic-bg-subtle px-2 py-0.5 rounded-md">#6120</span>
                    </div>
                    <div class="flex items-center justify-between text-[10px] bg-clinic-bg-subtle p-2 rounded-xl text-clinic-muted">
                        <span>التشخيص: <b class="text-clinic-text">قصور شرايين تاجية + سكر</b></span>
                        <span class="text-clinic-muted">آخر كشف: اليوم</span>
                    </div>
                </div>

                <!-- مريض 3 -->
                <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border hover:border-clinic-primary/40 shadow-2xs space-y-2 cursor-pointer transition-all">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-600 font-bold text-xs flex items-center justify-center">م.ع</span>
                            <div>
                                <h3 class="text-xs font-bold text-clinic-text">محمود عثمان السيد</h3>
                                <p class="text-[10px] text-clinic-muted mt-0.5">01234567890 • 62 سنة • ذكر</p>
                            </div>
                        </div>
                        <span class="text-xs font-mono font-bold text-clinic-muted bg-clinic-bg-subtle px-2 py-0.5 rounded-md">#4391</span>
                    </div>
                    <div class="flex items-center justify-between text-[10px] bg-clinic-bg-subtle p-2 rounded-xl text-clinic-muted">
                        <span>التشخيص: <b class="text-clinic-text">متابعة ما بعد القسطرة والتركيب</b></span>
                        <span class="text-amber-600 font-bold">موعد اليوم 05:00 م</span>
                    </div>
                </div>

            </div>

        </div>

    </div>
    `;
};
