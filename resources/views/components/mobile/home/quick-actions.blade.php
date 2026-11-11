@props([
    'doctorName' => 'طبيب العيادة المعالج',
    'prescriptionCount' => 0,
    'labReportCount' => 0,
    'hasVideoEnabled' => true,
    'hasStoreEnabled' => false,
    'hasWaitlistEnabled' => false,
])

{{--
    ==============================================================================
    🌟 Direct Clinical Services Grid Component
    Fast-access cards for in-clinic booking, video consultation, prescriptions, etc.
    ==============================================================================
--}}
<section class="space-y-3">
    <div class="flex justify-between items-center px-1">
        <div class="flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[17px] text-clinic-primary">medical_services</span>
            <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">خدمات عيادة {{ $doctorName }}</h2>
        </div>
        <span class="text-[10px] text-clinic-muted font-bold">حجز ومتابعة فورية</span>
    </div>

    <div class="grid grid-cols-2 gap-2.5">

        <!-- 1. حجز كشف بالعيادة (In-Clinic Booking) -->
        <a href="/mobile/booking" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-clinic-primary/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
            <div class="flex justify-between items-start">
                <div class="w-10 h-10 rounded-xl bg-clinic-primary-light text-clinic-primary group-hover:bg-clinic-primary group-hover:text-white transition-all flex items-center justify-center border border-clinic-primary/15 shadow-2xs">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">calendar_add_on</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-clinic-primary-light text-clinic-primary text-[9px] font-bold border border-clinic-primary/15">
                    احجز موعدًا
                </span>
            </div>
            <div>
                <span class="text-xs text-clinic-text font-bold block group-hover:text-clinic-primary transition-colors">حجز كشف عيادة</span>
                <span class="text-[10px] text-clinic-muted block mt-0.5">اختر الفرع والوقت المناسب</span>
            </div>
        </a>

        @if ($hasVideoEnabled)
        <!-- 2. استشارة فيديو عن بعد (Online Video Consultation) -->
        <a href="{{ route('mobile.telehealth.video-call') }}" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-emerald-500/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
            <div class="flex justify-between items-start">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 group-hover:bg-emerald-500 group-hover:text-white transition-all flex items-center justify-center border border-emerald-500/15 shadow-2xs">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">video_camera_front</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-300 text-[9px] font-bold flex items-center gap-1 border border-emerald-500/15">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    كشف أونلاين
                </span>
            </div>
            <div>
                <span class="text-xs text-clinic-text font-bold block group-hover:text-emerald-600 transition-colors">استشارة فيديو أونلاين</span>
                <span class="text-[10px] text-clinic-muted block mt-0.5">مكالمة مرئية مع الطبيب</span>
            </div>
        </a>
        @endif

        <!-- 3. روشتاتي الطبية (Prescriptions) -->
        <a href="/mobile/profile/prescriptions" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-indigo-500/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
            <div class="flex justify-between items-start">
                <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 group-hover:bg-indigo-600 group-hover:text-white transition-all flex items-center justify-center border border-indigo-500/15 shadow-2xs">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">prescriptions</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-indigo-500/10 text-indigo-600 dark:text-indigo-300 text-[9px] font-bold border border-indigo-500/15">
                    {{ $prescriptionCount }} وصفة
                </span>
            </div>
            <div>
                <span class="text-xs text-clinic-text font-bold block group-hover:text-indigo-600 transition-colors">روشتاتي الطبية</span>
                <span class="text-[10px] text-clinic-muted block mt-0.5">مواعيد وتنبيهات الجرعات</span>
            </div>
        </a>

        <!-- 4. إرسال الفحوصات والتحاليل (Send Tests & Reports) -->
        <a href="/mobile/profile/lab-reports" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-amber-500/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
            <div class="flex justify-between items-start">
                <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 group-hover:bg-amber-600 group-hover:text-white transition-all flex items-center justify-center border border-amber-500/15 shadow-2xs">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">biotech</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-600 dark:text-amber-300 text-[9px] font-bold border border-amber-500/15">
                    {{ $labReportCount }} ملف مسجل
                </span>
            </div>
            <div>
                <span class="text-xs text-clinic-text font-bold block group-hover:text-amber-600 transition-colors">إرسال الفحوصات</span>
                <span class="text-[10px] text-clinic-muted block mt-0.5">رفع التحاليل لمراجعة العيادة</span>
            </div>
        </a>

        @if ($hasStoreEnabled)
        <!-- 5. متجر مستلزمات العيادة (Clinic Medical Store - Full Width) -->
        <a href="/mobile/store" class="bg-gradient-to-l from-blue-600/15 via-clinic-card to-clinic-card rounded-2xl p-3.5 flex items-center justify-between border border-blue-500/25 hover:border-blue-500/50 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm col-span-2 group active:scale-98">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 rounded-2xl bg-blue-500/15 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 border border-blue-500/25 shadow-2xs group-hover:scale-105 transition-transform">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">storefront</span>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-clinic-text font-bold">متجر مستلزمات العيادة</span>
                        <span class="px-1.5 py-0.2 rounded-md bg-blue-500/15 text-blue-700 dark:text-blue-300 text-[8px] font-bold">من العيادة</span>
                    </div>
                    <p class="text-[10px] text-clinic-muted truncate mt-0.5">منتجات مسجلة في متجر العيادة {{ $doctorName }}</p>
                </div>
            </div>
            <div class="w-8 h-8 rounded-full bg-blue-500/10 text-blue-600 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center shrink-0 transition-all">
                <span class="material-symbols-outlined text-[16px] group-hover:-translate-x-0.5 transition-transform" aria-hidden="true">arrow_back</span>
            </div>
        </a>
        @endif

        {{-- قائمة الانتظار الذكية مؤجلة حتى ربطها بقاعدة البيانات. --}}
        @if (false && $hasWaitlistEnabled)
        <!-- 6. قائمة الانتظار الذكية (Smart VIP Waitlist - Full Width) -->
        <a href="/mobile/booking/waitlist" class="bg-gradient-to-l from-amber-500/10 via-clinic-card to-clinic-card rounded-2xl p-3.5 flex items-center justify-between border border-amber-500/25 hover:border-amber-500/50 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm col-span-2 group active:scale-98">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 rounded-2xl bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-500/25 shadow-2xs group-hover:scale-105 transition-transform">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">hourglass_top</span>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-clinic-text font-bold">قائمة الانتظار الذكية</span>
                        <span class="px-1.5 py-0.2 rounded-md bg-amber-500/20 text-amber-700 dark:text-amber-300 text-[8px] font-bold uppercase tracking-wider">ميزة ذكية</span>
                    </div>
                    <p class="text-[10px] text-clinic-muted truncate mt-0.5">سجّل طلب انتظار لموعد متاح لدى العيادة</p>
                </div>
            </div>
            <div class="w-8 h-8 rounded-full bg-amber-500/10 text-amber-600 group-hover:bg-amber-500 group-hover:text-white flex items-center justify-center shrink-0 transition-all">
                <span class="material-symbols-outlined text-[16px] group-hover:-translate-x-0.5 transition-transform" aria-hidden="true">arrow_back</span>
            </div>
        </a>
        @endif

    </div>
</section>
