/**
 * 🚚 DoctorStoreOrdersManagementScreen Component for Storybook
 * لوحة تحكم الطبيب - متابعة وإدارة طلبات المتجر والتوصيل والشحن
 */
export const createDoctorStoreOrdersManagementScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">طلبات متجر وتوصيل العيادة</h1>
                    <p class="text-[10px] text-clinic-muted">متابعة الشحن والتجهيز الفوري</p>
                </div>
            </div>

            <button type="button" data-nav="admin_store_products" class="px-3 py-1.5 rounded-xl bg-clinic-primary/10 text-clinic-primary text-xs font-bold flex items-center gap-1 border border-clinic-primary/20 hover:bg-clinic-primary hover:text-white transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">inventory_2</span>
                <span>المخزون</span>
            </button>
        </header>

        <!-- 🔹 3. Order Status Tabs Filter -->
        <div class="p-4 pb-2 flex items-center gap-1.5 overflow-x-auto hide-scrollbar flex-shrink-0 bg-clinic-bg text-right text-xs font-bold">
            <button class="px-3 py-1.5 rounded-xl bg-clinic-primary text-white text-[11px] shrink-0 shadow-xs">الكل (44)</button>
            <button class="px-3 py-1.5 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-[11px] shrink-0">جديد (2)</button>
            <button class="px-3 py-1.5 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-[11px] shrink-0">قيد التجهيز (3)</button>
            <button class="px-3 py-1.5 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-[11px] shrink-0">في الطريق (1)</button>
            <button class="px-3 py-1.5 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-[11px] shrink-0">مكتمل (38)</button>
        </div>

        <!-- 🔹 4. Scrollable Orders Stream -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-28 text-right">

            <!-- 🛵 طلب 1: في الطريق مع المندوب (أحمد الشناوي) -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-amber-500/40 shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="font-mono font-black text-clinic-text text-xs" dir="ltr">#MED-89104</span>
                            <span class="px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-600 text-[9px] font-bold flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-ping"></span>
                                <span>في الطريق</span>
                            </span>
                        </div>
                        <h3 class="text-xs font-bold text-clinic-text mt-1">المريض: أحمد محمد الشناوي</h3>
                        <p class="text-[10px] text-clinic-muted mt-0.5">المعادي، شارع النصر، عمارة 14</p>
                    </div>

                    <div class="text-left shrink-0" dir="rtl">
                        <span class="text-xs font-black text-clinic-primary block whitespace-nowrap">2,220 ج.م</span>
                        <span class="text-[9px] text-emerald-600 font-bold block whitespace-nowrap">مدفوع أونلاين ✅</span>
                    </div>
                </div>

                <!-- الأصناف المطلوبة -->
                <div class="p-2.5 rounded-xl bg-clinic-bg-subtle text-[11px] text-clinic-muted space-y-1.5 divide-y divide-clinic-border/40">
                    <div class="flex justify-between items-center pt-0.5" dir="rtl">
                        <span>جهاز ضغط Omron M3 (1 قطعة)</span>
                        <span class="font-bold text-clinic-text whitespace-nowrap">1,850 ج.م</span>
                    </div>
                    <div class="flex justify-between items-center pt-1.5" dir="rtl">
                        <span>أوميجا 3 نرويجي (1 عبوة)</span>
                        <span class="font-bold text-clinic-text whitespace-nowrap">370 ج.م</span>
                    </div>
                </div>

                <!-- إسناد المندوب والتواصل -->
                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-[10px]">
                    <span class="text-clinic-muted flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px] text-indigo-500">delivery_dining</span>
                        <span>المندوب: كابتن محمود رضا</span>
                    </span>

                    <div class="flex items-center gap-1.5">
                        <button class="px-2.5 py-1 rounded-lg bg-clinic-primary/10 text-clinic-primary font-bold hover:bg-clinic-primary hover:text-white transition-colors">
                            تتبع GPS
                        </button>
                        <button class="px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-600 font-bold hover:bg-emerald-500 hover:text-white transition-colors">
                            واتساب
                        </button>
                    </div>
                </div>
            </div>

            <!-- 💊 طلب 2: قيد التجهيز بالصيدلية (سارة إبراهيم) -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="font-mono font-black text-clinic-text text-xs" dir="ltr">#MED-89105</span>
                            <span class="px-2 py-0.5 rounded-full bg-blue-500/10 text-blue-600 text-[9px] font-bold">
                                <span>قيد التجهيز بالصيدلية</span>
                            </span>
                        </div>
                        <h3 class="text-xs font-bold text-clinic-text mt-1">المريضة: سارة إبراهيم حسن</h3>
                        <p class="text-[10px] text-clinic-muted mt-0.5">التجمع الخامس، حي البنفسج 2</p>
                    </div>

                    <div class="text-left shrink-0" dir="rtl">
                        <span class="text-xs font-black text-clinic-primary block whitespace-nowrap">580 ج.م</span>
                        <span class="text-[9px] text-amber-600 font-bold block whitespace-nowrap">دفع عند الاستلام 💵</span>
                    </div>
                </div>

                <div class="p-2.5 rounded-xl bg-clinic-bg-subtle text-[11px] text-clinic-muted">
                    <div class="flex justify-between items-center" dir="rtl">
                        <span>شراب دوالي طبي ضاغط Class 2 (1 قطعة)</span>
                        <span class="font-bold text-clinic-text whitespace-nowrap">580 ج.م</span>
                    </div>
                </div>

                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-[10px]">
                    <span class="text-clinic-muted">صيدلية فرع التجمع</span>
                    <button class="px-3 py-1.5 rounded-xl bg-clinic-primary text-white font-bold flex items-center gap-1 shadow-xs hover:bg-clinic-primary-hover transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[13px]">local_shipping</span>
                        <span>إسناد لمندوب التوصيل</span>
                    </button>
                </div>
            </div>

            <!-- 🌟 طلب 3: مكتمل وتم التسليم (محمود عبد العال) -->
            <div class="bg-clinic-card/75 rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2 opacity-85">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="font-mono font-black text-clinic-text text-xs" dir="ltr">#MED-89098</span>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 text-[9px] font-bold">
                                <span>تم التسليم بنجاح ✅</span>
                            </span>
                        </div>
                        <h3 class="text-xs font-bold text-clinic-text mt-1">المريض: محمود عبد العال</h3>
                    </div>

                    <div class="text-left shrink-0" dir="rtl">
                        <span class="text-xs font-bold text-clinic-muted block whitespace-nowrap">650 ج.م</span>
                        <span class="text-[8px] text-clinic-muted block">أمس 06:30 PM</span>
                    </div>
                </div>
            </div>

        </div>

        <!-- 🔹 5. Bottom Navigation Bar -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="admin_dashboard" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">grid_view</span>
                <span class="text-[9px]">الرئيسية</span>
            </button>
            <button type="button" data-nav="admin_store_products" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">storefront</span>
                <span class="text-[9px]">المتجر</span>
            </button>
            <button type="button" data-nav="admin_store_orders" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px] fill">local_shipping</span>
                <span class="text-[9px]">الطلبات</span>
            </button>
            <button type="button" data-nav="admin_finance" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">account_balance_wallet</span>
                <span class="text-[9px]">الماليات</span>
            </button>
        </div>

    </div>
    `;
};
