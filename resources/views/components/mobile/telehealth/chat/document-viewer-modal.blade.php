{{--
    ==============================================================================
    📄 Medical Document Viewer & Downloader Modal (Messenger Style)
    ==============================================================================
--}}
<div id="document-viewer-modal-wrapper"
     class="hidden fixed inset-0 z-[100] flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

    <!-- خلفية معتمة -->
    <div id="document-viewer-backdrop"
         class="absolute inset-0 bg-slate-950/80 backdrop-blur-xs opacity-0 transition-opacity duration-300 cursor-pointer"
         data-on-click="window.closeDocumentViewer && window.closeDocumentViewer()">
    </div>

    <!-- نافذة العرض السفلية -->
    <div id="document-viewer-sheet"
         class="relative w-full max-h-[92%] bg-clinic-card rounded-t-[32px] border-t border-clinic-border p-4 pb-6 z-10 transform translate-y-full transition-transform duration-300 select-none shadow-[0_-20px_50px_rgba(0,0,0,0.5)] flex flex-col space-y-3.5">
        <!-- مقبض السحب -->
        <div class="w-12 h-1.5 rounded-full bg-clinic-border/80 hover:bg-clinic-primary mx-auto cursor-pointer transition-colors"
             data-on-click="window.closeDocumentViewer && window.closeDocumentViewer()"></div>

        <!-- رأس الشيت -->
        <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                    <span id="doc-modal-icon" class="material-symbols-outlined text-[18px]">picture_as_pdf</span>
                </div>
                <div class="min-w-0">
                    <h4 id="doc-modal-title" class="text-xs font-black text-clinic-text truncate max-w-[210px]">{{ __('mobile.telehealth.chat.medical_doc') }}</h4>
                    <span id="doc-modal-size" class="text-[9.5px] text-clinic-muted font-mono block"></span>
                </div>
            </div>
            <button type="button"
                    data-on-click="window.closeDocumentViewer && window.closeDocumentViewer()"
                    class="w-7 h-7 rounded-lg bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer transition-colors">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>

        <!-- حاوية المعاينة المباشرة للمستند -->
        <div id="doc-preview-container" class="relative w-full h-80 rounded-2xl bg-clinic-bg-subtle border border-clinic-border overflow-hidden flex items-center justify-center">
            <iframe id="doc-preview-frame" class="w-full h-full border-0 hidden"></iframe>
            <div id="doc-preview-placeholder" class="flex flex-col items-center justify-center text-center p-6 space-y-2">
                <div class="w-14 h-14 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/25 shadow-xs">
                    <span class="material-symbols-outlined text-3xl">description</span>
                </div>
                <h5 id="doc-preview-name" class="text-xs font-bold text-clinic-text max-w-xs truncate">{{ __('mobile.telehealth.chat.attached_file') }}</h5>
                <p class="text-[11px] text-clinic-muted max-w-xs leading-relaxed">{{ __('mobile.telehealth.chat.doc_viewer_note') }}</p>
            </div>
        </div>

        <!-- أزرار الإجراءات -->
        <div class="space-y-2 pt-1">
            <button type="button"
                    id="btn-doc-download-action"
                    data-on-click="window.downloadCurrentDoc && window.downloadCurrentDoc()"
                    class="w-full py-3 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black flex items-center justify-center gap-2 shadow-xs shadow-clinic-primary/25 transition-all active:scale-95 cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">download</span>
                <span id="btn-doc-download-text">{{ __('mobile.telehealth.chat.doc_download_save') }}</span>
            </button>

            <button type="button"
                    data-on-click="window.closeDocumentViewer && window.closeDocumentViewer()"
                    class="w-full py-2.5 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-border text-clinic-muted hover:text-clinic-text text-xs font-bold transition-colors cursor-pointer">
                {{ __('mobile.common.close') }}
            </button>
        </div>
    </div>
</div>
