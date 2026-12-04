/**
 * 📦 StoreOrderTrackingScreen Component for Storybook
 * شاشة تتبع شحنة وتوصيل طلبات متجر العيادة والمستلزمات
 */
export const createStoreOrderTrackingScreen = () => {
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
                <button type="button" data-nav="store_catalog" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">تتبع شحنة الطلب</h1>
                    <p class="text-[10px] text-clinic-muted font-mono" dir="ltr">Order #MED-89104</p>
                </div>
            </div>

            <!-- بادج حالة الطلب اللحظية -->
            <div class="px-2.5 py-1 rounded-xl bg-amber-500/10 text-amber-600 text-[9px] font-black flex items-center gap-1 border border-amber-500/20">
                <span class="w-2 h-2 rounded-full bg-amber-500 animate-ping"></span>
                <span>في الطريق</span>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Tracking Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">

            <!-- 🚚 1. كارت ملخص التوصيل والوقت المتوقع -->
            <div class="bg-gradient-to-l from-blue-700 via-indigo-600 to-clinic-primary text-white rounded-3xl p-4 shadow-md space-y-3 relative overflow-hidden">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-blue-100 block">الموعد المتوقع للتسليم:</span>
                        <h2 class="text-lg font-black mt-0.5">اليوم، خلال ساعتين</h2>
                        <p class="text-[10px] text-blue-100/90 mt-0.5">توصيل سريع من صيدلية فرع المعادي</p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-md flex items-center justify-center shrink-0 border border-white/30">
                        <span class="material-symbols-outlined text-[26px]">two_wheeler</span>
                    </div>
                </div>

                <!-- شريط المسافة والتقدم -->
                <div class="pt-2 border-t border-white/20 flex items-center justify-between text-[9px] text-blue-100">
                    <span>تم التجهيز • مع المندوب</span>
                    <span class="font-bold text-white">المسافة: 2.4 كم</span>
                </div>
            </div>

            <!-- 📍 2. الخط الزمني لتتبع الشحنة (Timeline) -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-4">
                <h3 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[18px] text-clinic-primary">timeline</span>
                    <span>مراحل تجهيز وتوصيل الشحنة:</span>
                </h3>

                <div class="space-y-3.5">
                    
                    <!-- مرحلة 1: تأكيد الطلب -->
                    <div class="flex items-start gap-3 text-xs">
                        <div class="w-7 h-7 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[10px] shrink-0 shadow-xs">
                            <span class="material-symbols-outlined text-[15px]">check</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between">
                                <strong class="text-clinic-text block text-[11px]">تم تأكيد الطلب وسداد الرسوم</strong>
                                <span class="text-[9px] text-clinic-muted font-mono" dir="ltr">09:30 AM</span>
                            </div>
                            <span class="text-[9px] text-clinic-muted block mt-0.5">الدفع ببطاقة فيزا • كود #AUTH-982</span>
                        </div>
                    </div>

                    <!-- مرحلة 2: التجهيز بالصيدلية -->
                    <div class="flex items-start gap-3 text-xs">
                        <div class="w-7 h-7 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[10px] shrink-0 shadow-xs">
                            <span class="material-symbols-outlined text-[15px]">check</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between">
                                <strong class="text-clinic-text block text-[11px]">فحص وتجهيز المنتجات بصيدلية العيادة</strong>
                                <span class="text-[9px] text-clinic-muted font-mono" dir="ltr">09:38 AM</span>
                            </div>
                            <span class="text-[9px] text-clinic-muted block mt-0.5">مراجعة شهادة الضمان والتغليف الطبي</span>
                        </div>
                    </div>

                    <!-- مرحلة 3: في الطريق مع المندوب -->
                    <div class="flex items-start gap-3 text-xs p-2.5 rounded-2xl bg-amber-500/10 border border-amber-500/20">
                        <div class="w-7 h-7 rounded-full bg-amber-500 text-white flex items-center justify-center text-[10px] shrink-0 shadow-xs animate-pulse">
                            <span class="material-symbols-outlined text-[15px]">local_shipping</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between">
                                <strong class="text-amber-700 dark:text-amber-400 font-black block text-[11px]">الشحنة في الطريق إلى عنوانك الآن</strong>
                                <span class="text-[9px] text-amber-600 font-bold font-mono" dir="ltr">الآن</span>
                            </div>
                            <span class="text-[9px] text-clinic-muted block mt-0.5">المندوب متوجه لشارع النصر بالمعادي</span>
                        </div>
                    </div>

                    <!-- مرحلة 4: التسليم النهائي -->
                    <div class="flex items-start gap-3 text-xs opacity-50">
                        <div class="w-7 h-7 rounded-full bg-clinic-border text-clinic-muted flex items-center justify-center text-[10px] shrink-0">
                            <span class="material-symbols-outlined text-[15px]">home</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between">
                                <strong class="text-clinic-text block text-[11px]">استلام الشحنة وتوقيع المريض</strong>
                                <span class="text-[9px] text-clinic-muted font-mono" dir="ltr">قريباً</span>
                            </div>
                            <span class="text-[9px] text-clinic-muted block mt-0.5">تسليم باب المنزل</span>
                        </div>
                    </div>

                </div>
            </div>

            <!-- 🛵 3. كارت بيانات مندوب التوصيل -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center font-bold shrink-0 border border-indigo-500/20">
                            <span class="material-symbols-outlined text-[24px]">delivery_dining</span>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs font-black text-clinic-text">كابتن / محمود رضا</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-emerald-500/10 text-emerald-600 text-[8px] font-bold">مندوب معتمد</span>
                            </div>
                            <p class="text-[10px] text-clinic-muted mt-0.5">أسطول توصيل عيادات د. أحمد خليل</p>
                        </div>
                    </div>
                </div>

                <!-- أزرار التواصل مع المندوب -->
                <div class="pt-2 border-t border-clinic-border/60 flex items-center gap-2">
                    <a href="tel:01000000000" class="flex-1 py-2 px-3 rounded-xl bg-clinic-primary text-white font-bold text-[11px] flex items-center justify-center gap-1.5 shadow-xs hover:bg-clinic-primary-hover transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[15px]">call</span>
                        <span>اتصال بالمندوب</span>
                    </a>
                    <button type="button" data-nav="chat" class="flex-1 py-2 px-3 rounded-xl bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 font-bold text-[11px] flex items-center justify-center gap-1.5 hover:bg-emerald-500 hover:text-white transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[15px]">chat</span>
                        <span>شات العيادة</span>
                    </button>
                </div>
            </div>

            <!-- 📦 4. ملخص المنتجات المشحونة -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2 text-xs">
                <span class="text-[11px] font-black text-clinic-text block">محتويات هذه الشحنة (2):</span>
                <div class="space-y-1.5 text-clinic-muted divide-y divide-clinic-border/40 text-[11px]">
                    <div class="flex items-center justify-between pt-1" dir="rtl">
                        <span>جهاز قياس ضغط Omron M3 (1 قطعة)</span>
                        <span class="font-bold text-clinic-text whitespace-nowrap">1,850 ج.م</span>
                    </div>
                    <div class="flex items-center justify-between pt-1.5" dir="rtl">
                        <span>أوميجا 3 كبد الحوت النرويجي (1 عبوة)</span>
                        <span class="font-bold text-clinic-text whitespace-nowrap">370 ج.م</span>
                    </div>
                </div>
            </div>

            <!-- زر العودة لمتجر العيادة -->
            <button type="button" data-nav="store_catalog" class="w-full py-3 px-4 rounded-2xl bg-clinic-card hover:bg-clinic-primary-light border border-clinic-border text-clinic-primary font-bold text-xs flex items-center justify-center gap-2 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">storefront</span>
                <span>تصفح المزيد من منتجات العيادة</span>
            </button>

        </div>

        <!-- 🔹 4. Bottom Navigation Bar -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="home" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">home</span>
                <span class="text-[9px]">الرئيسية</span>
            </button>
            <button type="button" data-nav="store_catalog" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px] fill">storefront</span>
                <span class="text-[9px]">المتجر</span>
            </button>
            <button type="button" data-nav="chat" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">chat</span>
                <span class="text-[9px]">المحادثة</span>
            </button>
            <button type="button" data-nav="profile" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">person</span>
                <span class="text-[9px]">حسابي</span>
            </button>
        </div>

    </div>
    `;
};
