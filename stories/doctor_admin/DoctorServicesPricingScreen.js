/**
 * 💰 DoctorServicesPricingScreen Component for Storybook
 * شاشة إدارة الخدمات والأسعار وباقات العيادة (Services, Pricing & Packages Hub)
 */
export const createDoctorServicesPricingScreen = () => {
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

        <!-- 🔹 2. Top Header Bar -->
        <header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <button type="button" data-nav="admin_dashboard" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">الخدمات والأسعار والباقات</h1>
                    <p class="text-[10px] text-clinic-muted">تسعير الكشوفات والفحوصات وتحديد المدة</p>
                </div>
            </div>

            <button type="button" class="px-2.5 py-1.5 rounded-xl bg-clinic-primary text-white text-xs font-bold flex items-center gap-1 shadow-xs cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">add_circle</span>
                <span>خدمة جديدة</span>
            </button>
        </header>

        <!-- 🔹 3. Scrollable Services Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3 pb-28 text-right">
            
            <!-- 🏷️ خدمة 1: كشف عيادة أول مرة -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 flex-1 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                            <span class="material-symbols-outlined text-[20px]">stethoscope</span>
                        </div>
                        <div class="truncate">
                            <h3 class="text-xs font-black text-clinic-text">كشف عيادة (أول مرة)</h3>
                            <span class="text-[10px] text-clinic-muted block truncate">فحص سريري شامل + رسم قلب مبدئي</span>
                        </div>
                    </div>

                    <div class="text-left shrink-0 min-w-[65px]">
                        <span class="text-xs font-black text-clinic-primary block font-mono whitespace-nowrap">450 ج.م</span>
                        <span class="text-[9px] text-clinic-muted block">20 دقيقة</span>
                    </div>
                </div>

                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-[10px]">
                    <span class="text-emerald-600 font-bold flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span>مفعلة للحجز أونلاين</span>
                    </span>
                    <button type="button" class="text-clinic-primary font-bold hover:underline">تعديل السعر والمدة</button>
                </div>
            </div>

            <!-- 🏷️ خدمة 2: استشارة متابعة وإعادة -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 flex-1 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center border border-indigo-500/20 shrink-0">
                            <span class="material-symbols-outlined text-[20px]">sync</span>
                        </div>
                        <div class="truncate">
                            <h3 class="text-xs font-black text-clinic-text">استشارة وإعادة كشف</h3>
                            <span class="text-[10px] text-clinic-muted block truncate">خلال 14 يوم من الكشف الأول</span>
                        </div>
                    </div>

                    <div class="text-left shrink-0 min-w-[65px]">
                        <span class="text-xs font-black text-indigo-600 block font-mono whitespace-nowrap">200 ج.م</span>
                        <span class="text-[9px] text-clinic-muted block">15 دقيقة</span>
                    </div>
                </div>

                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-[10px]">
                    <span class="text-emerald-600 font-bold flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span>مفعلة للحجز أونلاين</span>
                    </span>
                    <button type="button" class="text-clinic-primary font-bold hover:underline">تعديل السعر والمدة</button>
                </div>
            </div>

            <!-- 🏷️ خدمة 3: فحص إيكو على القلب (Echocardiogram) -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 flex-1 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-teal-500/10 text-teal-600 flex items-center justify-center border border-teal-500/20 shrink-0">
                            <span class="material-symbols-outlined text-[20px]">monitor_heart</span>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-xs font-black text-clinic-text leading-tight">أشعة إيكو على صمامات القلب</h3>
                            <span class="text-[10px] text-clinic-muted block truncate">تصوير دوبلر بالألوان ثلاثي الأبعاد</span>
                        </div>
                    </div>

                    <div class="text-left shrink-0 min-w-[65px]">
                        <span class="text-xs font-black text-teal-600 block font-mono whitespace-nowrap">750 ج.م</span>
                        <span class="text-[9px] text-clinic-muted block">30 دقيقة</span>
                    </div>
                </div>

                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-[10px]">
                    <span class="text-emerald-600 font-bold flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span>مفعلة للحجز أونلاين</span>
                    </span>
                    <button type="button" class="text-clinic-primary font-bold hover:underline">تعديل السعر والمدة</button>
                </div>
            </div>

            <!-- 🏷️ خدمة 4: كشف وزيارة منزلية -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 flex-1 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-600 flex items-center justify-center border border-amber-500/20 shrink-0">
                            <span class="material-symbols-outlined text-[20px]">home_health</span>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-xs font-black text-clinic-text">زيارة وكشف منزلي VIP</h3>
                            <span class="text-[10px] text-clinic-muted block truncate">فحص الطبيب والممرض بجهاز متنقل</span>
                        </div>
                    </div>

                    <div class="text-left shrink-0 min-w-[65px]">
                        <span class="text-xs font-black text-amber-600 block font-mono whitespace-nowrap">1,200 ج.م</span>
                        <span class="text-[9px] text-clinic-muted block">45 دقيقة</span>
                    </div>
                </div>

                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between text-[10px]">
                    <span class="text-emerald-600 font-bold flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span>مفعلة للحجز أونلاين</span>
                    </span>
                    <button type="button" class="text-clinic-primary font-bold hover:underline">تعديل السعر والمدة</button>
                </div>
            </div>

            <!-- 🎁 باقة شاملة: باقة الاطمئنان على صحة القلب -->
            <div class="bg-gradient-to-l from-purple-500/10 to-indigo-500/10 rounded-2xl p-3.5 border border-purple-500/30 shadow-2xs space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 flex-1 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-purple-500 text-white flex items-center justify-center shadow-xs shrink-0">
                            <span class="material-symbols-outlined text-[20px]">featured_seasonal_and_gifts</span>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs font-black text-clinic-text truncate">باقة القلب الشاملة VIP</h3>
                                <span class="px-1.5 py-0.2 rounded-md bg-purple-500 text-white text-[8px] font-bold shrink-0">باقة مميزة</span>
                            </div>
                            <span class="text-[10px] text-clinic-muted block truncate">كشف + إيكو + رسم قلب + تحليل دهون</span>
                        </div>
                    </div>

                    <div class="text-left shrink-0 min-w-[65px]">
                        <span class="text-xs font-black text-purple-600 block font-mono whitespace-nowrap">1,500 ج.م</span>
                        <span class="text-[8px] text-clinic-muted line-through whitespace-nowrap block">1,900 ج.م</span>
                    </div>
                </div>

                <div class="pt-2 border-t border-purple-500/20 flex items-center justify-between text-[10px]">
                    <span class="text-purple-600 font-bold">وفر 400 ج.م للمريض</span>
                    <button type="button" class="text-purple-600 font-bold hover:underline">تعديل مكونات الباقة</button>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Sticky Bottom Save -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3.5 z-40 shadow-lg">
            <button type="button" data-nav="admin_dashboard" class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                <span>تحديث قائمة الأسعار والخدمات</span>
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
            </button>
        </div>

    </div>
    `;
};
