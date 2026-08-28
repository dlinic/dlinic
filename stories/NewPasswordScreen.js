/**
 * 🔒 NewPasswordScreen Component for Storybook
 * شاشة تعيين كلمة المرور الجديدة وتأكيد الحماية (Screen 38 - Auth Suite)
 */
export const createNewPasswordScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">تعيين كلمة مرور جديدة</h1>
                    <p class="text-[10px] text-clinic-muted">تأمين حسابك الطبي</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-emerald-500/10 text-emerald-600 flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">password</span>
            </div>
        </header>

        <!-- 🔹 3. Form Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-6 space-y-5 text-right">
            
            <div class="space-y-1 pt-1">
                <h2 class="text-lg font-black text-clinic-text">اختر كلمة مرور قوية 🛡️</h2>
                <p class="text-xs text-clinic-muted">تأكد من اختيار كلمة مرور يصعب تخمينها لحماية ملفك الطبي وبياناتك الشخصية.</p>
            </div>

            <div class="space-y-4">
                
                <!-- New Password Field -->
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-clinic-text">كلمة المرور الجديدة</label>
                    <div class="flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-3 px-3.5 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-xs transition-all">
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0">lock</span>
                        <input type="password" 
                            placeholder="••••••••" 
                            value="ClinicStrong2026@"
                            class="w-full bg-transparent border-0 text-sm font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-right px-2">
                        <button type="button" class="text-clinic-muted hover:text-clinic-text shrink-0">
                            <span class="material-symbols-outlined text-[18px]">visibility</span>
                        </button>
                    </div>
                </div>

                <!-- Password Strength Meter -->
                <div class="space-y-1.5 bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/70">
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="text-emerald-600 font-bold">قوة كلمة المرور: ممتازة</span>
                        <span class="text-clinic-muted font-mono">100%</span>
                    </div>
                    <div class="w-full h-1.5 bg-clinic-border rounded-full overflow-hidden flex gap-1">
                        <div class="flex-1 h-full bg-emerald-500 rounded-full"></div>
                        <div class="flex-1 h-full bg-emerald-500 rounded-full"></div>
                        <div class="flex-1 h-full bg-emerald-500 rounded-full"></div>
                        <div class="flex-1 h-full bg-emerald-500 rounded-full"></div>
                    </div>

                    <div class="grid grid-cols-2 gap-1.5 pt-1 text-[10px] text-clinic-muted">
                        <div class="flex items-center gap-1 text-emerald-600 font-bold">
                            <span class="material-symbols-outlined text-[13px]">check_circle</span>
                            <span>8 خانات على الأقل</span>
                        </div>
                        <div class="flex items-center gap-1 text-emerald-600 font-bold">
                            <span class="material-symbols-outlined text-[13px]">check_circle</span>
                            <span>تحتوي على أرقام</span>
                        </div>
                        <div class="flex items-center gap-1 text-emerald-600 font-bold">
                            <span class="material-symbols-outlined text-[13px]">check_circle</span>
                            <span>أحرف كبيرة وصغيرة</span>
                        </div>
                        <div class="flex items-center gap-1 text-emerald-600 font-bold">
                            <span class="material-symbols-outlined text-[13px]">check_circle</span>
                            <span>رمز خاص (@#$%)</span>
                        </div>
                    </div>
                </div>

                <!-- Confirm Password Field -->
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-clinic-text">تأكيد كلمة المرور الجديدة</label>
                    <div class="flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-3 px-3.5 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-xs transition-all">
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0">lock</span>
                        <input type="password" 
                            placeholder="••••••••" 
                            value="ClinicStrong2026@"
                            class="w-full bg-transparent border-0 text-sm font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-right px-2">
                        <button type="button" class="text-clinic-muted hover:text-clinic-text shrink-0">
                            <span class="material-symbols-outlined text-[18px]">visibility</span>
                        </button>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="button" data-nav="login" class="w-full py-3.5 px-4 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white font-bold text-sm rounded-2xl flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all">
                    <span>حفظ وتحديث كلمة المرور</span>
                    <span class="material-symbols-outlined text-[18px]">check</span>
                </button>

            </div>

        </div>

    </div>
    `;
};
