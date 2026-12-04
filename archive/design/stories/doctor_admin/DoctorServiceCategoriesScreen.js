/**
 * 🏷️ DoctorServiceCategoriesScreen Component for Storybook
 * شاشة تصنيفات الخدمات الطبية بالعيادة (Service Categories Hub)
 */
export const createDoctorServiceCategoriesScreen = () => {
    return `
    <!-- 📱 Real Mobile Simulator Frame -->
    <div class="relative w-[390px] h-[844px] bg-clinic-bg rounded-[44px] shadow-[0_25px_70px_rgba(0,0,0,0.4)] border-[10px] border-slate-800 flex flex-col overflow-hidden text-clinic-text font-cairo select-none text-right">
        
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
                <button type="button" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">تصنيفات الخدمات</h1>
                    <p class="text-[10px] text-clinic-muted">تنظيم وتصنيف الخدمات الطبية بالعيادة</p>
                </div>
            </div>

            <button type="button" class="px-2.5 py-1.5 rounded-xl bg-clinic-primary text-white text-xs font-bold flex items-center gap-1 shadow-xs cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">add_circle</span>
                <span>إضافة تصنيف</span>
            </button>
        </header>

        <!-- 🔹 3. Search Bar -->
        <div class="px-4 py-2.5 bg-clinic-card/50 border-b border-clinic-border/40 flex-shrink-0">
            <div class="relative">
                <input type="text" placeholder="ابحث باسم تصنيف الخدمة..." class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl pl-3 pr-8 py-1.5 text-[11px] font-medium text-clinic-text focus:outline-none focus:border-clinic-primary text-right" />
                <span class="material-symbols-outlined text-clinic-muted text-[16px] absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none">search</span>
            </div>
        </div>

        <!-- 🔹 4. Scrollable Categories Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3 pb-28 text-right">
            
            <!-- Category Card 1 -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all text-right">
                <div class="flex items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">medical_services</span>
                        </div>
                        <div class="space-y-0.5">
                            <h4 class="text-xs font-black text-clinic-text leading-tight">كشوفات واستشارات عامة</h4>
                            <div class="flex items-center gap-2 text-[10px]">
                                <span class="text-emerald-600 font-bold flex items-center gap-0.5">
                                    <span class="material-symbols-outlined text-[13px]">check_circle</span>
                                    <span>4 خدمات مرتبطة</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 text-[10px]">
                        <button type="button" class="text-clinic-primary px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 border border-clinic-primary/20 cursor-pointer">
                            <span class="material-symbols-outlined text-[14px]">edit</span>
                            <span>تعديل</span>
                        </button>
                        <button type="button" class="text-rose-500 px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 border border-rose-500/20 cursor-pointer">
                            <span class="material-symbols-outlined text-[14px]">delete</span>
                            <span>حذف</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Category Card 2 -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all text-right">
                <div class="flex items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">medical_services</span>
                        </div>
                        <div class="space-y-0.5">
                            <h4 class="text-xs font-black text-clinic-text leading-tight">عمليات صغرى وتدخلات جراحية</h4>
                            <div class="flex items-center gap-2 text-[10px]">
                                <span class="text-emerald-600 font-bold flex items-center gap-0.5">
                                    <span class="material-symbols-outlined text-[13px]">check_circle</span>
                                    <span>2 خدمات مرتبطة</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 text-[10px]">
                        <button type="button" class="text-clinic-primary px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 border border-clinic-primary/20 cursor-pointer">
                            <span class="material-symbols-outlined text-[14px]">edit</span>
                            <span>تعديل</span>
                        </button>
                        <button type="button" class="text-rose-500 px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 border border-rose-500/20 cursor-pointer">
                            <span class="material-symbols-outlined text-[14px]">delete</span>
                            <span>حذف</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Category Card 3 -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all text-right">
                <div class="flex items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">medical_services</span>
                        </div>
                        <div class="space-y-0.5">
                            <h4 class="text-xs font-black text-clinic-text leading-tight">فحوصات وأشعة تشخيصية</h4>
                            <div class="flex items-center gap-2 text-[10px]">
                                <span class="text-clinic-muted font-medium flex items-center gap-0.5">
                                    <span class="material-symbols-outlined text-[13px]">info</span>
                                    <span>لا توجد خدمات مرتبطة بعد</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 text-[10px]">
                        <button type="button" class="text-clinic-primary px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 border border-clinic-primary/20 cursor-pointer">
                            <span class="material-symbols-outlined text-[14px]">edit</span>
                            <span>تعديل</span>
                        </button>
                        <button type="button" class="text-rose-500 px-2.5 py-1 rounded-xl font-bold flex items-center gap-1 border border-rose-500/20 cursor-pointer">
                            <span class="material-symbols-outlined text-[14px]">delete</span>
                            <span>حذف</span>
                        </button>
                    </div>
                </div>
            </div>

        </div>

        <!-- 🔹 5. Bottom Navigation Bar -->
        <nav class="absolute bottom-0 left-0 right-0 h-20 bg-clinic-card/90 backdrop-blur-md border-t border-clinic-border/60 flex items-center justify-around px-2 z-40">
            <div class="flex flex-col items-center justify-center gap-1 text-clinic-muted cursor-pointer">
                <span class="material-symbols-outlined text-[22px]">dashboard</span>
                <span class="text-[10px] font-bold">الرئيسية</span>
            </div>
            <div class="flex flex-col items-center justify-center gap-1 text-clinic-muted cursor-pointer">
                <span class="material-symbols-outlined text-[22px]">folder_shared</span>
                <span class="text-[10px] font-bold">المرضى</span>
            </div>
            <div class="flex flex-col items-center justify-center gap-1 text-clinic-primary cursor-pointer">
                <span class="material-symbols-outlined text-[22px]">category</span>
                <span class="text-[10px] font-bold">التصنيفات</span>
            </div>
            <div class="flex flex-col items-center justify-center gap-1 text-clinic-muted cursor-pointer">
                <span class="material-symbols-outlined text-[22px]">settings</span>
                <span class="text-[10px] font-bold">الإعدادات</span>
            </div>
        </nav>
    </div>
    `;
};
