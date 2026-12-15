{{--
    ==============================================================================
    📎 Attachment Picker Bottom Sheet Modal Component (Multiple Images & Multiline)
    ==============================================================================
--}}
<div id="attachment-modal-wrapper"
     class="hidden absolute inset-0 z-[95] flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

    <!-- خلفية معتمة -->
    <div id="attachment-sheet-backdrop"
         class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs opacity-0 transition-opacity duration-300 cursor-pointer"
         data-on-click="window.closeAttachmentSheet && window.closeAttachmentSheet()">
    </div>

    <!-- نافذة البوتوم شيت -->
    <div id="attachment-sheet"
         class="relative w-full max-h-[88%] bg-clinic-card rounded-t-[32px] border-t border-clinic-border p-5 pb-7 z-10 transform translate-y-full transition-transform duration-300 select-none shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col space-y-3.5">
        <!-- مقبض السحب -->
        <div class="w-12 h-1.5 rounded-full bg-clinic-border/80 hover:bg-clinic-primary mx-auto cursor-pointer transition-colors"
             data-on-click="window.closeAttachmentSheet && window.closeAttachmentSheet()"></div>

        <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[18px]">attach_file</span>
                </div>
                <h4 class="text-xs font-black text-clinic-text">{{ __('mobile.telehealth.chat.attach_modal_title') }}</h4>
            </div>
            <button type="button"
                    data-on-click="window.closeAttachmentSheet && window.closeAttachmentSheet()"
                    class="w-7 h-7 rounded-lg bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer transition-colors">
                <span class="material-symbols-outlined text-[16px]">close</span>
            </button>
        </div>

        <input id="chat-attachment-input" data-testid="chat-attachment-input" type="file" accept="image/jpeg,image/png,image/webp,application/pdf,.doc,.docx,.xls,.xlsx" multiple class="hidden" />
        <input id="chat-attachment-image-input" data-testid="chat-attachment-image-input" type="file" accept="image/*" multiple class="hidden" />
        <input id="chat-attachment-doc-input" data-testid="chat-attachment-doc-input" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,application/pdf" multiple class="hidden" />

        <div id="attachment-type-selector" class="grid grid-cols-2 gap-3">
            <button type="button" data-chat-file="image" class="flex flex-col items-center gap-2 p-4 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-text cursor-pointer transition-all active:scale-95 text-center">
                <span class="material-symbols-outlined text-2xl text-clinic-primary">add_photo_alternate</span>
                <span class="text-[11px] font-bold">{{ __('mobile.telehealth.chat.attach_photos_option') }}</span>
            </button>
            <button type="button" data-chat-file="document" class="flex flex-col items-center gap-2 p-4 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-text cursor-pointer transition-all active:scale-95 text-center">
                <span class="material-symbols-outlined text-2xl text-clinic-primary">description</span>
                <span class="text-[11px] font-bold">{{ __('mobile.telehealth.chat.attach_docs_option') }}</span>
            </button>
        </div>

        <!-- حاوية معاينة المرفقات المختارة قبل الإرسال -->
        <div id="attachment-preview-container" class="hidden flex flex-col space-y-3 bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border">
            <!-- شريط الصور المصغرة متعددة التحديد -->
            <div id="attachment-thumbnails-strip" class="hidden flex items-center gap-2 overflow-x-auto hide-scrollbar py-1"></div>

            <!-- معاينة الصورة الفردية إذا كانت صورة واحدة فقط -->
            <div id="attachment-img-preview-box" class="hidden relative rounded-xl overflow-hidden max-h-40 bg-black/5 flex items-center justify-center">
                <img id="attachment-img-preview" src="" alt="{{ __('mobile.telehealth.chat.img_preview_alt') }}" class="max-h-40 max-w-full object-contain rounded-xl" />
            </div>

            <!-- ملخص الملفات المختارة ومعلومات الحجم -->
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <span id="attachment-file-icon" class="material-symbols-outlined text-xl text-clinic-primary shrink-0">photo_library</span>
                    <div class="min-w-0">
                        <p id="chat-attachment-name" class="text-xs font-bold text-clinic-text truncate"></p>
                        <p id="chat-attachment-size" class="text-[10px] text-clinic-muted font-mono"></p>
                    </div>
                </div>
                <button type="button" id="btn-remove-attachment" class="w-7 h-7 rounded-lg bg-rose-500/10 text-rose-600 hover:bg-rose-500/20 flex items-center justify-center shrink-0 cursor-pointer transition-colors" title="{{ __('mobile.telehealth.chat.clear_selection_title') }}">
                    <span class="material-symbols-outlined text-[16px]">delete</span>
                </button>
            </div>

            <!-- حقل تعليق توضيحي متعدد الأسطر مع المرفقات -->
            <textarea id="chat-attachment-caption"
                      rows="2"
                      placeholder="{{ __('mobile.telehealth.chat.attach_note_placeholder') }}"
                      class="w-full bg-clinic-card border border-clinic-border rounded-xl px-3 py-2 text-xs font-medium text-clinic-text placeholder:text-clinic-muted focus:outline-none focus:border-clinic-primary text-start resize-none max-h-24 overflow-y-auto leading-relaxed"></textarea>
        </div>

        <button id="chat-attachment-send" data-testid="chat-attachment-send" type="button" class="w-full py-3 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black disabled:opacity-50 flex items-center justify-center gap-2 transition-all active:scale-95 cursor-pointer shadow-xs shadow-clinic-primary/20" disabled>
            <span class="material-symbols-outlined text-[18px]">send</span>
            <span id="chat-attachment-send-text">{{ __('mobile.telehealth.chat.send_file_secure') }}</span>
        </button>

        <!-- تنبيه التشفير والأمان -->
        <div class="flex items-center gap-2 p-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 dark:text-emerald-400 text-[10px] font-medium">
            <span class="material-symbols-outlined text-[16px] shrink-0">verified_user</span>
            <span>{{ __('mobile.telehealth.chat.attach_privacy_note') }}</span>
        </div>
    </div>
</div>
