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

    <!-- 2 Full-Width Strip Cards (Store & Smart Waitlist) -->
    <div class="space-y-2 pt-1">
        
        <!-- 5. متجر مستلزمات العيادة -->
        <a href="/mobile/store" class="bg-gradient-to-l from-[#E2F1FF] via-dlinic-card to-dlinic-card rounded-2xl p-3 flex items-center justify-between border border-[#BFDFFA] hover:border-[#0875D1] transition-all group active:scale-[0.99] shadow-2xs">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-[#DCEFFF] text-[#0759A8] flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[22px]">storefront</span>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-dlinic-text">متجر مستلزمات العيادة</span>
                        <span class="px-1.5 py-0.5 rounded-md bg-[#DDF8F8] text-[#008A96] text-[8px] font-bold">متجر طبي</span>
                    </div>
                    <p class="text-[9px] text-dlinic-muted truncate mt-0.5">أجهزة قياس الضغط والمكملات بتوصية د. أحمد...</p>
                </div>
            </div>
            <div class="w-7 h-7 rounded-full bg-[#DCEFFF] text-[#0759A8] group-hover:bg-[#0875D1] group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
            </div>
        </a>

        <!-- قائمة الانتظار الذكية مؤجلة حتى ربطها بقاعدة البيانات. -->
        <div class="hidden" aria-hidden="true">
        <a href="/mobile/booking/waitlist" class="bg-gradient-to-l from-amber-500/10 via-dlinic-card to-dlinic-card rounded-2xl p-3 flex items-center justify-between border border-amber-500/20 hover:border-amber-500/50 transition-all group active:scale-[0.99] shadow-2xs">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[22px]">hourglass_top</span>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-dlinic-text">قائمة الانتظار الذكية</span>
                        <span class="px-1.5 py-0.5 rounded-md bg-amber-100 text-amber-800 text-[8px] font-bold">ميزة ذكية</span>
                    </div>
                    <p class="text-[9px] text-dlinic-muted truncate mt-0.5">تنبيهك فور توفير موعد ملغي أو متاح في جدول العيادة...</p>
                </div>
            </div>
            <div class="w-7 h-7 rounded-full bg-amber-100 text-amber-800 group-hover:bg-amber-600 group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
            </div>
        </a>
        </div>

    </div>

</section>
