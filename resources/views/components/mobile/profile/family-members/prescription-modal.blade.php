<!-- 🔹 مودال عرض تفاصيل الروشتة للتابع (Single Prescription Preview Modal) -->
<div id="prescription-preview-modal"
     class="hidden absolute inset-0 z-[100] flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <!-- خلفية معتمة -->
    <div class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs transition-opacity duration-300 cursor-pointer"
         onclick="window.closePrescriptionPreviewModal && window.closePrescriptionPreviewModal()"></div>

    <!-- نافذة المحتوى السفلية -->
    <div
        class="relative w-full max-h-[92%] bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col pointer-events-auto z-10 space-y-4 overflow-y-auto hide-scrollbar text-start animate-slideUp">

        <!-- مقبض السحب -->
        <div class="w-12 h-1.5 bg-clinic-border rounded-full mx-auto -mt-1 mb-2"></div>

        <!-- رأس الروشتة -->
        <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
            <div class="flex items-center gap-2.5">
                <div
                    class="w-10 h-10 rounded-2xl bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center border border-blue-500/20 shrink-0">
                    <span class="material-symbols-outlined text-[20px]">prescriptions</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.family_rx_modal_title') }}</h3>
                    <p class="text-[10px] text-clinic-muted font-medium">{{ __('mobile.profile.components.family_rx_modal_subtitle') }}</p>
                </div>
            </div>
            <button type="button"
                    onclick="window.closePrescriptionPreviewModal && window.closePrescriptionPreviewModal()"
                    class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center border border-clinic-border transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <!-- بطاقة بيانات الروشتة والمريض والطبيب -->
        <div class="bg-clinic-bg-subtle rounded-2xl p-3.5 border border-clinic-border space-y-2">
            <div class="flex items-center justify-between text-[11px]">
                <span class="text-clinic-muted font-bold">{{ __('mobile.profile.components.family_rx_patient_label') }}</span>
                <span id="rx-modal-patient" class="text-clinic-text font-black">{{ __('mobile.profile.components.family_rx_sample_patient') }}</span>
            </div>
            <div class="flex items-center justify-between text-[11px]">
                <span class="text-clinic-muted font-bold">{{ __('mobile.profile.components.family_rx_number_label') }}</span>
                <span id="rx-modal-code" class="text-clinic-primary font-black font-mono">RX-2026-894</span>
            </div>
            <div class="flex items-center justify-between text-[11px]">
                <span class="text-clinic-muted font-bold">{{ __('mobile.profile.components.family_rx_doctor_label') }}</span>
                <span id="rx-modal-doctor" class="text-clinic-text font-black">{{ __('mobile.profile.components.family_rx_sample_doctor') }}</span>
            </div>
            <div class="flex items-center justify-between text-[11px]">
                <span class="text-clinic-muted font-bold">{{ __('mobile.profile.components.family_rx_date_label') }}</span>
                <span id="rx-modal-date" class="text-clinic-muted font-mono font-medium">{{ __('mobile.profile.components.family_rx_sample_date') }}</span>
            </div>
        </div>

        <!-- تفاصيل الدواء الموصوف -->
        <div class="space-y-2">
            <h4 class="text-[11px] font-black text-clinic-text flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary">medication</span>
                <span>{{ __('mobile.profile.components.family_rx_meds_label') }}</span>
            </h4>

            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h5 id="rx-modal-med-name" class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.family_rx_sample_med') }}</h5>
                        <p class="text-[10px] text-clinic-muted font-medium mt-0.5">{{ __('mobile.profile.components.family_rx_sample_pack') }}</p>
                    </div>
                    <span
                        class="text-[9px] font-black px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 shrink-0">
                        {{ __('mobile.profile.components.family_rx_valid_badge') }}
                    </span>
                </div>

                <div class="bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border text-[10px] space-y-1">
                    <p class="font-bold text-clinic-text flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px] text-clinic-primary">schedule</span>
                        <span>{{ __('mobile.profile.components.family_rx_sample_dosage') }}</span>
                    </p>
                    <p class="text-clinic-muted flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px] text-amber-500">info</span>
                        <span>{{ __('mobile.profile.components.family_rx_sample_notes') }}</span>
                    </p>
                </div>
            </div>
        </div>

        <!-- أزرار الإجراء السريعة -->
        <div class="grid grid-cols-2 gap-2.5 pt-2">
            <a href="{{ route('mobile.profile.refill-request') }}"
               class="h-11 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white text-xs font-black rounded-2xl shadow-md shadow-clinic-primary/25 transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">autorenew</span>
                <span>{{ __('mobile.profile.components.family_rx_request_refill') }}</span>
            </a>

            <button type="button"
                    onclick="window.closePrescriptionPreviewModal && window.closePrescriptionPreviewModal()"
                    class="h-11 bg-clinic-bg-subtle hover:bg-clinic-border/50 text-clinic-text border border-clinic-border text-xs font-bold rounded-2xl transition-colors flex items-center justify-center cursor-pointer">
                <span>{{ __('mobile.common.close') }}</span>
            </button>
        </div>

    </div>
</div>
