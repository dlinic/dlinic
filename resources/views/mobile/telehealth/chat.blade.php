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
                    <span class="material-symbols-outlined text-[12px] text-clinic-primary">chat</span>
                    <span>سجل المحادثة مع العيادة</span>
                </span>
            </div>

            <!-- قائمة الرسائل المبدئية -->
            @forelse ($data['messages'] as $msg)
                <x-mobile.telehealth.chat.message-bubble :msg="$msg" />
            @empty
                <p class="text-center text-xs text-clinic-muted py-8">لا توجد رسائل سابقة.</p>
            @endforelse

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
            const attachmentInput = document.getElementById('chat-attachment-input');
            const attachmentName = document.getElementById('chat-attachment-name');
            const attachmentSend = document.getElementById('chat-attachment-send');
            let mediaRecorder = null;
            let recordingChunks = [];
            let recordingStartedAt = 0;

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

            function appendMessage(message, fromClinic = false) {
                if (message.id && document.getElementById(`patient-msg-${message.id}`)) {
                    return;
                }
                const isPatient = !fromClinic && message.sender !== 'clinic' && message.sender !== 'staff' && message.sender !== 'doctor';
                const row = document.createElement('div');
                if (message.id) row.id = `patient-msg-${message.id}`;
                row.className = `flex items-end ${isPatient ? 'justify-start mr-auto' : ''} gap-2 max-w-[88%] animate-fadeIn select-none`;
                
                const bubble = document.createElement('div');
                bubble.className = isPatient
                    ? 'bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white p-3 rounded-2xl rounded-bl-xs shadow-xs space-y-2 min-w-0'
                    : 'bg-clinic-card text-clinic-text p-3 rounded-2xl rounded-br-xs border border-clinic-border shadow-2xs space-y-2 min-w-0';

                if (message.type === 'voice' && message.attachment_url) {
                    const audio = document.createElement('audio');
                    audio.controls = true;
                    audio.preload = 'metadata';
                    audio.className = 'max-w-full h-9';
                    audio.src = message.attachment_url;
                    bubble.appendChild(audio);
                } else if (message.type === 'attachment' && message.attachment_url) {
                    const isImage = message.filename && /\.(jpe?g|png|gif|webp|svg)$/i.test(message.filename);
                    if (isImage) {
                        const imgLink = document.createElement('a');
                        imgLink.href = message.attachment_url;
                        imgLink.target = '_blank';
                        imgLink.rel = 'noopener';
                        const img = document.createElement('img');
                        img.src = message.attachment_url;
                        img.alt = message.filename || 'صورة طبية';
                        img.className = 'max-w-full rounded-xl max-h-48 object-cover border border-white/20';
                        imgLink.appendChild(img);
                        bubble.appendChild(imgLink);
                    } else {
                        const link = document.createElement('a');
                        link.href = message.attachment_url;
                        link.target = '_blank';
                        link.rel = 'noopener';
                        link.className = isPatient ? 'flex items-center gap-2 rounded-xl bg-white/15 p-2 text-xs text-white' : 'flex items-center gap-2 rounded-xl bg-black/5 dark:bg-white/10 p-2 text-xs text-clinic-primary';
                        link.innerHTML = `<span class="material-symbols-outlined text-base">description</span><span class="truncate">${message.filename || 'مرفق طبي'}</span>`;
                        bubble.appendChild(link);
                    }
                }

                if (message.text) {
                    const text = document.createElement('p');
                    text.className = `text-xs font-medium leading-relaxed ${isPatient ? 'text-white' : 'text-clinic-text'}`;
                    text.textContent = message.text;
                    bubble.appendChild(text);
                }

                const time = document.createElement('span');
                time.className = `block text-left text-[9px] ${isPatient ? 'text-white/85' : 'text-clinic-muted'} font-mono`;
                time.textContent = message.time || formatArabicTime();
                bubble.appendChild(time);

                row.appendChild(bubble);
                messagesStream.appendChild(row);
                scrollToBottom();
            }

            async function sendMessage({ text = '', file = null, type = 'text', duration = null } = {}) {
                if (!text.trim() && !file) return;
                const button = file ? attachmentSend : btnSend;
                if (button) button.disabled = true;
                const headers = { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' };
                const body = file ? new FormData() : JSON.stringify({ message: text });
                if (file) {
                    body.append('attachment', file);
                    body.append('type', type);
                    if (text.trim()) body.append('message', text.trim());
                    if (duration) body.append('duration', String(duration));
                } else {
                    headers['Content-Type'] = 'application/json';
                }
                try {
                    const response = await fetch('{{ route("mobile.telehealth.chat.send") }}', {
                        method: 'POST', headers, credentials: 'same-origin', body
                    });
                    const data = await response.json();
                    if (!response.ok || !data.success) throw new Error(data.message || 'تعذر إرسال الرسالة.');
                    appendMessage(data.message || { text });
                    if (!file && chatInput) chatInput.value = '';
                    if (file && attachmentInput) {
                        attachmentInput.value = '';
                        if (attachmentName) attachmentName.textContent = '';
                        if (attachmentSend) attachmentSend.disabled = true;
                        window.closeAttachmentSheet();
                    }
                } catch (error) {
                    if (window.showToast) window.showToast(error.message || 'تعذر إرسال الرسالة.', 'error');
                } finally {
                    if (button) button.disabled = false;
                    if (!file && chatInput) chatInput.focus();
                }
            }

            function sendTextMessage() {
                if (chatInput) sendMessage({ text: chatInput.value.trim() });
            }

            document.querySelectorAll('[data-chat-file]').forEach(button => {
                button.addEventListener('click', () => {
                    if (!attachmentInput) return;
                    attachmentInput.accept = button.dataset.chatFile === 'image'
                        ? 'image/jpeg,image/png,image/webp'
                        : 'application/pdf,.doc,.docx,.xls,.xlsx';
                    attachmentInput.click();
                });
            });
            attachmentInput?.addEventListener('change', () => {
                const file = attachmentInput.files?.[0];
                if (attachmentName) attachmentName.textContent = file ? `${file.name} (${Math.ceil(file.size / 1024)} KB)` : '';
                if (attachmentSend) attachmentSend.disabled = !file;
            });
            attachmentSend?.addEventListener('click', () => {
                const file = attachmentInput?.files?.[0];
                if (file) sendMessage({ file, type: 'attachment' });
            });

            if (btnVoice) {
                btnVoice.addEventListener('click', async () => {
                    if (mediaRecorder?.state === 'recording') {
                        mediaRecorder.stop();
                        btnVoice.classList.remove('bg-rose-600', 'text-white');
                        btnVoice.querySelector('span').textContent = 'mic';
                        return;
                    }
                    if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) {
                        if (window.showToast) window.showToast('تسجيل الصوت غير مدعوم على هذا الجهاز أو المتصفح.', 'error');
                        return;
                    }
                    try {
                        const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                        recordingChunks = [];
                        const preferred = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4'].find(type => MediaRecorder.isTypeSupported(type));
                        mediaRecorder = new MediaRecorder(stream, preferred ? { mimeType: preferred } : undefined);
                        mediaRecorder.ondataavailable = event => { if (event.data.size) recordingChunks.push(event.data); };
                        mediaRecorder.onstop = async () => {
                            const blob = new Blob(recordingChunks, { type: mediaRecorder.mimeType || 'audio/webm' });
                            stream.getTracks().forEach(track => track.stop());
                            const extension = blob.type.includes('mp4') ? 'm4a' : 'webm';
                            const file = new File([blob], `voice-note-${Date.now()}.${extension}`, { type: blob.type });
                            const duration = Math.max(1, Math.round((Date.now() - recordingStartedAt) / 1000));
                            await sendMessage({ file, type: 'voice', duration });
                        };
                        recordingStartedAt = Date.now();
                        mediaRecorder.start();
                        btnVoice.classList.add('bg-rose-600', 'text-white');
                        btnVoice.querySelector('span').textContent = 'stop';
                        if (window.showToast) window.showToast('جارٍ التسجيل. اضغط مرة أخرى للإرسال.', 'info');
                    } catch (error) {
                        if (window.showToast) window.showToast('تعذر فتح الميكروفون. تحقق من إذن التسجيل.', 'error');
                    }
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

            // 🔹 الاستماع اللحظي لرسائل الطبيب والعيادة (Real-time WebSockets)
            const convId = @json($data['conversation_id'] ?? null);

            function initPatientEcho() {
                if (!window.Echo || !convId) {
                    setTimeout(initPatientEcho, 600);
                    return;
                }

                try {
                    window.Echo.private(`chat.${convId}`)
                        .listen('.message.sent', (data) => {
                            if (data && data.message) {
                                const isStaff = data.message.sender_type === 'staff';
                                if (isStaff) {
                                    appendMessage({
                                        id: data.message.id,
                                        sender: 'clinic',
                                        type: data.message.type,
                                        text: data.message.message,
                                        filename: data.message.file_name,
                                        filesize: data.message.file_size,
                                        duration: data.message.duration,
                                        attachment_url: data.message.attachment_url,
                                        time: new Date().toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' })
                                    }, true);
                                }
                            }
                        });
                } catch (e) {
                    console.warn('Patient Echo subscription notice:', e);
                }
            }

            initPatientEcho();
        });
    </script>
</x-mobile.layout>
