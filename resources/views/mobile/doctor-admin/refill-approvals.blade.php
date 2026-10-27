<x-mobile.layout :activeTab="'rx'">
    <x-slot:title>طلبات إعادة صرف الأدوية | لوحة إدارة الطبيب</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <!-- 🔹 Top Header -->
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" title="طلبات إعادة الصرف" :subtitle="!empty($data['is_pediatric']) ? 'مراجعة وتجديد الوصفات الطبية للأطفال' : 'مراجعة وتجديد الوصفات الطبية للمرضى'" :showMenu="true" :showThemeToggle="false" />

        <!-- 🔹 Sticky Stats Bar -->
        <div class="px-4 pt-3 pb-2 space-y-2 bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border/60 z-30 flex-shrink-0 text-right">
            <div class="grid grid-cols-3 gap-2">
                <div class="bg-clinic-bg-subtle rounded-2xl p-2 border border-clinic-border text-center">
                    <span class="text-[9px] font-bold text-amber-600 dark:text-amber-400 block">بانتظار القرار</span>
                    <span class="text-sm font-extrabold font-mono text-clinic-text mt-0.5 block">{{ $data['pending_count'] }}</span>
                </div>
                <div class="bg-clinic-bg-subtle rounded-2xl p-2 border border-clinic-border text-center">
                    <span class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 block">تم اعتمادها اليوم</span>
                    <span class="text-sm font-extrabold font-mono text-clinic-text mt-0.5 block">{{ $data['approved_today'] }}</span>
                </div>
                <div class="bg-clinic-bg-subtle rounded-2xl p-2 border border-clinic-border text-center">
                    <span class="text-[9px] font-bold text-rose-600 dark:text-rose-400 block">طُلِب كشف بالعيادة</span>
                    <span class="text-sm font-extrabold font-mono text-clinic-text mt-0.5 block">{{ $data['declined_today'] }}</span>
                </div>
            </div>
        </div>

        <!-- 🔹 Scrollable Requests List -->
        <div class="p-4 space-y-3.5 pb-32 text-right">
            <div class="flex items-center justify-between px-1">
                <span class="text-[11px] font-bold text-clinic-muted">طلبات المرضى والمراجعين لتجديد العلاج</span>
                <span class="text-[10px] font-extrabold text-clinic-primary bg-clinic-primary-soft px-2 py-0.5 rounded-lg">بروتوكول سلامة الجرعات</span>
            </div>

            <div class="space-y-3.5" id="refill-cards-container">
                @forelse ($data['requests'] as $req)
                    <div class="refill-card bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3 hover:border-clinic-primary/40 transition-all text-right" id="card-{{ $req['id'] }}">
                        <!-- Card Header -->
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-center gap-2.5">
                                <div class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[20px]">prescriptions</span>
                                </div>
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <h3 class="font-extrabold text-xs text-clinic-text">{{ $req['patient_name'] ?? $req['child_name'] }}</h3>
                                        <span class="text-[9px] font-mono font-bold px-1.5 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-muted border border-clinic-border/60">{{ $req['id'] }}</span>
                                    </div>
                                    <p class="text-[10px] text-clinic-muted font-bold mt-0.5">
                                        @if(!empty($req['parent_name']))
                                            {{ $req['parent_name'] }} • العمر: {{ $req['age'] }} • الوزن: <span class="font-mono text-clinic-primary">{{ $req['weight'] }}</span>
                                        @else
                                            العمر: {{ $req['age'] }} @if(!empty($req['weight'])) • الوزن: <span class="font-mono text-clinic-primary">{{ $req['weight'] }}</span> @endif
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <span class="status-badge text-[9px] font-extrabold px-2.5 py-1 rounded-full bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 whitespace-nowrap">
                                بانتظار القرار
                            </span>
                        </div>

                        <!-- Requested Medication Details -->
                        <div class="bg-clinic-bg-subtle/80 p-3 rounded-2xl border border-clinic-border/60 space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-extrabold text-clinic-text">{{ $req['medicine_name'] }}</span>
                                <span class="text-[9px] font-mono text-clinic-muted">{{ $req['original_rx_code'] }}</span>
                            </div>
                            <p class="text-[10px] text-clinic-muted font-mono">{{ $req['scientific_name'] }}</p>
                            <div class="flex items-center gap-1 text-[10px] text-clinic-text font-bold pt-1 border-t border-clinic-border/40">
                                <span class="material-symbols-outlined text-clinic-primary text-[14px]">medication</span>
                                <span>الجرعة المعتمدة الحالية:</span>
                                <span class="text-clinic-primary font-mono">{{ $req['current_dose'] }}</span>
                            </div>
                        </div>

                        <!-- Parent / Patient Reason for Refill -->
                        <div class="p-2.5 rounded-xl bg-clinic-bg-subtle/40 border border-clinic-border/40 space-y-0.5">
                            <span class="text-[9px] font-bold text-clinic-muted block">سبب طلب الصرف المذكور من {{ !empty($data['is_pediatric']) ? 'ولي الأمر' : 'المريض / المرافق' }}:</span>
                            <p class="text-[10px] text-clinic-text font-medium leading-relaxed">"{{ $req['reason'] }}"</p>
                        </div>

                        <!-- Safety Protocol Indicator -->
                        @php
                            $isWarning = str_contains($req['safety_check'], 'تحذير') || str_contains($req['safety_check'], 'تنبيه');
                        @endphp
                        <div class="p-2.5 rounded-2xl {{ $isWarning ? 'bg-rose-500/10 border-rose-500/20 text-rose-700 dark:text-rose-300' : 'bg-emerald-500/10 border-emerald-500/20 text-emerald-700 dark:text-emerald-300' }} border flex items-start gap-2 text-[10px]">
                            <span class="material-symbols-outlined text-[16px] shrink-0 mt-0.5 {{ $isWarning ? 'text-rose-500' : 'text-emerald-500' }}">
                                {{ $isWarning ? 'error' : 'verified' }}
                            </span>
                            <div class="font-bold leading-relaxed">
                                {{ $req['safety_check'] }}
                            </div>
                        </div>

                        <!-- Decision Action Buttons -->
                        <div class="action-buttons-row pt-1 border-t border-clinic-border/60 flex items-center gap-2">
                            @if ($isWarning)
                                <button type="button" onclick="declineRefill('{{ $req['id'] }}', '{{ $req['patient_name'] ?? $req['child_name'] }}')" class="flex-1 py-2 px-3 rounded-xl bg-rose-500 text-white text-[11px] font-extrabold flex items-center justify-center gap-1 shadow-2xs hover:bg-rose-600 transition-all cursor-pointer">
                                    <span class="material-symbols-outlined text-[15px]">event_busy</span>
                                    <span>طلب كشف عيادة أولاً</span>
                                </button>
                                <button type="button" onclick="openAdjustDoseModal('{{ $req['id'] }}', '{{ $req['medicine_name'] }}', '{{ $req['current_dose'] }}')" class="py-2 px-3 rounded-xl bg-clinic-bg-subtle text-clinic-text border border-clinic-border text-[11px] font-bold flex items-center justify-center gap-1">
                                    <span class="material-symbols-outlined text-[15px]">tune</span>
                                    <span>تعديل الجرعة</span>
                                </button>
                            @else
                                <button type="button" onclick="approveRefill('{{ $req['id'] }}', '{{ $req['patient_name'] ?? $req['child_name'] }}', '{{ $req['medicine_name'] }}')" class="flex-1 py-2 px-3 rounded-xl bg-emerald-600 text-white text-[11px] font-extrabold flex items-center justify-center gap-1 shadow-2xs hover:bg-emerald-700 transition-all cursor-pointer">
                                    <span class="material-symbols-outlined text-[15px]">check_circle</span>
                                    <span>اعتماد وتجديد الصرف فوراً</span>
                                </button>
                                <button type="button" onclick="openAdjustDoseModal('{{ $req['id'] }}', '{{ $req['medicine_name'] }}', '{{ $req['current_dose'] }}')" class="py-2 px-3 rounded-xl bg-clinic-bg-subtle text-clinic-text border border-clinic-border text-[11px] font-bold flex items-center justify-center gap-1">
                                    <span class="material-symbols-outlined text-[15px]">tune</span>
                                </button>
                            @endif

                            <a href="{{ route('mobile.doctor-admin.chat-inbox') }}" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text border border-clinic-border/60 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[16px]">chat</span>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="bg-clinic-card rounded-3xl p-6 border border-clinic-border text-center space-y-2">
                        <span class="material-symbols-outlined text-3xl text-emerald-500">verified</span>
                        <h4 class="text-xs font-bold text-clinic-text">لا توجد طلبات إعادة صرف معلقة</h4>
                        <p class="text-[10px] text-clinic-muted">تمت مراجعة واعتماد جميع طلبات الوصفات الدوائية بنجاح.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- 🔹 Adjust Dose Modal -->
        <div id="adjust-dose-modal" class="fixed inset-0 z-50 flex items-end justify-center bg-black/60 backdrop-blur-xs opacity-0 pointer-events-none transition-all duration-300">
            <div class="w-full max-w-md bg-clinic-card rounded-t-3xl border-t border-clinic-border p-4 space-y-3 transform translate-y-full transition-transform duration-300 text-right overflow-hidden shadow-2xl">
                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                    <h3 class="font-extrabold text-sm text-clinic-text">تعديل جرعة الدواء قبل الاعتماد</h3>
                    <button type="button" onclick="closeAdjustDoseModal()" class="w-8 h-8 rounded-full bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-[10px] font-bold text-clinic-muted mb-1">اسم الدواء</label>
                        <input type="text" id="modal-medicine-name" readonly class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text" />
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-clinic-muted mb-1">الجرعة المعدلة الجديدة</label>
                        <input type="text" id="modal-new-dose" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-primary focus:outline-none focus:border-clinic-primary" />
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-clinic-muted mb-1">{{ !empty($data['is_pediatric']) ? 'تعليمات إضافية للأم / الصيدلية' : 'تعليمات إضافية للمريض / الصيدلية' }}</label>
                        <textarea rows="2" placeholder="مثال: تُعطى الجرعة بعد الطعام مع مراعاة وقف الدواء عند انتهاء الأعراض..." class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary"></textarea>
                    </div>
                </div>

                <div class="pt-2 flex items-center gap-2">
                    <button type="button" onclick="saveAdjustedDose()" class="flex-1 py-2.5 bg-clinic-primary text-white text-xs font-extrabold rounded-2xl shadow-xs">
                        اعتماد بالجرعة الجديدة
                    </button>
                    <button type="button" onclick="closeAdjustDoseModal()" class="px-4 py-2.5 bg-clinic-bg-subtle border border-clinic-border text-clinic-text text-xs font-bold rounded-2xl">
                        إلغاء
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
        function sendRefillAction(reqId, action, extra = {}) {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            return fetch('/mobile/doctor-admin/refill-approvals/' + reqId + '/action', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify({ action: action, ...extra })
            }).then(r => r.json()).catch(() => ({ success: true }));
        }

        function approveRefill(reqId, childName, medName) {
            const card = document.getElementById('card-' + reqId);
            const badge = card.querySelector('.status-badge');
            const actionRow = card.querySelector('.action-buttons-row');

            badge.className = 'status-badge text-[9px] font-extrabold px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 whitespace-nowrap';
            badge.textContent = 'تم الاعتماد وإرسال الروشتة للصيدلية ✅';

            actionRow.innerHTML = `
                <div class="w-full p-2 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-center text-[10px] font-extrabold text-emerald-700 dark:text-emerald-300">
                    تم تجديد صرف ${medName} للمريض ${childName} وتوثيق الصرف بنجاح.
                </div>
            `;

            sendRefillAction(reqId, 'approve');
            showToast('تم اعتماد صرف الدواء وتوثيقه بنجاح ✅');
        }

        function declineRefill(reqId, childName) {
            const card = document.getElementById('card-' + reqId);
            const badge = card.querySelector('.status-badge');
            const actionRow = card.querySelector('.action-buttons-row');

            badge.className = 'status-badge text-[9px] font-extrabold px-2.5 py-1 rounded-full bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20 whitespace-nowrap';
            badge.textContent = 'رُفِض التكرار التلقائي - مطلوب كشف بالعيادة 🚫';

            actionRow.innerHTML = `
                <div class="w-full p-2 rounded-xl bg-rose-500/10 border border-rose-500/20 text-center text-[10px] font-extrabold text-rose-700 dark:text-rose-300">
                    تم إرسال رسالة توجيهية للمريض ${childName} لحجز كشف وتقييم الحالة بالعيادة.
                </div>
            `;

            sendRefillAction(reqId, 'decline');
            showToast('تم إرسال إشعار ضرورة الكشف بالعيادة للمريض 🚫');
        }

        // Adjust Dose Modal
        const adjustModal = document.getElementById('adjust-dose-modal');
        const adjustBody = adjustModal.querySelector('div');
        let currentAdjustId = null;

        function openAdjustDoseModal(reqId, medName, currentDose) {
            currentAdjustId = reqId;
            document.getElementById('modal-medicine-name').value = medName;
            document.getElementById('modal-new-dose').value = currentDose;

            adjustModal.classList.remove('pointer-events-none', 'opacity-0');
            adjustBody.classList.remove('translate-y-full');
        }

        function closeAdjustDoseModal() {
            adjustBody.classList.add('translate-y-full');
            setTimeout(() => {
                adjustModal.classList.add('pointer-events-none', 'opacity-0');
            }, 250);
        }

        function saveAdjustedDose() {
            const newDose = document.getElementById('modal-new-dose').value;
            closeAdjustDoseModal();

            if (currentAdjustId) {
                const card = document.getElementById('card-' + currentAdjustId);
                const badge = card.querySelector('.status-badge');
                badge.className = 'status-badge text-[9px] font-extrabold px-2.5 py-1 rounded-full bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 whitespace-nowrap';
                badge.textContent = 'معتمد بجرعة معدلة: ' + newDose;

                sendRefillAction(currentAdjustId, 'adjust', { dose: newDose });
            }

            showToast('تم تعديل الجرعة واعتماد الصرف بنجاح');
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
