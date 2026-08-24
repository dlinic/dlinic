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
        <header class="bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <button type="button" data-nav-back class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">اختيار الطبيب والعيادة</h1>
                    <p class="text-[10px] text-clinic-muted">مساحات العمل المضافة (Workspaces)</p>
                </div>
            </div>

            <button type="button" data-nav="scan_workspace_qr" title="مسح QR كود لإضافة دكتور جديد" class="w-9 h-9 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center hover:bg-clinic-primary hover:text-white transition-all shadow-2xs cursor-pointer">
                <span class="material-symbols-outlined text-[19px]">qr_code_scanner</span>
            </button>
        </header>

        <!-- 🔹 3. Workspaces List Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-28 text-right">
            
            <div class="space-y-1">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary text-[10px] font-bold border border-clinic-primary/20">
                    <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary animate-pulse"></span>
                    <span>3 أطباء مسجلين بحسابك</span>
                </div>
                <h2 class="text-base font-black text-clinic-text">اختر الطبيب لمتابعة الرعاية الطبية 👨‍⚕️</h2>
                <p class="text-xs text-clinic-muted leading-relaxed">
                    تم تحديد آخر طبيب قمت بزيارته افتراضياً. يمكنك التبديل بين أطبائك أو إضافة طبيب جديد عبر مسح الـ QR.
                </p>
            </div>

            <!-- قائمة بطاقات الأطباء والعيادات (Doctor Workspaces List) -->
            <div class="space-y-2.5 pt-1" id="doctors-list-container">
                
                <!-- 🩺 دكتور 1: د. أحمد خليل (قلب وأوعية دموية - النشط الافتراضي) -->
                <label class="doctor-card-item block bg-clinic-card rounded-2xl p-3.5 border-2 border-clinic-primary shadow-xs cursor-pointer transition-all">
                    <div class="flex items-start justify-between gap-3">
                        <input type="radio" name="active_doctor" value="1" checked class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary mt-1">
                        
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <div class="relative w-12 h-12 rounded-xl overflow-hidden border-2 border-clinic-primary shrink-0 shadow-2xs">
                                <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=120&auto=format&fit=crop&q=80" alt="د. أحمد خليل" class="w-full h-full object-cover" />
                                <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-clinic-success ring-2 ring-clinic-card"></span>
                            </div>
                            <div class="text-right min-w-0 flex-1">
                                <div class="flex items-center gap-1">
                                    <h3 class="text-xs font-black text-clinic-text truncate">د. أحمد خليل</h3>
                                    <span class="material-symbols-outlined text-[14px] text-clinic-primary fill">verified</span>
                                    <span class="px-1.5 py-0.2 rounded-md bg-clinic-primary-soft text-clinic-primary text-[8px] font-bold">الافتراضي</span>
                                </div>
                                <p class="text-[10px] text-clinic-primary font-bold truncate mt-0.5">استشاري أمراض القلب والأوعية الدموية</p>
                                <div class="flex items-center gap-2 text-[9px] text-clinic-muted mt-1">
                                    <span>ملف طبي #8472</span>
                                    <span>•</span>
                                    <span class="text-clinic-success font-bold">موعد قادم الخميس</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </label>

                <!-- 🩺 دكتور 2: د. طارق السعيد (استشاري جراحة المسالك البولية) -->
                <label class="doctor-card-item block bg-clinic-card hover:bg-clinic-bg-subtle rounded-2xl p-3.5 border border-clinic-border shadow-2xs cursor-pointer transition-all opacity-85 hover:opacity-100">
                    <div class="flex items-start justify-between gap-3">
                        <input type="radio" name="active_doctor" value="2" class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary mt-1">
                        
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <div class="w-12 h-12 rounded-xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center shrink-0 border border-indigo-500/20 shadow-2xs font-bold">
                                <span class="material-symbols-outlined text-[24px]">water_drop</span>
                            </div>
                            <div class="text-right min-w-0 flex-1">
                                <div class="flex items-center gap-1">
                                    <h3 class="text-xs font-bold text-clinic-text truncate">د. طارق السعيد</h3>
                                    <span class="material-symbols-outlined text-[14px] text-clinic-primary fill">verified</span>
                                </div>
                                <p class="text-[10px] text-clinic-muted font-bold truncate mt-0.5">استشاري جراحة الكلى والمسالك البولية</p>
                                <div class="flex items-center gap-2 text-[9px] text-clinic-muted mt-1">
                                    <span>ملف طبي #5120</span>
                                    <span>•</span>
                                    <span>فرع المهندسين</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </label>

                <!-- 🩺 دكتور 3: د. سارة عثمان (استشاري طب وجراحة الأطفال) -->
                <label class="doctor-card-item block bg-clinic-card hover:bg-clinic-bg-subtle rounded-2xl p-3.5 border border-clinic-border shadow-2xs cursor-pointer transition-all opacity-85 hover:opacity-100">
                    <div class="flex items-start justify-between gap-3">
                        <input type="radio" name="active_doctor" value="3" class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary mt-1">
                        
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <div class="w-12 h-12 rounded-xl bg-teal-500/10 text-teal-600 flex items-center justify-center shrink-0 border border-teal-500/20 shadow-2xs font-bold">
                                <span class="material-symbols-outlined text-[24px]">child_care</span>
                            </div>
                            <div class="text-right min-w-0 flex-1">
                                <div class="flex items-center gap-1">
                                    <h3 class="text-xs font-bold text-clinic-text truncate">د. سارة عثمان</h3>
                                    <span class="material-symbols-outlined text-[14px] text-clinic-primary fill">verified</span>
                                </div>
                                <p class="text-[10px] text-clinic-muted font-bold truncate mt-0.5">استشاري طب وجراحة الأطفال والرضع</p>
                                <div class="flex items-center gap-2 text-[9px] text-clinic-muted mt-1">
                                    <span>ملف طبي #3190</span>
                                    <span>•</span>
                                    <span>فرع التجمع الخامس</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </label>

            </div>

            <!-- بطاقة إضافة عيادة وطبيب جديد عبر QR Code -->
            <div class="bg-gradient-to-br from-clinic-primary-soft/30 via-clinic-card to-clinic-card rounded-2xl p-4 border border-dashed border-clinic-primary/40 text-center space-y-2 shadow-2xs">
                <div class="w-11 h-11 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[24px]">add_a_photo</span>
                </div>
                <h4 class="text-xs font-bold text-clinic-text">إضافة طبيب أو عيادة جديدة</h4>
                <p class="text-[10px] text-clinic-muted px-3 leading-relaxed">
                    امسح رمز الـ QR الموجود على لافتة عيادة الطبيب أو الروشتة لإضافته فوراً لحسابك.
                </p>
                <button type="button" data-nav="scan_workspace_qr" class="mt-1 px-4 py-2 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-xs transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">qr_code_scanner</span>
                    <span>مسح QR كود الطبيب</span>
                </button>
            </div>

        </div>

        <!-- 🔹 4. Sticky Action Bottom Bar (دخول للعيادة المحددة) -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3.5 z-40 shadow-lg flex flex-col gap-1.5">
            <button type="button" data-nav="home" class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                <span>دخول إلى عيادة الطبيب المحدد</span>
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            </button>
            <p class="text-[9px] text-clinic-muted text-center font-medium">يمكنك التبديل بين الأطباء في أي وقت من القائمة الجانبية</p>
        </div>

    </div>
    `;
};
