<x-mobile.layout :activeTab="'chat'">
    <x-slot:title>{{ __('mobile.telehealth.chat.title', ['doctor' => $data['doctor_name'] ?? __('mobile.telehealth.doctor_fallback')]) }}</x-slot:title>

    <div class="h-full min-h-0 flex flex-col select-none relative overflow-hidden bg-clinic-bg" id="chat-screen-root" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <!-- 🔹 1. الهيدر الموحد للمحادثة (بدون أزرار اتصال صوتي أو فيديو) -->
        <x-mobile.telehealth.chat.chat-header
            :avatar="$data['avatar'] ?? asset('images/default-doctor.svg')"
            :doctorName="$data['doctor_name'] ?? __('mobile.telehealth.doctor_fallback')"
            :statusText="$data['status_text'] ?? null"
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
                <span>{{ __('mobile.telehealth.chat.faq_btn') }}</span>
            </a>
            <button type="button"
                    data-on-click="window.clearPatientChat && window.clearPatientChat()"
                    class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-clinic-bg-subtle hover:bg-rose-500/10 text-clinic-text hover:text-rose-500 border border-clinic-border transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[16px] text-rose-500">delete_sweep</span>
                <span>{{ __('mobile.telehealth.chat.clear_btn') }}</span>
            </button>
            <button type="button"
                    data-on-click="window.openClinicDetailsSheet && window.openClinicDetailsSheet()"
                    class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text hover:text-[#0084FF] border border-clinic-border transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary">info</span>
                <span>{{ __('mobile.telehealth.chat.clinic_info_btn') }}</span>
            </button>
        </div>

        <!-- 🔹 4. منطقة عرض الرسائل والفقاعات -->
        <div id="chat-scroll-container" class="flex-1 min-h-0 w-full overflow-y-auto overscroll-contain hide-scrollbar p-4 space-y-3.5 pb-6 text-start">
            <!-- شارة تاريخ وتشفير المحادثة -->
            <div class="text-center my-2">
                <span class="text-[9px] font-bold text-clinic-muted bg-clinic-bg-subtle px-3 py-1 rounded-full border border-clinic-border inline-flex items-center gap-1.5 shadow-2xs">
                    <span class="material-symbols-outlined text-[12px] text-[#0084FF]">chat</span>
                    <span>{{ __('mobile.telehealth.chat.history_badge') }}</span>
                </span>
            </div>

            <!-- قائمة الرسائل المبدئية -->
            @forelse ($data['messages'] as $msg)
                <x-mobile.telehealth.chat.message-bubble :msg="$msg" />
            @empty
                <p id="chat-empty-note" class="text-center text-xs text-clinic-muted py-8">{{ __('mobile.telehealth.chat.no_messages') }}</p>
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

    @include('mobile.partials.chat-media-cache')
    @include('mobile.partials.voice-enhance')

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            let mediaRecorder = null;
            let recordingChunks = [];
            let recordingTimerInterval = null;
            let recordingSeconds = 0;
            let isDiscardingRecording = false;
            let isSendingMessage = false;
            let selectedAttachmentFiles = [];
            let convId = @json($data['conversation_id'] ?? null);
            const CHAT_I18N = {
                locale: @json(app()->getLocale() === 'ar' ? 'ar-EG-u-nu-latn' : 'en-US'),
                sendTitle: @json(__('mobile.telehealth.chat.send_title')),
                recordVoiceTitle: @json(__('mobile.telehealth.chat.record_voice_title')),
                fileUrlUnavailable: @json(__('mobile.telehealth.chat.file_url_unavailable')),
                attachmentLoadFailed: @json(__('mobile.telehealth.chat.attachment_load_failed')),
                attachmentPreviewFailed: @json(__('mobile.telehealth.chat.attachment_preview_failed')),
                medicalImage: @json(__('mobile.telehealth.chat.medical_image')),
                imageLabel: @json(__('mobile.telehealth.chat.image_label')),
                videoLabel: @json(__('mobile.telehealth.chat.video_label')),
                imageLoadFailed: @json(__('mobile.telehealth.chat.image_load_failed')),
                imagePlaceholderLoading: @json(__('mobile.telehealth.chat.image_placeholder_loading')),
                imagePlaceholderError: @json(__('mobile.telehealth.chat.image_placeholder_error')),
                downloadingDoc: @json(__('mobile.telehealth.chat.downloading_doc')),
                serverDownloadErrorTemplate: @json(__('mobile.telehealth.chat.server_download_error', ['status' => '__STATUS__'])),
                downloadPrepError: @json(__('mobile.telehealth.chat.download_prep_error')),
                downloadSuccess: @json(__('mobile.telehealth.chat.download_success')),
                downloadError: @json(__('mobile.telehealth.chat.download_error')),
                voiceUnsupported: @json(__('mobile.telehealth.chat.voice_unsupported')),
                micPermissionDenied: @json(__('mobile.telehealth.chat.mic_permission_denied')),
                micOpenError: @json(__('mobile.telehealth.chat.mic_open_error')),
                recordingCancelled: @json(__('mobile.telehealth.chat.recording_cancelled')),
                voicePrepError: @json(__('mobile.telehealth.chat.voice_prep_error')),
                voiceLoadError: @json(__('mobile.telehealth.chat.voice_load_error')),
                voicePlayError: @json(__('mobile.telehealth.chat.voice_play_error')),
                now: @json(__('mobile.telehealth.chat.now')),
                sendError: @json(__('mobile.telehealth.chat.send_error')),
                stickerAria: @json(__('mobile.telehealth.chat.sticker_aria')),
                playVoiceTitle: @json(__('mobile.telehealth.chat.play_voice_title')),
                seekVoiceTitle: @json(__('mobile.telehealth.chat.seek_voice_title')),
                rateVoiceTitle: @json(__('mobile.telehealth.chat.rate_voice_title')),
                medicalDoc: @json(__('mobile.telehealth.chat.medical_doc')),
                tapToDownload: @json(__('mobile.telehealth.chat.tap_to_download')),
                downloadDocTitle: @json(__('mobile.telehealth.chat.download_doc_title')),
                deliveredTitle: @json(__('mobile.telehealth.chat.delivered_title')),
                sendingTitle: @json(__('mobile.telehealth.chat.sending_title')),
                sentTitle: @json(__('mobile.telehealth.chat.sent_title')),
                readTitle: @json(__('mobile.telehealth.chat.read_title')),
            };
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

                // Attachment Menu & Inputs
                const btnFiles = document.getElementById('btn-open-files');
                const attachmentMenu = document.getElementById('chat-attachment-menu');
                const btnMenuGallery = document.getElementById('btn-menu-gallery');
                const btnMenuVideo = document.getElementById('btn-menu-video');
                const btnMenuDocs = document.getElementById('btn-menu-documents');
                const btnMenuCamera = document.getElementById('btn-menu-camera');

                const directImageInput = document.getElementById('direct-image-input');
                const directVideoInput = document.getElementById('direct-video-input');
                const directDocInput = document.getElementById('direct-doc-input');
                const directCameraInput = document.getElementById('direct-camera-input');

                const btnOpenStickers = document.getElementById('btn-open-stickers');
                const stickerPanel = document.getElementById('chat-sticker-panel');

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

                function scrollToBottom(force = false, instant = false) {
                    if (scrollContainer) {
                        const distanceFromBottom = scrollContainer.scrollHeight - scrollContainer.clientHeight - scrollContainer.scrollTop;
                        if (!force && distanceFromBottom > 120) return;
                        scrollContainer.scrollTo({
                            top: scrollContainer.scrollHeight,
                            behavior: instant ? 'instant' : 'smooth'
                        });
                    }
                }
                // Open on the latest message at once, not by scrolling down from the old ones.
                scrollToBottom(true, true);
                requestAnimationFrame(() => scrollToBottom(true, true));
                setTimeout(() => scrollToBottom(false, true), 300);

                function updateSendButtonMode() {
                    if (!btnSend || !btnSendIcon) return;
                    const canSend = Boolean(chatInput?.value.trim());
                    btnSendIcon.textContent = canSend ? 'send' : 'mic';
                    btnSendIcon.classList.toggle('-scale-x-100', canSend);
                    btnSend.title = canSend ? CHAT_I18N.sendTitle : CHAT_I18N.recordVoiceTitle;
                    btnSend.setAttribute('aria-label', btnSend.title);
                }

                function getDirectAttachmentUrl(rawUrl) {
                    if (!rawUrl) return '';
                    if (rawUrl.startsWith('blob:') || rawUrl.startsWith('data:')) {
                        return rawUrl;
                    }
                    try {
                        const safeUrl = new URL(rawUrl, window.location.href);
                        safeUrl.searchParams.set('inline', '1');
                        const authToken = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('patient_token') || localStorage.getItem('sanctum_token');
                        if (authToken && !safeUrl.searchParams.has('token')) {
                            safeUrl.searchParams.set('token', authToken);
                        }
                        const metaClinic = document.querySelector('meta[name="clinic-id"]')?.getAttribute('content');
                        const clinicId = metaClinic || localStorage.getItem('myclinic_clinic_id') || sessionStorage.getItem('myclinic_clinic_id');
                        if (clinicId && !safeUrl.searchParams.has('clinic_id')) {
                            safeUrl.searchParams.set('clinic_id', clinicId);
                        }
                        return safeUrl.toString();
                    } catch (e) {
                        return rawUrl;
                    }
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
                async function getChatAttachmentDataUrl(url, meta = {}) {
                    if (!url) throw new Error(CHAT_I18N.fileUrlUnavailable);
                    if (url.startsWith('data:') || url.startsWith('blob:')) return url;
                    if (chatAttachmentDataCache.has(url)) return chatAttachmentDataCache.get(url);

                    const msgId = meta.messageId || window.MyClinicChatMedia?.extractMessageId(url);
                    const rowEl = meta.row || (msgId ? document.getElementById(`patient-msg-${msgId}`) : null);
                    const sender = meta.sender || rowEl?.dataset?.chatSender || '';
                    const isPurged = meta.isPurged ?? (rowEl?.dataset?.chatPurged === 'true');
                    const isRecipient = sender !== '' && sender !== 'patient';
                    const confirmUrl = msgId ? `/mobile/telehealth/chat/attachments/${encodeURIComponent(msgId)}/confirm-download` : null;

                    const request = window.MyClinicChatMedia
                        ? window.MyClinicChatMedia.fetchAndCache({
                            url,
                            messageId: msgId,
                            headers: getChatHeaders(),
                            credentials: 'same-origin',
                            confirmUrl,
                            isRecipient,
                            isPurged,
                        })
                        : (async () => {
                            const safeUrl = new URL(url, window.location.href);
                            safeUrl.searchParams.set('format', 'json');
                            const response = await fetch(safeUrl.toString(), {
                                headers: getChatHeaders(),
                                credentials: 'same-origin',
                            });
                            const data = await response.json().catch(() => ({}));
                            if (response.status === 413 && data.raw) {
                                const raw = await fetch(new URL(url, window.location.href).toString(), { headers: getChatHeaders(), credentials: 'same-origin' });
                                if (raw.ok) return URL.createObjectURL(await raw.blob());
                            }
                            if (!response.ok || !data.success || !data.data_url) {
                                throw new Error(data.message || CHAT_I18N.attachmentLoadFailed);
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
                    if (element.src && element.src.startsWith('blob:') && (element.naturalWidth > 0 || element.duration > 0)) {
                        element.dataset.chatAttachmentReady = 'true';
                        return;
                    }
                    element.dataset.chatAttachmentQueued = 'false';
                    element.dataset.chatAttachmentLoading = 'true';
                    try {
                        const dataUrl = await getChatAttachmentDataUrl(element.dataset.chatAttachmentSrc);
                        const blob = dataUriToBlob(dataUrl);
                        if (!blob) throw new Error(CHAT_I18N.attachmentPreviewFailed);
                        const objectUrl = URL.createObjectURL(blob);
                        element.dataset.chatAttachmentObjectUrl = objectUrl;
                        element.dataset.chatAttachmentReady = 'true';
                        element.src = objectUrl;
                        element.classList.remove('opacity-0');
                        const skeleton = element.parentElement?.querySelector('.chat-img-skeleton');
                        if (skeleton) skeleton.remove();
                        if (typeof element.load === 'function') element.load();
                    } catch (error) {
                        element.dataset.chatAttachmentLoading = 'false';
                        console.error('Chat attachment preview failed:', error);
                    }
                }

                function loadChatAttachmentMedia(root = document) {
                    root.querySelectorAll('[data-chat-attachment-src]').forEach(element => {
                        if (element.dataset.chatAttachmentLoading === 'true' || element.dataset.chatAttachmentReady === 'true') return;
                        loadChatAttachmentElement(element);
                    });
                }

                chatInput?.addEventListener('focus', () => {
                    if (chatAttachmentLoadTimer) clearTimeout(chatAttachmentLoadTimer);
                    chatAttachmentLoadTimer = null;
                });
                chatInput?.addEventListener('input', () => {
                    updateSendButtonMode();
                    if (chatInput.value.trim()) {
                        if (chatAttachmentLoadTimer) clearTimeout(chatAttachmentLoadTimer);
                        chatAttachmentLoadTimer = null;
                    } else {
                        scheduleChatAttachmentLoad();
                    }
                });
                chatInput?.addEventListener('blur', () => scheduleChatAttachmentLoad());

                (scrollContainer || messagesStream)?.addEventListener('click', event => {
                    const target = event.target instanceof Element ? event.target : event.target?.parentElement;
                    const imageCard = target?.closest('[data-chat-lightbox-url]');
                    if (imageCard) {
                        const existingImg = imageCard.querySelector('img');
                        const activeSrc = existingImg?.src && (existingImg.src.startsWith('blob:') || existingImg.src.startsWith('data:')) ? existingImg.src : null;
                        const targetUrl = activeSrc || imageCard.dataset.chatLightboxUrl;
                        window.openChatLightbox?.(
                            targetUrl,
                            imageCard.dataset.chatLightboxTitle || CHAT_I18N.medicalImage,
                            imageCard.dataset.chatLightboxCaption || '',
                            imageCard.dataset.chatLightboxTime || ''
                        );
                        return;
                    }

                    const videoCard = target?.closest('.chat-video-card');
                    if (videoCard) {
                        const vid = videoCard.querySelector('video');
                        const overlay = videoCard.querySelector('.chat-video-play-overlay');
                        if (vid) {
                            if (vid.paused) {
                                if (currentPlayingAudio) {
                                    currentPlayingAudio.pause();
                                    currentPlayingAudio = null;
                                }
                                document.querySelectorAll('.chat-video-card video').forEach(v => {
                                    if (v !== vid && !v.paused) {
                                        v.pause();
                                        v.closest('.chat-video-card')?.querySelector('.chat-video-play-overlay')?.classList.remove('opacity-0', 'pointer-events-none');
                                    }
                                });
                                vid.play().then(() => {
                                    overlay?.classList.add('opacity-0', 'pointer-events-none');
                                    vid.controls = true;
                                }).catch(() => {});
                                vid.onended = () => {
                                    overlay?.classList.remove('opacity-0', 'pointer-events-none');
                                    vid.controls = false;
                                };
                            } else {
                                vid.pause();
                                overlay?.classList.remove('opacity-0', 'pointer-events-none');
                            }
                        }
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
                        return { kind: 'image', label: CHAT_I18N.imageLabel };
                    }
                    if (type.startsWith('video/') || ['mp4', 'webm', 'mov', '3gp', 'mkv', 'avi'].includes(ext)) {
                        return { kind: 'video', label: CHAT_I18N.videoLabel };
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

                // 🌟 Instant Attachment Sending (Direct from Dropdown Menu without Tray)
                function sendAttachmentsImmediately(files) {
                    if (!files || files.length === 0) return;
                    const fileList = Array.from(files).slice(0, 10);
                    const caption = chatInput ? chatInput.value.trim() : '';
                    if (chatInput) {
                        chatInput.value = '';
                        chatInput.style.height = 'auto';
                        chatInput.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                    updateSendButtonMode();
                    sendMessage({ files: fileList, text: caption, type: 'attachment' });
                }

                if (btnFiles && attachmentMenu) {
                    btnFiles.onclick = (e) => {
                        e.stopPropagation();
                        chatInput?.blur();
                        stickerPanel?.classList.add('hidden');
                        const isOpen = attachmentMenu.classList.toggle('hidden') === false;
                        btnFiles.setAttribute('aria-expanded', String(isOpen));
                    };

                    btnMenuGallery?.addEventListener('click', () => {
                        attachmentMenu.classList.add('hidden');
                        btnFiles.setAttribute('aria-expanded', 'false');
                        if (directImageInput) {
                            directImageInput.value = '';
                            directImageInput.click();
                        }
                    });

                    btnMenuVideo?.addEventListener('click', () => {
                        attachmentMenu.classList.add('hidden');
                        btnFiles.setAttribute('aria-expanded', 'false');
                        if (directVideoInput) {
                            directVideoInput.value = '';
                            directVideoInput.click();
                        }
                    });

                    btnMenuDocs?.addEventListener('click', () => {
                        attachmentMenu.classList.add('hidden');
                        btnFiles.setAttribute('aria-expanded', 'false');
                        if (directDocInput) {
                            directDocInput.value = '';
                            directDocInput.click();
                        }
                    });

                    btnMenuCamera?.addEventListener('click', () => {
                        attachmentMenu.classList.add('hidden');
                        btnFiles.setAttribute('aria-expanded', 'false');
                        if (directCameraInput) {
                            directCameraInput.value = '';
                            directCameraInput.click();
                        }
                    });

                    document.addEventListener('click', (e) => {
                        if (!attachmentMenu.contains(e.target) && !btnFiles.contains(e.target)) {
                            attachmentMenu.classList.add('hidden');
                            btnFiles.setAttribute('aria-expanded', 'false');
                        }
                    });
                }

                [directImageInput, directVideoInput, directDocInput, directCameraInput].forEach(input => {
                    if (!input) return;
                    input.onchange = () => {
                        const files = Array.from(input.files || []);
                        input.value = '';
                        if (files.length > 0) {
                            sendAttachmentsImmediately(files);
                        }
                    };
                });

                if (btnOpenStickers && stickerPanel) {
                    const grid = document.getElementById('chat-stickers-grid');
                    if (grid && grid.children.length === 0) {
                        const stickerData = {
                            faces: ["\u{1F60A}", "\u{1F60D}", "\u{1F970}", "\u{1F618}", "\u{1F602}", "\u{1F607}", "\u{1F929}", "\u{1F60B}", "\u{1F61C}", "\u{1F917}", "\u{1F914}", "\u{1F634}", "\u{1F60E}", "\u{1F973}", "\u{1F97A}", "\u{1F622}", "\u{1F62D}", "\u{1F637}", "\u{1F912}", "\u{1F915}"],
                            medical: ["\u{1FA7A}", "\u{1F48A}", "\u{1F489}", "\u{1FA79}", "\u{1FA78}", "\u{1F321}\u{FE0F}", "\u{1F9EC}", "\u{1F52C}", "\u{1F3E5}", "\u{1F691}", "\u{1F9B7}", "\u{1FAC0}", "\u{1FAC1}", "\u{1F9E0}", "\u{1F34F}", "\u{1F957}", "\u{1F95B}", "\u{1F4A7}"],
                            gestures: ["\u{1F44D}", "\u{1F44E}", "\u{1F44F}", "\u{1F64C}", "\u{1F64F}", "\u{1F91D}", "\u{270C}\u{FE0F}", "\u{1F44A}", "\u{1F44B}", "\u{1F44C}", "\u{1F4AA}"],
                            hearts: ["\u{2764}\u{FE0F}", "\u{1F496}", "\u{1F497}", "\u{1F493}", "\u{1F49E}", "\u{1F498}", "\u{1F48C}", "\u{1F494}", "\u{1F337}", "\u{1F338}", "\u{1F339}", "\u{2728}", "\u{2B50}", "\u{1F525}", "\u{1F4AF}"]
                        };
                        for (const [cat, items] of Object.entries(stickerData)) {
                            for (const s of items) {
                                const btn = document.createElement('button');
                                btn.type = 'button';
                                btn.className = 'chat-sticker-option h-9 w-full rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/15 flex items-center justify-center text-xl transition-transform active:scale-85 cursor-pointer';
                                btn.dataset.category = cat;
                                btn.dataset.sticker = s;
                                btn.textContent = s;
                                btn.onclick = () => {
                                    stickerPanel.classList.add('hidden');
                                    btnOpenStickers.setAttribute('aria-expanded', 'false');
                                    sendMessage({ text: s, type: 'sticker' });
                                };
                                grid.appendChild(btn);
                            }
                        }
                    }

                    btnOpenStickers.onclick = () => {
                        chatInput?.blur();
                        const isOpening = stickerPanel.classList.toggle('hidden') === false;
                        btnOpenStickers.setAttribute('aria-expanded', String(isOpening));
                    };

                    // Category tabs switching
                    const catTabs = stickerPanel.querySelectorAll('.sticker-cat-tab');
                    catTabs.forEach(tab => {
                        tab.onclick = () => {
                            catTabs.forEach(t => {
                                t.classList.remove('active', 'bg-[#0084FF]', 'text-white');
                                t.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted');
                            });
                            tab.classList.add('active', 'bg-[#0084FF]', 'text-white');
                            tab.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted');
                            const cat = tab.dataset.cat || 'all';
                            stickerPanel.querySelectorAll('.chat-sticker-option').forEach(btn => {
                                if (cat === 'all' || btn.dataset.category === cat) {
                                    btn.classList.remove('hidden');
                                } else {
                                    btn.classList.add('hidden');
                                }
                            });
                        };
                    });

                    // Parse emojis in sticker panel using Twemoji Messenger-style vector graphics
                    const parseStickersTwemoji = () => {
                        if (window.twemoji) {
                            try {
                                window.twemoji.parse(stickerPanel, { folder: 'svg', ext: '.svg' });
                            } catch (e) {
                                console.warn('Twemoji parse error:', e);
                            }
                        }
                    };
                    parseStickersTwemoji();
                    setTimeout(parseStickersTwemoji, 300);
                }

                // 🌟 Messenger Lightbox Handlers
                window.openChatLightbox = async function (url, title = CHAT_I18N.medicalImage, caption = '', time = '') {
                    if (!lightboxWrapper || !lightboxImg) return;
                    lightboxWrapper.classList.remove('hidden');
                    try {
                        let dataUrl = url;
                        if (!url || (!url.startsWith('blob:') && !url.startsWith('data:'))) {
                            dataUrl = await getChatAttachmentDataUrl(url);
                        }
                        lightboxImg.src = dataUrl;
                        if (lightboxDownload) {
                            lightboxDownload.href = dataUrl;
                            lightboxDownload.download = title || 'medical-image';
                        }
                    } catch (error) {
                        if (window.showToast) window.showToast(error.message || CHAT_I18N.imageLoadFailed, 'error');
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
                    if (window.showToast) window.showToast(CHAT_I18N.downloadingDoc, 'info');

                    try {
                        let blob = null;
                        if (url.startsWith('blob:')) {
                            const res = await fetch(url);
                            blob = await res.blob();
                        } else if (url.startsWith('data:')) {
                            blob = dataUriToBlob(url);
                        } else {
                            try {
                                const dataUrl = await getChatAttachmentDataUrl(url);
                                if (dataUrl.startsWith('data:')) {
                                    blob = dataUriToBlob(dataUrl);
                                } else if (dataUrl.startsWith('blob:')) {
                                    const res = await fetch(dataUrl);
                                    blob = await res.blob();
                                }
                            } catch (jsonErr) {
                                console.warn('JSON attachment fetch failed, falling back to direct stream:', jsonErr);
                            }

                            if (!blob) {
                                const safeUrl = new URL(url, window.location.href);
                                safeUrl.searchParams.delete('format');
                                safeUrl.searchParams.set('download', '1');
                                const binaryRes = await fetch(safeUrl.toString(), {
                                    headers: getChatHeaders(),
                                    credentials: 'same-origin'
                                });
                                if (!binaryRes.ok) throw new Error(CHAT_I18N.serverDownloadErrorTemplate.replace('__STATUS__', String(binaryRes.status)));
                                blob = await binaryRes.blob();
                            }
                        }

                        if (!blob) throw new Error(CHAT_I18N.downloadPrepError);

                        const downloadUrl = URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = downloadUrl;
                        a.download = filename || 'medical-document.pdf';
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);

                        if (downloadUrl.startsWith('blob:')) {
                            setTimeout(() => URL.revokeObjectURL(downloadUrl), 5000);
                        }
                        if (window.showToast) window.showToast(CHAT_I18N.downloadSuccess, 'success');
                    } catch (err) {
                        console.error('Direct download error:', err);
                        if (window.showToast) window.showToast(err.message || CHAT_I18N.downloadError, 'error');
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
                        if (window.showToast) window.showToast(CHAT_I18N.voiceUnsupported, 'error');
                        return;
                    }
                    try {
                        // Voice notes, not a live call: skip call processing (echo cancellation, noise suppression,
                        // auto volume). On Android it records through the call path, which sounds narrow and dull.
                        const stream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: false, noiseSuppression: false, autoGainControl: false, channelCount: 1 } })
                            .catch(() => navigator.mediaDevices.getUserMedia({ audio: true }))
                            .then(raw => window.DlinicVoice ? window.DlinicVoice.enhance(raw) : raw);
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
                            ? CHAT_I18N.micPermissionDenied
                            : CHAT_I18N.micOpenError;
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
                    if (window.showToast) window.showToast(CHAT_I18N.recordingCancelled, 'info');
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
                    // A note just sent plays from the local recording (a blob: URL) until the page reloads.
                    if (audioSrc.startsWith('blob:')) resolvedUrl = audioSrc;
                    if (resolvedUrl) audio.src = resolvedUrl;

                    function ensureVoiceAudioLoaded() {
                        if (resolvedUrl) return Promise.resolve();
                        if (!audioLoadPromise) {
                            audioLoadPromise = getChatAttachmentDataUrl(audioSrc).then(dataUrl => {
                                const blob = dataUriToBlob(dataUrl);
                                if (!blob) throw new Error(CHAT_I18N.voicePrepError);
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
                            if (window.showToast) window.showToast(error.message || CHAT_I18N.voiceLoadError, 'error');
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
                                if (window.showToast) window.showToast(CHAT_I18N.voicePlayError, 'error');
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
                if (window.twemoji && messagesStream) {
                    try {
                        window.twemoji.parse(messagesStream, { folder: 'svg', ext: '.svg' });
                    } catch (e) {}
                }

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
                    const optimisticTextId = text.trim() && filesToSend.length === 0
                        ? `local-text-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`
                        : null;
                    if (optimisticTextId) {
                        appendMessage({
                            id: optimisticTextId,
                            sender: 'patient',
                            text: text.trim(),
                            type,
                            time: CHAT_I18N.now,
                            is_optimistic: true,
                        });
                        scrollToBottom(true);
                    }

                    try {
                        const headers = getChatHeaders();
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

                        if (filesToSend.length > 0) {
                            filesToSend.forEach((file, index) => {
                                const isVoice = type === 'voice' || file.type.startsWith('audio/') || file.name.startsWith('voice-note-');
                                const isVid = !isVoice && (file.type.startsWith('video/') || /\.(mp4|webm|mov|3gp|mkv)$/i.test(file.name));
                                const localUrl = URL.createObjectURL(file);
                                appendMessage({
                                    id: 'local-' + Date.now() + '-' + index,
                                    sender: 'patient',
                                    text: index === 0 ? (text || null) : null,
                                    type: isVoice ? 'voice' : (isVid ? 'video' : 'attachment'),
                                    filename: file.name,
                                    filesize: formatFileSize(file.size),
                                    attachment_url: localUrl,
                                    duration: duration,
                                    is_optimistic: true,
                                    time: CHAT_I18N.now
                                });
                            });
                            scrollToBottom(true);
                        }

                        const response = await fetch('{{ route('mobile.telehealth.chat.send') }}', {
                            method: 'POST',
                            headers,
                            credentials: 'same-origin',
                            body: JSON.stringify(payload)
                        });
                        const data = await response.json().catch(() => ({}));
                        if (!response.ok || !data.success) {
                            let errorMsg = data.message || CHAT_I18N.sendError;
                            if (data.errors && typeof data.errors === 'object') {
                                const firstKey = Object.keys(data.errors)[0];
                                if (firstKey && data.errors[firstKey] && data.errors[firstKey][0]) {
                                    errorMsg = data.errors[firstKey][0];
                                }
                            }
                            throw new Error(errorMsg);
                        }

                        if (optimisticTextId) {
                            document.getElementById(`patient-msg-${optimisticTextId}`)?.remove();
                        }

                        const apiMessages = Array.isArray(data.messages)
                            ? data.messages
                            : (data.data?.messages || (data.data ? [data.data] : []));
                        const uiMessages = apiMessages.map(msg => ({
                            id: msg.id,
                            sender: (msg.sender_type ?? msg.sender) === 'patient' ? 'patient' : 'clinic',
                            text: msg.message ?? msg.text ?? '',
                            type: msg.type,
                            filename: msg.file_name ?? msg.filename,
                            filesize: msg.file_size ?? msg.filesize,
                            duration: msg.duration,
                            attachment_url: msg.attachment_url,
                            time: msg.created_at
                                ? new Date(msg.created_at).toLocaleTimeString(CHAT_I18N.locale, { hour: '2-digit', minute: '2-digit' })
                                : (msg.time || CHAT_I18N.now),
                        }));

                        if (uiMessages.length > 0) {
                            uiMessages.forEach((msg, idx) => {
                                if (msg.id && msg.id > lastMessageId) lastMessageId = msg.id;
                                if (msg.id && filesToSend[idx] && window.MyClinicChatMedia) {
                                    window.MyClinicChatMedia.cacheLocalFile(msg.id, filesToSend[idx], msg.attachment_url);
                                }
                                appendMessage(msg);
                            });
                        } else {
                            appendMessage({ text, type, duration });
                        }

                        // Reset input and clear files
                        if (filesToSend.length > 0) {
                            if (directDocInput) directDocInput.value = '';
                            if (directImageInput) directImageInput.value = '';
                            if (directVideoInput) directVideoInput.value = '';
                            if (directCameraInput) directCameraInput.value = '';
                        }
                        if (chatInput && type !== 'sticker') {
                            chatInput.value = '';
                            chatInput.style.height = 'auto';
                            chatInput.scrollTop = 0;
                            chatInput.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                    } catch (error) {
                        if (optimisticTextId) {
                            document.getElementById(`patient-msg-${optimisticTextId}`)?.remove();
                        }
                        if (window.showToast) window.showToast(error.message || CHAT_I18N.sendError, 'error');
                        return false;
                    } finally {
                        isSendingMessage = false;
                        if (btnSend) btnSend.disabled = false;
                        updateSendButtonMode();
                        scheduleChatPolling(5000);
                    }
                }

                function sendTextMessage() {
                    if (chatInput && chatInput.value.trim()) {
                        sendMessage({ text: chatInput.value.trim(), type: 'text' });
                    }
                }

                if (btnSend) btnSend.onclick = () => {
                    if (chatInput?.value.trim()) {
                        sendTextMessage();
                    } else {
                        startRecording();
                    }
                };
                updateSendButtonMode();

                // 🌟 Append Dynamic Message Bubble
                // "Delete chat" for the patient: clears it from their own view only. The clinic keeps
                // the whole conversation; new messages keep showing as usual.
                window.clearPatientChat = async function () {
                    const ok = window.appConfirm
                        ? await window.appConfirm(@json(__('mobile.telehealth.chat.clear_confirm')), { title: @json(__('mobile.telehealth.chat.clear_title')), confirmText: @json(__('mobile.telehealth.chat.clear_action')), danger: true })
                        : true;
                    if (!ok) return;
                    try {
                        const response = await fetch(@json(route('mobile.telehealth.chat.clear')), {
                            method: 'POST',
                            headers: { ...getChatHeaders(), 'Content-Type': 'application/json' },
                            credentials: 'same-origin',
                            body: '{}',
                        });
                        const data = await response.json().catch(() => ({}));
                        if (!response.ok || !data.success) throw new Error();
                        scrollContainer?.querySelectorAll('[data-chat-message-id]').forEach(row => row.remove());
                        const stream = document.getElementById('chat-messages-stream');
                        if (stream) stream.innerHTML = '';
                        if (!document.getElementById('chat-empty-note') && stream) {
                            const note = document.createElement('p');
                            note.id = 'chat-empty-note';
                            note.className = 'text-center text-xs text-clinic-muted py-8';
                            note.textContent = @json(__('mobile.telehealth.chat.no_messages'));
                            stream.before(note);
                        }
                        if (typeof window.showToast === 'function') window.showToast(@json(__('mobile.telehealth.chat.cleared')));
                    } catch (e) {
                        if (typeof window.showToast === 'function') window.showToast(@json(__('mobile.telehealth.chat.clear_failed')), 'error');
                    }
                };

                // Ticks on the patient's own messages: clock = sending, one = sent, two = the clinic read it.
                function chatTickHtml(message) {
                    const state = message.is_optimistic ? 'sending' : (message.is_read ? 'read' : 'sent');
                    const icon = state === 'sending' ? 'schedule' : (state === 'read' ? 'done_all' : 'done');
                    const title = state === 'sending' ? CHAT_I18N.sendingTitle : (state === 'read' ? CHAT_I18N.readTitle : CHAT_I18N.sentTitle);
                    return `<span class="chat-tick inline-flex items-center gap-0.5" data-read="${state === 'read'}" title="${title}"><span class="material-symbols-outlined text-[13px] ${state === 'read' ? 'text-white' : 'text-white/70'}">${icon}</span></span>`;
                }

                function markOwnMessagesRead(untilId = Infinity) {
                    document.querySelectorAll('[data-chat-sender="patient"][data-chat-message-id]').forEach(row => {
                        const id = Number(row.dataset.chatMessageId);
                        if (!id || id > untilId) return;
                        const tick = row.querySelector('.chat-tick');
                        if (!tick || tick.dataset.read === 'true') return;
                        tick.dataset.read = 'true';
                        tick.title = CHAT_I18N.readTitle;
                        const icon = tick.querySelector('.material-symbols-outlined');
                        if (icon) {
                            icon.textContent = 'done_all';
                            icon.classList.remove('text-white/70');
                            icon.classList.add('text-white');
                        }
                    });
                }
                window.markOwnChatMessagesRead = markOwnMessagesRead;

                function appendMessage(message, fromClinic = false) {
                    if (message.id && document.getElementById(`patient-msg-${message.id}`)) {
                        return;
                    }
                    if (message.id && typeof message.id === 'number') {
                        const pendingOptimistic = messagesStream?.querySelector(`[data-optimistic-filename="${CSS.escape(message.filename || '')}"]`);
                        if (pendingOptimistic) {
                            pendingOptimistic.id = `patient-msg-${message.id}`;
                            pendingOptimistic.removeAttribute('data-optimistic-filename');
                            return;
                        }
                    }
                    // The first message of a new chat replaces the "no previous messages" note.
                    document.getElementById('chat-empty-note')?.remove();
                    const isPatient = !fromClinic && message.sender !== 'clinic' && message.sender !== 'staff' && message.sender !== 'doctor';
                    const row = document.createElement('div');
                    if (message.id) row.id = `patient-msg-${message.id}`;
                    row.dataset.chatMessageId = message.id ? String(message.id) : '';
                    row.dataset.chatSender = isPatient ? 'patient' : 'clinic';
                    row.dataset.chatPurged = message.attachment_purged ? 'true' : 'false';
                    if (message.is_optimistic && message.filename) {
                        row.dataset.optimisticFilename = message.filename;
                    }
                    row.className = `flex items-end ${isPatient ? 'justify-end ms-auto' : 'justify-start me-auto'} gap-2 max-w-[88%] select-none animate-fadeIn`;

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
                        sticker.className = 'text-5xl leading-none text-center py-1 sticker-bubble';
                        sticker.setAttribute('role', 'img');
                        sticker.setAttribute('aria-label', CHAT_I18N.stickerAria);
                        sticker.textContent = message.text;
                        bubble.appendChild(sticker);
                        if (window.twemoji) {
                            try {
                                window.twemoji.parse(sticker, { folder: 'svg', ext: '.svg' });
                            } catch (e) {}
                        }
                    } else if ((message.type === 'voice' || (message.filename && message.filename.startsWith('voice-note-'))) && attachmentUrl) {
                        const formattedTotal = message.duration ? formatTimer(parseInt(message.duration, 10)) : '00:00';
                        const playerWrapper = document.createElement('div');
                        playerWrapper.className = 'custom-voice-player flex items-center gap-2.5 py-1 min-w-[210px] max-w-full';
                        playerWrapper.setAttribute('data-voice-player', 'true');
                        playerWrapper.setAttribute('data-audio-src', attachmentUrl);

                        playerWrapper.innerHTML = `
                            <button type="button" class="btn-voice-toggle w-9 h-9 rounded-full flex items-center justify-center shrink-0 transition-transform active:scale-90 cursor-pointer shadow-xs ${isPatient ? 'bg-white text-[#0084FF] hover:bg-white/95' : 'bg-[#0084FF] text-white hover:bg-blue-600'}" title="${CHAT_I18N.playVoiceTitle}">
                                <span class="material-symbols-outlined text-[20px] voice-play-icon">play_arrow</span>
                            </button>
                            <div class="flex-1 flex flex-col justify-center gap-1 min-w-0">
                                <div class="voice-waveform-track flex items-center gap-0.5 h-5 cursor-pointer select-none py-0.5" title="${CHAT_I18N.seekVoiceTitle}">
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
                                        <button type="button" class="btn-voice-rate px-1.5 py-0.5 rounded-md bg-black/10 dark:bg-white/10 font-bold hover:bg-black/20 transition-colors" title="${CHAT_I18N.rateVoiceTitle}">1x</button>
                                    </div>
                                </div>
                            </div>
                        `;
                        bubble.appendChild(playerWrapper);
                        initVoicePlayer(playerWrapper);
                    } else if (attachmentUrl) {
                        const filename = message.filename || '';
                        const isVoice = message.type === 'voice' || filename.startsWith('voice-note-');
                        const isVideo = !isVoice && (message.type === 'video' || /\.(mp4|webm|mov|3gp|mkv)$/i.test(filename) || (attachmentUrl && attachmentUrl.startsWith('data:video/')));
                        const isImage = /\.(jpe?g|png|gif|webp|svg)$/i.test(filename) || (attachmentUrl && attachmentUrl.startsWith('data:image/'));
                        const isPdf = /\.pdf$/i.test(filename) || (attachmentUrl && attachmentUrl.includes('.pdf'));
                        const isDoc = /\.(doc|docx)$/i.test(filename);
                        const isXls = /\.(xls|xlsx)$/i.test(filename);

                        if (isVideo) {
                            const videoBox = document.createElement('div');
                            videoBox.className = 'chat-video-card relative group rounded-2xl overflow-hidden max-h-64 max-w-[270px] bg-slate-900/90 my-1 shadow-md border border-white/20 cursor-pointer select-none';
                            videoBox.dataset.chatVideoUrl = attachmentUrl;
                            videoBox.dataset.chatVideoFilename = filename || 'video.mp4';

                            const videoEl = document.createElement('video');
                            videoEl.playsInline = true;
                            videoEl.preload = 'metadata';
                            videoEl.className = 'w-full max-h-64 object-cover rounded-2xl block';
                            if (attachmentUrl.startsWith('blob:') || attachmentUrl.startsWith('data:')) {
                                videoEl.src = attachmentUrl;
                            } else {
                                videoEl.dataset.chatAttachmentSrc = attachmentUrl;
                                loadChatAttachmentElement(videoEl);
                            }
                            videoBox.appendChild(videoEl);

                            const playOverlay = document.createElement('div');
                            playOverlay.className = 'chat-video-play-overlay absolute inset-0 flex items-center justify-center bg-black/25 group-hover:bg-black/15 transition-opacity duration-200';
                            playOverlay.innerHTML = `
                                <div class="w-12 h-12 rounded-full bg-black/55 backdrop-blur-md border border-white/30 text-white flex items-center justify-center shadow-lg group-active:scale-90 transition-transform">
                                    <span class="material-symbols-outlined text-[28px] ms-0.5">play_arrow</span>
                                </div>
                            `;
                            videoBox.appendChild(playOverlay);

                            const durationTag = document.createElement('div');
                            durationTag.className = 'absolute bottom-2 start-2 px-2 py-0.5 rounded-full bg-black/60 backdrop-blur-sm text-white text-[10px] font-mono flex items-center gap-1 border border-white/10 pointer-events-none';
                            const durText = message.duration ? formatTimer(message.duration) : CHAT_I18N.videoLabel;
                            durationTag.innerHTML = `
                                <span class="material-symbols-outlined text-[13px] text-amber-400">videocam</span>
                                <span>${durText}</span>
                            `;
                            videoBox.appendChild(durationTag);

                            bubble.appendChild(videoBox);
                        } else if (isImage) {
                            const imgCard = document.createElement('div');
                            imgCard.className = 'relative group rounded-2xl overflow-hidden border border-white/20 cursor-pointer max-w-full bg-slate-900/30 min-h-[160px] min-w-[200px] flex items-center justify-center';
                            imgCard.onclick = () => {
                                window.openChatLightbox && window.openChatLightbox(attachmentUrl, filename || CHAT_I18N.medicalImage, message.text || '', message.time || '');
                            };

                            const skeleton = document.createElement('div');
                            skeleton.className = 'chat-img-skeleton absolute inset-0 flex flex-col items-center justify-center text-white/60 bg-white/5 animate-pulse transition-opacity duration-300 pointer-events-none';
                            skeleton.innerHTML = `
                                <span class="material-symbols-outlined text-[28px] opacity-60">image</span>
                                <span class="text-[9px] font-bold mt-1 text-white/70">${CHAT_I18N.imagePlaceholderLoading}</span>
                            `;
                            imgCard.appendChild(skeleton);

                            const img = document.createElement('img');
                            img.alt = filename || CHAT_I18N.medicalImage;
                            img.className = 'w-full rounded-2xl max-h-72 object-cover transition-opacity duration-300 opacity-0 relative z-10';

                            img.onload = () => {
                                img.classList.remove('opacity-0');
                                skeleton.remove();
                                imgCard.classList.remove('min-h-[160px]', 'min-w-[200px]');
                            };
                            img.onerror = () => {
                                skeleton.innerHTML = `
                                    <span class="material-symbols-outlined text-[24px] text-rose-400">broken_image</span>
                                    <span class="text-[9px] font-bold mt-1 text-rose-300">${CHAT_I18N.imagePlaceholderError}</span>
                                `;
                            };

                            if (attachmentUrl.startsWith('blob:') || attachmentUrl.startsWith('data:')) {
                                img.src = attachmentUrl;
                                img.classList.remove('opacity-0');
                                skeleton.remove();
                                imgCard.classList.remove('min-h-[160px]', 'min-w-[200px]');
                            } else {
                                img.dataset.chatAttachmentSrc = attachmentUrl;
                                loadChatAttachmentElement(img);
                            }
                            imgCard.appendChild(img);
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
                            details.className = 'min-w-0 text-start flex-1';
                            const fileNameLabel = document.createElement('span');
                            fileNameLabel.className = 'text-xs font-bold block truncate max-w-[190px]';
                            fileNameLabel.textContent = filename || CHAT_I18N.medicalDoc;
                            const fileMeta = document.createElement('span');
                            fileMeta.dir = 'ltr';
                            fileMeta.className = 'text-[9.5px] font-mono opacity-80 block text-end mt-0.5';
                            fileMeta.textContent = `${message.filesize || ''} • ${CHAT_I18N.tapToDownload}`;
                            details.append(fileNameLabel, fileMeta);

                            const downloadButton = document.createElement('button');
                            downloadButton.type = 'button';
                            downloadButton.className = `w-8 h-8 rounded-xl ${isPatient ? 'bg-white/25 hover:bg-white/35 text-white' : 'bg-clinic-primary text-white hover:bg-clinic-primary-hover'} flex items-center justify-center shrink-0 transition-colors cursor-pointer shadow-2xs`;
                            downloadButton.title = CHAT_I18N.downloadDocTitle;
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
                        <span>${message.time || (new Date().toLocaleTimeString(CHAT_I18N.locale, { hour: '2-digit', minute: '2-digit' }))}</span>
                        ${isPatient ? chatTickHtml(message) : ''}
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
                        if (data.success && data.read_until_id) markOwnMessagesRead(Number(data.read_until_id));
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
                // Back to the open chat: catch up at once (also marks the clinic's messages read).
                if (!window.__chatVisibilityHook) {
                    window.__chatVisibilityHook = true;
                    document.addEventListener('visibilitychange', () => {
                        if (document.visibilityState === 'visible' && document.getElementById('chat-screen-root')) {
                            window.__chatPollNow?.();
                        }
                    });
                }
                window.__chatPollNow = () => scheduleChatPolling(300);

                // 🌟 Real-time WebSocket / Echo Integration
                function initPatientEcho() {
                    const chatClinicId = @json((int) ($data['clinic_id'] ?? 0));
                    if (!window.Echo || !convId || !chatClinicId) return;
                    try {
                        window.Echo.private(`clinic.${chatClinicId}.chat.${convId}`)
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
                                            attachment_url: data.message.attachment_url ? '/mobile/telehealth/chat/attachments/' + data.message.id + '?inline=1' : null,
                                            attachment_purged: Boolean(data.message.attachment_purged),
                                            time: new Date().toLocaleTimeString(CHAT_I18N.locale, { hour: '2-digit', minute: '2-digit' })
                                        }, true);
                                        // Seen while the chat is open: tell the server so the clinic gets two ticks.
                                        if (document.visibilityState === 'visible') scheduleChatPolling(400);
                                    }
                                }
                            })
                            .listen('.messages.read', (data) => {
                                if (data && data.read_by === 'staff') markOwnMessagesRead();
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
