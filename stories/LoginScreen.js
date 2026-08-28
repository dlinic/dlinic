/**
 * 🔐 LoginScreen Component for Storybook
 * شاشة تسجيل الدخول بكلمة المرور أو الـ OTP (Screen 35 - Auth Suite)
 */
export const createLoginScreen = ({
    phone = '01012345678',
    authType = 'password' // 'password' | 'otp'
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
                    <h1 class="text-sm font-extrabold text-clinic-text">تسجيل الدخول</h1>
                    <p class="text-[10px] text-clinic-muted">الوصول لملفك الطبي ومواعيدك</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">lock</span>
            </div>
        </header>

        <!-- 🔹 3. Form Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-5 space-y-4 pb-6 text-right">
            
            <!-- Welcome Heading -->
            <div class="space-y-1.5 pt-1 text-center px-2 select-none">
                <h2 class="text-lg sm:text-xl font-black text-clinic-text leading-snug">أهلاً بعودتك! 👋</h2>
                <p class="text-xs text-clinic-muted font-medium leading-relaxed max-w-[92%] mx-auto">سجل دخولك لمتابعة خطتك العلاجية والتواصل مع الطبيب.</p>
            </div>

            <!-- Login Form -->
            <div class="space-y-4">
                
                <!-- Phone Field -->
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-clinic-text">رقم الهاتف المحمول</label>
                    <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-xs">
                        <div class="flex items-center gap-1.5 text-xs font-bold text-clinic-muted pl-2.5 border-l border-clinic-border shrink-0 select-none whitespace-nowrap">
                            <span class="text-sm">🇪🇬</span>
                            <span class="font-mono text-clinic-text font-bold" dir="ltr">+20</span>
                        </div>
                        <input type="tel" 
                            placeholder="010 1234 5678" 
                            value="${phone}"
                            class="w-full bg-transparent border-0 text-sm font-bold text-clinic-text focus:ring-0 p-0" dir="ltr">
                    </div>
                </div>

                <!-- Password Field -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <button type="button" data-nav="forgot_password" class="text-[11px] font-bold text-clinic-primary hover:underline">نسيت كلمة المرور؟</button>
                        <label class="text-xs font-bold text-clinic-text">كلمة المرور</label>
                    </div>
                    <div class="flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-3 px-3.5 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-xs transition-all">
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0">lock</span>
                        <input type="password" 
                            placeholder="••••••••" 
                            value="secret123"
                            class="w-full bg-transparent border-0 text-sm font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-right px-2">
                        <button type="button" class="text-clinic-muted hover:text-clinic-text shrink-0">
                            <span class="material-symbols-outlined text-[18px]">visibility</span>
                        </button>
                    </div>
                </div>

                <!-- Remember Me Checkbox -->
                <div class="flex items-center justify-between pt-1">
                    <span class="text-[11px] text-clinic-muted">تسجيل الدخول التلقائي في المرات القادمة</span>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <span class="text-xs font-bold text-clinic-text">تذكرني</span>
                        <input type="checkbox" checked class="w-4 h-4 rounded text-clinic-primary focus:ring-clinic-primary border-clinic-border">
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="button" data-nav="home" class="w-full py-3.5 px-4 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white font-bold text-sm rounded-2xl flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all">
                    <span>تسجيل الدخول</span>
                    <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                </button>

                <!-- OTP Alternative Button -->
                <button type="button" data-nav="otp" class="w-full py-3 px-4 bg-clinic-card hover:bg-clinic-bg-subtle border border-clinic-border rounded-2xl text-xs font-bold text-clinic-text flex items-center justify-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">smartphone</span>
                    <span>الدخول السريع عبر رمز التحقق (OTP)</span>
                </button>

            </div>

            <!-- Register Link -->
            <div class="pt-4 text-center">
                <p class="text-xs text-clinic-muted">
                    ليس لديك حساب مريض بعد؟
                    <button type="button" data-nav="register" class="text-clinic-primary font-bold hover:underline mr-1">إنشاء حساب جديد</button>
                </p>
            </div>

            <!-- Security Badge -->
            <div class="pt-4 text-center">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-clinic-bg-subtle text-[10px] text-clinic-muted border border-clinic-border">
                    <span class="material-symbols-outlined text-[13px] text-clinic-success">lock_clock</span>
                    <span>اتصال مشفر 256-bit بمعايير الأمان الطبية الدولية</span>
                </div>
            </div>

        </div>

    </div>
    `;
};
