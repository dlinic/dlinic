/**
 * 🛡️ DoctorAdminAuditLogScreen Component for Storybook
 * شاشة سجل نشاط وحركات الموظفين والأمان بالعيادة (Audit Log)
 */
export const createDoctorAdminAuditLogScreen = () => {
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
                <button type="button" data-nav="admin_dashboard" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">سجل حركات ونشاط العيادة</h1>
                    <p class="text-[10px] text-clinic-muted">Audit Log • تدقيق الأمان والعمليات اللحظية</p>
                </div>
            </div>

            <!-- زر تصدير السجل -->
            <button type="button" class="px-2.5 py-1.5 rounded-xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 text-[10px] font-bold flex items-center gap-1 hover:bg-clinic-primary hover:text-white transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[15px]">file_download</span>
                <span>تصدير</span>
            </button>
        </header>

        <!-- 🔹 3. Search & Filter Bar -->
        <div class="p-4 pb-2 space-y-2.5 flex-shrink-0 bg-clinic-bg text-right">
            <!-- حقل البحث -->
            <div class="relative">
                <input type="text" placeholder="ابحث باسم الموظف، المريض، أو نوع العملية..." class="w-full bg-clinic-card border border-clinic-border rounded-xl py-2.5 pr-10 pl-4 text-xs text-clinic-text placeholder:text-clinic-muted focus:outline-none focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary transition-all">
                <span class="material-symbols-outlined absolute right-3 top-2.5 text-[18px] text-clinic-muted">search</span>
            </div>

            <!-- فلاتر نوع الإجراء -->
            <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1 text-xs font-bold">
                <button class="px-3 py-1 rounded-xl bg-clinic-primary text-white text-[11px] shrink-0 shadow-xs">الكل (124)</button>
                <button class="px-3 py-1 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-[11px] shrink-0">حجوزات واستقبال</button>
                <button class="px-3 py-1 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-[11px] shrink-0">ماليات وخزينة</button>
                <button class="px-3 py-1 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-[11px] shrink-0">بيانات سريرية</button>
                <button class="px-3 py-1 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-[11px] shrink-0">أمان النظام</button>
            </div>
        </div>

        <!-- 🔹 4. Scrollable Audit Activity Stream -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3 pb-24 text-right">

            <!-- 🕒 نشاط 1: تحصيل مالي (أسامة خيري) -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center font-bold shrink-0">
                            <span class="material-symbols-outlined text-[20px]">payments</span>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs font-black text-clinic-text">تحصيل رسوم كشف نقدي (450 ج.م)</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-emerald-500/10 text-emerald-600 text-[8px] font-bold">خزينة</span>
                            </div>
                            <p class="text-[10px] text-clinic-muted mt-0.5">المريض: محمود سعيد إبراهيم • فرع المعادي</p>
                        </div>
                    </div>
                </div>
                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-[9px] text-clinic-muted">
                    <span class="font-bold text-clinic-primary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[13px]">person</span>
                        <span>بواسطة: أسامة خيري (محاسب)</span>
                    </span>
                    <span class="font-mono" dir="ltr">منذ 6 دقائق • 09:35 AM</span>
                </div>
            </div>

            <!-- 🕒 نشاط 2: تسجيل حضور وباركود (نورهان علي) -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center font-bold shrink-0">
                            <span class="material-symbols-outlined text-[20px]">qr_code_scanner</span>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs font-black text-clinic-text">مسح تذكرة وتسجيل حضور بالعيادة</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-indigo-500/10 text-indigo-600 text-[8px] font-bold">استقبال</span>
                            </div>
                            <p class="text-[10px] text-clinic-muted mt-0.5">المريض: أحمد محمد الشناوي (رقم الدور #4 في الطابور)</p>
                        </div>
                    </div>
                </div>
                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-[9px] text-clinic-muted">
                    <span class="font-bold text-clinic-primary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[13px]">person</span>
                        <span>بواسطة: نورهان علي (استقبال)</span>
                    </span>
                    <span class="font-mono" dir="ltr">منذ 18 دقيقة • 09:23 AM</span>
                </div>
            </div>

            <!-- 🕒 نشاط 3: تسجيل قياسات حيوية (مريم محمود) -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-rose-500/10 text-rose-600 flex items-center justify-center font-bold shrink-0">
                            <span class="material-symbols-outlined text-[20px]">monitor_heart</span>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs font-black text-clinic-text">تسجيل ضغط دم 130/85 ونبض 78</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-rose-500/10 text-rose-600 text-[8px] font-bold">تمريض</span>
                            </div>
                            <p class="text-[10px] text-clinic-muted mt-0.5">المريضة: فاطمة حسن عبد الله • ملف طبي #502</p>
                        </div>
                    </div>
                </div>
                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-[9px] text-clinic-muted">
                    <span class="font-bold text-clinic-primary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[13px]">person</span>
                        <span>بواسطة: مريم محمود (تمريض)</span>
                    </span>
                    <span class="font-mono" dir="ltr">منذ 34 دقيقة • 09:07 AM</span>
                </div>
            </div>

            <!-- 🕒 نشاط 4: تعديل إعدادات أو أسعار كشف (د. أحمد خليل) -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 flex-1 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center font-bold shrink-0">
                            <span class="material-symbols-outlined text-[20px]">tune</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h3 class="text-xs font-black text-clinic-text">تحديث تسعير إيكو القلب (750 ج.م)</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-amber-500/10 text-amber-600 text-[8px] font-bold">إدارة</span>
                            </div>
                            <p class="text-[10px] text-clinic-muted mt-0.5 truncate">تعديل باقات وخدمات العيادة أونلاين</p>
                        </div>
                    </div>
                </div>
                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-[9px] text-clinic-muted">
                    <span class="font-bold text-amber-600 flex items-center gap-1">
                        <span class="material-symbols-outlined text-[13px]">verified_user</span>
                        <span>بواسطة: د. أحمد خليل (المالك)</span>
                    </span>
                    <span class="font-mono" dir="ltr">اليوم • 08:30 AM</span>
                </div>
            </div>

            <!-- 🕒 نشاط 5: إلغاء موعد مريض وإشعار الـ Waitlist -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-purple-500/10 text-purple-600 flex items-center justify-center font-bold shrink-0">
                            <span class="material-symbols-outlined text-[20px]">event_busy</span>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs font-black text-clinic-text">إلغاء حجز وإرسال تنبيه لقائمة الانتظار</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-purple-500/10 text-purple-600 text-[8px] font-bold">حجوزات</span>
                            </div>
                            <p class="text-[10px] text-clinic-muted mt-0.5">إتاحة الموعد تلقائياً للمريض التالي في Waitlist</p>
                        </div>
                    </div>
                </div>
                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-[9px] text-clinic-muted">
                    <span class="font-bold text-clinic-primary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[13px]">person</span>
                        <span>بواسطة: نورهان علي (استقبال)</span>
                    </span>
                    <span class="font-mono" dir="ltr">أمس • 08:45 PM</span>
                </div>
            </div>

        </div>

        <!-- 🔹 5. Bottom Navigation Bar for Doctor Admin -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="admin_dashboard" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">dashboard</span>
                <span class="text-[9px]">الرئيسية</span>
            </button>
            <button type="button" data-nav="admin_staff_list" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">badge</span>
                <span class="text-[9px]">الموظفين</span>
            </button>
            <button type="button" data-nav="admin_audit_log" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px] fill">security</span>
                <span class="text-[9px]">السجل والأمان</span>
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
