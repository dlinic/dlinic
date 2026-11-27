@props([
    'doctorName' => null,
    'backUrl' => route('mobile.telehealth.chat'),
    'patientAvatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200&auto=format&fit=crop&q=80',
])

@php
    $doctorName = $doctorName ?? __('mobile.telehealth.doctor_fallback');
@endphp

{{-- 
    ==============================================================================
    🎥 Video Consultation Top Header & PiP Component
    ==============================================================================
--}}
<div class="relative z-20 px-4 pb-4 flex items-center justify-between select-none" style="padding-top: max(2.75rem, calc(env(safe-area-inset-top, 0px) + 0.75rem));">
    <!-- Back Button, Doctor Info, and Encryption Counter -->
    <div class="flex items-center gap-3">
        <a href="{{ $backUrl }}" 
           title="{{ __('mobile.telehealth.audio.back_to_chat') }}"
           class="w-9 h-9 rounded-2xl bg-black/40 backdrop-blur-md border border-white/10 flex items-center justify-center text-white hover:bg-black/60 transition-all cursor-pointer active:scale-95">
            <span class="material-symbols-outlined text-[20px] ltr:rotate-180">arrow_forward</span>
        </a>
        <div class="text-start">
            <h3 class="text-xs font-black text-white leading-tight">{{ $doctorName }}</h3>
            <span class="text-[10px] text-emerald-400 font-mono font-bold flex items-center gap-1.5 mt-0.5">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse" id="statusPulseDot"></span>
                <span id="callDurationDisplay">00:00 • {{ __('mobile.telehealth.video.p2p_encrypted') }}</span>
            </span>
        </div>
    </div>

    <!-- Picture-in-Picture Local Camera Window -->
    <div id="pip-container" 
         class="w-24 h-36 rounded-2xl overflow-hidden border border-white/20 shadow-2xl relative bg-slate-900 flex flex-col justify-end p-1.5 group select-none">
        <!-- Local Camera Video -->
        <video id="localVideo" autoplay playsinline muted class="absolute inset-0 w-full h-full object-cover scale-x-[-1] transition-opacity duration-300"></video>
        
        <!-- Patient Fallback Avatar when Camera is Off -->
        <div id="localAvatarFallback" class="absolute inset-0 w-full h-full bg-slate-800/95 flex items-center justify-center opacity-0 transition-opacity duration-300">
            <div class="flex flex-col items-center gap-2">
                <div class="relative w-12 h-12 rounded-full bg-slate-700 border border-white/20 flex items-center justify-center overflow-hidden">
                    <img src="{{ $patientAvatar }}" alt="{{ __('mobile.telehealth.video.patient_avatar_alt') }}" class="w-full h-full object-cover opacity-70" />
                    <span class="absolute inset-0 flex items-center justify-center bg-slate-950/45">
                        <span class="material-symbols-outlined text-[18px] text-white/90">videocam_off</span>
                    </span>
                </div>
                <span class="text-[9px] font-bold text-white/75">{{ __('mobile.telehealth.video.camera_off') }}</span>
            </div>
        </div>

        <!-- User Name Badge -->
        <span class="relative z-10 self-center text-[10px] font-bold bg-black/60 text-white/90 px-2 py-0.5 rounded-md backdrop-blur-xs shadow-xs border border-white/10">{{ __('mobile.telehealth.video.you') }}</span>
        
        <!-- Mic & Camera Status Indicators -->
        <div class="absolute top-1.5 end-1.5 flex items-center gap-1 z-10 pointer-events-none">
            <span id="localMicIndicator" class="hidden w-5 h-5 rounded-full bg-rose-600/90 text-white items-center justify-center shadow-xs">
                <span class="material-symbols-outlined text-[12px]">mic_off</span>
            </span>
            <span id="localCamIndicator" class="hidden w-5 h-5 rounded-full bg-rose-600/90 text-white items-center justify-center shadow-xs">
                <span class="material-symbols-outlined text-[12px]">videocam_off</span>
            </span>
        </div>
    </div>
</div>
