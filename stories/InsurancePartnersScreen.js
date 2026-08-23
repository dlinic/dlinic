/**
 * 🛡️ InsurancePartnersScreen Component for Storybook
 * شاشة شبكات وشركات التأمين الطبي المعتمدة (Screen 25)
 */
export const createInsurancePartnersScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">التأمين الطبي المعتمد</h1>
                    <p class="text-[10px] text-clinic-muted">الشركات والشبكات الطبية المقبولة</p>
                </div>
            </div>

            <button type="button" class="bg-clinic-primary text-white text-xs font-bold px-3 py-1.5 rounded-xl flex items-center gap-1 shadow-xs hover:bg-clinic-primary-hover transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">badge</span>
                <span>إضافة بطاقتي</span>
            </button>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-right">
            
            <!-- بطاقة التأمين المربوطة للمريض -->
            <div class="bg-clinic-card rounded-2xl p-4 border-2 border-clinic-primary/40 shadow-sm space-y-3">
                <div class="flex items-center justify-between pb-2.5 border-b border-clinic-border/60">
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-success-light text-clinic-success border border-clinic-success/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-success"></span>
                        تغطية نشطة 100%
                    </span>
                    <span class="text-xs font-bold text-clinic-text">بطاقة التأمين الحالية</span>
                </div>

                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-clinic-primary font-mono block">#AXA-99201-EGY</span>
                        <span class="text-[10px] text-clinic-muted">نسبة التحمل: 0% للكشف والفحوصات</span>
                    </div>
                    <span class="text-sm font-black font-mono text-clinic-text">AXA Egypt</span>
                </div>
            </div>

            <!-- قائمة الشركات والشبكات المعتمدة -->
            <div class="space-y-2">
                <h3 class="text-xs font-bold text-clinic-text px-1">الشبكات الطبية المتعاقد معها</h3>

                <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/60 shadow-sm">
                    <!-- Bupa -->
                    <div class="p-3.5 flex items-center justify-between">
                        <span class="text-[10px] text-clinic-success font-bold bg-clinic-success-light px-2 py-0.5 rounded-full">تعاقد مباشر</span>
                        <div class="flex items-center gap-2.5 text-right">
                            <span class="text-xs font-bold text-clinic-text">بوبا العالمية (Bupa Egypt)</span>
                            <div class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-600 flex items-center justify-center font-bold text-xs font-mono">B</div>
                        </div>
                    </div>

                    <!-- MetLife -->
                    <div class="p-3.5 flex items-center justify-between">
                        <span class="text-[10px] text-clinic-success font-bold bg-clinic-success-light px-2 py-0.5 rounded-full">تعاقد مباشر</span>
                        <div class="flex items-center gap-2.5 text-right">
                            <span class="text-xs font-bold text-clinic-text">متلايف لتأمينات الحياة (MetLife)</span>
                            <div class="w-8 h-8 rounded-lg bg-sky-500/10 text-sky-600 flex items-center justify-center font-bold text-xs font-mono">M</div>
                        </div>
                    </div>

                    <!-- NextCare -->
                    <div class="p-3.5 flex items-center justify-between">
                        <span class="text-[10px] text-clinic-success font-bold bg-clinic-success-light px-2 py-0.5 rounded-full">تعاقد مباشر</span>
                        <div class="flex items-center gap-2.5 text-right">
                            <span class="text-xs font-bold text-clinic-text">نكست كير للرعاية الصحية (NextCare)</span>
                            <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-600 flex items-center justify-center font-bold text-xs font-mono">N</div>
                        </div>
                    </div>

                    <!-- MedNet -->
                    <div class="p-3.5 flex items-center justify-between">
                        <span class="text-[10px] text-clinic-success font-bold bg-clinic-success-light px-2 py-0.5 rounded-full">تعاقد مباشر</span>
                        <div class="flex items-center gap-2.5 text-right">
                            <span class="text-xs font-bold text-clinic-text">ميدنت مصر (MedNet)</span>
                            <div class="w-8 h-8 rounded-lg bg-indigo-500/10 text-indigo-600 flex items-center justify-center font-bold text-xs font-mono">MD</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- طلب موافقة طبية مسبقة -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-2.5">
                <h4 class="text-xs font-bold text-clinic-text">هل تحتاج موافقة لفحص الإيكو أو الهولتر؟</h4>
                <p class="text-[10px] text-clinic-muted leading-relaxed">
                    يتولى فريق السكرتارية بالعيادة إرسال تقرير الطبيب لشركة التأمين للحصول على الموافقة فوراً.
                </p>
                <button type="button" data-nav="chat" class="w-full py-2 bg-clinic-primary/10 hover:bg-clinic-primary hover:text-white text-clinic-primary text-xs font-bold rounded-xl transition-colors cursor-pointer">
                    طلب استخراج موافقة تأمينية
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
