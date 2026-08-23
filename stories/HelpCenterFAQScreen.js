/**
 * ❓ HelpCenterFAQScreen Component for Storybook
 * شاشة مركز المساعدة والدعم والأسئلة الشائعة (Screen 24)
 */
export const createHelpCenterFAQScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">مركز المساعدة والدعم</h1>
                    <p class="text-[10px] text-clinic-muted">خدمة المرضى على مدار الساعة</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">help</span>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-right">
            
            <!-- أزرار التواصل المباشر السريعة -->
            <div class="grid grid-cols-2 gap-2.5">
                <a href="https://wa.me/201000000000" class="bg-emerald-500 hover:bg-emerald-600 text-white p-3 rounded-2xl flex items-center justify-center gap-2 shadow-xs transition-colors">
                    <span class="material-symbols-outlined text-[20px]">chat</span>
                    <span class="text-xs font-bold">واتساب العيادة</span>
                </a>

                <a href="tel:01000000000" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white p-3 rounded-2xl flex items-center justify-center gap-2 shadow-xs transition-colors">
                    <span class="material-symbols-outlined text-[20px]">call</span>
                    <span class="text-xs font-bold">اتصال هاتفي</span>
                </a>
            </div>

            <!-- الأسئلة الشائعة (FAQ Accordion) -->
            <div class="space-y-2">
                <h3 class="text-xs font-bold text-clinic-text px-1">الأسئلة الشائعة الأكثر تكراراً</h3>

                <!-- سؤال 1 -->
                <div class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="material-symbols-outlined text-[18px] text-clinic-primary">expand_less</span>
                        <h4 class="text-xs font-bold text-clinic-text">كيف يمكنني إلغاء أو إعادة جدولة الموعد؟</h4>
                    </div>
                    <p class="text-[11px] text-clinic-muted leading-relaxed pt-1 border-t border-clinic-border/60">
                        يمكنك بسهولة إعادة الجدولة أو الإلغاء قبل الموعد بـ 4 ساعات مجاناً عبر الدخول إلى تبويب "مواعيدي" واختيار الموعد والضغط على زر إعادة الجدولة.
                    </p>
                </div>

                <!-- سؤال 2 -->
                <div class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">expand_more</span>
                        <h4 class="text-xs font-bold text-clinic-text">هل تقبل العيادة بطاقات التأمين الصحي؟</h4>
                    </div>
                </div>

                <!-- سؤال 3 -->
                <div class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">expand_more</span>
                        <h4 class="text-xs font-bold text-clinic-text">ما هي التحضيرات المطلوبة قبل فحص الإيكو؟</h4>
                    </div>
                </div>

                <!-- سؤال 4 -->
                <div class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">expand_more</span>
                        <h4 class="text-xs font-bold text-clinic-text">كيف أستلم تقرير رسم القلب والروشتة؟</h4>
                    </div>
                </div>
            </div>

            <!-- بطاقة الملاحظات والشكاوى -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-2.5">
                <h4 class="text-xs font-bold text-clinic-text">هل لديك شكوى أو اقتراح لفريق الإدارة؟</h4>
                <p class="text-[10px] text-clinic-muted">نسعى دائماً لتقديم أفضل تجربة علاجية تليق بمرضانا.</p>
                <button type="button" data-nav="feedback" class="w-full py-2 bg-clinic-bg-subtle hover:bg-clinic-card border border-clinic-border text-clinic-primary text-xs font-bold rounded-xl transition-colors cursor-pointer">
                    إرسال رسالة للإدارة الطبية
                </button>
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
