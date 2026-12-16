<x-mobile.layout :activeTab="'chat'">
    <x-slot:title>{{ __('صندوق استشارات الشات الطبي | لوحة إدارة الطبيب') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="__('استشارات الشات الطبي')" :subtitle="!empty($data['is_pediatric']) ? __('محادثات الأمهات واستفسارات الحالات') : __('محادثات واستفسارات المرضى والمراجعين')" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Status & Filter Bar -->
        <div class="px-4 pt-3 pb-2 space-y-2.5 bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-start">
            <!-- Doctor Availability Pill Strip -->
            <div class="flex items-center justify-center gap-2 bg-clinic-bg-subtle/80 p-2 rounded-2xl border border-clinic-border/60">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span class="text-[11px] font-bold text-clinic-text">{{ __('استقبال الاستشارات نشط') }}</span>
            </div>

            <!-- Filter Chips -->
            <div class="grid grid-cols-3 gap-2 w-full pb-1" id="chat-filter-chips">
                <button type="button" data-filter="all" class="chat-filter-btn flex items-center justify-center text-center text-[11px] font-bold py-2 px-3 rounded-xl transition-all cursor-pointer bg-clinic-primary text-white shadow-xs">
                    <span>{{ __('الكل') }}</span>
                    <span id="all-count-badge" class="font-mono text-[10px] mr-1 opacity-80">({{ $data['active_chats_count'] }})</span>
                </button>
                <button type="button" data-filter="unread" class="chat-filter-btn flex items-center justify-center text-center text-[11px] font-bold py-2 px-3 rounded-xl transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                    <span>{{ __('غير مقروء') }}</span>
                    <span id="unread-count-badge" class="font-mono text-[10px] mr-1 opacity-80 font-bold text-rose-500">({{ $data['unread_total'] }})</span>
                </button>
                <button type="button" data-filter="archived" class="chat-filter-btn flex items-center justify-center text-center text-[11px] font-bold py-2 px-3 rounded-xl transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                    <span>{{ __('المؤرشفة') }}</span>
                    <span id="archived-count-badge" class="font-mono text-[10px] mr-1 opacity-80">({{ $data['archived_chats_count'] ?? 0 }})</span>
                </button>
            </div>
        </div>

        <!-- 🔹 Scrollable Conversations List -->
        <div class="p-4 space-y-2.5 pb-32 text-start">
            <div class="space-y-2.5" id="chat-list-container">
                @foreach ($data['conversations'] as $chat)
                    <div class="chat-item-card bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs hover:border-clinic-primary/50 transition-all cursor-pointer text-start {{ $chat['unread'] > 0 ? 'ring-1 ring-clinic-primary/30' : '' }} {{ !empty($chat['archived']) ? 'hidden' : '' }}"
                         data-archived="{{ !empty($chat['archived']) ? 'true' : 'false' }}"
                         data-chat-id="{{ $chat['id'] }}"
                         data-patient-id="{{ $chat['patient_id'] ?? '' }}"
                         data-parent-name="{{ $chat['parent_name'] ?? $chat['patient_name'] }}"
                         data-child-name="{{ $chat['child_name'] ?? $chat['patient_name'] }}"
                         data-patient-phone="{{ $chat['parent_phone'] ?? '' }}"
                         data-unread="{{ $chat['unread'] > 0 ? 'true' : 'false' }}"
                         data-urgent="{{ $chat['is_urgent'] ? 'true' : 'false' }}"
                         data-attachment="{{ $chat['has_attachment'] ? 'true' : 'false' }}">
                        
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-start gap-3">
                                <!-- Avatar -->
                                <div class="relative">
                                    <div class="w-12 h-12 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-border/60">
                                        <span class="material-symbols-outlined text-[24px]">{{ !empty($data['is_pediatric']) ? 'child_care' : 'person' }}</span>
                                    </div>
                                    @if ($chat['unread'] > 0)
                                        <span class="chat-unread-badge absolute -top-1 -right-1 w-5 h-5 rounded-full bg-rose-500 text-white font-mono text-[10px] font-extrabold flex items-center justify-center border-2 border-clinic-card shadow-xs">
                                            {{ $chat['unread'] }}
                                        </span>
                                    @endif
                                </div>

                                <!-- Text Content -->
                                <div class="space-y-1">
                                    <div class="flex items-center gap-1.5">
                                        <h4 class="font-extrabold text-xs text-clinic-text">{{ $chat['child_name'] }}</h4>
                                        @if ($chat['is_urgent'])
                                            <span class="text-[8px] font-extrabold px-1.5 py-0.5 rounded-md bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20">
                                                {{ $chat['urgency_label'] }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-[10px] font-bold text-clinic-muted">{{ $chat['parent_name'] }}</p>
                                    <p class="text-[11px] text-clinic-text/80 line-clamp-1 leading-relaxed mt-0.5">
                                        {{ $chat['last_message'] }}
                                    </p>

                                    @if ($chat['has_attachment'])
                                        <div class="inline-flex items-center gap-1 text-[9px] font-bold text-clinic-primary bg-clinic-primary-soft px-2 py-0.5 rounded-lg mt-1">
                                            <span class="material-symbols-outlined text-[13px]">attach_file</span>
                                            <span>{{ $chat['attachment_label'] }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Timestamp & Arrow -->
                            <div class="flex flex-col items-end justify-between shrink-0 space-y-3">
                                <span class="text-[9px] font-mono font-bold text-clinic-muted">{{ $chat['time'] }}</span>
                                <button type="button" class="chat-archive-btn w-8 h-8 -m-1 rounded-xl flex items-center justify-center text-clinic-muted hover:text-clinic-primary hover:bg-clinic-primary-soft transition-colors"
                                        aria-label="{{ !empty($chat['archived']) ? __('إرجاع من الأرشيف') : __('أرشفة المحادثة') }}" title="{{ !empty($chat['archived']) ? __('إرجاع من الأرشيف') : __('أرشفة المحادثة') }}">
                                    <span class="material-symbols-outlined text-[18px]">{{ !empty($chat['archived']) ? 'unarchive' : 'archive' }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- 🔹 Full Screen Chat Drawer / Conversation Modal -->
        <div id="active-chat-drawer" class="fixed inset-0 z-50 flex items-end justify-center bg-black/70 backdrop-blur-xs opacity-0 pointer-events-none transition-all duration-300">
            <div class="w-full max-w-md bg-clinic-card h-full flex flex-col transform translate-y-full transition-transform duration-300 text-start overflow-hidden shadow-2xl">
                
                <!-- Chat Header -->
                {{-- Full-screen window: keep the header below the phone's status bar (clock, battery), like the other headers. --}}
                <div class="p-3 bg-clinic-card border-b border-clinic-border/80 flex items-center justify-between flex-shrink-0 z-10 shadow-xs" style="padding-top: max(2.75rem, calc(env(safe-area-inset-top, 0px) + 0.75rem), calc(var(--inset-top, 0px) + 0.75rem));">
                    <div class="flex items-center gap-2.5">
                        <button type="button" data-on-click="closeChatConversation()" class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center">
                            <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                        </button>
                        <div class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[22px]">{{ !empty($data['is_pediatric']) ? 'child_care' : 'person' }}</span>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 id="chat-header-child" class="font-extrabold text-xs text-clinic-text">{{ $data['selected_chat']['child_name'] ?? __('المريض') }}</h3>
                                <span id="chat-header-urgent-pill" class="text-[8px] font-extrabold px-1.5 py-0.5 rounded-md bg-rose-500/10 text-rose-600 border border-rose-500/20">{{ __('نشط') }}</span>
                            </div>
                            <p id="chat-header-parent" class="text-[9px] text-clinic-muted font-bold">{{ $data['selected_chat']['parent_name'] ?? '' }} • {{ $data['selected_chat']['child_weight'] ?? '' }} • {{ $data['selected_chat']['known_allergy'] ?? '' }}</p>
                        </div>
                    </div>

                </div>

                <!-- Chat Clinical Context Warning Ribbon -->
                @php
                    $chatAge = $data['selected_chat']['child_age'] ?? null;
                    $chatAllergy = $data['selected_chat']['known_allergy'] ?? null;
                @endphp
                @if ($chatAge || $chatAllergy)
                <div class="bg-amber-500/10 border-b border-amber-500/20 px-4 py-2 flex items-center justify-between text-[10px]">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-amber-500 text-[15px]">info</span>
                        @if ($chatAge)
                        <span class="font-extrabold text-amber-800 dark:text-amber-300">{{ __('العمر: ') }}{{ $chatAge }}</span>
                        @endif
                        @if ($chatAllergy)
                        <span class="{{ $chatAge ? 'text-clinic-muted' : 'font-extrabold text-amber-800 dark:text-amber-300' }}">{{ $chatAge ? '| ' : '' }}{{ $chatAllergy }}</span>
                        @endif
                    </div>
                </div>
                @endif

                <!-- Chat Messages Stream Area -->
                <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-4 space-y-3.5 hide-scrollbar bg-clinic-bg" id="chat-messages-container">
                    @foreach ($data['selected_chat']['messages'] ?? [] as $msg)
                        @if (($msg['sender'] ?? '') === 'doctor')
                            <div class="flex flex-col items-end max-w-[85%] mr-auto space-y-1"
                                 id="msg-{{ $msg['id'] ?? '' }}"
                                 data-chat-message-id="{{ $msg['id'] ?? '' }}"
                                 data-chat-sender="doctor"
                                 data-chat-purged="{{ !empty($msg['attachment_purged']) ? 'true' : 'false' }}">
                                <div class="p-3 rounded-3xl rounded-tl-xs bg-clinic-primary text-white text-xs leading-relaxed shadow-xs space-y-2 min-w-0 max-w-full [overflow-wrap:anywhere]">
                                    @if (($msg['type'] ?? '') === 'sticker' && !empty($msg['text']))
                                        <div class="text-5xl leading-none text-center py-1" role="img" aria-label="{{ __('ملصق') }}">{{ $msg['text'] }}</div>
                                    @elseif (($msg['type'] ?? '') === 'voice' && !empty($msg['attachment_url']))
                                        <audio controls preload="metadata" class="max-w-full h-9" data-chat-attachment-src="{{ $msg['attachment_url'] }}">{{ __('المتصفح لا يدعم تشغيل الصوت.') }}</audio>
                                    @elseif (($msg['type'] ?? '') === 'video' && !empty($msg['attachment_url']))
                                        <video controls playsinline preload="metadata" class="max-h-56 max-w-full rounded-xl" data-chat-attachment-src="{{ $msg['attachment_url'] }}">{{ __('المتصفح لا يدعم تشغيل الفيديو.') }}</video>
                                    @elseif (($msg['type'] ?? '') === 'attachment' && !empty($msg['attachment_url']))
                                        @if (!empty($msg['filename']) && preg_match('/\.(jpe?g|png|gif|webp)$/i', $msg['filename']))
                                            <img data-chat-attachment-src="{{ $msg['attachment_url'] }}" alt="{{ $msg['filename'] }}" class="max-h-56 max-w-full rounded-xl object-cover" />
                                        @else
                                            <a href="#" data-chat-download-src="{{ $msg['attachment_url'] }}" data-chat-download-filename="{{ $msg['filename'] ?? __('مرفق طبي') }}" class="flex items-center gap-2 min-w-0 max-w-full text-white underline"><span class="material-symbols-outlined shrink-0">description</span><span class="truncate min-w-0">{{ $msg['filename'] ?? __('مرفق طبي') }}</span></a>
                                        @endif
                                    @endif
                                    @if (!empty($msg['text']) && ($msg['type'] ?? '') !== 'sticker')
                                        <p class="whitespace-pre-wrap">{{ $msg['text'] }}</p>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1 text-[9px] font-mono text-clinic-muted px-2">
                                    <span>{{ $msg['time'] ?? __('الآن') }}</span>
                                    <span class="chat-tick material-symbols-outlined text-[13px] {{ !empty($msg['is_read']) ? 'text-clinic-primary' : 'text-clinic-muted' }}" data-read="{{ !empty($msg['is_read']) ? 'true' : 'false' }}" title="{{ !empty($msg['is_read']) ? __('تمت القراءة') : __('تم الإرسال') }}">{{ !empty($msg['is_read']) ? 'done_all' : 'done' }}</span>
                                </div>
                            </div>
                        @else
                            <div class="flex flex-col items-start max-w-[85%] space-y-1"
                                 id="msg-{{ $msg['id'] ?? '' }}"
                                 data-chat-message-id="{{ $msg['id'] ?? '' }}"
                                 data-chat-sender="patient"
                                 data-chat-purged="{{ !empty($msg['attachment_purged']) ? 'true' : 'false' }}">
                                <div class="p-3 rounded-3xl rounded-tr-xs bg-clinic-card border border-clinic-border text-clinic-text text-xs leading-relaxed shadow-2xs min-w-0 max-w-full [overflow-wrap:anywhere]">
                                    @if (!empty($msg['image_url']))
                                        <div class="relative rounded-2xl overflow-hidden border border-clinic-border/60 bg-black/10 mb-2">
                                            <img src="{{ $msg['image_url'] }}" alt="{{ __('مرفق طبي') }}" class="w-full h-36 object-cover" />
                                        </div>
                                    @endif
                                    @if (($msg['type'] ?? '') === 'sticker' && !empty($msg['text']))
                                        <div class="text-5xl leading-none text-center py-1" role="img" aria-label="{{ __('ملصق') }}">{{ $msg['text'] }}</div>
                                    @elseif (($msg['type'] ?? '') === 'voice' && !empty($msg['attachment_url']))
                                        <audio controls preload="metadata" class="max-w-full h-9" data-chat-attachment-src="{{ $msg['attachment_url'] }}">{{ __('المتصفح لا يدعم تشغيل الصوت.') }}</audio>
                                    @elseif (($msg['type'] ?? '') === 'video' && !empty($msg['attachment_url']))
                                        <video controls playsinline preload="metadata" class="max-h-56 max-w-full rounded-xl" data-chat-attachment-src="{{ $msg['attachment_url'] }}">{{ __('المتصفح لا يدعم تشغيل الفيديو.') }}</video>
                                    @elseif (($msg['type'] ?? '') === 'attachment' && !empty($msg['attachment_url']))
                                        @if (!empty($msg['filename']) && preg_match('/\.(jpe?g|png|gif|webp)$/i', $msg['filename']))
                                            <img data-chat-attachment-src="{{ $msg['attachment_url'] }}" alt="{{ $msg['filename'] }}" class="max-h-56 max-w-full rounded-xl object-cover" />
                                        @else
                                            <a href="#" data-chat-download-src="{{ $msg['attachment_url'] }}" data-chat-download-filename="{{ $msg['filename'] ?? __('مرفق طبي') }}" class="flex items-center gap-2 min-w-0 max-w-full text-clinic-primary underline"><span class="material-symbols-outlined shrink-0">description</span><span class="truncate min-w-0">{{ $msg['filename'] ?? __('مرفق طبي') }}</span></a>
                                        @endif
                                    @endif
                                    @if (!empty($msg['text']) && ($msg['type'] ?? '') !== 'sticker')<p class="whitespace-pre-wrap">{{ $msg['text'] }}</p>@endif
                                </div>
                                <span class="text-[9px] font-mono text-clinic-muted px-2">{{ $msg['time'] ?? __('الآن') }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>

                <!-- Quick Clinical Presets Strip -->
                <div class="p-2 bg-clinic-card/90 border-t border-clinic-border/60 flex-shrink-0">
                    <div class="text-[9px] font-bold text-clinic-muted mb-1.5 flex items-center justify-between px-1">
                        <span>{{ __('ردود سريرية جاهزة سريعة:') }}</span>
                        <span class="text-clinic-primary">{{ __('انقر للاختيار') }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-0.5">
                        @foreach ($data['selected_chat']['quick_replies'] ?? [] as $qr)
                            <button type="button" data-on-click="insertQuickReply({{ Js::from((string) ($qr)) }})" class="text-[9px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border/60 whitespace-nowrap transition-all">
                                {{ $qr }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div id="doctor-chat-media-tray" class="hidden px-3 py-2 bg-clinic-card border-t border-clinic-border/70 max-h-64 overflow-hidden">
                    <div class="flex items-center justify-between mb-2">
                        <span id="doctor-chat-media-count" class="text-[10px] font-bold text-clinic-primary">{{ __('المرفقات المختارة') }}</span>
                        <button type="button" id="doctor-chat-clear-media" class="text-[10px] font-bold text-rose-500 flex items-center gap-1" title="{{ __('مسح كل المرفقات') }}">
                            <span class="material-symbols-outlined text-[14px]">delete</span>{{ __('مسح الكل') }}
                        </button>
                    </div>
                    <div id="doctor-chat-media-items" class="grid grid-cols-2 gap-2 max-h-52 overflow-y-auto overflow-x-hidden hide-scrollbar py-1"></div>
                </div>

                <!-- Chat Input Controls Bar -->
                {{-- pb-safe-action: keeps the box above the phone's back/home buttons (and drops that gap while typing). --}}
                <div class="p-3 pb-safe-action bg-clinic-card border-t border-clinic-border/80 flex items-center gap-2 flex-shrink-0">
                    <button type="button" data-on-click="document.getElementById('doctor-chat-file-input').click()" class="w-9 h-9 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 flex items-center justify-center shrink-0 hover:bg-clinic-primary-soft transition-all" title="{{ __('إرفاق ملفات متعددة') }}">
                        <span class="material-symbols-outlined text-[18px]">add_photo_alternate</span>
                    </button>
                    <input type="file" id="doctor-chat-file-input" class="hidden" accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx" multiple data-on-change="uploadDoctorAttachment(this)" />
                    <button type="button" id="doctor-chat-sticker-button" data-on-click="toggleDoctorStickerPicker()" class="w-9 h-9 rounded-2xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/60 flex items-center justify-center shrink-0 hover:bg-clinic-primary-soft transition-all" title="{{ __('إرسال ملصق') }}">
                        <span class="material-symbols-outlined text-[18px]">mood</span>
                    </button>

                    <div class="flex-1 relative">
                        <input type="text" id="doctor-chat-input" data-on-input="updateDoctorComposerMode()" data-on-keydown="dlEnterSends(event, 'handleDoctorComposerAction')" placeholder="{{ !empty($data['is_pediatric']) ? __('اكتب ردك الطبي هنا للأم...') : __('اكتب توجيهك الطبي هنا للمريض...') }}" autocomplete="off" autocorrect="off" spellcheck="false" enterkeyhint="send" class="w-full min-w-0 bg-clinic-bg-subtle border border-clinic-border rounded-2xl pr-3 pl-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary transition-all text-start" />
                    </div>

                    <button type="button" id="doctor-chat-send-btn" data-on-click="handleDoctorComposerAction()" title="{{ __('تسجيل رسالة صوتية') }}" aria-label="{{ __('تسجيل رسالة صوتية') }}" class="w-9 h-9 rounded-full bg-[#0084FF] text-white flex items-center justify-center shrink-0 shadow-xs hover:opacity-90 transition-all">
                        <span id="doctor-chat-send-icon" class="material-symbols-outlined text-[20px]">mic</span>
                    </button>
                </div>
                <div id="doctor-chat-sticker-panel" class="hidden px-3 py-2 bg-clinic-card border-t border-clinic-border grid grid-cols-6 gap-2"></div>
            </div>
        </div>

        <!-- 🔹 Toast Feedback Notification -->
        <div id="toast-notification" class="fixed top-5 left-1/2 -translate-x-1/2 z-50 px-4 py-2.5 rounded-2xl bg-clinic-card border border-clinic-border shadow-xl text-xs font-extrabold text-clinic-text flex items-center gap-2 transform -translate-y-12 opacity-0 transition-all duration-300 pointer-events-none">
            <span class="material-symbols-outlined text-clinic-primary text-[18px]">check_circle</span>
            <span id="toast-text">{{ __('تمت العملية بنجاح') }}</span>
        </div>
    </div>

    @include('mobile.partials.chat-media-cache')
    @include('mobile.partials.voice-enhance')

    <!-- 🔹 Client-Side JavaScript Logic & Real-time WebSockets -->
    <script nonce="{{ $cspNonce ?? '' }}">
        // المتغيرات العامة للمحادثة والعيادة
        var clinicId = @json($data['clinic_id'] ?? null);
        var currentChatId = @json($data['selected_chat']['id'] ?? null);
        var currentPatientId = @json($data['selected_chat']['patient_id'] ?? null);
        var activeEchoChatChannel = null;
        var doctorVoiceRecorder = null;
        var doctorVoiceStream = null;
        var doctorVoiceChunks = [];
        var doctorVoiceStartedAt = 0;
        var selectedDoctorAttachmentFiles = [];
        var doctorAttachmentDataCache = new Map();

        function getDoctorChatHeaders(json = false) {
            const token = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('patient_token') || localStorage.getItem('sanctum_token');
            const headers = {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest',
            };
            if (json) headers['Content-Type'] = 'application/json';
            if (token) headers['Authorization'] = `Bearer ${token}`;
            if (clinicId && /^[1-9][0-9]*$/.test(String(clinicId))) headers['X-Clinic-ID'] = String(clinicId);
            return headers;
        }

        function mapDoctorApiMessage(message) {
            return {
                id: message.id,
                sender: message.sender_type === 'staff' ? 'doctor' : 'patient',
                text: message.message,
                type: message.type,
                filename: message.file_name,
                filesize: message.file_size,
                duration: message.duration,
                attachment_url: message.attachment_url,
                attachment_purged: Boolean(message.attachment_purged),
                saved_lab_report_id: message.saved_lab_report_id || null,
                saved_prescription_id: message.saved_prescription_id || null,
                time: message.created_at ? new Date(message.created_at).toLocaleTimeString('ar-EG-u-nu-latn', { hour: '2-digit', minute: '2-digit' }) : {{ \Illuminate\Support\Js::from(__('الآن')) }},
            };
        }

        async function getDoctorAttachmentDataUrl(url, meta = {}) {
            if (!url) throw new Error({{ \Illuminate\Support\Js::from(__('رابط الملف غير متاح.')) }});
            if (url.startsWith('data:')) return url;
            if (doctorAttachmentDataCache.has(url)) return doctorAttachmentDataCache.get(url);

            const msgId = meta.messageId || window.MyClinicChatMedia?.extractMessageId(url);
            const rowEl = meta.row || (msgId ? document.getElementById(`msg-${msgId}`) : null);
            const sender = meta.sender || rowEl?.dataset?.chatSender || '';
            const isPurged = meta.isPurged ?? (rowEl?.dataset?.chatPurged === 'true');
            const isRecipient = sender !== '' && sender !== 'doctor';
            const confirmUrl = (msgId && currentChatId)
                ? `/mobile/doctor-admin/chat/conversations/${encodeURIComponent(currentChatId)}/attachments/${encodeURIComponent(msgId)}/confirm-download`
                : null;

            const request = window.MyClinicChatMedia
                ? window.MyClinicChatMedia.fetchAndCache({
                    url,
                    messageId: msgId,
                    headers: getDoctorChatHeaders(),
                    credentials: 'same-origin',
                    confirmUrl,
                    isRecipient,
                    isPurged,
                })
                : (async () => {
                    const safeUrl = new URL(url, window.location.href);
                    safeUrl.searchParams.set('format', 'json');
                    const response = await fetch(safeUrl.toString(), {
                        headers: getDoctorChatHeaders(),
                        credentials: 'same-origin',
                    });
                    const result = await response.json().catch(() => ({}));
                    if (response.status === 413 && result.raw) {
                        const raw = await fetch(new URL(url, window.location.href).toString(), { headers: getDoctorChatHeaders(), credentials: 'same-origin' });
                        if (raw.ok) return URL.createObjectURL(await raw.blob());
                    }
                    if (!response.ok || !result.success || !result.data_url) {
                        throw new Error(result.message || {{ \Illuminate\Support\Js::from(__('تعذر تحميل المرفق.')) }});
                    }
                    return result.data_url;
                })();

            doctorAttachmentDataCache.set(url, request);
            try {
                return await request;
            } catch (error) {
                doctorAttachmentDataCache.delete(url);
                throw error;
            }
        }

        window.saveDoctorChatAttachmentToMedical = async function (messageId, attachmentUrl, recordType = 'lab_report', buttonEl = null) {
            if (!currentChatId || !messageId) return;
            if (buttonEl) {
                buttonEl.disabled = true;
                buttonEl.dataset.originalText = buttonEl.textContent;
                buttonEl.textContent = {{ \Illuminate\Support\Js::from(__('جاري الحفظ...')) }};
            }

            try {
                const formData = new FormData();
                formData.append('record_type', recordType);

                const cached = window.MyClinicChatMedia
                    ? await window.MyClinicChatMedia.getCachedEntry(messageId, attachmentUrl)
                    : null;
                if (typeof cached?.dataUrl === 'string' && cached.dataUrl.startsWith('data:')) {
                    const blob = await (await fetch(cached.dataUrl)).blob();
                    formData.append('fallback_file', blob, cached.filename || 'medical-attachment.webp');
                }

                const headers = getDoctorChatHeaders(false);
                const response = await fetch(
                    `/mobile/doctor-admin/chat/conversations/${encodeURIComponent(currentChatId)}/attachments/${encodeURIComponent(messageId)}/save-medical`,
                    {
                        method: 'POST',
                        headers,
                        credentials: 'same-origin',
                        body: formData,
                    }
                );
                const result = await response.json().catch(() => ({}));
                if (!response.ok || !result.success) {
                    throw new Error(result.message || {{ \Illuminate\Support\Js::from(__('تعذر حفظ المرفق في السجل الطبي.')) }});
                }

                if (buttonEl) {
                    buttonEl.textContent = recordType === 'prescription' ? {{ \Illuminate\Support\Js::from(__('محفوظ بالروشتات ✓')) }} : {{ \Illuminate\Support\Js::from(__('محفوظ بالتحاليل ✓')) }};
                    buttonEl.classList.remove('bg-black/10', 'hover:bg-black/20');
                    buttonEl.classList.add('bg-emerald-600', 'text-white');
                }
                if (window.showToast) window.showToast(result.message || {{ \Illuminate\Support\Js::from(__('تم الحفظ في السجل الطبي للمريض.')) }}, 'success');
            } catch (error) {
                if (buttonEl) {
                    buttonEl.disabled = false;
                    buttonEl.textContent = buttonEl.dataset.originalText || {{ \Illuminate\Support\Js::from(__('حفظ في السجل الطبي')) }};
                }
                if (window.showToast) window.showToast(error.message || {{ \Illuminate\Support\Js::from(__('تعذر حفظ المرفق في السجل الطبي.')) }}, 'error');
            }
        };

        var doctorChatComposer = document.getElementById('doctor-chat-input');
        var doctorChatSendButton = document.getElementById('doctor-chat-send-btn');
        var doctorChatSendIcon = document.getElementById('doctor-chat-send-icon');
        var doctorMediaTray = document.getElementById('doctor-chat-media-tray');
        var doctorMediaItems = document.getElementById('doctor-chat-media-items');
        var doctorMediaCount = document.getElementById('doctor-chat-media-count');
        var doctorClearMediaButton = document.getElementById('doctor-chat-clear-media');
        var doctorChatMediaRoot = document.getElementById('chat-messages-container');
        var doctorChatMediaQueue = [];
        var doctorChatMediaLoadTimer = null;
        var doctorChatMediaLoadActive = false;
        var doctorChatActiveSends = 0;

        window.updateDoctorComposerMode = function () {
            if (!doctorChatSendButton || !doctorChatSendIcon) return;
            const recording = doctorVoiceRecorder?.state === 'recording';
            const canSend = Boolean(doctorChatComposer?.value.trim()) || selectedDoctorAttachmentFiles.length > 0;
            doctorChatSendIcon.textContent = recording ? 'stop_circle' : (canSend ? 'send' : 'mic');
            doctorChatSendIcon.classList.toggle('-scale-x-100', !recording && canSend);
            doctorChatSendButton.title = recording ? {{ \Illuminate\Support\Js::from(__('إيقاف التسجيل وإرساله')) }} : (canSend ? {{ \Illuminate\Support\Js::from(__('إرسال')) }} : {{ \Illuminate\Support\Js::from(__('تسجيل رسالة صوتية')) }});
            doctorChatSendButton.setAttribute('aria-label', doctorChatSendButton.title);
        };

        function getDoctorAttachmentKind(file) {
            if (file.type?.startsWith('image/')) return 'image';
            if (file.type?.startsWith('video/')) return 'video';
            if (file.type?.startsWith('audio/')) return 'audio';
            const extension = (file.name || '').split('.').pop()?.toLowerCase();
            if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'heic'].includes(extension)) return 'image';
            if (['mp4', 'webm', 'mov', '3gp', 'mkv'].includes(extension)) return 'video';
            if (extension === 'pdf') return 'pdf';
            return 'file';
        }

        function formatDoctorAttachmentSize(bytes) {
            if (!bytes) return '0 KB';
            return bytes >= 1024 * 1024 ? `${(bytes / (1024 * 1024)).toFixed(1)} MB` : `${Math.max(1, Math.ceil(bytes / 1024))} KB`;
        }

        function updateDoctorMediaTray() {
            if (!doctorMediaTray || !doctorMediaItems) return;
            doctorMediaItems.querySelectorAll('img[src^="blob:"]').forEach(image => URL.revokeObjectURL(image.src));
            doctorMediaItems.textContent = '';
            if (selectedDoctorAttachmentFiles.length === 0) {
                doctorMediaTray.classList.add('hidden');
                doctorMediaItems.scrollTop = 0;
                updateDoctorComposerMode();
                return;
            }

            const bytes = selectedDoctorAttachmentFiles.reduce((sum, file) => sum + (file.size || 0), 0);
            doctorMediaCount.textContent = `${selectedDoctorAttachmentFiles.length} ${ {{ \Illuminate\Support\Js::from(__('مرفق')) }} }${selectedDoctorAttachmentFiles.length === 1 ? '' : {{ \Illuminate\Support\Js::from(__('ات')) }}} • ${formatDoctorAttachmentSize(bytes)}`;
            doctorMediaTray.classList.remove('hidden');

            selectedDoctorAttachmentFiles.forEach((file, index) => {
                const kind = getDoctorAttachmentKind(file);
                const card = document.createElement('div');
                card.className = 'relative min-w-0 w-full h-[60px] rounded-2xl border border-clinic-border/80 bg-clinic-bg-subtle overflow-visible shadow-xs';
                if (kind === 'image') {
                    const image = document.createElement('img');
                    image.src = URL.createObjectURL(file);
                    image.alt = file.name || {{ \Illuminate\Support\Js::from(__('صورة مرفقة')) }};
                    image.className = 'w-full h-full rounded-2xl object-cover';
                    card.appendChild(image);
                } else {
                    const row = document.createElement('div');
                    row.className = 'h-full flex items-center gap-2 px-2';
                    const icon = document.createElement('span');
                    icon.className = 'material-symbols-outlined w-9 h-9 rounded-xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center shrink-0';
                    icon.textContent = kind === 'video' ? 'videocam' : (kind === 'audio' ? 'audio_file' : (kind === 'pdf' ? 'picture_as_pdf' : 'description'));
                    const details = document.createElement('span');
                    details.className = 'min-w-0 flex-1 text-start';
                    const name = document.createElement('span');
                    name.className = 'block text-[10px] font-bold text-clinic-text truncate';
                    name.textContent = file.name || {{ \Illuminate\Support\Js::from(__('ملف طبي')) }};
                    const size = document.createElement('span');
                    size.className = 'block text-[8px] text-clinic-muted';
                    size.textContent = formatDoctorAttachmentSize(file.size);
                    details.append(name, size);
                    row.append(icon, details);
                    card.appendChild(row);
                }

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.title = {{ \Illuminate\Support\Js::from(__('حذف هذا المرفق')) }};
                remove.setAttribute('aria-label', `${ {{ \Illuminate\Support\Js::from(__('حذف')) }} } ${file.name || {{ \Illuminate\Support\Js::from(__('المرفق')) }}}`);
                remove.className = 'absolute -top-1.5 -end-1.5 w-5 h-5 rounded-full bg-slate-900/90 text-white flex items-center justify-center shadow-xs z-20 border border-white/20';
                remove.innerHTML = '<span class="material-symbols-outlined text-[12px]">close</span>';
                remove.onclick = () => {
                    selectedDoctorAttachmentFiles.splice(index, 1);
                    updateDoctorMediaTray();
                };
                card.appendChild(remove);
                doctorMediaItems.appendChild(card);
            });
            updateDoctorComposerMode();
        }

        doctorClearMediaButton?.addEventListener('click', () => {
            selectedDoctorAttachmentFiles = [];
            updateDoctorMediaTray();
            const input = document.getElementById('doctor-chat-file-input');
            if (input) input.value = '';
        });
        doctorChatComposer?.addEventListener('input', () => updateDoctorComposerMode());
        updateDoctorComposerMode();

        function scheduleDoctorChatMedia(delay = 800) {
            if (doctorChatMediaLoadTimer) clearTimeout(doctorChatMediaLoadTimer);
            doctorChatMediaLoadTimer = null;
            if (doctorChatMediaLoadActive || doctorChatActiveSends > 0 || doctorChatComposer?.value.trim() || document.activeElement === doctorChatComposer || doctorChatMediaQueue.length === 0) return;

            doctorChatMediaLoadTimer = setTimeout(async () => {
                doctorChatMediaLoadTimer = null;
                if (doctorChatActiveSends > 0 || doctorChatComposer?.value.trim() || document.activeElement === doctorChatComposer) return;
                const element = doctorChatMediaQueue.shift();
                if (!element?.isConnected) {
                    scheduleDoctorChatMedia(0);
                    return;
                }
                doctorChatMediaLoadActive = true;
                try {
                    await loadDoctorChatMediaElement(element);
                } finally {
                    doctorChatMediaLoadActive = false;
                    scheduleDoctorChatMedia(250);
                }
            }, delay);
        }

        var doctorChatMediaObserver = ('IntersectionObserver' in window && doctorChatMediaRoot)
            ? new IntersectionObserver(entries => {
                entries.forEach(entry => {
                    if (!entry.isIntersecting) return;
                    doctorChatMediaObserver.unobserve(entry.target);
                    if (entry.target.dataset.chatAttachmentQueued === 'true') return;
                    entry.target.dataset.chatAttachmentQueued = 'true';
                    doctorChatMediaQueue.push(entry.target);
                });
                scheduleDoctorChatMedia();
            }, { root: doctorChatMediaRoot, rootMargin: '180px 0px', threshold: 0.01 })
            : null;

        async function loadDoctorChatMediaElement(element) {
            if (element.dataset.chatAttachmentLoading === 'true' || element.dataset.chatAttachmentReady === 'true') return;
            element.dataset.chatAttachmentQueued = 'false';
            element.dataset.chatAttachmentLoading = 'true';
            try {
                const dataUrl = await getDoctorAttachmentDataUrl(element.dataset.chatAttachmentSrc);
                const blob = await (await fetch(dataUrl)).blob();
                const objectUrl = URL.createObjectURL(blob);
                element.dataset.chatAttachmentObjectUrl = objectUrl;
                element.dataset.chatAttachmentReady = 'true';
                element.src = objectUrl;
                if (typeof element.load === 'function') element.load();
            } catch (error) {
                element.dataset.chatAttachmentLoading = 'false';
                console.error('Doctor chat media preview failed:', error);
            }
        }

        // Voice notes recorded in the app (webm) carry no length, so the player showed 0:00 while
        // playing. Asking for a far-off position makes the browser read the real length; then
        // go back to the start before anyone presses play.
        document.addEventListener('loadedmetadata', (event) => {
            const media = event.target;
            if (!(media instanceof HTMLMediaElement) || Number.isFinite(media.duration) || media.dataset.durationFixed) return;
            media.dataset.durationFixed = 'true';
            const backToStart = () => {
                media.removeEventListener('timeupdate', backToStart);
                media.currentTime = 0;
            };
            media.addEventListener('timeupdate', backToStart);
            media.currentTime = 1e101;
        }, true);

        function loadDoctorChatMedia(root = document) {
            root.querySelectorAll('[data-chat-attachment-src]').forEach(element => {
                if (element.dataset.chatAttachmentLoading === 'true' || element.dataset.chatAttachmentReady === 'true' || element.dataset.chatAttachmentQueued === 'true') return;
                if (doctorChatMediaObserver) doctorChatMediaObserver.observe(element);
                else loadDoctorChatMediaElement(element);
            });
        }

        doctorChatComposer?.addEventListener('focus', () => {
            if (doctorChatMediaLoadTimer) clearTimeout(doctorChatMediaLoadTimer);
            doctorChatMediaLoadTimer = null;
        });
        doctorChatComposer?.addEventListener('input', () => {
            if (doctorChatComposer.value.trim()) {
                if (doctorChatMediaLoadTimer) clearTimeout(doctorChatMediaLoadTimer);
                doctorChatMediaLoadTimer = null;
            } else {
                scheduleDoctorChatMedia();
            }
        });
        doctorChatComposer?.addEventListener('blur', () => scheduleDoctorChatMedia());

        window.downloadDoctorAttachment = async function (url, filename = 'medical-document') {
            try {
                const dataUrl = await getDoctorAttachmentDataUrl(url);
                const blob = await (await fetch(dataUrl)).blob();
                const objectUrl = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = objectUrl;
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(() => URL.revokeObjectURL(objectUrl), 3000);
            } catch (error) {
                window.showToast && window.showToast(error.message || {{ \Illuminate\Support\Js::from(__('تعذر تنزيل الملف.')) }}, 'error');
            }
        };

        document.addEventListener('click', event => {
            const target = event.target instanceof Element ? event.target : event.target?.parentElement;
            const link = target?.closest('[data-chat-download-src]');
            if (!link) return;
            event.preventDefault();
            window.downloadDoctorAttachment(link.dataset.chatDownloadSrc, link.dataset.chatDownloadFilename || 'medical-document');
        });

        loadDoctorChatMedia(document.getElementById('chat-messages-container') || document);

        /**
         * فتح درج المحادثة وتحميل الرسائل
         */
        window.openChatConversation = function (chatId, parentName, childName, isUrgent, patientId) {
            currentChatId = chatId;
            currentPatientId = patientId || null;

            const chatDrawer = document.getElementById('active-chat-drawer');
            if (!chatDrawer) return;
            const drawerBody = chatDrawer.querySelector('div');

            const childEl = document.getElementById('chat-header-child');
            if (childEl) childEl.textContent = childName;
            const parentEl = document.getElementById('chat-header-parent');
            if (parentEl) parentEl.textContent = parentName;
            
            const urgentPill = document.getElementById('chat-header-urgent-pill');
            if (urgentPill) {
                if (isUrgent === 'true') {
                    urgentPill.classList.remove('hidden');
                } else {
                    urgentPill.classList.add('hidden');
                }
            }

            chatDrawer.classList.remove('pointer-events-none', 'opacity-0');
            if (drawerBody) drawerBody.classList.remove('translate-y-full');

            const container = document.getElementById('chat-messages-container');

            // تصفير شارة غير المقروء للبطاقة المختارة فور فتحها
            const card = document.querySelector(`.chat-item-card[data-chat-id="${chatId}"]`);
            if (card && card.getAttribute('data-unread') === 'true') {
                const badge = card.querySelector('.chat-unread-badge');
                const count = badge ? (parseInt(badge.textContent) || 1) : 1;
                if (badge) badge.remove();
                card.setAttribute('data-unread', 'false');
                card.classList.remove('ring-1', 'ring-clinic-primary/30');
                updateTotalUnreadCount(-count);
            }

            // الاشتراك في قناة المحادثة اللحظية (Echo Private Channel)
            subscribeToChatChannel(chatId);

            // جلب رسائل المحادثة من الخادم
            if (container) {
                container.textContent = '';
                fetch(`/mobile/doctor-admin/chat/conversations/${encodeURIComponent(chatId)}`, {
                    headers: { 'Accept': 'application/json' }
                })
                .then(async response => {
                    const result = await response.json();
                    if (!response.ok || !result.success) throw new Error(result.message || {{ \Illuminate\Support\Js::from(__('تعذر تحميل المحادثة.')) }});
                    result.data.forEach(appendConversationMessage);
                    container.scrollTop = container.scrollHeight;
                })
                .catch(error => window.showToast && window.showToast(error.message, 'error'));
            }
        };

        /**
         * إضافة رسالة جديدة إلى واجهة الشات
         */
        function appendConversationMessage(message) {
            const container = document.getElementById('chat-messages-container');
            if (!container || !message) return;

            // التحقق من عدم تكرار الرسالة إذا كانت مضافة مسبقاً
            if (message.id && document.getElementById(`msg-${message.id}`)) {
                return;
            }

            const fromDoctor = message.sender === 'doctor';
            const row = document.createElement('div');
            if (message.id) row.id = `msg-${message.id}`;
            row.dataset.chatMessageId = message.id ? String(message.id) : '';
            row.dataset.chatSender = fromDoctor ? 'doctor' : 'patient';
            row.dataset.chatPurged = message.attachment_purged ? 'true' : 'false';
            row.className = `flex flex-col ${fromDoctor ? 'items-end mr-auto' : 'items-start'} max-w-[85%] space-y-1`;

            const bubble = document.createElement('div');
            bubble.className = `p-3 rounded-3xl ${fromDoctor ? 'rounded-tl-xs bg-clinic-primary text-white' : 'rounded-tr-xs bg-clinic-card border border-clinic-border text-clinic-text'} text-xs leading-relaxed shadow-xs space-y-2 min-w-0 max-w-full [overflow-wrap:anywhere]`;

            // عرض المرفقات (صور، ملفات، صوتيات)
            if (message.type === 'sticker' && message.text) {
                const sticker = document.createElement('div');
                sticker.className = 'text-5xl leading-none text-center py-1';
                sticker.setAttribute('role', 'img');
                sticker.setAttribute('aria-label', {{ \Illuminate\Support\Js::from(__('ملصق')) }});
                sticker.textContent = message.text;
                bubble.appendChild(sticker);
            } else if (message.type === 'voice' && message.attachment_url) {
                const audio = document.createElement('audio');
                audio.controls = true;
                audio.preload = 'metadata';
                audio.dataset.chatAttachmentSrc = message.attachment_url;
                audio.className = 'max-w-full h-9';
                bubble.appendChild(audio);
            } else if (message.type === 'video' && message.attachment_url) {
                const video = document.createElement('video');
                video.controls = true;
                video.playsInline = true;
                video.preload = 'metadata';
                video.dataset.chatAttachmentSrc = message.attachment_url;
                video.className = 'max-h-56 max-w-full rounded-xl';
                bubble.appendChild(video);
            } else if (message.type === 'attachment' && message.attachment_url) {
                const isImage = message.filename && /\.(jpe?g|png|gif|webp)$/i.test(message.filename);
                if (isImage) {
                    const imgLink = document.createElement('a');
                    imgLink.href = '#';
                    imgLink.addEventListener('click', async event => {
                        event.preventDefault();
                        try {
                            const previewWindow = window.open('about:blank', '_blank');
                            const dataUrl = await getDoctorAttachmentDataUrl(message.attachment_url);
                            if (previewWindow) previewWindow.location.href = dataUrl;
                        } catch (error) {
                            window.showToast && window.showToast(error.message || {{ \Illuminate\Support\Js::from(__('تعذر عرض الصورة.')) }}, 'error');
                        }
                    });
                    const img = document.createElement('img');
                    img.dataset.chatAttachmentSrc = message.attachment_url;
                    img.alt = message.filename || {{ \Illuminate\Support\Js::from(__('مرفق طبي')) }};
                    img.className = 'max-w-full rounded-2xl max-h-48 object-cover border border-clinic-border/60 hover:opacity-95';
                    imgLink.appendChild(img);
                    bubble.appendChild(imgLink);
                } else {
                    const link = document.createElement('a');
                    link.href = '#';
                    link.addEventListener('click', event => {
                        event.preventDefault();
                        window.downloadDoctorAttachment(message.attachment_url, message.filename || 'medical-document');
                    });
                    link.className = 'flex items-center gap-2 min-w-0 max-w-full p-2 rounded-xl bg-black/10 dark:bg-white/10 hover:underline';
                    const icon = document.createElement('span');
                    icon.className = 'material-symbols-outlined text-[18px] shrink-0';
                    icon.textContent = 'description';
                    const name = document.createElement('span');
                    name.className = 'truncate min-w-0';
                    name.textContent = message.filename || {{ \Illuminate\Support\Js::from(__('مستند طبي')) }};
                    link.append(icon, name);
                    bubble.appendChild(link);
                }

                if (message.id) {
                    const archiveBar = document.createElement('div');
                    archiveBar.className = 'flex items-center gap-1.5 pt-1';

                    const btnLab = document.createElement('button');
                    btnLab.type = 'button';
                    btnLab.className = `text-[10px] font-bold px-2 py-1 rounded-lg transition-colors ${message.saved_lab_report_id ? 'bg-emerald-600 text-white' : (fromDoctor ? 'bg-white/20 hover:bg-white/30 text-white' : 'bg-black/10 hover:bg-black/20 text-clinic-text')}`;
                    btnLab.textContent = message.saved_lab_report_id ? {{ \Illuminate\Support\Js::from(__('محفوظ بالتحاليل ✓')) }} : {{ \Illuminate\Support\Js::from(__('حفظ كتحليل')) }};
                    btnLab.disabled = Boolean(message.saved_lab_report_id);
                    btnLab.onclick = () => window.saveDoctorChatAttachmentToMedical(message.id, message.attachment_url, 'lab_report', btnLab);

                    const btnRx = document.createElement('button');
                    btnRx.type = 'button';
                    btnRx.className = `text-[10px] font-bold px-2 py-1 rounded-lg transition-colors ${message.saved_prescription_id ? 'bg-emerald-600 text-white' : (fromDoctor ? 'bg-white/20 hover:bg-white/30 text-white' : 'bg-black/10 hover:bg-black/20 text-clinic-text')}`;
                    btnRx.textContent = message.saved_prescription_id ? {{ \Illuminate\Support\Js::from(__('محفوظ بالروشتات ✓')) }} : {{ \Illuminate\Support\Js::from(__('حفظ كروشتة')) }};
                    btnRx.disabled = Boolean(message.saved_prescription_id);
                    btnRx.onclick = () => window.saveDoctorChatAttachmentToMedical(message.id, message.attachment_url, 'prescription', btnRx);

                    archiveBar.append(btnLab, btnRx);
                    bubble.appendChild(archiveBar);
                }
            }

            // نص الرسالة
            if (message.text && message.type !== 'sticker') {
                const p = document.createElement('p');
                p.className = 'whitespace-pre-wrap';
                p.textContent = message.text;
                bubble.appendChild(p);
            }

            // الوقت وأيقونة القراءة
            const footer = document.createElement('div');
            footer.className = `flex items-center gap-1 text-[9px] font-mono ${fromDoctor ? 'opacity-80 justify-end' : 'text-clinic-muted'}`;
            const timeSpan = document.createElement('span');
            timeSpan.textContent = message.time || {{ \Illuminate\Support\Js::from(__('الآن')) }};
            footer.appendChild(timeSpan);
            if (fromDoctor) {
                const checkIcon = document.createElement('span');
                const isRead = Boolean(message.is_read);
                checkIcon.className = `chat-tick material-symbols-outlined text-[13px] ${isRead ? '' : 'opacity-70'}`;
                checkIcon.dataset.read = isRead ? 'true' : 'false';
                checkIcon.title = isRead ? {{ \Illuminate\Support\Js::from(__('تمت القراءة')) }} : {{ \Illuminate\Support\Js::from(__('تم الإرسال')) }};
                checkIcon.textContent = isRead ? 'done_all' : 'done';
                footer.appendChild(checkIcon);
            }
            bubble.appendChild(footer);

            row.appendChild(bubble);
            container.appendChild(row);
            loadDoctorChatMedia(row);
        }

        /**
         * إغلاق درج المحادثة
         */
        window.closeChatConversation = function () {
            const chatDrawer = document.getElementById('active-chat-drawer');
            if (!chatDrawer) return;
            const drawerBody = chatDrawer.querySelector('div');
            if (drawerBody) drawerBody.classList.add('translate-y-full');

            if (window.Echo && activeEchoChatChannel) {
                try {
                    window.Echo.leave(`clinic.${clinicId}.chat.${activeEchoChatChannel}`);
                } catch (e) {}
                activeEchoChatChannel = null;
            }
            currentChatId = null;

            setTimeout(() => {
                chatDrawer.classList.add('pointer-events-none', 'opacity-0');
            }, 250);
        };

        /**
         * وضع رد سريع داخل حقل الإدخال
         */
        window.insertQuickReply = function (text) {
            const input = document.getElementById('doctor-chat-input');
            if (input) {
                input.value = text;
                window.updateDoctorComposerMode();
                input.focus();
            }
        };

        window.toggleDoctorStickerPicker = function () {
            const panel = document.getElementById('doctor-chat-sticker-panel');
            if (!panel) return;
            if (panel.children.length === 0) {
                const stickers = ["\u{1F60A}", "\u{1F60D}", "\u{1F970}", "\u{1F44D}", "\u{1F44F}", "\u{1F64F}", "\u{2764}\u{FE0F}", "\u{1F337}", "\u{1FA7A}", "\u{1F48A}", "\u{1F321}\u{FE0F}", "\u{1F912}"];
                for (const s of stickers) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'h-10 rounded-xl bg-clinic-bg-subtle text-2xl active:scale-90';
                    btn.textContent = s;
                    btn.onclick = () => window.sendDoctorSticker(s);
                    panel.appendChild(btn);
                }
            }
            panel.classList.toggle('hidden');
        };

        window.sendDoctorSticker = function (sticker) {
            document.getElementById('doctor-chat-sticker-panel')?.classList.add('hidden');
            window.sendDoctorMessage('sticker', sticker);
        };

        /**
         * إرسال رد نصي من الطبيب أو طاقم العيادة
         */
        window.sendDoctorMessage = async function (type = 'text', sticker = '') {
            const input = document.getElementById('doctor-chat-input');
            const sendBtn = document.getElementById('doctor-chat-send-btn');
            if (!input || !currentChatId) return;

            const text = type === 'sticker' ? sticker : input.value.trim();
            if (!text) return;

            const container = document.getElementById('chat-messages-container');

            if (sendBtn) sendBtn.disabled = true;

            doctorChatActiveSends++;
            try {
                const response = await fetch(`/api/v1/chat/conversations/${encodeURIComponent(currentChatId)}/messages`, {
                    method: 'POST',
                    headers: getDoctorChatHeaders(true),
                    credentials: 'omit',
                    body: JSON.stringify({ message: text, type })
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || {{ \Illuminate\Support\Js::from(__('تعذر إرسال الرد.')) }});

                appendConversationMessage(mapDoctorApiMessage(result.data));
                if (type !== 'sticker') {
                    input.value = '';
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                }
                if (container) container.scrollTop = container.scrollHeight;

                // تحديث نص آخر رسالة في القائمة
                updateConversationLastMessage(currentChatId, type === 'sticker' ? {{ \Illuminate\Support\Js::from(__('ملصق')) }} : text);

                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('تم إرسال الرد للمريض بنجاح.')) }}, 'success');
            } catch (error) {
                if (window.showToast) window.showToast(error.message || {{ \Illuminate\Support\Js::from(__('تعذر إرسال الرد.')) }}, 'error');
            } finally {
                if (sendBtn) sendBtn.disabled = false;
                doctorChatActiveSends = Math.max(0, doctorChatActiveSends - 1);
                scheduleDoctorChatMedia(250);
            }
        };

        window.handleDoctorComposerAction = function () {
            if (doctorVoiceRecorder?.state === 'recording') return window.toggleDoctorVoiceRecording();
            if (selectedDoctorAttachmentFiles.length > 0) return window.sendDoctorSelectedAttachments();
            if (doctorChatComposer?.value.trim()) return window.sendDoctorMessage();
            return window.toggleDoctorVoiceRecording();
        };

        /**
         * رفع وإرسال مرفق (صورة أو تقرير طبي)
         */
        async function sendDoctorFile(file, type = 'attachment', duration = null, message = '') {
            if (!file || !currentChatId) return false;
            doctorChatActiveSends++;
            try {
                const data = await new Promise((resolve, reject) => {
                    const reader = new FileReader();
                    reader.onload = () => resolve(reader.result);
                    reader.onerror = reject;
                    reader.readAsDataURL(file);
                });

                const response = await fetch(`/api/v1/chat/conversations/${encodeURIComponent(currentChatId)}/messages`, {
                    method: 'POST',
                    headers: getDoctorChatHeaders(true),
                    credentials: 'omit',
                    body: JSON.stringify({
                        message: message || null,
                        attachment_data: data,
                        attachment_name: file.name || 'attachment',
                        attachment_size: file.size || 0,
                        type,
                        duration: duration || null,
                    })
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok || !result.success) throw new Error(result.message || {{ \Illuminate\Support\Js::from(__('تعذر رفع المرفق.')) }});
                const mapped = mapDoctorApiMessage(result.data);
                if (mapped.id && window.MyClinicChatMedia) {
                    window.MyClinicChatMedia.cacheLocalFile(mapped.id, file, mapped.attachment_url);
                }
                appendConversationMessage(mapped);
                const container = document.getElementById('chat-messages-container');
                if (container) container.scrollTop = container.scrollHeight;
                updateConversationLastMessage(currentChatId, type === 'voice' ? {{ \Illuminate\Support\Js::from(__('رسالة صوتية')) }} : {{ \Illuminate\Support\Js::from(__('مرفق طبي')) }});
                return true;
            } finally {
                doctorChatActiveSends = Math.max(0, doctorChatActiveSends - 1);
                scheduleDoctorChatMedia(250);
            }
        }

        window.uploadDoctorAttachment = function (input) {
            if (!input || !input.files || !currentChatId) return;
            const files = Array.from(input.files);
            input.value = '';
            const currentBytes = selectedDoctorAttachmentFiles.reduce((sum, file) => sum + (file.size || 0), 0);
            if (selectedDoctorAttachmentFiles.length + files.length > 10 || files.some(file => file.size > 25 * 1024 * 1024) || currentBytes + files.reduce((sum, file) => sum + file.size, 0) > 50 * 1024 * 1024) {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('يمكنك اختيار 10 ملفات بحد أقصى، وبإجمالي 50 ميجابايت.')) }}, 'error');
                return;
            }

            files.forEach(file => {
                const duplicate = selectedDoctorAttachmentFiles.some(existing => existing.name === file.name && existing.size === file.size && existing.lastModified === file.lastModified);
                if (!duplicate) selectedDoctorAttachmentFiles.push(file);
            });
            updateDoctorMediaTray();
        };

        window.sendDoctorSelectedAttachments = async function () {
            if (!currentChatId || selectedDoctorAttachmentFiles.length === 0 || doctorChatSendButton?.disabled) return;
            if (doctorChatSendButton) doctorChatSendButton.disabled = true;
            const caption = doctorChatComposer?.value.trim() || '';
            try {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('جاري إرسال المرفقات الطبية...')) }}, 'info');
                let first = true;
                while (selectedDoctorAttachmentFiles.length > 0) {
                    const file = selectedDoctorAttachmentFiles[0];
                    const kind = getDoctorAttachmentKind(file);
                    const type = kind === 'video' ? 'video' : (kind === 'audio' ? 'voice' : 'attachment');
                    await sendDoctorFile(file, type, null, first ? caption : '');
                    selectedDoctorAttachmentFiles.shift();
                    first = false;
                    updateDoctorMediaTray();
                }
                if (doctorChatComposer) {
                    doctorChatComposer.value = '';
                    doctorChatComposer.dispatchEvent(new Event('input', { bubbles: true }));
                }
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('تم إرسال المرفقات بنجاح.')) }}, 'success');
            } catch (error) {
                if (window.showToast) window.showToast(error.message || {{ \Illuminate\Support\Js::from(__('تعذر رفع المرفق.')) }}, 'error');
            } finally {
                if (doctorChatSendButton) doctorChatSendButton.disabled = false;
                window.updateDoctorComposerMode();
            }
        };

        window.toggleDoctorVoiceRecording = async function () {
            if (doctorVoiceRecorder?.state === 'recording') {
                doctorVoiceRecorder.stop();
                return;
            }
            if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('تسجيل الصوت غير مدعوم على هذا الجهاز.')) }}, 'error');
                return;
            }

            try {
                // Voice notes, not a live call: skip call processing (echo cancellation, noise suppression,
                // auto volume). On Android it records through the call path, which sounds narrow and dull.
                doctorVoiceStream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: false, noiseSuppression: false, autoGainControl: false, channelCount: 1 } })
                    .catch(() => navigator.mediaDevices.getUserMedia({ audio: true }))
                            .then(raw => window.DlinicVoice ? window.DlinicVoice.enhance(raw) : raw);
                doctorVoiceChunks = [];
                const mimeType = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4'].find(type => MediaRecorder.isTypeSupported?.(type));
                doctorVoiceRecorder = mimeType ? new MediaRecorder(doctorVoiceStream, { mimeType }) : new MediaRecorder(doctorVoiceStream);
                doctorVoiceStartedAt = Date.now();
                doctorVoiceRecorder.ondataavailable = event => {
                    if (event.data?.size) doctorVoiceChunks.push(event.data);
                };
                doctorVoiceRecorder.onstop = async () => {
                    doctorVoiceStream?.getTracks().forEach(track => track.stop());
                    doctorVoiceStream = null;
                    window.updateDoctorComposerMode();
                    const blob = new Blob(doctorVoiceChunks, { type: doctorVoiceRecorder?.mimeType || 'audio/webm' });
                    doctorVoiceChunks = [];
                    if (!blob.size) return;
                    const extension = blob.type.includes('mp4') ? 'm4a' : 'webm';
                    const duration = Math.max(1, Math.round((Date.now() - doctorVoiceStartedAt) / 1000));
                    try {
                        await sendDoctorFile(new File([blob], 'voice-note-' + Date.now() + '.' + extension, { type: blob.type }), 'voice', duration);
                    } catch (error) {
                        if (window.showToast) window.showToast(error.message || {{ \Illuminate\Support\Js::from(__('تعذر إرسال التسجيل الصوتي.')) }}, 'error');
                    }
                };
                doctorVoiceRecorder.start(250);
                window.updateDoctorComposerMode();
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('التسجيل بدأ؛ اضغط زر الميكروفون للإرسال.')) }}, 'info');
            } catch (error) {
                doctorVoiceStream?.getTracks().forEach(track => track.stop());
                doctorVoiceStream = null;
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('يرجى السماح باستخدام الميكروفون لتسجيل الرسالة.')) }}, 'error');
            }
        };

        /**
         * تحديث نص آخر رسالة ونقل البطاقة لأعلى القائمة
         */
        function updateConversationLastMessage(chatId, messageText) {
            const card = document.querySelector(`.chat-item-card[data-chat-id="${chatId}"]`);
            if (card) {
                const textEl = card.querySelector('p.line-clamp-1');
                if (textEl) textEl.textContent = messageText;
                const timeEl = card.querySelector('.font-mono.font-bold');
                if (timeEl) timeEl.textContent = {{ \Illuminate\Support\Js::from(__('الآن')) }};

                const list = document.getElementById('chat-list-container');
                if (list && list.firstElementChild !== card) {
                    list.insertBefore(card, list.firstElementChild);
                }
            }
        }

        /**
         * تحديث عداد غير المقروء الإجمالي في تبويب الفلتر
         */
        function updateTotalUnreadCount(delta) {
            const unreadChip = document.getElementById('unread-count-badge');
            if (!unreadChip) return;
            let current = parseInt(unreadChip.textContent.replace(/[^\d]/g, '')) || 0;
            current = Math.max(0, current + delta);
            unreadChip.textContent = `(${current})`;
        }

        /**
         * الاشتراك في قناة المحادثة الفردية (chat.{conversationId})
         */
        function subscribeToChatChannel(chatId) {
            if (!window.Echo) return;

            if (activeEchoChatChannel && String(activeEchoChatChannel) !== String(chatId)) {
                try {
                    window.Echo.leave(`clinic.${clinicId}.chat.${activeEchoChatChannel}`);
                } catch (e) {}
            }

            activeEchoChatChannel = chatId;

            try {
                // Opening the screen again must not stack a second listener on the same channel.
                window.Echo.leave(`clinic.${clinicId}.chat.${chatId}`);
                window.Echo.private(`clinic.${clinicId}.chat.${chatId}`)
                    .listen('.message.sent', (data) => {
                        if (currentChatId && String(currentChatId) === String(chatId) && data && data.message) {
                            appendConversationMessage({
                                id: data.message.id,
                                sender: data.message.sender_type === 'staff' ? 'doctor' : 'parent',
                                type: data.message.type,
                                text: data.message.message,
                                filename: data.message.file_name,
                                filesize: data.message.file_size,
                                duration: data.message.duration,
                                attachment_url: data.message.attachment_url ? ('/mobile/doctor-admin/chat/conversations/' + chatId + '/attachments/' + data.message.id + '?inline=1') : null,
                                attachment_purged: Boolean(data.message.attachment_purged),
                                saved_lab_report_id: data.message.saved_lab_report_id || null,
                                saved_prescription_id: data.message.saved_prescription_id || null,
                                time: new Date().toLocaleTimeString('ar-EG-u-nu-latn', { hour: '2-digit', minute: '2-digit' })
                            });
                            const container = document.getElementById('chat-messages-container');
                            if (container) container.scrollTop = container.scrollHeight;
                            // Seen while open: the patient gets two ticks.
                            if (data.message.sender_type === 'patient') markDoctorChatRead(chatId);
                        }
                    })
                    .listen('.messages.read', (data) => {
                        if (data && data.read_by === 'patient' && String(currentChatId) === String(chatId)) markDoctorTicksRead();
                    });
            } catch (err) {
                console.warn('Echo chat subscription notice:', err);
            }
        }

        /**
         * الاشتراك في قناة العيادة العامة (clinic.{clinicId}.inbox) لاستقبال تنبيهات الرسائل الجديدة
         */
        function initClinicInboxEcho() {
            if (!window.Echo || !clinicId) {
                setTimeout(initClinicInboxEcho, 600);
                return;
            }

            try {
                window.Echo.leave(`clinic.${clinicId}.inbox`);
                window.Echo.private(`clinic.${clinicId}.inbox`)
                    .listen('.message.sent', (data) => {
                        if (!data || !data.message || !data.conversation) return;
                        const convId = String(data.conversation.id);
                        const isFromStaff = data.message.sender_type === 'staff';

                        // 1. تحديث بطاقة المحادثة في القائمة
                        const card = document.querySelector(`.chat-item-card[data-chat-id="${convId}"]`);
                        if (card) {
                            // The server brings an archived chat back when the patient writes again.
                            if (!isFromStaff && card.dataset.archived === 'true') setChatCardArchived(card, false);
                            const lastText = data.message.message || (data.message.type === 'attachment' ? {{ \Illuminate\Support\Js::from(__('مرفق طبي')) }} : {{ \Illuminate\Support\Js::from(__('تسجيل صوتي')) }});
                            updateConversationLastMessage(convId, lastText);

                            const isCurrentOpen = currentChatId && String(currentChatId) === convId;
                            if (!isCurrentOpen && !isFromStaff) {
                                card.setAttribute('data-unread', 'true');
                                card.classList.add('ring-1', 'ring-clinic-primary/30');

                                let badge = card.querySelector('.chat-unread-badge');
                                if (!badge) {
                                    const avatarWrap = card.querySelector('.relative');
                                    if (avatarWrap) {
                                        badge = document.createElement('span');
                                        badge.className = 'chat-unread-badge absolute -top-1 -right-1 w-5 h-5 rounded-full bg-rose-500 text-white font-mono text-[10px] font-extrabold flex items-center justify-center border-2 border-clinic-card shadow-xs';
                                        badge.textContent = '1';
                                        avatarWrap.appendChild(badge);
                                    }
                                } else {
                                    badge.textContent = (parseInt(badge.textContent) || 0) + 1;
                                }

                                updateTotalUnreadCount(1);
                                if (window.showToast) {
                                    window.showToast({{ \Illuminate\Support\Js::from(__('رسالة جديدة واردة من مريض')) }}, 'info');
                                }
                            }
                        }

                        // 2. إذا كانت المحادثة مفتوحة حالياً، تضاف الرسالة مباشرة
                        if (currentChatId && String(currentChatId) === convId) {
                            appendConversationMessage({
                                id: data.message.id,
                                sender: data.message.sender_type === 'staff' ? 'doctor' : 'parent',
                                type: data.message.type,
                                text: data.message.message,
                                filename: data.message.file_name,
                                filesize: data.message.file_size,
                                duration: data.message.duration,
                                attachment_url: '/mobile/doctor-admin/chat/conversations/' + convId + '/attachments/' + data.message.id + '?inline=1',
                                time: new Date().toLocaleTimeString('ar-EG-u-nu-latn', { hour: '2-digit', minute: '2-digit' })
                            });
                            const container = document.getElementById('chat-messages-container');
                            if (container) container.scrollTop = container.scrollHeight;
                        }
                    });
            } catch (err) {
                console.warn('Echo inbox subscription notice:', err);
            }
        }

        function markDoctorTicksRead() {
            document.querySelectorAll('#chat-messages-container [data-chat-sender="doctor"] .chat-tick').forEach(tick => {
                if (tick.dataset.read === 'true') return;
                tick.dataset.read = 'true';
                tick.textContent = 'done_all';
                tick.title = {{ \Illuminate\Support\Js::from(__('تمت القراءة')) }};
                tick.classList.remove('opacity-70', 'text-clinic-muted');
                if (!tick.closest('.bg-clinic-primary')) tick.classList.add('text-clinic-primary');
            });
        }

        function markDoctorChatRead(chatId) {
            if (!chatId || document.visibilityState !== 'visible') return;
            fetch(`/mobile/doctor-admin/chat/conversations/${encodeURIComponent(chatId)}/read`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            }).catch(() => {});
        }

        var currentChatInboxFilter = 'all';
        function applyChatInboxFilter(filter) {
            currentChatInboxFilter = filter || currentChatInboxFilter;
            document.querySelectorAll('.chat-item-card').forEach(card => {
                const archived = card.dataset.archived === 'true';
                const unread = card.dataset.unread === 'true';
                const show = currentChatInboxFilter === 'archived'
                    ? archived
                    : (!archived && (currentChatInboxFilter !== 'unread' || unread));
                card.classList.toggle('hidden', !show);
            });
            refreshChatInboxCounts();
        }

        function refreshChatInboxCounts() {
            const cards = [...document.querySelectorAll('.chat-item-card')];
            const active = cards.filter(card => card.dataset.archived !== 'true');
            const setCount = (id, value) => { const el = document.getElementById(id); if (el) el.textContent = `(${value})`; };
            setCount('all-count-badge', active.length);
            setCount('archived-count-badge', cards.length - active.length);
        }

        function setChatCardArchived(card, archived) {
            card.dataset.archived = archived ? 'true' : 'false';
            const btn = card.querySelector('.chat-archive-btn');
            if (btn) {
                const label = archived ? {{ \Illuminate\Support\Js::from(__('إرجاع من الأرشيف')) }} : {{ \Illuminate\Support\Js::from(__('أرشفة المحادثة')) }};
                btn.setAttribute('aria-label', label);
                btn.title = label;
                const icon = btn.querySelector('.material-symbols-outlined');
                if (icon) icon.textContent = archived ? 'unarchive' : 'archive';
            }
            applyChatInboxFilter();
        }

        // تهيئة الفلاتر وأحداث النقر عند تحميل الصفحة
        (function () {
            function initChatInbox() {
                const root = document.getElementById('mobile-main-viewport') || document;
                const filterBtns = root.querySelectorAll('.chat-filter-btn');
                const chatCards = root.querySelectorAll('.chat-item-card');

                if (!filterBtns.length) return;

                // ربط النقر على البطاقات
                chatCards.forEach(card => {
                    card.onclick = () => {
                        const drawer = document.getElementById('active-chat-drawer');
                        if (drawer) drawer.dataset.patientPhone = card.dataset.patientPhone || '';
                        window.openChatConversation(
                            card.dataset.chatId,
                            card.dataset.parentName,
                            card.dataset.childName,
                            card.dataset.urgent,
                            card.dataset.patientId
                        );
                    };
                });

                // تفعيل التبديل بين فلاتر "الكل" و "غير مقروء"
                filterBtns.forEach(btn => {
                    btn.onclick = function () {
                        filterBtns.forEach(b => {
                            b.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                            b.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');
                        });
                        this.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');
                        this.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');

                        applyChatInboxFilter(this.getAttribute('data-filter'));
                    };
                });

                // Archive / restore (the clinic never deletes a chat; it only archives it).
                chatCards.forEach(card => {
                    const btn = card.querySelector('.chat-archive-btn');
                    if (!btn) return;
                    btn.onclick = async (event) => {
                        event.stopPropagation();
                        const archiving = card.dataset.archived !== 'true';
                        if (archiving) {
                            const ok = window.appConfirm
                                ? await window.appConfirm({{ \Illuminate\Support\Js::from(__('المحادثة هتتنقل للمؤرشفة ومش هتتمسح، وهترجع لوحدها لو المريض بعت رسالة جديدة.')) }}, { title: {{ \Illuminate\Support\Js::from(__('أرشفة المحادثة')) }}, confirmText: {{ \Illuminate\Support\Js::from(__('أرشفة')) }} })
                                : true;
                            if (!ok) return;
                        }
                        btn.disabled = true;
                        try {
                            const response = await fetch(`/mobile/doctor-admin/chat/conversations/${encodeURIComponent(card.dataset.chatId)}/archive`, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
                                credentials: 'same-origin',
                                body: JSON.stringify({ archived: archiving }),
                            });
                            const data = await response.json().catch(() => ({}));
                            if (!response.ok || !data.success) throw new Error();
                            setChatCardArchived(card, archiving);
                            if (typeof showToast === 'function') showToast(archiving ? {{ \Illuminate\Support\Js::from(__('اتنقلت للمؤرشفة')) }} : {{ \Illuminate\Support\Js::from(__('رجعت للمحادثات')) }});
                        } catch (e) {
                            if (typeof showToast === 'function') showToast({{ \Illuminate\Support\Js::from(__('تعذر تنفيذ العملية، حاول مرة أخرى.')) }});
                        } finally {
                            btn.disabled = false;
                        }
                    };
                });

                // تشغيل استماع قنوات البث المباشر
                initClinicInboxEcho();

                // Opened from a chat notification: go straight to that conversation.
                const wanted = new URLSearchParams(window.location.search).get('conversation');
                if (wanted && /^[0-9]+$/.test(wanted)) {
                    const target = root.querySelector(`.chat-item-card[data-chat-id="${wanted}"]`);
                    if (target) target.click();
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initChatInbox);
            } else {
                initChatInbox();
            }
            document.addEventListener('mobile:navigated', initChatInbox);
        })();
    </script>
</x-mobile.layout>
