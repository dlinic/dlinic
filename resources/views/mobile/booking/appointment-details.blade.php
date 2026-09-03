<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>تفاصيل التذكرة والباركود - {{ $data['doctor_name'] }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/appointments" 
            title="تذكرة الكشف والباركود" 
            subtitle="بيانات الحجز ورمز تسجيل الحضور" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right" id="appointment-details-container">
            
            <!-- بطاقة التذكرة الرقمية الفاخرة -->
            <div class="bg-clinic-card rounded-3xl border border-clinic-border overflow-hidden shadow-xs relative">
                
                <!-- الشريط العلوي للتذكرة -->
                <div class="bg-clinic-primary p-4 text-white flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-2xl bg-white/15 backdrop-blur-xs flex items-center justify-center">
                            <span class="material-symbols-outlined text-[20px]">confirmation_number</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-white/80 block">رقم التذكرة الإلكترونية</span>
                            <span class="text-xs font-mono font-black tracking-wider" id="ticket-booking-code">{{ $data['booking_id'] }}</span>
                        </div>
                    </div>

                    @php
                        $statusKey = $data['status_key'] ?? 'confirmed';
                        $statusBadgeClass = match($statusKey) {
                            'confirmed' => 'bg-emerald-500 text-white',
                            'cancelled', 'rejected' => 'bg-rose-500 text-white',
                            'rescheduled', 'pending' => 'bg-amber-500 text-white',
                            default => 'bg-emerald-500 text-white',
                        };
                    @endphp
                    <span class="{{ $statusBadgeClass }} text-[9px] font-black px-2.5 py-1 rounded-full shadow-2xs" id="appointment-status-badge">
                        {{ $data['status'] }}
                    </span>
                </div>

                <!-- جسم التذكرة -->
                <div class="p-4 space-y-3.5">
                    
                    <!-- بيانات الطبيب والخدمة -->
                    <div class="flex items-center justify-between border-b border-clinic-border/50 pb-3">
                        <div class="flex items-center gap-3">
                            <img src="{{ $data['avatar'] }}" alt="{{ $data['doctor_name'] }}" class="w-12 h-12 rounded-2xl object-cover border border-clinic-border shadow-2xs" />
                            <div>
                                <h4 class="text-xs font-black text-clinic-text">{{ $data['doctor_name'] }}</h4>
                                <span class="text-[10px] text-clinic-muted font-medium">{{ $data['doctor_specialty'] }}</span>
                                <span class="text-[10px] text-clinic-primary font-bold block mt-0.5">{{ $data['service'] }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- بيانات المريض المسجل -->
                    <div class="flex items-center justify-between bg-clinic-bg-subtle/70 px-3 py-2 rounded-xl border border-clinic-border/40 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">person</span>
                            <span class="font-bold text-clinic-text">{{ $data['patient_name'] }}</span>
                        </div>
                        <span class="font-mono text-clinic-muted text-[11px]">{{ $data['patient_phone'] }}</span>
                    </div>

                    <!-- شبكة بيانات الموعد والتكلفة -->
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border/40 space-y-0.5">
                            <span class="text-[9px] text-clinic-muted font-bold block">التاريخ واليوم:</span>
                            <span class="font-bold text-clinic-text text-[11px] block">{{ $data['date'] }}</span>
                        </div>

                        <div class="bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border/40 space-y-0.5">
                            <span class="text-[9px] text-clinic-muted font-bold block">التوقيت المحدد:</span>
                            <span class="font-mono font-black text-clinic-primary text-xs block">{{ $data['time'] }}</span>
                        </div>

                        <div class="bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border/40 space-y-0.5">
                            <span class="text-[9px] text-clinic-muted font-bold block">قيمة الكشف:</span>
                            <span class="font-black text-clinic-text text-xs block">{{ $data['fee'] }}</span>
                        </div>

                        <div class="bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border/40 space-y-0.5">
                            <span class="text-[9px] text-clinic-muted font-bold block">حالة السداد:</span>
                            <span class="font-bold text-emerald-600 dark:text-emerald-400 text-[10px] block truncate">{{ $data['paid_status'] }}</span>
                        </div>
                    </div>

                    <!-- الباركود / QR Code لدخول العيادة -->
                    <div class="pt-2 border-t border-dashed border-clinic-border/60 flex flex-col items-center space-y-2 text-center">
                        <div class="p-3 bg-white rounded-2xl shadow-2xs border border-slate-200">
                            <img src="{{ $data['qr_code'] }}" alt="QR Code" class="w-36 h-36" />
                        </div>
                        <span class="text-[10px] text-clinic-muted font-bold">امسح الرمز في كشك الاستقبال بالعيادة لتسجيل الحضور فوراً</span>
                    </div>
                </div>
            </div>

            <!-- كارت العنوان وخريطة الفرع -->
            <div class="bg-clinic-card rounded-3xl border border-clinic-border p-4 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                            <span class="material-symbols-outlined text-[18px]">location_on</span>
                        </div>
                        <div>
                            <h4 class="text-xs font-black text-clinic-text">{{ $data['branch_name'] }}</h4>
                            <span class="text-[10px] text-clinic-muted font-medium block">{{ $data['branch_address'] }}</span>
                        </div>
                    </div>
                </div>

                <div class="pt-1 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5 text-xs text-clinic-muted">
                        <span class="material-symbols-outlined text-[16px]">call</span>
                        <span class="font-mono font-bold text-[11px]">{{ $data['branch_phone'] ?? '19XXX' }}</span>
                    </div>

                    <a href="{{ $data['map_url'] }}" 
                       target="_blank" 
                       rel="noopener noreferrer"
                       class="bg-clinic-primary-soft hover:bg-clinic-primary text-clinic-primary hover:text-white border border-clinic-primary/20 text-[11px] font-bold px-3 py-1.5 rounded-xl transition-all shadow-2xs flex items-center gap-1 cursor-pointer">
                        <span class="material-symbols-outlined text-[14px]">map</span>
                        <span>فتح في خرائط Google</span>
                    </a>
                </div>
            </div>

            <!-- كارت إرشادات التحضير للكشف -->
            <div class="bg-clinic-card rounded-3xl border border-clinic-border p-4 shadow-xs space-y-3">
                <div class="flex items-center gap-2 border-b border-clinic-border/50 pb-2.5">
                    <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/20">
                        <span class="material-symbols-outlined text-[18px]">medical_services</span>
                    </div>
                    <div>
                        <h4 class="text-xs font-black text-clinic-text">إرشادات التحضير للكشف</h4>
                        <span class="text-[10px] text-clinic-muted font-medium">نصائح وإرشادات لضمان دقة الفحص وسرعة الدخول</span>
                    </div>
                </div>

                <ul class="space-y-2 text-xs">
                    @foreach ($data['instructions'] ?? [] as $instruction)
                        <li class="flex items-start gap-2 text-clinic-muted leading-relaxed">
                            <span class="material-symbols-outlined text-[15px] text-emerald-500 shrink-0 mt-0.5">check_circle</span>
                            <span>{{ $instruction }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <!-- أزرار الإجراءات وإدارة الموعد -->
            <div class="space-y-2 pt-1" id="appointment-actions-wrapper">
                <!-- زر متابعة الطابور الحي -->
                <a href="{{ route('mobile.booking.queue-tracker', ['appointment_id' => $data['id'] ?? $data['appointment_id']]) }}" 
                   class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">hourglass_top</span>
                    <span>متابعة طابور العيادة الحي</span>
                </a>

                @if(!in_array($data['status_key'] ?? '', ['cancelled', 'rejected', 'completed']))
                    <div class="grid grid-cols-2 gap-2" id="manage-appointment-buttons">
                        <!-- زر إعادة جدولة الموعد -->
                        <a href="{{ route('mobile.booking.reschedule-cancel', ['appointment_id' => $data['id'] ?? $data['appointment_id'], 'booking_code' => $data['booking_id'], 'action' => 'reschedule']) }}" 
                           class="bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border text-xs font-bold py-2.5 rounded-2xl transition-colors flex items-center justify-center gap-1.5 cursor-pointer shadow-2xs">
                            <span class="material-symbols-outlined text-[16px]">edit_calendar</span>
                            <span>إعادة جدولة</span>
                        </a>

                        <!-- زر إلغاء الموعد -->
                        <button type="button" 
                                id="open-cancel-modal-btn"
                                class="bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 border border-rose-500/25 text-xs font-bold py-2.5 rounded-2xl transition-colors flex items-center justify-center gap-1.5 cursor-pointer shadow-2xs">
                            <span class="material-symbols-outlined text-[16px]">cancel</span>
                            <span>إلغاء الموعد</span>
                        </button>
                    </div>
                @endif
            </div>

        </div>
    </div>

    <!-- 🔹 نافذة منبثقة لتأكيد إلغاء الموعد (Cancel Modal Sheet) -->
    <div id="cancel-appointment-modal" class="fixed inset-0 z-50 flex items-end justify-center bg-black/60 backdrop-blur-xs opacity-0 pointer-events-none transition-opacity duration-300">
        <div id="cancel-modal-sheet" class="w-full sm:max-w-[412px] bg-clinic-card rounded-t-3xl border-t border-clinic-border p-5 space-y-4 text-right transform translate-y-full transition-transform duration-300 shadow-xl">
            <div class="w-12 h-1.5 bg-clinic-muted/30 rounded-full mx-auto"></div>

            <div class="flex items-center gap-3 border-b border-clinic-border/50 pb-3">
                <div class="w-10 h-10 rounded-2xl bg-rose-500/15 text-rose-600 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[22px]">warning</span>
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">تأكيد إلغاء موعد الكشف</h3>
                    <span class="text-[10px] text-clinic-muted font-medium">رقم التذكرة: {{ $data['booking_id'] }}</span>
                </div>
            </div>

            <p class="text-xs text-clinic-muted leading-relaxed">
                هل أنت متأكد من رغبتك في إلغاء هذا الموعد؟ سيتم إتاحة السلوت الزمني لمرضى آخرين فوراً.
            </p>

            <!-- اختيار سبب الإلغاء -->
            <div class="space-y-2">
                <label class="text-[11px] font-bold text-clinic-text block">يرجى تحديد سبب الإلغاء:</label>
                <div class="space-y-1.5 text-xs">
                    <label class="flex items-center gap-2 p-2 rounded-xl border border-clinic-border bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40">
                        <input type="radio" name="cancel_reason" value="ظرف طارئ غير متوقع" checked class="text-clinic-primary focus:ring-clinic-primary" />
                        <span class="text-clinic-text">ظرف طارئ غير متوقع</span>
                    </label>
                    <label class="flex items-center gap-2 p-2 rounded-xl border border-clinic-border bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40">
                        <input type="radio" name="cancel_reason" value="تغيير الموعد لتاريخ آخر" class="text-clinic-primary focus:ring-clinic-primary" />
                        <span class="text-clinic-text">تغيير الموعد لتاريخ آخر</span>
                    </label>
                    <label class="flex items-center gap-2 p-2 rounded-xl border border-clinic-border bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40">
                        <input type="radio" name="cancel_reason" value="تحسنت الحالة الصحية بفضل الله" class="text-clinic-primary focus:ring-clinic-primary" />
                        <span class="text-clinic-text">تحسنت الحالة الصحية بفضل الله</span>
                    </label>
                </div>
            </div>

            <!-- أزرار اتخاذ القرار -->
            <div class="grid grid-cols-2 gap-2 pt-2">
                <button type="button" 
                        id="confirm-cancel-api-btn"
                        class="w-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">check</span>
                    <span>نعم، ألغِ الموعد</span>
                </button>

                <button type="button" 
                        id="close-cancel-modal-btn"
                        class="w-full bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-text border border-clinic-border text-xs font-bold py-3 rounded-2xl transition-colors flex items-center justify-center cursor-pointer">
                    <span>تراجع</span>
                </button>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const api = window.api || window.clinicApi;
            const showToast = window.showToast || alert;
            const openModalBtn = document.getElementById('open-cancel-modal-btn');
            const closeModalBtn = document.getElementById('close-cancel-modal-btn');
            const confirmCancelBtn = document.getElementById('confirm-cancel-api-btn');
            const cancelModal = document.getElementById('cancel-appointment-modal');
            const cancelSheet = document.getElementById('cancel-modal-sheet');

            const appointmentId = {{ (int)($data['id'] ?? $data['appointment_id'] ?? 1) }};

            function openModal() {
                if (!cancelModal || !cancelSheet) return;
                cancelModal.classList.remove('opacity-0', 'pointer-events-none');
                cancelModal.classList.add('opacity-100', 'pointer-events-auto');
                setTimeout(() => {
                    cancelSheet.classList.remove('translate-y-full');
                    cancelSheet.classList.add('translate-y-0');
                }, 20);
            }

            function closeModal() {
                if (!cancelModal || !cancelSheet) return;
                cancelSheet.classList.remove('translate-y-0');
                cancelSheet.classList.add('translate-y-full');
                setTimeout(() => {
                    cancelModal.classList.remove('opacity-100', 'pointer-events-auto');
                    cancelModal.classList.add('opacity-0', 'pointer-events-none');
                }, 300);
            }

            if (openModalBtn) openModalBtn.addEventListener('click', openModal);
            if (closeModalBtn) closeModalBtn.addEventListener('click', closeModal);
            if (cancelModal) {
                cancelModal.addEventListener('click', (e) => {
                    if (e.target === cancelModal) closeModal();
                });
            }

            if (confirmCancelBtn) {
                confirmCancelBtn.addEventListener('click', () => {
                    const checkedRadio = document.querySelector('input[name="cancel_reason"]:checked');
                    const reason = checkedRadio ? checkedRadio.value : 'ظرف طارئ';

                    confirmCancelBtn.disabled = true;
                    confirmCancelBtn.innerHTML = `
                        <span class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                        <span>جاري الإلغاء...</span>
                    `;

                    api.post(`/v1/appointments/${appointmentId}/cancel`, { reason })
                        .then((res) => {
                            showToast(res.message || 'تم إلغاء الموعد بنجاح.', 'success');
                            closeModal();

                            // Update Badge
                            const badge = document.getElementById('appointment-status-badge');
                            if (badge) {
                                badge.className = 'bg-rose-500 text-white text-[9px] font-black px-2.5 py-1 rounded-full shadow-2xs';
                                badge.textContent = 'ملغي';
                            }

                            // Remove cancel/reschedule buttons
                            const manageBtns = document.getElementById('manage-appointment-buttons');
                            if (manageBtns) manageBtns.remove();
                        })
                        .catch((err) => {
                            confirmCancelBtn.disabled = false;
                            confirmCancelBtn.innerHTML = `<span>نعم، ألغِ الموعد</span>`;
                            showToast(err.message || 'تعذر إلغاء الموعد. يرجى المحاولة مرة أخرى.', 'error');
                        });
                });
            }
        });
    </script>
    @endpush
</x-mobile.layout>
