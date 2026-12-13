@props([
    'doctorName' => null,
    'upcomingMonth' => null,
    'upcomingDate' => null,
    'upcomingType' => null,
    'upcomingDoctor' => null,
    'upcomingTime' => null,
    'upcomingBranch' => null,
    'isOnline' => false,
    'upcomingPrep' => null,
    'status' => null,
    'manageHref' => null,
    'appointmentsHref' => null,
    'mapHref' => null,
    'chatHref' => null,
])

@php
    $doctorName = $doctorName ?: __('mobile.common.treating_doctor');
    $upcomingMonth = $upcomingMonth ?: '';
    $upcomingType = $upcomingType ?: __('mobile.home.appointment_type_default');
    $upcomingDoctor = $upcomingDoctor ?: '';
    $upcomingTime = $upcomingTime ?: '—';
    $upcomingBranch = $upcomingBranch ?: __('mobile.home.branch_default');
    $upcomingPrep = $upcomingPrep ?: __('mobile.home.appointment_prep_default');
    $status = $status ?: __('mobile.home.appointment_confirmed');
@endphp

<section class="space-y-2.5">
    <div class="flex justify-between items-center px-1">
        <div class="flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[17px] text-clinic-primary">calendar_clock</span>
            <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">{{ __('mobile.home.next_appointment_with', ['doctor' => $doctorName]) }}</h2>
        </div>
        <a href="{{ $appointmentsHref ?: route('mobile.appointments') }}" class="text-clinic-primary text-[11px] font-bold hover:underline flex items-center gap-0.5">
            <span>{{ __('mobile.home.appointments_log') }}</span>
            <span class="material-symbols-outlined text-[13px] rtl:rotate-0 ltr:rotate-180">arrow_back</span>
        </a>
    </div>

    <div class="bg-clinic-card border border-clinic-primary/20 rounded-2xl p-3.5 shadow-sm space-y-3 relative overflow-hidden">
        <div class="absolute top-0 start-0 bottom-0 w-1 bg-clinic-primary"></div>

        <div class="flex items-start justify-between gap-2.5 ps-1">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-12 h-12 bg-clinic-primary-light border border-clinic-primary/20 rounded-xl flex flex-col items-center justify-center shrink-0 shadow-2xs">
                    <span class="text-[9px] font-bold text-clinic-primary uppercase leading-none">{{ $upcomingMonth }}</span>
                    <span class="text-clinic-primary font-black text-base leading-none mt-1">{{ $upcomingDate }}</span>
                </div>
                <div class="min-w-0">
                    <h3 id="apt-type" class="text-xs text-clinic-text font-bold leading-tight truncate">{{ $upcomingType }}</h3>
                    <div class="flex items-center gap-1 text-clinic-muted text-[10px] mt-1">
                        <span class="material-symbols-outlined text-[13px] text-clinic-primary shrink-0" aria-hidden="true">stethoscope</span>
                        <span id="apt-doctor" class="font-medium truncate">{{ $upcomingDoctor }}</span>
                    </div>
                </div>
            </div>
            
            <span id="apt-status" class="px-2 py-0.5 bg-clinic-success-light text-clinic-success font-bold rounded-full text-[9px] flex items-center gap-1 border border-clinic-success/30 shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-clinic-success animate-pulse"></span>
                <span>{{ $status }}</span>
            </span>
        </div>

        <div class="grid grid-cols-2 gap-2 py-2 border-y border-clinic-primary/10 text-xs">
            <div class="flex items-center gap-2 bg-clinic-primary/[0.04] p-2 rounded-xl border border-clinic-primary/10 min-w-0">
                <div class="w-7 h-7 rounded-lg bg-clinic-primary-light text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/15">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">schedule</span>
                </div>
                <div class="min-w-0">
                    <span class="text-[8px] text-clinic-muted block leading-tight">{{ __('mobile.home.scheduled_time') }}</span>
                    <span id="apt-time" class="font-bold text-[11px] text-clinic-text truncate block mt-0.5">{{ $upcomingTime }}</span>
                </div>
            </div>
            <div class="flex items-center gap-2 bg-clinic-primary/[0.04] p-2 rounded-xl border border-clinic-primary/10 min-w-0">
                <div class="w-7 h-7 rounded-lg bg-clinic-primary-light text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/15">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">{{ $isOnline ? 'video_camera_front' : 'location_on' }}</span>
                </div>
                <div class="min-w-0">
                    <span class="text-[8px] text-clinic-muted block leading-tight">{{ $isOnline ? __('mobile.home.online_place_label') : __('mobile.home.branch_label') }}</span>
                    <span id="apt-branch" class="font-bold text-[11px] text-clinic-text truncate block mt-0.5">{{ $upcomingBranch }}</span>
                </div>
            </div>
        </div>

        <div class="bg-amber-500/10 border border-amber-500/25 rounded-xl p-2.5 flex items-center gap-2 text-[10px] text-amber-900 dark:text-amber-300">
            <span class="material-symbols-outlined text-[16px] text-amber-600 shrink-0" aria-hidden="true">info</span>
            <span class="font-medium leading-relaxed line-clamp-3">{{ $upcomingPrep }}</span>
        </div>

        <div class="flex gap-2 pt-0.5">
            @if($manageHref)
            <a href="{{ $manageHref }}" class="flex-1 py-2.5 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-98 text-white font-bold text-xs rounded-xl text-center flex items-center justify-center gap-1.5 shadow-xs transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">qr_code_2</span>
                <span>{{ __('mobile.home.view_ticket') }}</span>
            </a>
            @endif
            @if($mapHref)
            <a href="{{ $mapHref }}" target="_blank" rel="noopener noreferrer" class="w-10 h-10 bg-clinic-primary/[0.05] text-clinic-primary hover:bg-clinic-primary hover:text-white rounded-xl flex items-center justify-center border border-clinic-primary/15 active:scale-95 transition-all cursor-pointer" title="{{ __('mobile.home.directions_title') }}" aria-label="{{ __('mobile.home.directions_aria') }}">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">directions</span>
            </a>
            @endif
            @if($chatHref)
            <a href="{{ $chatHref }}" class="w-10 h-10 bg-clinic-primary/[0.05] text-clinic-primary hover:bg-clinic-primary hover:text-white rounded-xl flex items-center justify-center border border-clinic-primary/15 active:scale-95 transition-all cursor-pointer" title="{{ __('mobile.home.appointment_chat_aria') }}" aria-label="{{ __('mobile.home.appointment_chat_aria') }}">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chat</span>
            </a>
            @endif
        </div>
    </div>
</section>
