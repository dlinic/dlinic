/**
 * 🏥 ClinicServicesScreen Component for Storybook
 * شاشة دليل خدمات وباقات العيادة الطبية (Screen 16)
 */
export const createClinicServicesScreen = ({
    selectedCategory = 'all'
} = {}) => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">خدمات وباقات العيادة</h1>
                    <p class="text-[10px] text-clinic-muted">رعاية القلب والأوعية الدموية المتخصصة</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">medical_services</span>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-right">
            
            <!-- خدمة 1: كشف استشاري ورسم قلب -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-3 transition-all hover:shadow-md">
                <div class="flex justify-between items-start">
                    <div class="text-left">
                        <span class="text-sm font-black text-clinic-primary font-mono block">400 ج.م</span>
                        <span class="text-[9px] text-clinic-muted">مدة الكشف: 25 دقيقة</span>
                    </div>
                    <div class="text-right">
                        <h3 class="text-xs font-bold text-clinic-text">كشف استشاري + رسم قلب (ECG)</h3>
                        <p class="text-[11px] text-clinic-muted mt-0.5">فحص سريري شامل وتخطيط كهربائي للقلب</p>
                    </div>
                </div>

                <div class="bg-clinic-bg-subtle p-2.5 rounded-xl flex items-center justify-between text-xs">
                    <span class="text-clinic-muted flex items-center gap-1 text-[11px]">
                        <span class="material-symbols-outlined text-[14px] text-clinic-primary">check_circle</span>
                        يشمل قياس الضغط ونسبة الأكسجين
                    </span>
                    <button type="button" data-nav="booking" class="px-3 py-1.5 bg-clinic-primary text-white text-xs font-bold rounded-xl shadow-xs hover:bg-clinic-primary-hover transition-colors cursor-pointer">
                        حجز موعد
                    </button>
                </div>
            </div>

            <!-- خدمة 2: إيكو القلب (Echocardiography) -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-3 transition-all hover:shadow-md">
                <div class="flex justify-between items-start">
                    <div class="text-left">
                        <span class="text-sm font-black text-clinic-primary font-mono block">650 ج.م</span>
                        <span class="text-[9px] text-clinic-muted">مدة الفحص: 30 دقيقة</span>
                    </div>
                    <div class="text-right">
                        <h3 class="text-xs font-bold text-clinic-text">موجات صوتية على القلب (إيكو دقيق)</h3>
                        <p class="text-[11px] text-clinic-muted mt-0.5">تقييم صمامات القلب وكفاءة عضلة القلب (EF)</p>
                    </div>
                </div>

                <div class="bg-clinic-bg-subtle p-2.5 rounded-xl flex items-center justify-between text-xs">
                    <span class="text-clinic-muted flex items-center gap-1 text-[11px]">
                        <span class="material-symbols-outlined text-[14px] text-clinic-accent">check_circle</span>
                        تقرير مفصل فوري وصور ملونة
                    </span>
                    <button type="button" data-nav="booking" class="px-3 py-1.5 bg-clinic-primary text-white text-xs font-bold rounded-xl shadow-xs hover:bg-clinic-primary-hover transition-colors cursor-pointer">
                        حجز موعد
                    </button>
                </div>
            </div>

            <!-- خدمة 3: هولتر مراقبة النبض 48 ساعة -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-3 transition-all hover:shadow-md">
                <div class="flex justify-between items-start">
                    <div class="text-left">
                        <span class="text-sm font-black text-clinic-primary font-mono block">850 ج.م</span>
                        <span class="text-[9px] text-clinic-muted">تسجيل متواصل 48 ساعة</span>
                    </div>
                    <div class="text-right">
                        <h3 class="text-xs font-bold text-clinic-text">جهاز هولتر لمراقبة النبض (Holter ECG)</h3>
                        <p class="text-[11px] text-clinic-muted mt-0.5">كشف الخفقان واضطرابات النبض المتقطعة</p>
                    </div>
                </div>

                <div class="bg-clinic-bg-subtle p-2.5 rounded-xl flex items-center justify-between text-xs">
                    <span class="text-clinic-muted flex items-center gap-1 text-[11px]">
                        <span class="material-symbols-outlined text-[14px] text-clinic-primary">check_circle</span>
                        تركيب ومتابعة بالعيادة والمنزل
                    </span>
                    <button type="button" data-nav="booking" class="px-3 py-1.5 bg-clinic-primary text-white text-xs font-bold rounded-xl shadow-xs hover:bg-clinic-primary-hover transition-colors cursor-pointer">
                        حجز موعد
                    </button>
                </div>
            </div>

            <!-- باقة 4: باقة الاطمئنان الشاملة للقلب (Cardio Checkup Package) -->
            <div class="bg-clinic-card rounded-2xl border-2 border-clinic-primary/40 p-4 shadow-sm space-y-3 relative overflow-hidden">
                <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full bg-clinic-primary text-white text-[9px] font-bold">
                    الأكثر طلباً ⭐
                </span>

                <div class="text-right pt-2">
                    <h3 class="text-xs font-black text-clinic-text">باقة الاطمئنان الشاملة لصحة القلب</h3>
                    <p class="text-[11px] text-clinic-muted mt-0.5">كشف استشاري + إيكو + رسم قلب + تحاليل الدهون والسكر</p>
                </div>

                <div class="bg-clinic-bg-subtle p-2.5 rounded-xl flex items-center justify-between">
                    <div>
                        <span class="text-xs font-black text-clinic-primary font-mono block">1,200 ج.م</span>
                        <span class="text-[9px] text-clinic-muted line-through">1,550 ج.م</span>
                    </div>
                    <button type="button" data-nav="booking" class="px-4 py-2 bg-clinic-primary text-white text-xs font-bold rounded-xl shadow-xs hover:bg-clinic-primary-hover transition-colors cursor-pointer">
                        حجز الباقة
                    </button>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Bottom Navigation Bar -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="home" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px] fill">home</span>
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
            <button type="button" data-nav="profile" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">person</span>
                <span class="text-[9px]">حسابي</span>
            </button>
        </div>

    </div>
    `;
};
