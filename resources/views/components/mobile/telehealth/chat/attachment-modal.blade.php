{{--
    ==============================================================================
    📎 Attachment Picker Bottom Sheet Modal Component
    ==============================================================================
--}}
<div id="attachment-modal-wrapper"
     class="hidden absolute inset-0 z-[95] flex items-end justify-center pointer-events-auto select-none overflow-hidden transition-all duration-300"
     role="dialog"
     aria-modal="true"
     dir="rtl">

    <!-- خلفية معتمة -->
    <div id="attachment-sheet-backdrop"
         class="absolute inset-0 bg-slate-950/75 backdrop-blur-xs opacity-0 transition-opacity duration-300 cursor-pointer"
         onclick="window.closeAttachmentSheet && window.closeAttachmentSheet()">
    </div>

    <!-- نافذة البوتوم شيت المحتواة بالكامل داخل إطار الهاتف وتغطي البار السفلي عند الفتح -->
    <div id="attachment-sheet"
         class="relative w-full max-h-[85%] bg-clinic-card rounded-t-[32px] border-t border-clinic-border p-5 pb-7 z-10 transform translate-y-full transition-transform duration-300 select-none shadow-[0_-20px_50px_rgba(0,0,0,0.4)] flex flex-col space-y-4">
        <!-- مقبض السحب -->
        <div class="w-12 h-1.5 rounded-full bg-clinic-border/80 hover:bg-clinic-primary mx-auto cursor-pointer transition-colors"
             onclick="window.closeAttachmentSheet && window.closeAttachmentSheet()"></div>

        <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                    <span class="material-symbols-outlined text-[18px]">attach_file</span>
                </div>
                <h4 class="text-xs font-black text-clinic-text">إرفاق مستند أو تقرير طبي</h4>
            </div>
        <button type="button"
                onclick="window.closeAttachmentSheet && window.closeAttachmentSheet()"
                class="w-7 h-7 rounded-lg bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">close</span>
        </button>
    </div>

    <input id="chat-attachment-input" data-testid="chat-attachment-input" type="file" accept="image/jpeg,image/png,image/webp,application/pdf,.doc,.docx,.xls,.xlsx" class="hidden" />
    <input id="chat-attachment-image-input" data-testid="chat-attachment-image-input" type="file" accept="image/*" class="hidden" />
    <input id="chat-attachment-doc-input" data-testid="chat-attachment-doc-input" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,application/pdf" class="hidden" />

    <div class="grid grid-cols-2 gap-3">
        <button type="button" data-chat-file="image" class="flex flex-col items-center gap-2 p-4 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-text cursor-pointer transition-all active:scale-95 text-center">
            <span class="material-symbols-outlined text-2xl text-clinic-primary">add_photo_alternate</span>
            <span class="text-[11px] font-bold">صورة أو أشعة</span>
        </button>
        <button type="button" data-chat-file="document" class="flex flex-col items-center gap-2 p-4 rounded-2xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-text cursor-pointer transition-all active:scale-95 text-center">
            <span class="material-symbols-outlined text-2xl text-clinic-primary">description</span>
            <span class="text-[11px] font-bold">تحليل أو مستند</span>
        </button>
    </div>
    <p id="chat-attachment-name" class="text-[10px] text-clinic-muted text-center min-h-4"></p>
    <button id="chat-attachment-send" data-testid="chat-attachment-send" type="button" class="w-full py-3 rounded-xl bg-clinic-primary text-white text-xs font-black disabled:opacity-50" disabled>إرسال الملف بأمان</button>

    <!-- تنبيه التشفير والأمان -->
    <div class="flex items-center gap-2 p-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 dark:text-emerald-400 text-[10px] font-medium">
        <span class="material-symbols-outlined text-[16px] shrink-0">verified_user</span>
        <span>تُحفظ الملفات في مساحة خاصة ولا يستطيع فتحها إلا طرفا المحادثة.</span>
    </div>
</div>
</div>
