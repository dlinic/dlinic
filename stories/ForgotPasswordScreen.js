/**
 * 🔑 ForgotPasswordScreen Component for Storybook
 * شاشة استعادة كلمة المرور وإرسال رمز إعادة التعيين (Screen 37 - Auth Suite)
 */
export const createForgotPasswordScreen = ({
    phone = '01012345678'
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
                    <h1 class="text-sm font-extrabold text-clinic-text">استعادة كلمة المرور</h1>
                    <p class="text-[10px] text-clinic-muted">إعادة تعيين أمان الحساب</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-amber-500/10 text-amber-600 flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">key</span>
            </div>
        </header>

        <!-- 🔹 3. Form Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-6 space-y-5 text-right">
            
            <div class="space-y-2 pt-2">
                <div class="w-14 h-14 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center mx-auto shadow-xs">
                    <span class="material-symbols-outlined text-[28px]">lock_reset</span>
                </div>
                <h2 class="text-lg font-black text-clinic-text text-center">هل نسيت كلمة المرور؟ 🔒</h2>
                <p class="text-xs text-clinic-muted text-center leading-relaxed px-2">
                    لا تقلق! أدخل رقم هاتفك المسجل وسنرسل لك رمز تحقق لتتمكن من تعيين كلمة مرور جديدة لحسابك.
                </p>
            </div>

            <div class="space-y-4 pt-2">
                <!-- Phone Field -->
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-clinic-text">رقم الهاتف المسجل</label>
                    <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-3 px-3.5 focus-within:border-clinic-primary focus-within:ring-1 focus-within:ring-clinic-primary shadow-xs">
                        <span class="text-xs font-bold text-clinic-muted pl-2 border-l border-clinic-border" dir="ltr">🇪🇬 +20</span>
                        <input type="tel" 
                            placeholder="010 1234 5678" 
                            value="${phone}"
                            class="w-full bg-transparent border-0 text-sm font-bold text-clinic-text focus:ring-0 p-0" dir="ltr">
                    </div>
                </div>

                <!-- Delivery Channel Choice -->
                <div class="space-y-2">
                    <span class="text-xs font-bold text-clinic-text">طريقة استلام رمز التحقق:</span>
                    
                    <label class="flex items-center justify-between p-3 rounded-2xl bg-clinic-card border-2 border-clinic-primary/40 cursor-pointer shadow-xs">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-[20px] text-clinic-primary">sms</span>
                            <div class="text-right">
                                <h4 class="text-xs font-bold text-clinic-text">رسالة نصية قصيرة (SMS)</h4>
                                <p class="text-[10px] text-clinic-muted">تصلك فوراً على خطك</p>
                            </div>
                        </div>
                        <input type="radio" name="channel" checked class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary">
                    </label>

                    <label class="flex items-center justify-between p-3 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 cursor-pointer shadow-xs">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-[20px] text-emerald-600">chat</span>
                            <div class="text-right">
                                <h4 class="text-xs font-bold text-clinic-text">رسالة واتساب (WhatsApp)</h4>
                                <p class="text-[10px] text-clinic-muted">مباشرة عبر المحادثة الرسمية</p>
                            </div>
                        </div>
                        <input type="radio" name="channel" class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary">
                    </label>
                </div>

                <!-- Send Code Button -->
                <button type="button" data-nav="new_password" class="w-full py-3.5 px-4 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white font-bold text-sm rounded-2xl flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all">
                    <span>إرسال رمز التحقق</span>
                    <span class="material-symbols-outlined text-[18px]">send</span>
                </button>
            </div>

            <!-- Back to Login -->
            <div class="pt-4 text-center">
                <button type="button" data-nav="login" class="text-xs font-bold text-clinic-muted hover:text-clinic-primary transition-colors flex items-center justify-center gap-1 mx-auto">
                    <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
                    <span>العودة لتسجيل الدخول</span>
                </button>
            </div>

        </div>

    </div>
    `;
};
