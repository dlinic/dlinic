{{-- 
    ==============================================================================
    🌟 Telehealth Post-Call Summary Bottom Sheet Modal
    ==============================================================================
--}}
@props([
    'doctorName' => null,
    'doctorAvatar' => null,
    'specialty' => null,
    'userRole' => 'patient',
])

@php
    $doctorName = $doctorName ?? __('mobile.telehealth.video.doctor_fallback_alt');
    $specialty = $specialty ?? __('mobile.telehealth.specialty_fallback');
@endphp

<div id="post-call-summary-modal-wrapper"
     class="hidden absolute inset-0 z-50 flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

    <!-- خلفية معتمة غير قابلة للإغلاق العشوائي للحفاظ على توثيق الاستشارة -->
    <div id="post-call-backdrop"
         class="absolute inset-0 bg-slate-950/80 backdrop-blur-sm opacity-0 transition-opacity duration-300">
    </div>

    <!-- نافذة الملخص السفلية -->
    <div id="post-call-sheet"
         class="relative w-full bg-clinic-card rounded-t-[32px] border-t border-clinic-border p-5 pb-7 z-10 transform translate-y-full transition-transform duration-300 select-none shadow-[0_-20px_50px_rgba(0,0,0,0.5)] flex flex-col space-y-4">
        
        <!-- مقبض النافذة -->
        <div class="w-12 h-1.5 rounded-full bg-clinic-border/80 mx-auto"></div>

        <!-- رأس الملخص وأيقونة النجاح -->
        <div class="flex flex-col items-center text-center space-y-2 pt-1">
            <div class="w-16 h-16 rounded-3xl bg-emerald-500/15 border border-emerald-500/25 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shadow-xs">
                <span class="material-symbols-outlined text-[34px]">verified</span>
            </div>
            
            <div class="space-y-1">
                <span class="inline-flex items-center gap-1.5 text-[10px] font-black px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>{{ __('mobile.telehealth.video.completed_badge') }}</span>
                </span>
                <h4 class="text-base font-black text-clinic-text">{{ __('mobile.telehealth.video.summary_title') }}</h4>
                <p class="text-xs text-clinic-muted max-w-[300px] mx-auto leading-relaxed">
                    {{ __('mobile.telehealth.video.summary_desc') }}
                </p>
            </div>
        </div>

        <!-- Doctor & Session Details Card -->
        <div class="bg-clinic-bg-subtle/80 rounded-2xl p-3.5 border border-clinic-border/60 flex items-center justify-between gap-3 text-start">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-clinic-primary/10 border border-clinic-primary/20 overflow-hidden shrink-0 flex items-center justify-center">
                    @if ($doctorAvatar)
                        <img src="{{ $doctorAvatar }}" alt="{{ $doctorName }}" class="w-full h-full object-cover">
                    @else
                        <span class="material-symbols-outlined text-[24px] text-clinic-primary">person</span>
                    @endif
                </div>
                <div class="min-w-0">
                    <h5 class="text-xs sm:text-sm font-black text-clinic-text truncate">{{ $doctorName }}</h5>
                    <p class="text-[10.5px] text-clinic-muted font-medium truncate">{{ $specialty }}</p>
                </div>
            </div>

            <div class="text-end shrink-0">
                <span class="text-[10px] text-clinic-muted font-bold block">{{ __('mobile.telehealth.video.session_duration_label') }}</span>
                <span id="post-call-duration-badge" class="text-xs font-mono font-black text-clinic-primary">00:00</span>
            </div>
        </div>

        <!-- Prescription & Recommendations Notice -->
        <div class="bg-clinic-primary/10 border border-clinic-primary/20 rounded-2xl p-3 flex items-start gap-2.5 text-start">
            <span class="material-symbols-outlined text-[20px] text-clinic-primary shrink-0 mt-0.5">prescriptions</span>
            <div class="text-xs space-y-0.5">
                <strong class="font-black text-clinic-text block">{{ __('mobile.telehealth.video.rx_notice_title') }}</strong>
                <p class="text-[11px] text-clinic-muted leading-relaxed">
                    {{ __('mobile.telehealth.video.rx_notice_desc') }}
                </p>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-col gap-2 pt-1">
            <a href="{{ route('mobile.profile.prescriptions') }}"
               class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-emerald-600 via-emerald-500 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-xs font-black transition-all active:scale-[0.98] shadow-md shadow-emerald-500/25 flex items-center justify-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-[19px]">prescriptions</span>
                <span>{{ __('mobile.telehealth.video.view_rx_btn') }}</span>
            </a>

            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('mobile.home') }}"
                   class="py-2.5 px-3 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-text text-xs font-bold transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">home</span>
                    <span>{{ __('mobile.telehealth.video.home_btn') }}</span>
                </a>

                <a href="{{ route('mobile.booking', ['visit_type' => 'online']) }}"
                   class="py-2.5 px-3 rounded-2xl bg-clinic-primary/10 hover:bg-clinic-primary/20 border border-clinic-primary/20 text-clinic-primary text-xs font-black transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">calendar_month</span>
                    <span>{{ __('mobile.telehealth.video.book_new_consult_btn') }}</span>
                </a>
            </div>
        </div>
    </div>
</div>
