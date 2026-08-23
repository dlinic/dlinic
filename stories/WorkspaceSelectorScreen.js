/**
 * 🏥 WorkspaceSelectorScreen Component for Storybook
 * شاشة اختيار والتبديل بين عيادات Workspace ومسح كود العيادة (SRS Section 1.7 & 2.0.5)
 */
export const createWorkspaceSelectorScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">عياداتي (Workspaces)</h1>
                    <p class="text-[10px] text-clinic-muted">تطبيق My Clinic المشترك</p>
                </div>
            </div>

            <button type="button" data-nav="scan_workspace_qr" class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center hover:bg-clinic-primary/20 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">qr_code_scanner</span>
            </button>
        </header>

        <!-- 🔹 3. Workspaces List Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <div class="space-y-1">
                <h2 class="text-base font-black text-clinic-text">اختر العيادة للمتابعة 🏥</h2>
                <p class="text-xs text-clinic-muted">يمكنك التبديل بين عيادات أطبائك المسجلين بسهولة دون الحاجة لتسجيل دخول جديد.</p>
            </div>

            <!-- قائمة العيادات المضافة (Workspaces) -->
            <div class="space-y-2.5">
                
                <!-- عيادة 1: النشطة (Active) -->
                <div data-nav="home" class="bg-clinic-card rounded-2xl p-3.5 border-2 border-clinic-primary shadow-sm flex items-center justify-between cursor-pointer hover:bg-clinic-bg-subtle transition-all">
                    <div class="flex items-center gap-3">
                        <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=100&auto=format&fit=crop&q=80" alt="د. أحمد خليل" class="w-12 h-12 rounded-xl object-cover border border-clinic-primary/20" />
                        <div class="text-right">
                            <div class="flex items-center gap-1">
                                <h3 class="text-xs font-bold text-clinic-text">عيادة د. أحمد خليل</h3>
                                <span class="material-symbols-outlined text-[14px] text-clinic-primary fill">verified</span>
                            </div>
                            <p class="text-[10px] text-clinic-muted mt-0.5">استشاري أمراض القلب والقسطرة التداخلية</p>
                            <span class="text-[9px] text-clinic-primary font-bold">ملف طبي #8472 • موعد قادم الخميس</span>
                        </div>
                    </div>
                    <span class="w-6 h-6 rounded-full bg-clinic-primary text-white flex items-center justify-center">
                        <span class="material-symbols-outlined text-[16px]">check</span>
                    </span>
                </div>

                <!-- عيادة 2 -->
                <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-xs flex items-center justify-between cursor-pointer hover:border-clinic-primary/40 transition-all opacity-80 hover:opacity-100">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-xl bg-teal-500/10 text-teal-600 flex items-center justify-center font-bold text-base">
                            <span class="material-symbols-outlined text-[24px]">child_care</span>
                        </div>
                        <div class="text-right">
                            <h3 class="text-xs font-bold text-clinic-text">عيادة د. سارة محمود</h3>
                            <p class="text-[10px] text-clinic-muted mt-0.5">استشاري طب وجراحة الأطفال</p>
                            <span class="text-[9px] text-clinic-muted">ملف طبي #3190 • فرع التجمع</span>
                        </div>
                    </div>
                    <span class="material-symbols-outlined text-[18px] text-clinic-muted">chevron_left</span>
                </div>

            </div>

            <!-- بطاقة إضافة عيادة جديدة عبر QR Code -->
            <div class="bg-gradient-to-br from-clinic-primary-soft/40 to-clinic-card rounded-2xl p-4 border border-dashed border-clinic-primary/40 text-center space-y-2">
                <div class="w-12 h-12 rounded-2xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[26px]">add_a_photo</span>
                </div>
                <h4 class="text-xs font-bold text-clinic-text">إضافة عيادة جديدة</h4>
                <p class="text-[10px] text-clinic-muted px-4 leading-relaxed">
                    امسح رمز الـ QR الموجود في لافتة العيادة أو على روشتة الطبيب لإضافتها فوراً.
                </p>
                <button type="button" data-nav="scan_workspace_qr" class="mt-1 px-4 py-2 rounded-xl bg-clinic-primary text-white text-xs font-bold inline-flex items-center gap-1 shadow-xs hover:bg-clinic-primary-hover transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">qr_code_scanner</span>
                    <span>مسح كود العيادة (QR)</span>
                </button>
            </div>

        </div>

    </div>
    `;
};
