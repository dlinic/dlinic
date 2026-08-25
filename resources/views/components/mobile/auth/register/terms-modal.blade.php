@props([
    'doctorName' => 'منصة العيادات التخصصية الرقمية',
])

{{--
    ==============================================================================
    🌟 Terms & Medical Consent Bottom Sheet Modal Component
    ==============================================================================
--}}
<div id="terms-modal-container" class="absolute inset-0 z-50 pointer-events-none transition-all duration-300 select-none">
    <!-- Darkened Backdrop -->
    <div id="terms-modal-backdrop" class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs opacity-0 transition-opacity duration-300"></div>

    <!-- Modal Card (Slide up from bottom inside mobile frame) -->
    <div id="terms-modal-card" class="absolute bottom-0 inset-x-0 bg-clinic-card rounded-t-3xl border-t border-clinic-border shadow-2xl p-5 flex flex-col max-h-[85%] translate-y-full transition-transform duration-300 ease-out z-10 text-right">

        <!-- Header -->
        <div class="flex items-center justify-between pb-3 border-b border-clinic-border">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shadow-2xs">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">gavel</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">الشروط والأحكام والموافقة الطبية</h3>
                    <p class="text-[10px] text-clinic-muted font-bold mt-0.5">{{ $doctorName }}</p>
                </div>
            </div>
            <button type="button"
                    id="close-terms-modal-btn"
                    class="w-7 h-7 rounded-full bg-clinic-bg-subtle hover:bg-rose-500/10 hover:text-rose-500 text-clinic-muted flex items-center justify-center transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>

        <!-- Scrollable Terms Content -->
        <div class="flex-1 overflow-y-auto p-1 py-3 space-y-3.5 text-[11px] text-clinic-muted leading-relaxed font-bold">
            <div class="space-y-1">
                <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[15px] text-clinic-primary" aria-hidden="true">shield</span>
                    <span>1. سرية وخصوصية البيانات الطبية</span>
                </h4>
                <p class="text-[10px] text-justify text-clinic-muted font-semibold leading-relaxed">
                    تلتزم العيادة بحماية وتشفير كافة بيانات ملفك الصحي، التحاليل المخبرية، رسم القلب، والروشتات الطبية وفق أعلى معايير الخصوصية والأمان الطبي الدولية. لا يتم مشاركة سجلاتك مع أي طرف خارجي إلا بموافقتك الصريحة.
                </p>
            </div>

            <div class="space-y-1">
                <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[15px] text-clinic-primary" aria-hidden="true">event_available</span>
                    <span>2. سياسة الحجز والمواعيد</span>
                </h4>
                <p class="text-[10px] text-justify text-clinic-muted font-semibold leading-relaxed">
                    يُرجى الحضور قبل موعد الكشف بـ 15 دقيقة لقياس العلامات الحيوية. في حال الرغبة بإعادة الجدولة أو الإلغاء، يرجى تقديم الطلب عبر التطبيق قبل الموعد بـ 3 ساعات على الأقل.
                </p>
            </div>

            <div class="space-y-1">
                <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[15px] text-clinic-primary" aria-hidden="true">video_camera_front</span>
                    <span>3. الاستشارات الطبية عن بُعد (Telehealth)</span>
                </h4>
                <p class="text-[10px] text-justify text-clinic-muted font-semibold leading-relaxed">
                    استشارات الفيديو مخصصة للمتابعات الدورية ومراجعة التحاليل وليست بديلاً عن التوجه لأقرب طوارئ أو الاتصال بالإسعاف (123) في حالات الطوارئ القلبية الحادة.
                </p>
            </div>
        </div>

        <!-- Accept & Close CTA -->
        <div class="pt-3 border-t border-clinic-border">
            <button type="button"
                    id="accept-terms-btn"
                    class="w-full py-2.5 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black rounded-xl flex items-center justify-center gap-1.5 shadow-md shadow-clinic-primary/25 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">check_circle</span>
                <span>أوافق على كافة الشروط والمتابعة</span>
            </button>
        </div>

    </div>
</div>
