/**
 * 🏷️ DoctorPromoCouponsScreen Component for Storybook
 * شاشة إدارة كوبونات الخصم والعروض الترويجية للعيادة
 */
export const createDoctorPromoCouponsScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">كوبونات الخصم والعروض</h1>
                    <p class="text-[10px] text-clinic-muted">إدارة الحملات والرموز الترويجية للعيادة</p>
                </div>
            </div>

            <!-- زر إضافة كوبون -->
            <button type="button" class="px-3 py-1.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold flex items-center gap-1 shadow-xs transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">add_circle</span>
                <span>كوبون جديد</span>
            </button>
        </header>

        <!-- 🔹 3. Performance Stats Banner -->
        <div class="p-4 pb-1 space-y-3 flex-shrink-0 bg-clinic-bg text-right">
            <div class="grid grid-cols-3 gap-2 bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs text-center">
                <div class="space-y-0.5">
                    <span class="text-[9px] text-clinic-muted block font-bold">كوبونات نشطة</span>
                    <span class="text-base font-black text-clinic-primary font-mono">3</span>
                </div>
                <div class="space-y-0.5 border-x border-clinic-border/60">
                    <span class="text-[9px] text-clinic-muted block font-bold">مرات الاستخدام</span>
                    <span class="text-base font-black text-emerald-600 font-mono">142</span>
                </div>
                <div class="space-y-0.5">
                    <span class="text-[9px] text-clinic-muted block font-bold">إجمالي الخصم</span>
                    <span class="text-xs font-black text-amber-600 font-mono">7,100 ج.م</span>
                </div>
            </div>
        </div>

        <!-- 🔹 4. Scrollable Coupons List -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-right">

            <!-- 🎫 كوبون 1: HEART2026 -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-emerald-500/30 shadow-2xs space-y-3 relative overflow-hidden">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-xl bg-emerald-500/10 text-emerald-600 font-mono font-black text-xs tracking-wider border border-emerald-500/20">HEART2026</span>
                            <span class="px-1.5 py-0.2 rounded-md bg-emerald-500/10 text-emerald-600 text-[8px] font-bold">نشط الآن</span>
                        </div>
                        <h3 class="text-xs font-black text-clinic-text mt-1.5">خصم 50 ج.م على كشف العيادة</h3>
                        <p class="text-[10px] text-clinic-muted mt-0.5">صالح لجميع فروع العيادة والكشف الحضوري</p>
                    </div>

                    <!-- قيمة الخصم -->
                    <div class="text-left font-mono">
                        <span class="text-sm font-black text-emerald-600 block">50 EGP</span>
                        <span class="text-[8px] text-clinic-muted">خصم ثابت</span>
                    </div>
                </div>

                <!-- إحصائيات الكوبون وتاريخ الصلاحية -->
                <div class="pt-2.5 border-t border-dashed border-clinic-border flex items-center justify-between text-[10px]">
                    <div class="flex items-center gap-1 text-clinic-muted">
                        <span class="material-symbols-outlined text-[13px] text-clinic-primary">group</span>
                        <span>مستخدم 88 / 200 مريض</span>
                    </div>
                    <div class="flex items-center gap-1 text-clinic-muted font-mono" dir="ltr">
                        <span class="material-symbols-outlined text-[13px]">event</span>
                        <span>ينتهي 31 Dec 2026</span>
                    </div>
                </div>

                <!-- أزرار الإجراءات السريعة للكوبون -->
                <div class="pt-2 border-t border-clinic-border/60 flex items-center gap-2">
                    <button class="flex-1 py-1.5 px-2.5 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-light border border-clinic-border text-clinic-primary font-bold text-[10px] flex items-center justify-center gap-1 transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[14px]">content_copy</span>
                        <span>نسخ الكود</span>
                    </button>
                    <button class="py-1.5 px-2.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500 hover:text-white border border-emerald-500/20 text-emerald-600 font-bold text-[10px] flex items-center gap-1 transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[14px]">share</span>
                        <span>إرسال واتساب</span>
                    </button>
                    <button class="w-8 h-8 rounded-xl bg-clinic-bg-subtle hover:bg-rose-500/10 text-clinic-muted hover:text-rose-500 flex items-center justify-center border border-clinic-border transition-colors cursor-pointer" title="إيقاف الكوبون">
                        <span class="material-symbols-outlined text-[16px]">pause_circle</span>
                    </button>
                </div>
            </div>

            <!-- 🎫 كوبون 2: VIPONLINE -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-indigo-500/30 shadow-2xs space-y-3 relative overflow-hidden">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-xl bg-indigo-500/10 text-indigo-600 font-mono font-black text-xs tracking-wider border border-indigo-500/20">VIPONLINE</span>
                            <span class="px-1.5 py-0.2 rounded-md bg-emerald-500/10 text-emerald-600 text-[8px] font-bold">نشط الآن</span>
                        </div>
                        <h3 class="text-xs font-black text-clinic-text mt-1.5">خصم 20% على استشارات الفيديو</h3>
                        <p class="text-[10px] text-clinic-muted mt-0.5">مخصص لحجوزات الاستشارة الطبية عن بُعد</p>
                    </div>

                    <div class="text-left font-mono">
                        <span class="text-sm font-black text-indigo-600 block">20% OFF</span>
                        <span class="text-[8px] text-clinic-muted">خصم نسبي</span>
                    </div>
                </div>

                <div class="pt-2.5 border-t border-dashed border-clinic-border flex items-center justify-between text-[10px]">
                    <div class="flex items-center gap-1 text-clinic-muted">
                        <span class="material-symbols-outlined text-[13px] text-indigo-600">group</span>
                        <span>مستخدم 35 / 100 مريض</span>
                    </div>
                    <div class="flex items-center gap-1 text-clinic-muted font-mono" dir="ltr">
                        <span class="material-symbols-outlined text-[13px]">event</span>
                        <span>ينتهي 15 Nov 2026</span>
                    </div>
                </div>

                <div class="pt-2 border-t border-clinic-border/60 flex items-center gap-2">
                    <button class="flex-1 py-1.5 px-2.5 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-light border border-clinic-border text-clinic-primary font-bold text-[10px] flex items-center justify-center gap-1 transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[14px]">content_copy</span>
                        <span>نسخ الكود</span>
                    </button>
                    <button class="py-1.5 px-2.5 rounded-xl bg-indigo-500/10 hover:bg-indigo-500 hover:text-white border border-indigo-500/20 text-indigo-600 font-bold text-[10px] flex items-center gap-1 transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[14px]">share</span>
                        <span>مشاركة</span>
                    </button>
                </div>
            </div>

            <!-- 🎫 كوبون 3: EIDSPECIAL (منتهي الصلاحية) -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 opacity-60 hover:opacity-100 transition-opacity">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-xl bg-slate-500/10 text-slate-600 font-mono font-bold text-xs tracking-wider border border-slate-500/20">EIDSPECIAL</span>
                            <span class="px-1.5 py-0.2 rounded-md bg-rose-500/10 text-rose-600 text-[8px] font-bold">منتهي الصلاحية</span>
                        </div>
                        <h3 class="text-xs font-bold text-clinic-text mt-1.5">خصم 100 ج.م على باقة الفحص الشاملة</h3>
                        <p class="text-[10px] text-clinic-muted mt-0.5">عرض خاص بمناسبة موسم الأعياد</p>
                    </div>

                    <div class="text-left font-mono">
                        <span class="text-sm font-black text-slate-500 block">100 EGP</span>
                        <span class="text-[8px] text-clinic-muted">منتهي</span>
                    </div>
                </div>

                <div class="pt-2.5 border-t border-clinic-border/60 flex items-center justify-between text-[10px]">
                    <span class="text-clinic-muted">تم استخدام الكوبون 50 مرة (اكتمل الحد)</span>
                    <button class="text-clinic-primary font-bold hover:underline">إعادة تفعيل</button>
                </div>
            </div>

            <!-- بطاقة إنشاء كوبون سريع -->
            <button type="button" class="w-full py-3.5 px-4 rounded-2xl border-2 border-dashed border-clinic-primary/40 bg-clinic-primary/[0.02] hover:bg-clinic-primary-light text-clinic-primary font-bold text-xs flex items-center justify-center gap-2 transition-all cursor-pointer active:scale-98">
                <span class="material-symbols-outlined text-[18px]">add_circle</span>
                <span>إنشاء كود خصم ترويجي جديد</span>
            </button>

        </div>

        <!-- 🔹 5. Bottom Navigation Bar for Doctor Admin -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="admin_dashboard" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">dashboard</span>
                <span class="text-[9px]">الرئيسية</span>
            </button>
            <button type="button" data-nav="admin_services" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">medical_services</span>
                <span class="text-[9px]">الخدمات</span>
            </button>
            <button type="button" data-nav="admin_coupons" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px] fill">loyalty</span>
                <span class="text-[9px]">الكوبونات</span>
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
