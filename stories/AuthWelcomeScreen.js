/**
 * 🔐 AuthWelcomeScreen Component for Storybook
 * شاشة البداية وخيارات الدخول والتسجيل (Screen 34 - Auth Suite)
 */
export const createAuthWelcomeScreen = () => {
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

        <!-- 🔹 2. Main Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-6 flex flex-col justify-between text-center">
            
            <!-- Hero Graphic & Doctor Brand -->
            <div class="space-y-6 pt-6">
                <!-- Branding Card -->
                <div class="relative mx-auto w-24 h-24 rounded-3xl bg-gradient-to-tr from-clinic-primary to-sky-400 p-1 shadow-lg shadow-clinic-primary/20 flex items-center justify-center">
                    <div class="w-full h-full bg-clinic-card rounded-[22px] flex items-center justify-center text-clinic-primary">
                        <span class="material-symbols-outlined text-[44px]">cardiology</span>
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-clinic-primary-soft text-clinic-primary text-[11px] font-bold">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        العيادة الرقمية التخصصية
                    </div>
                    <h1 class="text-2xl font-black text-clinic-text">عيادة د. أحمد خليل</h1>
                    <p class="text-xs text-clinic-muted leading-relaxed px-4">
                        بوابتك الطبية الذكية لمتابعة صحة القلب، حجز المواعيد، واستشارات الفيديو المباشرة بكل أمان.
                    </p>

                    <!-- Doctor / Workspace Quick Switcher -->
                    <div class="pt-1">
                        <button type="button" data-nav="workspaces" class="inline-flex items-center gap-1.5 py-1 px-3 rounded-full bg-clinic-card border border-clinic-primary/30 hover:border-clinic-primary shadow-2xs text-[11px] font-bold text-clinic-text hover:text-clinic-primary transition-all cursor-pointer">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">hub</span>
                            <span>العيادة النشطة: د. أحمد خليل</span>
                            <span class="text-[10px] text-clinic-primary font-bold">(تغيير)</span>
                            <span class="material-symbols-outlined text-[13px]">chevron_left</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Action Buttons Group -->
            <div class="space-y-3 pt-6">
                <!-- Login Button -->
                <button type="button" data-nav="login" class="w-full py-3.5 px-4 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white font-bold text-sm rounded-2xl flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all">
                    <span class="material-symbols-outlined text-[18px]">login</span>
                    <span>تسجيل الدخول</span>
                </button>

                <!-- Register Button -->
                <button type="button" data-nav="register" class="w-full py-3.5 px-4 bg-clinic-card hover:bg-clinic-bg-subtle active:scale-[0.98] text-clinic-primary border-2 border-clinic-primary/30 font-bold text-sm rounded-2xl flex items-center justify-center gap-2 shadow-xs transition-all">
                    <span class="material-symbols-outlined text-[18px]">person_add</span>
                    <span>إنشاء حساب مريض جديد</span>
                </button>

                <!-- Guest Booking Link -->
                <div class="pt-3">
                    <button type="button" data-nav="booking" class="text-xs font-bold text-clinic-muted hover:text-clinic-primary transition-colors flex items-center justify-center gap-1 mx-auto cursor-pointer">
                        <span>المتابعة كزائر لحجز موعد سريع</span>
                        <span class="material-symbols-outlined text-[15px]">arrow_back</span>
                    </button>
                </div>
            </div>

            <!-- Footer Compliance -->
            <div class="pt-4 pb-2 text-[10px] text-clinic-muted">
                بمتابعتك فإنك توافق على 
                <a href="#" class="text-clinic-primary font-bold hover:underline">شروط الاستخدام</a> و
                <a href="#" class="text-clinic-primary font-bold hover:underline">سياسة الخصوصية الطبية</a>
            </div>

        </div>

    </div>
    `;
};
