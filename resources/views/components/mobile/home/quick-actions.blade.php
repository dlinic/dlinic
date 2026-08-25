@props([
    'doctorName' => 'د. أحمد خليل',
])

{{--
    ==============================================================================
    🌟 Quick Clinic Services Grid Component
    Fast-access cards for in-clinic booking, video consultation, and test uploads.
    ==============================================================================
--}}
<section class="space-y-2.5">
    <!-- Section Header with View All Action -->
    <x-mobile.section-title 
        title="خدمات عيادة {{ $doctorName }}" 
        icon="medical_services" 
        actionText="عرض الكل" 
        actionHref="/mobile/booking" 
    />

    <div class="grid grid-cols-2 gap-2.5">

        <!-- 1. Book In-Clinic Consultation -->
        <a href="/mobile/booking" class="clinic-glow-primary rounded-2xl p-3.5 flex flex-col justify-between gap-3 shadow-2xs hover:shadow-xs transition-all duration-200 group active:scale-[0.98]">
            <div class="flex justify-between items-start">
                <div class="w-11 h-11 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/25 shadow-2xs group-hover:scale-105 transition-transform">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">calendar_add_on</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary text-[9px] font-bold border border-clinic-primary/20">
                    متاح اليوم
                </span>
            </div>
            <div>
                <span class="text-xs font-black text-clinic-text group-hover:text-clinic-primary transition-colors block leading-tight">حجز كشف عيادة</span>
                <span class="text-[10px] text-clinic-muted font-medium block mt-1">المعادي • التجمع الخامس</span>
            </div>
        </a>

        <!-- 2. Online Video Consultation -->
        <a href="/mobile/video-consultation" class="clinic-glow-accent rounded-2xl p-3.5 flex flex-col justify-between gap-3 shadow-2xs hover:shadow-xs transition-all duration-200 group active:scale-[0.98]">
            <div class="flex justify-between items-start">
                <div class="w-11 h-11 rounded-2xl bg-clinic-accent-soft text-clinic-accent flex items-center justify-center border border-clinic-accent/25 shadow-2xs group-hover:scale-105 transition-transform">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">video_camera_front</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-clinic-accent-soft text-clinic-accent text-[9px] font-bold border border-clinic-accent/20 flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-clinic-accent animate-pulse"></span>
                    كشف أونلاين
                </span>
            </div>
            <div>
                <span class="text-xs font-black text-clinic-text group-hover:text-clinic-accent transition-colors block leading-tight">استشارة فيديو</span>
                <span class="text-[10px] text-clinic-muted font-medium block mt-1">مكالمة مرئية مع الطبيب</span>
            </div>
        </a>

        <!-- 3. Active Prescriptions -->
        <a href="/mobile/profile" class="clinic-glow-primary rounded-2xl p-3.5 flex flex-col justify-between gap-3 shadow-2xs hover:shadow-xs transition-all duration-200 group active:scale-[0.98]">
            <div class="flex justify-between items-start">
                <div class="w-11 h-11 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/25 shadow-2xs group-hover:scale-105 transition-transform">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">prescriptions</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary text-[9px] font-bold border border-clinic-primary/20">
                    2 علاج نشط
                </span>
            </div>
            <div>
                <span class="text-xs font-black text-clinic-text group-hover:text-clinic-primary transition-colors block leading-tight">روشتاتي الطبية</span>
                <span class="text-[10px] text-clinic-muted font-medium block mt-1">مواعيد وتنبيهات الجرعات</span>
            </div>
        </a>

        <!-- 4. Upload Medical Tests & Labs -->
        <a href="/mobile/chat" class="clinic-glow-accent rounded-2xl p-3.5 flex flex-col justify-between gap-3 shadow-2xs hover:shadow-xs transition-all duration-200 group active:scale-[0.98]">
            <div class="flex justify-between items-start">
                <div class="w-11 h-11 rounded-2xl bg-clinic-accent-soft text-clinic-accent flex items-center justify-center border border-clinic-accent/25 shadow-2xs group-hover:scale-105 transition-transform">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">biotech</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-clinic-accent-soft text-clinic-accent text-[9px] font-bold border border-clinic-accent/20">
                    مراجعة التحاليل
                </span>
            </div>
            <div>
                <span class="text-xs font-black text-clinic-text group-hover:text-clinic-accent transition-colors block leading-tight">إرسال الفحوصات</span>
                <span class="text-[10px] text-clinic-muted font-medium block mt-1">رفع التحاليل لمراجعة العيادة</span>
            </div>
        </a>

        <!-- 5. Clinic Medical Store (Full Width) -->
        <a href="/mobile/store" class="bg-gradient-to-l from-blue-600/15 via-clinic-card to-clinic-card rounded-2xl p-3.5 flex items-center justify-between border border-blue-500/25 hover:border-blue-500/50 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm col-span-2 group active:scale-[0.98]">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 rounded-2xl bg-blue-500/15 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 border border-blue-500/25 shadow-2xs group-hover:scale-105 transition-transform">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">storefront</span>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-black text-clinic-text">متجر مستلزمات العيادة</span>
                        <span class="px-1.5 py-0.5 rounded-md bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-[8px] font-bold border border-emerald-500/25">معتمد طبياً</span>
                    </div>
                    <p class="text-[10px] text-clinic-muted truncate mt-0.5 font-medium">أجهزة قياس الضغط والمكملات بتوصية {{ $doctorName }}</p>
                </div>
            </div>
            <div class="w-8 h-8 rounded-full bg-blue-500/10 text-blue-600 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center shrink-0 transition-colors duration-200">
                <span class="material-symbols-outlined text-[16px] group-hover:-translate-x-0.5 transition-transform" aria-hidden="true">arrow_back</span>
            </div>
        </a>

        <!-- 6. Smart Waitlist Alert Banner -->
        <a href="/mobile/waitlist" class="clinic-glow-amber rounded-2xl p-3.5 flex items-center justify-between shadow-2xs col-span-2 group active:scale-[0.98] transition-all">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 rounded-2xl bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-500/20 shadow-2xs group-hover:scale-105 transition-transform">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">hourglass_top</span>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-black text-clinic-text">قائمة الانتظار الذكية</span>
                        <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-700 dark:text-amber-300 text-[9px] font-bold border border-amber-500/25">تنبيه فوري</span>
                    </div>
                    <p class="text-[10px] text-clinic-muted truncate mt-0.5 font-medium">إشعارك فور توفر موعد ملغي أو مبكر في جدول العيادة</p>
                </div>
            </div>
            <div class="w-8 h-8 rounded-full bg-amber-500/10 text-amber-600 group-hover:bg-amber-500 group-hover:text-white flex items-center justify-center shrink-0 transition-colors duration-200">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_back</span>
            </div>
        </a>

    </div>
</section>
