/**
 * 🛍️ ClinicStoreCatalogScreen Component for Storybook
 * متجر مستلزمات العيادة والمنتجات الطبية المعتمدة للمريض
 */
export const createClinicStoreCatalogScreen = () => {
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
                <button type="button" data-nav="home" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">متجر مستلزمات العيادة</h1>
                    <p class="text-[10px] text-clinic-muted">أجهزة ومكملات معتمدة من د. أحمد خليل</p>
                </div>
            </div>

            <!-- زر سلة المشتريات العائمة -->
            <button type="button" data-nav="store_cart" class="relative w-9 h-9 rounded-xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/20 flex items-center justify-center hover:bg-clinic-primary hover:text-white transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">shopping_bag</span>
                <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-rose-500 text-white text-[9px] font-black flex items-center justify-center font-mono">2</span>
            </button>
        </header>

        <!-- 🔹 3. Search & Categories Filter -->
        <div class="p-4 pb-2 space-y-2.5 flex-shrink-0 bg-clinic-bg text-right">
            <!-- حقل البحث -->
            <div class="relative">
                <input type="text" placeholder="ابحث عن جهاز ضغط، مكملات، أجهزة سكر..." class="w-full bg-clinic-card border border-clinic-border rounded-xl py-2.5 pr-10 pl-4 text-xs text-clinic-text placeholder:text-clinic-muted focus:outline-none focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary transition-all">
                <span class="material-symbols-outlined absolute right-3 top-2.5 text-[18px] text-clinic-muted">search</span>
            </div>

            <!-- تصنيفات المنتجات -->
            <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1 text-xs font-bold">
                <button class="px-3 py-1.5 rounded-xl bg-clinic-primary text-white text-[11px] shrink-0 shadow-xs">الكل (18)</button>
                <button class="px-3 py-1.5 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-[11px] shrink-0">أجهزة ضغط وقلب</button>
                <button class="px-3 py-1.5 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-[11px] shrink-0">مكملات غذائية</button>
                <button class="px-3 py-1.5 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-[11px] shrink-0">جوارب ودعامات</button>
                <button class="px-3 py-1.5 rounded-xl bg-clinic-card border border-clinic-border text-clinic-muted hover:text-clinic-primary text-[11px] shrink-0">أجهزة سكر</button>
            </div>
        </div>

        <!-- 🔹 4. Scrollable Products Grid -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-28 text-right">

            <!-- 🌟 بانر عرض خاص لمرضى العيادة -->
            <div class="bg-gradient-to-l from-blue-700 via-indigo-600 to-clinic-primary text-white rounded-3xl p-4 shadow-md relative overflow-hidden flex items-center justify-between">
                <div class="space-y-1">
                    <span class="px-2 py-0.5 rounded-full bg-white/20 text-white text-[8px] font-bold inline-block">توصية الطبيب الخاصة ⭐</span>
                    <h2 class="text-xs font-black">خصم 15% على أجهزة قياس الضغط الذكية</h2>
                    <p class="text-[9px] text-blue-100">ضمان 3 سنوات معتمد + توصيل سريع لباب المنزل</p>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-white/15 backdrop-blur-md flex items-center justify-center shrink-0 border border-white/20">
                    <span class="material-symbols-outlined text-[24px]">monitor_heart</span>
                </div>
            </div>

            <!-- شبكة المنتجات (2 Columns) -->
            <div class="grid grid-cols-2 gap-3">

                <!-- 🛍️ منتج 1: جهاز ضغط أومرون M3 -->
                <div data-nav="product_detail" class="bg-clinic-card rounded-2xl p-3 border border-clinic-border hover:border-clinic-primary/40 shadow-2xs space-y-2 flex flex-col justify-between cursor-pointer transition-all active:scale-98 group">
                    <div>
                        <!-- صورة وحالة المنتج -->
                        <div class="relative w-full h-24 bg-clinic-bg-subtle rounded-xl flex items-center justify-center overflow-hidden border border-clinic-border/60">
                            <span class="material-symbols-outlined text-[40px] text-clinic-primary group-hover:scale-110 transition-transform">medical_information</span>
                            <span class="absolute top-1.5 right-1.5 px-1.5 py-0.5 rounded-md bg-emerald-500 text-white text-[8px] font-black">معتمد طبياً</span>
                        </div>

                        <!-- تفاصيل المنتج -->
                        <div class="mt-2 space-y-1">
                            <div class="flex items-center gap-1 text-[9px] text-amber-500 font-bold">
                                <span class="material-symbols-outlined text-[13px] fill">star</span>
                                <span>4.9 (84 تقييم)</span>
                            </div>
                            <h3 class="text-xs font-bold text-clinic-text leading-snug line-clamp-2">جهاز ضغط ديجيتال Omron M3</h3>
                            <p class="text-[9px] text-clinic-muted line-clamp-1">توصية د. أحمد لمرضى الضغط</p>
                        </div>
                    </div>

                    <!-- السعر وزر الإضافة -->
                    <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between gap-1">
                        <div class="flex flex-col text-right" dir="rtl">
                            <span class="text-xs font-black text-clinic-primary whitespace-nowrap">1,850 ج.م</span>
                            <span class="text-[8px] text-clinic-muted line-through whitespace-nowrap">2,100 ج.م</span>
                        </div>
                        <button type="button" data-nav="store_cart" class="w-8 h-8 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white flex items-center justify-center shadow-xs transition-colors cursor-pointer shrink-0">
                            <span class="material-symbols-outlined text-[17px]">add_shopping_cart</span>
                        </button>
                    </div>
                </div>

                <!-- 🛍️ منتج 2: أوميجا 3 نرويجي نقي -->
                <div data-nav="product_detail" class="bg-clinic-card rounded-2xl p-3 border border-clinic-border hover:border-clinic-primary/40 shadow-2xs space-y-2 flex flex-col justify-between cursor-pointer transition-all active:scale-98 group">
                    <div>
                        <div class="relative w-full h-24 bg-clinic-bg-subtle rounded-xl flex items-center justify-center overflow-hidden border border-clinic-border/60">
                            <span class="material-symbols-outlined text-[40px] text-amber-500 group-hover:scale-110 transition-transform">vaccines</span>
                            <span class="absolute top-1.5 right-1.5 px-1.5 py-0.5 rounded-md bg-blue-500 text-white text-[8px] font-black">الأكثر طلباً</span>
                        </div>

                        <div class="mt-2 space-y-1">
                            <div class="flex items-center gap-1 text-[9px] text-amber-500 font-bold">
                                <span class="material-symbols-outlined text-[13px] fill">star</span>
                                <span>4.8 (120 تقييم)</span>
                            </div>
                            <h3 class="text-xs font-bold text-clinic-text leading-snug line-clamp-2">أوميجا 3 كبد الحوت النرويجي</h3>
                            <p class="text-[9px] text-clinic-muted line-clamp-1">لصحة الشرايين وخفض الدهون</p>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between gap-1">
                        <div class="flex flex-col text-right" dir="rtl">
                            <span class="text-xs font-black text-clinic-primary whitespace-nowrap">420 ج.م</span>
                            <span class="text-[8px] text-clinic-muted line-through whitespace-nowrap">490 ج.م</span>
                        </div>
                        <button type="button" data-nav="store_cart" class="w-8 h-8 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white flex items-center justify-center shadow-xs transition-colors cursor-pointer shrink-0">
                            <span class="material-symbols-outlined text-[17px]">add_shopping_cart</span>
                        </button>
                    </div>
                </div>

                <!-- 🛍️ منتج 3: جهاز قياس نسبة الأكسجين والنبض (Pulse Oximeter) -->
                <div data-nav="product_detail" class="bg-clinic-card rounded-2xl p-3 border border-clinic-border hover:border-clinic-primary/40 shadow-2xs space-y-2 flex flex-col justify-between cursor-pointer transition-all active:scale-98 group">
                    <div>
                        <div class="relative w-full h-24 bg-clinic-bg-subtle rounded-xl flex items-center justify-center overflow-hidden border border-clinic-border/60">
                            <span class="material-symbols-outlined text-[40px] text-rose-500 group-hover:scale-110 transition-transform">fingerprint</span>
                        </div>

                        <div class="mt-2 space-y-1">
                            <div class="flex items-center gap-1 text-[9px] text-amber-500 font-bold">
                                <span class="material-symbols-outlined text-[13px] fill">star</span>
                                <span>4.7 (52 تقييم)</span>
                            </div>
                            <h3 class="text-xs font-bold text-clinic-text leading-snug line-clamp-2">مقياس أكسجين الدم Beurer</h3>
                            <p class="text-[9px] text-clinic-muted line-clamp-1">شاشة ملونة LED سريعة</p>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between gap-1">
                        <div class="flex flex-col text-right" dir="rtl">
                            <span class="text-xs font-black text-clinic-primary whitespace-nowrap">650 ج.م</span>
                        </div>
                        <button type="button" data-nav="store_cart" class="w-8 h-8 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white flex items-center justify-center shadow-xs transition-colors cursor-pointer shrink-0">
                            <span class="material-symbols-outlined text-[17px]">add_shopping_cart</span>
                        </button>
                    </div>
                </div>

                <!-- 🛍️ منتج 4: شراب دوالي الساقين الطبي الضاغط -->
                <div data-nav="product_detail" class="bg-clinic-card rounded-2xl p-3 border border-clinic-border hover:border-clinic-primary/40 shadow-2xs space-y-2 flex flex-col justify-between cursor-pointer transition-all active:scale-98 group">
                    <div>
                        <div class="relative w-full h-24 bg-clinic-bg-subtle rounded-xl flex items-center justify-center overflow-hidden border border-clinic-border/60">
                            <span class="material-symbols-outlined text-[40px] text-indigo-500 group-hover:scale-110 transition-transform">accessibility_new</span>
                        </div>

                        <div class="mt-2 space-y-1">
                            <div class="flex items-center gap-1 text-[9px] text-amber-500 font-bold">
                                <span class="material-symbols-outlined text-[13px] fill">star</span>
                                <span>4.9 (41 تقييم)</span>
                            </div>
                            <h3 class="text-xs font-bold text-clinic-text leading-snug line-clamp-2">شراب دوالي طبي Class 2</h3>
                            <p class="text-[9px] text-clinic-muted line-clamp-1">تنشيط الدورة الدموية وتخفيف التورم</p>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between gap-1">
                        <div class="flex flex-col text-right" dir="rtl">
                            <span class="text-xs font-black text-clinic-primary whitespace-nowrap">580 ج.م</span>
                            <span class="text-[8px] text-clinic-muted line-through whitespace-nowrap">680 ج.م</span>
                        </div>
                        <button type="button" data-nav="store_cart" class="w-8 h-8 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white flex items-center justify-center shadow-xs transition-colors cursor-pointer shrink-0">
                            <span class="material-symbols-outlined text-[17px]">add_shopping_cart</span>
                        </button>
                    </div>
                </div>

            </div>

        </div>

        <!-- 🔹 5. Bottom Navigation Bar -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="home" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">home</span>
                <span class="text-[9px]">الرئيسية</span>
            </button>
            <button type="button" data-nav="appointments" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">calendar_month</span>
                <span class="text-[9px]">المواعيد</span>
            </button>
            <button type="button" data-nav="store_catalog" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px] fill">storefront</span>
                <span class="text-[9px]">المتجر</span>
            </button>
            <button type="button" data-nav="prescriptions" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">prescriptions</span>
                <span class="text-[9px]">الروشتات</span>
            </button>
            <button type="button" data-nav="profile" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">person</span>
                <span class="text-[9px]">حسابي</span>
            </button>
        </div>

    </div>
    `;
};
