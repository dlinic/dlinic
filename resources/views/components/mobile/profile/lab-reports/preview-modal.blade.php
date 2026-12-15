<!-- 🌟 مودال أسفل الشاشة (Bottom Sheet) لمعاينة التقرير الطبي والأشعة -->
<div id="lab-preview-modal" 
     class="hidden absolute inset-0 z-[95] flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300" 
     role="dialog" 
     aria-modal="true" 
     dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    
    <!-- خلفية معتمة -->
    <div id="lab-preview-backdrop" 
         class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs transition-opacity duration-300 cursor-pointer" 
         data-on-click="window.closeLabPreviewModal && window.closeLabPreviewModal()"></div>

    <!-- نافذة البوتوم شيت المنبثقة من الأسفل -->
    <div id="lab-preview-sheet" 
         class="relative w-full max-h-[92%] bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col pointer-events-auto z-10 space-y-3.5 overflow-y-auto hide-scrollbar text-start">
        
        <!-- مقبض السحب بالأعلى (Pull Bar Handle) -->
        <div class="w-12 h-1.5 bg-clinic-border/80 hover:bg-clinic-primary rounded-full mx-auto cursor-pointer transition-colors" 
             data-on-click="window.closeLabPreviewModal && window.closeLabPreviewModal()"></div>

        <!-- رأس المودال -->
        <div class="flex items-center justify-between pb-3 border-b border-clinic-border/60">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/25">
                    <span class="material-symbols-outlined text-[20px]">medical_information</span>
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs font-black text-clinic-text truncate" id="lab-modal-title">{{ __('mobile.profile.components.lab_preview_title') }}</h3>
                    <p class="text-[10px] text-clinic-muted font-medium truncate" id="lab-modal-subtitle">{{ __('mobile.profile.components.lab_preview_subtitle') }}</p>
                </div>
            </div>
            <button type="button" 
                    data-on-click="window.closeLabPreviewModal && window.closeLabPreviewModal()"
                    class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center border border-clinic-border transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <!-- منطقة عرض صورة الفحص أو التقرير بالحجم الكامل -->
        <div class="relative rounded-2xl overflow-hidden border border-clinic-border bg-slate-950 flex items-center justify-center min-h-60 max-h-[46vh]">
            <img id="lab-modal-image" 
                 src="" 
                 alt="{{ __('mobile.profile.components.lab_preview_img_alt') }}" 
                 class="w-full h-auto max-h-[46vh] object-contain transition-all" />

            <!-- علامة التوثيق الرقمي -->
            <div class="absolute bottom-2.5 end-2.5 px-2.5 py-1 rounded-xl bg-slate-950/80 backdrop-blur-md border border-slate-800 text-[10px] text-slate-300 flex items-center gap-1.5 shadow-sm">
                <span class="material-symbols-outlined text-emerald-400 text-[14px]">verified</span>
                <span id="lab-modal-id" class="font-mono text-clinic-primary font-bold">LAB-DOC</span>
            </div>
        </div>

        <!-- بيانات المصدر والتاريخ والحالة -->
        <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/60 flex items-center justify-between text-[11px]">
            <div>
                <p class="font-bold text-clinic-text text-[11px]" id="lab-modal-source">{{ __('mobile.profile.lab_source_default') }}</p>
                <p class="text-[10px] text-clinic-muted font-medium" id="lab-modal-date">{{ __('mobile.profile.components.lab_exam_date_label') }}</p>
            </div>
            <span id="lab-modal-status-badge" class="px-2.5 py-1 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-[10px] font-black shrink-0">
                {{ __('mobile.profile.components.lab_certified_badge') }}
            </span>
        </div>

        <!-- أزرار الإجراء السفلية (متطابقة الأبعاد والعرض والارتفاع) -->
        <div class="grid grid-cols-2 gap-2.5 pt-1">
            <button type="button" 
                    id="lab-modal-download-btn"
                    data-on-click="window.downloadCurrentLabReport && window.downloadCurrentLabReport()"
                    class="h-11 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black rounded-2xl shadow-xs transition-all flex items-center justify-center gap-1.5 border border-clinic-primary cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">download</span>
                <span>{{ __('mobile.profile.components.lab_download_report') }}</span>
            </button>
            <button type="button" 
                    data-on-click="window.closeLabPreviewModal && window.closeLabPreviewModal()"
                    class="h-11 bg-clinic-bg-subtle hover:bg-clinic-border text-clinic-text border border-clinic-border text-xs font-bold rounded-2xl transition-colors flex items-center justify-center cursor-pointer">
                <span>{{ __('mobile.common.close') }}</span>
            </button>
        </div>

    </div>
</div>
