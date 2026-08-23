/**
 * 🚀 OnboardingWelcomeScreen Component for Storybook
 * شاشة الترحيب والتهيئة الأولى للمريض (Screen 27)
 */
export const createOnboardingWelcomeScreen = () => {
    return `
    <!-- 📱 Real Mobile Simulator Frame -->
    <div class="relative w-[390px] h-[844px] bg-clinic-bg rounded-[44px] shadow-[0_25px_70px_rgba(0,0,0,0.4)] border-[10px] border-slate-800 flex flex-col overflow-hidden text-clinic-text font-cairo select-none justify-between">
        
        <!-- 🔹 1. Phone Dynamic Island -->
        <div class="flex items-center justify-between px-6 pt-3 pb-2 w-full bg-transparent flex-shrink-0 z-50">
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

        <!-- 🔹 2. Top Skip Button -->
        <div class="px-6 pt-2 flex justify-between items-center z-40">
            <span class="text-xs font-black text-clinic-primary font-mono tracking-wider">MY CLINIC</span>
            <button type="button" data-nav="auth_welcome" class="text-xs font-bold text-clinic-muted hover:text-clinic-text">
                تخطي
            </button>
        </div>

        <!-- 🔹 3. Center Hero Visual & Illustration -->
        <div class="flex-1 flex flex-col items-center justify-center px-6 text-center space-y-6">
            <div class="relative w-64 h-64 rounded-3xl overflow-hidden shadow-xl border-4 border-clinic-card bg-clinic-card p-1">
                <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=500&auto=format&fit=crop&q=80" alt="Doctor Welcome" class="w-full h-full object-cover rounded-2xl" />
                <div class="absolute inset-0 bg-gradient-to-t from-slate-900/60 via-transparent to-transparent"></div>
                <div class="absolute bottom-3 inset-x-3 bg-clinic-card/90 backdrop-blur-md p-2.5 rounded-xl border border-clinic-border/60 flex items-center justify-between text-right">
                    <div>
                        <h4 class="text-[11px] font-bold text-clinic-text">د. أحمد خليل</h4>
                        <p class="text-[9px] text-clinic-muted">استشاري القلب والأوعية الدموية</p>
                    </div>
                    <span class="material-symbols-outlined text-[20px] text-clinic-primary fill">verified</span>
                </div>
            </div>

            <!-- Typography Content -->
            <div class="space-y-2 max-w-[300px]">
                <h2 class="text-lg font-black text-clinic-text leading-snug">
                    رعاية طبية متكاملة لصحة قلبك بين يديك
                </h2>
                <p class="text-xs text-clinic-muted leading-relaxed">
                    حجز مواعيد فورية، استشارات فيديو مباشرة، متابعة دقيقة لضغط الدم والرووشتات الطبية مع طبيبك الخاص.
                </p>
            </div>

            <!-- Pagination Dots -->
            <div class="flex items-center gap-1.5 pt-2">
                <span class="w-6 h-2 rounded-full bg-clinic-primary"></span>
                <span class="w-2 h-2 rounded-full bg-clinic-border"></span>
                <span class="w-2 h-2 rounded-full bg-clinic-border"></span>
            </div>
        </div>

        <!-- 🔹 4. Bottom Action Buttons -->
        <div class="p-6 space-y-3 z-40">
            <button type="button" data-nav="register" class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold shadow-md shadow-clinic-primary/25 flex items-center justify-center gap-1.5 transition-all">
                <span>ابدأ الآن وأنشئ حسابك</span>
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
            </button>
            <button type="button" data-nav="login" class="w-full py-3 px-4 rounded-2xl bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border text-xs font-bold transition-all">
                تسجيل الدخول برقم الهاتف
            </button>
        </div>

    </div>
    `;
};
