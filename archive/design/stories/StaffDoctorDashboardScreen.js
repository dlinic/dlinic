/**
 * 🩺 StaffDoctorDashboardScreen Component for Storybook
 * شاشة لوحة تحكم الطبيب داخل تطبيق العيادة الموحد (SRS Section 2.0 & 2.4 & 2.8)
 */
export const createStaffDoctorDashboardScreen = ({
    doctorName = 'د. أحمد خليل',
    activeBranch = 'فرع المعادي (الرئيسي)',
    todayPatientsCount = 18,
    waitingCount = 4,
    completedCount = 12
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

        <!-- 🔹 2. Header Bar (Doctor Profile & Role Badge) -->
        <header class="bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-2.5">
                <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=100&auto=format&fit=crop&q=80" alt="${doctorName}" class="w-9 h-9 rounded-xl object-cover border border-clinic-primary/30" />
                <div>
                    <div class="flex items-center gap-1">
                        <h1 class="text-xs font-black text-clinic-text">${doctorName}</h1>
                        <span class="text-[9px] font-bold px-1.5 py-0.2 rounded-md bg-clinic-primary-soft text-clinic-primary">الطبيب (Owner)</span>
                    </div>
                    <p class="text-[10px] text-clinic-muted">${activeBranch}</p>
                </div>
            </div>

            <div class="flex items-center gap-1">
                <button type="button" class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-text flex items-center justify-center hover:bg-clinic-primary/10">
                    <span class="material-symbols-outlined text-[18px]">notifications</span>
                </button>
                <button type="button" data-nav="auth_welcome" class="w-8 h-8 rounded-full bg-rose-500/10 text-rose-600 flex items-center justify-center hover:bg-rose-500/20" title="تسجيل الخروج">
                    <span class="material-symbols-outlined text-[18px]">logout</span>
                </button>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Doctor Dashboard Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-20 text-right">
            
            <!-- Quick Summary Statistics Cards (SRS 2.4 & 2.8) -->
            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="bg-clinic-card p-3 rounded-2xl border border-clinic-border shadow-2xs">
                    <span class="text-base font-black text-clinic-primary font-mono block">${todayPatientsCount}</span>
                    <span class="text-[10px] text-clinic-muted font-bold">إجمالي اليوم</span>
                </div>
                <div class="bg-clinic-card p-3 rounded-2xl border border-clinic-border shadow-2xs">
                    <span class="text-base font-black text-amber-500 font-mono block">${waitingCount}</span>
                    <span class="text-[10px] text-clinic-muted font-bold">بالانتظار</span>
                </div>
                <div class="bg-clinic-card p-3 rounded-2xl border border-clinic-border shadow-2xs">
                    <span class="text-base font-black text-emerald-500 font-mono block">${completedCount}</span>
                    <span class="text-[10px] text-clinic-muted font-bold">تم الكشف</span>
                </div>
            </div>

            <!-- Current Active Examination Card -->
            <div class="bg-gradient-to-br from-clinic-primary/10 via-clinic-card to-clinic-card rounded-2xl p-4 border-2 border-clinic-primary/40 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600 border border-emerald-500/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        المريض الحالي بغرفة الكشف
                    </span>
                    <span class="text-[11px] font-mono font-bold text-clinic-muted">#Queue-05</span>
                </div>

                <div class="flex items-center justify-between">
                    <div class="text-right">
                        <h3 class="text-sm font-black text-clinic-text">محمد عبد الله محمود</h3>
                        <p class="text-[10px] text-clinic-muted mt-0.5">كشف استشاري قلب • ملف #8472 • 45 سنة</p>
                    </div>
                    <div class="text-left font-mono">
                        <span class="text-xs font-bold text-clinic-primary bg-clinic-primary-soft px-2 py-1 rounded-xl">BP: 120/80</span>
                    </div>
                </div>

                <!-- Action Buttons for Current Patient -->
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <button type="button" data-nav="doctor_rx" class="py-2.5 px-3 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-xs transition-colors">
                        <span class="material-symbols-outlined text-[16px]">edit_note</span>
                        <span>تحرير الروشتة والتشخيص</span>
                    </button>
                    <button type="button" data-nav="reports" class="py-2.5 px-3 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-text text-xs font-bold flex items-center justify-center gap-1.5 transition-colors">
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary">ecg_heart</span>
                        <span>فحص رسم القلب والتحاليل</span>
                    </button>
                </div>
            </div>

            <!-- Doctor Quick Management Tools (SRS 2.4 - 2.9) -->
            <div class="space-y-2">
                <h3 class="text-xs font-extrabold text-clinic-text px-1">أدوات الإدارة السريعة للطبيب</h3>
                
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" data-nav="video" class="bg-clinic-card p-3 rounded-2xl border border-clinic-border hover:border-clinic-primary/40 flex items-center gap-2.5 text-right shadow-2xs">
                        <div class="w-8 h-8 rounded-xl bg-sky-500/10 text-sky-600 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[18px]">video_camera_front</span>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-clinic-text">استشارات الفيديو</h4>
                            <span class="text-[9px] text-clinic-muted">2 موعد عن بُعد</span>
                        </div>
                    </button>

                    <button type="button" data-nav="chat" class="bg-clinic-card p-3 rounded-2xl border border-clinic-border hover:border-clinic-primary/40 flex items-center gap-2.5 text-right shadow-2xs">
                        <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[18px]">chat</span>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-clinic-text">شات المرضى</h4>
                            <span class="text-[9px] text-clinic-muted">3 رسائل جديدة</span>
                        </div>
                    </button>
                </div>
            </div>

            <!-- Today's Queue List (قائمة الانتظار اليومية) -->
            <div class="space-y-2">
                <div class="flex items-center justify-between px-1">
                    <h3 class="text-xs font-extrabold text-clinic-text">طابور المواعيد القادمة اليوم</h3>
                    <span class="text-[10px] text-clinic-muted font-bold">فرع المعادي</span>
                </div>

                <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/60 shadow-2xs overflow-hidden">
                    <!-- مريض 1 في الطابور -->
                    <div class="p-3 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7 h-7 rounded-lg bg-amber-500/10 text-amber-600 font-mono text-xs font-black flex items-center justify-center">06</span>
                            <div class="text-right">
                                <h4 class="text-xs font-bold text-clinic-text">محمود عثمان السيد</h4>
                                <p class="text-[10px] text-clinic-muted">إعادة كشف ومتابعة ضغط • 05:00 م</p>
                            </div>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-600">جاهز للدخول</span>
                    </div>

                    <!-- مريض 2 في الطابور -->
                    <div class="p-3 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7 h-7 rounded-lg bg-clinic-bg-subtle text-clinic-muted font-mono text-xs font-black flex items-center justify-center">07</span>
                            <div class="text-right">
                                <h4 class="text-xs font-bold text-clinic-text">فاطمة حسن إبراهيم</h4>
                                <p class="text-[10px] text-clinic-muted">فحص إيكو وموجات صوتية • 05:30 م</p>
                            </div>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-bg-subtle text-clinic-muted">بالاستقبال</span>
                    </div>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Doctor Bottom Navigation Bar -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <div class="flex flex-col items-center text-clinic-primary font-bold">
                <span class="material-symbols-outlined text-[20px] fill">dashboard</span>
                <span class="text-[9px]">العيادة</span>
            </div>
            <div data-nav="appointments" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">calendar_today</span>
                <span class="text-[9px]">المواعيد</span>
            </div>
            <div data-nav="chat" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">chat</span>
                <span class="text-[9px]">المحادثات</span>
            </div>
            <div data-nav="profile" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">manage_accounts</span>
                <span class="text-[9px]">الإدارة</span>
            </div>
        </div>

    </div>
    `;
};
