@props([
    'doctorName' => 'طبيب العيادة المعالج',
])

<section class="space-y-2.5">

    <!-- Header -->
    <div class="flex justify-between items-center px-1">
        <div class="flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[18px] text-[#0875D1]">apartment</span>
            <h2 class="text-xs font-black text-dlinic-text tracking-tight">فروع ومواعيد عيادة {{ $doctorName }}</h2>
        </div>
        <a href="/mobile/branches" class="text-[11px] text-[#0875D1] font-bold hover:underline flex items-center gap-0.5">
            <span>عرض الخريطة</span>
            <span class="material-symbols-outlined text-[13px]">arrow_back</span>
        </a>
    </div>

    <!-- Branches List -->
    <div class="space-y-2">

        <!-- 1. Main Branch - Maadi -->
        <div class="bg-dlinic-card rounded-2xl p-3 border border-dlinic-border flex items-center justify-between shadow-2xs hover:border-[#0875D1]/30 transition-all">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-[#DCEFFF] text-[#0759A8] flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">domain</span>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-[#16A34A] animate-pulse"></span>
                        <h3 class="text-xs font-bold text-dlinic-text truncate">الفرع الرئيسي - المعادي</h3>
                    </div>
                    <span class="text-[10px] text-dlinic-muted block mt-0.5 truncate">السبت إلى الأربعاء، 9 ص إلي 9 م</span>
                </div>
            </div>

            <a href="/mobile/booking?branch=maadi" class="px-3.5 py-1.5 rounded-xl bg-[#DCEFFF] hover:bg-[#0875D1] text-[#0759A8] hover:text-white text-xs font-bold transition-all shadow-2xs active:scale-95 shrink-0">
                حجز بالمعادي
            </a>
        </div>

        <!-- 2. Tagamoa Branch -->
        <div class="bg-dlinic-card rounded-2xl p-3 border border-dlinic-border flex items-center justify-between shadow-2xs hover:border-[#0875D1]/30 transition-all">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-[#DCEFFF] text-[#0759A8] flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">apartment</span>
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs font-bold text-dlinic-text truncate">فرع التجمع الخامس</h3>
                    <span class="text-[10px] text-dlinic-muted block mt-0.5 truncate">الأحد والثلاثاء، 10 ص إلي 2 م</span>
                </div>
            </div>

            <a href="/mobile/booking?branch=tagamoa" class="px-3.5 py-1.5 rounded-xl bg-[#DCEFFF] hover:bg-[#0875D1] text-[#0759A8] hover:text-white text-xs font-bold transition-all shadow-2xs active:scale-95 shrink-0">
                حجز بالتجمع
            </a>
        </div>

    </div>

</section>
