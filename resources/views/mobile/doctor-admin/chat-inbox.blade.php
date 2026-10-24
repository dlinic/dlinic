<x-mobile.layout :activeTab="'home'">
    <x-slot:title>صندوق استشارات الشات الطبي | لوحة إدارة الطبيب</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="استشارات الشات الطبي" subtitle="محادثات الأمهات واستفسارات الحالات" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Status & Filter Bar -->
        <div class="px-4 pt-3 pb-2 space-y-2.5 bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right">
            <!-- Doctor Availability Pill Strip -->
            <div class="flex items-center justify-between bg-clinic-bg-subtle/80 p-2 rounded-2xl border border-clinic-border/60">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="text-[11px] font-bold text-clinic-text">استقبال الاستشارات نشط</span>
                </div>
                <div class="flex items-center gap-1.5 text-[10px] font-extrabold text-clinic-muted">
                    <span class="material-symbols-outlined text-[15px] text-clinic-primary">schedule</span>
                    <span>ساعات الرد: 6:00 م - 11:00 م</span>
                </div>
            </div>

            <!-- Filter Chips -->
            <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1 text-right" id="chat-filter-chips">
                <button type="button" data-filter="all" class="chat-filter-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-primary text-white shadow-xs">
                    <span>الكل</span>
                    <span class="font-mono text-[9px] mr-1 opacity-80">({{ $data['active_chats_count'] }})</span>
                </button>
                <button type="button" data-filter="unread" class="chat-filter-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                    <span>غير مقروء</span>
                    <span class="font-mono text-[9px] mr-1 opacity-80 font-bold text-rose-500">({{ $data['unread_total'] }})</span>
                </button>
                <button type="button" data-filter="urgent" class="chat-filter-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                    <span>استشارات طارئة 🚨</span>
                </button>
                <button type="button" data-filter="attachment" class="chat-filter-btn text-[10px] font-bold px-3 py-1.5 rounded-xl whitespace-nowrap transition-all cursor-pointer bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60">
                    <span>تحاليل وصور طفح 📸</span>
                </button>
            </div>
        </div>

        <!-- 🔹 Scrollable Conversations List -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-2.5 pb-32 text-right">
            <div class="space-y-2.5" id="chat-list-container">
                @foreach ($data['conversations'] as $chat)
                    <div class="chat-item-card bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs hover:border-clinic-primary/50 transition-all cursor-pointer text-right {{ $chat['unread'] > 0 ? 'ring-1 ring-clinic-primary/30' : '' }}"
                         data-chat-id="{{ $chat['id'] }}"
                         data-unread="{{ $chat['unread'] > 0 ? 'true' : 'false' }}"
                         data-urgent="{{ $chat['is_urgent'] ? 'true' : 'false' }}"
                         data-attachment="{{ $chat['has_attachment'] ? 'true' : 'false' }}"
                         onclick="openChatConversation('{{ $chat['id'] }}', '{{ $chat['parent_name'] }}', '{{ $chat['child_name'] }}', '{{ $chat['is_urgent'] ? 'true' : 'false' }}')">
                        
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-start gap-3">
                                <!-- Avatar -->
                                <div class="relative">
                                    <div class="w-12 h-12 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-border/60">
                                        <span class="material-symbols-outlined text-[24px]">child_care</span>
                                    </div>
                                    @if ($chat['unread'] > 0)
                                        <span class="absolute -top-1 -right-1 w-5 h-5 rounded-full bg-rose-500 text-white font-mono text-[10px] font-extrabold flex items-center justify-center border-2 border-clinic-card shadow-xs">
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
                                        <div class="inline-flex items-center gap-1 text-[9px] font-bold text-sky-600 dark:text-sky-400 bg-sky-500/10 px-2 py-0.5 rounded-lg mt-1">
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
                            <span class="material-symbols-outlined text-[22px]">child_care</span>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5">
                                <h3 id="chat-header-child" class="font-extrabold text-xs text-clinic-text">كريم وليد (8 شهور)</h3>
                                <span id="chat-header-urgent-pill" class="text-[8px] font-extrabold px-1.5 py-0.5 rounded-md bg-rose-500/10 text-rose-600 border border-rose-500/20">طارئ</span>
                            </div>
                            <p id="chat-header-parent" class="text-[9px] text-clinic-muted font-bold">أم كريم • 8.9 كجم • حساسية بيض</p>
                        </div>
                    </div>

                    <!-- Direct Fast Action Buttons -->
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('mobile.doctor-admin.video-calls') }}" class="w-8 h-8 rounded-xl bg-clinic-primary text-white flex items-center justify-center shadow-xs">
                            <span class="material-symbols-outlined text-[16px]">videocam</span>
                        </a>
                        <a href="tel:01234567890" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-emerald-600 border border-clinic-border/60 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[16px]">call</span>
                        </a>
                    </div>
                </div>

                <!-- Chat Clinical Context Warning Ribbon -->
                <div class="bg-amber-500/10 border-b border-amber-500/20 px-4 py-2 flex items-center justify-between text-[10px]">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-amber-500 text-[15px]">info</span>
                        <span class="font-extrabold text-amber-800 dark:text-amber-300">الوزن المسجل: 8.9 كجم</span>
                        <span class="text-clinic-muted">| حساسية بيض محتملة</span>
                    </div>
                    <a href="{{ route('mobile.doctor-admin.rx-builder') }}" class="text-[9px] font-extrabold text-clinic-primary hover:underline">
                        كتابة روشتة
                    </a>
                </div>

                <!-- Chat Messages Stream Area -->
                <div class="flex-1 overflow-y-auto p-4 space-y-3.5 hide-scrollbar bg-clinic-bg" id="chat-messages-container">
                    <!-- Message 1: Parent Text -->
                    <div class="flex flex-col items-start max-w-[85%] space-y-1">
                        <div class="p-3 rounded-3xl rounded-tr-xs bg-clinic-card border border-clinic-border text-clinic-text text-xs leading-relaxed shadow-2xs">
                            مساء الخير يا دكتورة سارة، محتاجة رأي حضرتك ضروري لو سمحتي.
                        </div>
                        <span class="text-[9px] font-mono text-clinic-muted px-2">07:15 م</span>
                    </div>

                    <!-- Message 2: Parent Image of Skin Rash -->
                    <div class="flex flex-col items-start max-w-[85%] space-y-1">
                        <div class="p-2.5 rounded-3xl rounded-tr-xs bg-clinic-card border border-clinic-border shadow-2xs space-y-2">
                            <div class="relative rounded-2xl overflow-hidden border border-clinic-border/60 bg-black/10">
                                <img src="https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?w=500&auto=format&fit=crop&q=60" alt="طفح جلدي" class="w-full h-36 object-cover" />
                                <div class="absolute bottom-2 left-2 bg-black/60 backdrop-blur-xs text-white text-[9px] font-bold px-2 py-0.5 rounded-lg flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[12px]">zoom_in</span>
                                    <span>صورة الطفح بالوجه</span>
                                </div>
                            </div>
                            <p class="text-xs text-clinic-text px-1 leading-relaxed">
                                أكلته ربع صفار بيضة مسلوقة لأول مرة النهاردة، وبعد ربع ساعة وشه احمر وظهرت الحبوب دي وبيهرش جامد.
                            </p>
                        </div>
                        <span class="text-[9px] font-mono text-clinic-muted px-2">07:16 م</span>
                    </div>

                    <!-- Message 3: Parent Voice Note -->
                    <div class="flex flex-col items-start max-w-[85%] space-y-1">
                        <div class="p-3 rounded-3xl rounded-tr-xs bg-clinic-card border border-clinic-border shadow-2xs space-y-2 w-64">
                            <div class="flex items-center gap-2.5">
                                <button type="button" onclick="toggleAudioMock(this)" class="w-9 h-9 rounded-full bg-clinic-primary text-white flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[18px]">play_arrow</span>
                                </button>
                                <div class="flex-1 space-y-1">
                                    <div class="h-4 flex items-center gap-0.5 justify-between">
                                        <span class="w-1 bg-clinic-primary rounded-full h-2"></span>
                                        <span class="w-1 bg-clinic-primary rounded-full h-4"></span>
                                        <span class="w-1 bg-clinic-primary rounded-full h-3"></span>
                                        <span class="w-1 bg-clinic-primary rounded-full h-4"></span>
                                        <span class="w-1 bg-clinic-primary rounded-full h-1"></span>
                                        <span class="w-1 bg-clinic-primary rounded-full h-3"></span>
                                        <span class="w-1 bg-clinic-primary/50 rounded-full h-2"></span>
                                        <span class="w-1 bg-clinic-primary/30 rounded-full h-3"></span>
                                        <span class="w-1 bg-clinic-primary/30 rounded-full h-1"></span>
                                    </div>
                                    <div class="flex items-center justify-between text-[9px] font-mono text-clinic-muted">
                                        <span>0:34 ثانية</span>
                                        <span>تسجيل صوتي للأم</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <span class="text-[9px] font-mono text-clinic-muted px-2">07:18 م</span>
                    </div>

                    <!-- Message 4: Doctor Reply -->
                    <div class="flex flex-col items-end max-w-[85%] mr-auto space-y-1">
                        <div class="p-3 rounded-3xl rounded-tl-xs bg-clinic-primary text-white text-xs leading-relaxed shadow-xs">
                            أهلاً يا أم كريم. أولاً أوقفي تقديم البيض أو أي طعام جديد فوراً، ولا تقلقي الحالة شائعة وبسيطة بإذن الله طالما لا يوجد نهجان أو تورم بالشفتين.
                        </div>
                        <div class="flex items-center gap-1 text-[9px] font-mono text-clinic-muted px-2">
                            <span>07:21 م</span>
                            <span class="material-symbols-outlined text-clinic-primary text-[13px]">done_all</span>
                        </div>
                    </div>

                    <!-- Message 5: Parent Response -->
                    <div class="flex flex-col items-start max-w-[85%] space-y-1">
                        <div class="p-3 rounded-3xl rounded-tr-xs bg-clinic-card border border-clinic-border text-clinic-text text-xs leading-relaxed shadow-2xs">
                            الحمد لله التنفس طبيعي ومفيش تورم شفايف بس عمال يدعك في وشه.. أديله إيه دلوقتي يخفف الحكة؟
                        </div>
                        <span class="text-[9px] font-mono text-clinic-muted px-2">07:23 م</span>
                    </div>
                </div>

                <!-- Quick Clinical Presets Strip -->
                <div class="p-2 bg-clinic-card/90 border-t border-clinic-border/60 flex-shrink-0">
                    <div class="text-[9px] font-bold text-clinic-muted mb-1.5 flex items-center justify-between px-1">
                        <span>ردود سريرية جاهزة سريعة:</span>
                        <span class="text-clinic-primary">انقر للاختيار</span>
                    </div>
                    <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-0.5">
                        <button type="button" onclick="insertQuickReply('أعطيه 2.5 مل زيرتك شراب (Zyrtec) بالفم الآن مع كمادات ماء بارد.')" class="text-[9px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border/60 whitespace-nowrap transition-all">
                            💊 جرعة زيرتك 2.5 مل
                        </button>
                        <button type="button" onclick="insertQuickReply('إذا لاحظتِ أي صفير بالتنفس أو انتفاخ بالجفون توجهي لطوارئ العيادة فوراً.')" class="text-[9px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border/60 whitespace-nowrap transition-all">
                            ⚠️ تنبيه طوارئ تنفس
                        </button>
                        <button type="button" onclick="insertQuickReply('سأبدأ معكِ مكالمة فيديو سريعة الآن لمعاينة الطفح بالبث المباشر.')" class="text-[9px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border/60 whitespace-nowrap transition-all">
                            📹 اتصال فيديو فوري
                        </button>
                        <button type="button" onclick="insertQuickReply('الحمد لله طالما التنفس مستقر.. تابعي معي بعد ساعتين من جرعة مضاد الهيستامين.')" class="text-[9px] font-bold px-2.5 py-1 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-soft hover:text-clinic-primary border border-clinic-border/60 whitespace-nowrap transition-all">
                            ⏱️ متابعة بعد ساعتين
                        </button>
                    </div>
                </div>

                <!-- Chat Input Controls Bar -->
                <div class="p-3 bg-clinic-card border-t border-clinic-border/80 flex items-center gap-2 flex-shrink-0">
                    <button type="button" onclick="showToast('تم إرفاق روشتة رقمية')" class="w-9 h-9 rounded-2xl bg-clinic-bg-subtle text-clinic-primary border border-clinic-border/60 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[18px]">prescriptions</span>
                    </button>
                    <button type="button" onclick="showToast('تم فتح المعرض لإرفاق صورة أو تحليل')" class="w-9 h-9 rounded-2xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[18px]">add_photo_alternate</span>
                    </button>

                    <div class="flex-1 relative">
                        <input type="text" id="doctor-chat-input" placeholder="اكتب ردك الطبي هنا للأم..." class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-2xl pr-3 pl-3 py-2 text-xs font-bold text-clinic-text focus:outline-none focus:border-clinic-primary transition-all text-right" />
                    </div>

                    <button type="button" onclick="sendDoctorMessage()" class="w-9 h-9 rounded-2xl bg-clinic-primary text-white flex items-center justify-center shrink-0 shadow-xs hover:opacity-90">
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

    <!-- 🔹 Client-Side JavaScript Logic -->
    <script>
        // Filter tabs
        const filterBtns = document.querySelectorAll('.chat-filter-btn');
        const chatCards = document.querySelectorAll('.chat-item-card');

        filterBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                filterBtns.forEach(b => {
                    b.classList.remove('bg-clinic-primary', 'text-white', 'shadow-xs');
                    b.classList.add('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');
                });
                btn.classList.add('bg-clinic-primary', 'text-white', 'shadow-xs');
                btn.classList.remove('bg-clinic-bg-subtle', 'text-clinic-muted', 'border', 'border-clinic-border/60');

                const filter = btn.getAttribute('data-filter');
                chatCards.forEach(card => {
                    const isUnread = card.getAttribute('data-unread') === 'true';
                    const isUrgent = card.getAttribute('data-urgent') === 'true';
                    const hasAttachment = card.getAttribute('data-attachment') === 'true';

                    if (filter === 'all') {
                        card.classList.remove('hidden');
                    } else if (filter === 'unread' && isUnread) {
                        card.classList.remove('hidden');
                    } else if (filter === 'urgent' && isUrgent) {
                        card.classList.remove('hidden');
                    } else if (filter === 'attachment' && hasAttachment) {
                        card.classList.remove('hidden');
                    } else {
                        card.classList.add('hidden');
                    }
                });
            });
        });

        // Chat Drawer Modal
        const chatDrawer = document.getElementById('active-chat-drawer');
        const drawerBody = chatDrawer.querySelector('div');

        function openChatConversation(chatId, parentName, childName, isUrgent) {
            document.getElementById('chat-header-child').textContent = childName;
            document.getElementById('chat-header-parent').textContent = parentName;
            
            const urgentPill = document.getElementById('chat-header-urgent-pill');
            if (isUrgent === 'true') {
                urgentPill.classList.remove('hidden');
            } else {
                urgentPill.classList.add('hidden');
            }

            chatDrawer.classList.remove('pointer-events-none', 'opacity-0');
            drawerBody.classList.remove('translate-y-full');

            // Scroll messages to bottom
            const container = document.getElementById('chat-messages-container');
            container.scrollTop = container.scrollHeight;
        }

        function closeChatConversation() {
            drawerBody.classList.add('translate-y-full');
            setTimeout(() => {
                chatDrawer.classList.add('pointer-events-none', 'opacity-0');
            }, 250);
        }

        function insertQuickReply(text) {
            const input = document.getElementById('doctor-chat-input');
            input.value = text;
            input.focus();
        }

        function sendDoctorMessage() {
            const input = document.getElementById('doctor-chat-input');
            const text = input.value.trim();
            if (!text) return;

            const container = document.getElementById('chat-messages-container');
            const now = new Date();
            const timeStr = now.toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' });

            const msgDiv = document.createElement('div');
            msgDiv.className = 'flex flex-col items-end max-w-[85%] mr-auto space-y-1';
            msgDiv.innerHTML = `
                <div class="p-3 rounded-3xl rounded-tl-xs bg-clinic-primary text-white text-xs leading-relaxed shadow-xs">
                    ${text}
                </div>
                <div class="flex items-center gap-1 text-[9px] font-mono text-clinic-muted px-2">
                    <span>${timeStr}</span>
                    <span class="material-symbols-outlined text-clinic-primary text-[13px]">done_all</span>
                </div>
            `;
            container.appendChild(msgDiv);
            input.value = '';
            container.scrollTop = container.scrollHeight;

            showToast('تم إرسال الرد الطبي بنجاح');
        }

        function toggleAudioMock(btn) {
            const icon = btn.querySelector('span');
            if (icon.textContent === 'play_arrow') {
                icon.textContent = 'pause';
                showToast('تشغيل التسجيل الصوتي للأم (0:34)...');
                setTimeout(() => {
                    icon.textContent = 'play_arrow';
                }, 3500);
            } else {
                icon.textContent = 'play_arrow';
            }
        }

        function showToast(msg) {
            const toast = document.getElementById('toast-notification');
            const text = document.getElementById('toast-text');
            text.textContent = msg;
            toast.classList.remove('pointer-events-none', 'opacity-0', '-translate-y-12');
            toast.classList.add('translate-y-0');
            setTimeout(() => {
                toast.classList.add('pointer-events-none', 'opacity-0', '-translate-y-12');
                toast.classList.remove('translate-y-0');
            }, 3000);
        }
    </script>
</x-mobile.layout>
