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
    <div class="flex items-center justify-between px-1">
        <x-mobile.section-title 
            title="فروع ومواعيد عيادة {{ $doctorName }}" 
            icon="domain" 
        />
        <a href="/doctor-profile" class="text-[10px] font-bold text-clinic-primary hover:underline flex items-center gap-0.5">
            <span>التفاصيل</span>
            <span class="material-symbols-outlined text-[13px]">arrow_back</span>
        </a>
    </div>

    <div class="space-y-2">
        <!-- 1. Main Branch - Maadi -->
        <div class="bg-clinic-card border border-clinic-primary/15 hover:border-clinic-primary/30 rounded-2xl p-3 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all group">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/15 group-hover:scale-105 transition-transform shadow-2xs">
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
            <a href="/booking" class="text-xs font-bold text-clinic-primary bg-clinic-primary-soft hover:bg-clinic-primary hover:text-white px-3 py-1.5 rounded-xl transition-all shadow-2xs active:scale-95 shrink-0">
                حجز بالمعادي
            </a>
        </div>

        <!-- 2. Fifth Settlement Branch -->
        <div class="bg-clinic-card border border-clinic-primary/15 hover:border-clinic-primary/30 rounded-2xl p-3 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all group">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/15 group-hover:scale-105 transition-transform shadow-2xs">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">domain</span>
                </div>
                <div class="text-right min-w-0">
                    <span class="text-xs font-bold text-clinic-text block truncate">فرع التجمع الخامس</span>
                    <span class="text-[10px] text-clinic-muted block mt-0.5 truncate">الأحد والثلاثاء • 10ص إلى 2ظ</span>
                </div>
            </div>
            <a href="/booking" class="text-xs font-bold text-clinic-primary bg-clinic-primary-soft hover:bg-clinic-primary hover:text-white px-3 py-1.5 rounded-xl transition-all shadow-2xs active:scale-95 shrink-0">
                حجز بالتجمع
            </a>
        </div>
    </div>
</section>
