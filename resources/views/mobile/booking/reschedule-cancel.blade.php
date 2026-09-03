<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>تعديل أو إلغاء الموعد - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 Header -->
        <x-mobile.header 
            :showBack="true" 
            backUrl="/mobile/appointments" 
            title="تعديل أو إلغاء الموعد" 
            subtitle="إدارة وتغيير تفاصيل الحجز" 
            :showMenu="true" 
            :showThemeToggle="true" 
        />

        <!-- 🔹 Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- كارت الموعد الحالي -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-xs font-black text-clinic-text">{{ $data['appointment']['doctor_name'] }}</h4>
                        <span class="text-[10px] text-clinic-muted font-medium">{{ $data['appointment']['service'] }}</span>
                    </div>
                    <span class="text-[9px] font-mono font-bold text-clinic-primary bg-clinic-bg-subtle px-2.5 py-1 rounded-lg border border-clinic-border">
                        {{ $data['appointment']['id'] }}
                    </span>
                </div>

                <div class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/40 flex items-center justify-between text-xs">
                    <span class="font-bold text-clinic-text">{{ $data['appointment']['date'] }}</span>
                    <span class="font-mono font-black text-clinic-primary">{{ $data['appointment']['time'] }}</span>
                </div>
            </div>

            <!-- سياسة التعديل والإلغاء -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs flex items-center gap-2.5 text-xs text-clinic-muted">
                <span class="material-symbols-outlined text-[18px] text-clinic-primary shrink-0">verified_user</span>
                <span class="text-[11px] font-medium leading-relaxed">{{ $data['policy'] }}</span>
            </div>

            <!-- خيارات الإجراء -->
            <div class="space-y-2.5 pt-2">
                <!-- خيار إعادة الجدولة -->
                <a href="{{ route('mobile.booking', ['reschedule_id' => $data['appointment']['raw_id'] ?? 1, 'branch_id' => $data['appointment']['branch_id'] ?? 1]) }}" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3.5 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">calendar_month</span>
                    <span>اختيار موعد وتاريخ جديد (إعادة جدولة)</span>
                </a>

                <!-- خيار إلغاء الموعد -->
                <button type="button" id="open-cancel-modal-btn" class="w-full bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 border border-rose-500/30 text-xs font-black py-3 rounded-2xl transition-all cursor-pointer flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[18px]">cancel</span>
                    <span>تأكيد إلغاء الموعد نهائياً</span>
                </button>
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
                    <span class="text-[10px] text-clinic-muted font-medium">رقم التذكرة: {{ $data['appointment']['id'] }}</span>
                </div>
            </div>

            <p class="text-xs text-clinic-muted leading-relaxed">
                هل أنت متأكد من رغبتك في إلغاء هذا الموعد؟ يمكنك دائماً إعادة الجدولة لموعد آخر في أي وقت.
            </p>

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

            const appointmentId = {{ (int)($data['appointment']['raw_id'] ?? 1) }};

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
                    confirmCancelBtn.disabled = true;
                    confirmCancelBtn.innerHTML = `
                        <span class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                        <span>جاري الإلغاء...</span>
                    `;

                    api.post(`/v1/appointments/${appointmentId}/cancel`, { reason: 'إلغاء من شاشة إدارة الموعد' })
                        .then((res) => {
                            showToast(res.message || 'تم إلغاء الموعد بنجاح.', 'success');
                            setTimeout(() => {
                                window.location.href = '/mobile/appointments';
                            }, 600);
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
