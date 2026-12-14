@props([
    'doctorName' => 'د. سارة أحمد حسن',
])

<section class="space-y-2.5">
    
    <!-- Section Header with "عرض الكل" -->
    <div class="flex justify-between items-center px-1">
        <div class="flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[18px] text-[#0875D1]">medical_services</span>
            <h2 class="text-xs font-black text-dlinic-text tracking-tight">خدمات عيادة {{ $doctorName }}</h2>
        </div>
        <a href="/mobile/services" class="text-[11px] text-[#0875D1] font-bold hover:underline flex items-center gap-0.5">
            <span>عرض الكل</span>
            <span class="material-symbols-outlined text-[13px]">arrow_back</span>
        </a>
    </div>

    <!-- 2x2 Services Grid -->
    <div class="grid grid-cols-2 gap-2.5">

        <!-- 1. حجز كشف عيادة -->
        <a href="/mobile/booking" class="bg-dlinic-card rounded-2xl p-3 flex flex-col justify-between gap-3 border border-dlinic-border hover:border-[#0875D1]/40 hover:shadow-sm transition-all group active:scale-[0.98]">
            <div class="flex justify-between items-start">
                <div class="w-9 h-9 rounded-xl bg-[#DCEFFF] text-[#0759A8] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">calendar_today</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-[#DCEFFF] text-[#0759A8] text-[9px] font-bold">
                    متاح اليوم
                </span>
            </div>
            <div class="flex items-end justify-between">
                <div class="min-w-0">
                    <span class="text-xs font-bold text-dlinic-text block group-hover:text-[#0875D1] transition-colors">حجز كشف عيادة</span>
                    <span class="text-[9px] text-dlinic-muted block mt-0.5">المعادي - التجمع الخامس</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-dlinic-muted group-hover:text-[#0875D1] group-hover:-translate-x-0.5 transition-all">arrow_back</span>
            </div>
        </a>

        <!-- 2. استشارة فيديو أونلاين -->
        <a href="/mobile/telehealth/video-call" class="bg-dlinic-card rounded-2xl p-3 flex flex-col justify-between gap-3 border border-dlinic-border hover:border-[#00A6B5]/40 hover:shadow-sm transition-all group active:scale-[0.98]">
            <div class="flex justify-between items-start">
                <div class="w-9 h-9 rounded-xl bg-[#DDF8F8] text-[#008A96] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">videocam</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-[#DDF8F8] text-[#008A96] text-[9px] font-bold">
                    كشف أونلاين
                </span>
            </div>
            <div class="flex items-end justify-between">
                <div class="min-w-0">
                    <span class="text-xs font-bold text-dlinic-text block group-hover:text-[#008A96] transition-colors">استشارة فيديو أونلاين</span>
                    <span class="text-[9px] text-dlinic-muted block mt-0.5">مكالمة مرئية مع الطبيب</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-dlinic-muted group-hover:text-[#008A96] group-hover:-translate-x-0.5 transition-all">arrow_back</span>
            </div>
        </a>

        <!-- 3. روشتاتي الطبية -->
        <a href="/mobile/profile/prescriptions" class="bg-dlinic-card rounded-2xl p-3 flex flex-col justify-between gap-3 border border-dlinic-border hover:border-purple-500/40 hover:shadow-sm transition-all group active:scale-[0.98]">
            <div class="flex justify-between items-start">
                <div class="w-9 h-9 rounded-xl bg-purple-50 dark:bg-purple-950/40 text-purple-600 dark:text-purple-400 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">description</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-300 text-[9px] font-bold">
                    2 دواء نشط
                </span>
            </div>
            <div class="flex items-end justify-between">
                <div class="min-w-0">
                    <span class="text-xs font-bold text-dlinic-text block group-hover:text-purple-600 transition-colors">روشتاتي الطبية</span>
                    <span class="text-[9px] text-dlinic-muted block mt-0.5">مواعيد وتنبيهات الجرعات</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-dlinic-muted group-hover:text-purple-600 group-hover:-translate-x-0.5 transition-all">arrow_back</span>
            </div>
        </a>

        <!-- 4. إرسال الفحوصات -->
        <a href="/mobile/profile/lab-reports" class="bg-dlinic-card rounded-2xl p-3 flex flex-col justify-between gap-3 border border-dlinic-border hover:border-amber-500/40 hover:shadow-sm transition-all group active:scale-[0.98]">
            <div class="flex justify-between items-start">
                <div class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">biotech</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-300 text-[9px] font-bold">
                    مراجعة الطبيب
                </span>
            </div>
            <div class="flex items-end justify-between">
                <div class="min-w-0">
                    <span class="text-xs font-bold text-dlinic-text block group-hover:text-amber-600 transition-colors">إرسال الفحوصات</span>
                    <span class="text-[9px] text-dlinic-muted block mt-0.5">رفع التحاليل لمراجعة العيادة</span>
                </div>
                <span class="material-symbols-outlined text-[16px] text-dlinic-muted group-hover:text-amber-600 group-hover:-translate-x-0.5 transition-all">arrow_back</span>
            </div>
        </a>

    </div>

</section>
