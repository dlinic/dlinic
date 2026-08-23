/**
 * ⚙️ AppSettingsScreen Component for Storybook
 * شاشة إعدادات التطبيق والتنبيهات والمظهر واللغة (Screen 23)
 */
export const createAppSettingsScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">إعدادات التطبيق</h1>
                    <p class="text-[10px] text-clinic-muted">التفضيلات والتنبيهات والأمان</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">settings</span>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-24 text-right">
            
            <!-- قسم التفضيلات العامة والمظهر -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/60 shadow-sm">
                <div class="p-3.5 flex items-center justify-between">
                    <span class="text-xs font-bold text-clinic-primary font-mono">العربية (مصر)</span>
                    <div class="flex items-center gap-2.5 text-right">
                        <span class="text-xs font-bold text-clinic-text">لغة التطبيق</span>
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">language</span>
                    </div>
                </div>

                <div class="p-3.5 flex items-center justify-between">
                    <!-- Toggle Switch Active -->
                    <div class="w-11 h-6 bg-clinic-primary rounded-full p-0.5 flex items-center justify-end cursor-pointer">
                        <div class="w-5 h-5 rounded-full bg-white shadow-md"></div>
                    </div>
                    <div class="flex items-center gap-2.5 text-right">
                        <div>
                            <span class="text-xs font-bold text-clinic-text block">الوضع الداكن (Dark Mode)</span>
                            <span class="text-[10px] text-clinic-muted">مريح للعين أثناء الليل</span>
                        </div>
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">dark_mode</span>
                    </div>
                </div>
            </div>

            <!-- قسم التنبيهات والإشعارات -->
            <div class="space-y-1.5">
                <h3 class="text-xs font-bold text-clinic-text px-1">إعدادات الإشعارات</h3>

                <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/60 shadow-sm">
                    <div class="p-3.5 flex items-center justify-between">
                        <div class="w-11 h-6 bg-clinic-primary rounded-full p-0.5 flex items-center justify-end">
                            <div class="w-5 h-5 rounded-full bg-white shadow-md"></div>
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-bold text-clinic-text block">تنبيهات مواعيد الكشف</span>
                            <span class="text-[10px] text-clinic-muted">تذكير قبل الموعد بـ 24 ساعة وساعتين</span>
                        </div>
                    </div>

                    <div class="p-3.5 flex items-center justify-between">
                        <div class="w-11 h-6 bg-clinic-primary rounded-full p-0.5 flex items-center justify-end">
                            <div class="w-5 h-5 rounded-full bg-white shadow-md"></div>
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-bold text-clinic-text block">تذكيرات جرعات الأدوية</span>
                            <span class="text-[10px] text-clinic-muted">منبه يومي لمواعيد الروشتة</span>
                        </div>
                    </div>

                    <div class="p-3.5 flex items-center justify-between">
                        <div class="w-11 h-6 bg-slate-300 dark:bg-slate-700 rounded-full p-0.5 flex items-center justify-start">
                            <div class="w-5 h-5 rounded-full bg-white shadow-md"></div>
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-bold text-clinic-text block">المقالات الطبية والعروض</span>
                            <span class="text-[10px] text-clinic-muted">نصائح د. أحمد التثقيفية</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- الأمان وبصمة الوجه -->
            <div class="space-y-1.5">
                <h3 class="text-xs font-bold text-clinic-text px-1">الأمان والخصوصية</h3>

                <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/60 shadow-sm">
                    <div class="p-3.5 flex items-center justify-between">
                        <div class="w-11 h-6 bg-clinic-primary rounded-full p-0.5 flex items-center justify-end">
                            <div class="w-5 h-5 rounded-full bg-white shadow-md"></div>
                        </div>
                        <div class="flex items-center gap-2.5 text-right">
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">بصمة الإصبع / الوجه (Biometrics)</span>
                                <span class="text-[10px] text-clinic-muted">تسجيل دخول سريع وآمن</span>
                            </div>
                            <span class="material-symbols-outlined text-[18px] text-clinic-muted">fingerprint</span>
                        </div>
                    </div>

                    <button type="button" data-nav="help" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors cursor-pointer text-right">
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        <div class="flex items-center gap-2.5 text-right">
                            <span class="text-xs font-bold text-clinic-text">سياسة الخصوصية والشروط</span>
                            <span class="material-symbols-outlined text-[18px] text-clinic-muted">shield</span>
                        </div>
                    </button>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Bottom Navigation Bar -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="home" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">home</span>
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
            <button type="button" data-nav="profile" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px] fill">person</span>
                <span class="text-[9px]">حسابي</span>
            </button>
        </div>

    </div>
    `;
};
