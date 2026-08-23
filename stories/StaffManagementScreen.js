/**
 * 👥 StaffManagementScreen Component for Storybook
 * شاشة إدارة طاقم العيادة والأدوار والصلاحيات للطبيب (SRS Section 2.1)
 */
export const createStaffManagementScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">إدارة طاقم العيادة والصلاحيات</h1>
                    <p class="text-[10px] text-clinic-muted">الأدوار والفروع المصرح بها (SRS 2.1)</p>
                </div>
            </div>

            <button type="button" class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center hover:bg-clinic-primary/20" title="إضافة موظف">
                <span class="material-symbols-outlined text-[18px]">person_add</span>
            </button>
        </header>

        <!-- 🔹 3. Staff List Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <div class="flex items-center justify-between px-1">
                <h2 class="text-xs font-extrabold text-clinic-text">أعضاء الفريق المصرح لهم (3)</h2>
                <span class="text-[10px] text-clinic-primary font-bold bg-clinic-primary-soft px-2 py-0.5 rounded-full">+ إضافة عضو جديد</span>
            </div>

            <!-- قائمة الموظفين -->
            <div class="space-y-3">
                
                <!-- موظف 1: الطبيب المالك (Owner) -->
                <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=100&auto=format&fit=crop&q=80" alt="د. أحمد خليل" class="w-10 h-10 rounded-xl object-cover border border-clinic-primary/20" />
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <h3 class="text-xs font-bold text-clinic-text">د. أحمد خليل</h3>
                                    <span class="text-[9px] font-bold px-1.5 py-0.2 rounded-md bg-clinic-primary text-white">طبيب (Owner)</span>
                                </div>
                                <p class="text-[10px] text-clinic-muted mt-0.5">01001234567 • كامل الصلاحيات</p>
                            </div>
                        </div>
                        <span class="text-[10px] font-bold text-emerald-600 bg-emerald-500/10 px-2 py-0.5 rounded-full">نشط دائم</span>
                    </div>
                    <div class="text-[10px] text-clinic-muted bg-clinic-bg-subtle p-2 rounded-xl">
                        الفروع المصرح بها: <b class="text-clinic-text">جميع الفروع (المعادي، التجمع)</b>
                    </div>
                </div>

                <!-- موظف 2: السكرتيرة (Secretary) -->
                <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <div class="w-10 h-10 rounded-xl bg-purple-500/10 text-purple-600 flex items-center justify-center font-bold">
                                <span class="material-symbols-outlined text-[20px]">support_agent</span>
                            </div>
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <h3 class="text-xs font-bold text-clinic-text">سارة محمود حسن</h3>
                                    <span class="text-[9px] font-bold px-1.5 py-0.2 rounded-md bg-purple-500/10 text-purple-600">سكرتارية واستقبال</span>
                                </div>
                                <p class="text-[10px] text-clinic-muted mt-0.5">01129876543 • حجز، طابور، تحصيل</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" class="w-7 h-7 rounded-lg bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center hover:text-clinic-primary">
                                <span class="material-symbols-outlined text-[15px]">edit</span>
                            </button>
                        </div>
                    </div>
                    <div class="text-[10px] text-clinic-muted bg-clinic-bg-subtle p-2 rounded-xl flex items-center justify-between">
                        <span>الفرع: <b class="text-clinic-text">فرع المعادي الرئيسي</b></span>
                        <span class="text-emerald-600 font-bold">● مسجل دخول الآن</span>
                    </div>
                </div>

                <!-- موظف 3: التمريض (Nursing) -->
                <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <div class="w-10 h-10 rounded-xl bg-teal-500/10 text-teal-600 flex items-center justify-center font-bold">
                                <span class="material-symbols-outlined text-[20px]">vital_signs</span>
                            </div>
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <h3 class="text-xs font-bold text-clinic-text">مروة علي إبراهيم</h3>
                                    <span class="text-[9px] font-bold px-1.5 py-0.2 rounded-md bg-teal-500/10 text-teal-600">طاقم تمريض</span>
                                </div>
                                <p class="text-[10px] text-clinic-muted mt-0.5">01234567890 • تسجيل المؤشرات الحيوية</p>
                            </div>
                        </div>
                        <button type="button" class="w-7 h-7 rounded-lg bg-clinic-bg-subtle text-clinic-muted flex items-center justify-center hover:text-clinic-primary">
                            <span class="material-symbols-outlined text-[15px]">edit</span>
                        </button>
                    </div>
                    <div class="text-[10px] text-clinic-muted bg-clinic-bg-subtle p-2 rounded-xl flex items-center justify-between">
                        <span>الفرع: <b class="text-clinic-text">فرع المعادي + التجمع</b></span>
                        <span class="text-clinic-muted">آخر تواجد: اليوم 09:00 ص</span>
                    </div>
                </div>

            </div>

            <!-- نموذج إضافة عضو جديد سريع -->
            <div class="bg-clinic-bg-subtle rounded-2xl p-3.5 border border-dashed border-clinic-primary/40 space-y-2.5">
                <h4 class="text-xs font-bold text-clinic-text flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">add_circle</span>
                    <span>دعوة موظف جديد للانضمام للعيادة</span>
                </h4>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" placeholder="الاسم ثلاثي..." class="bg-clinic-card border border-clinic-border rounded-xl p-2 text-xs font-bold text-clinic-text">
                    <input type="tel" placeholder="رقم الهاتف (للدخول)..." class="bg-clinic-card border border-clinic-border rounded-xl p-2 text-xs font-bold text-clinic-text text-left" dir="ltr">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <select class="bg-clinic-card border border-clinic-border rounded-xl p-2 text-xs font-bold text-clinic-text">
                        <option>الدور: سكرتارية (Secretary)</option>
                        <option>الدور: تمريض (Nursing)</option>
                        <option>الدور: طبيب مساعد (Assistant)</option>
                    </select>
                    <select class="bg-clinic-card border border-clinic-border rounded-xl p-2 text-xs font-bold text-clinic-text">
                        <option>فرع المعادي (الرئيسي)</option>
                        <option>فرع التجمع الخامس</option>
                        <option>كافة الفروع</option>
                    </select>
                </div>
                <button type="button" class="w-full py-2.5 rounded-xl bg-clinic-primary text-white text-xs font-bold shadow-xs hover:bg-clinic-primary-hover transition-colors">
                    حفظ وإرسال بيانات الدخول للموظف
                </button>
            </div>

        </div>

    </div>
    `;
};
