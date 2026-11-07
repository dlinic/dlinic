{{--
    ==============================================================================
    ✍️ Live Chat Interactive Input Bar Component
    ==============================================================================
--}}
{{--
    ==============================================================================
    ✍️ Live Chat Interactive Input Bar Component (Normal & Voice Recording Modes)
    ==============================================================================
--}}
<div class="p-3 bg-clinic-card border-t border-clinic-border flex items-center gap-2 flex-shrink-0 z-40 select-none shadow-xs">
    <!-- 🔹 1. الوضع الافتراضي لكتابة الرسالة والمرفقات -->
    <div id="chat-normal-input-bar" class="flex-1 flex items-center gap-2 min-w-0">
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
        <div class="flex-1 relative min-w-0">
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

    <!-- 🔹 2. وضع تسجيل الرسالة الصوتية المباشر (مخفي افتراضياً) -->
    <div id="chat-recording-bar" class="hidden flex-1 flex items-center justify-between gap-2 bg-rose-500/10 border border-rose-500/30 rounded-xl px-3 py-1.5 animate-fadeIn">
        <div class="flex items-center gap-2">
            <span class="relative flex h-2.5 w-2.5">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-rose-600"></span>
            </span>
            <span class="text-xs font-black text-rose-600 dark:text-rose-400 font-mono" id="chat-recording-timer">00:00</span>
            <span class="text-[11px] text-rose-700/80 dark:text-rose-300 font-medium">تسجيل صوتي...</span>
        </div>
        <div class="flex items-center gap-1.5">
            <!-- إلغاء التسجيل -->
            <button type="button"
                    id="btn-cancel-recording"
                    title="إلغاء التسجيل"
                    class="px-2.5 py-1 rounded-lg bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 hover:bg-rose-200 text-[11px] font-bold flex items-center gap-1 transition-all active:scale-95 cursor-pointer">
                <span class="material-symbols-outlined text-[15px]">delete</span>
                <span>إلغاء</span>
            </button>
            <!-- إيقاف وإرسال التسجيل -->
            <button type="button"
                    id="btn-send-recording"
                    title="إرسال التسجيل الصوتي"
                    class="px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-black flex items-center gap-1 shadow-xs transition-all active:scale-95 cursor-pointer">
                <span class="material-symbols-outlined text-[15px]">send</span>
                <span>إرسال</span>
            </button>
        </div>
    </div>
</div>
