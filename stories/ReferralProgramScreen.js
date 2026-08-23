/**
 * 🎁 ReferralProgramScreen Component for Storybook
 * شاشة برنامج دعوة الأصدقاء ونقاط المكافآت (Screen 29)
 */
export const createReferralProgramScreen = ({
    referralCode = 'HEART-MOHAMED',
    points = 350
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
                    <h1 class="text-sm font-extrabold text-clinic-text">برنامج الإحالة والمكافآت</h1>
                    <p class="text-[10px] text-clinic-muted">شارك الرعاية واكسب نقاط خصم</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-amber-500/10 text-amber-500 flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">redeem</span>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-right">
            
            <!-- كارت رصيد النقاط المميز -->
            <div class="bg-gradient-to-tr from-slate-900 via-blue-950 to-clinic-primary rounded-3xl p-5 text-white shadow-md space-y-3">
                <div class="flex justify-between items-center">
                    <span class="text-xs font-bold text-blue-200">رصيدك الحالي</span>
                    <span class="material-symbols-outlined text-[22px] text-amber-400">stars</span>
                </div>

                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-black font-mono tracking-tight">${points}</span>
                    <span class="text-xs text-blue-200 font-bold">نقطة مكافأة</span>
                </div>

                <p class="text-[10px] text-blue-200 leading-relaxed border-t border-white/15 pt-2">
                    تمنحك 350 نقطة خصماً بقيمة 150 ج.م على كشفك القادم أو فحص الإيكو.
                </p>
            </div>

            <!-- كود الإحالة والمشاركة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-3">
                <h4 class="text-xs font-bold text-clinic-text">كود الإحالة الخاص بك</h4>
                
                <div class="bg-clinic-bg-subtle p-3 rounded-xl border border-clinic-border/60 flex items-center justify-between">
                    <button type="button" class="text-xs font-bold text-clinic-primary hover:underline flex items-center gap-1">
                        <span class="material-symbols-outlined text-[15px]">content_copy</span>
                        نسخ الكود
                    </button>
                    <span class="font-mono text-xs font-black text-clinic-text tracking-wider" dir="ltr">${referralCode}</span>
                </div>

                <button type="button" class="w-full py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold rounded-xl flex items-center justify-center gap-1.5 shadow-xs transition-colors">
                    <span class="material-symbols-outlined text-[16px]">share</span>
                    مشاركة الرابط عبر واتساب
                </button>
            </div>

            <!-- المكافآت المتاحة للاستبدال -->
            <div class="space-y-2">
                <h3 class="text-xs font-bold text-clinic-text px-1">المكافآت المتاحة للاستبدال</h3>

                <div class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-sm flex items-center justify-between">
                    <button type="button" class="px-3 py-1.5 bg-clinic-primary text-white text-xs font-bold rounded-xl shadow-xs hover:bg-clinic-primary-hover cursor-pointer">
                        استبدال
                    </button>
                    <div class="text-right">
                        <h4 class="text-xs font-bold text-clinic-text">خصم 20% على فحص الإيكو</h4>
                        <span class="text-[10px] text-clinic-muted">يتطلب 300 نقطة</span>
                    </div>
                </div>

                <div class="bg-clinic-card rounded-2xl border border-clinic-border p-3.5 shadow-sm flex items-center justify-between">
                    <button type="button" class="px-3 py-1.5 bg-clinic-bg-subtle border border-clinic-border text-clinic-muted text-xs font-bold rounded-xl" disabled>
                        غير متاح
                    </button>
                    <div class="text-right">
                        <h4 class="text-xs font-bold text-clinic-text">كشف استشاري مجاني للوالدين</h4>
                        <span class="text-[10px] text-clinic-muted">يتطلب 500 نقطة (متبقي 150 نقطة)</span>
                    </div>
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
