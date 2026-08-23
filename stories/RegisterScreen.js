/**
 * 📝 RegisterScreen Component for Storybook
 * شاشة تسجيل مريض جديد وإنشاء الملف الأولي (Screen 36 - Auth Suite)
 */
export const createRegisterScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">إنشاء حساب مريض جديد</h1>
                    <p class="text-[10px] text-clinic-muted">فتح ملف طبي لدى د. أحمد خليل</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">person_add</span>
            </div>
        </header>

        <!-- 🔹 3. Registration Form -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-5 space-y-4 pb-28 text-right">
            
            <div class="space-y-1">
                <h2 class="text-lg font-black text-clinic-text">بيانات الملف الشخصي 🩺</h2>
                <p class="text-xs text-clinic-muted">أدخل بياناتك بدقة لربطها بملفك الصحي وكشوفات العيادة.</p>
            </div>

            <div class="space-y-3.5">
                
                <!-- Full Name -->
                <div class="space-y-1">
                    <label class="text-xs font-bold text-clinic-text">الاسم بالكامل (ثلاثي أو رباعي) *</label>
                    <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-1 focus-within:ring-clinic-primary shadow-xs">
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">person</span>
                        <input type="text" 
                            placeholder="مثال: محمد عبد الله محمود" 
                            value="محمد عبد الله"
                            class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:ring-0 p-0">
                    </div>
                </div>

                <!-- Phone -->
                <div class="space-y-1">
                    <label class="text-xs font-bold text-clinic-text">رقم الهاتف المحمول (لتلقي الـ OTP) *</label>
                    <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-1 focus-within:ring-clinic-primary shadow-xs">
                        <span class="text-xs font-bold text-clinic-muted pl-2 border-l border-clinic-border" dir="ltr">🇪🇬 +20</span>
                        <input type="tel" 
                            placeholder="010 1234 5678" 
                            value="01012345678"
                            class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:ring-0 p-0" dir="ltr">
                    </div>
                </div>

                <!-- Gender & Age -->
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="space-y-1">
                        <label class="text-xs font-bold text-clinic-text">النوع *</label>
                        <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3">
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">wc</span>
                            <select class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:ring-0 p-0">
                                <option selected>ذكر</option>
                                <option>أنثى</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-clinic-text">العمر *</label>
                        <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3">
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">calendar_month</span>
                            <input type="number" value="45" placeholder="العمر بالسنين" class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:ring-0 p-0">
                        </div>
                    </div>
                </div>

                <!-- Password -->
                <div class="space-y-1">
                    <label class="text-xs font-bold text-clinic-text">كلمة المرور *</label>
                    <div class="flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-1 focus-within:ring-clinic-primary shadow-xs">
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">lock</span>
                        <input type="password" 
                            placeholder="8 أحرف على الأقل تحتوي أرقام ورموز" 
                            value="SecretPass2026!"
                            class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:ring-0 p-0 text-right pr-2">
                    </div>
                </div>

                <!-- Terms & Medical Consent Checkbox -->
                <div class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/70 space-y-1.5 text-xs">
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" checked class="w-4 h-4 rounded text-clinic-primary focus:ring-clinic-primary border-clinic-border mt-0.5">
                        <span class="text-[11px] text-clinic-text leading-relaxed">
                            أوافق على <a href="#" class="text-clinic-primary font-bold hover:underline">الشروط والأحكام</a> و
                            <a href="#" class="text-clinic-primary font-bold hover:underline">الموافقة الطبية المستنيرة</a> الخاصة بإدارة ملفي الصحي وسجلاتي بعيادة د. أحمد خليل.
                        </span>
                    </label>
                </div>

            </div>

            <!-- Login Prompt -->
            <div class="pt-2 text-center">
                <p class="text-xs text-clinic-muted">
                    لديك حساب بالفعل؟
                    <button type="button" data-nav="login" class="text-clinic-primary font-bold hover:underline mr-1">تسجيل الدخول</button>
                </p>
            </div>

        </div>

        <!-- 🔹 Sticky Register Button -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3 shadow-lg z-50">
            <button type="button" data-nav="otp" class="w-full py-3 px-4 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-xs transition-colors">
                <span class="material-symbols-outlined text-[18px]">verified_user</span>
                <span>المتابعة والتحقق من الهاتف (OTP)</span>
            </button>
        </div>

    </div>
    `;
};
