@props([
    'doctorName' => 'د. أحمد خليل',
])

{{--
    ==============================================================================
    🌟 Clinic Branches & Working Hours Component
    Displays clinic physical locations, operational schedule, and booking shortcuts.
    ==============================================================================
--}}
<section class="space-y-2.5">
    <div class="flex justify-between items-center px-1">
        <div class="flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[17px] text-clinic-primary">domain</span>
            <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">فروع ومواعيد عيادة {{ $doctorName }}</h2>
        </div>
        <a href="/mobile/branches" class="text-clinic-primary text-[11px] font-bold hover:underline">عرض الخريطة</a>
    </div>

    <!-- Branches List -->
    <div class="space-y-2">

        <!-- 1. Main Branch - Maadi -->
        <div class="bg-clinic-card border border-clinic-primary/15 hover:border-clinic-primary/30 rounded-2xl p-3 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all group">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/15 group-hover:scale-105 transition-transform shadow-2xs">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">apartment</span>
                </div>
                <div class="text-right min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs font-bold text-clinic-text truncate">الفرع الرئيسي - المعادي</span>
                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-success animate-pulse shrink-0" title="مفتوح الآن"></span>
                    </div>
                    <span class="text-[10px] text-clinic-muted block mt-0.5 truncate">السبت إلى الأربعاء • 4م إلى 9م</span>
                </div>
            </div>
            <a href="/mobile/booking" class="text-xs font-bold text-clinic-primary bg-clinic-primary-light hover:bg-clinic-primary hover:text-white px-3 py-1.5 rounded-xl transition-all shadow-2xs active:scale-95 shrink-0">
                حجز بالمعادي
            </a>
        </div>

        <!-- 2. Tagamoa Branch -->
        <div class="bg-clinic-card border border-clinic-primary/15 hover:border-clinic-primary/30 rounded-2xl p-3 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all group">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/15 group-hover:scale-105 transition-transform shadow-2xs">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">domain</span>
                </div>
                <div class="text-right min-w-0">
                    <span class="text-xs font-bold text-clinic-text block truncate">فرع التجمع الخامس</span>
                    <span class="text-[10px] text-clinic-muted block mt-0.5 truncate">الأحد والثلاثاء • 10ص إلى 2ظ</span>
                </div>
            </div>
            <a href="/mobile/booking" class="text-xs font-bold text-clinic-primary bg-clinic-primary-light hover:bg-clinic-primary hover:text-white px-3 py-1.5 rounded-xl transition-all shadow-2xs active:scale-95 shrink-0">
                حجز بالتجمع
            </a>
        </div>
    </div>
</section>
