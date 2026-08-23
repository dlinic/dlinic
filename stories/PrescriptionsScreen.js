/**
 * 💊 PrescriptionsScreen Component for Storybook
 * شاشة روشتاتي والأدوية والجرعات والتذكير الذكي (Screen 9)
 */
export const createPrescriptionsScreen = ({
    doctorName = 'د. أحمد خليل',
    doctorSpecialty = 'استشاري أمراض القلب والأوعية الدموية',
    prescriptionDate = 'الخميس 15 أكتوبر 2026',
    activeCount = 3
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
                    <h1 class="text-sm font-extrabold text-clinic-text">الروشتات والأدوية</h1>
                    <p class="text-[10px] text-clinic-muted">جدول العلاج والجرعات اليومية</p>
                </div>
            </div>

            <button type="button" data-nav="refill" class="bg-clinic-primary text-white text-xs font-bold px-3 py-1.5 rounded-xl flex items-center gap-1 shadow-xs hover:bg-clinic-primary-hover transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">autorenew</span>
                <span>تجديد الروشتة</span>
            </button>
        </header>

        <!-- 🔹 3. Scrollable Screen Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24">
            
            <!-- بطاقة بيانات الروشتة والطبيب -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-3">
                <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
                    <div class="flex items-center gap-3">
                        <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80" 
                             alt="Doctor" 
                             class="w-12 h-12 rounded-xl object-cover border border-clinic-primary/20" />
                        <div class="text-right">
                            <div class="flex items-center gap-1">
                                <h3 class="text-xs font-bold text-clinic-text">${doctorName}</h3>
                                <span class="material-symbols-outlined text-[13px] text-clinic-primary fill">verified</span>
                            </div>
                            <p class="text-[11px] text-clinic-muted">${doctorSpecialty}</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-clinic-success-light text-clinic-success border border-clinic-success/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-success animate-pulse"></span>
                        روشتة سارية
                    </span>
                </div>

                <div class="flex items-center justify-between text-xs text-clinic-muted px-1">
                    <span class="flex items-center gap-1">
                        <span class="material-symbols-outlined text-[15px] text-clinic-primary">event_available</span>
                        ${prescriptionDate}
                    </span>
                    <button type="button" class="text-clinic-primary font-bold hover:underline flex items-center gap-1">
                        <span class="material-symbols-outlined text-[15px]">download</span>
                        تحميل PDF
                    </button>
                </div>
            </div>

            <!-- دواء 1: كونكور -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-3 transition-all hover:shadow-md">
                <div class="flex justify-between items-start">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                            <span class="material-symbols-outlined text-[20px]">pill</span>
                        </div>
                        <div class="text-right">
                            <h4 class="text-xs font-bold text-clinic-text">Concor 5mg (كونكور)</h4>
                            <p class="text-[11px] text-clinic-muted">لتنظيم ضربات القلب وضبط ضغط الدم</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20">
                        قرص صباحاً
                    </span>
                </div>

                <div class="bg-clinic-bg-subtle p-2.5 rounded-xl space-y-1.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-clinic-muted flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">alarm</span>
                            الساعة 09:00 ص (بعد الإفطار)
                        </span>
                        <span class="font-bold text-clinic-primary">متبقي 12 يوم</span>
                    </div>
                    <div class="w-full bg-clinic-card h-2 rounded-full overflow-hidden border border-clinic-border/60">
                        <div class="bg-clinic-primary h-full rounded-full" style="width: 60%"></div>
                    </div>
                </div>
            </div>

            <!-- دواء 2: بلافيكس -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-3 transition-all hover:shadow-md">
                <div class="flex justify-between items-start">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-clinic-accent-soft text-clinic-accent flex items-center justify-center border border-clinic-accent/20">
                            <span class="material-symbols-outlined text-[20px]">medication</span>
                        </div>
                        <div class="text-right">
                            <h4 class="text-xs font-bold text-clinic-text">Plavix 75mg (بلافيكس)</h4>
                            <p class="text-[11px] text-clinic-muted">لحماية وتسييل الشرايين التاجية</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-accent-soft text-clinic-accent border border-clinic-accent/20">
                        قرص مساءً
                    </span>
                </div>

                <div class="bg-clinic-bg-subtle p-2.5 rounded-xl space-y-1.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-clinic-muted flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-clinic-accent">alarm</span>
                            الساعة 09:00 م (بعد العشاء)
                        </span>
                        <span class="font-bold text-clinic-accent">متبقي 20 يوم</span>
                    </div>
                    <div class="w-full bg-clinic-card h-2 rounded-full overflow-hidden border border-clinic-border/60">
                        <div class="bg-clinic-accent h-full rounded-full" style="width: 35%"></div>
                    </div>
                </div>
            </div>

            <!-- طلب صرف وتوصيل الأدوية -->
            <button type="button" data-nav="refill" class="w-full py-3 px-4 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-98 text-white rounded-2xl font-bold text-xs flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/20 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">local_shipping</span>
                <span>طلب صرف وتوصيل الأدوية للصيدلية</span>
            </button>

            <!-- ملاحظة الطبيب -->
            <div class="bg-clinic-warning-light border border-clinic-warning/20 rounded-2xl p-3.5 flex items-start gap-2.5">
                <span class="material-symbols-outlined text-[18px] text-clinic-warning shrink-0 mt-0.5">info</span>
                <p class="text-[11px] text-clinic-text leading-relaxed">
                    يرجى الالتزام بمواعيد الجرعات بدقة، وقياس ضغط الدم يومياً في الصباح قبل تناول قرص الكونكور.
                </p>
            </div>

        </div>

        <!-- 🔹 4. Bottom Navigation Bar (Standard 5 Items) -->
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
