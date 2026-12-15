@props([
    'clinicInfo' => [],
    'clinicId' => null,
])

@php
    $name = $clinicInfo['name'] ?? __('mobile.telehealth.chat.clinic_default_name');
    $doctor = $clinicInfo['doctor_name'] ?? __('mobile.telehealth.doctor_fallback');
    $phone = filled($clinicInfo['phone'] ?? null) ? $clinicInfo['phone'] : null;
    $address = filled($clinicInfo['address'] ?? null) ? $clinicInfo['address'] : null;
    $specialty = $clinicInfo['specialty'] ?? __('mobile.telehealth.chat.general_medicine');
    $workingHours = filled($clinicInfo['working_hours'] ?? null) && $clinicInfo['working_hours'] !== '—' ? $clinicInfo['working_hours'] : null;
    $cId = $clinicId ?? ($clinicInfo['id'] ?? 1);
@endphp

{{--
    ==============================================================================
    🏥 Clinic Details & Contact Information Bottom Sheet Modal
    ==============================================================================
--}}
<div id="clinic-details-modal-wrapper"
     class="hidden absolute inset-0 z-[95] flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

    <!-- خلفية معتمة -->
    <div id="clinic-details-backdrop"
         class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs opacity-0 transition-opacity duration-300 cursor-pointer"
         data-on-click="window.closeClinicDetailsSheet && window.closeClinicDetailsSheet()">
    </div>

    <!-- نافذة البوتوم شيت -->
    <div id="clinic-details-sheet"
         class="relative w-full max-h-[85%] bg-clinic-card rounded-t-[32px] border-t border-clinic-border p-5 pb-7 z-10 transform translate-y-full transition-transform duration-300 select-none shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col space-y-4 overflow-y-auto hide-scrollbar">
        <!-- مقبض السحب -->
        <div class="w-12 h-1.5 rounded-full bg-clinic-border/80 hover:bg-clinic-primary mx-auto cursor-pointer transition-colors"
             data-on-click="window.closeClinicDetailsSheet && window.closeClinicDetailsSheet()"></div>

        <!-- رأس الشيت -->
        <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shadow-2xs">
                    <span class="material-symbols-outlined text-[22px]">domain</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text leading-tight">{{ $name }}</h3>
                    <p class="text-[10px] text-clinic-muted font-bold mt-0.5">{{ $specialty }} • {{ $doctor }}</p>
                </div>
            </div>
            <button type="button"
                    data-on-click="window.closeClinicDetailsSheet && window.closeClinicDetailsSheet()"
                    class="w-7 h-7 rounded-lg bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer transition-colors">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>

        <!-- كروت معلومات العيادة -->
        <div class="space-y-2.5">
            <!-- مواعيد العمل -->
            @if ($workingHours)
            <div class="p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border flex items-start gap-3">
                <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-500/20">
                    <span class="material-symbols-outlined text-[18px]">schedule</span>
                </div>
                <div class="min-w-0">
                    <h4 class="text-[11px] font-black text-clinic-text">{{ __('mobile.telehealth.chat.working_hours_title') }}</h4>
                    <p class="text-[10.5px] text-clinic-muted font-medium mt-0.5 leading-relaxed">{{ $workingHours }}</p>
                </div>
            </div>
            @endif

            <!-- العنوان والفرع -->
            @if ($address)
            <div class="p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border flex items-start gap-3">
                <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 border border-blue-500/20">
                    <span class="material-symbols-outlined text-[18px]">location_on</span>
                </div>
                <div class="min-w-0">
                    <h4 class="text-[11px] font-black text-clinic-text">{{ __('mobile.telehealth.chat.clinic_branch_title') }}</h4>
                    <p class="text-[10.5px] text-clinic-muted font-medium mt-0.5 leading-relaxed">{{ $address }}</p>
                </div>
            </div>
            @endif

            <!-- الهاتف والاتصال السريع -->
            @if ($phone)
            <div class="p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/20">
                        <span class="material-symbols-outlined text-[18px]">call</span>
                    </div>
                    <div class="min-w-0">
                        <h4 class="text-[11px] font-black text-clinic-text">{{ __('mobile.telehealth.chat.clinic_phone_title') }}</h4>
                        <p dir="ltr" class="text-[11px] text-clinic-text font-bold font-mono mt-0.5 text-start">{{ $phone }}</p>
                    </div>
                </div>
                <a href="tel:{{ $phone }}" class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-[11px] font-black hover:bg-emerald-700 transition-colors shrink-0 flex items-center gap-1 shadow-2xs">
                    <span class="material-symbols-outlined text-[14px]">call</span>
                    <span>{{ __('mobile.telehealth.chat.call_btn') }}</span>
                </a>
            </div>
            @endif
        </div>

        <!-- أزرار الإجراءات السريعة -->
        <div class="pt-1">
            <a href="{{ route('mobile.booking', ['clinic_id' => $cId, 'return_url' => '/mobile/telehealth/chat']) }}"
               class="w-full py-3.5 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover text-white font-black text-xs flex items-center justify-center gap-2 shadow-xs shadow-clinic-primary/25 transition-all active:scale-95">
                <span class="material-symbols-outlined text-xl">calendar_month</span>
                <span>{{ __('mobile.telehealth.chat.book_in_clinic_btn') }}</span>
            </a>
        </div>
    </div>
</div>
