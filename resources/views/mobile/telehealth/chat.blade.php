<x-mobile.layout :activeTab="'chat'">
    <x-slot:title>المحادثة الطبية الفورية - {{ $data['doctor_name'] ?? 'طبيب العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" id="chat-screen-root">
        <!-- 🔹 1. الهيدر الموحد للمحادثة -->
        <x-mobile.telehealth.chat.chat-header
            :avatar="$data['avatar'] ?? asset('images/default-doctor.svg')"
            :doctorName="$data['doctor_name'] ?? 'طبيب العيادة'"
            :statusText="$data['status_text'] ?? 'متصل الآن • متوسط الرد 5 دقائق'"
            :audioCallUrl="route('mobile.telehealth.audio-call')"
            :videoCallUrl="route('mobile.telehealth.video-call')"
            :backUrl="route('mobile.home')"
        />

        <!-- 🔹 2. شريط سياق الموعد الطبي -->
        @if(!empty($data['context_notice']))
            <x-mobile.telehealth.chat.context-bar
                :notice="$data['context_notice']"
                :detailsUrl="route('mobile.booking.appointment-details')"
            />
        @endif

        <!-- 🔹 شريط الوصول السريع لأقسام الاستشارة والاتصال -->
        <div class="px-3 py-1.5 bg-clinic-card/95 border-b border-clinic-border/60 flex items-center justify-between gap-1 text-[11px] font-bold overflow-x-auto hide-scrollbar z-20">
            <a href="{{ route('mobile.telehealth.qa') }}" class="flex items-center gap-1 px-2.5 py-1 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text hover:text-clinic-primary border border-clinic-border shrink-0 transition-colors">
                <span class="material-symbols-outlined text-[15px] text-clinic-primary">quiz</span>
                <span>بنك الأسئلة (FAQ)</span>
            </a>
            <a href="{{ route('mobile.telehealth.pre-call-check') }}" class="flex items-center gap-1 px-2.5 py-1 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text hover:text-clinic-primary border border-clinic-border shrink-0 transition-colors">
                <span class="material-symbols-outlined text-[15px] text-clinic-primary">settings_voice</span>
                <span>فحص الكاميرا والمايك</span>
            </a>
            <a href="{{ route('mobile.telehealth.audio-call') }}" class="flex items-center gap-1 px-2.5 py-1 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text hover:text-clinic-primary border border-clinic-border shrink-0 transition-colors">
                <span class="material-symbols-outlined text-[15px] text-emerald-500">call</span>
                <span>مكالمة صوتية</span>
            </a>
            <a href="{{ route('mobile.telehealth.video-call') }}" class="flex items-center gap-1 px-2.5 py-1 rounded-xl bg-clinic-primary-soft hover:bg-clinic-primary hover:text-white text-clinic-primary border border-clinic-primary/20 shrink-0 transition-all">
                <span class="material-symbols-outlined text-[15px]">videocam</span>
                <span>استشارة فيديو</span>
            </a>
        </div>

        <!-- 🔹 3. منطقة عرض الرسائل والفقاعات -->
        <div id="chat-scroll-container" class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-6 text-right">
            <!-- شارة تاريخ وتشفير المحادثة -->
            <div class="text-center my-2">
                <span class="text-[9px] font-bold text-clinic-muted bg-clinic-bg-subtle px-3 py-1 rounded-full border border-clinic-border inline-flex items-center gap-1.5 shadow-2xs">
                    <span class="material-symbols-outlined text-[12px] text-emerald-500">lock</span>
                    <span>اليوم • محادثة مشفرة طبياً</span>
                </span>
            </div>

            <!-- قائمة الرسائل المبدئية -->
            @foreach ($data['messages'] as $msg)
                <x-mobile.telehealth.chat.message-bubble :msg="$msg" />
            @endforeach

            <!-- حاوية الرسائل الجديدة المتفاعلة -->
            <div id="chat-messages-stream" class="space-y-3.5"></div>
        </div>

        <!-- 🔹 4. شريط إدخال الرسائل والمرفقات -->
        <x-mobile.telehealth.chat.chat-input-bar />

        <!-- 🔹 5. نافذة إرفاق التحاليل والمستندات السفلية داخل فريم الهاتف -->
        <x-mobile.telehealth.chat.attachment-modal />
    </div>

    <!-- 🔹 6. سكريبت التفاعل اللحظي للمحادثة -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const scrollContainer = document.getElementById('chat-scroll-container');
            const messagesStream = document.getElementById('chat-messages-stream');
            const chatInput = document.getElementById('chat-input');
            const btnSend = document.getElementById('btn-send-message');
            const btnAttach = document.getElementById('btn-open-attachments');
            const btnVoice = document.getElementById('btn-chat-voice');
            const modalWrapper = document.getElementById('attachment-modal-wrapper');
            const sheetBackdrop = document.getElementById('attachment-sheet-backdrop');
            const attachmentSheet = document.getElementById('attachment-sheet');

            function scrollToBottom() {
                if (scrollContainer) {
                    scrollContainer.scrollTo({
                        top: scrollContainer.scrollHeight,
                        behavior: 'smooth'
                    });
                }
            }

            // تمرير تلقائي أولي لأسفل المحادثة
            setTimeout(scrollToBottom, 150);

            // نافذة الإرفاق السفلية
            window.openAttachmentSheet = function () {
                if (!attachmentSheet || !sheetBackdrop || !modalWrapper) return;
                modalWrapper.classList.remove('hidden');
                setTimeout(() => {
                    sheetBackdrop.classList.remove('opacity-0');
                    attachmentSheet.classList.remove('translate-y-full');
                }, 10);
            };

            window.closeAttachmentSheet = function () {
                if (!attachmentSheet || !sheetBackdrop || !modalWrapper) return;
                sheetBackdrop.classList.add('opacity-0');
                attachmentSheet.classList.add('translate-y-full');
                setTimeout(() => {
                    modalWrapper.classList.add('hidden');
                }, 300);
            };

            if (btnAttach) {
                btnAttach.addEventListener('click', window.openAttachmentSheet);
            }

            function formatArabicTime() {
                const now = new Date();
                let hours = now.getHours();
                const minutes = now.getMinutes().toString().padStart(2, '0');
                const ampm = hours >= 12 ? 'م' : 'ص';
                hours = hours % 12;
                hours = hours ? hours.toString().padStart(2, '0') : '12';
                return `${hours}:${minutes} ${ampm}`;
            }

            // إرسال رسالة نصية جديدة
            function sendTextMessage() {
                if (!chatInput) return;
                const text = chatInput.value.trim();
                if (!text) return;

                const timeStr = formatArabicTime();

                const messageHtml = `
                    <div class="flex items-end justify-start gap-2 max-w-[85%] mr-auto select-none animate-fadeIn">
                        <div class="bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white p-3 rounded-2xl rounded-bl-xs shadow-xs shadow-clinic-primary/20 space-y-1">
                            <p class="text-xs font-medium leading-relaxed text-white">${escapeHtml(text)}</p>
                            <div class="flex items-center justify-between text-[9px] text-white/85 font-mono pt-0.5">
                                <span>${timeStr}</span>
                                <span class="material-symbols-outlined text-[13px] text-white/95" title="تم الإرسال">done_all</span>
                            </div>
                        </div>
                    </div>
                `;

                messagesStream.insertAdjacentHTML('beforeend', messageHtml);
                chatInput.value = '';
                chatInput.focus();
                scrollToBottom();

                // إرسال الرسالة إلى الباك إند
                fetch('{{ route("mobile.telehealth.chat.send") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ message: text })
                }).then(res => res.json()).then(data => {
                    setTimeout(() => {
                        const replyText = data.auto_reply?.text || 'تم استلام استشارتكم الطبية، وسيقوم الطبيب المعالج بمراجعتها والرد فور انتهاء الكشف الحالي.';
                        const replyTime = data.auto_reply?.time || formatArabicTime();
                        const replyHtml = `
                            <div class="flex items-end gap-2 max-w-[85%] select-none animate-fadeIn">
                                <div class="bg-clinic-card text-clinic-text p-3 rounded-2xl rounded-br-xs border border-clinic-border shadow-2xs space-y-1">
                                    <p class="text-xs font-medium leading-relaxed text-clinic-text">${replyText}</p>
                                    <span class="text-[9px] text-clinic-muted font-mono block text-left pt-0.5">${replyTime}</span>
                                </div>
                            </div>
                        `;
                        messagesStream.insertAdjacentHTML('beforeend', replyHtml);
                        scrollToBottom();
                    }, 800);
                }).catch(() => {
                    setTimeout(() => {
                        simulateDoctorReply();
                    }, 800);
                });
            }

            function simulateDoctorReply() {
                const timeStr = formatArabicTime();
                const replies = [
                    'تم استلام استشارتكم الطبية، وسيقوم الطبيب المعالج بمراجعتها والرد فور انتهاء الكشف الحالي.',
                    'شكراً لتواصلك، تم إرفاق ملاحظتك بسجلك الطبي المحدث.',
                    'أهلاً بك، هل تعاني من أي أعراض إضافية ترغب في تسجيلها؟'
                ];
                const replyText = replies[Math.floor(Math.random() * replies.length)];

                const replyHtml = `
                    <div class="flex items-end gap-2 max-w-[85%] select-none animate-fadeIn">
                        <div class="bg-clinic-card text-clinic-text p-3 rounded-2xl rounded-br-xs border border-clinic-border shadow-2xs space-y-1">
                            <p class="text-xs font-medium leading-relaxed text-clinic-text">${replyText}</p>
                            <span class="text-[9px] text-clinic-muted font-mono block text-left pt-0.5">${timeStr}</span>
                        </div>
                    </div>
                `;
                messagesStream.insertAdjacentHTML('beforeend', replyHtml);
                scrollToBottom();
            }

            // إرسال عينة ملف طبي مرفق
            window.sendSampleAttachment = function (filename, filesize) {
                window.closeAttachmentSheet();
                const timeStr = formatArabicTime();

                const attachmentHtml = `
                    <div class="flex items-end justify-start gap-2 max-w-[85%] mr-auto select-none animate-fadeIn">
                        <div class="bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white p-3 rounded-2xl rounded-bl-xs shadow-xs shadow-clinic-primary/20 space-y-1">
                            <div class="bg-white/15 hover:bg-white/20 transition-colors p-2.5 rounded-xl flex items-center justify-between gap-3 border border-white/25">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center text-white shrink-0">
                                        <span class="material-symbols-outlined text-[20px]">description</span>
                                    </div>
                                    <div class="text-right min-w-0">
                                        <span class="text-[11px] font-bold block truncate max-w-[150px]">${filename}</span>
                                        <span dir="ltr" class="text-[9px] font-mono opacity-85 block text-right">${filesize}</span>
                                    </div>
                                </div>
                                <button type="button" 
                                        onclick="window.showToast && window.showToast('جاري فتح التقرير الطبي...', 'info')"
                                        class="w-7 h-7 rounded-lg bg-white/20 hover:bg-white/30 flex items-center justify-center text-white shrink-0 transition-transform active:scale-90 cursor-pointer">
                                    <span class="material-symbols-outlined text-[15px]">visibility</span>
                                </button>
                            </div>
                            <div class="flex items-center justify-between text-[9px] text-white/85 font-mono pt-0.5">
                                <span>${timeStr}</span>
                                <span class="material-symbols-outlined text-[13px] text-white/95" title="تمت القراءة">done_all</span>
                            </div>
                        </div>
                    </div>
                `;

                messagesStream.insertAdjacentHTML('beforeend', attachmentHtml);
                scrollToBottom();
                if (window.showToast) {
                    window.showToast(`تم إرفاق ${filename} بنجاح`, 'success');
                }

                // رد تأكيد استلام المرفق من العيادة
                setTimeout(() => {
                    const replyHtml = `
                        <div class="flex items-end gap-2 max-w-[85%] select-none animate-fadeIn">
                            <div class="bg-clinic-card text-clinic-text p-3 rounded-2xl rounded-br-xs border border-clinic-border shadow-2xs space-y-1">
                                <p class="text-xs font-medium leading-relaxed text-clinic-text">تم استلام ${filename} بنجاح وجاري فحص التقرير قبل موعدك.</p>
                                <span class="text-[9px] text-clinic-muted font-mono block text-left pt-0.5">${formatArabicTime()}</span>
                            </div>
                        </div>
                    `;
                    messagesStream.insertAdjacentHTML('beforeend', replyHtml);
                    scrollToBottom();
                }, 1500);
            };

            // محاكاة تسجيل صوتي
            if (btnVoice) {
                btnVoice.addEventListener('click', function () {
                    if (window.showToast) {
                        window.showToast('جاري بدء التسجيل الصوتي... (اضغط مجدداً للإرسال)', 'info');
                    }
                    setTimeout(() => {
                        const timeStr = formatArabicTime();
                        const voiceHtml = `
                            <div class="flex items-end justify-start gap-2 max-w-[85%] mr-auto select-none animate-fadeIn">
                                <div class="bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white p-3 rounded-2xl rounded-bl-xs shadow-xs shadow-clinic-primary/20 space-y-1">
                                    <div class="bg-white/15 p-2 rounded-xl flex items-center gap-2.5 border border-white/20">
                                        <button type="button" class="w-8 h-8 rounded-full bg-white text-clinic-primary flex items-center justify-center shrink-0 shadow-xs cursor-pointer active:scale-95">
                                            <span class="material-symbols-outlined text-[18px]">play_arrow</span>
                                        </button>
                                        <div class="space-y-0.5 text-right min-w-[120px]">
                                            <div class="h-1.5 w-full bg-white/30 rounded-full overflow-hidden">
                                                <div class="h-full bg-white w-2/3 rounded-full"></div>
                                            </div>
                                            <span class="text-[9px] font-mono opacity-85 block">0:14 دقيقة</span>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between text-[9px] text-white/85 font-mono pt-0.5">
                                        <span>${timeStr}</span>
                                        <span class="material-symbols-outlined text-[13px] text-white/95">done_all</span>
                                    </div>
                                </div>
                            </div>
                        `;
                        messagesStream.insertAdjacentHTML('beforeend', voiceHtml);
                        scrollToBottom();
                        if (window.showToast) {
                            window.showToast('تم إرسال التسجيل الصوتي للطبيب', 'success');
                        }
                    }, 1200);
                });
            }

            if (btnSend) {
                btnSend.addEventListener('click', sendTextMessage);
            }

            if (chatInput) {
                chatInput.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        sendTextMessage();
                    }
                });
            }

            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }
        });
    </script>
</x-mobile.layout>
