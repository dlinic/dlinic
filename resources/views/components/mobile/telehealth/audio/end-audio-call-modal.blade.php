{{-- 
    ==============================================================================
    🛑 End Audio Call Confirmation Bottom Sheet Modal Component
    ==============================================================================
--}}
<div id="end-audio-modal-wrapper"
     class="hidden absolute inset-0 z-50 flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

    <!-- خلفية معتمة -->
    <div id="end-audio-backdrop"
         class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs opacity-0 transition-opacity duration-300 cursor-pointer"
         data-on-click="window.closeEndAudioModal && window.closeEndAudioModal()">
    </div>

    <!-- نافذة التأكيد السفلية -->
    <div id="end-audio-sheet"
         class="relative w-full bg-clinic-card rounded-t-[32px] border-t border-clinic-border p-5 pb-6 z-10 transform translate-y-full transition-transform duration-300 select-none shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col space-y-4">
        
        <!-- مقبض السحب -->
        <div class="w-12 h-1.5 rounded-full bg-clinic-border/80 hover:bg-clinic-primary mx-auto cursor-pointer transition-colors"
             data-on-click="window.closeEndAudioModal && window.closeEndAudioModal()"></div>

        <!-- الأيقونة التنبيهية والعنوان -->
        <div class="flex flex-col items-center text-center space-y-2 pt-1">
            <div class="w-14 h-14 rounded-2xl bg-rose-500/15 border border-rose-500/25 text-rose-500 flex items-center justify-center shadow-xs">
                <span class="material-symbols-outlined text-[30px] rotate-[135deg]">call</span>
            </div>
            <h4 class="text-sm font-black text-clinic-text">{{ __('mobile.telehealth.audio.end_modal_title') }}</h4>
            <p class="text-xs text-clinic-muted max-w-[280px] leading-relaxed">
                {{ __('mobile.telehealth.audio.end_modal_confirm', ['doctor' => $doctorName ?? __('mobile.telehealth.video.doctor_fallback_alt')]) }}
            </p>
        </div>

        <!-- أزرار الإجراءات -->
        <div class="flex flex-col gap-2.5 pt-2">
            <a href="{{ route('mobile.telehealth.chat') }}"
               class="w-full py-3.5 px-4 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black transition-all active:scale-[0.98] shadow-md shadow-rose-600/30 flex items-center justify-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">call_end</span>
                <span>{{ __('mobile.telehealth.audio.confirm_end_btn') }}</span>
            </a>

            <button type="button"
                    data-on-click="window.closeEndAudioModal && window.closeEndAudioModal()"
                    class="w-full py-3 px-4 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-text text-xs font-bold transition-all active:scale-[0.98] flex items-center justify-center cursor-pointer">
                <span>{{ __('mobile.telehealth.audio.stay_btn') }}</span>
            </button>
        </div>
    </div>
</div>
