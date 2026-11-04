{{--
    ==============================================================================
    ✍️ Live Chat Interactive Input Bar Component
    ==============================================================================
--}}
<div class="p-3 bg-clinic-card border-t border-clinic-border flex items-center gap-2 flex-shrink-0 z-40 select-none shadow-xs">
    <!-- زر إرفاق الملفات والأشعة -->
    <button type="button"
            id="btn-open-attachments"
            data-testid="chat-attach-btn"
            title="إرفاق تحليل أو صورة"
            class="w-9 h-9 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-muted hover:text-clinic-primary flex items-center justify-center transition-all active:scale-95 cursor-pointer shrink-0">
        <span class="material-symbols-outlined text-[20px]">attach_file</span>
    </button>

    <!-- زر التسجيل الصوتي -->
    <button type="button"
            id="btn-chat-voice"
            data-testid="chat-voice-btn"
            title="تسجيل رسالة صوتية"
            class="w-9 h-9 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-muted hover:text-clinic-primary flex items-center justify-center transition-all active:scale-95 cursor-pointer shrink-0">
        <span class="material-symbols-outlined text-[20px]">mic</span>
    </button>

    <!-- حقل كتابة الرسالة -->
    <div class="flex-1 relative">
        <input type="text"
               id="chat-input"
               data-testid="chat-input"
               placeholder="اكتب استفسارك الطبي هنا..."
               class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3.5 py-2 text-xs font-medium text-clinic-text placeholder:text-clinic-muted focus:outline-none focus:border-clinic-primary transition-colors text-right"
               autocomplete="off" />
    </div>

    <!-- زر الإرسال -->
    <button type="button"
            id="btn-send-message"
            data-testid="chat-send-btn"
            title="إرسال الرسالة"
            class="w-9 h-9 rounded-xl bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 text-white flex items-center justify-center shadow-xs shadow-clinic-primary/25 transition-all active:scale-95 cursor-pointer shrink-0">
        <span class="material-symbols-outlined text-[18px] -scale-x-100">send</span>
    </button>
</div>
