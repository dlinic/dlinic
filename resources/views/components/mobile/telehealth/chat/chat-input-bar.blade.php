{{--
    ==============================================================================
    ✍️ Messenger-Style Interactive Chat Input Bar Component
    ==============================================================================
--}}
<div class="bg-clinic-card border-t border-clinic-border flex flex-col flex-shrink-0 z-40 select-none shadow-xs relative">
    <!-- 📎 قائمة المرفقات المنبثقة بنمط ماسنجر / واتساب (تفتح من زر واحد) -->
    <div id="chat-attachment-menu" class="hidden absolute bottom-14 start-3 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl p-1.5 z-50 flex flex-col gap-1 min-w-[215px] animate-fadeIn">
        <!-- 1. معرض الصور -->
        <button type="button"
                id="btn-menu-gallery"
                class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-clinic-text hover:bg-clinic-primary/10 hover:text-[#0084FF] transition-all cursor-pointer active:scale-95 text-right w-full">
            <span class="w-8 h-8 rounded-lg bg-blue-500/10 text-[#0084FF] flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[19px]">photo_library</span>
            </span>
            <div class="flex flex-col text-right min-w-0">
                <span class="leading-tight">معرض الصور</span>
                <span class="text-[9px] text-clinic-muted font-normal mt-0.5">صور طبية (متعدد)</span>
            </div>
        </button>

        <!-- 2. مقطع فيديو طبي -->
        <button type="button"
                id="btn-menu-video"
                class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-clinic-text hover:bg-clinic-primary/10 hover:text-[#0084FF] transition-all cursor-pointer active:scale-95 text-right w-full">
            <span class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-600 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[19px]">videocam</span>
            </span>
            <div class="flex flex-col text-right min-w-0">
                <span class="leading-tight">مقطع فيديو طبي</span>
                <span class="text-[9px] text-clinic-muted font-normal mt-0.5">فيديوهات توضيحية</span>
            </div>
        </button>

        <!-- 3. المستندات والملفات الطبية -->
        <button type="button"
                id="btn-menu-documents"
                class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-clinic-text hover:bg-clinic-primary/10 hover:text-[#0084FF] transition-all cursor-pointer active:scale-95 text-right w-full">
            <span class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-600 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[19px]">description</span>
            </span>
            <div class="flex flex-col text-right min-w-0">
                <span class="leading-tight">مستند أو تقرير طبي</span>
                <span class="text-[9px] text-clinic-muted font-normal mt-0.5">ملفات PDF وتقارير (متعدد)</span>
            </div>
        </button>

        <!-- 4. التقاط بالكاميرا -->
        <button type="button"
                id="btn-menu-camera"
                class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-clinic-text hover:bg-clinic-primary/10 hover:text-[#0084FF] transition-all cursor-pointer active:scale-95 text-right w-full">
            <span class="w-8 h-8 rounded-lg bg-purple-500/10 text-purple-600 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[19px]">photo_camera</span>
            </span>
            <div class="flex flex-col text-right min-w-0">
                <span class="leading-tight">التقاط بالكاميرا</span>
                <span class="text-[9px] text-clinic-muted font-normal mt-0.5">تصوير مباشر</span>
            </div>
        </button>
    </div>

    <!-- 🌟 لوحة الرموز التعبيرية والملصقات الموسعة بنمط ماسنجر -->
    <div id="chat-sticker-panel" class="hidden px-3 pt-2 pb-2.5 bg-clinic-card border-b border-clinic-border/80 animate-fadeIn" aria-label="لوحة الرموز التعبيرية والملصقات">
        <!-- تبويبات فئات الرموز بنمط ماسنجر (النقر على أي رمز يرسله فوراً كملصق) -->
        <div class="flex items-center justify-between border-b border-clinic-border/60 pb-1.5 mb-2 px-0.5">
            <div id="sticker-category-tabs" class="flex items-center gap-1 overflow-x-auto hide-scrollbar w-full">
                <button type="button" data-cat="all" class="sticker-cat-tab active px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#0084FF] text-white transition-all cursor-pointer">الكل</button>
                <button type="button" data-cat="faces" class="sticker-cat-tab px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text transition-all cursor-pointer">😊 الوجوه</button>
                <button type="button" data-cat="medical" class="sticker-cat-tab px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text transition-all cursor-pointer">🩺 طبية</button>
                <button type="button" data-cat="gestures" class="sticker-cat-tab px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text transition-all cursor-pointer">👍 إيماءات</button>
                <button type="button" data-cat="hearts" class="sticker-cat-tab px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text transition-all cursor-pointer">❤️ قلوب</button>
            </div>
        </div>

        <!-- شبكة الرموز التعبيرية الغنية بنمط ماسنجر -->
        <div id="chat-stickers-grid" class="grid grid-cols-7 gap-1.5 max-h-52 overflow-y-auto hide-scrollbar p-0.5">
            @php
                $stickerCategories = [
                    'faces' => ['😊', '😍', '🥰', '😘', '😂', '🤣', '😇', '🤩', '😋', '😜', '🤪', '🤗', '🤔', '🤫', '😴', '😎', '🥳', '🥺', '😢', '😭', '😱', '🤯', '😷', '🤒', '🤕', '🤢', '🤧', '🥵', '🥶', '🤐', '🙄', '😌', '🤤', '😵‍💫', '🫡', '🥹'],
                    'medical' => ['🩺', '💊', '💉', '🩹', '🩸', '🌡️', '🧬', '🔬', '🩻', '🏥', '🚑', '🧑‍⚕️', '👨‍⚕️', '👩‍⚕️', '🦷', '🫀', '🫁', '🧠', '👶', '🧑‍🍼', '♿', '🍏', '🥗', '🥛', '💧', '🛌', '🧼', '🧴'],
                    'gestures' => ['👍', '👎', '👏', '🙌', '🙏', '🤝', '✌️', '🤞', '👊', '✊', '🫶', '🤙', '👋', '✋', '👌', '🤌', '💪', '✍️', '🤳'],
                    'hearts' => ['❤️', '💖', '💗', '💓', '💞', '💘', '💌', '💔', '❤️‍🔥', '❣️', '🌷', '🌸', '🌹', '🌺', '🌻', '💐', '✨', '⭐', '💫', '🔥', '💯']
                ];
            @endphp
            @foreach ($stickerCategories as $catName => $stickers)
                @foreach ($stickers as $sticker)
                    <button type="button"
                            class="chat-sticker-option h-9 w-full rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/15 flex items-center justify-center text-xl transition-transform active:scale-85 cursor-pointer"
                            data-category="{{ $catName }}"
                            data-sticker="{{ $sticker }}"
                            aria-label="رمز {{ $sticker }}">
                        {{ $sticker }}
                    </button>
                @endforeach
            @endforeach
        </div>
    </div>

    <!-- 🔹 2. شريط الأدوات الرئيسي بنمط ماسنجر -->
    <div class="p-2.5 flex items-end gap-1.5 min-w-0">
        <!-- أزرار الإجراءات السريعة (زر مرفقات واحد يفتح القائمة المنسدلة + زر الملصقات) -->
        <div id="chat-normal-input-bar" class="flex-1 flex items-end gap-1.5 min-w-0">
            <!-- حقول الإدخال المخفية للمرفقات -->
            <input id="direct-image-input" type="file" accept="image/*" multiple class="hidden" />
            <input id="direct-video-input" type="file" accept="video/*" multiple class="hidden" />
            <input id="direct-doc-input" type="file" accept="application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/plain,.pdf,.doc,.docx,.xls,.xlsx,.txt" multiple class="hidden" />
            <input id="direct-camera-input" type="file" accept="image/*" capture="environment" class="hidden" />

            <!-- زر واحد للمرفقات يفتح القائمة المنسدلة الأنيقة -->
            <button type="button"
                    id="btn-open-files"
                    data-testid="chat-attach-btn"
                    title="إرفاق صور، مستندات، أو تصوير بالكاميرا"
                    aria-label="خيارات المرفقات"
                    aria-expanded="false"
                    class="w-9 h-9 rounded-full bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-muted hover:text-[#0084FF] flex items-center justify-center transition-all active:scale-95 cursor-pointer shrink-0 mb-0.5">
                <span class="material-symbols-outlined text-[20px]">attach_file</span>
            </button>

            <!-- زر لوحة الرموز التعبيرية والملصقات الموسعة بنمط ماسنجر -->
            <button type="button"
                    id="btn-open-stickers"
                    title="الرموز التعبيرية والملصقات"
                    aria-label="فتح الرموز التعبيرية والملصقات"
                    aria-expanded="false"
                    class="w-9 h-9 rounded-full bg-clinic-bg-subtle hover:bg-clinic-primary/10 border border-clinic-border text-clinic-muted hover:text-[#0084FF] flex items-center justify-center transition-all active:scale-95 cursor-pointer shrink-0 mb-0.5">
                <span class="material-symbols-outlined text-[20px]">mood</span>
            </button>

            <!-- حقل كتابة الرسالة (متعدد الأسطر ويتوسع بنمط ماسنجر) -->
            <div class="flex-1 relative min-w-0">
                <textarea id="chat-input"
                          data-testid="chat-input"
                          rows="1"
                          placeholder="اكتب استفسارك الطبي هنا..."
                          class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl px-3.5 py-2 text-xs font-medium text-clinic-text placeholder:text-clinic-muted focus:outline-none focus:border-[#0084FF] transition-colors text-right resize-none max-h-24 overflow-y-auto hide-scrollbar leading-relaxed"
                          autocomplete="off" autocorrect="off" spellcheck="false" enterkeyhint="send"></textarea>
            </div>

            <!-- زر التبديل بين تسجيل الصوت وإرسال الرسالة -->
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
