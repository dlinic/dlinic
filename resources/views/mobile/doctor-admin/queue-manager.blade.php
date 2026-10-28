<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>إدارة وتنظيم طابور العيادة - {{ $data['clinic_name'] ?? 'العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">
        <!-- 🔹 1. رأس الصفحة القياسي (مع زر الرجوع للوحة التحكم) -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                :backUrl="route('mobile.doctor-admin.dashboard')"
                title="إدارة وتنظيم طابور العيادة"
                subtitle="متابعة وترتيب دخول الكشوفات لحظياً"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 2. المحتوى القابل للتمرير -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-6 text-right" id="queue-manager-container">

            <!-- 🌟 2.1 شريط ملخص الطابور والتحكم السريع -->
            <div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-4 shadow-xs space-y-3">
                <div class="grid grid-cols-3 gap-2 text-center">
                    <div class="bg-clinic-bg-subtle/80 rounded-2xl p-2.5 border border-clinic-border/50 space-y-0.5">
                        <span class="text-[10px] text-clinic-muted font-bold block">إجمالي اليوم</span>
                        <span class="text-sm font-black text-clinic-text font-mono block">{{ $data['live_queue']['total_today'] ?? 18 }}</span>
                        <span class="text-[9px] text-emerald-600 font-bold block">{{ $data['live_queue']['completed_count'] ?? 15 }} مكتمل</span>
                    </div>
                    <div class="bg-clinic-primary/5 rounded-2xl p-2.5 border border-clinic-primary/20 space-y-0.5">
                        <span class="text-[10px] text-clinic-primary font-bold block">بالانتظار الآن</span>
                        <span class="text-sm font-black text-clinic-primary font-mono block" id="summary-waiting-count">{{ $data['live_queue']['waiting_count'] ?? 3 }}</span>
                        <span class="text-[9px] text-clinic-muted font-bold block">التالي: #{{ $data['live_queue']['next_ticket'] ?? 13 }}</span>
                    </div>
                    <div class="bg-emerald-500/5 rounded-2xl p-2.5 border border-emerald-500/20 space-y-0.5">
                        <span class="text-[10px] text-emerald-600 font-bold block">داخل الغرفة</span>
                        <span class="text-sm font-black text-emerald-600 font-mono block">#{{ $data['live_queue']['current_ticket'] ?? 12 }}</span>
                        <span class="text-[9px] text-emerald-500 font-bold block flex items-center justify-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>نشط الآن</span>
                        </span>
                    </div>
                </div>

                <!-- زر فتح مودال الحجز المباشر (Walk-in) -->
                <button type="button" onclick="openWalkInModal()" class="w-full bg-gradient-to-r from-clinic-primary/15 via-clinic-primary/10 to-clinic-accent/15 hover:from-clinic-primary/20 hover:to-clinic-accent/20 text-clinic-primary border border-clinic-primary/30 rounded-2xl py-3 px-4 text-xs font-black flex items-center justify-center gap-2 transition-all active:scale-[0.98] shadow-xs cursor-pointer">
                    <span class="material-symbols-outlined text-[19px]">person_add</span>
                    <span>+ تسجيل حجز مباشر بالعيادة (Walk-in)</span>
                </button>
            </div>

            <!-- 🌟 2.2 تعليمات ترتيب الطابور -->
            <div class="flex items-center justify-between px-1">
                <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-clinic-primary"></span>
                    <span>كشوفات وحالات الطابور اللحظي</span>
                </h4>
                <span class="text-[10px] text-clinic-muted font-bold flex items-center gap-1">
                    <span class="material-symbols-outlined text-[13px]">drag_indicator</span>
                    <span>اسحب لإعادة الترتيب</span>
                </span>
            </div>

            <!-- 🌟 2.3 قائمة بطاقات المرضى بالطابور -->
            <div id="live-queue-patient-list" class="space-y-3">
                @foreach ($data['live_queue']['queue_patients'] as $index => $qp)
                    @php
                        $isInside = ($qp['status'] === 'inside');
                        $isNext = str_contains($qp['status_label'] ?? '', 'التالي');
                    @endphp
                    <div id="patient-row-{{ $qp['ticket'] }}" data-ticket="{{ $qp['ticket'] }}" data-status="{{ $qp['status'] }}" class="patient-queue-card bg-clinic-card rounded-2xl border p-3.5 space-y-3 shadow-xs hover:border-clinic-primary/40 transition-all text-right {{ $isInside ? 'border-emerald-500/40 bg-emerald-500/5 ring-1 ring-emerald-500/20' : 'border-clinic-border/80' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="ticket-badge w-10 h-10 rounded-2xl {{ $isInside ? 'bg-emerald-500 text-white shadow-xs' : 'bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 shadow-2xs' }} font-mono font-black flex items-center justify-center text-xs shrink-0">
                                    #{{ $qp['ticket'] }}
                                </span>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <h4 class="text-xs font-black text-clinic-text truncate">{{ $qp['name'] }}</h4>
                                        @if (!empty($qp['is_walkin']))
                                            <span class="bg-amber-500/10 text-amber-600 border border-amber-500/20 text-[9px] font-bold px-1.5 py-0.2 rounded-md">حجز عيادة</span>
                                        @endif
                                    </div>
                                    <p class="text-[10px] text-clinic-muted font-bold truncate mt-0.5">{{ $qp['service'] }} • <span class="font-mono text-clinic-primary">{{ $qp['age'] }}</span></p>
                                </div>
                            </div>

                            <div class="status-badge-container shrink-0">
                                @if ($isInside)
                                    <span class="inline-flex items-center gap-1.5 text-[10px] font-black bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 px-2.5 py-1 rounded-xl shadow-2xs">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        <span>داخل غرفة الكشف الآن</span>
                                    </span>
                                @elseif ($isNext)
                                    <span class="inline-flex items-center gap-1.5 text-[10px] font-black bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 px-2.5 py-1 rounded-xl shadow-2xs">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        <span>{{ $qp['status_label'] }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold bg-slate-500/10 text-slate-500 dark:text-slate-400 border border-slate-500/20 px-2.5 py-1 rounded-xl">
                                        {{ $qp['status_label'] }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- شريط العمليات التشغيلية (أيقونات فقط للأدوات والسحب) -->
                        <div class="pt-2 border-t border-clinic-border/50 flex items-center justify-between text-xs gap-2">
                            <div class="flex items-center gap-1 text-[11px] text-clinic-muted font-mono font-bold shrink-0">
                                <span class="material-symbols-outlined text-[14px] text-clinic-primary">schedule</span>
                                <span>الوصول: {{ $qp['arrival_time'] }}</span>
                            </div>

                            <div class="action-buttons-container flex items-center gap-1.5">
                                @if ($isInside)
                                    <a href="{{ route('mobile.doctor-admin.rx-builder', ['ticket' => $qp['ticket']]) }}" class="h-8 px-2.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white flex items-center gap-1 text-[11px] font-bold shadow-2xs transition-all active:scale-95" title="بدء الفحص والروشتة">
                                        <span class="material-symbols-outlined text-[15px]">stethoscope</span>
                                        <span>جلسة الكشف</span>
                                    </a>

                                    <button type="button" onclick="finishExamination('{{ $qp['ticket'] }}', '{{ $qp['name'] }}')" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-rose-500/10 dark:bg-slate-800 text-slate-700 hover:text-rose-600 border border-clinic-border/70 flex items-center justify-center transition-all active:scale-90 shadow-2xs cursor-pointer" title="إنهاء الكشف والخروج">
                                        <span class="material-symbols-outlined text-[16px] text-emerald-600 hover:text-rose-600">check_circle</span>
                                    </button>
                                @else
                                    <!-- زر إدخال المريض (أيقونة فقط) -->
                                    <button type="button" onclick="admitPatientToRoom('{{ $qp['ticket'] }}', '{{ $qp['name'] }}')" class="w-8 h-8 rounded-xl bg-emerald-500/10 hover:bg-emerald-500 text-emerald-600 hover:text-white border border-emerald-500/25 flex items-center justify-center transition-all active:scale-90 shadow-2xs cursor-pointer" title="دخول غرفة الكشف">
                                        <span class="material-symbols-outlined text-[17px]">meeting_room</span>
                                    </button>

                                    <!-- زر إرسال إشعار فوري (أيقونة فقط) -->
                                    <button type="button" onclick="sendPatientNotification('{{ $qp['ticket'] }}', '{{ $qp['name'] }}')" class="w-8 h-8 rounded-xl bg-clinic-primary/10 hover:bg-clinic-primary text-clinic-primary hover:text-white border border-clinic-primary/25 flex items-center justify-center transition-all active:scale-90 shadow-2xs cursor-pointer" title="إرسال إشعار واهتزاز لهاتف المريض">
                                        <span class="material-symbols-outlined text-[17px]">notifications_active</span>
                                    </button>

                                    <!-- أيقونة السحب لترتيب الأدوار (Drag Handle) -->
                                    <div class="drag-handle w-8 h-8 rounded-xl bg-clinic-bg-subtle/80 hover:bg-clinic-card text-clinic-muted hover:text-clinic-text border border-clinic-border/50 flex items-center justify-center cursor-grab active:cursor-grabbing transition-all shadow-2xs select-none" title="اسحب لإعادة ترتيب الدور">
                                        <span class="material-symbols-outlined text-[18px]">drag_indicator</span>
                                    </div>
                                @endif

                                <!-- زر الاتصال السريع (أيقونة) -->
                                <a href="tel:{{ $qp['mother_phone'] }}" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-text border border-clinic-border/60 flex items-center justify-center transition-all active:scale-90 shadow-2xs shrink-0" title="اتصال">
                                    <span class="material-symbols-outlined text-[15px] text-emerald-600 dark:text-emerald-400">call</span>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- 🔹 3. شريط النداء السفلي الثابت (مساحة الفوتر الحصرية للشاشة) -->
    <x-slot:footer>
        <div class="p-3 sm:p-4 bg-clinic-card border-t border-clinic-border/60">
            <button type="button" onclick="callNextPatient()" class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white text-xs font-black py-3.5 px-4 rounded-2xl shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-[19px]">campaign</span>
                <span id="call-next-btn-text">نداء الدور للمريض التالي (تذكرة #{{ $data['live_queue']['next_ticket'] ?? 13 }})</span>
            </button>
        </div>
    </x-slot:footer>

    <!-- 🔹 Modals Slot: مودال الحجز المباشر بالعيادة (Walk-in Modal) -->
    <x-slot:modals>
        <div id="walkin-modal" class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs z-[70] {{ request()->has('open_walkin') ? 'opacity-100 pointer-events-auto' : 'opacity-0 pointer-events-none' }} transition-opacity duration-300 flex items-end justify-center">
            <div id="walkin-modal-card" class="w-full bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 transform {{ request()->has('open_walkin') ? 'translate-y-0' : 'translate-y-full' }} transition-transform duration-300 text-right select-none max-h-[85%] overflow-y-auto hide-scrollbar">
                <!-- مقبض سحب علوي -->
                <div class="w-12 h-1.5 bg-clinic-border/80 rounded-full mx-auto -mt-1 mb-1"></div>

                <!-- رأس المودال -->
                <div class="flex items-center justify-between pb-2.5 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2.5">
                        <span class="w-10 h-10 rounded-2xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0 shadow-2xs">
                            <span class="material-symbols-outlined text-[20px]">person_add</span>
                        </span>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">تسجيل حجز مباشر بالعيادة (Walk-in)</h3>
                            <span class="text-[9.5px] text-clinic-muted font-bold block">تسجيل مريض حاضر بالاستقبال فورياً ومنحه دوراً بالطابور</span>
                        </div>
                    </div>
                    <button type="button" onclick="closeWalkInModal()" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center transition-transform active:scale-90 cursor-pointer shadow-2xs">
                        <span class="material-symbols-outlined text-[17px]">close</span>
                    </button>
                </div>

                <!-- حقول الحجز المباشر -->
                <div class="space-y-3 pt-1">
                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-text block">اسم المريض بالكامل <span class="text-rose-500">*</span></label>
                        <input type="text" id="walkin-name" placeholder="مثال: ياسمين أحمد محمود" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden" />
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label class="text-[11px] font-bold text-clinic-text block">رقم الهاتف <span class="text-rose-500">*</span></label>
                            <input type="tel" id="walkin-phone" placeholder="01xxxxxxxxx" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:border-clinic-primary outline-hidden dir-ltr text-right" />
                        </div>
                        <div class="space-y-1">
                            <label class="text-[11px] font-bold text-clinic-text block">السن</label>
                            <input type="text" id="walkin-age" placeholder="مثال: 29 سنة" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden" />
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-text block">نوع الكشف / الخدمة المطلوبة</label>
                        <select id="walkin-service" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden">
                            <option value="كشف عيادة مستعجل">كشف عيادة مستعجل</option>
                            <option value="استشارة وفحص متابعة">استشارة وفحص متابعة</option>
                            <option value="طوارئ عاجلة 🚨">طوارئ عاجلة 🚨</option>
                        </select>
                    </div>
                </div>

                <!-- زر الإدراج الفوري -->
                <div class="pt-2">
                    <button type="button" onclick="submitWalkInPatient()" class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white text-xs font-black py-3 px-4 rounded-2xl shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">add_task</span>
                        <span>إدراج المريض فوراً في طابور اليوم ⚡</span>
                    </button>
                </div>
            </div>
        </div>
    </x-slot:modals>

    <!-- 🔹 Scripts for Queue Operations, Modal & Drag & Drop -->
    <script>
        function openWalkInModal() {
            const modal = document.getElementById('walkin-modal');
            const card = document.getElementById('walkin-modal-card');
            if (!modal || !card) return;
            modal.classList.remove('opacity-0', 'pointer-events-none');
            modal.classList.add('opacity-100', 'pointer-events-auto');
            setTimeout(() => {
                card.classList.remove('translate-y-full');
                card.classList.add('translate-y-0');
                const nameInput = document.getElementById('walkin-name');
                if (nameInput) nameInput.focus();
            }, 10);
        }

        function closeWalkInModal() {
            const modal = document.getElementById('walkin-modal');
            const card = document.getElementById('walkin-modal-card');
            if (!modal || !card) return;
            card.classList.remove('translate-y-0');
            card.classList.add('translate-y-full');
            setTimeout(() => {
                modal.classList.remove('opacity-100', 'pointer-events-auto');
                modal.classList.add('opacity-0', 'pointer-events-none');
            }, 300);
        }

        let nextGeneratedTicket = 16;
        function submitWalkInPatient() {
            const name = document.getElementById('walkin-name')?.value?.trim();
            const phone = document.getElementById('walkin-phone')?.value?.trim() || '01000000000';
            const age = document.getElementById('walkin-age')?.value?.trim() || '25 سنة';
            const service = document.getElementById('walkin-service')?.value || 'كشف عيادة مستعجل';

            if (!name) {
                if (window.showToast) window.showToast('يرجى كتابة اسم المريض لتسجيل الحجز المباشر ⚠️', 'warning');
                return;
            }

            const ticket = nextGeneratedTicket++;
            const now = new Date();
            const timeStr = now.toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' });

            const list = document.getElementById('live-queue-patient-list');
            if (list) {
                const newRow = document.createElement('div');
                newRow.id = `patient-row-${ticket}`;
                newRow.setAttribute('data-ticket', ticket);
                newRow.setAttribute('data-status', 'waiting');
                newRow.className = 'patient-queue-card bg-clinic-card rounded-2xl border border-clinic-border/80 p-3.5 space-y-3 shadow-xs hover:border-clinic-primary/40 transition-all text-right animate-fadeIn';
                newRow.innerHTML = `
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="ticket-badge w-10 h-10 rounded-2xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 shadow-2xs font-mono font-black flex items-center justify-center text-xs shrink-0">
                                #${ticket}
                            </span>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <h4 class="text-xs font-black text-clinic-text truncate">${name}</h4>
                                    <span class="bg-amber-500/10 text-amber-600 border border-amber-500/20 text-[9px] font-bold px-1.5 py-0.2 rounded-md">حجز عيادة</span>
                                </div>
                                <p class="text-[10px] text-clinic-muted font-bold truncate mt-0.5">${service} • <span class="font-mono text-clinic-primary">${age}</span></p>
                            </div>
                        </div>
                        <div class="status-badge-container shrink-0">
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold bg-slate-500/10 text-slate-500 dark:text-slate-400 border border-slate-500/20 px-2.5 py-1 rounded-xl">
                                بالانتظار (جديد)
                            </span>
                        </div>
                    </div>
                    <div class="pt-2 border-t border-clinic-border/50 flex items-center justify-between text-xs gap-2">
                        <div class="flex items-center gap-1 text-[11px] text-clinic-muted font-mono font-bold shrink-0">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">schedule</span>
                            <span>الوصول: ${timeStr}</span>
                        </div>
                        <div class="action-buttons-container flex items-center gap-1.5">
                            <button type="button" onclick="admitPatientToRoom('${ticket}', '${name}')" class="w-8 h-8 rounded-xl bg-emerald-500/10 hover:bg-emerald-500 text-emerald-600 hover:text-white border border-emerald-500/25 flex items-center justify-center transition-all active:scale-90 shadow-2xs cursor-pointer" title="دخول غرفة الكشف">
                                <span class="material-symbols-outlined text-[17px]">meeting_room</span>
                            </button>
                            <button type="button" onclick="sendPatientNotification('${ticket}', '${name}')" class="w-8 h-8 rounded-xl bg-clinic-primary/10 hover:bg-clinic-primary text-clinic-primary hover:text-white border border-clinic-primary/25 flex items-center justify-center transition-all active:scale-90 shadow-2xs cursor-pointer" title="إرسال إشعار واهتزاز لهاتف المريض">
                                <span class="material-symbols-outlined text-[17px]">notifications_active</span>
                            </button>
                            <div class="drag-handle w-8 h-8 rounded-xl bg-clinic-bg-subtle/80 hover:bg-clinic-card text-clinic-muted hover:text-clinic-text border border-clinic-border/50 flex items-center justify-center cursor-grab active:cursor-grabbing transition-all shadow-2xs select-none" title="اسحب لإعادة ترتيب الدور">
                                <span class="material-symbols-outlined text-[18px]">drag_indicator</span>
                            </div>
                            <a href="tel:${phone}" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-text border border-clinic-border/60 flex items-center justify-center transition-all active:scale-90 shadow-2xs shrink-0" title="اتصال">
                                <span class="material-symbols-outlined text-[15px] text-emerald-600">call</span>
                            </a>
                        </div>
                    </div>
                `;
                list.appendChild(newRow);
                initQueueDragAndDrop();
            }

            // Reset inputs & close modal
            document.getElementById('walkin-name').value = '';
            document.getElementById('walkin-phone').value = '';
            document.getElementById('walkin-age').value = '';
            closeWalkInModal();

            // Update badge counts
            const summaryCountEl = document.getElementById('summary-waiting-count');
            if (summaryCountEl) {
                const current = parseInt(summaryCountEl.textContent) || 3;
                summaryCountEl.textContent = current + 1;
            }

            if (window.showToast) {
                window.showToast(`تم تسجيل حجز Walk-in للمريض (${name}) برقم تذكرة #${ticket} بنجاح 🎟️`, 'success');
            }
        }

        function admitPatientToRoom(ticket, name) {
            const list = document.getElementById('live-queue-patient-list');
            if (!list) return;

            const allCards = list.querySelectorAll('.patient-queue-card');
            allCards.forEach(card => {
                if (card.classList.contains('border-emerald-500/40')) {
                    card.classList.remove('border-emerald-500/40', 'bg-emerald-500/5', 'ring-1', 'ring-emerald-500/20');
                    card.classList.add('border-clinic-border/80');
                    const badge = card.querySelector('.ticket-badge');
                    if (badge) {
                        badge.className = 'ticket-badge w-10 h-10 rounded-2xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 shadow-2xs font-mono font-black flex items-center justify-center text-xs shrink-0';
                    }
                    const statusContainer = card.querySelector('.status-badge-container');
                    if (statusContainer) {
                        statusContainer.innerHTML = '<span class="inline-flex items-center gap-1 text-[10px] font-bold bg-slate-500/10 text-slate-500 dark:text-slate-400 border border-slate-500/20 px-2.5 py-1 rounded-xl">تم الانتهاء</span>';
                    }
                }
            });

            const currentCard = document.getElementById(`patient-row-${ticket}`);
            if (currentCard) {
                currentCard.classList.remove('border-clinic-border/80');
                currentCard.classList.add('border-emerald-500/40', 'bg-emerald-500/5', 'ring-1', 'ring-emerald-500/20');
                const badge = currentCard.querySelector('.ticket-badge');
                if (badge) {
                    badge.className = 'ticket-badge w-10 h-10 rounded-2xl bg-emerald-500 text-white shadow-xs font-mono font-black flex items-center justify-center text-xs shrink-0';
                }
                const statusContainer = currentCard.querySelector('.status-badge-container');
                if (statusContainer) {
                    statusContainer.innerHTML = '<span class="inline-flex items-center gap-1.5 text-[10px] font-black bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 px-2.5 py-1 rounded-xl shadow-2xs"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span><span>داخل غرفة الكشف الآن</span></span>';
                }
                const actionsContainer = currentCard.querySelector('.action-buttons-container');
                if (actionsContainer) {
                    actionsContainer.innerHTML = `
                        <a href="/mobile/doctor-admin/rx-builder?ticket=${ticket}" class="h-8 px-2.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white flex items-center gap-1 text-[11px] font-bold shadow-2xs transition-all active:scale-95" title="بدء الفحص والروشتة">
                            <span class="material-symbols-outlined text-[15px]">stethoscope</span>
                            <span>جلسة الكشف</span>
                        </a>
                        <button type="button" onclick="finishExamination('${ticket}', '${name}')" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-rose-500/10 dark:bg-slate-800 text-slate-700 hover:text-rose-600 border border-clinic-border/70 flex items-center justify-center transition-all active:scale-90 shadow-2xs cursor-pointer" title="إنهاء الكشف والخروج">
                            <span class="material-symbols-outlined text-[16px] text-emerald-600 hover:text-rose-600">check_circle</span>
                        </button>
                    `;
                }
            }

            if (window.showToast) {
                window.showToast(`تم إدخال المريض (${name}) تذكرة #${ticket} لغرفة الكشف الآن 🚪🩺`, 'success');
            }
        }

        function sendPatientNotification(ticket, name) {
            if (window.showToast) {
                window.showToast(`تم إرسال إشعار واهتزاز لهاتف (${name}) تذكرة #${ticket}: "يرجى الاستعداد، دورك القادم" 📲`, 'info');
            }
        }

        function finishExamination(ticket, name) {
            const currentCard = document.getElementById(`patient-row-${ticket}`);
            if (currentCard) {
                currentCard.classList.remove('border-emerald-500/40', 'bg-emerald-500/5', 'ring-1', 'ring-emerald-500/20');
                currentCard.classList.add('border-clinic-border/60', 'opacity-60');
                const statusContainer = currentCard.querySelector('.status-badge-container');
                if (statusContainer) {
                    statusContainer.innerHTML = '<span class="inline-flex items-center gap-1 text-[10px] font-bold bg-slate-500/10 text-slate-500 border border-slate-500/20 px-2 py-0.5 rounded-xl">مكتمل ✅</span>';
                }
                const actionsContainer = currentCard.querySelector('.action-buttons-container');
                if (actionsContainer) {
                    actionsContainer.innerHTML = '<span class="text-[10px] text-clinic-muted font-bold">تم خروج المريض</span>';
                }
            }

            if (window.showToast) {
                window.showToast(`تم إنهاء كشف المريض (${name}) بنجاح ✅`, 'success');
            }
        }

        function callNextPatient() {
            if (window.showToast) {
                window.showToast('تم إرسال نداء الدور للمريض التالي على شاشة الانتظار وهاتفه 🔔', 'success');
            }
        }

        // 🔹 سحب وإفلات لإعادة ترتيب أدوار الطابور باللمس أو الماوس (Drag & Drop Reordering)
        let draggedCard = null;
        function initQueueDragAndDrop() {
            const list = document.getElementById('live-queue-patient-list');
            if (!list) return;

            const cards = list.querySelectorAll('.patient-queue-card');
            cards.forEach(card => {
                const handle = card.querySelector('.drag-handle');
                if (!handle) return;

                handle.onmousedown = () => {
                    card.setAttribute('draggable', 'true');
                };

                card.ondragstart = (e) => {
                    draggedCard = card;
                    card.classList.add('opacity-40', 'scale-[0.98]', 'border-clinic-primary');
                    if (e.dataTransfer) {
                        e.dataTransfer.effectAllowed = 'move';
                    }
                };

                card.ondragend = () => {
                    card.classList.remove('opacity-40', 'scale-[0.98]', 'border-clinic-primary');
                    card.removeAttribute('draggable');
                    draggedCard = null;
                };

                card.ondragover = (e) => {
                    e.preventDefault();
                    if (draggedCard && draggedCard !== card) {
                        const rect = card.getBoundingClientRect();
                        const next = (e.clientY - rect.top) / (rect.bottom - rect.top) > 0.5;
                        list.insertBefore(draggedCard, next ? card.nextSibling : card);
                    }
                };

                card.ondrop = (e) => {
                    e.preventDefault();
                    if (window.showToast) {
                        window.showToast('تم إعادة ترتيب أدوار الطابور بالسحب بنجاح 🔄', 'info');
                    }
                };

                // Touch drag support for mobile screens
                let touchStartY = 0;
                handle.ontouchstart = (e) => {
                    draggedCard = card;
                    touchStartY = e.touches[0].clientY;
                    card.classList.add('opacity-50', 'ring-2', 'ring-clinic-primary');
                };

                handle.ontouchmove = (e) => {
                    e.preventDefault();
                    const touchY = e.touches[0].clientY;
                    const elem = document.elementFromPoint(e.touches[0].clientX, touchY);
                    const targetCard = elem ? elem.closest('.patient-queue-card') : null;
                    if (targetCard && targetCard !== draggedCard && targetCard.parentNode === list) {
                        if (touchY > touchStartY) {
                            list.insertBefore(draggedCard, targetCard.nextSibling);
                        } else {
                            list.insertBefore(draggedCard, targetCard);
                        }
                        touchStartY = touchY;
                    }
                };

                handle.ontouchend = () => {
                    if (draggedCard) {
                        draggedCard.classList.remove('opacity-50', 'ring-2', 'ring-clinic-primary');
                        draggedCard = null;
                        if (window.showToast) {
                            window.showToast('تم حفظ الترتيب الجديد لأدوار الطابور 🔄', 'info');
                        }
                    }
                };
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            initQueueDragAndDrop();
        });
    </script>
</x-mobile.layout>
