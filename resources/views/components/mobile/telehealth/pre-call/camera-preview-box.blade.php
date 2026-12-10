@props([
    'doctorName' => null,
    'specialty' => null,
    'appointmentTime' => null,
])

@php
    $doctorName = $doctorName ?? __('mobile.booking.doctor_mini_hero.default_name');
    $specialty = $specialty ?? __('mobile.profile.components.bp_advice_default_specialty');
    $appointmentTime = filled($appointmentTime) ? $appointmentTime : null;
@endphp

<!-- 🌟 نافذة معاينة الكاميرا المتقدمة بنمط كروت العيادة الموحدة -->
<div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3 relative overflow-hidden text-start">
    
    <!-- منطقة بث الكاميرا مع الأزرار العائمة -->
    <div class="relative h-44 rounded-2xl bg-slate-950 overflow-hidden flex items-center justify-center border border-clinic-border shadow-inner group select-none">
        
        <!-- صورة البث المباشر المبدئي -->
        <img id="camera-feed-img" 
             src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=600&auto=format&fit=crop&q=80" 
             alt="Camera Preview" 
             class="w-full h-full object-cover transition-all duration-300 transform scale-100" />
        
        <!-- واجهة إيقاف الكاميرا البديلة عند التعطيل -->
        <div id="camera-off-overlay" class="hidden absolute inset-0 bg-slate-900/95 backdrop-blur-md flex flex-col items-center justify-center text-white space-y-2.5 z-10 transition-all duration-300">
            <div class="w-14 h-14 rounded-2xl bg-white/10 border border-white/20 flex items-center justify-center shadow-lg">
                <span class="material-symbols-outlined text-[28px] text-slate-300">videocam_off</span>
            </div>
            <div class="text-center">
                <p class="text-xs font-black text-slate-200">{{ __('mobile.telehealth.pre_call.cam_paused_desc') }}</p>
                <p class="text-[10px] text-slate-400 font-medium">{{ __('mobile.telehealth.pre_call.cam_paused_hint') }}</p>
            </div>
        </div>

        <!-- شارة البث المباشر ونوع الكاميرا -->
        <div class="absolute top-2.5 start-2.5 z-20 flex items-center gap-1.5 bg-black/60 backdrop-blur-md text-white text-[9.5px] font-bold px-2.5 py-1 rounded-full border border-white/15 shadow-sm">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            <span id="camera-direction-label">{{ __('mobile.telehealth.pre_call.front_cam_hd') }}</span>
        </div>

        <!-- مؤشر التقاط الصوت اللحظي (ميكروفون تفاعلي) -->
        <div id="mic-live-indicator" class="absolute top-2.5 end-2.5 z-20 flex items-center gap-1.5 bg-black/60 backdrop-blur-md text-white text-[9.5px] font-bold px-2.5 py-1 rounded-full border border-white/15 shadow-sm">
            <span id="mic-status-icon" class="material-symbols-outlined text-[13px] text-emerald-400">mic</span>
            <div id="audio-wave-bars" class="flex items-center gap-0.5 h-2.5">
                <span class="w-0.5 h-1.5 bg-emerald-400 rounded-full animate-pulse"></span>
                <span class="w-0.5 h-2.5 bg-emerald-400 rounded-full animate-pulse delay-75"></span>
                <span class="w-0.5 h-2 bg-emerald-400 rounded-full animate-pulse delay-150"></span>
            </div>
            <span id="mic-status-text" class="text-[9px] text-emerald-300 font-medium">{{ __('mobile.telehealth.pre_call.mic_active') }}</span>
        </div>

        <!-- أزرار التحكم السريع العائمة فوق الكاميرا -->
        <div class="absolute bottom-2.5 inset-x-0 z-20 flex items-center justify-center gap-3">
            <!-- زر كتم/تشغيل المايك -->
            <button type="button" 
                    id="btn-toggle-mic-preview" 
                    class="w-9 h-9 rounded-xl bg-black/65 backdrop-blur-md text-white hover:bg-black/85 flex items-center justify-center border border-white/20 transition-all active:scale-90 cursor-pointer shadow-md"
                    title="{{ __('mobile.telehealth.pre_call.toggle_mic_title') }}">
                <span class="material-symbols-outlined text-[18px]">mic</span>
            </button>

            <!-- زر تشغيل/إيقاف الكاميرا -->
            <button type="button" 
                    id="btn-toggle-cam-preview" 
                    class="w-9 h-9 rounded-xl bg-black/65 backdrop-blur-md text-white hover:bg-black/85 flex items-center justify-center border border-white/20 transition-all active:scale-90 cursor-pointer shadow-md"
                    title="{{ __('mobile.telehealth.pre_call.toggle_cam_title') }}">
                <span class="material-symbols-outlined text-[18px]">videocam</span>
            </button>

            <!-- زر قلب الكاميرا (أمامية/خلفية) -->
            <button type="button" 
                    id="btn-flip-cam-preview" 
                    class="w-9 h-9 rounded-xl bg-black/65 backdrop-blur-md text-white hover:bg-black/85 flex items-center justify-center border border-white/20 transition-all active:scale-90 cursor-pointer shadow-md"
                    title="{{ __('mobile.telehealth.pre_call.switch_cam_title') }}">
                <span class="material-symbols-outlined text-[18px]">flip_camera_ios</span>
            </button>
        </div>

    </div>

    <!-- معلومات الموعد والطبيب الاستشاري (تنسيق منظم ومريح بدون أي تداخل) -->
    <div id="camera-preview-doctor-box" class="pt-2.5 border-t border-clinic-border/60 space-y-2">
        <!-- السطر الأول: بيانات الطبيب والحالة -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[17px]">stethoscope</span>
                </div>
                <div class="text-start">
                    <div class="flex items-center gap-1">
                        <h5 class="text-xs font-black text-clinic-text leading-tight">{{ $doctorName }}</h5>
                        <span class="material-symbols-outlined text-[13px] text-clinic-primary fill shrink-0" title="{{ __('mobile.doctor_components.certified_doctor') }}">verified</span>
                    </div>
                    <p class="text-[10px] text-clinic-muted font-medium">{{ $specialty }}</p>
                </div>
            </div>

            <span class="px-2 py-0.5 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-[9.5px] font-black flex items-center gap-1 shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>{{ __('mobile.telehealth.pre_call.ready_to_connect') }}</span>
            </span>
        </div>

        <!-- السطر الثاني: شريط الموعد المنظم بكامل العرض -->
        @if ($appointmentTime)
        <div class="flex items-center justify-between bg-clinic-primary-soft/40 border border-clinic-primary/20 rounded-xl px-3 py-1.5 text-xs">
            <span class="text-[10.5px] text-clinic-muted font-bold flex items-center gap-1">
                <span class="material-symbols-outlined text-[13px] text-clinic-primary">event_available</span>
                <span>{{ __('mobile.telehealth.pre_call.your_appt_label') }}</span>
            </span>
            <span class="text-[10.5px] text-clinic-primary font-black flex items-center gap-1 font-mono">
                <span class="material-symbols-outlined text-[13px]">schedule</span>
                <span class="font-sans font-black">{{ $appointmentTime }}</span>
            </span>
        </div>
        @endif
    </div>

</div>
