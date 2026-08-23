/**
 * 📍 BranchLocatorMapScreen Component for Storybook
 * شاشة خريطة فروع العيادة وأوقات العمل والاتجاهات (Screen 22)
 */
export const createBranchLocatorMapScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">فروع العيادة والاتجاهات</h1>
                    <p class="text-[10px] text-clinic-muted">3 فروع تخصصية في القاهرة الكبرى</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">pin_drop</span>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-right">
            
            <!-- خريطة الفروع البصرية -->
            <div class="relative h-44 w-full rounded-2xl overflow-hidden border border-clinic-border shadow-sm">
                <img src="https://images.unsplash.com/photo-1524661135-423995f22d0b?w=600&auto=format&fit=crop&q=80" alt="Map View" class="w-full h-full object-cover" />
                <div class="absolute inset-0 bg-blue-900/20"></div>

                <!-- Pin 1: Maadi -->
                <div class="absolute top-1/2 left-1/3 -translate-x-1/2 -translate-y-1/2 bg-clinic-primary text-white text-[10px] font-bold px-2 py-1 rounded-xl shadow-lg flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px]">location_on</span>
                    فرع المعادي
                </div>

                <!-- Pin 2: Tagamoa -->
                <div class="absolute top-1/4 right-1/4 bg-slate-900/90 text-white text-[10px] font-bold px-2 py-1 rounded-xl shadow-lg flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px]">location_on</span>
                    فرع التجمع
                </div>
            </div>

            <!-- فرع 1: المعادي (الرئيسي) -->
            <div class="bg-clinic-card rounded-2xl p-4 border-2 border-clinic-primary/40 shadow-sm space-y-3">
                <div class="flex justify-between items-start">
                    <span class="inline-flex items-center text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-primary text-white">
                        الفرع الرئيسي
                    </span>
                    <div class="text-right">
                        <h3 class="text-xs font-bold text-clinic-text">فرع المعادي (شارع النصر)</h3>
                        <p class="text-[11px] text-clinic-muted mt-0.5">عمارة الأطباء، الدور الرابع، بجوار كارفور</p>
                    </div>
                </div>

                <div class="bg-clinic-bg-subtle p-2.5 rounded-xl space-y-1.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-clinic-muted">أيام العمل:</span>
                        <span class="font-bold text-clinic-text">السبت، الإثنين، الخميس (04:00 م - 10:00 م)</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-clinic-muted">هاتف الفرع:</span>
                        <span class="font-mono text-clinic-primary font-bold" dir="ltr">02 25170000</span>
                    </div>
                </div>

                <div class="flex items-center gap-2 text-xs pt-1">
                    <button type="button" class="flex-1 py-2 px-3 bg-clinic-primary text-white font-bold rounded-xl shadow-xs flex items-center justify-center gap-1 hover:bg-clinic-primary-hover cursor-pointer">
                        <span class="material-symbols-outlined text-[15px]">directions</span>
                        فتح الاتجاهات (GPS)
                    </button>
                    <button type="button" data-nav="booking" class="py-2 px-3 bg-clinic-bg-subtle border border-clinic-border text-clinic-text font-bold rounded-xl hover:bg-clinic-primary hover:text-white transition-all cursor-pointer">
                        حجز بالفرع
                    </button>
                </div>
            </div>

            <!-- فرع 2: التجمع الخامس -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-3">
                <div class="flex justify-between items-start">
                    <span class="inline-flex items-center text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-success-light text-clinic-success border border-clinic-success/20">
                        مفتوح اليوم
                    </span>
                    <div class="text-right">
                        <h3 class="text-xs font-bold text-clinic-text">فرع التجمع الخامس (عيادة 204)</h3>
                        <p class="text-[11px] text-clinic-muted mt-0.5">ميديكال سنتر 1، خلف المستشفى الجوي</p>
                    </div>
                </div>

                <div class="bg-clinic-bg-subtle p-2.5 rounded-xl space-y-1.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-clinic-muted">أيام العمل:</span>
                        <span class="font-bold text-clinic-text">الأحد، الثلاثاء (10:00 ص - 03:00 م)</span>
                    </div>
                </div>

                <div class="flex items-center gap-2 text-xs pt-1">
                    <button type="button" class="flex-1 py-2 px-3 bg-clinic-card border border-clinic-border text-clinic-primary font-bold rounded-xl flex items-center justify-center gap-1 hover:bg-clinic-primary hover:text-white cursor-pointer">
                        <span class="material-symbols-outlined text-[15px]">directions</span>
                        الاتجاهات
                    </button>
                    <button type="button" data-nav="booking" class="py-2 px-3 bg-clinic-bg-subtle border border-clinic-border text-clinic-text font-bold rounded-xl hover:bg-clinic-primary hover:text-white transition-all cursor-pointer">
                        حجز بالفرع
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
