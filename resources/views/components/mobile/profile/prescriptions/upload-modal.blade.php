<!-- 🌟 مودال تصوير ورفع روشتة جديدة -->
<div id="prescription-upload-modal" class="hidden absolute inset-0 z-[90] flex items-end justify-center">
    <!-- خلفية معتمة -->
    <div class="absolute inset-0 bg-slate-950/70 backdrop-blur-xs transition-opacity" 
         data-on-click="window.closePrescriptionUploadModal && window.closePrescriptionUploadModal()"></div>

    <!-- نافذة المودال المنبثقة -->
    <div class="relative w-full max-w-sm bg-clinic-card rounded-t-3xl sm:rounded-3xl p-5 border border-clinic-border shadow-2xl space-y-4 text-start z-10 transition-all transform select-none" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        
        <!-- رأس المودال -->
        <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">photo_camera</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.rx_upload_modal_title') }}</h3>
                    <p class="text-[10px] text-clinic-muted font-medium">{{ __('mobile.profile.components.rx_upload_modal_subtitle') }}</p>
                </div>
            </div>
            <button type="button" 
                    data-on-click="window.closePrescriptionUploadModal && window.closePrescriptionUploadModal()"
                    class="w-7 h-7 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center transition-colors">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>

        <!-- خيارات الرفع -->
        <div class="space-y-3">
            <!-- 1. عنوان الروشتة -->
            <div>
                <label for="rx-title-input" class="text-[10px] font-bold text-clinic-muted block mb-1">{{ __('mobile.profile.components.rx_title_required') }}</label>
                <input type="text" 
                       id="rx-title-input"
                       placeholder="{{ __('mobile.profile.components.rx_title_placeholder') }}"
                       class="w-full text-xs font-medium p-2.5 rounded-xl border border-clinic-border bg-clinic-bg text-clinic-text focus:outline-none focus:border-clinic-primary transition-colors text-start" />
            </div>

            <!-- 2. اختيار الملف / الصورة -->
            <div>
                <label class="block p-4 rounded-2xl border-2 border-dashed border-clinic-border hover:border-clinic-primary/50 bg-clinic-bg-subtle/50 text-center cursor-pointer transition-colors group">
                    <input type="file" accept="image/*,.pdf" class="hidden" id="prescription-file-input" data-on-change="window.handlePrescriptionFileSelected && window.handlePrescriptionFileSelected(this)" />
                    <div class="space-y-1.5 flex flex-col items-center">
                        <div class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center group-hover:scale-110 transition-transform">
                            <span class="material-symbols-outlined text-[22px]">upload_file</span>
                        </div>
                        <span class="text-xs font-black text-clinic-text block">{{ __('mobile.profile.components.rx_pick_file_label') }}</span>
                        <span class="text-[10px] text-clinic-muted block font-medium">{{ __('mobile.profile.components.rx_pick_file_hint') }}</span>
                    </div>
                </label>
            </div>

            <!-- معاينة الملف / الصورة المحددة -->
            <div id="rx-upload-preview-box" class="hidden p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border items-center justify-between">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="material-symbols-outlined text-clinic-primary text-[20px]">description</span>
                    <div class="min-w-0">
                        <span id="rx-upload-filename" class="text-xs font-bold text-clinic-text truncate font-mono block"></span>
                        <span id="rx-upload-filesize" class="text-[9px] text-clinic-muted block" dir="ltr"></span>
                    </div>
                </div>
                <button type="button" data-on-click="window.resetPrescriptionFile && window.resetPrescriptionFile()" class="text-red-500 hover:text-red-600 p-1">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>

            <!-- ملاحظة اختيارية -->
            <div>
                <label for="rx-note-input" class="text-[10px] font-bold text-clinic-muted block mb-1">{{ __('mobile.profile.components.rx_note_optional') }}</label>
                <input type="text" 
                       id="rx-note-input"
                       placeholder="{{ __('mobile.profile.components.rx_note_placeholder') }}"
                       class="w-full text-xs font-medium p-2.5 rounded-xl border border-clinic-border bg-clinic-bg text-clinic-text focus:outline-none focus:border-clinic-primary transition-colors text-start" />
            </div>
        </div>

        <!-- أزرار الإجراء -->
        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-clinic-border/60">
            <button type="button" 
                    id="rx-submit-upload-btn"
                    data-on-click="window.submitPrescriptionUpload && window.submitPrescriptionUpload()"
                    class="bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black py-2.5 rounded-xl shadow-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">cloud_upload</span>
                <span>{{ __('mobile.profile.rx_confirm_save_btn') }}</span>
            </button>
            <button type="button"
                    data-on-click="window.closePrescriptionUploadModal && window.closePrescriptionUploadModal()"
                    class="bg-clinic-bg-subtle hover:bg-clinic-border/50 text-clinic-muted text-xs font-bold py-2.5 rounded-xl transition-colors cursor-pointer">
                {{ __('mobile.common.cancel') }}
            </button>
        </div>

    </div>
</div>
