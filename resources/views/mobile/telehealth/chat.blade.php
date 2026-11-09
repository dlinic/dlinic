<x-mobile.layout :activeTab="'chat'">
    <x-slot:title>المحادثة الطبية الفورية - {{ $data['doctor_name'] ?? 'طبيب العيادة' }}</x-slot:title>

    <div class="h-full min-h-0 flex flex-col select-none relative overflow-hidden bg-clinic-bg" id="chat-screen-root">
        <!-- 🔹 1. الهيدر الموحد للمحادثة (بدون أزرار اتصال صوتي أو فيديو) -->
        <x-mobile.telehealth.chat.chat-header
            :avatar="$data['avatar'] ?? asset('images/default-doctor.svg')"
            :doctorName="$data['doctor_name'] ?? 'طبيب العيادة'"
            :statusText="$data['status_text'] ?? 'متصل الآن • متوسط الرد 5 دقائق'"
            :backUrl="route('mobile.home')"
        />

        <!-- 🔹 2. شريط سياق الموعد الطبي -->
        @if(!empty($data['context_notice']))
            <x-mobile.telehealth.chat.context-bar
                :notice="$data['context_notice']"
                :detailsUrl="$data['details_url'] ?? '#'"
                :hasUpcoming="$data['has_upcoming'] ?? false"
            />
        @endif

        <!-- 🔹 3. شريط الوصول السريع (بنك الأسئلة وبيانات العيادة فقط - بدون مكالمات فيديو) -->
        <div class="px-3 py-1.5 bg-clinic-card/95 border-b border-clinic-border/60 flex items-center justify-between gap-2 text-[11px] font-bold z-20">
            <a href="{{ route('mobile.telehealth.qa', ['return_url' => '/mobile/telehealth/chat']) }}" class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text hover:text-[#0084FF] border border-clinic-border transition-colors">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary">quiz</span>
                <span>بنك الأسئلة (FAQ)</span>
            </a>
            <button type="button"
                    onclick="window.openClinicDetailsSheet && window.openClinicDetailsSheet()"
                    class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text hover:text-[#0084FF] border border-clinic-border transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary">info</span>
                <span>معلومات العيادة</span>
            </button>
        </div>

        <!-- 🔹 4. منطقة عرض الرسائل والفقاعات -->
        <div id="chat-scroll-container" class="flex-1 min-h-0 w-full overflow-y-auto overscroll-contain hide-scrollbar p-4 space-y-3.5 pb-6 text-right">
            <!-- شارة تاريخ وتشفير المحادثة -->
            <div class="text-center my-2">
                <span class="text-[9px] font-bold text-clinic-muted bg-clinic-bg-subtle px-3 py-1 rounded-full border border-clinic-border inline-flex items-center gap-1.5 shadow-2xs">
                    <span class="material-symbols-outlined text-[12px] text-[#0084FF]">chat</span>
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

        <!-- 🔹 5. شريط إدخال الرسائل والمرفقات المباشرة بنمط ماسنجر -->
        <x-mobile.telehealth.chat.chat-input-bar />

        <!-- 🔹 6. نافذة تفاصيل العيادة والتواصل السفلية -->
        <x-mobile.telehealth.chat.clinic-details-modal
            :clinicInfo="$data['clinic_info'] ?? []"
            :clinicId="$data['clinic_id'] ?? null"
        />

        <!-- 🔹 7. عارض الصور المكبرة بنمط ماسنجر (Lightbox) -->
        <x-mobile.telehealth.chat.image-viewer-modal />
    </div>

    <!-- 🔹 9. سكريبت التفاعل اللحظي والصوتي المتقدم بنمط ماسنجر -->
    <script>
        (function () {
            let mediaRecorder = null;
            let recordingChunks = [];
            let recordingTimerInterval = null;
            let recordingSeconds = 0;
            let isDiscardingRecording = false;
            let isSendingMessage = false;
            let selectedAttachmentFiles = [];
            let convId = @json($data['conversation_id'] ?? null);
            let lastMessageId = @json(!empty($data['messages']) ? max(array_column($data['messages'], 'id')) : 0);

            // Active audio state
            let currentPlayingAudio = null;
            let activeWebAudioContext = null;
            let activeWebAudioSource = null;
            let activeWebAudioInterval = null;

            function formatTimer(sec) {
                const s = Math.max(0, parseInt(sec, 10) || 0);
                const m = Math.floor(s / 60).toString().padStart(2, '0');
                const remainder = (s % 60).toString().padStart(2, '0');
                return `${m}:${remainder}`;
            }

            function dataUriToBlob(dataUri) {
                if (!dataUri || typeof dataUri !== 'string' || !dataUri.startsWith('data:')) return null;
                try {
                    const parts = dataUri.split(',');
                    const mimeMatch = parts[0].match(/:(.*?);/);
                    const mime = mimeMatch ? mimeMatch[1] : 'application/octet-stream';
                    const binaryStr = atob(parts[1]);
                    const len = binaryStr.length;
                    const bytes = new Uint8Array(len);
                    for (let i = 0; i < len; i++) {
                        bytes[i] = binaryStr.charCodeAt(i);
                    }
                    return new Blob([bytes], { type: mime });
                } catch (e) {
                    console.error('Data URI to Blob conversion error:', e);
                    return null;
                }
            }

            function fileToBase64(file) {
                return new Promise((resolve, reject) => {
                    const reader = new FileReader();
                    reader.onload = () => resolve(reader.result);
                    reader.onerror = reject;
                    reader.readAsDataURL(file);
                });
            }

            function stopAllAudios() {
                if (currentPlayingAudio) {
                    try {
                        currentPlayingAudio.pause();
                        currentPlayingAudio.currentTime = 0;
                    } catch (e) {}
                    currentPlayingAudio = null;
                }
                if (activeWebAudioSource) {
                    try { activeWebAudioSource.stop(); } catch (e) {}
                    activeWebAudioSource = null;
                }
                if (activeWebAudioInterval) {
                    clearInterval(activeWebAudioInterval);
                    activeWebAudioInterval = null;
                }
                document.querySelectorAll('.voice-play-icon').forEach(icon => {
                    icon.textContent = 'play_arrow';
                });
            }

            function initLiveChatScreen() {
                const root = document.getElementById('chat-screen-root');
                if (!root) {
                    if (window.__chatPollInterval) {
                        clearTimeout(window.__chatPollInterval);
                        window.__chatPollInterval = null;
                    }
                    return;
                }

                if (root.dataset.chatInitialized === 'true') return;
                root.dataset.chatInitialized = 'true';

                if (window.__chatPollInterval) {
                    clearTimeout(window.__chatPollInterval);
                    window.__chatPollInterval = null;
                }

                const scrollContainer = document.getElementById('chat-scroll-container');
                const messagesStream = document.getElementById('chat-messages-stream');
                const chatInput = document.getElementById('chat-input');
                const btnSend = document.getElementById('btn-send-message');
                const btnSendIcon = document.getElementById('chat-send-icon');

                // Unified attachment picker for images, documents, video, and audio
                const btnFiles = document.getElementById('btn-open-files');
                const directDocInput = document.getElementById('direct-doc-input');
                const btnOpenStickers = document.getElementById('btn-open-stickers');
                const stickerPanel = document.getElementById('chat-sticker-panel');

                // Media Tray (above input bar)
                const mediaTray = document.getElementById('chat-media-tray');
                const mediaTrayCount = document.getElementById('chat-media-tray-count');
                const mediaTrayItems = document.getElementById('chat-media-tray-items');
                const btnClearMediaTray = document.getElementById('btn-clear-media-tray');

                // Prevent the WebView from restoring composer focus when returning to this screen.
                chatInput?.blur();

                // Recording Mode Elements
                const normalInputBar = document.getElementById('chat-normal-input-bar');
                const recordingBar = document.getElementById('chat-recording-bar');
                const recordingTimerEl = document.getElementById('chat-recording-timer');
                const btnCancelRecording = document.getElementById('btn-cancel-recording');
                const btnSendRecording = document.getElementById('btn-send-recording');

                // Clinic Details Sheet Elements
                const clinicModalWrapper = document.getElementById('clinic-details-modal-wrapper');
                const clinicBackdrop = document.getElementById('clinic-details-backdrop');
                const clinicSheet = document.getElementById('clinic-details-sheet');

                // Lightbox Elements
                const lightboxWrapper = document.getElementById('chat-lightbox-wrapper');
                const lightboxImg = document.getElementById('lightbox-main-image');
                const lightboxTitle = document.getElementById('lightbox-image-title');
                const lightboxCaption = document.getElementById('lightbox-caption');
                const lightboxTime = document.getElementById('lightbox-time');
                const lightboxDownload = document.getElementById('lightbox-btn-download');
                const lightboxBtnClose = document.getElementById('lightbox-btn-close');
                let isLightboxZoomed = false;

                // Document Viewer Modal Elements
                const docModalWrapper = document.getElementById('document-viewer-modal-wrapper');
                const docBackdrop = document.getElementById('document-viewer-backdrop');
                const docSheet = document.getElementById('document-viewer-sheet');
                const docModalTitle = document.getElementById('doc-modal-title');
                const docModalSize = document.getElementById('doc-modal-size');
                const docModalIcon = document.getElementById('doc-modal-icon');
                const docPreviewFrame = document.getElementById('doc-preview-frame');
                const docPreviewPlaceholder = document.getElementById('doc-preview-placeholder');
                const docPreviewName = document.getElementById('doc-preview-name');
                const btnDocDownloadAction = document.getElementById('btn-doc-download-action');
                let currentDocUrl = '';
                let currentDocName = '';

                function scrollToBottom(force = false) {
                    if (scrollContainer) {
                        const distanceFromBottom = scrollContainer.scrollHeight - scrollContainer.clientHeight - scrollContainer.scrollTop;
                        if (!force && distanceFromBottom > 120) return;
                        scrollContainer.scrollTo({
                            top: scrollContainer.scrollHeight,
                            behavior: 'smooth'
                        });
                    }
                }
                setTimeout(() => scrollToBottom(true), 150);

                function updateSendButtonMode() {
                    if (!btnSend || !btnSendIcon) return;
                    const canSend = Boolean(chatInput?.value.trim()) || selectedAttachmentFiles.length > 0;
                    btnSendIcon.textContent = canSend ? 'send' : 'mic';
                    btnSendIcon.classList.toggle('-scale-x-100', canSend);
                    btnSend.title = canSend ? 'إرسال' : 'تسجيل رسالة صوتية';
                    btnSend.setAttribute('aria-label', btnSend.title);
                }

                function getChatHeaders() {
                    const authToken = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('patient_token') || localStorage.getItem('sanctum_token');
                    const metaClinic = document.querySelector('meta[name="clinic-id"]')?.getAttribute('content');
                    const clinicId = metaClinic || localStorage.getItem('myclinic_clinic_id') || sessionStorage.getItem('myclinic_clinic_id') || '{{ $data["clinic_id"] ?? "" }}';

                    const headers = {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    };
                    if (authToken) headers['Authorization'] = `Bearer ${authToken}`;
                    if (clinicId && /^[1-9][0-9]*$/.test(String(clinicId))) headers['X-Clinic-ID'] = String(clinicId);
                    return headers;
                }

                function getChatApiHeaders() {
                    const headers = getChatHeaders();
                    delete headers['X-CSRF-TOKEN'];
                    return headers;
                }

                const chatAttachmentDataCache = new Map();
                async function getChatAttachmentDataUrl(url) {
                    if (!url) throw new Error('رابط الملف غير متاح.');
                    if (url.startsWith('data:')) return url;
                    if (chatAttachmentDataCache.has(url)) return chatAttachmentDataCache.get(url);

                    const request = (async () => {
                        const safeUrl = new URL(url, window.location.href);
                        safeUrl.searchParams.set('format', 'json');
                        const response = await fetch(safeUrl.toString(), {
                            headers: getChatHeaders(),
                            credentials: 'same-origin',
                        });
                        const data = await response.json().catch(() => ({}));
                        if (!response.ok || !data.success || !data.data_url) {
                            throw new Error(data.message || 'تعذر تحميل المرفق.');
                        }
                        return data.data_url;
                    })();

                    chatAttachmentDataCache.set(url, request);
                    try {
                        return await request;
                    } catch (error) {
                        chatAttachmentDataCache.delete(url);
                        throw error;
                    }
                }

                const chatAttachmentLoadQueue = [];
                let chatAttachmentLoadTimer = null;
                let chatAttachmentLoadActive = false;

                function scheduleChatAttachmentLoad(delay = 800) {
                    if (chatAttachmentLoadTimer) clearTimeout(chatAttachmentLoadTimer);
                    chatAttachmentLoadTimer = null;
                    if (chatAttachmentLoadActive || isSendingMessage || chatInput?.value.trim() || document.activeElement === chatInput || chatAttachmentLoadQueue.length === 0) return;

                    chatAttachmentLoadTimer = setTimeout(async () => {
                        chatAttachmentLoadTimer = null;
                        if (isSendingMessage || chatInput?.value.trim() || document.activeElement === chatInput) return;
                        const element = chatAttachmentLoadQueue.shift();
                        if (!element?.isConnected) {
                            scheduleChatAttachmentLoad(0);
                            return;
                        }
                        chatAttachmentLoadActive = true;
                        try {
                            await loadChatAttachmentElement(element);
                        } finally {
                            chatAttachmentLoadActive = false;
                            scheduleChatAttachmentLoad(250);
                        }
                    }, delay);
                }

                const chatAttachmentObserver = ('IntersectionObserver' in window && scrollContainer)
                    ? new IntersectionObserver(entries => {
                        entries.forEach(entry => {
                            if (!entry.isIntersecting) return;
                            chatAttachmentObserver.unobserve(entry.target);
                            if (entry.target.dataset.chatAttachmentQueued === 'true') return;
                            entry.target.dataset.chatAttachmentQueued = 'true';
                            chatAttachmentLoadQueue.push(entry.target);
                        });
                        scheduleChatAttachmentLoad();
                    }, { root: scrollContainer, rootMargin: '180px 0px', threshold: 0.01 })
                    : null;

                async function loadChatAttachmentElement(element) {
                    if (element.dataset.chatAttachmentLoading === 'true' || element.dataset.chatAttachmentReady === 'true') return;
                    element.dataset.chatAttachmentQueued = 'false';
                    element.dataset.chatAttachmentLoading = 'true';
                    try {
                        const dataUrl = await getChatAttachmentDataUrl(element.dataset.chatAttachmentSrc);
                        const blob = dataUriToBlob(dataUrl);
                        if (!blob) throw new Error('تعذر تجهيز معاينة المرفق.');
                        const objectUrl = URL.createObjectURL(blob);
                        element.dataset.chatAttachmentObjectUrl = objectUrl;
                        element.dataset.chatAttachmentReady = 'true';
                        element.src = objectUrl;
                        if (typeof element.load === 'function') element.load();
                    } catch (error) {
                        element.dataset.chatAttachmentLoading = 'false';
                        console.error('Chat attachment preview failed:', error);
                    }
                }

                function loadChatAttachmentMedia(root = document) {
                    root.querySelectorAll('[data-chat-attachment-src]').forEach(element => {
                        if (element.dataset.chatAttachmentLoading === 'true' || element.dataset.chatAttachmentReady === 'true' || element.dataset.chatAttachmentQueued === 'true') return;
                        if (chatAttachmentObserver) chatAttachmentObserver.observe(element);
                        else loadChatAttachmentElement(element);
                    });
                }

                chatInput?.addEventListener('focus', () => {
                    if (chatAttachmentLoadTimer) clearTimeout(chatAttachmentLoadTimer);
                    chatAttachmentLoadTimer = null;
                });
                chatInput?.addEventListener('input', () => {
                    if (chatInput.value.trim()) {
                        if (chatAttachmentLoadTimer) clearTimeout(chatAttachmentLoadTimer);
                        chatAttachmentLoadTimer = null;
                    } else {
                        scheduleChatAttachmentLoad();
                    }
                });
                chatInput?.addEventListener('blur', () => scheduleChatAttachmentLoad());

                messagesStream?.addEventListener('click', event => {
                    const target = event.target instanceof Element ? event.target : event.target?.parentElement;
                    const imageCard = target?.closest('[data-chat-lightbox-url]');
                    if (imageCard) {
                        window.openChatLightbox?.(
                            imageCard.dataset.chatLightboxUrl,
                            imageCard.dataset.chatLightboxTitle || 'صورة طبية',
                            imageCard.dataset.chatLightboxCaption || '',
                            imageCard.dataset.chatLightboxTime || ''
                        );
                        return;
                    }

                    const documentCard = target?.closest('[data-chat-download-url]');
                    if (documentCard) {
                        window.downloadFileDirectly?.(
                            documentCard.dataset.chatDownloadUrl,
                            documentCard.dataset.chatDownloadFilename || 'medical-document.pdf'
                        );
                    }
                });

                // 🌟 Helper for File Types and Sizing
                function formatFileSize(bytes) {
                    if (!bytes || isNaN(bytes)) return '0 KB';
                    if (bytes >= 1048576) {
                        return (bytes / 1048576).toFixed(1) + ' MB';
                    }
                    return Math.ceil(bytes / 1024) + ' KB';
                }

                function getFileTypeInfo(file) {
                    const name = file.name || '';
                    const ext = (name.split('.').pop() || '').toLowerCase();
                    const type = file.type || '';

                    if (type.startsWith('image/') || ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp', 'heic', 'heif'].includes(ext)) {
                        return { kind: 'image', label: 'صورة' };
                    }
                    if (type.startsWith('video/') || ['mp4', 'webm', 'mov', '3gp', 'mkv', 'avi'].includes(ext)) {
                        return { kind: 'video', label: 'فيديو' };
                    }
                    if (type.includes('pdf') || ext === 'pdf') {
                        return { kind: 'pdf', label: 'PDF', color: 'rose', icon: 'picture_as_pdf' };
                    }
                    if (type.includes('word') || type.includes('officedocument') || ['doc', 'docx'].includes(ext)) {
                        return { kind: 'doc', label: 'DOC', color: 'blue', icon: 'description' };
                    }
                    if (type.includes('excel') || type.includes('sheet') || ['xls', 'xlsx'].includes(ext)) {
                        return { kind: 'xls', label: 'XLS', color: 'emerald', icon: 'table_chart' };
                    }
                    return { kind: 'file', label: ext ? ext.toUpperCase() : 'FILE', color: 'slate', icon: 'draft' };
                }

                // 🌟 Direct Gallery & Document Selection Handlers (Messenger-Style Multi-Upload Tray)
                function updateMediaTrayUI() {
                    if (!mediaTray || !mediaTrayItems) return;
                    mediaTrayItems.querySelectorAll('img[src^="blob:"]').forEach(img => URL.revokeObjectURL(img.src));
                    if (selectedAttachmentFiles.length === 0) {
                        mediaTray.classList.add('hidden');
                        mediaTrayItems.innerHTML = '';
                        mediaTrayItems.scrollTop = 0;
                        updateSendButtonMode();
                        return;
                    }

                    mediaTray.classList.remove('hidden');
                    mediaTrayItems.innerHTML = '';

                    const totalBytes = selectedAttachmentFiles.reduce((sum, f) => sum + (f.size || 0), 0);
                    const formattedTotalSize = formatFileSize(totalBytes);

                    const imageCount = selectedAttachmentFiles.filter(f => getFileTypeInfo(f).kind === 'image').length;
                    const videoCount = selectedAttachmentFiles.filter(f => getFileTypeInfo(f).kind === 'video').length;
                    const docCount = selectedAttachmentFiles.length - imageCount - videoCount;

                    const parts = [];
                    if (imageCount > 0) parts.push(imageCount === 1 ? 'صورة واحدة' : (imageCount === 2 ? 'صورتان' : `${imageCount} صور`));
                    if (videoCount > 0) parts.push(videoCount === 1 ? 'فيديو واحد' : (videoCount === 2 ? 'فيديوهان' : `${videoCount} فيديوهات`));
                    if (docCount > 0) parts.push(docCount === 1 ? 'مستند واحد' : (docCount === 2 ? 'مستندان' : `${docCount} مستندات`));

                    const summaryText = `${parts.join(' • ')} (${formattedTotalSize})`;

                    if (mediaTrayCount) {
                        const iconName = videoCount > 0 ? 'videocam' : (imageCount > 0 ? 'photo_library' : 'description');
                        mediaTrayCount.innerHTML = `<span class="material-symbols-outlined text-[15px]">${iconName}</span><span>${summaryText}</span>`;
                    }

                    selectedAttachmentFiles.forEach((file, index) => {
                        const info = getFileTypeInfo(file);
                        const fileName = file.name || 'ملف مرفق';
                        const fileSizeStr = formatFileSize(file.size);

                        if (info.kind === 'image' || info.kind === 'video') {
                            const itemBox = document.createElement('div');
                            itemBox.className = 'relative min-w-0 w-full h-[60px] rounded-2xl border border-clinic-border/80 bg-clinic-card overflow-visible shadow-xs group';

                            const innerBox = document.createElement('div');
                            innerBox.className = 'w-full h-full rounded-2xl overflow-hidden bg-slate-900/10 dark:bg-slate-800 flex items-center justify-center';

                            if (info.kind === 'image') {
                                const img = document.createElement('img');
                                img.alt = fileName;
                                img.className = 'w-full h-full object-cover';
                                try {
                                    img.src = URL.createObjectURL(file);
                                } catch (err) {
                                    const reader = new FileReader();
                                    reader.onload = (e) => { img.src = e.target.result; };
                                    reader.readAsDataURL(file);
                                }
                                img.onerror = () => {
                                    const reader = new FileReader();
                                    reader.onload = (e) => { img.src = e.target.result; };
                                    reader.readAsDataURL(file);
                                };
                                innerBox.appendChild(img);
                            } else {
                                innerBox.innerHTML = `
                                    <div class="flex flex-col items-center justify-center text-[#0084FF]">
                                        <span class="material-symbols-outlined text-[24px]">videocam</span>
                                        <span class="text-[8px] font-mono font-bold mt-0.5 text-clinic-muted">فيديو</span>
                                    </div>
                                `;
                            }
                            itemBox.appendChild(innerBox);

                            // Floating delete button
                            const btnRemove = document.createElement('button');
                            btnRemove.type = 'button';
                            btnRemove.title = 'حذف هذا المرفق';
                            btnRemove.className = 'absolute -top-1.5 -end-1.5 w-5 h-5 rounded-full bg-slate-900/90 hover:bg-rose-600 text-white flex items-center justify-center shadow-xs cursor-pointer z-20 transition-all active:scale-90 border border-white/20';
                            btnRemove.innerHTML = '<span class="material-symbols-outlined text-[12px]">close</span>';
                            btnRemove.onclick = (e) => {
                                e.stopPropagation();
                                selectedAttachmentFiles.splice(index, 1);
                                updateMediaTrayUI();
                            };
                            itemBox.appendChild(btnRemove);

                            mediaTrayItems.appendChild(itemBox);
                        } else {
                            // Document card (wide pill, Messenger/Telegram style)
                            const docBox = document.createElement('div');
                            docBox.className = 'relative min-w-0 w-full h-14 rounded-2xl bg-clinic-card border border-clinic-border/90 px-2 py-1.5 flex items-center gap-2 shadow-xs overflow-visible group';

                            const badgeBg = info.color === 'rose'
                                ? 'bg-rose-500/10 border-rose-500/20 text-rose-500'
                                : (info.color === 'blue'
                                    ? 'bg-blue-500/10 border-blue-500/20 text-blue-600'
                                    : (info.color === 'emerald'
                                        ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-600'
                                        : 'bg-clinic-primary/10 border-clinic-primary/20 text-clinic-primary'));

                            const badgeHtml = `
                                <div class="w-9 h-9 rounded-xl ${badgeBg} border flex flex-col items-center justify-center shrink-0">
                                    <span class="text-[8px] font-black uppercase tracking-wider leading-none">${info.label}</span>
                                    <span class="material-symbols-outlined text-[13px] mt-0.5">${info.icon}</span>
                                </div>
                            `;

                            docBox.innerHTML = badgeHtml;
                            const details = document.createElement('div');
                            details.className = 'flex-1 min-w-0 text-right';
                            const name = document.createElement('span');
                            name.className = 'text-[10px] font-bold text-clinic-text block truncate';
                            name.title = fileName;
                            name.textContent = fileName;
                            const meta = document.createElement('span');
                            meta.dir = 'ltr';
                            meta.className = 'text-[8px] font-mono text-clinic-muted block text-right mt-0.5 truncate';
                            meta.textContent = `${fileSizeStr} • ${info.label}`;
                            details.append(name, meta);
                            docBox.appendChild(details);

                            // Floating delete button
                            const btnRemove = document.createElement('button');
                            btnRemove.type = 'button';
                            btnRemove.title = 'حذف هذا المستند';
                            btnRemove.className = 'absolute -top-1.5 -end-1.5 w-5 h-5 rounded-full bg-slate-900/90 hover:bg-rose-600 text-white flex items-center justify-center shadow-xs cursor-pointer z-20 transition-all active:scale-90 border border-white/20';
                            btnRemove.innerHTML = '<span class="material-symbols-outlined text-[12px]">close</span>';
                            btnRemove.onclick = (e) => {
                                e.stopPropagation();
                                selectedAttachmentFiles.splice(index, 1);
                                updateMediaTrayUI();
                            };
                            docBox.appendChild(btnRemove);

                            mediaTrayItems.appendChild(docBox);
                        }
                    });
                    updateSendButtonMode();
                }

                function handleIncomingFiles(fileList) {
                    if (!fileList || fileList.length === 0) return;
                    const incoming = Array.from(fileList);
                    let addedCount = 0;
                    let rejectedCount = 0;
                    incoming.forEach(file => {
                        const alreadyExists = selectedAttachmentFiles.some(f =>
                            f.name === file.name && f.size === file.size && f.lastModified === file.lastModified
                        );
                        if (!alreadyExists) {
                            const totalBytes = selectedAttachmentFiles.reduce((sum, item) => sum + (item.size || 0), 0);
                            if (selectedAttachmentFiles.length >= 10 || file.size > 25 * 1024 * 1024 || totalBytes + file.size > 50 * 1024 * 1024) {
                                rejectedCount++;
                                return;
                            }
                            selectedAttachmentFiles.push(file);
                            addedCount++;
                        }
                    });
                    if (addedCount > 0) {
                        updateMediaTrayUI();
                    }
                    if (rejectedCount > 0 && window.showToast) {
                        window.showToast('يمكنك إرفاق 10 ملفات بحد أقصى، وبإجمالي 50 ميجابايت.', 'info');
                    }
                }

                if (btnFiles && directDocInput) {
                    btnFiles.onclick = () => {
                        chatInput?.blur();
                        stickerPanel?.classList.add('hidden');
                        directDocInput.value = '';
                        directDocInput.click();
                    };
                    directDocInput.onchange = () => {
                        const files = Array.from(directDocInput.files || []);
                        directDocInput.value = '';
                        if (files.length > 0) {
                            handleIncomingFiles(files);
                        }
                    };
                }

                if (btnClearMediaTray) {
                    btnClearMediaTray.onclick = () => {
                        selectedAttachmentFiles = [];
                        updateMediaTrayUI();
                        if (directDocInput) directDocInput.value = '';
                    };
                }

                if (btnOpenStickers && stickerPanel) {
                    btnOpenStickers.onclick = () => {
                        chatInput?.blur();
                        const isOpening = stickerPanel.classList.toggle('hidden') === false;
                        btnOpenStickers.setAttribute('aria-expanded', String(isOpening));
                    };
                    stickerPanel.querySelectorAll('[data-sticker]').forEach(button => {
                        button.onclick = () => {
                            const sticker = button.getAttribute('data-sticker') || '';
                            stickerPanel.classList.add('hidden');
                            btnOpenStickers.setAttribute('aria-expanded', 'false');
                            if (sticker) sendMessage({ text: sticker, type: 'sticker' });
                        };
                    });
                }

                // 🌟 Messenger Lightbox Handlers
                window.openChatLightbox = async function (url, title = 'صورة طبية', caption = '', time = '') {
                    if (!lightboxWrapper || !lightboxImg) return;
                    lightboxWrapper.classList.remove('hidden');
                    try {
                        const dataUrl = await getChatAttachmentDataUrl(url);
                        lightboxImg.src = dataUrl;
                        if (lightboxDownload) {
                            lightboxDownload.href = dataUrl;
                            lightboxDownload.download = title || 'medical-image';
                        }
                    } catch (error) {
                        if (window.showToast) window.showToast(error.message || 'تعذر عرض الصورة.', 'error');
                        window.closeChatLightbox();
                        return;
                    }
                    if (lightboxTitle) lightboxTitle.textContent = title;
                    if (lightboxCaption) {
                        lightboxCaption.textContent = caption || '';
                        const footer = document.getElementById('lightbox-footer');
                        if (footer) footer.style.display = (caption || time) ? 'block' : 'none';
                    }
                    if (lightboxTime) lightboxTime.textContent = time || '';
                    isLightboxZoomed = false;
                    lightboxImg.style.transform = 'scale(1)';
                    lightboxImg.classList.remove('cursor-zoom-out');
                    lightboxImg.classList.add('cursor-zoom-in');
                };

                window.closeChatLightbox = function () {
                    if (!lightboxWrapper) return;
                    lightboxWrapper.classList.add('hidden');
                    if (lightboxImg) lightboxImg.src = '';
                    isLightboxZoomed = false;
                };

                if (lightboxBtnClose) lightboxBtnClose.onclick = window.closeChatLightbox;

                if (lightboxImg) {
                    lightboxImg.onclick = function (e) {
                        e.stopPropagation();
                        isLightboxZoomed = !isLightboxZoomed;
                        lightboxImg.style.transform = isLightboxZoomed ? 'scale(1.85)' : 'scale(1)';
                        lightboxImg.classList.toggle('cursor-zoom-out', isLightboxZoomed);
                        lightboxImg.classList.toggle('cursor-zoom-in', !isLightboxZoomed);
                    };
                }

                if (lightboxWrapper) {
                    lightboxWrapper.onclick = function (e) {
                        if (e.target === lightboxWrapper || e.target.id === 'lightbox-image-container') {
                            window.closeChatLightbox();
                        }
                    };
                }

                // 🌟 Instant Document Downloader (Direct download on click without blank popup)
                window.downloadFileDirectly = async function (url, filename = 'medical-document.pdf') {
                    if (!url) return;
                    if (window.showToast) window.showToast('جاري بدء تنزيل المستند...', 'info');

                    try {
                        const dataUrl = await getChatAttachmentDataUrl(url);
                        const blob = dataUriToBlob(dataUrl);
                        if (!blob) throw new Error('تعذر تجهيز الملف للتنزيل.');
                        const downloadUrl = URL.createObjectURL(blob);

                        const a = document.createElement('a');
                        a.href = downloadUrl;
                        a.download = filename || 'medical-document.pdf';
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);

                        if (downloadUrl.startsWith('blob:')) {
                            setTimeout(() => URL.revokeObjectURL(downloadUrl), 3000);
                        }
                        if (window.showToast) window.showToast('تم تحميل المستند بنجاح.', 'success');
                    } catch (err) {
                        console.error('Direct download error:', err);
                        if (window.showToast) window.showToast(err.message || 'تعذر تنزيل الملف.', 'error');
                    }
                };

                // 🌟 Clinic Details Bottom Sheet Handlers
                window.openClinicDetailsSheet = function () {
                    if (!clinicModalWrapper || !clinicSheet || !clinicBackdrop) return;
                    clinicModalWrapper.classList.remove('hidden');
                    setTimeout(() => {
                        clinicBackdrop.classList.remove('opacity-0');
                        clinicSheet.classList.remove('translate-y-full');
                    }, 10);
                };

                window.closeClinicDetailsSheet = function () {
                    if (!clinicModalWrapper || !clinicSheet || !clinicBackdrop) return;
                    clinicBackdrop.classList.add('opacity-0');
                    clinicSheet.classList.add('translate-y-full');
                    setTimeout(() => {
                        clinicModalWrapper.classList.add('hidden');
                    }, 300);
                };

                // 🌟 Auto-expanding Textarea Handlers (Multiline Messenger Support)
                if (chatInput) {
                    chatInput.addEventListener('input', function () {
                        const keepMessagesPinned = scrollContainer && (scrollContainer.scrollHeight - scrollContainer.clientHeight - scrollContainer.scrollTop <= 120);
                        this.style.height = 'auto';
                        this.style.height = Math.min(this.scrollHeight, 96) + 'px';
                        updateSendButtonMode();
                        if (keepMessagesPinned) {
                            requestAnimationFrame(() => {
                                if (scrollContainer) scrollContainer.scrollTop = scrollContainer.scrollHeight;
                            });
                        }
                    });
                    chatInput.addEventListener('focus', () => stickerPanel?.classList.add('hidden'));

                    chatInput.addEventListener('keydown', function (e) {
                        if (e.key === 'Enter' && !e.shiftKey && window.innerWidth >= 768) {
                            e.preventDefault();
                            sendTextMessage();
                        }
                    });
                }

                // 🌟 Voice Recording Handlers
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

                async function startRecording() {
                    chatInput?.blur();
                    if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) {
                        if (window.showToast) window.showToast('تسجيل الصوت غير مدعوم على هذا المتصفح أو الجهاز.', 'error');
                        return;
                    }
                    try {
                        const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                        recordingChunks = [];
                        isDiscardingRecording = false;

                        const candidateMimes = [
                            'audio/webm;codecs=opus',
                            'audio/webm',
                            'audio/mp4',
                            'audio/aac',
                            'audio/ogg',
                            'audio/3gpp'
                        ];
                        let chosenMime = '';
                        for (const m of candidateMimes) {
                            if (window.MediaRecorder.isTypeSupported(m)) {
                                chosenMime = m;
                                break;
                            }
                        }

                        mediaRecorder = chosenMime ? new MediaRecorder(stream, { mimeType: chosenMime }) : new MediaRecorder(stream);

                        mediaRecorder.ondataavailable = event => {
                            if (event.data && event.data.size > 0) {
                                recordingChunks.push(event.data);
                            }
                        };

                        mediaRecorder.onstop = async () => {
                            stream.getTracks().forEach(track => track.stop());
                            const durationToSend = Math.max(1, recordingSeconds);
                            resetRecordingUI();

                            if (isDiscardingRecording) {
                                recordingChunks = [];
                                return;
                            }
                            if (recordingChunks.length === 0) return;

                            const mimeType = mediaRecorder.mimeType || chosenMime || 'audio/webm';
                            const blob = new Blob(recordingChunks, { type: mimeType });
                            recordingChunks = [];

                            let ext = 'webm';
                            if (mimeType.includes('mp4') || mimeType.includes('m4a')) ext = 'm4a';
                            else if (mimeType.includes('aac')) ext = 'aac';
                            else if (mimeType.includes('ogg')) ext = 'ogg';
                            else if (mimeType.includes('3gp')) ext = '3gp';
                            else if (mimeType.includes('amr')) ext = 'amr';
                            else if (mimeType.includes('wav')) ext = 'wav';

                            const file = new File([blob], `voice-note-${Date.now()}.${ext}`, { type: mimeType });
                            await sendMessage({ file, type: 'voice', duration: durationToSend });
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
                        const errMsg = (error && (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError'))
                            ? 'يرجى السماح بصلاحية الميكروفون من إعدادات الهاتف لتسجيل الصوت.'
                            : 'تعذر تشغيل الميكروفون. يرجى تفعيل إذن الميكروفون.';
                        if (window.showToast) window.showToast(errMsg, 'error');
                    }
                }

                function stopAndSendRecording() {
                    if (mediaRecorder && mediaRecorder.state === 'recording') {
                        isDiscardingRecording = false;
                        mediaRecorder.stop();
                    } else {
                        resetRecordingUI();
                    }
                }

                function cancelRecording() {
                    if (mediaRecorder && mediaRecorder.state === 'recording') {
                        isDiscardingRecording = true;
                        mediaRecorder.stop();
                    }
                    resetRecordingUI();
                    if (window.showToast) window.showToast('تم إلغاء التسجيل الصوتي.', 'info');
                }

                if (btnCancelRecording) btnCancelRecording.onclick = cancelRecording;
                if (btnSendRecording) btnSendRecording.onclick = stopAndSendRecording;

                // 🌟 Dual-Engine Messenger Voice Player (HTML5 Audio + Web Audio API)
                async function playViaWebAudio(rawSrc, onProgress, onEnded) {
                    try {
                        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                        if (!AudioContextClass) throw new Error('Web Audio API not supported');

                        if (!activeWebAudioContext) {
                            activeWebAudioContext = new AudioContextClass();
                        }
                        if (activeWebAudioContext.state === 'suspended') {
                            await activeWebAudioContext.resume();
                        }

                        let arrayBuffer;
                        if (rawSrc.startsWith('data:')) {
                            const blob = dataUriToBlob(rawSrc);
                            if (!blob) throw new Error('Could not convert data URI to blob');
                            arrayBuffer = await blob.arrayBuffer();
                        } else {
                            const safeDataUrl = await getChatAttachmentDataUrl(rawSrc);
                            const blob = dataUriToBlob(safeDataUrl);
                            if (!blob) throw new Error('Could not convert protected audio data to blob');
                            arrayBuffer = await blob.arrayBuffer();
                        }

                        const audioBuffer = await activeWebAudioContext.decodeAudioData(arrayBuffer);
                        const source = activeWebAudioContext.createBufferSource();
                        source.buffer = audioBuffer;
                        source.connect(activeWebAudioContext.destination);

                        const duration = audioBuffer.duration;
                        const startContextTime = activeWebAudioContext.currentTime;

                        if (activeWebAudioInterval) clearInterval(activeWebAudioInterval);
                        activeWebAudioInterval = setInterval(() => {
                            const elapsed = activeWebAudioContext.currentTime - startContextTime;
                            if (elapsed >= duration) {
                                clearInterval(activeWebAudioInterval);
                                activeWebAudioInterval = null;
                                if (onEnded) onEnded();
                            } else {
                                if (onProgress) onProgress(elapsed, duration);
                            }
                        }, 80);

                        source.onended = () => {
                            if (activeWebAudioInterval) {
                                clearInterval(activeWebAudioInterval);
                                activeWebAudioInterval = null;
                            }
                            if (onEnded) onEnded();
                        };

                        source.start(0);
                        activeWebAudioSource = source;
                        return true;
                    } catch (e) {
                        console.error('Web Audio playback error:', e);
                        return false;
                    }
                }

                function initVoicePlayer(container) {
                    if (!container) return;
                    const audioSrc = container.getAttribute('data-audio-src');
                    const btnToggle = container.querySelector('.btn-voice-toggle');
                    const playIcon = container.querySelector('.voice-play-icon');
                    const track = container.querySelector('.voice-waveform-track');
                    const bars = container.querySelectorAll('.voice-wave-bar');
                    const currTimer = container.querySelector('.voice-timer-current');
                    const totalTimer = container.querySelector('.voice-timer-total');
                    const btnRate = container.querySelector('.btn-voice-rate');

                    if (!audioSrc || !btnToggle) return;

                    // Create or get native audio element
                    let audio = container.querySelector('.voice-native-audio');
                    if (!audio) {
                        audio = document.createElement('audio');
                        audio.className = 'voice-native-audio hidden';
                        audio.preload = 'metadata';
                        container.appendChild(audio);
                    }

                    // Convert safe data URI to a native in-memory Blob URL for HTML5 Audio.
                    let audioLoadPromise = null;
                    let resolvedUrl = '';
                    if (audioSrc.startsWith('data:')) {
                        const blob = dataUriToBlob(audioSrc);
                        if (blob) {
                            resolvedUrl = URL.createObjectURL(blob);
                        }
                    }
                    if (resolvedUrl) audio.src = resolvedUrl;

                    function ensureVoiceAudioLoaded() {
                        if (resolvedUrl) return Promise.resolve();
                        if (!audioLoadPromise) {
                            audioLoadPromise = getChatAttachmentDataUrl(audioSrc).then(dataUrl => {
                                const blob = dataUriToBlob(dataUrl);
                                if (!blob) throw new Error('تعذر تجهيز التسجيل الصوتي.');
                                resolvedUrl = URL.createObjectURL(blob);
                                audio.src = resolvedUrl;
                            }).catch(error => {
                                audioLoadPromise = null;
                                throw error;
                            });
                        }
                        return audioLoadPromise;
                    }

                    let isPlayingThis = false;

                    function resetThisUI() {
                        isPlayingThis = false;
                        if (playIcon) playIcon.textContent = 'play_arrow';
                        if (currTimer) currTimer.textContent = '00:00';
                        bars.forEach(bar => { bar.style.opacity = '0.35'; });
                    }

                    function updateProgress(currSec, durSec) {
                        const cur = Math.max(0, currSec || 0);
                        const dur = Math.max(1, durSec || 1);
                        const ratio = Math.max(0, Math.min(1, cur / dur));
                        if (currTimer) currTimer.textContent = formatTimer(Math.floor(cur));
                        const activeCount = Math.floor(ratio * bars.length);
                        bars.forEach((bar, idx) => {
                            bar.style.opacity = idx <= activeCount ? '1' : '0.35';
                        });
                    }

                    btnToggle.onclick = async function (e) {
                        e.preventDefault();
                        e.stopPropagation();

                        try {
                            await ensureVoiceAudioLoaded();
                        } catch (error) {
                            if (window.showToast) window.showToast(error.message || 'تعذر تحميل التسجيل الصوتي.', 'error');
                            return;
                        }

                        if (isPlayingThis) {
                            stopAllAudios();
                            resetThisUI();
                            return;
                        }

                        stopAllAudios();
                        isPlayingThis = true;
                        if (playIcon) playIcon.textContent = 'pause';

                        // 1. Try standard HTML5 Audio via blob URL
                        try {
                            currentPlayingAudio = audio;
                            await audio.play();
                        } catch (html5Err) {
                            console.warn('HTML5 Audio blob play rejected, trying direct data URI:', html5Err);
                            try {
                                if (resolvedUrl) {
                                    audio.src = resolvedUrl;
                                    await audio.play();
                                    return;
                                }
                            } catch (rawErr) {
                                console.warn('Direct data URI play rejected:', rawErr);
                            }

                            // 2. Bulletproof Fallback via Web Audio API
                            const success = await playViaWebAudio(
                                audioSrc,
                                (elapsed, duration) => updateProgress(elapsed, duration),
                                () => resetThisUI()
                            );
                            if (!success) {
                                resetThisUI();
                                if (window.showToast) window.showToast('تعذر تشغيل التسجيل الصوتي على هذا الجهاز.', 'error');
                            }
                        }
                    };

                    audio.ontimeupdate = function () {
                        if (isPlayingThis && audio.duration) {
                            updateProgress(audio.currentTime, audio.duration);
                        }
                    };

                    audio.onended = function () {
                        resetThisUI();
                        if (currentPlayingAudio === audio) currentPlayingAudio = null;
                    };

                    audio.onpause = function () {
                        if (playIcon && isPlayingThis && !activeWebAudioSource) {
                            playIcon.textContent = 'play_arrow';
                            isPlayingThis = false;
                        }
                    };

                    audio.onloadedmetadata = function () {
                        if (audio.duration && !isNaN(audio.duration) && isFinite(audio.duration)) {
                            if (totalTimer) totalTimer.textContent = formatTimer(Math.floor(audio.duration));
                        }
                    };

                    if (track) {
                        track.onclick = function (e) {
                            e.stopPropagation();
                            if (!audio.duration || isNaN(audio.duration)) return;
                            const rect = track.getBoundingClientRect();
                            const clickX = e.clientX - rect.left;
                            const isRtl = document.dir === 'rtl' || getComputedStyle(track).direction === 'rtl';
                            const ratio = Math.max(0, Math.min(1, isRtl ? (1 - (clickX / rect.width)) : (clickX / rect.width)));
                            audio.currentTime = ratio * audio.duration;
                            updateProgress(audio.currentTime, audio.duration);
                        };
                    }

                    if (btnRate) {
                        const rates = [1, 1.5, 2];
                        let rateIdx = 0;
                        btnRate.onclick = function (e) {
                            e.preventDefault();
                            e.stopPropagation();
                            rateIdx = (rateIdx + 1) % rates.length;
                            const nextRate = rates[rateIdx];
                            audio.playbackRate = nextRate;
                            btnRate.textContent = `${nextRate}x`;
                        };
                    }
                }

                function initAllVoicePlayers() {
                    document.querySelectorAll('[data-voice-player="true"]:not([data-voice-initialized])').forEach(el => {
                        el.setAttribute('data-voice-initialized', 'true');
                        initVoicePlayer(el);
                    });
                }

                initAllVoicePlayers();
                loadChatAttachmentMedia(scrollContainer || document);

                // 🌟 Send Message Function (Supports Multiline, Multiple Images, Audio)
                async function sendMessage({ text = '', file = null, files = null, type = 'text', duration = null } = {}) {
                    const filesToSend = files && files.length > 0 ? files : (file ? [file] : []);
                    if (!text.trim() && filesToSend.length === 0) return;
                    if (isSendingMessage) return;
                    isSendingMessage = true;
                    if (window.__chatPollInterval) {
                        clearTimeout(window.__chatPollInterval);
                        window.__chatPollInterval = null;
                    }
                    if (btnSend) btnSend.disabled = true;

                    try {
                        if (!convId) {
                            const startResponse = await fetch('/api/v1/chat/conversations', {
                                method: 'POST',
                                headers: { ...getChatApiHeaders(), 'Content-Type': 'application/json' },
                                credentials: 'omit',
                                body: JSON.stringify({}),
                            });
                            const startData = await startResponse.json().catch(() => ({}));
                            if (!startResponse.ok || !startData.success || !startData.data?.id) {
                                throw new Error(startData.message || 'تعذر فتح محادثة العيادة.');
                            }
                            convId = startData.data.id;
                        }

                        const headers = getChatApiHeaders();
                        headers['Content-Type'] = 'application/json';
                        const payload = {
                            message: text.trim() || null,
                            type,
                            duration: duration || null,
                        };
                        if (filesToSend.length > 0) {
                            payload.attachments = await Promise.all(filesToSend.map(async (attachment, index) => ({
                                data: await fileToBase64(attachment),
                                name: attachment.name || (type === 'voice' ? `voice-note-${Date.now()}-${index + 1}.webm` : `attachment-${index + 1}`),
                                size: `${Math.ceil((attachment.size || 0) / 1024)} KB`,
                            })));
                        }

                        const response = await fetch(`/api/v1/chat/conversations/${encodeURIComponent(convId)}/messages`, {
                            method: 'POST',
                            headers,
                            credentials: 'omit',
                            body: JSON.stringify(payload)
                        });
                        const data = await response.json().catch(() => ({}));
                        if (!response.ok || !data.success) {
                            let errorMsg = data.message || 'تعذر إرسال الرسالة.';
                            if (data.errors && typeof data.errors === 'object') {
                                const firstKey = Object.keys(data.errors)[0];
                                if (firstKey && data.errors[firstKey] && data.errors[firstKey][0]) {
                                    errorMsg = data.errors[firstKey][0];
                                }
                            }
                            throw new Error(errorMsg);
                        }

                        const apiMessages = Array.isArray(data.messages)
                            ? data.messages
                            : (data.data?.messages || (data.data ? [data.data] : []));
                        const uiMessages = apiMessages.map(msg => ({
                            id: msg.id,
                            sender: msg.sender_type === 'patient' ? 'patient' : 'clinic',
                            text: msg.message,
                            type: msg.type,
                            filename: msg.file_name,
                            filesize: msg.file_size,
                            duration: msg.duration,
                            attachment_url: msg.attachment_url,
                            time: msg.created_at ? new Date(msg.created_at).toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' }) : 'الآن',
                        }));

                        if (uiMessages.length > 0) {
                            uiMessages.forEach(msg => {
                                if (msg.id && msg.id > lastMessageId) lastMessageId = msg.id;
                                appendMessage(msg);
                            });
                        } else {
                            appendMessage({ text, type, duration });
                        }

                        // Reset input and clear media tray
                        if (filesToSend.length > 0) {
                            selectedAttachmentFiles = [];
                            updateMediaTrayUI();
                            if (directDocInput) directDocInput.value = '';
                        }
                        if (chatInput && type !== 'sticker') {
                            chatInput.value = '';
                            chatInput.style.height = 'auto';
                            chatInput.scrollTop = 0;
                            chatInput.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                    } catch (error) {
                        if (window.showToast) window.showToast(error.message || 'تعذر إرسال الرسالة.', 'error');
                        return false;
                    } finally {
                        isSendingMessage = false;
                        if (btnSend) btnSend.disabled = false;
                        updateSendButtonMode();
                        scheduleChatPolling(5000);
                        scheduleChatAttachmentLoad(250);
                    }
                }

                function sendTextMessage() {
                    if (selectedAttachmentFiles.length > 0) {
                        const caption = chatInput ? chatInput.value.trim() : '';
                        sendMessage({ files: selectedAttachmentFiles, text: caption, type: 'attachment' });
                    } else if (chatInput && chatInput.value.trim()) {
                        sendMessage({ text: chatInput.value.trim(), type: 'text' });
                    }
                }

                if (btnSend) btnSend.onclick = () => {
                    if (chatInput?.value.trim() || selectedAttachmentFiles.length > 0) {
                        sendTextMessage();
                    } else {
                        startRecording();
                    }
                };
                updateSendButtonMode();

                // 🌟 Append Dynamic Message Bubble
                function appendMessage(message, fromClinic = false) {
                    if (message.id && document.getElementById(`patient-msg-${message.id}`)) {
                        return;
                    }
                    const isPatient = !fromClinic && message.sender !== 'clinic' && message.sender !== 'staff' && message.sender !== 'doctor';
                    const row = document.createElement('div');
                    if (message.id) row.id = `patient-msg-${message.id}`;
                    row.className = `flex items-end ${isPatient ? 'justify-start mr-auto' : 'justify-end ml-auto'} gap-2 max-w-[88%] select-none animate-fadeIn`;

                    if (!isPatient) {
                        const clinicAvatar = document.createElement('div');
                        clinicAvatar.className = 'w-7 h-7 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20 text-xs shadow-2xs mb-0.5';
                        clinicAvatar.innerHTML = '<span class="material-symbols-outlined text-[15px]">health_and_safety</span>';
                        row.appendChild(clinicAvatar);
                    }

                    const bubble = document.createElement('div');
                    bubble.className = isPatient
                        ? 'bg-gradient-to-r from-[#0084FF] via-[#0091FF] to-[#00A3FF] text-white p-3 rounded-2xl rounded-bl-xs shadow-xs shadow-blue-500/20 space-y-2 min-w-0 max-w-full'
                        : 'bg-[#F0F2F5] dark:bg-[#3A3B3C] text-slate-900 dark:text-slate-100 p-3 rounded-2xl rounded-br-xs border border-clinic-border/40 shadow-2xs space-y-2 min-w-0 max-w-full';

                    const attachmentUrl = message.attachment_url || message.url;

                    if (message.type === 'sticker' && message.text) {
                        const sticker = document.createElement('div');
                        sticker.className = 'text-5xl leading-none text-center py-1';
                        sticker.setAttribute('role', 'img');
                        sticker.setAttribute('aria-label', 'ملصق');
                        sticker.textContent = message.text;
                        bubble.appendChild(sticker);
                    } else if (message.type === 'voice' && attachmentUrl) {
                        const formattedTotal = message.duration ? formatTimer(parseInt(message.duration, 10)) : '00:00';
                        const playerWrapper = document.createElement('div');
                        playerWrapper.className = 'custom-voice-player flex items-center gap-2.5 py-1 min-w-[210px] max-w-full';
                        playerWrapper.setAttribute('data-voice-player', 'true');
                        playerWrapper.setAttribute('data-audio-src', attachmentUrl);

                        playerWrapper.innerHTML = `
                            <button type="button" class="btn-voice-toggle w-9 h-9 rounded-full flex items-center justify-center shrink-0 transition-transform active:scale-90 cursor-pointer shadow-xs ${isPatient ? 'bg-white text-[#0084FF] hover:bg-white/95' : 'bg-[#0084FF] text-white hover:bg-blue-600'}" title="تشغيل التسجيل">
                                <span class="material-symbols-outlined text-[20px] voice-play-icon">play_arrow</span>
                            </button>
                            <div class="flex-1 flex flex-col justify-center gap-1 min-w-0">
                                <div class="voice-waveform-track flex items-center gap-0.5 h-5 cursor-pointer select-none py-0.5" title="انقر للتقديم أو التأخير">
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 30%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 55%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 90%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 40%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 75%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 100%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 45%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 80%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 60%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 95%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 35%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 70%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 85%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 50%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 100%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 65%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 40%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 80%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 55%"></span>
                                    <span class="voice-wave-bar flex-1 rounded-full bg-current opacity-35 transition-all" style="height: 30%"></span>
                                </div>
                                <div class="flex items-center justify-between text-[9.5px] font-mono opacity-85">
                                    <span class="voice-timer-current">00:00</span>
                                    <div class="flex items-center gap-1.5">
                                        <span class="voice-timer-total">${formattedTotal}</span>
                                        <button type="button" class="btn-voice-rate px-1.5 py-0.5 rounded-md bg-black/10 dark:bg-white/10 font-bold hover:bg-black/20 transition-colors" title="سرعة التشغيل">1x</button>
                                    </div>
                                </div>
                            </div>
                        `;
                        bubble.appendChild(playerWrapper);
                        initVoicePlayer(playerWrapper);
                    } else if (attachmentUrl) {
                        const filename = message.filename || '';
                        const isVideo = message.type === 'video' || /\.(mp4|webm|mov|3gp|mkv)$/i.test(filename) || (attachmentUrl && attachmentUrl.startsWith('data:video/'));
                        const isImage = /\.(jpe?g|png|gif|webp|svg)$/i.test(filename) || (attachmentUrl && attachmentUrl.startsWith('data:image/'));
                        const isPdf = /\.pdf$/i.test(filename) || (attachmentUrl && attachmentUrl.includes('.pdf'));
                        const isDoc = /\.(doc|docx)$/i.test(filename);
                        const isXls = /\.(xls|xlsx)$/i.test(filename);

                        if (isVideo) {
                            const videoBox = document.createElement('div');
                            videoBox.className = 'relative rounded-2xl overflow-hidden max-w-full bg-black/80 my-1 shadow-xs border border-white/10';
                            videoBox.innerHTML = `<video controls playsinline preload="metadata" class="max-h-72 w-full rounded-2xl object-contain"></video>`;
                            videoBox.firstElementChild.dataset.chatAttachmentSrc = attachmentUrl;
                            bubble.appendChild(videoBox);
                        } else if (isImage) {
                            const imgCard = document.createElement('div');
                            imgCard.className = 'relative group rounded-xl overflow-hidden border border-white/20 cursor-pointer max-w-full bg-black/10';
                            imgCard.onclick = () => {
                                window.openChatLightbox && window.openChatLightbox(attachmentUrl, filename || 'صورة طبية', message.text || '', message.time || '');
                            };
                            const img = document.createElement('img');
                            img.dataset.chatAttachmentSrc = attachmentUrl;
                            img.alt = filename || 'صورة طبية';
                            img.loading = 'lazy';
                            img.className = 'max-w-full rounded-xl max-h-56 object-cover transition-transform duration-200 group-hover:scale-102';
                            imgCard.appendChild(img);

                            const zoomBadge = document.createElement('span');
                            zoomBadge.className = 'absolute bottom-2 left-2 w-6 h-6 rounded-lg bg-black/50 text-white flex items-center justify-center opacity-80 group-hover:opacity-100 transition-opacity';
                            zoomBadge.innerHTML = '<span class="material-symbols-outlined text-[15px]">zoom_in</span>';
                            imgCard.appendChild(zoomBadge);

                            bubble.appendChild(imgCard);
                        } else {
                            const docCard = document.createElement('div');
                            docCard.className = `chat-doc-card ${isPatient ? 'bg-white/20 hover:bg-white/25 text-white' : 'bg-clinic-card hover:bg-clinic-primary/10 text-clinic-text'} p-3 rounded-2xl flex items-center justify-between gap-3 border border-current/15 transition-all active:scale-98 cursor-pointer shadow-xs`;
                            docCard.onclick = () => {
                                window.downloadFileDirectly && window.downloadFileDirectly(attachmentUrl, filename || 'medical-document.pdf');
                            };
                            const badgeColor = isPdf ? 'bg-rose-500 text-white' : (isDoc ? 'bg-blue-600 text-white' : (isXls ? 'bg-emerald-600 text-white' : 'bg-clinic-primary text-white'));
                            const badgeText = isPdf ? 'PDF' : (isDoc ? 'DOC' : (isXls ? 'XLS' : 'FILE'));
                            const badgeIcon = isPdf ? 'picture_as_pdf' : 'description';
                            const badge = document.createElement('div');
                            badge.className = `w-10 h-10 rounded-xl ${badgeColor} flex flex-col items-center justify-center shrink-0 shadow-2xs`;
                            const badgeLabel = document.createElement('span');
                            badgeLabel.className = 'text-[9px] font-black uppercase tracking-wider leading-none';
                            badgeLabel.textContent = badgeText;
                            const badgeSymbol = document.createElement('span');
                            badgeSymbol.className = 'material-symbols-outlined text-[14px] mt-0.5';
                            badgeSymbol.textContent = badgeIcon;
                            badge.append(badgeLabel, badgeSymbol);

                            const details = document.createElement('span');
                            details.className = 'min-w-0 text-right flex-1';
                            const fileNameLabel = document.createElement('span');
                            fileNameLabel.className = 'text-xs font-bold block truncate max-w-[190px]';
                            fileNameLabel.textContent = filename || 'مستند طبي';
                            const fileMeta = document.createElement('span');
                            fileMeta.dir = 'ltr';
                            fileMeta.className = 'text-[9.5px] font-mono opacity-80 block text-right mt-0.5';
                            fileMeta.textContent = `${message.filesize || ''} • انقر للتنزيل`;
                            details.append(fileNameLabel, fileMeta);

                            const downloadButton = document.createElement('button');
                            downloadButton.type = 'button';
                            downloadButton.className = `w-8 h-8 rounded-xl ${isPatient ? 'bg-white/25 hover:bg-white/35 text-white' : 'bg-clinic-primary text-white hover:bg-clinic-primary-hover'} flex items-center justify-center shrink-0 transition-colors cursor-pointer shadow-2xs`;
                            downloadButton.title = 'تنزيل المستند';
                            const downloadIcon = document.createElement('span');
                            downloadIcon.className = 'material-symbols-outlined text-[17px]';
                            downloadIcon.textContent = 'download';
                            downloadButton.appendChild(downloadIcon);
                            docCard.append(badge, details, downloadButton);
                            bubble.appendChild(docCard);
                        }
                    }

                    if (message.text && message.type !== 'sticker') {
                        const text = document.createElement('p');
                        text.className = `text-xs font-medium leading-relaxed whitespace-pre-wrap break-words ${isPatient ? 'text-white' : 'text-slate-800 dark:text-slate-100'}`;
                        text.textContent = message.text;
                        bubble.appendChild(text);
                    }

                    const time = document.createElement('div');
                    time.className = `flex items-center justify-between gap-2 text-[9px] ${isPatient ? 'text-white/80' : 'text-clinic-muted'} font-mono`;
                    time.innerHTML = `
                        <span>${message.time || (new Date().toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' }))}</span>
                        ${isPatient ? '<span class="inline-flex items-center gap-0.5" title="تم التسليم"><span class="material-symbols-outlined text-[13px] text-white">done_all</span></span>' : ''}
                    `;
                    bubble.appendChild(time);

                    row.appendChild(bubble);
                    if (messagesStream) messagesStream.appendChild(row);
                    loadChatAttachmentMedia(row);
                    scrollToBottom(!fromClinic);
                }

                // Poll sequentially. NativePHP classic mode can take several
                // seconds per request; setInterval caused overlapping requests
                // to queue ahead of user sends on Android.
                let chatPollInFlight = false;

                function scheduleChatPolling(delay = 20000) {
                    if (!document.getElementById('chat-screen-root')) return;
                    if (window.__chatPollInterval) clearTimeout(window.__chatPollInterval);
                    window.__chatPollInterval = setTimeout(() => {
                        window.__chatPollInterval = null;
                        pollNewMessages();
                    }, delay);
                }

                // 🌟 Incremental Polling for New Messages
                async function pollNewMessages() {
                    if (!document.getElementById('chat-screen-root') || !convId) return;
                    if (chatPollInFlight || isSendingMessage || document.visibilityState === 'hidden') {
                        scheduleChatPolling(document.visibilityState === 'hidden' ? 30000 : 5000);
                        return;
                    }
                    chatPollInFlight = true;
                    try {
                        const url = `{{ route('mobile.telehealth.chat.messages') }}?conversation_id=${convId}&after_id=${lastMessageId}`;
                        const res = await fetch(url, {
                            headers: getChatHeaders(),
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
                        // Silently ignore temporary network glitches
                    } finally {
                        chatPollInFlight = false;
                        scheduleChatPolling(document.visibilityState === 'hidden' ? 30000 : 15000);
                    }
                }

                scheduleChatPolling(20000);

                // 🌟 Real-time WebSocket / Echo Integration
                function initPatientEcho() {
                    if (!window.Echo || !convId) return;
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
                                            attachment_url: data.message.attachment_path ? '/mobile/telehealth/chat/attachments/' + data.message.id + '?inline=1' : null,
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
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initLiveChatScreen);
            } else {
                initLiveChatScreen();
            }
            document.addEventListener('mobile:navigated', initLiveChatScreen);
        })();
    </script>
</x-mobile.layout>
