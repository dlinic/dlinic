/**
 * 📴 EmptyStateOfflineScreen Component for Storybook
 * شاشات الحالات الفارغة (Empty States) والوضع غير المتصل (Offline Mode)
 */
export const createEmptyStateOfflineScreen = () => {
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
                <span class="material-symbols-outlined text-[14px]">signal_cellular_off</span>
                <span class="material-symbols-outlined text-[14px]">wifi_off</span>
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
                    <h1 class="text-sm font-extrabold text-clinic-text">الوضع غير المتصل والأوفلاين</h1>
                    <p class="text-[10px] text-clinic-muted">Offline Mode & Empty States Showcase</p>
                </div>
            </div>

            <!-- بادج حالة الاتصال -->
            <div class="px-2 py-0.5 rounded-md bg-amber-500/10 text-amber-600 text-[9px] font-bold flex items-center gap-1 border border-amber-500/20">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-ping"></span>
                <span>أوفلاين</span>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Empty States Showcase -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-24 text-center">

            <!-- 📡 1. كارت انقطاع الإنترنت الرئيسي (Offline Mode) -->
            <div class="bg-clinic-card rounded-3xl p-6 border border-clinic-border shadow-md space-y-4 flex flex-col items-center justify-center">
                <!-- أيقونة الأوفلاين النبضية -->
                <div class="w-16 h-16 rounded-3xl bg-amber-500/10 text-amber-600 flex items-center justify-center border border-amber-500/20">
                    <span class="material-symbols-outlined text-[34px]">wifi_off</span>
                </div>

                <div class="space-y-1">
                    <h2 class="text-sm font-black text-clinic-text">لا يوجد اتصال بالإنترنت حالياً</h2>
                    <p class="text-[11px] text-clinic-muted max-w-[260px] leading-relaxed">لا تقلق، بياناتك وتذاكر كشوفاتك وروشتاتك السابقة محفوظة ومتاحة للاستعراض دون إنترنت.</p>
                </div>

                <!-- زر إعادة المحاولة -->
                <button type="button" class="w-full py-3 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-98 text-white font-bold text-xs flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/20 transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">refresh</span>
                    <span>إعادة المحاولة والاتصال</span>
                </button>

                <!-- استعراض الروشتات المحفوظة أوفلاين -->
                <button type="button" data-nav="prescriptions" class="w-full py-2.5 px-4 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-primary-light border border-clinic-border text-clinic-primary font-bold text-[11px] flex items-center justify-center gap-1.5 transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">offline_pin</span>
                    <span>استعراض الروشتات المحفوظة محلياً</span>
                </button>
            </div>

            <!-- 📅 2. كارت حالة لا توجد مواعيد (Empty Appointments) -->
            <div class="bg-clinic-card rounded-3xl p-5 border border-dashed border-clinic-border shadow-2xs space-y-3 flex flex-col items-center justify-center">
                <div class="w-12 h-12 rounded-2xl bg-blue-500/10 text-clinic-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[26px]">event_available</span>
                </div>

                <div class="space-y-0.5">
                    <h3 class="text-xs font-black text-clinic-text">لا توجد لديك مواعيد قادمة</h3>
                    <p class="text-[10px] text-clinic-muted">احجز كشفك الآن مع الطبيب بسهولة وفي دقائق</p>
                </div>

                <button type="button" data-nav="booking" class="px-4 py-2 rounded-xl bg-clinic-primary text-white text-[11px] font-bold shadow-xs hover:bg-clinic-primary-hover transition-all cursor-pointer">
                    احجز موعد جديد الآن
                </button>
            </div>

            <!-- 🔔 3. كارت حالة لا توجد إشعارات (Empty Notifications) -->
            <div class="bg-clinic-card rounded-3xl p-5 border border-dashed border-clinic-border shadow-2xs space-y-3 flex flex-col items-center justify-center">
                <div class="w-12 h-12 rounded-2xl bg-purple-500/10 text-purple-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[26px]">notifications_paused</span>
                </div>

                <div class="space-y-0.5">
                    <h3 class="text-xs font-black text-clinic-text">صندوق الإشعارات فارغ</h3>
                    <p class="text-[10px] text-clinic-muted">ستصلك هنا تنبيهات المواعيد وجرعات الأدوية</p>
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
                <span class="material-symbols-outlined text-[20px]">calendar_month</span>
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
