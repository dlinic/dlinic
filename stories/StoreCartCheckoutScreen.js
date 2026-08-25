/**
 * 🛒 StoreCartCheckoutScreen Component for Storybook
 * شاشة سلة المشتريات وإتمام الطلب والدفع لمتجر العيادة
 */
export const createStoreCartCheckoutScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">سلة المشتريات والدفع</h1>
                    <p class="text-[10px] text-clinic-muted">2 منتج في السلة</p>
                </div>
            </div>

            <button type="button" class="text-[10px] text-rose-500 font-bold hover:underline cursor-pointer">
                تفريغ
            </button>
        </header>

        <!-- 🔹 3. Scrollable Cart & Checkout Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-right">

            <!-- 🛍️ 1. قائمة عناصر السلة -->
            <div class="space-y-2.5">
                <span class="text-xs font-black text-clinic-primary block flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">shopping_cart</span>
                    <span>المنتجات المحددة:</span>
                </span>

                <!-- عنصر 1: جهاز ضغط أومرون -->
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-11 h-11 rounded-xl bg-blue-500/10 text-clinic-primary flex items-center justify-center font-bold shrink-0">
                            <span class="material-symbols-outlined text-[22px]">medical_information</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="text-[11px] font-bold text-clinic-text leading-snug">جهاز ضغط ديجيتال Omron M3</h3>
                            <span class="text-[10px] text-clinic-muted block font-mono mt-0.5">1,850 ج.م للقطعة</span>
                        </div>
                        <!-- عداد الكمية -->
                        <div class="flex items-center gap-1.5 bg-clinic-bg-subtle rounded-xl p-1 border border-clinic-border shrink-0">
                            <button class="w-5 h-5 rounded-lg bg-clinic-card text-clinic-text flex items-center justify-center font-bold hover:bg-clinic-primary hover:text-white transition-colors cursor-pointer text-xs">−</button>
                            <span class="text-xs font-bold font-mono px-1">1</span>
                            <button class="w-5 h-5 rounded-lg bg-clinic-card text-clinic-text flex items-center justify-center font-bold hover:bg-clinic-primary hover:text-white transition-colors cursor-pointer text-xs">+</button>
                        </div>
                    </div>
                </div>

                <!-- عنصر 2: أوميجا 3 -->
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-11 h-11 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center font-bold shrink-0">
                            <span class="material-symbols-outlined text-[22px]">vaccines</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="text-[11px] font-bold text-clinic-text leading-snug">أوميجا 3 كبد الحوت النرويجي</h3>
                            <span class="text-[10px] text-clinic-muted block font-mono mt-0.5">420 ج.م للقطعة</span>
                        </div>
                        <div class="flex items-center gap-1.5 bg-clinic-bg-subtle rounded-xl p-1 border border-clinic-border shrink-0">
                            <button class="w-5 h-5 rounded-lg bg-clinic-card text-clinic-text flex items-center justify-center font-bold hover:bg-clinic-primary hover:text-white transition-colors cursor-pointer text-xs">−</button>
                            <span class="text-xs font-bold font-mono px-1">1</span>
                            <button class="w-5 h-5 rounded-lg bg-clinic-card text-clinic-text flex items-center justify-center font-bold hover:bg-clinic-primary hover:text-white transition-colors cursor-pointer text-xs">+</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 📍 2. عنوان التوصيل المختار -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-primary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">location_on</span>
                        <span>عنوان التوصيل:</span>
                    </span>
                    <button class="text-[10px] text-clinic-primary font-bold hover:underline">تغيير</button>
                </div>
                <div class="bg-clinic-bg-subtle rounded-xl p-2.5 border border-clinic-border text-[11px] flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-clinic-primary/10 text-clinic-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[18px]">home</span>
                    </div>
                    <div>
                        <strong class="text-clinic-text block">المنزل: المعادي الجديدة، شارع النصر</strong>
                        <span class="text-[9px] text-clinic-muted block mt-0.5">عمارة 14، الدور الرابع، شقة 8 • هاتف: 01098765432</span>
                    </div>
                </div>
            </div>

            <!-- 🏷️ 3. كوبون الخصم الترويجي -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2">
                <span class="text-xs font-black text-clinic-primary block flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">local_offer</span>
                    <span>كوبون خصم العيادة:</span>
                </span>
                <div class="flex items-center gap-2">
                    <div class="relative flex-1">
                        <input type="text" value="HEART2026" class="w-full bg-clinic-bg-subtle border border-emerald-500/50 rounded-xl py-2 px-3 text-xs font-mono font-bold text-emerald-600 focus:outline-none uppercase" placeholder="أدخل كود الخصم...">
                        <span class="material-symbols-outlined absolute left-2.5 top-2 text-[16px] text-emerald-600">check_circle</span>
                    </div>
                    <button type="button" class="px-3 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold shrink-0">
                        مطبق ✅
                    </button>
                </div>
            </div>

            <!-- 💳 4. طريقة الدفع -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                <span class="text-xs font-black text-clinic-primary block flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">credit_card</span>
                    <span>طريقة السداد:</span>
                </span>

                <div class="grid grid-cols-3 gap-2">
                    <div class="p-2.5 rounded-xl border-2 border-clinic-primary bg-clinic-primary/[0.04] text-center cursor-pointer space-y-1">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary">credit_card</span>
                        <span class="text-[10px] font-bold text-clinic-text block">بطاقة بنكية</span>
                    </div>
                    <div class="p-2.5 rounded-xl border border-clinic-border bg-clinic-card text-center cursor-pointer space-y-1 opacity-70 hover:opacity-100">
                        <span class="material-symbols-outlined text-[20px] text-rose-500">account_balance_wallet</span>
                        <span class="text-[10px] font-bold text-clinic-text block">محافظ كاش</span>
                    </div>
                    <div class="p-2.5 rounded-xl border border-clinic-border bg-clinic-card text-center cursor-pointer space-y-1 opacity-70 hover:opacity-100">
                        <span class="material-symbols-outlined text-[20px] text-emerald-600">payments</span>
                        <span class="text-[10px] font-bold text-clinic-text block">عند الاستلام</span>
                    </div>
                </div>
            </div>

            <!-- 💰 5. ملخص الفاتورة النهائية -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2 text-xs">
                <div class="flex items-center justify-between text-clinic-muted">
                    <span>مجموع المنتجات (2):</span>
                    <span class="font-mono font-bold text-clinic-text" dir="ltr">2,270.00 EGP</span>
                </div>
                <div class="flex items-center justify-between text-clinic-muted">
                    <span>رسوم التوصيل السريع:</span>
                    <span class="font-bold text-emerald-600">مجاناً (عرض العيادة)</span>
                </div>
                <div class="flex items-center justify-between text-emerald-600">
                    <span>خصم كوبون (HEART2026):</span>
                    <span class="font-mono font-bold" dir="ltr">- 50.00 EGP</span>
                </div>

                <div class="pt-2 border-t border-clinic-border flex items-center justify-between">
                    <span class="font-black text-clinic-text">الإجمالي النهائي المطلوب:</span>
                    <span class="text-sm font-black text-clinic-primary font-mono" dir="ltr">2,220.00 EGP</span>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Bottom Sticky Checkout Button -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3 flex flex-col gap-2 flex-shrink-0 z-40">
            <button type="button" data-nav="order_tracking" class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-98 text-white font-black text-xs flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">lock</span>
                <span>تأكيد الطلب والدفع الآن (2,220 ج.م)</span>
            </button>
        </div>

    </div>
    `;
};
