{{--
    ==============================================================================
    ✍️ Messenger-Style Interactive Chat Input Bar Component
    ==============================================================================
--}}
<div class="bg-clinic-card border-t border-clinic-border flex flex-col flex-shrink-0 z-40 select-none shadow-xs">
    <!-- 🔹 1. صينية المعاينة المباشرة للصور والمستندات المختارة (فوق حقل الكتابة مثل ماسنجر) -->
    <div id="chat-media-tray" class="hidden px-3.5 pt-2.5 pb-2 bg-clinic-card/95 border-b border-clinic-border/80 animate-fadeIn max-h-64 overflow-hidden">
        <div class="flex items-center justify-between mb-2">
            <span id="chat-media-tray-count" class="text-[11px] font-bold text-clinic-primary flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px]">photo_library</span>
                <span>المرفقات المختارة</span>
            </span>
            <button type="button"
                    id="btn-clear-media-tray"
                    title="مسح جميع المرفقات المختارة"
                    class="text-[11px] font-bold text-rose-500 hover:text-rose-600 flex items-center gap-1 cursor-pointer active:scale-95 transition-transform">
                <span class="material-symbols-outlined text-[14px]">delete</span>
                <span>مسح الكل</span>
            </button>
        </div>
        <!-- شريط المصغرات والبطاقات -->
        <div id="chat-media-tray-items" class="grid grid-cols-2 gap-2 max-h-52 overflow-y-auto overflow-x-hidden hide-scrollbar py-1 px-0.5"></div>
    </div>

    <div id="chat-sticker-panel" class="hidden px-3.5 py-3 bg-clinic-card border-b border-clinic-border/80" aria-label="ملصقات المحادثة">
        <div class="grid grid-cols-6 gap-2">
            @foreach (['😊', '😍', '🥰', '👍', '👏', '🙏', '❤️', '🌷', '🩺', '💊', '🌡️', '🤒'] as $sticker)
                <button type="button" class="chat-sticker-option h-11 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-2xl transition-transform active:scale-90" data-sticker="{{ $sticker }}" aria-label="إرسال ملصق {{ $sticker }}">{{ $sticker }}</button>
            @endforeach
        </div>
    </div>

    <!-- 🔹 2. شريط الأدوات الرئيسي بنمط ماسنجر -->
    <div class="p-2.5 flex items-end gap-1.5 min-w-0">
        <!-- أزرار الإجراءات السريعة (معرض الصور والمستندات) -->
        <div id="chat-normal-input-bar" class="flex-1 flex items-end gap-1.5 min-w-0">
            <!-- إرفاق كل أنواع الملفات من منتقي واحد مع دعم الاختيار المتعدد -->
            <input id="direct-doc-input" type="file" accept="*/*" multiple class="hidden" />
            <button type="button"
                    id="btn-open-files"
                    data-testid="chat-files-btn"
                    title="إرفاق صور أو ملفات أو فيديو أو صوت"
                    aria-label="إرفاق صور أو ملفات أو فيديو أو صوت"
                    class="w-9 h-9 rounded-full bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-muted hover:text-[#0084FF] flex items-center justify-center transition-all active:scale-95 cursor-pointer shrink-0 mb-0.5">
                <span class="material-symbols-outlined text-[20px]">attach_file</span>
            </button>

            <button type="button"
                    id="btn-open-stickers"
                    title="إرسال ملصق"
                    aria-label="فتح الملصقات"
                    aria-expanded="false"
                    class="w-9 h-9 rounded-full bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-muted hover:text-[#0084FF] flex items-center justify-center transition-all active:scale-95 cursor-pointer shrink-0 mb-0.5">
                <span class="material-symbols-outlined text-[20px]">mood</span>
            </button>

            <!-- 3. حقل كتابة الرسالة (متعدد الأسطر ويتوسع بنمط ماسنجر) -->
            <div class="flex-1 relative min-w-0">
                <textarea id="chat-input"
                          data-testid="chat-input"
                          rows="1"
                          placeholder="اكتب استفسارك الطبي هنا..."
                          class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl px-3.5 py-2 text-xs font-medium text-clinic-text placeholder:text-clinic-muted focus:outline-none focus:border-[#0084FF] transition-colors text-right resize-none max-h-24 overflow-y-auto hide-scrollbar leading-relaxed"
                          autocomplete="off" autocorrect="off" spellcheck="false" enterkeyhint="send"></textarea>
            </div>

            <!-- 4. زر واحد يتبدل بين تسجيل الصوت وإرسال النص أو المرفقات -->
            <button type="button"
                    id="btn-send-message"
                    data-testid="chat-send-btn"
                    title="تسجيل رسالة صوتية"
                    aria-label="تسجيل رسالة صوتية"
                    class="w-9 h-9 rounded-full bg-[#0084FF] hover:bg-blue-600 text-white flex items-center justify-center shadow-xs shadow-blue-500/25 transition-all active:scale-95 cursor-pointer shrink-0 mb-0.5">
                <span id="chat-send-icon" class="material-symbols-outlined text-[20px]">mic</span>
            </button>
        </div>

        <!-- 🔹 3. شريط وضع التسجيل الصوتي المباشر بنمط ماسنجر (Sleek Messenger Voice Recording Dock) -->
        <div id="chat-recording-bar" class="hidden flex-1 flex items-center justify-between gap-3 bg-clinic-card/95 border border-clinic-border/90 rounded-2xl px-3 py-1.5 shadow-sm animate-fadeIn">
            <!-- المؤقت ونقطة التسجيل الحمراء -->
            <div class="flex items-center gap-2 shrink-0">
                <span class="relative flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-rose-500"></span>
                </span>
                <span class="text-xs font-black text-clinic-text font-mono" id="chat-recording-timer">00:00</span>
            </div>

            <!-- موجات صوتية حية بنمط ماسنجر -->
            <div class="flex items-center gap-1 h-5 px-1 flex-1 justify-center overflow-hidden">
                <span class="w-1 rounded-full bg-[#0084FF] h-2 animate-[pulse_0.6s_ease-in-out_infinite]"></span>
                <span class="w-1 rounded-full bg-[#0084FF] h-4 animate-[pulse_0.8s_ease-in-out_infinite]"></span>
                <span class="w-1 rounded-full bg-[#0084FF] h-3 animate-[pulse_0.5s_ease-in-out_infinite]"></span>
                <span class="w-1 rounded-full bg-[#0084FF] h-5 animate-[pulse_0.7s_ease-in-out_infinite]"></span>
                <span class="w-1 rounded-full bg-[#0084FF] h-2.5 animate-[pulse_0.9s_ease-in-out_infinite]"></span>
                <span class="w-1 rounded-full bg-[#0084FF] h-4.5 animate-[pulse_0.6s_ease-in-out_infinite]"></span>
                <span class="w-1 rounded-full bg-[#0084FF] h-3 animate-[pulse_0.7s_ease-in-out_infinite]"></span>
                <span class="w-1 rounded-full bg-[#0084FF] h-5 animate-[pulse_0.8s_ease-in-out_infinite]"></span>
                <span class="w-1 rounded-full bg-[#0084FF] h-2 animate-[pulse_0.5s_ease-in-out_infinite]"></span>
            </div>

            <!-- أزرار الإجراءات (إلغاء وإرسال دائري ماسنجر) -->
            <div class="flex items-center gap-2 shrink-0">
                <!-- زر إلغاء التسجيل -->
                <button type="button"
                        id="btn-cancel-recording"
                        title="إلغاء التسجيل"
                        class="w-8 h-8 rounded-full bg-clinic-bg-subtle hover:bg-rose-500/10 text-clinic-muted hover:text-rose-500 border border-clinic-border flex items-center justify-center transition-all active:scale-95 cursor-pointer">
                    <span class="material-symbols-outlined text-[17px]">delete</span>
                </button>
                <!-- زر إرسال التسجيل الصوتي -->
                <button type="button"
                        id="btn-send-recording"
                        title="إرسال التسجيل الصوتي"
                        class="w-9 h-9 rounded-full bg-[#0084FF] hover:bg-blue-600 text-white flex items-center justify-center shadow-xs shadow-blue-500/25 transition-all active:scale-95 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px] -scale-x-100">send</span>
                </button>
            </div>
        </div>
    </div>
</div>
