/**
 * 📋 CompleteMedicalProfileScreen Component for Storybook
 * شاشة استكمال الملف الطبي الأولي بعد التسجيل (Screen 39 - Auth Suite)
 */
export const createCompleteMedicalProfileScreen = () => {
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
        <header class="bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40 select-none">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" data-nav-back class="w-8 h-8 rounded-full bg-clinic-bg-subtle border border-clinic-border/80 flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer shrink-0">
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </button>
                <div class="flex flex-col items-start min-w-0">
                    <h1 class="text-sm font-extrabold text-clinic-text leading-tight truncate">استكمال الملف الطبي</h1>
                    <span class="text-clinic-muted text-[10px] truncate block mt-0.5">خطوة 2 من 2 • البيانات الصحية</span>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="button" title="تبديل الوضع الليلي" class="w-8 h-8 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white border border-clinic-primary/20 transition-all flex items-center justify-center shadow-xs cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">dark_mode</span>
                </button>
            </div>
        </header>

        <!-- 🔹 3. Form Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-5 space-y-4 pb-28 text-right">
            
            <div class="space-y-1">
                <h2 class="text-base font-black text-clinic-text">صحة قلبك أولويتنا 🩺</h2>
                <p class="text-xs text-clinic-muted leading-relaxed">ساعد د. أحمد خليل في تخصيص رعايتك الطبية بالإجابة السريعة على هذه الأسئلة.</p>
            </div>

            <!-- الأمراض المزمنة -->
            <div class="space-y-2">
                <label class="text-xs font-bold text-clinic-text block">هل تعاني من أي من الحالات التالية؟ (اختر ما ينطبق)</label>
                
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex items-center gap-2 p-3 rounded-2xl bg-clinic-card border-2 border-clinic-primary/40 cursor-pointer shadow-xs">
                        <input type="checkbox" checked class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary rounded">
                        <span class="text-xs font-bold text-clinic-text">ارتفاع ضغط الدم</span>
                    </label>

                    <label class="flex items-center gap-2 p-3 rounded-2xl bg-clinic-card border border-clinic-border cursor-pointer shadow-xs">
                        <input type="checkbox" class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary rounded">
                        <span class="text-xs font-bold text-clinic-text">مرض السكري</span>
                    </label>

                    <label class="flex items-center gap-2 p-3 rounded-2xl bg-clinic-card border border-clinic-border cursor-pointer shadow-xs">
                        <input type="checkbox" class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary rounded">
                        <span class="text-xs font-bold text-clinic-text">ارتفاع الكوليسترول</span>
                    </label>

                    <label class="flex items-center gap-2 p-3 rounded-2xl bg-clinic-card border border-clinic-border cursor-pointer shadow-xs">
                        <input type="checkbox" class="w-4 h-4 text-clinic-primary focus:ring-clinic-primary rounded">
                        <span class="text-xs font-bold text-clinic-text">قصور الشرايين</span>
                    </label>
                </div>
            </div>

            <!-- حساسية الأدوية -->
            <div class="space-y-1.5">
                <label class="text-xs font-bold text-clinic-text flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px] text-rose-500">warning</span>
                    <span>هل لديك حساسية من أي دواء؟</span>
                </label>
                <input type="text" 
                    placeholder="مثال: حساسية البنسلين، حساسية الأسبرين (أو اكتب لا يوجد)" 
                    value="حساسية خفيفة من البنسلين"
                    class="w-full bg-clinic-card border border-clinic-border rounded-2xl p-3 text-xs font-bold text-clinic-text focus:ring-1 focus:ring-clinic-primary shadow-xs">
            </div>

            <!-- جهة اتصال الطوارئ -->
            <div class="space-y-2 pt-1">
                <label class="text-xs font-bold text-clinic-text flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">emergency</span>
                    <span>جهة اتصال للطوارئ (شخص مقرب)</span>
                </label>

                <div class="grid grid-cols-2 gap-2">
                    <input type="text" 
                        placeholder="صلة القرابة والاسم" 
                        value="الزوجة / سارة"
                        class="w-full bg-clinic-card border border-clinic-border rounded-2xl p-2.5 text-xs font-bold text-clinic-text focus:ring-1 focus:ring-clinic-primary shadow-xs">

                    <input type="tel" 
                        placeholder="رقم الهاتف" 
                        value="01223456789"
                        class="w-full bg-clinic-card border border-clinic-border rounded-2xl p-2.5 text-xs font-bold text-clinic-text focus:ring-1 focus:ring-clinic-primary shadow-xs font-mono" dir="ltr">
                </div>
            </div>

        </div>

        <!-- 🔹 Sticky Submit Action -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3 shadow-lg z-50">
            <button type="button" data-nav="home" class="w-full py-3 px-4 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-xs transition-colors">
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                <span>حفظ وبدء استخدام التطبيق</span>
            </button>
        </div>

    </div>
    `;
};
