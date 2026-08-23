/**
 * 📦 MedicationRefillRequestScreen Component for Storybook
 * شاشة طلب إعادة صرف وتوصيل الأدوية من الصيدلية (Screen 31)
 */
export const createMedicationRefillRequestScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">صرف وتوصيل العلاج</h1>
                    <p class="text-[10px] text-clinic-muted">توصيل الأدوية المعتمدة للمنزل</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">local_shipping</span>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-28 text-right">
            
            <!-- تنبيه الروشتة المعتمدة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-bold text-clinic-text">روشتة د. أحمد خليل سارية</h3>
                    <p class="text-[10px] text-clinic-muted mt-0.5">تاريخ الاعتماد: 15 أكتوبر 2026</p>
                </div>
                <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-success-light text-clinic-success border border-clinic-success/20">
                    معتمدة
                </span>
            </div>

            <!-- قائمة الأدوية للاختيار -->
            <div class="space-y-2">
                <h3 class="text-xs font-bold text-clinic-text px-1">اختر الأدوية المراد صرفها (شهر كامل)</h3>

                <!-- دواء 1 -->
                <div class="bg-clinic-card rounded-2xl border-2 border-clinic-primary/40 p-3.5 shadow-sm flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary fill">check_box</span>
                        <div class="text-right">
                            <h4 class="text-xs font-bold text-clinic-text">Concor 5mg (علبة 30 قرص)</h4>
                            <span class="text-[10px] text-clinic-muted">جرعة: قرص صباحاً بعد الإفطار</span>
                        </div>
                    </div>
                    <span class="font-mono text-xs font-bold text-clinic-text">78 ج.م</span>
                </div>

                <!-- دواء 2 -->
                <div class="bg-clinic-card rounded-2xl border-2 border-clinic-primary/40 p-3.5 shadow-sm flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-[20px] text-clinic-primary fill">check_box</span>
                        <div class="text-right">
                            <h4 class="text-xs font-bold text-clinic-text">Plavix 75mg (علبة 28 قرص)</h4>
                            <span class="text-[10px] text-clinic-muted">جرعة: قرص مساءً بعد العشاء</span>
                        </div>
                    </div>
                    <span class="font-mono text-xs font-bold text-clinic-text">205 ج.م</span>
                </div>
            </div>

            <!-- الصيدلية الشريكة الأقرب -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-2">
                <h4 class="text-xs font-bold text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">storefront</span>
                    الصيدلية الشريكة المنفذة
                </h4>
                <div class="bg-clinic-bg-subtle p-2.5 rounded-xl flex items-center justify-between text-xs">
                    <span class="text-[10px] text-clinic-success font-bold">توصيل خلال ساعتين</span>
                    <span class="font-bold text-clinic-text">صيدليات العزبي (فرع المعادي)</span>
                </div>
            </div>

            <!-- عنوان التوصيل -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-1.5">
                <div class="flex items-center justify-between">
                    <button type="button" class="text-xs text-clinic-primary font-bold hover:underline">تعديل</button>
                    <h4 class="text-xs font-bold text-clinic-text">عنوان التوصيل</h4>
                </div>
                <p class="text-[11px] text-clinic-muted">المعادي الجديدة، شارع النصر، عمارة 14، الدور 3</p>
            </div>

        </div>

        <!-- 🔹 Sticky Order Action Bar -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3 shadow-lg z-50">
            <button type="button" data-nav="prescriptions" class="w-full py-3 px-4 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-xs transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">shopping_bag</span>
                <span>تأكيد طلب العلاج (إجمالي 283 ج.م)</span>
            </button>
        </div>

    </div>
    `;
};
