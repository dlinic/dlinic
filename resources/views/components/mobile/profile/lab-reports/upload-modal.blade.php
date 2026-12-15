<!-- 🌟 مودال رفع تقرير طبي أو تحليل جديد -->
<div id="lab-upload-modal" class="hidden absolute inset-0 z-[90] flex items-end justify-center" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <!-- خلفية معتمة -->
    <div class="absolute inset-0 bg-slate-950/70 backdrop-blur-xs transition-opacity" 
         data-on-click="window.closeLabUploadModal && window.closeLabUploadModal()"></div>

    <!-- نافذة المودال -->
    <div class="relative w-full max-w-sm bg-clinic-card rounded-t-3xl sm:rounded-3xl p-5 border border-clinic-border shadow-2xl space-y-3.5 text-start z-10 transition-all transform select-none max-h-[90vh] overflow-y-auto hide-scrollbar">
        
        <!-- رأس المودال -->
        <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center border border-purple-500/20">
                    <span class="material-symbols-outlined text-[18px]">upload_file</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.lab_upload_modal_title') }}</h3>
                    <p class="text-[10px] text-clinic-muted font-medium">{{ __('mobile.profile.components.lab_upload_modal_subtitle') }}</p>
                </div>
            </div>
            <button type="button" 
                    data-on-click="window.closeLabUploadModal && window.closeLabUploadModal()"
                    class="w-7 h-7 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center transition-colors">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>

        <!-- أزرار اختيار المصدر (كاميرا أو استوديو / ملف PDF) -->
        <div class="grid grid-cols-2 gap-2">
            <!-- زر الكاميرا -->
            <label class="p-3 rounded-2xl border border-clinic-border bg-clinic-bg-subtle/70 hover:border-clinic-primary/50 text-center cursor-pointer transition-colors group flex flex-col items-center gap-1.5 active:scale-[0.98]">
                <input type="file" accept="image/*" capture="environment" class="hidden" id="lab-camera-input" data-on-change="window.handleLabFileSelected && window.handleLabFileSelected(this)" />
                <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center group-hover:scale-105 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">photo_camera</span>
                </div>
                <span class="text-[11px] font-black text-clinic-text block">{{ __('mobile.profile.components.lab_capture_camera') }}</span>
                <span class="text-[9px] text-clinic-muted block font-medium">{{ __('mobile.profile.components.lab_capture_camera_desc') }}</span>
            </label>

            <!-- زر الاستوديو / الملفات -->
            <label class="p-3 rounded-2xl border border-clinic-border bg-clinic-bg-subtle/70 hover:border-clinic-primary/50 text-center cursor-pointer transition-colors group flex flex-col items-center gap-1.5 active:scale-[0.98]">
                <input type="file" accept="image/*,.pdf" class="hidden" id="lab-file-input" data-on-change="window.handleLabFileSelected && window.handleLabFileSelected(this)" />
                <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center group-hover:scale-105 transition-transform">
                    <span class="material-symbols-outlined text-[18px]">image</span>
                </div>
                <span class="text-[11px] font-black text-clinic-text block">{{ __('mobile.profile.components.lab_pick_gallery') }}</span>
                <span class="text-[9px] text-clinic-muted block font-medium">{{ __('mobile.profile.components.lab_pick_gallery_desc') }}</span>
            </label>
        </div>

        <!-- معاينة الملف المختار -->
        <div id="lab-upload-preview-box" class="hidden p-3 rounded-2xl bg-clinic-bg-subtle border border-clinic-border items-center justify-between">
            <div class="flex items-center gap-2 min-w-0">
                <span class="material-symbols-outlined text-clinic-primary text-[20px]">description</span>
                <div class="min-w-0">
                    <span id="lab-upload-filename" class="text-xs font-bold text-clinic-text truncate font-mono block"></span>
                    <span id="lab-upload-filesize" class="text-[9px] text-clinic-muted block" dir="ltr"></span>
                </div>
            </div>
            <button type="button" data-on-click="window.resetLabUploadFile && window.resetLabUploadFile()" class="text-red-500 hover:text-red-600 p-1">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <!-- اسم الفحص / التحليل -->
        <div class="space-y-1">
            <label for="lab-title-input" class="text-[10px] font-bold text-clinic-muted block">{{ __('mobile.profile.components.lab_name_required') }}</label>
            <input type="text" 
                   id="lab-title-input" 
                   placeholder="{{ __('mobile.profile.components.lab_name_placeholder') }}"
                   class="w-full text-xs font-medium p-2.5 rounded-xl border border-clinic-border bg-clinic-bg text-clinic-text focus:outline-none focus:border-clinic-primary transition-colors text-start" />
        </div>

        <!-- اسم المعمل أو مركز الأشعة -->
        <div class="space-y-1">
            <label for="lab-name-input" class="text-[10px] font-bold text-clinic-muted block">{{ __('mobile.profile.components.lab_center_required') }}</label>
            <input type="text" 
                   id="lab-name-input" 
                   placeholder="{{ __('mobile.profile.components.lab_center_placeholder') }}"
                   class="w-full text-xs font-medium p-2.5 rounded-xl border border-clinic-border bg-clinic-bg text-clinic-text focus:outline-none focus:border-clinic-primary transition-colors text-start" />
        </div>

        <!-- تاريخ الفحص / صدور التقرير -->
        <div class="space-y-1">
            <label for="lab-date-input" class="text-[10px] font-bold text-clinic-muted block">{{ __('mobile.profile.components.lab_date_required') }}</label>
            <input type="date" 
                   id="lab-date-input" 
                   value="{{ date('Y-m-d') }}"
                   max="{{ date('Y-m-d') }}"
                   class="w-full text-xs font-medium p-2.5 rounded-xl border border-clinic-border bg-clinic-bg text-clinic-text focus:outline-none focus:border-clinic-primary transition-colors text-start" />
        </div>

        <!-- ملاحظات للطبيب -->
        <div class="space-y-1">
            <label for="lab-notes-input" class="text-[10px] font-bold text-clinic-muted block">{{ __('mobile.profile.components.lab_notes_optional') }}</label>
            <textarea id="lab-notes-input" 
                      rows="2" 
                      placeholder="{{ __('mobile.profile.components.lab_notes_placeholder') }}"
                      class="w-full text-xs font-medium p-2.5 rounded-xl border border-clinic-border bg-clinic-bg text-clinic-text focus:outline-none focus:border-clinic-primary transition-colors text-start"></textarea>
        </div>

        <!-- زر الإرسال -->
        <div class="pt-2 border-t border-clinic-border/60">
            <button type="button" 
                    id="lab-upload-submit-btn"
                    data-on-click="window.submitLabReport && window.submitLabReport()"
                    class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                <span>{{ __('mobile.profile.lab_confirm_save_btn') }}</span>
            </button>
        </div>
    </div>
</div>
