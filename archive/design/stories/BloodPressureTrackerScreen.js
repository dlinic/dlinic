/**
 * 💓 BloodPressureTrackerScreen Component for Storybook
 * شاشة متابعة وسجل قياسات ضغط الدم والنبض (Screen 15)
 */
export const createBloodPressureTrackerScreen = ({
    latestBP = '120/80',
    latestHR = '74 bpm',
    status = 'طبيعي ومثالي'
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
                    <h1 class="text-sm font-extrabold text-clinic-text">متابعة ضغط الدم</h1>
                    <p class="text-[10px] text-clinic-muted">سجل القياسات الحيوية والنبض</p>
                </div>
            </div>

            <button type="button" class="bg-clinic-primary text-white text-xs font-bold px-3 py-1.5 rounded-xl flex items-center gap-1 shadow-xs hover:bg-clinic-primary-hover transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">add</span>
                <span>تسجيل قياس</span>
            </button>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-right">
            
            <!-- بطاقة القياس الأخير الكبيرة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-3">
                <div class="flex items-center justify-between pb-2.5 border-b border-clinic-border/60">
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-clinic-success-light text-clinic-success border border-clinic-success/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-success"></span>
                        ${status}
                    </span>
                    <span class="text-xs font-bold text-clinic-muted">آخر قياس: اليوم 08:30 ص</span>
                </div>

                <div class="grid grid-cols-2 gap-3 text-center">
                    <div class="bg-clinic-bg-subtle p-3 rounded-xl border border-clinic-border/40">
                        <div class="flex items-center justify-center gap-1 text-clinic-primary mb-1">
                            <span class="material-symbols-outlined text-[18px]">blood_pressure</span>
                            <span class="text-[10px] font-bold text-clinic-muted">ضغط الدم</span>
                        </div>
                        <span class="text-xl font-black text-clinic-text font-mono block">${latestBP}</span>
                        <span class="text-[9px] text-clinic-muted">mmHg</span>
                    </div>

                    <div class="bg-clinic-bg-subtle p-3 rounded-xl border border-clinic-border/40">
                        <div class="flex items-center justify-center gap-1 text-rose-500 mb-1">
                            <span class="material-symbols-outlined text-[18px]">favorite</span>
                            <span class="text-[10px] font-bold text-clinic-muted">النبض</span>
                        </div>
                        <span class="text-xl font-black text-clinic-text font-mono block">${latestHR}</span>
                        <span class="text-[9px] text-clinic-muted">نبضة / دقيقة</span>
                    </div>
                </div>
            </div>

            <!-- مخطط بياني للقياسات الأسبوعية -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] text-clinic-primary font-bold bg-clinic-primary-soft px-2 py-0.5 rounded-lg">آخر 7 أيام</span>
                    <h3 class="text-xs font-bold text-clinic-text">متوسط القراءات الأسبوعي</h3>
                </div>

                <!-- رسم بياني مبسط -->
                <div class="h-28 flex items-end justify-between gap-2 pt-4 px-2 border-b border-clinic-border/60">
                    <div class="flex-1 flex flex-col items-center gap-1">
                        <div class="w-full bg-clinic-primary/20 hover:bg-clinic-primary rounded-t-md transition-all" style="height: 70%"></div>
                        <span class="text-[9px] text-clinic-muted">السبت</span>
                    </div>
                    <div class="flex-1 flex flex-col items-center gap-1">
                        <div class="w-full bg-clinic-primary/20 hover:bg-clinic-primary rounded-t-md transition-all" style="height: 75%"></div>
                        <span class="text-[9px] text-clinic-muted">الأحد</span>
                    </div>
                    <div class="flex-1 flex flex-col items-center gap-1">
                        <div class="w-full bg-clinic-primary/20 hover:bg-clinic-primary rounded-t-md transition-all" style="height: 65%"></div>
                        <span class="text-[9px] text-clinic-muted">الإثنين</span>
                    </div>
                    <div class="flex-1 flex flex-col items-center gap-1">
                        <div class="w-full bg-clinic-primary/20 hover:bg-clinic-primary rounded-t-md transition-all" style="height: 80%"></div>
                        <span class="text-[9px] text-clinic-muted">الثلاثاء</span>
                    </div>
                    <div class="flex-1 flex flex-col items-center gap-1">
                        <div class="w-full bg-clinic-primary/20 hover:bg-clinic-primary rounded-t-md transition-all" style="height: 72%"></div>
                        <span class="text-[9px] text-clinic-muted">الأربعاء</span>
                    </div>
                    <div class="flex-1 flex flex-col items-center gap-1">
                        <div class="w-full bg-clinic-primary rounded-t-md shadow-xs" style="height: 68%"></div>
                        <span class="text-[9px] font-bold text-clinic-primary">الخميس</span>
                    </div>
                </div>
            </div>

            <!-- سجل القراءات السابقة -->
            <div class="space-y-2">
                <h3 class="text-xs font-bold text-clinic-text px-1">سجل القراءات السابقة</h3>

                <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/60 shadow-sm">
                    <div class="p-3 flex items-center justify-between">
                        <div class="text-left">
                            <span class="text-xs font-black text-clinic-text font-mono block">118/78</span>
                            <span class="text-[9px] text-clinic-muted font-mono">72 bpm</span>
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-bold text-clinic-text block">الأربعاء 18 أكتوبر (مساءً)</span>
                            <span class="text-[10px] text-clinic-success font-bold">طبيعي ومثالي</span>
                        </div>
                    </div>

                    <div class="p-3 flex items-center justify-between">
                        <div class="text-left">
                            <span class="text-xs font-black text-clinic-text font-mono block">125/82</span>
                            <span class="text-[9px] text-clinic-muted font-mono">76 bpm</span>
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-bold text-clinic-text block">الثلاثاء 17 أكتوبر (صباحاً)</span>
                            <span class="text-[10px] text-clinic-success font-bold">طبيعي</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Bottom Navigation Bar (Active on Profile/Health) -->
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
