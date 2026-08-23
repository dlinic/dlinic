/**
 * 🥗 DietNutritionGuideScreen Component for Storybook
 * شاشة الخطة الغذائية والحمية المعتمدة لصحة القلب (Screen 28)
 */
export const createDietNutritionGuideScreen = () => {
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
                <button type="button" data-nav-back class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">حمية القلب والتغذية</h1>
                    <p class="text-[10px] text-clinic-muted">خطة الوجبات الصحية وتتبع الصوديوم</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-emerald-500/10 text-emerald-600 flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">restaurant</span>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-right">
            
            <!-- مؤشر استهلاك الصوديوم اليومي -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-primary font-mono">1,150 / 2,000 mg</span>
                    <h3 class="text-xs font-bold text-clinic-text">معدل الصوديوم والأملاح اليوم</h3>
                </div>

                <div class="w-full bg-clinic-bg-subtle h-2.5 rounded-full overflow-hidden border border-clinic-border/60">
                    <div class="bg-emerald-500 h-full rounded-full" style="width: 58%"></div>
                </div>

                <p class="text-[10px] text-clinic-muted leading-relaxed">
                    معدل ممتاز اليوم! الالتزام بأقل من 2000 ملجم صوديوم يومياً يساعد في استقرار ضغط الدم.
                </p>
            </div>

            <!-- الوجبات اليومية المقترحة -->
            <div class="space-y-2">
                <h3 class="text-xs font-bold text-clinic-text px-1">الوجبات المقترحة من د. أحمد خليل</h3>

                <!-- إفطار -->
                <div class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-sm space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] text-clinic-primary font-bold bg-clinic-primary-soft px-2 py-0.5 rounded-lg">إفطار</span>
                        <h4 class="text-xs font-bold text-clinic-text">شوفان بالحليب قليل الدسم والمكسرات</h4>
                    </div>
                    <p class="text-[11px] text-clinic-muted leading-relaxed">
                        غني بالألياف القابلة للذوبان (Beta-glucan) التي تخفض الكوليسترول الضار.
                    </p>
                </div>

                <!-- غداء -->
                <div class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-sm space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] text-clinic-accent font-bold bg-clinic-accent-soft px-2 py-0.5 rounded-lg">غداء</span>
                        <h4 class="text-xs font-bold text-clinic-text">سلمون مشوي + سلطة خضراء بزيت الزيتون</h4>
                    </div>
                    <p class="text-[11px] text-clinic-muted leading-relaxed">
                        مصدر ممتاز لأحماض أوميجا-3 لتقليل الالتهابات وحماية الشرايين.
                    </p>
                </div>

                <!-- عشاء -->
                <div class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-sm space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] text-amber-600 font-bold bg-amber-500/10 px-2 py-0.5 rounded-lg">عشاء</span>
                        <h4 class="text-xs font-bold text-clinic-text">زبادي يوناني خالي الدسم + ثمرة أفوكادو</h4>
                    </div>
                    <p class="text-[11px] text-clinic-muted leading-relaxed">
                        عشاء خفيف غني بالبوتاسيوم والمغنيسيوم لتنظيم انقباض القلب.
                    </p>
                </div>
            </div>

            <!-- أطعمة يجب تجنبها -->
            <div class="bg-red-500/5 border border-red-500/20 rounded-2xl p-3.5 space-y-2">
                <h4 class="text-xs font-bold text-red-600 dark:text-red-400 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">do_not_disturb</span>
                    أطعمة يُنصح بالحد منها تماماً:
                </h4>
                <p class="text-[11px] text-clinic-text leading-relaxed">
                    اللحوم المصنعة، المخللات، الأجبان عالية الملوحة، والأطعمة المقلية بالزيوت المهدرجة.
                </p>
            </div>

        </div>

        <!-- 🔹 4. Bottom Navigation Bar -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="home" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px] fill">home</span>
                <span class="text-[9px]">الرئيسية</span>
            </button>
            <button type="button" data-nav="appointments" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">calendar_today</span>
                <span class="text-[9px]">المواعيد</span>
            </button>
            <button type="button" data-nav="chat" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">chat</span>
                <span class="text-[9px]">المحادثة</span>
            </button>
            <button type="button" data-nav="notifications" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">notifications</span>
                <span class="text-[9px]">التنبيهات</span>
            </button>
            <button type="button" data-nav="profile" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">person</span>
                <span class="text-[9px]">حسابي</span>
            </button>
        </div>

    </div>
    `;
};
