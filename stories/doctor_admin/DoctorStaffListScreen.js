/**
 * 👥 DoctorStaffListScreen Component for Storybook
 * شاشة إدارة طاقم العيادة والموظفين (Staff Management Hub)
 */
export const createDoctorStaffListScreen = () => {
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

        <!-- 🔹 2. Top Header Bar -->
        <header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <button type="button" data-nav="admin_dashboard" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">طاقم العيادة والموظفين</h1>
                    <p class="text-[10px] text-clinic-muted">إدارة الصلاحيات والأدوار والفروع</p>
                </div>
            </div>

            <!-- زر إضافة موظف جديد -->
            <button type="button" data-nav="admin_add_staff" class="px-3 py-1.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold flex items-center gap-1 shadow-xs transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">person_add</span>
                <span>إضافة</span>
            </button>
        </header>

        <!-- 🔹 3. Search & Filter Bar -->
        <div class="p-4 pb-1 space-y-2.5 flex-shrink-0 bg-clinic-bg text-right">
            <!-- حقل البحث -->
            <div class="relative">
                <input type="text" placeholder="ابحث باسم الموظف أو رقم الهاتف..." class="w-full bg-clinic-card border border-clinic-border rounded-xl py-2.5 pr-10 pl-4 text-xs text-clinic-text placeholder:text-clinic-muted focus:outline-none focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary transition-all">
                <span class="material-symbols-outlined absolute right-3 top-2.5 text-[18px] text-clinic-muted">search</span>
            </div>

            <!-- فلتر الأدوار السريع -->
            <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1 text-xs font-bold">
                <button class="px-3 py-1 rounded-xl bg-clinic-primary text-white text-[11px] shrink-0">الكل (5)</button>
                <button class="px-3 py-1 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-[11px] shrink-0">سكرتارية (2)</button>
                <button class="px-3 py-1 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-[11px] shrink-0">تمريض (2)</button>
                <button class="px-3 py-1 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-[11px] shrink-0">محاسب (1)</button>
            </div>
        </div>

        <!-- 🔹 4. Scrollable Staff List Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3 pb-24 text-right">
            
            <!-- 👤 موظف 1: نورهان علي (سكرتيرة استقبال رئيسية) -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-11 h-11 rounded-2xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center border border-indigo-500/20 font-bold shrink-0">
                            <span class="material-symbols-outlined text-[24px]">support_agent</span>
                        </div>
                        <div class="text-right min-w-0">
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs font-black text-clinic-text truncate">نورهان علي حسن</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-emerald-500/10 text-emerald-600 text-[8px] font-bold">نشط</span>
                            </div>
                            <p class="text-[10px] text-indigo-600 font-bold truncate mt-0.5">سكرتيرة استقبال وحجوزات</p>
                            <span class="text-[9px] text-clinic-muted font-mono" dir="ltr">01098765432</span>
                        </div>
                    </div>

                    <!-- سويتش التفعيل السريع -->
                    <div class="flex items-center gap-1">
                        <button type="button" data-nav="admin_add_staff" class="w-7 h-7 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-primary-light text-clinic-muted hover:text-clinic-primary flex items-center justify-center border border-clinic-border transition-colors cursor-pointer" title="تعديل">
                            <span class="material-symbols-outlined text-[15px]">edit</span>
                        </button>
                    </div>
                </div>

                <!-- الفروع والصلاحيات -->
                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-[10px]">
                    <div class="flex items-center gap-1 text-clinic-muted">
                        <span class="material-symbols-outlined text-[13px] text-clinic-primary">domain</span>
                        <span>فرع المعادي والتجمع</span>
                    </div>
                    <div class="flex items-center gap-1 text-clinic-primary font-bold">
                        <span class="material-symbols-outlined text-[13px]">key</span>
                        <span>4 صلاحيات استقبال</span>
                    </div>
                </div>
            </div>

            <!-- 👤 موظف 2: مريم محمود (ممرضة قياسات حيوية) -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-11 h-11 rounded-2xl bg-teal-500/10 text-teal-600 flex items-center justify-center border border-teal-500/20 font-bold shrink-0">
                            <span class="material-symbols-outlined text-[24px]">vaccines</span>
                        </div>
                        <div class="text-right min-w-0">
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs font-black text-clinic-text truncate">مريم محمود الشافعي</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-emerald-500/10 text-emerald-600 text-[8px] font-bold">نشط</span>
                            </div>
                            <p class="text-[10px] text-teal-600 font-bold truncate mt-0.5">تمريض ورعاية سريرية</p>
                            <span class="text-[9px] text-clinic-muted font-mono" dir="ltr">01123456789</span>
                        </div>
                    </div>

                    <button type="button" data-nav="admin_add_staff" class="w-7 h-7 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-primary-light text-clinic-muted hover:text-clinic-primary flex items-center justify-center border border-clinic-border transition-colors cursor-pointer" title="تعديل">
                        <span class="material-symbols-outlined text-[15px]">edit</span>
                    </button>
                </div>

                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-[10px]">
                    <div class="flex items-center gap-1 text-clinic-muted">
                        <span class="material-symbols-outlined text-[13px] text-clinic-primary">domain</span>
                        <span>فرع المعادي الرئيسي</span>
                    </div>
                    <div class="flex items-center gap-1 text-teal-600 font-bold">
                        <span class="material-symbols-outlined text-[13px]">monitor_heart</span>
                        <span>تسجيل الضغط والنبض</span>
                    </div>
                </div>
            </div>

            <!-- 👤 موظف 3: أسامة خيري (محاسب العيادة والخزينة) -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-11 h-11 rounded-2xl bg-amber-500/10 text-amber-600 flex items-center justify-center border border-amber-500/20 font-bold shrink-0">
                            <span class="material-symbols-outlined text-[24px]">payments</span>
                        </div>
                        <div class="text-right min-w-0">
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs font-black text-clinic-text truncate">أسامة خيري عبد الرحمن</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-emerald-500/10 text-emerald-600 text-[8px] font-bold">نشط</span>
                            </div>
                            <p class="text-[10px] text-amber-600 font-bold truncate mt-0.5">مسؤول الحسابات والخزينة</p>
                            <span class="text-[9px] text-clinic-muted font-mono" dir="ltr">01234567890</span>
                        </div>
                    </div>

                    <button type="button" data-nav="admin_add_staff" class="w-7 h-7 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-primary-light text-clinic-muted hover:text-clinic-primary flex items-center justify-center border border-clinic-border transition-colors cursor-pointer" title="تعديل">
                        <span class="material-symbols-outlined text-[15px]">edit</span>
                    </button>
                </div>

                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-[10px]">
                    <div class="flex items-center gap-1 text-clinic-muted">
                        <span class="material-symbols-outlined text-[13px] text-clinic-primary">domain</span>
                        <span>كافة الفروع</span>
                    </div>
                    <div class="flex items-center gap-1 text-amber-600 font-bold">
                        <span class="material-symbols-outlined text-[13px]">receipt_long</span>
                        <span>تقفيل الوردية والتحصيل</span>
                    </div>
                </div>
            </div>

            <!-- 👤 موظف 4: سارة كمال (سكرتيرة مسائية - موقوفة مؤقتاً) -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-3 opacity-70 hover:opacity-100 transition-opacity">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-11 h-11 rounded-2xl bg-slate-500/10 text-slate-600 flex items-center justify-center border border-slate-500/20 font-bold shrink-0">
                            <span class="material-symbols-outlined text-[24px]">support_agent</span>
                        </div>
                        <div class="text-right min-w-0">
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs font-bold text-clinic-text truncate">سارة كمال إبراهيم</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-rose-500/10 text-rose-600 text-[8px] font-bold">موقوف</span>
                            </div>
                            <p class="text-[10px] text-clinic-muted font-bold truncate mt-0.5">سكرتيرة فرع التجمع</p>
                            <span class="text-[9px] text-clinic-muted font-mono" dir="ltr">01555555555</span>
                        </div>
                    </div>

                    <button type="button" data-nav="admin_add_staff" class="w-7 h-7 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-primary-light text-clinic-muted hover:text-clinic-primary flex items-center justify-center border border-clinic-border transition-colors cursor-pointer" title="تعديل وتفعيل">
                        <span class="material-symbols-outlined text-[15px]">settings</span>
                    </button>
                </div>

                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-[10px]">
                    <span class="text-rose-500 font-bold">تم إيقاف الجلسة والصلاحيات</span>
                    <button class="text-clinic-primary font-bold hover:underline">إعادة التفعيل</button>
                </div>
            </div>

            <!-- بطاقة دعوة موظف جديد سريعة -->
            <button type="button" data-nav="admin_add_staff" class="w-full py-3.5 px-4 rounded-2xl border-2 border-dashed border-clinic-primary/40 bg-clinic-primary/[0.02] hover:bg-clinic-primary-light text-clinic-primary font-bold text-xs flex items-center justify-center gap-2 transition-all cursor-pointer active:scale-98">
                <span class="material-symbols-outlined text-[18px]">add_circle</span>
                <span>إضافة ودعوة موظف جديد للعيادة</span>
            </button>

        </div>

        <!-- 🔹 5. Bottom Navigation Bar for Doctor Admin -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="admin_dashboard" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">dashboard</span>
                <span class="text-[9px]">الرئيسية</span>
            </button>
            <button type="button" data-nav="admin_staff_list" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px] fill">badge</span>
                <span class="text-[9px]">الموظفين</span>
            </button>
            <button type="button" data-nav="admin_features" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">toggle_on</span>
                <span class="text-[9px]">الميزات</span>
            </button>
            <button type="button" data-nav="admin_branding" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">palette</span>
                <span class="text-[9px]">الهوية</span>
            </button>
            <button type="button" data-nav="admin_finance" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">account_balance_wallet</span>
                <span class="text-[9px]">الماليات</span>
            </button>
        </div>

    </div>
    `;
};
