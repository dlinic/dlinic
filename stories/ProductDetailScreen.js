/**
 * 🔍 ProductDetailScreen Component for Storybook
 * شاشة تفاصيل المنتج الطبي وتوصية الطبيب والمواصفات
 */
export const createProductDetailScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">تفاصيل المنتج الطبي</h1>
                    <p class="text-[10px] text-clinic-muted font-mono" dir="ltr">Omron Healthcare Co.</p>
                </div>
            </div>

            <!-- زر المفضلة ومشاركة -->
            <div class="flex items-center gap-1.5">
                <button type="button" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-rose-500 hover:bg-rose-50 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">favorite</span>
                </button>
                <button type="button" data-nav="store_cart" class="relative w-9 h-9 rounded-xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/20 flex items-center justify-center cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">shopping_bag</span>
                    <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-rose-500 text-white text-[9px] font-black flex items-center justify-center font-mono">2</span>
                </button>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Product Details Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">

            <!-- 🖼️ معرض صورة المنتج الكبيرة -->
            <div class="relative w-full h-52 bg-gradient-to-b from-clinic-bg-subtle to-clinic-card rounded-3xl border border-clinic-border flex items-center justify-center overflow-hidden shadow-2xs">
                <span class="material-symbols-outlined text-[80px] text-clinic-primary">medical_information</span>
                
                <!-- بادج التوصية الطبية الرسمي -->
                <div class="absolute top-3 right-3 px-3 py-1 rounded-xl bg-emerald-500 text-white text-[10px] font-black flex items-center gap-1 shadow-md shadow-emerald-500/20">
                    <span class="material-symbols-outlined text-[14px]">verified</span>
                    <span>معتمد من د. أحمد خليل</span>
                </div>

                <!-- نقاط الصور -->
                <div class="absolute bottom-3 flex items-center gap-1.5">
                    <span class="w-5 h-1.5 rounded-full bg-clinic-primary"></span>
                    <span class="w-1.5 h-1.5 rounded-full bg-clinic-border"></span>
                    <span class="w-1.5 h-1.5 rounded-full bg-clinic-border"></span>
                </div>
            </div>

            <!-- معلومات السعر والتقييم -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex-1 min-w-0">
                        <h2 class="text-sm font-black text-clinic-text leading-snug">جهاز قياس ضغط الدم ديجيتال Omron M3</h2>
                        <span class="text-[10px] text-clinic-muted block mt-0.5 font-mono" dir="ltr">Model: HEM-7154-E • Japan</span>
                    </div>

                    <!-- السعر -->
                    <div class="text-left shrink-0" dir="rtl">
                        <span class="text-sm font-black text-clinic-primary block whitespace-nowrap">1,850 ج.م</span>
                        <span class="text-[9px] text-clinic-muted line-through block whitespace-nowrap">2,100 ج.م</span>
                    </div>
                </div>

                <!-- شريط التقييم والمبيعات -->
                <div class="flex items-center justify-between pt-2 border-t border-clinic-border/60 text-xs">
                    <div class="flex items-center gap-1 text-amber-500 font-bold">
                        <span class="material-symbols-outlined text-[16px] fill">star</span>
                        <span>4.9</span>
                        <span class="text-clinic-muted font-normal">(84 تقييم)</span>
                    </div>
                    <div class="flex items-center gap-1 text-emerald-600 font-bold text-[11px]">
                        <span class="material-symbols-outlined text-[14px]">inventory_2</span>
                        <span class="whitespace-nowrap">متوفر بمخزون العيادة ✅</span>
                    </div>
                </div>
            </div>

            <!-- 👨‍⚕️ كارت توصية الطبيب المباشرة (Clinical Endorsement) -->
            <div class="bg-gradient-to-l from-emerald-500/10 via-teal-500/5 to-transparent border border-emerald-500/30 rounded-3xl p-4 space-y-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/20 text-emerald-600 flex items-center justify-center font-bold shrink-0">
                        <span class="material-symbols-outlined text-[20px]">stethoscope</span>
                    </div>
                    <div>
                        <h3 class="text-xs font-black text-emerald-700 dark:text-emerald-400">توصية د. أحمد خليل الطبية:</h3>
                        <p class="text-[9px] text-clinic-muted">استشاري أمراض القلب وقسطرة الشرايين</p>
                    </div>
                </div>
                <p class="text-[11px] text-clinic-text leading-relaxed pt-1">
                    "أنصح جميع مرضى الضغط والشرايين باستخدام هذا الجهاز تحديداً لدقته العالية في كشف التذبذب النبضي (Arrhythmia) وسهولة حفظ القراءات اليومية لمراجعتها أثناء الكشف."
                </p>
            </div>

            <!-- المواصفات والمميزات -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <h3 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[18px] text-clinic-primary">check_circle</span>
                    <span>المواصفات والضمان:</span>
                </h3>

                <ul class="space-y-2 text-[11px] text-clinic-muted divide-y divide-clinic-border/50">
                    <li class="pt-1 flex items-center justify-between">
                        <span>الذاكرة الداخلية:</span>
                        <strong class="text-clinic-text">تتسع لـ 60 قراءة لمستخدمين اثنين</strong>
                    </li>
                    <li class="pt-2 flex items-center justify-between">
                        <span>نوع الكف (Cuff):</span>
                        <strong class="text-clinic-text">كف مريح ذكي مقاس 22 - 42 سم</strong>
                    </li>
                    <li class="pt-2 flex items-center justify-between">
                        <span>كشف عدم انتظام النبض:</span>
                        <strong class="text-emerald-600 font-bold">مدعوم مع تنبيه صوتي ومرئي</strong>
                    </li>
                    <li class="pt-2 flex items-center justify-between">
                        <span>فترة الضمان:</span>
                        <strong class="text-clinic-primary font-bold">3 سنوات ضمان استبدال معتمد</strong>
                    </li>
                </ul>
            </div>

            <!-- معلومات الشحن والتوصيل -->
            <div class="p-3.5 rounded-2xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-between text-xs">
                <div class="flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-[20px] text-clinic-primary">local_shipping</span>
                    <div>
                        <span class="font-bold text-clinic-text block text-[11px]">توصيل سريع لباب المنزل</span>
                        <span class="text-[9px] text-clinic-muted block">خلال 24-48 ساعة في القاهرة والجيزة</span>
                    </div>
                </div>
                <span class="text-emerald-600 font-black text-[10px]">شحن مجاني</span>
            </div>

        </div>

        <!-- 🔹 4. Bottom Sticky Action Bar -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3 flex items-center gap-2.5 flex-shrink-0 z-40">
            <!-- زر إضافة للسلة -->
            <button type="button" data-nav="store_cart" class="flex-1 py-3 px-3 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-primary-light border border-clinic-border text-clinic-primary font-black text-xs flex items-center justify-center gap-1.5 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">add_shopping_cart</span>
                <span>إضافة للسلة</span>
            </button>

            <!-- زر الشراء الفوري -->
            <button type="button" data-nav="store_cart" class="flex-1 py-3 px-3 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-98 text-white font-black text-xs flex items-center justify-center gap-1.5 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">bolt</span>
                <span>شراء فوري الآن</span>
            </button>
        </div>

    </div>
    `;
};
