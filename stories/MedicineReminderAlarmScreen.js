/**
 * ⏰ MedicineReminderAlarmScreen Component for Storybook
 * شاشة جدول ومنبه مواعيد جرعات الدواء وتتبع الالتزام العلاجي
 */
export const createMedicineReminderAlarmScreen = () => {
    return `
    <!-- 📱 Real Mobile Simulator Frame -->
    <div class="relative w-[390px] h-[844px] bg-clinic-bg rounded-[44px] shadow-[0_25px_70px_rgba(0,0,0,0.4)] border-[10px] border-slate-800 flex flex-col overflow-hidden text-clinic-text font-cairo select-none">
        
        <!-- 🔹 1. Phone Dynamic Island & Status Bar -->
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
        <header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <button type="button" data-nav="home" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">منبه وجدول جرعات الدواء</h1>
                    <p class="text-[10px] text-clinic-muted">تتبع مواعيد العلاج والتنبيهات اليومية</p>
                </div>
            </div>

            <!-- زر إضافة تذكير دواء -->
            <button type="button" class="w-9 h-9 rounded-xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center hover:bg-clinic-primary hover:text-white transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">alarm_add</span>
            </button>
        </header>

        <!-- 🔹 3. Daily Adherence Progress Card -->
        <div class="p-4 pb-2 flex-shrink-0 bg-clinic-bg text-right">
            <div class="bg-gradient-to-l from-emerald-700 via-emerald-600 to-teal-800 text-white rounded-3xl p-5 shadow-md space-y-3 relative overflow-hidden">
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-white/80 uppercase tracking-wider block">الالتزام بجرعات اليوم</span>
                        <h2 class="text-lg font-black mt-0.5 text-white">3 من أصل 4 جرعات</h2>
                        <p class="text-[10px] text-emerald-100 mt-1">ممتاز يا أحمد! متبقي جرعة المساء فقط 👏</p>
                    </div>
                    <!-- نسبة الإنجاز الدائرية -->
                    <div class="w-14 h-14 rounded-2xl bg-white/20 backdrop-blur-md border border-white/40 flex flex-col items-center justify-center shrink-0 text-white">
                        <span class="text-base font-black font-mono">75%</span>
                        <span class="text-[8px] text-white/90 font-bold">مكتمل</span>
                    </div>
                </div>

                <!-- شريط التقدم -->
                <div class="mt-3.5 w-full bg-black/25 rounded-full h-2.5 overflow-hidden p-0.5">
                    <div class="bg-white rounded-full h-full w-3/4 transition-all duration-500"></div>
                </div>
            </div>
        </div>

        <!-- 🔹 4. Day Selector Strip -->
        <div class="px-4 py-2 flex items-center gap-2 overflow-x-auto hide-scrollbar flex-shrink-0 bg-clinic-bg">
            <button class="flex flex-col items-center justify-center min-w-[58px] py-2 px-1 rounded-2xl bg-clinic-card border border-clinic-border text-clinic-muted hover:border-clinic-primary/40 transition-all cursor-pointer">
                <span class="text-[10px] font-bold">الأحد</span>
                <span class="text-xs font-black font-mono mt-0.5">23</span>
            </button>
            <button class="flex flex-col items-center justify-center min-w-[58px] py-2 px-1 rounded-2xl bg-clinic-card border border-clinic-border text-clinic-muted hover:border-clinic-primary/40 transition-all cursor-pointer">
                <span class="text-[10px] font-bold">الإثنين</span>
                <span class="text-xs font-black font-mono mt-0.5">24</span>
            </button>
            <button class="flex flex-col items-center justify-center min-w-[62px] py-2 px-1 rounded-2xl bg-clinic-primary text-white shadow-md shadow-clinic-primary/30 border border-clinic-primary transition-all cursor-pointer">
                <span class="text-[10px] font-black">اليوم</span>
                <span class="text-xs font-black font-mono mt-0.5">25</span>
            </button>
            <button class="flex flex-col items-center justify-center min-w-[58px] py-2 px-1 rounded-2xl bg-clinic-card border border-clinic-border text-clinic-muted hover:border-clinic-primary/40 transition-all cursor-pointer">
                <span class="text-[10px] font-bold">الأربعاء</span>
                <span class="text-xs font-black font-mono mt-0.5">26</span>
            </button>
            <button class="flex flex-col items-center justify-center min-w-[58px] py-2 px-1 rounded-2xl bg-clinic-card border border-clinic-border text-clinic-muted hover:border-clinic-primary/40 transition-all cursor-pointer">
                <span class="text-[10px] font-bold">الخميس</span>
                <span class="text-xs font-black font-mono mt-0.5">27</span>
            </button>
        </div>

        <!-- 🔹 5. Scrollable Dose Timeline Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-24 text-right">

            <!-- 🌅 1. جرعات الصباح (08:00 AM) - تم التناول -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-primary flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px] text-amber-500">wb_sunny</span>
                        <span>جرعات الصباح (08:00 صباحاً)</span>
                    </span>
                    <span class="text-[9px] font-bold text-emerald-600 bg-emerald-500/10 px-2 py-0.5 rounded-md flex items-center gap-1">
                        <span class="material-symbols-outlined text-[12px]">done_all</span>
                        <span>تمت جميعها</span>
                    </span>
                </div>

                <!-- دواء 1: كونكور 5 ملجم -->
                <div class="bg-clinic-card rounded-2xl p-3.5 border border-emerald-500/30 bg-emerald-500/[0.02] shadow-2xs space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center font-black shrink-0">
                                <span class="material-symbols-outlined text-[22px]">pill</span>
                            </div>
                            <div>
                                <h3 class="text-xs font-black text-clinic-text">كونكور (Concor) 5mg</h3>
                                <p class="text-[10px] text-clinic-muted mt-0.5">قرص واحد • بعد الإفطار بنصف ساعة</p>
                            </div>
                        </div>
                        <div class="w-8 h-8 rounded-full bg-emerald-500 text-white flex items-center justify-center shadow-xs">
                            <span class="material-symbols-outlined text-[18px]">check</span>
                        </div>
                    </div>
                    <div class="pt-2 border-t border-clinic-border/50 flex items-center justify-between text-[9px] text-clinic-muted font-mono" dir="ltr">
                        <span>Taken at 08:14 AM</span>
                        <span class="text-emerald-600 font-bold font-cairo">روشتة د. أحمد خليل</span>
                    </div>
                </div>

                <!-- دواء 2: أسبوسيد 75 ملجم -->
                <div class="bg-clinic-card rounded-2xl p-3.5 border border-emerald-500/30 bg-emerald-500/[0.02] shadow-2xs space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center font-black shrink-0">
                                <span class="material-symbols-outlined text-[22px]">medication</span>
                            </div>
                            <div>
                                <h3 class="text-xs font-black text-clinic-text">أسبوسيد أطفال (Aspocid) 75mg</h3>
                                <p class="text-[10px] text-clinic-muted mt-0.5">قرص مضغ • بعد وجبة الإفطار</p>
                            </div>
                        </div>
                        <div class="w-8 h-8 rounded-full bg-emerald-500 text-white flex items-center justify-center shadow-xs">
                            <span class="material-symbols-outlined text-[18px]">check</span>
                        </div>
                    </div>
                    <div class="pt-2 border-t border-clinic-border/50 flex items-center justify-between text-[9px] text-clinic-muted font-mono" dir="ltr">
                        <span>Taken at 08:15 AM</span>
                        <span class="text-emerald-600 font-bold font-cairo">روشتة د. أحمد خليل</span>
                    </div>
                </div>
            </div>

            <!-- ☀️ 2. جرعات الظهيرة (02:00 PM) - تم التناول -->
            <div class="space-y-2 pt-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-primary flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px] text-sky-500">light_mode</span>
                        <span>جرعات الظهيرة (02:00 ظهراً)</span>
                    </span>
                    <span class="text-[9px] font-bold text-emerald-600 bg-emerald-500/10 px-2 py-0.5 rounded-md">تمت</span>
                </div>

                <!-- دواء 3: أوميجا 3 -->
                <div class="bg-clinic-card rounded-2xl p-3.5 border border-emerald-500/30 bg-emerald-500/[0.02] shadow-2xs space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center font-black shrink-0">
                                <span class="material-symbols-outlined text-[22px]">vaccines</span>
                            </div>
                            <div>
                                <h3 class="text-xs font-black text-clinic-text">أوميجا 3 بلس (Omega-3 Plus)</h3>
                                <p class="text-[10px] text-clinic-muted mt-0.5">كبسولة واحدة • وسط وجبة الغداء</p>
                            </div>
                        </div>
                        <div class="w-8 h-8 rounded-full bg-emerald-500 text-white flex items-center justify-center shadow-xs">
                            <span class="material-symbols-outlined text-[18px]">check</span>
                        </div>
                    </div>
                    <div class="pt-2 border-t border-clinic-border/50 flex items-center justify-between text-[9px] text-clinic-muted font-mono" dir="ltr">
                        <span>Taken at 02:20 PM</span>
                        <span class="text-emerald-600 font-bold font-cairo">مكمل غذائي دوري</span>
                    </div>
                </div>
            </div>

            <!-- 🌙 3. جرعات المساء (09:00 PM) - قادمة وبانتظار التناول -->
            <div class="space-y-2 pt-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-primary flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px] text-indigo-500">dark_mode</span>
                        <span>جرعات المساء (09:00 مساءً)</span>
                    </span>
                    <span class="text-[9px] font-black text-amber-600 bg-amber-500/10 px-2 py-0.5 rounded-md flex items-center gap-1 animate-pulse">
                        <span class="material-symbols-outlined text-[12px]">schedule</span>
                        <span>موعدها بعد ساعة</span>
                    </span>
                </div>

                <!-- دواء 4: ليبيتور 20 ملجم -->
                <div class="bg-clinic-card rounded-2xl p-3.5 border-2 border-clinic-primary/50 shadow-md space-y-3 relative overflow-hidden">
                    <div class="absolute top-0 left-0 bg-clinic-primary text-white text-[8px] font-black px-2.5 py-0.5 rounded-br-xl">الجرعة القادمة</div>
                    
                    <div class="flex items-center justify-between pt-1">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center font-black shrink-0 border border-indigo-500/20">
                                <span class="material-symbols-outlined text-[24px]">pill</span>
                            </div>
                            <div>
                                <h3 class="text-xs font-black text-clinic-text">ليبيتور (Lipitor) 20mg</h3>
                                <p class="text-[10px] text-clinic-muted mt-0.5">قرص واحد • قبل النوم مع كوب ماء</p>
                            </div>
                        </div>
                    </div>

                    <!-- أزرار الإجراء السريع -->
                    <div class="pt-2 border-t border-clinic-border flex items-center gap-2">
                        <button type="button" class="flex-1 py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-98 text-white font-black text-[11px] flex items-center justify-center gap-1.5 shadow-sm shadow-emerald-600/30 transition-all cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]">check_circle</span>
                            <span>تم تناول الجرعة الآن</span>
                        </button>
                        <button type="button" class="py-2.5 px-3 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-light border border-clinic-border text-clinic-muted hover:text-clinic-primary font-bold text-[10px] flex items-center gap-1 transition-all cursor-pointer">
                            <span class="material-symbols-outlined text-[15px]">snooze</span>
                            <span>تأجيل 15 د</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- بطاقة طلب تكرار وصرف الأدوية أونلاين -->
            <div class="p-3 rounded-2xl bg-clinic-primary/[0.04] border border-clinic-primary/20 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[20px] text-clinic-primary">local_shipping</span>
                    <div>
                        <span class="text-[11px] font-black text-clinic-text block">أوشك دوائك على الانتهاء؟</span>
                        <span class="text-[9px] text-clinic-muted block">اطلب تكرار الروشتة والتوصيل للمنزل</span>
                    </div>
                </div>
                <button type="button" data-nav="refill" class="px-2.5 py-1.5 rounded-xl bg-clinic-primary text-white text-[10px] font-black hover:bg-clinic-primary-hover transition-all cursor-pointer">
                    طلب صرف
                </button>
            </div>

        </div>

        <!-- 🔹 6. Bottom Navigation Bar -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="home" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">home</span>
                <span class="text-[9px]">الرئيسية</span>
            </button>
            <button type="button" data-nav="prescriptions" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">prescriptions</span>
                <span class="text-[9px]">الروشتات</span>
            </button>
            <button type="button" data-nav="medicine_reminder" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px] fill">alarm</span>
                <span class="text-[9px]">المنبه</span>
            </button>
            <button type="button" data-nav="tracker" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">monitor_heart</span>
                <span class="text-[9px]">القياسات</span>
            </button>
            <button type="button" data-nav="profile" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">person</span>
                <span class="text-[9px]">حسابي</span>
            </button>
        </div>

    </div>
    `;
};
