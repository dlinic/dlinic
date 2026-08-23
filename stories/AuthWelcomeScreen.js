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

                <!-- Divider -->
                <div class="flex items-center gap-3 py-1">
                    <div class="flex-1 h-px bg-clinic-border"></div>
                    <span class="text-[11px] text-clinic-muted font-bold">أو الدخول عبر</span>
                    <div class="flex-1 h-px bg-clinic-border"></div>
                </div>

                <!-- Social Login Buttons -->
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" class="py-2.5 px-3 bg-clinic-card hover:bg-clinic-bg-subtle border border-clinic-border rounded-xl flex items-center justify-center gap-2 text-xs font-bold text-clinic-text transition-all">
                        <svg class="w-4 h-4" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/></svg>
                        <span>Google</span>
                    </button>

                    <button type="button" class="py-2.5 px-3 bg-clinic-card hover:bg-clinic-bg-subtle border border-clinic-border rounded-xl flex items-center justify-center gap-2 text-xs font-bold text-clinic-text transition-all">
                        <svg class="w-4 h-4 fill-current text-clinic-text" viewBox="0 0 24 24"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.97 6.37c.61-.75 1.04-1.8 0.92-2.85-.9.04-2 .6-2.63 1.34-.56.64-.99 1.7-0.86 2.73.99.08 1.96-.47 2.57-1.22z"/></svg>
                        <span>Apple ID</span>
                    </button>
                </div>

                <!-- Guest Booking Link -->
                <div class="pt-2">
                    <button type="button" data-nav="booking" class="text-xs font-bold text-clinic-muted hover:text-clinic-primary transition-colors flex items-center justify-center gap-1 mx-auto">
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
