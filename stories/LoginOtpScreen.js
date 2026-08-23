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

        <!-- 🔹 2. Main Login Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-6 flex flex-col justify-between">
            
            <!-- القسم العلوي واللوجو والترحيب -->
            <div class="space-y-6 pt-4 text-center">
                
                <!-- لوجو العيادة -->
                <div class="flex flex-col items-center">
                    <div class="w-18 h-18 rounded-3xl bg-clinic-primary/10 border-2 border-clinic-primary/20 flex items-center justify-center text-clinic-primary shadow-sm mb-3">
                        <span class="material-symbols-outlined text-[36px]">local_hospital</span>
                    </div>
                    <span class="text-xs font-bold text-clinic-muted">عيادة د. أحمد خليل</span>
                </div>

                <div class="space-y-2">
                    <h1 class="text-2xl font-black text-clinic-text">مرحباً بك في عيادتنا 👋</h1>
                    <p class="text-xs text-clinic-muted leading-relaxed px-2">
                        ${step === 'phone' 
                            ? 'أدخل رقم هاتفك لتسجيل الدخول أو حجز موعد جديد بكل سهولة.' 
                            : `أدخل كود التحقق المكون من 4 أرقام المرسل إلى <b class="text-clinic-text" dir="ltr">${phone}</b>`}
                    </p>
                </div>

                <!-- نموذج الدخول بالهاتف -->
                ${step === 'phone' ? `
                <div class="space-y-4 pt-2 text-right">
                    <div class="space-y-1.5">
                        <label class="text-xs font-bold text-clinic-text">رقم الهاتف المحمول</label>
                        <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-1 focus-within:ring-clinic-primary shadow-xs">
                            <span class="text-xs font-bold text-clinic-muted pl-2 border-l border-clinic-border" dir="ltr">🇪🇬 +20</span>
                            <input type="tel" 
                                placeholder="010 1234 5678" 
                                value="${phone}"
                                class="w-full bg-transparent border-0 text-sm font-bold text-clinic-text focus:ring-0 p-0" dir="ltr">
                        </div>
                    </div>

                    <button type="button" class="w-full py-3.5 px-4 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white font-bold text-sm rounded-2xl flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all">
                        <span>إرسال كود التحقق (OTP)</span>
                        <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                    </button>
                </div>
                ` : `
                <!-- نموذج كود الـ OTP (4 صناديق رقمية) -->
                <div class="space-y-5 pt-2">
                    <div class="flex justify-center gap-3" dir="ltr">
                        <input type="text" maxlength="1" value="4" class="w-14 h-16 text-center text-2xl font-black rounded-2xl bg-clinic-card border-2 border-clinic-primary text-clinic-primary shadow-sm focus:ring-2 focus:ring-clinic-primary">
                        <input type="text" maxlength="1" value="8" class="w-14 h-16 text-center text-2xl font-black rounded-2xl bg-clinic-card border-2 border-clinic-primary text-clinic-primary shadow-sm focus:ring-2 focus:ring-clinic-primary">
                        <input type="text" maxlength="1" value="2" class="w-14 h-16 text-center text-2xl font-black rounded-2xl bg-clinic-card border-2 border-clinic-primary text-clinic-primary shadow-sm focus:ring-2 focus:ring-clinic-primary">
                        <input type="text" maxlength="1" value="1" class="w-14 h-16 text-center text-2xl font-black rounded-2xl bg-clinic-card border-2 border-clinic-primary text-clinic-primary shadow-sm focus:ring-2 focus:ring-clinic-primary">
                    </div>

                    <!-- العداد ومساعدة واتساب -->
                    <div class="space-y-2 text-xs">
                        <div class="text-clinic-muted font-medium flex items-center justify-center gap-1.5">
                            <span class="material-symbols-outlined text-[15px]">timer</span>
                            <span>إعادة إرسال الكود خلال <b class="text-clinic-primary font-mono">${timer}</b></span>
                        </div>

                        <a href="https://wa.me/201012345678" target="_blank" class="text-clinic-primary font-bold flex items-center justify-center gap-1 hover:underline text-[11px]">
                            <span class="material-symbols-outlined text-[15px]">chat</span>
                            <span>لم يصلك الكود؟ إرسال عبر واتساب</span>
                        </a>
                    </div>

                    <button type="button" data-nav="complete_medical_profile" class="w-full py-3.5 px-4 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white font-bold text-sm rounded-2xl flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all">
                        <span>تأكيد الدخول والمتابعة</span>
                        <span class="material-symbols-outlined text-[18px]">verified</span>
                    </button>
                </div>
                `}

            </div>

            <!-- بادج الأمان والخصوصية (Stitch Spec) -->
            <div class="pt-6 pb-2 text-center">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-clinic-bg-subtle border border-clinic-border text-[10px] text-clinic-muted">
                    <span class="material-symbols-outlined text-[14px] text-clinic-success">verified_user</span>
                    <span>بياناتك الطبية مشفرة ومحمية بأعلى معايير الخصوصية</span>
                </div>
            </div>

        </div>

    </div>
    `;
};
