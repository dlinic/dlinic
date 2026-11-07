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
        <div class="px-3 py-1.5 bg-clinic-card/95 border-b border-clinic-border/60 flex items-center justify-between gap-2 text-[11px] font-bold overflow-x-auto hide-scrollbar z-20">
            <a href="{{ route('mobile.telehealth.qa') }}" class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text hover:text-clinic-primary border border-clinic-border shrink-0 transition-colors">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary">quiz</span>
                <span>بنك الأسئلة (FAQ)</span>
            </a>
            <a href="{{ route('mobile.booking', ['type' => 'online']) }}" class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-clinic-primary-soft hover:bg-clinic-primary hover:text-white text-clinic-primary border border-clinic-primary/25 shrink-0 transition-all">
                <span class="material-symbols-outlined text-[16px]">calendar_month</span>
                <span>حجز استشارة فيديو</span>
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
            const normalInputBar = document.getElementById('chat-normal-input-bar');
            const recordingBar = document.getElementById('chat-recording-bar');
            const recordingTimerEl = document.getElementById('chat-recording-timer');
            const btnCancelRecording = document.getElementById('btn-cancel-recording');
            const btnSendRecording = document.getElementById('btn-send-recording');
            const modalWrapper = document.getElementById('attachment-modal-wrapper');
            const sheetBackdrop = document.getElementById('attachment-sheet-backdrop');
            const attachmentSheet = document.getElementById('attachment-sheet');
            const attachmentInput = document.getElementById('chat-attachment-input');
            const attachmentName = document.getElementById('chat-attachment-name');
            const attachmentSend = document.getElementById('chat-attachment-send');

            const convId = @json($data['conversation_id'] ?? null);
            let lastMessageId = @json(!empty($data['messages']) ? max(array_column($data['messages'], 'id')) : 0);

            let mediaRecorder = null;
            let recordingChunks = [];
            let recordingTimerInterval = null;
            let recordingSeconds = 0;
            let isDiscardingRecording = false;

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

            function formatTimer(sec) {
                const m = Math.floor(sec / 60).toString().padStart(2, '0');
                const s = (sec % 60).toString().padStart(2, '0');
                return `${m}:${s}`;
            }

            function resetRecordingUI() {
                if (recordingTimerInterval) {
                    clearInterval(recordingTimerInterval);
                    recordingTimerInterval = null;
                }
                recordingSeconds = 0;
                if (recordingTimerEl) recordingTimerEl.textContent = '00:00';
                if (recordingBar) recordingBar.classList.add('hidden');
                if (normalInputBar) normalInputBar.classList.remove('hidden');
                isDiscardingRecording = false;
            }

            function appendMessage(message, fromClinic = false) {
                if (message.id && document.getElementById(`patient-msg-${message.id}`)) {
                    return;
                }
                const isPatient = !fromClinic && message.sender !== 'clinic' && message.sender !== 'staff' && message.sender !== 'doctor';
                const row = document.createElement('div');
                if (message.id) row.id = `patient-msg-${message.id}`;
                row.className = `flex items-end ${isPatient ? 'justify-start mr-auto' : 'justify-end ml-auto'} gap-2 max-w-[88%] animate-fadeIn select-none`;
                
                const bubble = document.createElement('div');
                bubble.className = isPatient
                    ? 'bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white p-3 rounded-2xl rounded-bl-xs shadow-xs space-y-2 min-w-0 max-w-full'
                    : 'bg-clinic-card text-clinic-text p-3 rounded-2xl rounded-br-xs border border-clinic-border shadow-2xs space-y-2 min-w-0 max-w-full';

                if (message.type === 'voice' && message.attachment_url) {
                    const audioBox = document.createElement('div');
                    audioBox.className = 'space-y-1';
                    const audio = document.createElement('audio');
                    audio.controls = true;
                    audio.preload = 'metadata';
                    audio.className = 'max-w-full h-8';
                    audio.src = message.attachment_url;
                    audioBox.appendChild(audio);
                    if (message.duration) {
                        const dur = document.createElement('span');
                        dur.className = 'text-[9px] opacity-75 block text-left font-mono';
                        dur.textContent = `مدة التسجيل: ${message.duration} ثانية`;
                        audioBox.appendChild(dur);
                    }
                    bubble.appendChild(audioBox);
                } else if (message.type === 'attachment' && message.attachment_url) {
                    const isImage = message.filename && /\.(jpe?g|png|gif|webp|svg)$/i.test(message.filename);
                    if (isImage) {
                        const imgLink = document.createElement('a');
                        imgLink.href = message.attachment_url;
                        imgLink.target = '_blank';
                        imgLink.rel = 'noopener';
                        imgLink.className = 'block rounded-xl overflow-hidden border border-white/20';
                        const img = document.createElement('img');
                        img.src = message.attachment_url;
                        img.alt = message.filename || 'صورة طبية';
                        img.loading = 'lazy';
                        img.className = 'max-w-full rounded-xl max-h-48 object-cover';
                        imgLink.appendChild(img);
                        bubble.appendChild(imgLink);
                    } else {
                        const link = document.createElement('a');
                        link.href = message.attachment_url;
                        link.target = '_blank';
                        link.rel = 'noopener';
                        link.className = isPatient
                            ? 'flex items-center gap-2 rounded-xl bg-white/15 hover:bg-white/20 p-2.5 text-xs text-white border border-white/10 transition-colors'
                            : 'flex items-center gap-2 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 p-2.5 text-xs text-clinic-primary border border-clinic-border transition-colors';
                        link.innerHTML = `<span class="material-symbols-outlined text-xl shrink-0">description</span><span class="truncate flex-1 text-right font-bold text-[11px]">${message.filename || 'مستند طبي'}</span><span class="material-symbols-outlined text-base shrink-0">download</span>`;
                        bubble.appendChild(link);
                    }
                }

                if (message.text) {
                    const text = document.createElement('p');
                    text.className = `text-xs font-medium leading-relaxed whitespace-pre-wrap break-words ${isPatient ? 'text-white' : 'text-clinic-text'}`;
                    text.textContent = message.text;
                    bubble.appendChild(text);
                }

                const time = document.createElement('span');
                time.className = `block text-left text-[9px] ${isPatient ? 'text-white/80' : 'text-clinic-muted'} font-mono`;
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
                    if (data.message && data.message.id) {
                        if (data.message.id > lastMessageId) {
                            lastMessageId = data.message.id;
                        }
                        appendMessage(data.message);
                    } else {
                        appendMessage({ text });
                    }
                    if (file) {
                        selectedAttachmentFile = null;
                        if (attachmentInput) attachmentInput.value = '';
                        const imgInp = document.getElementById('chat-attachment-image-input');
                        if (imgInp) imgInp.value = '';
                        const docInp = document.getElementById('chat-attachment-doc-input');
                        if (docInp) docInp.value = '';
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

            // 🔹 معالجة المرفقات (صور ومستندات طبية)
            let selectedAttachmentFile = null;
            const imageInput = document.getElementById('chat-attachment-image-input');
            const docInput = document.getElementById('chat-attachment-doc-input');

            function handleFileSelect(input) {
                const file = input?.files?.[0];
                if (file) {
                    selectedAttachmentFile = file;
                    if (attachmentName) attachmentName.textContent = `${file.name} (${Math.ceil(file.size / 1024)} KB)`;
                    if (attachmentSend) attachmentSend.disabled = false;
                }
            }

            [attachmentInput, imageInput, docInput].forEach(inp => {
                inp?.addEventListener('change', () => handleFileSelect(inp));
            });

            document.querySelectorAll('[data-chat-file]').forEach(el => {
                el.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const fileType = el.dataset.chatFile;
                    if (fileType === 'image' && imageInput) {
                        imageInput.click();
                    } else if (fileType === 'document' && docInput) {
                        docInput.click();
                    } else if (attachmentInput) {
                        attachmentInput.accept = fileType === 'image' ? 'image/*' : 'application/pdf,.doc,.docx,.xls,.xlsx';
                        attachmentInput.click();
                    }
                });
            });

            attachmentSend?.addEventListener('click', () => {
                const file = selectedAttachmentFile || attachmentInput?.files?.[0] || imageInput?.files?.[0] || docInput?.files?.[0];
                if (file) {
                    sendMessage({ file, type: 'attachment' });
                    selectedAttachmentFile = null;
                }
            });

            // 🔹 معالجة التسجيل الصوتي الفعلي (MediaRecorder)
            async function startRecording() {
                if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) {
                    if (window.showToast) window.showToast('تسجيل الصوت غير مدعوم على هذا المتصفح أو الجهاز.', 'error');
                    return;
                }
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    recordingChunks = [];
                    isDiscardingRecording = false;
                    const preferred = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/aac'].find(type => MediaRecorder.isTypeSupported(type));
                    mediaRecorder = preferred ? new MediaRecorder(stream, { mimeType: preferred }) : new MediaRecorder(stream);

                    mediaRecorder.ondataavailable = event => {
                        if (event.data && event.data.size > 0) {
                            recordingChunks.push(event.data);
                        }
                    };

                    mediaRecorder.onstop = async () => {
                        stream.getTracks().forEach(track => track.stop());
                        if (isDiscardingRecording) {
                            recordingChunks = [];
                            return;
                        }
                        if (recordingChunks.length === 0) return;

                        const mimeType = mediaRecorder.mimeType || 'audio/webm';
                        const blob = new Blob(recordingChunks, { type: mimeType });
                        const extension = mimeType.includes('mp4') ? 'm4a' : (mimeType.includes('aac') ? 'aac' : 'webm');
                        const file = new File([blob], `voice-note-${Date.now()}.${extension}`, { type: mimeType });
                        const duration = Math.max(1, recordingSeconds);
                        await sendMessage({ file, type: 'voice', duration });
                    };

                    mediaRecorder.start(250);
                    recordingSeconds = 0;
                    if (recordingTimerEl) recordingTimerEl.textContent = '00:00';
                    if (normalInputBar) normalInputBar.classList.add('hidden');
                    if (recordingBar) recordingBar.classList.remove('hidden');

                    recordingTimerInterval = setInterval(() => {
                        recordingSeconds++;
                        if (recordingTimerEl) recordingTimerEl.textContent = formatTimer(recordingSeconds);
                    }, 1000);

                } catch (error) {
                    console.error('Audio capture error:', error);
                    resetRecordingUI();
                    const errMsg = (error && error.name === 'NotAllowedError')
                        ? 'يرجى السماح بصلاحية الميكروفون من إعدادات الهاتف لتسجيل الصوت.'
                        : 'تعذر فتح الميكروفون. يرجى تفعيل إذن الميكروفون.';
                    if (window.showToast) window.showToast(errMsg, 'error');
                }
            }

            function stopAndSendRecording() {
                if (mediaRecorder && mediaRecorder.state === 'recording') {
                    isDiscardingRecording = false;
                    mediaRecorder.stop();
                }
                resetRecordingUI();
            }

            function cancelRecording() {
                if (mediaRecorder && mediaRecorder.state === 'recording') {
                    isDiscardingRecording = true;
                    mediaRecorder.stop();
                }
                resetRecordingUI();
                if (window.showToast) window.showToast('تم إلغاء التسجيل الصوتي.', 'info');
            }

            if (btnVoice) {
                btnVoice.addEventListener('click', startRecording);
            }
            if (btnCancelRecording) {
                btnCancelRecording.addEventListener('click', cancelRecording);
            }
            if (btnSendRecording) {
                btnSendRecording.addEventListener('click', stopAndSendRecording);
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

            // 🔹 الاسترجاع اللحظي الدوري للرسائل الجديدة (Smart Polling Fallback)
            async function pollNewMessages() {
                if (!convId) return;
                try {
                    const url = `{{ route('mobile.telehealth.chat.messages') }}?conversation_id=${convId}&after_id=${lastMessageId}`;
                    const res = await fetch(url, {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin'
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data.success && Array.isArray(data.messages) && data.messages.length > 0) {
                        data.messages.forEach(msg => {
                            if (msg.id > lastMessageId) {
                                lastMessageId = msg.id;
                            }
                            appendMessage(msg, msg.sender === 'clinic');
                        });
                    }
                } catch (e) {
                    // تجاهل انقطاع الشبكة المؤقت بدون إزعاج المستخدم
                }
            }

            // استعلام لحظي كل 2.5 ثانية لجلب أي رسائل فورية من العيادة/الطبيب
            setInterval(pollNewMessages, 2500);

            // 🔹 الاستماع اللحظي الفوري عبر الـ WebSockets إن وجد
            function initPatientEcho() {
                if (!window.Echo || !convId) {
                    setTimeout(initPatientEcho, 800);
                    return;
                }

                try {
                    window.Echo.private(`chat.${convId}`)
                        .listen('.message.sent', (data) => {
                            if (data && data.message) {
                                const isStaff = data.message.sender_type === 'staff';
                                if (isStaff) {
                                    if (data.message.id && data.message.id > lastMessageId) {
                                        lastMessageId = data.message.id;
                                    }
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
