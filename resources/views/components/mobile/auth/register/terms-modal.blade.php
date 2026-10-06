@props([
    'doctorName' => null,
])

@php
    $isAr = app()->getLocale() === 'ar';
    $displayDoctorName = $doctorName ?? __('mobile.register.default_platform_name');
@endphp

{{--
    ==============================================================================
    🌟 Terms & Medical Consent Expandable / Draggable Bottom Sheet Modal Component
    ==============================================================================
--}}
<div id="terms-modal-container" class="hidden absolute inset-0 z-50 pointer-events-none transition-all duration-300 select-none">
    <!-- Darkened Backdrop -->
    <div id="terms-modal-backdrop" class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs opacity-0 transition-opacity duration-300"></div>

    <!-- Modal Card (Expandable Bottom Sheet) -->
    <div id="terms-modal-card" 
         class="absolute bottom-0 inset-x-0 bg-clinic-card rounded-t-3xl border-t border-clinic-border shadow-2xl p-4 sm:p-5 flex flex-col h-[65%] max-h-[95%] translate-y-full transition-all duration-300 ease-out z-10 text-start">

        <!-- 🔹 Top Action & Drag Bar -->
        <div class="w-full flex items-center justify-between pt-1 pb-2 relative shrink-0">
            <!-- Spacer for Balance -->
            <div class="w-18 invisible z-0"></div>

            <!-- Center Drag Handle -->
            <div id="terms-modal-drag-area" class="absolute inset-0 flex flex-col items-center justify-center cursor-grab active:cursor-grabbing touch-none select-none group pointer-events-auto">
                <div id="terms-modal-drag-handle" class="w-12 h-1.5 bg-slate-300 dark:bg-slate-700 rounded-full group-hover:w-16 group-hover:bg-clinic-primary transition-all"></div>
                <span id="terms-modal-drag-hint" class="text-[9px] text-clinic-muted font-bold mt-1 opacity-70 group-hover:opacity-100 transition-opacity">{{ __('mobile.register.drag_hint') }}</span>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center gap-2 z-20">
                <!-- Expand / Fullscreen Toggle Button -->
                <button type="button"
                        id="expand-terms-modal-btn"
                        title="{{ $isAr ? 'توسيع / تصغير النافذة' : 'Expand / Collapse' }}"
                        aria-label="{{ $isAr ? 'توسيع أو تصغير النافذة' : 'Expand or Collapse' }}"
                        class="w-8 h-8 rounded-full bg-clinic-bg-subtle hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-muted flex items-center justify-center transition-colors cursor-pointer border border-clinic-border/60 shadow-2xs">
                    <span class="material-symbols-outlined text-[16px]" id="expand-terms-icon">open_in_full</span>
                </button>

                <!-- Close Button -->
                <button type="button"
                        id="close-terms-modal-btn"
                        title="{{ __('mobile.common.close') }}"
                        aria-label="{{ __('mobile.common.close') }}"
                        class="w-8 h-8 rounded-full bg-clinic-bg-subtle hover:bg-rose-500/10 hover:text-rose-500 text-clinic-muted flex items-center justify-center transition-colors cursor-pointer border border-clinic-border/60 shadow-2xs">
                    <span class="material-symbols-outlined text-[16px]">close</span>
                </button>
            </div>
        </div>

        <!-- 🔹 Header Title Section -->
        <div class="flex items-center gap-2.5 pb-3 border-b border-clinic-border shrink-0 pt-1">
            <div class="w-9 h-9 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shadow-2xs shrink-0">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">gavel</span>
            </div>
            <div class="min-w-0 flex-1">
                <h3 class="text-xs sm:text-sm font-black text-clinic-text">{{ __('mobile.register.terms_modal_title') }}</h3>
                <p class="text-[10px] text-clinic-muted font-bold mt-0.5">{{ $displayDoctorName }}</p>
            </div>
        </div>

        <!-- 🔹 Scrollable Terms Content -->
        <div id="terms-modal-scroll" class="flex-1 overflow-y-auto p-1 py-3 space-y-3.5 text-[11px] text-clinic-muted leading-relaxed font-bold hide-scrollbar">
            <!-- Section 1 -->
            <div class="p-3 bg-clinic-bg-subtle/60 rounded-2xl border border-clinic-border/60 space-y-1">
                <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary" aria-hidden="true">shield</span>
                    <span>1. {{ $isAr ? 'سرية وخصوصية البيانات الطبية' : 'Medical Data Confidentiality & Privacy' }}</span>
                </h4>
                <p class="text-[10px] text-justify text-clinic-muted font-semibold leading-relaxed">
                    {{ $isAr
                        ? 'تلتزم العيادة بحماية وتشفير كافة بيانات ملفك الصحي، التحاليل المخبرية، رسم القلب، والروشتات الطبية وفق أعلى معايير الخصوصية والأمان الطبي الدولية (HIPAA-grade). لا يتم مشاركة سجلاتك مع أي طرف خارجي إلا بموافقتك الصريحة أو لشركات التأمين المعتمدة.'
                        : 'The clinic is committed to protecting and encrypting all your health data, laboratory tests, and medical records according to international medical security standards. Your records are not shared without explicit consent.' }}
                </p>
            </div>

            <!-- Section 2 -->
            <div class="p-3 bg-clinic-bg-subtle/60 rounded-2xl border border-clinic-border/60 space-y-1">
                <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary" aria-hidden="true">event_available</span>
                    <span>2. {{ $isAr ? 'سياسة الحجز ومواعيد الكشف' : 'Booking & Appointment Policy' }}</span>
                </h4>
                <p class="text-[10px] text-justify text-clinic-muted font-semibold leading-relaxed">
                    {{ $isAr
                        ? 'يُرجى الحضور قبل موعد الكشف بـ 15 دقيقة لإجراء قياسات العلامات الحيوية الأولية. في حال الرغبة بإعادة الجدولة أو الإلغاء، يرجى تقديم الطلب عبر التطبيق قبل الموعد بـ 3 ساعات على الأقل.'
                        : 'Please arrive 15 minutes prior to appointment time for vital signs checking. For rescheduling or cancellation, submit requests via the app at least 3 hours in advance.' }}
                </p>
            </div>

            <!-- Section 3 -->
            <div class="p-3 bg-clinic-bg-subtle/60 rounded-2xl border border-clinic-border/60 space-y-1">
                <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary" aria-hidden="true">video_camera_front</span>
                    <span>3. {{ $isAr ? 'الاستشارات الطبية عن بُعد (Telehealth)' : 'Telehealth Consultations' }}</span>
                </h4>
                <p class="text-[10px] text-justify text-clinic-muted font-semibold leading-relaxed">
                    {{ $isAr
                        ? 'استشارات الفيديو مخصصة للمتابعات الدورية ومراجعة نتائج التحاليل والأشعة، وليست بديلاً عن التوجه لأقرب طوارئ أو الاتصال بالإسعاف (123) في حالات الأزمات القلبية الحادة أو ضيق التنفس المفاجئ.'
                        : 'Video consultations are designated for periodic follow-ups and reviewing test results. They are not a substitute for emergency services in acute medical crises.' }}
                </p>
            </div>

            <!-- Section 4 -->
            <div class="p-3 bg-clinic-bg-subtle/60 rounded-2xl border border-clinic-border/60 space-y-1">
                <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary" aria-hidden="true">prescriptions</span>
                    <span>4. {{ $isAr ? 'الروشتات الإلكترونية وصرف العلاج' : 'Electronic Prescriptions' }}</span>
                </h4>
                <p class="text-[10px] text-justify text-clinic-muted font-semibold leading-relaxed">
                    {{ $isAr
                        ? 'الروشتات الإلكترونية الصادرة عبر التطبيق معتمدة برقم تسلسلي ورمز QR موثق. يتحمل المريض مسؤولية الالتزام التام بالجرعات المقررة ومواعيد الفحوصات الدورية الموصى بها.'
                        : 'E-prescriptions issued via the app are verified with serial numbers and QR codes. Patients are responsible for strictly adhering to prescribed dosages.' }}
                </p>
            </div>
        </div>

        <!-- 🔹 Accept & Close CTA -->
        <div class="pt-3 border-t border-clinic-border shrink-0">
            <button type="button"
                    id="accept-terms-btn"
                    class="w-full py-3 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black rounded-xl flex items-center justify-center gap-1.5 shadow-md shadow-clinic-primary/25 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">check_circle</span>
                <span>{{ __('mobile.register.terms_modal_accept') }}</span>
            </button>
        </div>

    </div>
</div>
