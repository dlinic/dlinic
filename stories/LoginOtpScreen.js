/**
 * 🔐 LoginOtpScreen Component for Storybook
 * شاشة تسجيل الدخول والتحقق بالـ OTP المعتمدة من مواصفات Stitch (Screen 7)
 */
export const createLoginOtpScreen = ({
    step = 'otp', // 'phone' | 'otp'
    phone = '01012345678',
    timer = '00:45'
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
                <button type="button" data-nav-back class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">التحقق من رمز OTP</h1>
                    <p class="text-[10px] text-clinic-muted">تسجيل الدخول السريع</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">verified_user</span>
            </div>
        </header>

        <!-- 🔹 3. Main Login Content (Starts from Top) -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-5 space-y-5 pb-6 text-center">
            
            <!-- Intro Heading & Phone Badge -->
            <div class="space-y-2.5 pt-1 select-none">
                <div class="space-y-1.5 px-2">
                    <h2 class="text-lg sm:text-xl font-black text-clinic-text leading-snug">رمز التحقق الطبي 🔐</h2>
                    <p class="text-xs text-clinic-muted font-medium leading-relaxed max-w-[92%] mx-auto">
                        أدخل رمز التحقق المكون من 4 أرقام المرسل عبر رسالة نصية (SMS) إلى هاتفك.
                    </p>
                </div>
                
                <div class="pt-1 flex items-center justify-center">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-clinic-card border border-clinic-border shadow-2xs text-xs">
                        <span class="material-symbols-outlined text-[15px] text-clinic-primary shrink-0">sms</span>
                        <span class="text-clinic-muted font-bold text-[11px]">تم الإرسال إلى</span>
                        <span class="font-black text-clinic-text font-mono text-xs tracking-wider" dir="ltr">${phone}</span>
                    </div>
                </div>
            </div>

            <!-- OTP Digit Inputs -->
            <div class="py-2 select-none">
                <div class="flex justify-center items-center gap-3" dir="ltr">
                    <input type="text" maxlength="1" value="4" class="w-14 h-16 text-center text-2xl font-black rounded-2xl bg-clinic-card border-2 border-clinic-border text-clinic-text focus:border-clinic-primary focus:ring-4 focus:ring-clinic-primary/20 shadow-xs transition-all outline-hidden cursor-text">
                    <input type="text" maxlength="1" value="8" class="w-14 h-16 text-center text-2xl font-black rounded-2xl bg-clinic-card border-2 border-clinic-border text-clinic-text focus:border-clinic-primary focus:ring-4 focus:ring-clinic-primary/20 shadow-xs transition-all outline-hidden cursor-text">
                    <input type="text" maxlength="1" value="2" class="w-14 h-16 text-center text-2xl font-black rounded-2xl bg-clinic-card border-2 border-clinic-border text-clinic-text focus:border-clinic-primary focus:ring-4 focus:ring-clinic-primary/20 shadow-xs transition-all outline-hidden cursor-text">
                    <input type="text" maxlength="1" value="1" class="w-14 h-16 text-center text-2xl font-black rounded-2xl bg-clinic-card border-2 border-clinic-border text-clinic-text focus:border-clinic-primary focus:ring-4 focus:ring-clinic-primary/20 shadow-xs transition-all outline-hidden cursor-text">
                </div>
            </div>

            <!-- Resend Countdown Timer -->
            <div class="space-y-2 text-center text-xs select-none">
                <div class="text-clinic-muted font-bold flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">timer</span>
                    <span>إعادة إرسال الرمز خلال</span>
                    <span class="text-clinic-primary font-mono font-black text-sm">${timer}</span>
                </div>
            </div>

            <!-- Verify & Submit Button -->
            <div class="pt-2 select-none">
                <button type="button" data-nav="home" class="w-full py-3.5 px-4 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/25 transition-all cursor-pointer">
                    <span>تأكيد الدخول والمتابعة</span>
                    <span class="material-symbols-outlined text-[18px]">verified</span>
                </button>
            </div>

            <!-- Unified Bottom Auth Link -->
            <div class="pt-1 text-center">
                <p class="text-xs text-clinic-muted font-bold">
                    تواجه مشكلة في كود التحقق؟
                    <button type="button" data-nav="login" class="text-clinic-primary font-black hover:underline mr-1 cursor-pointer">العودة للبدء</button>
                </p>
            </div>

        </div>

        <!-- 🔹 4. Pinned Bottom Security Badge -->
        <div class="shrink-0 pb-3 pt-1 bg-clinic-bg/80 backdrop-blur-xs border-t border-clinic-border text-center">
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold text-clinic-muted">
                <span class="material-symbols-outlined text-[15px] text-clinic-primary">verified_user</span>
                <span>اتصال مشفر 256-bit بمعايير الأمان الطبية الدولية</span>
            </div>
        </div>

    </div>
    `;
};
