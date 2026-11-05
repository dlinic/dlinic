<x-mobile.layout :activeTab="'chat'">
    <x-slot:title>صندوق استشارات الشات الطبي | لوحة إدارة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="استشارات الشات الطبي" :subtitle="!empty($data['is_pediatric']) ? 'محادثات الأمهات واستفسارات الحالات' : 'محادثات واستفسارات المرضى والمراجعين'" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Status & Filter Bar -->
        <div class="px-4 pt-3 pb-2 space-y-2.5 bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right">
            <!-- Doctor Availability Pill Strip -->
            <div class="flex items-center justify-center gap-2 bg-clinic-bg-subtle/80 p-2 rounded-2xl border border-clinic-border/60">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span class="text-[11px] font-bold text-clinic-text">استقبال الاستشارات نشط</span>
            </div>

            <!-- Filter Chips -->
            <div class="grid grid-cols-2 gap-2 w-full pb-1" id="chat-filter-chips">
                <button type="button" data-filter="all" class="chat-filter-btn flex items-center justify-center text-center text-[11px] font-bold py-2 px-3 rounded-xl transition-all cursor-pointer bg-clinic-primary text-white shadow-xs">
                    <span>الكل</span>
                    <span class="font-mono text-[10px] mr-1 opacity-80">({{ $data['active_chats_count'] }})</span>
                </button>
                <button type="button" data-filter="unread" class="chat-filter-btn flex items-center justify-center text-center text-[11px] font-bold py-2 px-3 rounded-xl transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                    <span>غير مقروء</span>
                    <span id="unread-count-badge" class="font-mono text-[10px] mr-1 opacity-80 font-bold text-rose-500">({{ $data['unread_total'] }})</span>
                </button>
            </div>
        </div>

        <!-- 🔹 Scrollable Conversations List -->
        <div class="p-4 space-y-2.5 pb-32 text-right">
            <div class="space-y-2.5" id="chat-list-container">
                @foreach ($data['conversations'] as $chat)
                    <div class="chat-item-card bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs hover:border-clinic-primary/50 transition-all cursor-pointer text-right {{ $chat['unread'] > 0 ? 'ring-1 ring-clinic-primary/30' : '' }}"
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
                                <span class="material-symbols-outlined text-clinic-muted text-[16px]">chevron_left</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- 🔹 Full Screen Chat Drawer / Conversation Modal -->
        <div id="active-chat-drawer" class="fixed inset-0 z-50 flex items-end justify-center bg-black/70 backdrop-blur-xs opacity-0 pointer-events-none transition-all duration-300">
            <div class="w-full max-w-md bg-clinic-card h-full flex flex-col transform translate-y-full transition-transform duration-300 text-right overflow-hidden shadow-2xl">
                
                <!-- Chat Header -->
                <div class="p-3 bg-clinic-card border-b border-clinic-border/80 flex items-center justify-between flex-shrink-0 z-10 shadow-xs">
                    <div class="flex items-center gap-2.5">
                        <button type="button" onclick="closeChatConversation()" class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center">
                            <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                        </button>
                        <div class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[22px]">{{ !empty($data['is_pediatric']) ? 'child_care' : 'person' }}</span>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 id="chat-header-child" class="font-extrabold text-xs text-clinic-text">{{ $data['selected_chat']['child_name'] ?? 'المريض' }}</h3>
                                <span id="chat-header-urgent-pill" class="text-[8px] font-extrabold px-1.5 py-0.5 rounded-md bg-rose-500/10 text-rose-600 border border-rose-500/20">نشط</span>
                            </div>
                            <p id="chat-header-parent" class="text-[9px] text-clinic-muted font-bold">{{ $data['selected_chat']['parent_name'] ?? '' }} • {{ $data['selected_chat']['child_weight'] ?? '' }} • {{ $data['selected_chat']['known_allergy'] ?? '' }}</p>
                        </div>
                    </div>

                    <!-- Direct Fast Action Buttons -->
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('mobile.doctor-admin.video-calls') }}" class="w-8 h-8 rounded-xl bg-clinic-primary text-white flex items-center justify-center shadow-xs">
                            <span class="material-symbols-outlined text-[16px]">videocam</span>
                        </a>
                        <a id="chat-patient-call-link" href="{{ !empty($data['selected_chat']['parent_phone']) ? 'tel:'.$data['selected_chat']['parent_phone'] : '#' }}" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-emerald-600 border border-clinic-border/60 flex items-center justify-center {{ empty($data['selected_chat']['parent_phone']) ? 'opacity-40 pointer-events-none' : '' }}">
                            <span class="material-symbols-outlined text-[16px]">call</span>
                        </a>
                    </div>
                </div>

                <!-- Chat Clinical Context Warning Ribbon -->
                <div class="bg-amber-500/10 border-b border-amber-500/20 px-4 py-2 flex items-center justify-between text-[10px]">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-amber-500 text-[15px]">info</span>
                        <span class="font-extrabold text-amber-800 dark:text-amber-300">{{ !empty($data['is_pediatric']) ? 'الوزن المسجل: ' . ($data['selected_chat']['child_weight'] ?? '8.9 كجم') : 'العمر: ' . ($data['selected_chat']['child_age'] ?? '35 سنة') }}</span>
                        <span class="text-clinic-muted">| {{ $data['selected_chat']['known_allergy'] ?? 'متابعة دورية' }}</span>
                    </div>
                    <a href="{{ route('mobile.doctor-admin.rx-builder') }}" class="text-[9px] font-extrabold text-clinic-primary hover:underline">
                        كتابة روشتة
                    </a>
                </div>

                <!-- Chat Messages Stream Area -->
                <div class="flex-1 overflow-y-auto p-4 space-y-3.5 hide-scrollbar bg-clinic-bg" id="chat-messages-container">
                    @foreach ($data['selected_chat']['messages'] ?? [] as $msg)
                        @if (($msg['sender'] ?? '') === 'doctor')
                            <div class="flex flex-col items-end max-w-[85%] mr-auto space-y-1">
                                <div class="p-3 rounded-3xl rounded-tl-xs bg-clinic-primary text-white text-xs leading-relaxed shadow-xs">
                                    {{ $msg['text'] ?? '' }}
                                </div>
                                <div class="flex items-center gap-1 text-[9px] font-mono text-clinic-muted px-2">
                                    <span>{{ $msg['time'] ?? 'الآن' }}</span>
                                    <span class="material-symbols-outlined text-clinic-primary text-[13px]">done_all</span>
                                </div>
                            </div>
                        @else
                            <div class="flex flex-col items-start max-w-[85%] space-y-1">
                                <div class="p-3 rounded-3xl rounded-tr-xs bg-clinic-card border border-clinic-border text-clinic-text text-xs leading-relaxed shadow-2xs">
                                    @if (!empty($msg['image_url']))
                                        <div class="relative rounded-2xl overflow-hidden border border-clinic-border/60 bg-black/10 mb-2">
                                            <img src="{{ $msg['image_url'] }}" alt="مرفق طبي" class="w-full h-36 object-cover" />
                                        </div>
                                    @endif
                                    @if (($msg['type'] ?? '') === 'voice' && !empty($msg['attachment_url']))
                                        <audio controls preload="metadata" class="max-w-full h-9" src="{{ $msg['attachment_url'] }}">المتصفح لا يدعم تشغيل الصوت.</audio>
                                    @elseif (($msg['type'] ?? '') === 'attachment' && !empty($msg['attachment_url']))
                                        <a href="{{ $msg['attachment_url'] }}" target="_blank" rel="noopener" class="flex items-center gap-2 text-clinic-primary underline"><span class="material-symbols-outlined">description</span>{{ $msg['filename'] ?? 'مرفق طبي' }}</a>
                                    @endif
                                    @if (!empty($msg['text'])){{ $msg['text'] }}@endif
                                </div>
                                <span class="text-[9px] font-mono text-clinic-muted px-2">{{ $msg['time'] ?? 'الآن' }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>

                <!-- Quick Clinical Presets Strip -->
                <div class="p-2 bg-clinic-card/90 border-t border-clinic-border/60 flex-shrink-0">
                    <div class="text-[9px] font-bold text-clinic-muted mb-1.5 flex items-center justify-between px-1">
                        <span>ردود سريرية جاهزة سريعة:</span>
                        <span class="text-clinic-primary">انقر للاختيار</span>
                    </div>
                    <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-0.5">
                        @foreach ($data['selected_chat']['quick_replies'] ?? [] as $qr)
                            <button type="button" onclick="insertQuickReply('{{ addslashes($qr) }}')" class="text-[9px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border/60 whitespace-nowrap transition-all">
                                {{ $qr }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Chat Input Controls Bar -->
                <div class="p-3 bg-clinic-card border-t border-clinic-border/80 flex items-center gap-2 flex-shrink-0">
                    <button type="button" onclick="attachPrescriptionAction()" class="w-9 h-9 rounded-2xl bg-clinic-bg-subtle text-clinic-primary border border-clinic-border/60 flex items-center justify-center shrink-0 hover:bg-clinic-primary-soft transition-all" title="كتابة روشتة للحالة">
                        <span class="material-symbols-outlined text-[18px]">prescriptions</span>
                    </button>
                    <button type="button" onclick="document.getElementById('doctor-chat-file-input').click()" class="w-9 h-9 rounded-2xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 flex items-center justify-center shrink-0 hover:bg-clinic-primary-soft transition-all" title="إرفاق صورة أو تحليل طبي">
                        <span class="material-symbols-outlined text-[18px]">add_photo_alternate</span>
                    </button>
                    <input type="file" id="doctor-chat-file-input" class="hidden" accept="image/*,.pdf,application/pdf" onchange="uploadDoctorAttachment(this)" />

                    <div class="flex-1 relative">
                        <input type="text" id="doctor-chat-input" onkeydown="if(event.key==='Enter' && !event.shiftKey){ event.preventDefault(); sendDoctorMessage(); }" placeholder="{{ !empty($data['is_pediatric']) ? 'اكتب ردك الطبي هنا للأم...' : 'اكتب توجيهك الطبي هنا للمريض...' }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl pr-3 pl-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary transition-all text-right" />
                    </div>

                    <button type="button" id="doctor-chat-send-btn" onclick="sendDoctorMessage()" class="w-9 h-9 rounded-2xl bg-clinic-primary text-white flex items-center justify-center shrink-0 shadow-xs hover:opacity-90 transition-all">
                        <span class="material-symbols-outlined text-[18px]">send</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- 🔹 Toast Feedback Notification -->
        <div id="toast-notification" class="fixed top-5 left-1/2 -translate-x-1/2 z-50 px-4 py-2.5 rounded-2xl bg-clinic-card border border-clinic-border shadow-xl text-xs font-extrabold text-clinic-text flex items-center gap-2 transform -translate-y-12 opacity-0 transition-all duration-300 pointer-events-none">
            <span class="material-symbols-outlined text-clinic-primary text-[18px]">check_circle</span>
            <span id="toast-text">تمت العملية بنجاح</span>
        </div>
    </div>

    <!-- 🔹 Client-Side JavaScript Logic & Real-time WebSockets -->
    <script>
        // المتغيرات العامة للمحادثة والعيادة
        const clinicId = @json($data['clinic_id'] ?? null);
        let currentChatId = @json($data['selected_chat']['id'] ?? null);
        let currentPatientId = @json($data['selected_chat']['patient_id'] ?? null);
        let activeEchoChatChannel = null;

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
            const callLink = document.getElementById('chat-patient-call-link');
            if (callLink) {
                const phone = chatDrawer.dataset.patientPhone || '';
                callLink.href = phone ? `tel:${phone}` : '#';
                callLink.classList.toggle('opacity-40', !phone);
                callLink.classList.toggle('pointer-events-none', !phone);
            }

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
                container.replaceChildren();
                fetch(`/mobile/doctor-admin/chat/conversations/${encodeURIComponent(chatId)}`, {
                    headers: { 'Accept': 'application/json' }
                })
                .then(async response => {
                    const result = await response.json();
                    if (!response.ok || !result.success) throw new Error(result.message || 'تعذر تحميل المحادثة.');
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
            row.className = `flex flex-col ${fromDoctor ? 'items-end mr-auto' : 'items-start'} max-w-[85%] space-y-1`;

            const bubble = document.createElement('div');
            bubble.className = `p-3 rounded-3xl ${fromDoctor ? 'rounded-tl-xs bg-clinic-primary text-white' : 'rounded-tr-xs bg-clinic-card border border-clinic-border text-clinic-text'} text-xs leading-relaxed shadow-xs space-y-2`;

            // عرض المرفقات (صور، ملفات، صوتيات)
            if (message.type === 'voice' && message.attachment_url) {
                const audio = document.createElement('audio');
                audio.controls = true;
                audio.preload = 'metadata';
                audio.src = message.attachment_url;
                audio.className = 'max-w-full h-9';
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
                    img.alt = message.filename || 'مرفق طبي';
                    img.className = 'max-w-full rounded-2xl max-h-48 object-cover border border-clinic-border/60 hover:opacity-95';
                    imgLink.appendChild(img);
                    bubble.appendChild(imgLink);
                } else {
                    const link = document.createElement('a');
                    link.href = message.attachment_url;
                    link.target = '_blank';
                    link.rel = 'noopener';
                    link.className = 'flex items-center gap-2 p-2 rounded-xl bg-black/10 dark:bg-white/10 hover:underline';
                    link.innerHTML = `<span class="material-symbols-outlined text-[18px]">description</span><span class="truncate">${message.filename || 'مستند طبي'}</span>`;
                    bubble.appendChild(link);
                }
            }

            // نص الرسالة
            if (message.text) {
                const p = document.createElement('p');
                p.className = 'whitespace-pre-wrap';
                p.textContent = message.text;
                bubble.appendChild(p);
            }

            // الوقت وأيقونة القراءة
            const footer = document.createElement('div');
            footer.className = `flex items-center gap-1 text-[9px] font-mono ${fromDoctor ? 'opacity-80 justify-end' : 'text-clinic-muted'}`;
            const timeSpan = document.createElement('span');
            timeSpan.textContent = message.time || 'الآن';
            footer.appendChild(timeSpan);
            if (fromDoctor) {
                const checkIcon = document.createElement('span');
                checkIcon.className = 'material-symbols-outlined text-[13px]';
                checkIcon.textContent = 'done_all';
                footer.appendChild(checkIcon);
            }
            bubble.appendChild(footer);

            row.appendChild(bubble);
            container.appendChild(row);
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
                    window.Echo.leave(`chat.${activeEchoChatChannel}`);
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
                input.focus();
            }
        };

        /**
         * فتح منشئ الروشتات للحالة المفتوحة
         */
        window.attachPrescriptionAction = function () {
            const rxBase = '{{ route("mobile.doctor-admin.rx-builder") }}';
            window.location.href = currentPatientId ? `${rxBase}?patient_id=${encodeURIComponent(currentPatientId)}` : rxBase;
        };

        /**
         * إرسال رد نصي من الطبيب أو طاقم العيادة
         */
        window.sendDoctorMessage = async function () {
            const input = document.getElementById('doctor-chat-input');
            const sendBtn = document.getElementById('doctor-chat-send-btn');
            if (!input || !currentChatId) return;

            const text = input.value.trim();
            if (!text) return;

            const container = document.getElementById('chat-messages-container');
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            if (sendBtn) sendBtn.disabled = true;

            try {
                const response = await fetch('/mobile/doctor-admin/chat/send', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token || ''
                    },
                    body: JSON.stringify({ message: text, chat_id: currentChatId })
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'تعذر إرسال الرد.');

                appendConversationMessage(result.data);
                input.value = '';
                if (container) container.scrollTop = container.scrollHeight;

                // تحديث نص آخر رسالة في القائمة
                updateConversationLastMessage(currentChatId, text);

                if (window.showToast) window.showToast('تم إرسال الرد للمريض بنجاح.', 'success');
            } catch (error) {
                if (window.showToast) window.showToast(error.message || 'تعذر إرسال الرد.', 'error');
            } finally {
                if (sendBtn) sendBtn.disabled = false;
            }
        };

        /**
         * رفع وإرسال مرفق (صورة أو تقرير طبي)
         */
        window.uploadDoctorAttachment = async function (input) {
            if (!input || !input.files || !input.files[0] || !currentChatId) return;
            const file = input.files[0];

            const formData = new FormData();
            formData.append('chat_id', currentChatId);
            formData.append('file', file);
            formData.append('type', 'attachment');

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (window.showToast) window.showToast('جاري رفع المرفق الطبي...', 'info');

            try {
                const response = await fetch('/mobile/doctor-admin/chat/send', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token || ''
                    },
                    body: formData
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'تعذر رفع المرفق.');

                appendConversationMessage(result.data);
                const container = document.getElementById('chat-messages-container');
                if (container) container.scrollTop = container.scrollHeight;

                // تحديث نص آخر رسالة في القائمة
                updateConversationLastMessage(currentChatId, 'مرفق طبي');

                if (window.showToast) window.showToast('تم إرسال المرفق بنجاح.', 'success');
            } catch (error) {
                if (window.showToast) window.showToast(error.message || 'تعذر رفع المرفق.', 'error');
            } finally {
                input.value = '';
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
                if (timeEl) timeEl.textContent = 'الآن';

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
                    window.Echo.leave(`chat.${activeEchoChatChannel}`);
                } catch (e) {}
            }

            activeEchoChatChannel = chatId;

            try {
                window.Echo.private(`chat.${chatId}`)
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
                                attachment_url: data.message.attachment_url,
                                time: new Date().toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' })
                            });
                            const container = document.getElementById('chat-messages-container');
                            if (container) container.scrollTop = container.scrollHeight;
                        }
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
                window.Echo.private(`clinic.${clinicId}.inbox`)
                    .listen('.message.sent', (data) => {
                        if (!data || !data.message || !data.conversation) return;
                        const convId = String(data.conversation.id);
                        const isFromStaff = data.message.sender_type === 'staff';

                        // 1. تحديث بطاقة المحادثة في القائمة
                        const card = document.querySelector(`.chat-item-card[data-chat-id="${convId}"]`);
                        if (card) {
                            const lastText = data.message.message || (data.message.type === 'attachment' ? 'مرفق طبي' : 'تسجيل صوتي');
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
                                    window.showToast('رسالة جديدة واردة من مريض 💬', 'info');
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
                                attachment_url: data.message.attachment_url,
                                time: new Date().toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' })
                            });
                            const container = document.getElementById('chat-messages-container');
                            if (container) container.scrollTop = container.scrollHeight;
                        }
                    });
            } catch (err) {
                console.warn('Echo inbox subscription notice:', err);
            }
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

                        const filter = this.getAttribute('data-filter');
                        chatCards.forEach(card => {
                            const isUnread = card.getAttribute('data-unread') === 'true';

                            if (filter === 'all') {
                                card.classList.remove('hidden');
                            } else if (filter === 'unread') {
                                if (isUnread) {
                                    card.classList.remove('hidden');
                                } else {
                                    card.classList.add('hidden');
                                }
                            }
                        });
                    };
                });

                // تشغيل استماع قنوات البث المباشر
                initClinicInboxEcho();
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
