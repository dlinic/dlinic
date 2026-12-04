/**
 * 📚 HealthArticlesTipsScreen Component for Storybook
 * شاشة المقالات الطبية والتثقيف الصحي للقلب (Screen 18)
 */
export const createHealthArticlesTipsScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">المقالات والتثقيف الطبي</h1>
                    <p class="text-[10px] text-clinic-muted">نصائح وإرشادات معتمدة لصحة القلب</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">menu_book</span>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-right">
            
            <!-- شريط البحث السريع في المقالات -->
            <div class="relative flex items-center">
                <input type="text" 
                       placeholder="ابحث عن نصيحة، مرض، أو دواء..." 
                       class="w-full bg-clinic-card border border-clinic-border rounded-2xl pr-10 pl-4 py-2.5 text-xs text-clinic-text placeholder:text-clinic-muted focus:outline-none focus:border-clinic-primary shadow-xs transition-all" />
                <span class="material-symbols-outlined text-[18px] text-clinic-muted absolute right-3.5">search</span>
            </div>

            <!-- مقال الأسبوع المميز -->
            <div data-nav="article_detail" class="bg-clinic-card rounded-2xl border border-clinic-border overflow-hidden shadow-sm space-y-3 cursor-pointer hover:border-clinic-primary/40 transition-all">
                <div class="relative h-36 w-full">
                    <img src="https://images.unsplash.com/photo-1505751172876-fa1923c5c528?w=500&auto=format&fit=crop&q=80" alt="Cardio health" class="w-full h-full object-cover" />
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-900/90 via-transparent to-transparent"></div>
                    <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full bg-clinic-primary text-white text-[10px] font-bold">
                        مقال الأسبوع ⭐
                    </span>
                    <div class="absolute bottom-2.5 right-3 left-3 text-white text-right">
                        <h3 class="text-xs font-black drop-shadow">العلامات المبكرة لقصور الشرايين التاجية وكيفية الوقاية</h3>
                    </div>
                </div>

                <div class="p-3 pt-0 space-y-2">
                    <p class="text-[11px] text-clinic-muted leading-relaxed">
                        دليل شامل من د. أحمد خليل يوضح الفروق بين ألم الصدر العضلي وألم الذبحة الصدرية ومتى يجب استشارة الطبيب فوراً.
                    </p>
                    <div class="flex items-center justify-between pt-2 border-t border-clinic-border/60 text-xs">
                        <span class="text-[10px] text-clinic-muted">قراءة 4 دقائق</span>
                        <button type="button" data-nav="article_detail" class="text-clinic-primary font-bold hover:underline flex items-center gap-1 cursor-pointer">
                            قراءة المقال كاملاً
                            <span class="material-symbols-outlined text-[14px]">arrow_back</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- مقالات أخرى -->
            <div class="space-y-2">
                <h3 class="text-xs font-bold text-clinic-text px-1">أحدث المقالات الطبية</h3>

                <div data-nav="article_detail" class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-sm space-y-2 cursor-pointer hover:border-clinic-primary/40 transition-all">
                    <div class="flex items-start gap-3">
                        <img src="https://images.unsplash.com/photo-1490645935967-10de6ba17061?w=150&auto=format&fit=crop&q=80" alt="Nutrition" class="w-16 h-16 rounded-xl object-cover shrink-0 border border-clinic-border" />
                        <div class="flex-1 min-w-0 text-right">
                            <span class="text-[9px] text-clinic-accent font-bold">التغذية والقلب</span>
                            <h4 class="text-xs font-bold text-clinic-text leading-tight mt-0.5">أفضل 5 أطعمة تساعد على خفض الكوليسترول الضار</h4>
                            <span class="text-[10px] text-clinic-muted mt-1 block">قراءة 3 دقائق</span>
                        </div>
                    </div>
                </div>

                <div data-nav="article_detail" class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-sm space-y-2 cursor-pointer hover:border-clinic-primary/40 transition-all">
                    <div class="flex items-start gap-3">
                        <img src="https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?w=150&auto=format&fit=crop&q=80" alt="Exercise" class="w-16 h-16 rounded-xl object-cover shrink-0 border border-clinic-border" />
                        <div class="flex-1 min-w-0 text-right">
                            <span class="text-[9px] text-clinic-primary font-bold">الرياضة والنبض</span>
                            <h4 class="text-xs font-bold text-clinic-text leading-tight mt-0.5">التمارين الرياضية الآمنة لمرضى ضغط الدم المرتفع</h4>
                            <span class="text-[10px] text-clinic-muted mt-1 block">قراءة 5 دقائق</span>
                        </div>
                    </div>
                </div>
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
