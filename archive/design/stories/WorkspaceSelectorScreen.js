/**
 * 🏥 WorkspaceSelectorScreen Component for Storybook
 * شاشة اختيار والتبديل بين الأطباء والعيادات ومسح كود الطبيب (Multi-Doctor & White-Label Dual Engine)
 */
export const createWorkspaceSelectorScreen = ({
    selectedDoctorId = '1'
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
        <header class="bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40 select-none">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" data-nav-back class="w-8 h-8 rounded-full bg-clinic-bg-subtle border border-clinic-border/80 flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer shrink-0">
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </button>
                <div class="flex flex-col items-start min-w-0">
                    <h1 class="text-sm font-extrabold text-clinic-text leading-tight truncate">اختيار الطبيب والعيادة</h1>
                    <span class="text-clinic-muted text-[10px] truncate block mt-0.5">مساحات العمل المضافة (Workspaces)</span>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="button" title="تبديل الوضع الليلي" class="w-8 h-8 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white border border-clinic-primary/20 transition-all flex items-center justify-center shadow-xs cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">dark_mode</span>
                </button>
            </div>
        </header>

        <!-- 🔹 3. Workspaces List Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-right">
            
            <!-- Welcome Guidance Banner -->
            <div class="bg-gradient-to-l from-clinic-primary-light/70 via-clinic-card to-clinic-card p-3.5 rounded-2xl border border-clinic-primary/20 space-y-1.5 shadow-2xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-text flex items-center gap-1">
                        <span>أهلاً بك يا محمد</span>
                        <span>👋</span>
                    </span>
                    <span class="text-[10px] font-black px-2.5 py-0.5 rounded-full bg-clinic-primary text-white shadow-2xs">
                        3 أطباء مسجلين
                    </span>
                </div>
                <p class="text-[11px] text-clinic-muted font-medium leading-relaxed">
                    اختر الطبيب الذي ترغب في متابعة رعايتك الطبية معه الآن، أو قم بمسح كود الـ QR لإضافة طبيب جديد لحسابك.
                </p>
            </div>

            <!-- Doctor Workspaces List -->
            <div class="space-y-2.5 pt-1" id="gateway-doctors-list">
                
                <!-- Doctor 1: Active -->
                <label data-doctor-id="1" class="gateway-doctor-card block bg-clinic-card rounded-2xl p-3.5 border-2 border-clinic-primary bg-clinic-primary-light/15 shadow-sm shadow-clinic-primary/10 cursor-pointer transition-all">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <div class="relative shrink-0">
                                <div class="w-12 h-12 rounded-full overflow-hidden border-2 border-clinic-primary bg-clinic-bg">
                                    <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=120&auto=format&fit=crop&q=80" alt="د. أحمد خليل" class="w-full h-full object-cover" />
                                </div>
                                <span class="absolute bottom-0 right-0 w-3.5 h-3.5 rounded-full bg-clinic-success border-2 border-clinic-card"></span>
                            </div>
                            <div class="text-right min-w-0 flex-1 space-y-0.5">
                                <div class="flex items-center gap-1.5">
                                    <h3 class="text-xs font-black text-clinic-text truncate">د. أحمد خليل</h3>
                                    <span class="material-symbols-outlined text-[15px] text-clinic-primary fill shrink-0">verified</span>
                                </div>
                                <p class="text-[10px] text-clinic-primary font-bold truncate">استشاري أمراض القلب والأوعية الدموية</p>
                                <div class="flex items-center gap-1.5 text-[9px] pt-0.5">
                                    <span class="px-1.5 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-muted font-mono font-bold border border-clinic-border/60">#8472</span>
                                    <span class="px-1.5 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-text font-bold border border-clinic-border/60 truncate">عيادة المعادي والتجمع</span>
                                </div>
                            </div>
                        </div>
                        <div class="shrink-0 flex items-center justify-center text-clinic-primary">
                            <span class="material-symbols-outlined text-[22px]">radio_button_checked</span>
                        </div>
                    </div>
                </label>

                <!-- Doctor 2 -->
                <label data-doctor-id="2" class="gateway-doctor-card block bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs hover:bg-clinic-bg-subtle/80 cursor-pointer transition-all">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <div class="relative shrink-0">
                                <div class="w-12 h-12 rounded-full overflow-hidden border-2 border-clinic-border bg-clinic-bg">
                                    <img src="https://images.unsplash.com/photo-1612349317150-e413f6a5b16d?w=120&auto=format&fit=crop&q=80" alt="د. طارق السعيد" class="w-full h-full object-cover" />
                                </div>
                                <span class="absolute bottom-0 right-0 w-3.5 h-3.5 rounded-full bg-clinic-success border-2 border-clinic-card"></span>
                            </div>
                            <div class="text-right min-w-0 flex-1 space-y-0.5">
                                <div class="flex items-center gap-1.5">
                                    <h3 class="text-xs font-bold text-clinic-text truncate">د. طارق السعيد</h3>
                                    <span class="material-symbols-outlined text-[15px] text-clinic-primary fill shrink-0">verified</span>
                                </div>
                                <p class="text-[10px] text-clinic-muted font-medium truncate">استشاري جراحة الكلى والمسالك البولية</p>
                                <div class="flex items-center gap-1.5 text-[9px] pt-0.5">
                                    <span class="px-1.5 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-muted font-mono font-bold border border-clinic-border/60">#5120</span>
                                    <span class="px-1.5 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-text font-bold border border-clinic-border/60 truncate">فرع المهندسين</span>
                                </div>
                            </div>
                        </div>
                        <div class="shrink-0 flex items-center justify-center text-clinic-muted/40">
                            <span class="material-symbols-outlined text-[22px]">radio_button_unchecked</span>
                        </div>
                    </div>
                </label>

                <!-- Doctor 3 -->
                <label data-doctor-id="3" class="gateway-doctor-card block bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs hover:bg-clinic-bg-subtle/80 cursor-pointer transition-all">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <div class="relative shrink-0">
                                <div class="w-12 h-12 rounded-full overflow-hidden border-2 border-clinic-border bg-clinic-bg">
                                    <img src="https://images.unsplash.com/photo-1559839734-2b71ea197ec2?w=120&auto=format&fit=crop&q=80" alt="د. سارة عثمان" class="w-full h-full object-cover" />
                                </div>
                                <span class="absolute bottom-0 right-0 w-3.5 h-3.5 rounded-full bg-clinic-success border-2 border-clinic-card"></span>
                            </div>
                            <div class="text-right min-w-0 flex-1 space-y-0.5">
                                <div class="flex items-center gap-1.5">
                                    <h3 class="text-xs font-bold text-clinic-text truncate">د. سارة عثمان</h3>
                                    <span class="material-symbols-outlined text-[15px] text-clinic-primary fill shrink-0">verified</span>
                                </div>
                                <p class="text-[10px] text-clinic-muted font-medium truncate">استشاري طب وجراحة الأطفال والرضع</p>
                                <div class="flex items-center gap-1.5 text-[9px] pt-0.5">
                                    <span class="px-1.5 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-muted font-mono font-bold border border-clinic-border/60">#3190</span>
                                    <span class="px-1.5 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-text font-bold border border-clinic-border/60 truncate">فرع التجمع الخامس</span>
                                </div>
                            </div>
                        </div>
                        <div class="shrink-0 flex items-center justify-center text-clinic-muted/40">
                            <span class="material-symbols-outlined text-[22px]">radio_button_unchecked</span>
                        </div>
                    </div>
                </label>

            </div>

            <!-- Scan QR Card -->
            <button type="button" data-nav="scan_workspace_qr" class="w-full py-3.5 px-4 rounded-2xl bg-clinic-card hover:bg-clinic-primary-light/50 border-2 border-dashed border-clinic-primary/30 hover:border-clinic-primary text-clinic-primary text-xs font-black flex items-center justify-center gap-2 transition-all shadow-2xs active:scale-[0.98] cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">qr_code_2</span>
                <span>مسح كود QR لإضافة طبيب أو عيادة جديدة</span>
            </button>

        </div>

        <!-- 🔹 4. Sticky Action Bottom Bar -->
        <div class="sticky bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-4 z-40 shadow-lg flex flex-col gap-1.5 mt-auto">
            <button type="button" data-nav="home" class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                <span>دخول للعيادة</span>
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            </button>
            <p class="text-[9px] text-clinic-muted text-center font-bold">يمكنك التبديل بين الأطباء في أي وقت من التطبيق</p>
        </div>

    </div>
    `;
};
