/**
 * 🏷️ DoctorProductsStoreAdminScreen Component for Storybook
 * لوحة تحكم الطبيب - إدارة منتجات ومخزون متجر العيادة
 */
export const createDoctorProductsStoreAdminScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">إدارة منتجات ومتجر العيادة</h1>
                    <p class="text-[10px] text-clinic-muted">الأسعار، المخزون، وتوصيات الطبيب</p>
                </div>
            </div>

            <!-- زر إضافة منتج جديد -->
            <button type="button" class="px-3 py-1.5 rounded-xl bg-clinic-primary text-white text-xs font-black flex items-center gap-1 shadow-md shadow-clinic-primary/20 hover:bg-clinic-primary-hover transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">add</span>
                <span>منتج جديد</span>
            </button>
        </header>

        <!-- 🔹 3. Store KPI Summary Cards -->
        <div class="p-4 pb-2 grid grid-cols-3 gap-2 flex-shrink-0 bg-clinic-bg text-right">
            <!-- كارت 1: المنتجات المعروضة -->
            <div class="bg-clinic-card rounded-2xl p-2.5 border border-clinic-border text-center space-y-0.5 shadow-2xs">
                <span class="text-[9px] text-clinic-muted font-bold block">المنتجات المعروضة</span>
                <span class="text-base font-black text-clinic-primary font-mono block">18</span>
                <span class="text-[8px] text-emerald-600 font-bold block">16 نشط للمرضى</span>
            </div>

            <!-- كارت 2: مبيعات الشهر -->
            <div class="bg-clinic-card rounded-2xl p-2.5 border border-clinic-border text-center space-y-0.5 shadow-2xs">
                <span class="text-[9px] text-clinic-muted font-bold block">مبيعات الشهر</span>
                <span class="text-sm font-black text-emerald-600 font-mono block">24,500</span>
                <span class="text-[8px] text-clinic-muted block">ج.م صافي أرباح</span>
            </div>

            <!-- كارت 3: طلبات قيد التجهيز -->
            <div data-nav="admin_store_orders" class="bg-clinic-card rounded-2xl p-2.5 border border-clinic-border text-center space-y-0.5 shadow-2xs cursor-pointer hover:border-clinic-primary/40 transition-colors">
                <span class="text-[9px] text-clinic-muted font-bold block">طلبات التوصيل</span>
                <span class="text-base font-black text-amber-500 font-mono block">6</span>
                <span class="text-[8px] text-clinic-primary font-bold block">عرض الطلبات ↗</span>
            </div>
        </div>

        <!-- 🔹 4. Search & Filter Bar -->
        <div class="px-4 py-1.5 flex items-center gap-2 flex-shrink-0 bg-clinic-bg text-right">
            <div class="relative flex-1">
                <input type="text" placeholder="ابحث بالاسم، الكود، أو الشركة..." class="w-full bg-clinic-card border border-clinic-border rounded-xl py-2 pr-9 pl-3 text-xs text-clinic-text placeholder:text-clinic-muted focus:outline-none focus:border-clinic-primary">
                <span class="material-symbols-outlined absolute right-2.5 top-2 text-[16px] text-clinic-muted">search</span>
            </div>
            <button class="px-3 py-2 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted text-xs font-bold flex items-center gap-1">
                <span class="material-symbols-outlined text-[16px]">filter_list</span>
                <span>فلترة</span>
            </button>
        </div>

        <!-- 🔹 5. Scrollable Products Management List -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3 pb-28 text-right">

            <!-- 📦 منتج 1: جهاز ضغط Omron M3 -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 flex-1 min-w-0">
                        <div class="w-11 h-11 rounded-xl bg-blue-500/10 text-clinic-primary flex items-center justify-center font-bold shrink-0">
                            <span class="material-symbols-outlined text-[24px]">medical_information</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h3 class="text-xs font-black text-clinic-text">جهاز ضغط Omron M3</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-emerald-500/10 text-emerald-600 text-[8px] font-bold">توصية طبية نشطة ⭐</span>
                            </div>
                            <span class="text-[10px] text-clinic-muted block font-mono mt-0.5" dir="ltr">Code: PRD-OMR-01 • Stock: 14 pcs</span>
                        </div>
                    </div>

                    <!-- مفتاح التفعيل Toggle -->
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" checked class="sr-only peer">
                        <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-clinic-primary"></div>
                    </label>
                </div>

                <!-- الأسعار وإجراءات التعديل -->
                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-xs">
                    <div class="flex items-center gap-1.5" dir="rtl">
                        <span class="text-xs font-black text-clinic-primary whitespace-nowrap">1,850 ج.م</span>
                        <span class="text-[9px] text-clinic-muted line-through whitespace-nowrap">2,100 ج.م</span>
                        <span class="px-1.5 py-0.2 rounded bg-rose-500/10 text-rose-600 text-[8px] font-bold">خصم 12%</span>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button class="px-2.5 py-1 rounded-lg bg-clinic-bg-subtle border border-clinic-border text-clinic-text text-[10px] font-bold hover:bg-clinic-primary/10 transition-colors">
                            تعديل السعر
                        </button>
                        <button class="px-2.5 py-1 rounded-lg bg-clinic-primary/10 text-clinic-primary text-[10px] font-bold hover:bg-clinic-primary hover:text-white transition-colors">
                            التوصية الطبية
                        </button>
                    </div>
                </div>
            </div>

            <!-- 📦 منتج 2: أوميجا 3 كبد الحوت -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 flex-1 min-w-0">
                        <div class="w-11 h-11 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center font-bold shrink-0">
                            <span class="material-symbols-outlined text-[24px]">vaccines</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h3 class="text-xs font-black text-clinic-text">أوميجا 3 كبد الحوت النرويجي</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-blue-500/10 text-blue-600 text-[8px] font-bold">الأكثر مبيعاً</span>
                            </div>
                            <span class="text-[10px] text-clinic-muted block font-mono mt-0.5" dir="ltr">Code: PRD-OMG-02 • Stock: 45 pcs</span>
                        </div>
                    </div>

                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" checked class="sr-only peer">
                        <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-clinic-primary"></div>
                    </label>
                </div>

                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-xs">
                    <div class="flex items-center gap-1.5" dir="rtl">
                        <span class="text-xs font-black text-clinic-primary whitespace-nowrap">420 ج.م</span>
                        <span class="text-[9px] text-clinic-muted line-through whitespace-nowrap">490 ج.م</span>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button class="px-2.5 py-1 rounded-lg bg-clinic-bg-subtle border border-clinic-border text-clinic-text text-[10px] font-bold hover:bg-clinic-primary/10 transition-colors">
                            تعديل السعر
                        </button>
                        <button class="px-2.5 py-1 rounded-lg bg-clinic-primary/10 text-clinic-primary text-[10px] font-bold hover:bg-clinic-primary hover:text-white transition-colors">
                            التوصية الطبية
                        </button>
                    </div>
                </div>
            </div>

            <!-- 📦 منتج 3: شراب الدوالي الضاغط -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 flex-1 min-w-0">
                        <div class="w-11 h-11 rounded-xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center font-bold shrink-0">
                            <span class="material-symbols-outlined text-[24px]">accessibility_new</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="text-xs font-black text-clinic-text">شراب دوالي طبي ضاغط Class 2</h3>
                            <span class="text-[10px] text-clinic-muted block font-mono mt-0.5" dir="ltr">Code: PRD-MED-03 • Stock: 8 pcs</span>
                        </div>
                    </div>

                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" checked class="sr-only peer">
                        <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-clinic-primary"></div>
                    </label>
                </div>

                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-xs">
                    <div dir="rtl">
                        <span class="text-xs font-black text-clinic-primary whitespace-nowrap">580 ج.م</span>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button class="px-2.5 py-1 rounded-lg bg-clinic-bg-subtle border border-clinic-border text-clinic-text text-[10px] font-bold hover:bg-clinic-primary/10 transition-colors">
                            تعديل السعر
                        </button>
                    </div>
                </div>
            </div>

            <!-- 📦 منتج 4: جهاز قياس السكر (Out of stock) -->
            <div class="bg-clinic-card/70 rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-3 opacity-80">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 flex-1 min-w-0">
                        <div class="w-11 h-11 rounded-xl bg-rose-500/10 text-rose-600 flex items-center justify-center font-bold shrink-0">
                            <span class="material-symbols-outlined text-[24px]">bloodtype</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h3 class="text-xs font-black text-clinic-text">جهاز سكر Accu-Chek</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-rose-500/10 text-rose-600 text-[8px] font-bold">نفذ من المخزون ⚠️</span>
                            </div>
                            <span class="text-[10px] text-clinic-muted block font-mono mt-0.5" dir="ltr">Stock: 0 • Pending Shipment</span>
                        </div>
                    </div>

                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" class="sr-only peer">
                        <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-clinic-primary"></div>
                    </label>
                </div>
            </div>

        </div>

        <!-- 🔹 6. Bottom Navigation Bar -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="admin_dashboard" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">grid_view</span>
                <span class="text-[9px]">الرئيسية</span>
            </button>
            <button type="button" data-nav="admin_store_products" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px] fill">storefront</span>
                <span class="text-[9px]">المتجر</span>
            </button>
            <button type="button" data-nav="admin_store_orders" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">local_shipping</span>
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
