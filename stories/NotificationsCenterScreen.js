/**
 * 🔔 NotificationsCenterScreen Component for Storybook
 * شاشة مركز التنبيهات والإشعارات والتذكيرات الطبية (Screen 11)
 */
export const createNotificationsCenterScreen = ({
    unreadCount = 2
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
                    <h1 class="text-sm font-extrabold text-clinic-text">التنبيهات</h1>
                    <p class="text-[10px] text-clinic-muted">${unreadCount} تنبيهات غير مقروءة</p>
                </div>
            </div>

            <button type="button" class="text-xs font-bold text-clinic-primary bg-clinic-primary/10 hover:bg-clinic-primary hover:text-white px-3 py-1.5 rounded-xl transition-colors cursor-pointer">
                قراءة الكل
            </button>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3 pb-24">
            
            <!-- تنبيه 1: موعد كشف قادم -->
            <div class="bg-clinic-card rounded-2xl border-2 border-clinic-primary/30 p-4 shadow-sm space-y-2.5 transition-all hover:shadow-md">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                        <span class="material-symbols-outlined text-[20px]">alarm</span>
                    </div>
                    <div class="flex-1 min-w-0 text-right">
                        <div class="flex items-center justify-between gap-1 mb-0.5">
                            <h4 class="text-xs font-bold text-clinic-text">تذكير بموعد الكشف القادم</h4>
                            <span class="w-2 h-2 rounded-full bg-clinic-primary shrink-0"></span>
                        </div>
                        <p class="text-[11px] text-clinic-muted leading-relaxed">
                            موعدك مع <strong>د. أحمد خليل</strong> بعد يومين (الثلاثاء 20 أكتوبر، 10:30 ص) في فرع التجمع الخامس.
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1 border-t border-clinic-border/60 text-xs">
                    <span class="text-[10px] text-clinic-muted font-mono">منذ ساعتين</span>
                    <button type="button" data-nav="appointments" class="text-clinic-primary font-bold hover:underline flex items-center gap-1 cursor-pointer">
                        عرض تفاصيل الموعد
                        <span class="material-symbols-outlined text-[14px]">arrow_back</span>
                    </button>
                </div>
            </div>

            <!-- تنبيه 2: تذكير بجرعة العلاج -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-2.5 transition-all hover:shadow-md">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/20 shrink-0">
                        <span class="material-symbols-outlined text-[20px]">medication</span>
                    </div>
                    <div class="flex-1 min-w-0 text-right">
                        <div class="flex items-center justify-between gap-1 mb-0.5">
                            <h4 class="text-xs font-bold text-clinic-text">تذكير بتناول جرعة العلاج</h4>
                            <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                        </div>
                        <p class="text-[11px] text-clinic-muted leading-relaxed">
                            حان الآن موعد تناول دواء <strong>Concor 5mg</strong> بعد وجبة الغداء وفق توصيات الطبيب.
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1 border-t border-clinic-border/60 text-xs">
                    <span class="text-[10px] text-clinic-muted font-mono">منذ 5 ساعات</span>
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-success-light text-clinic-success border border-clinic-success/20">
                        جرعة يومية
                    </span>
                </div>
            </div>

            <!-- تنبيه 3: تحديث مواعيد الفرع -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-2 transition-all">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-clinic-accent-soft text-clinic-accent flex items-center justify-center border border-clinic-accent/20 shrink-0">
                        <span class="material-symbols-outlined text-[20px]">campaign</span>
                    </div>
                    <div class="flex-1 min-w-0 text-right">
                        <div class="flex items-center justify-between gap-1 mb-0.5">
                            <h4 class="text-xs font-bold text-clinic-text">تحديث مواعيد فرع المعادي</h4>
                            <span class="text-[10px] text-clinic-muted font-mono">أمس</span>
                        </div>
                        <p class="text-[11px] text-clinic-muted leading-relaxed">
                            تمت إضافة فترات حجز مسائية جديدة يوم الجمعة في فرع المعادي لتسهيل الحجز للمرضى.
                        </p>
                    </div>
                </div>
            </div>

            <!-- تنبيه 4: نصيحة طبية يومية -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-2 transition-all">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-clinic-bg-subtle text-clinic-text flex items-center justify-center border border-clinic-border shrink-0">
                        <span class="material-symbols-outlined text-[20px]">lightbulb</span>
                    </div>
                    <div class="flex-1 min-w-0 text-right">
                        <div class="flex items-center justify-between gap-1 mb-0.5">
                            <h4 class="text-xs font-bold text-clinic-text">نصيحة طبية يومية من د. أحمد</h4>
                            <span class="text-[10px] text-clinic-muted font-mono">منذ يومين</span>
                        </div>
                        <p class="text-[11px] text-clinic-muted leading-relaxed">
                            "المشي اليومي لمدة 20 دقيقة يحسن كفاءة عضلة القلب ويقلل من مقاومة الأوعية الدموية."
                        </p>
                    </div>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Bottom Navigation Bar (Active on Notifications) -->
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
            <button type="button" data-nav="notifications" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px] fill">notifications</span>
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
