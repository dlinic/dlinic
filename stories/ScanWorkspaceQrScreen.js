/**
 * 📷 ScanWorkspaceQrScreen Component for Storybook
 * شاشة مسح كود الـ QR لإضافة طبيب/عيادة جديدة لحساب المريض (Multi-Doctor Dual Mode)
 */
export const createScanWorkspaceQrScreen = () => {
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
                <button type="button" data-nav-back class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">مسح QR كود الطبيب</h1>
                    <p class="text-[10px] text-clinic-muted">إضافة مساحة عمل وعيادة جديدة</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">qr_code_2</span>
            </div>
        </header>

        <!-- 🔹 3. Scanner Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- كاميرا المسح الضوئي للـ QR -->
            <div class="relative h-56 w-full bg-slate-950 rounded-3xl overflow-hidden border-2 border-dashed border-clinic-primary/60 flex flex-col items-center justify-center text-center p-4 shadow-inner">
                <!-- شريط المسح الليزري -->
                <div class="absolute inset-x-6 h-0.5 bg-clinic-primary shadow-[0_0_18px_#1E6BFF] animate-pulse"></div>
                <div class="w-24 h-24 border-2 border-white/40 rounded-2xl flex items-center justify-center mb-2 bg-white/5 backdrop-blur-2xs">
                    <span class="material-symbols-outlined text-[44px] text-white/40">qr_code_scanner</span>
                </div>
                <p class="text-xs font-bold text-white">وجه الكاميرا نحو باركود عيادة الطبيب</p>
                <span class="text-[10px] text-slate-400 mt-0.5">الموجود بلافتة العيادة، الروشتة، أو الكارت الشخصي</span>
            </div>

            <!-- بطاقة الطبيب والعيادة التي تم التقاطها بالمسح (Scanned Doctor Preview) -->
            <div class="bg-clinic-card rounded-2xl p-4 border-2 border-clinic-primary shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>تم التعرف على الطبيب بنجاح</span>
                    </span>
                    <span class="text-[9px] text-clinic-muted font-mono">DR-QR-88219</span>
                </div>

                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center shrink-0 border border-indigo-500/20 shadow-2xs font-bold">
                        <span class="material-symbols-outlined text-[26px]">water_drop</span>
                    </div>
                    <div class="text-right min-w-0 flex-1">
                        <div class="flex items-center gap-1">
                            <h3 class="text-xs font-black text-clinic-text truncate">د. طارق السعيد</h3>
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary fill">verified</span>
                        </div>
                        <p class="text-[10px] text-clinic-primary font-bold mt-0.5">استشاري جراحة الكلى والمسالك البولية</p>
                        <span class="text-[9px] text-clinic-muted block mt-0.5">فرع المهندسين • برج الأطباء التخصصي</span>
                    </div>
                </div>

                <!-- ميزات الربط التلقائي -->
                <div class="p-2 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-[10px] text-clinic-muted space-y-1">
                    <div class="flex items-center gap-1.5 text-clinic-text font-bold">
                        <span class="material-symbols-outlined text-[13px] text-clinic-success">check_circle</span>
                        <span>مزامنة الروشتات والمواعيد تلقائياً</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-clinic-text font-bold">
                        <span class="material-symbols-outlined text-[13px] text-clinic-success">check_circle</span>
                        <span>إمكانية التبديل بين الأطباء في أي وقت</span>
                    </div>
                </div>

                <!-- زر تأكيد الإضافة والدخول -->
                <button type="button" data-nav="home" class="w-full py-3.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-98 text-white text-xs font-black shadow-lg shadow-clinic-primary/25 flex items-center justify-center gap-1.5 transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">add_circle</span>
                    <span>تأكيد إضافة الطبيب والدخول لعيادته</span>
                </button>

                <!-- زر العودة لقائمة الأطباء -->
                <button type="button" data-nav="workspaces" class="w-full py-2.5 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-soft text-clinic-text hover:text-clinic-primary text-xs font-bold flex items-center justify-center gap-1 transition-all cursor-pointer border border-clinic-border">
                    <span class="material-symbols-outlined text-[16px]">hub</span>
                    <span>العودة لقائمة الأطباء (Workspaces)</span>
                </button>
            </div>

        </div>

    </div>
    `;
};
