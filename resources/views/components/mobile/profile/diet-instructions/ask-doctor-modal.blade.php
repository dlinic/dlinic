@props(['doctor'])

<div id="ask-doctor-modal"
     class="hidden absolute inset-0 z-[95] flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

    <!-- خلفية معتمة -->
    <div id="ask-doctor-backdrop"
         class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs transition-opacity duration-300 cursor-pointer"
         data-on-click="window.closeAskDoctorModal && window.closeAskDoctorModal()"></div>

    <!-- نافذة البوتوم شيت -->
    <div id="ask-doctor-sheet"
         class="relative w-full max-h-[90%] bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col pointer-events-auto z-10 space-y-4 overflow-y-auto hide-scrollbar text-start">

        <!-- مقبض السحب بالأعلى -->
        <div class="w-12 h-1.5 bg-clinic-border/80 hover:bg-clinic-primary rounded-full mx-auto cursor-pointer transition-colors"
             data-on-click="window.closeAskDoctorModal && window.closeAskDoctorModal()"></div>

        <!-- رأس المودال -->
        <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
            <div class="flex items-center gap-2.5">
                <div
                    class="w-9 h-9 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/25">
                    <span class="material-symbols-outlined text-[20px]">chat</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.diet_ask_title') }}</h3>
                    <p class="text-[10px] text-clinic-muted font-medium">{{ __('mobile.profile.components.diet_ask_subtitle', ['doctor' => $doctor['name']]) }}</p>
                </div>
            </div>
            <button type="button"
                    data-on-click="window.closeAskDoctorModal && window.closeAskDoctorModal()"
                    class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center border border-clinic-border transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <!-- اختيار موضوع الاستفسار -->
        <div class="space-y-1.5">
            <label class="text-[10px] font-black text-clinic-text block">{{ __('mobile.profile.components.diet_topic_label') }}</label>
            <div class="grid grid-cols-3 gap-2" id="inquiry-topic-group">
                <button type="button"
                        class="inquiry-topic-btn py-2 px-1 rounded-xl bg-clinic-primary text-white text-[10px] font-bold shadow-2xs cursor-pointer text-center transition-all truncate"
                        data-topic="{{ __('mobile.profile.components.diet_topic_nutrition') }}">{{ __('mobile.profile.components.diet_topic_nutrition') }}
                </button>
                <button type="button"
                        class="inquiry-topic-btn py-2 px-1 rounded-xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border text-[10px] font-bold hover:text-clinic-text transition-all cursor-pointer text-center truncate"
                        data-topic="{{ __('mobile.profile.components.diet_topic_activity') }}">{{ __('mobile.profile.components.diet_topic_activity') }}
                </button>
                <button type="button"
                        class="inquiry-topic-btn py-2 px-1 rounded-xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border text-[10px] font-bold hover:text-clinic-text transition-all cursor-pointer text-center truncate"
                        data-topic="{{ __('mobile.profile.components.diet_topic_meds') }}">{{ __('mobile.profile.components.diet_topic_meds') }}
                </button>
            </div>
        </div>

        <!-- نص السؤال -->
        <div class="space-y-1">
            <label class="text-[10px] font-black text-clinic-text block">{{ __('mobile.profile.components.diet_question_details') }}</label>
            <textarea id="doctor-inquiry-text"
                      rows="3"
                      placeholder="{{ __('mobile.profile.components.diet_question_placeholder') }}"
                      class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl p-3 text-xs text-clinic-text placeholder-clinic-muted/70 focus:outline-none focus:border-clinic-primary transition-colors text-start resize-none"></textarea>
        </div>

        <!-- شارة التنبيه الطبية -->
        <div
            class="p-2.5 rounded-2xl bg-amber-500/10 border border-amber-500/20 flex items-center gap-2 text-[10px] text-amber-700 dark:text-amber-300 font-bold">
            <span class="material-symbols-outlined text-[16px] text-amber-500 shrink-0">info</span>
            <span>{{ __('mobile.profile.components.diet_reply_sla') }}</span>
        </div>

        <!-- أزرار الإجراء السفلية -->
        <div class="grid grid-cols-2 gap-2.5 pt-1">
            <button type="button"
                    data-on-click="window.submitDoctorInquiry && window.submitDoctorInquiry()"
                    class="h-11 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black rounded-2xl shadow-xs transition-all flex items-center justify-center gap-1.5 border border-clinic-primary cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">send</span>
                <span>{{ __('mobile.profile.components.send_inquiry_btn') }}</span>
            </button>
            <button type="button"
                    data-on-click="window.closeAskDoctorModal && window.closeAskDoctorModal()"
                    class="h-11 bg-clinic-bg-subtle hover:bg-clinic-border text-clinic-text border border-clinic-border text-xs font-bold rounded-2xl transition-colors flex items-center justify-center cursor-pointer">
                <span>{{ __('mobile.common.cancel') }}</span>
            </button>
        </div>

    </div>
</div>
