<div id="tab-panel-branches" class="doctor-tab-panel p-4 sm:p-5 pb-28 space-y-4 text-right hidden">
    <!-- Header -->
    <div class="flex items-center justify-between pb-1">
        <div>
            <h2 class="text-xs font-black text-[#12233F]">فروع العيادة ومواعيد العمل</h2>
            <p class="text-[10px] text-[#64748B]">اختر الفرع الأقرب إليك لمطالعة أوقات وساعات الكشف المتاحة</p>
        </div>
        <span class="px-2.5 py-1 rounded-full bg-[#EBF5FD] text-[#0875D1] text-[10px] font-bold border border-[#DCEFFF]">
            2 فرع متاح
        </span>
    </div>

    <!-- Branch 1: Maadi (Main) -->
    <div class="bg-white rounded-[24px] p-4 sm:p-5 border border-slate-100 shadow-2xs space-y-3.5">
        <!-- Branch Header -->
        <div class="flex items-start justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-blue-50 text-[#0875D1] flex items-center justify-center shrink-0 border border-blue-100 shadow-2xs">
                    <span class="material-symbols-outlined text-[20px]">domain</span>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-black text-[#12233F]">فرع المعادي</h3>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-600 text-[9px] font-black border border-emerald-100 flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            متاح اليوم
                        </span>
                    </div>
                    <p class="text-[10px] text-[#64748B] mt-0.5">المقر الرئيسي للعيادة</p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-[#EBF5FD] text-[#0875D1] text-[10px] font-bold border border-[#DCEFFF]">
                الرئيسي
            </span>
        </div>

        <!-- Address Card (Full text, no truncation) -->
        <div class="flex items-start gap-2.5 p-3 rounded-2xl bg-[#F8FAFC] border border-slate-100">
            <div class="w-7 h-7 rounded-xl bg-blue-50 text-[#0875D1] flex items-center justify-center shrink-0 border border-blue-100/60">
                <span class="material-symbols-outlined text-[16px]">location_on</span>
            </div>
            <div class="flex-1 min-w-0">
                <span class="text-[10px] text-[#64748B] font-bold block">عنوان الفرع:</span>
                <span class="text-xs font-bold text-[#12233F] leading-relaxed block">أبراج النيل، شارع النصر، المعادي، القاهرة</span>
            </div>
        </div>

        <!-- Schedule Section: Vertical Cards matching Specialties style -->
        <div class="space-y-2 pt-0.5">
            <div class="flex items-center justify-between pb-1 text-xs">
                <span class="font-black text-[#12233F] flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-[#0875D1]">calendar_month</span>
                    <span>مواعيد وساعات الكشف</span>
                </span>
                <span class="text-[10px] text-[#0875D1] font-bold bg-[#EBF5FD] px-2 py-0.5 rounded-md border border-[#DCEFFF]">5 أيام أسبوعياً</span>
            </div>

            <div class="space-y-2">
                <!-- Day 1: Saturday -->
                <div class="p-2.5 sm:p-3 rounded-2xl bg-[#F8FAFC] hover:bg-[#F0F7FD] border border-slate-100 transition-all flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-blue-50 text-[#0875D1] flex items-center justify-center shrink-0 shadow-2xs border border-blue-100/60">
                            <span class="material-symbols-outlined text-[17px]">event_available</span>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-[#12233F]">السبت</h4>
                            <p class="text-[10px] text-[#64748B] mt-0.5">فترة مسائية</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-white border border-[#DCEFFF] text-[#0875D1] text-[11px] font-black font-mono shadow-2xs" dir="rtl">
                        05:00 م - 10:00 م
                    </span>
                </div>

                <!-- Day 2: Sunday -->
                <div class="p-2.5 sm:p-3 rounded-2xl bg-[#F8FAFC] hover:bg-[#F0F7FD] border border-slate-100 transition-all flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-teal-50 text-[#00A6B5] flex items-center justify-center shrink-0 shadow-2xs border border-teal-100/60">
                            <span class="material-symbols-outlined text-[17px]">event_available</span>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-[#12233F]">الأحد</h4>
                            <p class="text-[10px] text-[#64748B] mt-0.5">فترة مسائية</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-white border border-[#DCEFFF] text-[#0875D1] text-[11px] font-black font-mono shadow-2xs" dir="rtl">
                        06:00 م - 10:00 م
                    </span>
                </div>

                <!-- Day 3: Monday -->
                <div class="p-2.5 sm:p-3 rounded-2xl bg-[#F8FAFC] hover:bg-[#F0F7FD] border border-slate-100 transition-all flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-blue-50 text-[#0875D1] flex items-center justify-center shrink-0 shadow-2xs border border-blue-100/60">
                            <span class="material-symbols-outlined text-[17px]">event_available</span>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-[#12233F]">الإثنين</h4>
                            <p class="text-[10px] text-[#64748B] mt-0.5">فترة مسائية</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-white border border-[#DCEFFF] text-[#0875D1] text-[11px] font-black font-mono shadow-2xs" dir="rtl">
                        05:00 م - 09:00 م
                    </span>
                </div>

                <!-- Day 4: Tuesday -->
                <div class="p-2.5 sm:p-3 rounded-2xl bg-[#F8FAFC] hover:bg-[#F0F7FD] border border-slate-100 transition-all flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-teal-50 text-[#00A6B5] flex items-center justify-center shrink-0 shadow-2xs border border-teal-100/60">
                            <span class="material-symbols-outlined text-[17px]">event_available</span>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-[#12233F]">الثلاثاء</h4>
                            <p class="text-[10px] text-[#64748B] mt-0.5">فترة مسائية</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-white border border-[#DCEFFF] text-[#0875D1] text-[11px] font-black font-mono shadow-2xs" dir="rtl">
                        06:00 م - 10:30 م
                    </span>
                </div>

                <!-- Day 5: Wednesday -->
                <div class="p-2.5 sm:p-3 rounded-2xl bg-[#F8FAFC] hover:bg-[#F0F7FD] border border-slate-100 transition-all flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-blue-50 text-[#0875D1] flex items-center justify-center shrink-0 shadow-2xs border border-blue-100/60">
                            <span class="material-symbols-outlined text-[17px]">event_available</span>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-[#12233F]">الأربعاء</h4>
                            <p class="text-[10px] text-[#64748B] mt-0.5">فترة مسائية</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-white border border-[#DCEFFF] text-[#0875D1] text-[11px] font-black font-mono shadow-2xs" dir="rtl">
                        05:00 م - 10:00 م
                    </span>
                </div>
            </div>
        </div>

        <!-- Action Buttons (Matching styles & Hover Blue) -->
        <div class="grid grid-cols-2 gap-2.5 pt-1">
            <a href="tel:01000000001" 
               class="group py-2.5 px-3 rounded-xl bg-[#F0F7FD] hover:bg-[#0875D1] text-[#0875D1] hover:text-white border border-[#DCEFFF] hover:border-[#0875D1] text-xs font-bold flex items-center justify-center gap-1.5 transition-all shadow-2xs active:scale-95 cursor-pointer">
                <span class="material-symbols-outlined text-[17px] text-[#0875D1] group-hover:text-white transition-colors">call</span>
                <span class="group-hover:text-white transition-colors">اتصال بالفرع</span>
            </a>

            <button type="button" 
                    onclick="openBranchMapModal('maadi')"
                    class="group py-2.5 px-3 rounded-xl bg-[#F0F7FD] hover:bg-[#0875D1] text-[#0875D1] hover:text-white border border-[#DCEFFF] hover:border-[#0875D1] text-xs font-bold flex items-center justify-center gap-1.5 transition-all shadow-2xs active:scale-95 cursor-pointer">
                <span class="material-symbols-outlined text-[17px] text-[#0875D1] group-hover:text-white transition-colors">map</span>
                <span class="group-hover:text-white transition-colors">عرض على الخريطة</span>
            </button>
        </div>
    </div>

    <!-- Branch 2: 5th Settlement -->
    <div class="bg-white rounded-[24px] p-4 sm:p-5 border border-slate-100 shadow-2xs space-y-3.5">
        <!-- Branch Header -->
        <div class="flex items-start justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-blue-50 text-[#0875D1] flex items-center justify-center shrink-0 border border-blue-100 shadow-2xs">
                    <span class="material-symbols-outlined text-[20px]">domain</span>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-black text-[#12233F]">فرع التجمع الخامس</h3>
                    </div>
                    <p class="text-[10px] text-[#64748B] mt-0.5">ميديكال بارك بريميير</p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-[#EBF5FD] text-[#0875D1] text-[10px] font-bold border border-[#DCEFFF]">
                ميديكال بارك
            </span>
        </div>

        <!-- Address Card (Full text, no truncation) -->
        <div class="flex items-start gap-2.5 p-3 rounded-2xl bg-[#F8FAFC] border border-slate-100">
            <div class="w-7 h-7 rounded-xl bg-blue-50 text-[#0875D1] flex items-center justify-center shrink-0 border border-blue-100/60">
                <span class="material-symbols-outlined text-[16px]">location_on</span>
            </div>
            <div class="flex-1 min-w-0">
                <span class="text-[10px] text-[#64748B] font-bold block">عنوان الفرع:</span>
                <span class="text-xs font-bold text-[#12233F] leading-relaxed block">ميديكال بارك بريميير، شارع التسعين، التجمع الخامس</span>
            </div>
        </div>

        <!-- Schedule Section: Vertical Cards matching Specialties style -->
        <div class="space-y-2 pt-0.5">
            <div class="flex items-center justify-between pb-1 text-xs">
                <span class="font-black text-[#12233F] flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-[#0875D1]">calendar_month</span>
                    <span>مواعيد وساعات الكشف</span>
                </span>
                <span class="text-[10px] text-[#0875D1] font-bold bg-[#EBF5FD] px-2 py-0.5 rounded-md border border-[#DCEFFF]">3 أيام أسبوعياً</span>
            </div>

            <div class="space-y-2">
                <!-- Day 1: Sunday -->
                <div class="p-2.5 sm:p-3 rounded-2xl bg-[#F8FAFC] hover:bg-[#F0F7FD] border border-slate-100 transition-all flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-teal-50 text-[#00A6B5] flex items-center justify-center shrink-0 shadow-2xs border border-teal-100/60">
                            <span class="material-symbols-outlined text-[17px]">event_available</span>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-[#12233F]">الأحد</h4>
                            <p class="text-[10px] text-[#64748B] mt-0.5">فترة نهارية</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-white border border-[#DCEFFF] text-[#0875D1] text-[11px] font-black font-mono shadow-2xs" dir="rtl">
                        12:00 ظ - 04:00 م
                    </span>
                </div>

                <!-- Day 2: Tuesday -->
                <div class="p-2.5 sm:p-3 rounded-2xl bg-[#F8FAFC] hover:bg-[#F0F7FD] border border-slate-100 transition-all flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-blue-50 text-[#0875D1] flex items-center justify-center shrink-0 shadow-2xs border border-blue-100/60">
                            <span class="material-symbols-outlined text-[17px]">event_available</span>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-[#12233F]">الثلاثاء</h4>
                            <p class="text-[10px] text-[#64748B] mt-0.5">فترة نهارية</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-white border border-[#DCEFFF] text-[#0875D1] text-[11px] font-black font-mono shadow-2xs" dir="rtl">
                        01:00 م - 05:00 م
                    </span>
                </div>

                <!-- Day 3: Thursday -->
                <div class="p-2.5 sm:p-3 rounded-2xl bg-[#F8FAFC] hover:bg-[#F0F7FD] border border-slate-100 transition-all flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 shadow-2xs border border-amber-100/60">
                            <span class="material-symbols-outlined text-[17px]">event_available</span>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-[#12233F]">الخميس</h4>
                            <p class="text-[10px] text-[#64748B] mt-0.5">فترة صباحية</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-white border border-[#DCEFFF] text-[#0875D1] text-[11px] font-black font-mono shadow-2xs" dir="rtl">
                        11:00 ص - 03:00 م
                    </span>
                </div>
            </div>
        </div>

        <!-- Action Buttons (Matching styles & Hover Blue) -->
        <div class="grid grid-cols-2 gap-2.5 pt-1">
            <a href="tel:01000000002" 
               class="group py-2.5 px-3 rounded-xl bg-[#F0F7FD] hover:bg-[#0875D1] text-[#0875D1] hover:text-white border border-[#DCEFFF] hover:border-[#0875D1] text-xs font-bold flex items-center justify-center gap-1.5 transition-all shadow-2xs active:scale-95 cursor-pointer">
                <span class="material-symbols-outlined text-[17px] text-[#0875D1] group-hover:text-white transition-colors">call</span>
                <span class="group-hover:text-white transition-colors">اتصال بالفرع</span>
            </a>

            <button type="button" 
                    onclick="openBranchMapModal('tagamoa')"
                    class="group py-2.5 px-3 rounded-xl bg-[#F0F7FD] hover:bg-[#0875D1] text-[#0875D1] hover:text-white border border-[#DCEFFF] hover:border-[#0875D1] text-xs font-bold flex items-center justify-center gap-1.5 transition-all shadow-2xs active:scale-95 cursor-pointer">
                <span class="material-symbols-outlined text-[17px] text-[#0875D1] group-hover:text-white transition-colors">map</span>
                <span class="group-hover:text-white transition-colors">عرض على الخريطة</span>
            </button>
        </div>
    </div>
</div>
