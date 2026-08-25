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
        <!-- Header Action: View Doctor Profile -->
        <a href="/mobile/doctor-profile" class="text-[10px] font-bold text-clinic-primary hover:underline flex items-center gap-0.5">
            <span>الملف الكامل</span>
            <span class="material-symbols-outlined text-[13px]">chevron_left</span>
        </a>
    </div>

    <!-- Branches List -->
    <div class="space-y-2.5">

        <!-- 1. Main Branch - Maadi -->
        <div class="bg-clinic-card border border-clinic-border/80 hover:border-clinic-primary/40 rounded-2xl p-3.5 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">domain</span>
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <h4 class="text-xs font-black text-clinic-text">فرع المعادي (الرئيسي)</h4>
                        <span class="px-1.5 py-0.2 bg-clinic-success-light text-clinic-success text-[8px] font-bold rounded-md border border-clinic-success/20">مفتوح</span>
                    </div>
                    <p class="text-[10px] text-clinic-muted font-medium mt-0.5">السبت - الخميس (04:00 م - 10:00 م)</p>
                </div>
            </div>
            <a href="/mobile/booking" class="text-xs font-bold text-clinic-primary bg-clinic-primary-soft hover:bg-clinic-primary hover:text-white px-3 py-1.5 rounded-xl transition-all shadow-2xs active:scale-95 shrink-0">
                حجز
            </a>
        </div>

        <!-- 2. Tagamoa Branch -->
        <div class="bg-clinic-card border border-clinic-border/80 hover:border-clinic-primary/40 rounded-2xl p-3.5 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-clinic-accent-soft text-clinic-accent flex items-center justify-center border border-clinic-accent/20 shrink-0">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">location_city</span>
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <h4 class="text-xs font-black text-clinic-text">فرع التجمع الخامس (CMC)</h4>
                        <span class="px-1.5 py-0.2 bg-clinic-primary-soft text-clinic-primary text-[8px] font-bold rounded-md border border-clinic-primary/20">متاح غداً</span>
                    </div>
                    <p class="text-[10px] text-clinic-muted font-medium mt-0.5">الأحد والثلاثاء (11:00 ص - 03:00 م)</p>
                </div>
            </div>
            <a href="/mobile/booking" class="text-xs font-bold text-clinic-primary bg-clinic-primary-soft hover:bg-clinic-primary hover:text-white px-3 py-1.5 rounded-xl transition-all shadow-2xs active:scale-95 shrink-0">
                حجز
            </a>
        </div>
    </div>
</section>
