<!-- 🔹 مودال عرض تفاصيل كشف التابع (Family Member Appointment Details Modal) -->
<div id="family-appointment-modal"
     class="hidden absolute inset-0 z-[100] flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <!-- خلفية معتمة -->
    <div class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs transition-opacity duration-300 cursor-pointer"
         onclick="window.closeFamilyAppointmentModal && window.closeFamilyAppointmentModal()"></div>

    <!-- نافذة المحتوى السفلية -->
    <div
        class="relative w-full max-h-[85%] bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col pointer-events-auto z-10 space-y-4 overflow-y-auto hide-scrollbar text-start animate-slideUp">

        <!-- مقبض السحب -->
        <div class="w-12 h-1.5 bg-clinic-border rounded-full mx-auto -mt-1 mb-2"></div>

        <!-- رأس المودال -->
        <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
            <div class="flex items-center gap-2.5">
                <div
                    class="w-10 h-10 rounded-2xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center border border-emerald-500/20 shrink-0">
                    <span class="material-symbols-outlined text-[20px]">calendar_month</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.family_appt_title') }}</h3>
                    <p class="text-[10px] text-clinic-muted font-medium">{{ __('mobile.profile.components.family_appt_subtitle') }}</p>
                </div>
            </div>
            <button type="button"
                    onclick="window.closeFamilyAppointmentModal && window.closeFamilyAppointmentModal()"
                    class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center border border-clinic-border transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <!-- تذكرة الموعد -->
        <div class="bg-clinic-bg-subtle rounded-2xl p-4 border border-clinic-border space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <span
                        class="text-[9px] font-black text-emerald-600 dark:text-emerald-400 px-2 py-0.5 rounded-full bg-emerald-500/10 border border-emerald-500/20">
                        {{ __('mobile.profile.components.family_appt_badge') }}
                    </span>
                    <h4 id="appt-modal-spec" class="text-xs font-black text-clinic-text mt-1.5">{{ __('mobile.profile.components.family_appt_sample_spec') }}</h4>
                </div>
                <div
                    class="w-10 h-10 rounded-xl bg-clinic-card border border-clinic-border flex items-center justify-center text-clinic-primary font-mono font-black text-xs">
                    #42
                </div>
            </div>

            <div class="space-y-1.5 text-[11px] pt-1 border-t border-clinic-border/60">
                <p class="flex items-center justify-between">
                    <span class="text-clinic-muted font-medium">{{ __('mobile.profile.components.family_patient_label') }}</span>
                    <span id="appt-modal-patient" class="font-black text-clinic-text">{{ __('mobile.profile.components.family_appt_sample_patient') }}</span>
                </p>
                <p class="flex items-center justify-between">
                    <span class="text-clinic-muted font-medium">{{ __('mobile.profile.components.family_doctor_label') }}</span>
                    <span id="appt-modal-doctor" class="font-bold text-clinic-text">{{ __('mobile.profile.components.family_appt_sample_doctor') }}</span>
                </p>
                <p class="flex items-center justify-between">
                    <span class="text-clinic-muted font-medium">{{ __('mobile.profile.components.family_appt_time_label') }}</span>
                    <span id="appt-modal-date" class="font-black text-clinic-primary font-mono">{{ __('mobile.profile.components.family_appt_sample_date') }}</span>
                </p>
                <p class="flex items-center justify-between">
                    <span class="text-clinic-muted font-medium">{{ __('mobile.profile.components.family_location_label') }}</span>
                    <span class="font-bold text-clinic-text">{{ __('mobile.profile.components.family_appt_sample_location') }}</span>
                </p>
            </div>
        </div>

        <!-- الأزرار -->
        <div class="grid grid-cols-2 gap-2.5 pt-1">
            <a href="{{ route('mobile.booking.queue-tracker') }}"
               class="h-11 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white text-xs font-black rounded-2xl shadow-md shadow-clinic-primary/25 transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">qr_code</span>
                <span>{{ __('mobile.profile.components.family_track_qr') }}</span>
            </a>

            <button type="button"
                    onclick="window.closeFamilyAppointmentModal && window.closeFamilyAppointmentModal()"
                    class="h-11 bg-clinic-bg-subtle hover:bg-clinic-border/50 text-clinic-text border border-clinic-border text-xs font-bold rounded-2xl transition-colors flex items-center justify-center cursor-pointer">
                <span>{{ __('mobile.common.close') }}</span>
            </button>
        </div>

    </div>
</div>
