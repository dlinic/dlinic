@props([
    'appointmentId' => 1,
    'bookingId' => 'APT-2026-908',
])

{{--
    ==============================================================================
    🌟 Cancel Appointment Bottom Sheet Modal Component
    ==============================================================================
--}}
<div id="cancel-appointment-modal"
     class="fixed inset-0 z-50 flex items-end justify-center bg-black/60 backdrop-blur-xs opacity-0 pointer-events-none transition-opacity duration-300 select-none">
    <div id="cancel-modal-sheet"
         class="w-full sm:max-w-[412px] bg-clinic-card rounded-t-3xl border-t border-x border-clinic-border p-5 space-y-4 text-right transform translate-y-full transition-transform duration-300 shadow-2xl">
        <!-- Top Drag Handle -->
        <div class="w-12 h-1.5 bg-clinic-muted/30 rounded-full mx-auto"></div>

        <!-- Header -->
        <div class="flex items-center gap-3 border-b border-clinic-border/50 pb-3">
            <div class="w-10 h-10 rounded-2xl bg-rose-500/15 text-rose-600 flex items-center justify-center shrink-0 border border-rose-500/25">
                <span class="material-symbols-outlined text-[22px]">warning</span>
            </div>
            <div class="min-w-0">
                <h3 class="text-xs font-black text-clinic-text">تأكيد إلغاء موعد الكشف</h3>
                <span class="text-[10px] text-clinic-muted font-bold block mt-0.5">رقم التذكرة: {{ $bookingId }}</span>
            </div>
        </div>

        <p class="text-xs text-clinic-muted leading-relaxed font-medium">
            هل أنت متأكد من رغبتك في إلغاء هذا الموعد؟ سيتم إتاحة السلوت الزمني فوراً لمرضى آخرين على قائمة الانتظار.
        </p>

        <!-- Reason Selection -->
        <div class="space-y-2">
            <label class="text-[11px] font-bold text-clinic-text block">يرجى تحديد سبب الإلغاء:</label>
            <div class="space-y-1.5 text-xs">
                <label
                    class="flex items-center gap-2 p-2.5 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40 transition-colors">
                    <input type="radio" name="cancel_reason" value="ظرف طارئ غير متوقع" checked class="text-clinic-primary focus:ring-clinic-primary"/>
                    <span class="text-clinic-text font-medium">ظرف طارئ غير متوقع</span>
                </label>
                <label
                    class="flex items-center gap-2 p-2.5 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40 transition-colors">
                    <input type="radio" name="cancel_reason" value="تغيير الموعد لتاريخ آخر" class="text-clinic-primary focus:ring-clinic-primary"/>
                    <span class="text-clinic-text font-medium">تغيير الموعد لتاريخ آخر</span>
                </label>
                <label
                    class="flex items-center gap-2 p-2.5 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40 transition-colors">
                    <input type="radio" name="cancel_reason" value="تحسنت الحالة الصحية بفضل الله" class="text-clinic-primary focus:ring-clinic-primary"/>
                    <span class="text-clinic-text font-medium">تحسنت الحالة الصحية بفضل الله</span>
                </label>
            </div>
        </div>

        <!-- Action Decision Buttons -->
        <div class="grid grid-cols-2 gap-2 pt-2">
            <button type="button"
                    id="confirm-cancel-api-btn"
                    class="w-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">check</span>
                <span>نعم، ألغِ الموعد</span>
            </button>

            <button type="button"
                    id="close-cancel-modal-btn"
                    class="w-full bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-text border border-clinic-border text-xs font-bold py-3 rounded-2xl transition-colors flex items-center justify-center cursor-pointer active:scale-[0.98]">
                <span>تراجع</span>
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        const openModalBtn = document.getElementById('open-cancel-modal-btn');
        const closeModalBtn = document.getElementById('close-cancel-modal-btn');
        const confirmCancelBtn = document.getElementById('confirm-cancel-api-btn');
        const cancelModal = document.getElementById('cancel-appointment-modal');
        const cancelSheet = document.getElementById('cancel-modal-sheet');

        const appointmentId = {{ (int)$appointmentId }};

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
            cancelModal.addEventListener('click', function (e) {
                if (e.target === cancelModal) closeModal();
            });
        }

        if (confirmCancelBtn) {
            confirmCancelBtn.addEventListener('click', function () {
                const checkedRadio = document.querySelector('input[name="cancel_reason"]:checked');
                const reason = checkedRadio ? checkedRadio.value : 'ظرف طارئ';

                confirmCancelBtn.disabled = true;
                confirmCancelBtn.innerHTML = `
                    <span class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                    <span>جاري الإلغاء...</span>
                `;

                const api = window.api || window.clinicApi;
                const showToast = window.showToast || function (msg) {
                    alert(msg);
                };

                const requestPromise = (api && typeof api.post === 'function')
                    ? api.post(`/v1/appointments/${appointmentId}/cancel`, {reason})
                    : fetch(`/api/v1/appointments/${appointmentId}/cancel`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        },
                        body: JSON.stringify({reason})
                    }).then(res => res.json());

                requestPromise
                    .then((res) => {
                        showToast(res.message || 'تم إلغاء الموعد بنجاح.', 'success');
                        closeModal();

                        // Update Badge
                        const badge = document.getElementById('appointment-status-badge');
                        if (badge) {
                            badge.className = 'bg-rose-500/20 text-rose-300 border border-rose-400/30 text-[10px] font-black px-2.5 py-1 rounded-full shadow-2xs shrink-0';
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
    })();
</script>
