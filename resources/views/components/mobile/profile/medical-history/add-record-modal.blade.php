<div id="add-record-modal"
     class="hidden absolute inset-0 z-[95] flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

    <!-- خلفية معتمة -->
    <div id="add-record-backdrop"
         class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs transition-opacity duration-300 cursor-pointer"
         data-on-click="window.closeAddMedicalRecordModal && window.closeAddMedicalRecordModal()"></div>

    <!-- نافذة البوتوم شيت -->
    <div id="add-record-sheet"
         class="relative w-full max-h-[90%] bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col pointer-events-auto z-10 space-y-4 overflow-y-auto hide-scrollbar text-start">

        <!-- مقبض السحب بالأعلى -->
        <div class="w-12 h-1.5 bg-clinic-border/80 hover:bg-clinic-primary rounded-full mx-auto cursor-pointer transition-colors"
             data-on-click="window.closeAddMedicalRecordModal && window.closeAddMedicalRecordModal()"></div>

        <!-- رأس المودال -->
        <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
            <div class="flex items-center gap-2.5">
                <div
                    class="w-9 h-9 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/25">
                    <span class="material-symbols-outlined text-[20px]">medical_information</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.mh_modal_title') }}</h3>
                    <p class="text-[10px] text-clinic-muted font-medium">{{ __('mobile.profile.components.mh_modal_subtitle') }}</p>
                </div>
            </div>
            <button type="button"
                    data-on-click="window.closeAddMedicalRecordModal && window.closeAddMedicalRecordModal()"
                    class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center border border-clinic-border transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <!-- اختيار نوع السجل -->
        <div class="space-y-1.5">
            <label class="text-[10px] font-black text-clinic-text block">{{ __('mobile.profile.components.mh_record_type_label') }}</label>
            <div class="grid grid-cols-3 gap-2" id="record-type-selector">
                <button type="button"
                        class="rec-type-btn py-2 px-1 rounded-xl bg-rose-500 text-white text-[10px] font-bold shadow-2xs cursor-pointer text-center transition-all truncate"
                        data-type="allergy">{{ __('mobile.profile.components.mh_type_allergy') }}
                </button>
                <button type="button"
                        class="rec-type-btn py-2 px-1 rounded-xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border text-[10px] font-bold hover:text-clinic-text transition-all cursor-pointer text-center truncate"
                        data-type="chronic_disease">{{ __('mobile.profile.components.mh_type_chronic') }}
                </button>
                <button type="button"
                        class="rec-type-btn py-2 px-1 rounded-xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border text-[10px] font-bold hover:text-clinic-text transition-all cursor-pointer text-center truncate"
                        data-type="surgery">{{ __('mobile.profile.components.mh_type_surgery') }}
                </button>
            </div>
        </div>

        <!-- اسم الحساسية أو التشخيص -->
        <div class="space-y-1">
            <label class="text-[10px] font-black text-clinic-text block">{{ __('mobile.profile.components.mh_diagnosis_name_label') }}</label>
            <input type="text"
                   id="record-input-name"
                   placeholder="{{ __('mobile.profile.components.mh_diagnosis_placeholder') }}"
                   class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl px-3.5 py-2.5 text-xs text-clinic-text placeholder-clinic-muted/70 focus:outline-none focus:border-clinic-primary transition-colors text-start"/>
        </div>

        <!-- ملاحظات وتفاصيل إضافية -->
        <div class="space-y-1">
            <label class="text-[10px] font-black text-clinic-text block">{{ __('mobile.profile.components.mh_details_label') }}</label>
            <textarea id="record-input-notes"
                      rows="2"
                      placeholder="{{ __('mobile.profile.components.mh_details_placeholder') }}"
                      class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl p-3 text-xs text-clinic-text placeholder-clinic-muted/70 focus:outline-none focus:border-clinic-primary transition-colors text-start resize-none"></textarea>
        </div>

        <!-- أزرار الإجراء السفلية -->
        <div class="grid grid-cols-2 gap-2.5 pt-1">
            <button type="button"
                    data-on-click="window.submitNewMedicalRecord && window.submitNewMedicalRecord()"
                    class="h-11 bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white text-xs font-black rounded-2xl shadow-md shadow-clinic-primary/25 transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                <span>{{ __('mobile.profile.components.mh_save_record_btn') }}</span>
            </button>
            <button type="button"
                    data-on-click="window.closeAddMedicalRecordModal && window.closeAddMedicalRecordModal()"
                    class="h-11 bg-clinic-bg-subtle hover:bg-clinic-border text-clinic-text border border-clinic-border text-xs font-bold rounded-2xl transition-colors flex items-center justify-center cursor-pointer">
                <span>{{ __('mobile.common.cancel') }}</span>
            </button>
        </div>

    </div>
</div>
