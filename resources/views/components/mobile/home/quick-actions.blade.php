@props([
    'doctorName' => null,
    'prescriptionCount' => 0,
    'labReportCount' => 0,
    'prescriptionCountUnavailable' => false,
    'labReportCountUnavailable' => false,
    'clinicId' => null,
    'hasBookingEnabled' => true,
    'hasVideoEnabled' => true,
])

@php
    $doctorName = $doctorName ?: __('mobile.common.treating_doctor');
@endphp

<section class="space-y-3">
    <div class="flex justify-between items-center px-1">
        <div class="flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[17px] text-clinic-primary">medical_services</span>
            <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">{{ __('mobile.home.clinic_services_title', ['doctor' => $doctorName]) }}</h2>
        </div>
        <span class="text-[10px] text-clinic-muted font-bold">{{ __('mobile.home.instant_booking_followup') }}</span>
    </div>

    <div class="grid grid-cols-2 gap-2.5">

        @if ($hasBookingEnabled)
        <a href="{{ route('mobile.booking', ['clinic_id' => $clinicId]) }}" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-clinic-primary/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
            <div class="flex justify-between items-start">
                <div class="w-10 h-10 rounded-xl bg-clinic-primary-light text-clinic-primary group-hover:bg-clinic-primary group-hover:text-white transition-all flex items-center justify-center border border-clinic-primary/15 shadow-2xs">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">calendar_add_on</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-clinic-primary-light text-clinic-primary text-[9px] font-bold border border-clinic-primary/15">
                    {{ __('mobile.home.book_appointment_badge') }}
                </span>
            </div>
            <div>
                <span class="text-xs text-clinic-text font-bold block group-hover:text-clinic-primary transition-colors">{{ __('mobile.home.in_clinic_booking') }}</span>
                <span class="text-[10px] text-clinic-muted block mt-0.5">{{ __('mobile.home.in_clinic_booking_desc') }}</span>
            </div>
        </a>
        @endif

        @if ($hasVideoEnabled)
        <a href="{{ route('mobile.telehealth.video-call', ['clinic_id' => $clinicId]) }}" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-emerald-500/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
            <div class="flex justify-between items-start">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 group-hover:bg-emerald-500 group-hover:text-white transition-all flex items-center justify-center border border-emerald-500/15 shadow-2xs">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">video_camera_front</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-300 text-[9px] font-bold flex items-center gap-1 border border-emerald-500/15">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    {{ __('mobile.home.online_consultation_badge') }}
                </span>
            </div>
            <div>
                <span class="text-xs text-clinic-text font-bold block group-hover:text-emerald-600 transition-colors">{{ __('mobile.home.video_consultation') }}</span>
                <span class="text-[10px] text-clinic-muted block mt-0.5">{{ __('mobile.home.video_consultation_desc') }}</span>
            </div>
        </a>
        @endif

        <a href="{{ route('mobile.profile.prescriptions', ['clinic_id' => $clinicId]) }}" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-indigo-500/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
            <div class="flex justify-between items-start">
                <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 group-hover:bg-indigo-600 group-hover:text-white transition-all flex items-center justify-center border border-indigo-500/15 shadow-2xs">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">prescriptions</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-indigo-500/10 text-indigo-600 dark:text-indigo-300 text-[9px] font-bold border border-indigo-500/15">
                    {{ $prescriptionCountUnavailable ? __('mobile.home.data_unavailable') : __('mobile.home.prescriptions_count', ['count' => $prescriptionCount]) }}
                </span>
            </div>
            <div>
                <span class="text-xs text-clinic-text font-bold block group-hover:text-indigo-600 transition-colors">{{ __('mobile.home.my_prescriptions') }}</span>
                <span class="text-[10px] text-clinic-muted block mt-0.5">{{ __('mobile.home.my_prescriptions_desc') }}</span>
            </div>
        </a>

        <a href="{{ route('mobile.profile.lab-reports', ['clinic_id' => $clinicId]) }}" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-amber-500/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
            <div class="flex justify-between items-start">
                <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 group-hover:bg-amber-600 group-hover:text-white transition-all flex items-center justify-center border border-amber-500/15 shadow-2xs">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">biotech</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-600 dark:text-amber-300 text-[9px] font-bold border border-amber-500/15">
                    {{ $labReportCountUnavailable ? __('mobile.home.data_unavailable') : __('mobile.home.lab_reports_count', ['count' => $labReportCount]) }}
                </span>
            </div>
            <div>
                <span class="text-xs text-clinic-text font-bold block group-hover:text-amber-600 transition-colors">{{ __('mobile.home.send_lab_tests') }}</span>
                <span class="text-[10px] text-clinic-muted block mt-0.5">{{ __('mobile.home.send_lab_tests_desc') }}</span>
            </div>
        </a>


    </div>
</section>
