@props([
    'appointmentId' => null,
    'bookingId' => '',
    'refund' => [],
])

{{--
    ==============================================================================
    🌟 Cancel Appointment Bottom Sheet Modal Component
    ==============================================================================
--}}
<div id="cancel-appointment-modal"
     class="fixed inset-0 z-50 flex items-end justify-center bg-black/60 backdrop-blur-xs opacity-0 pointer-events-none transition-opacity duration-300 select-none">
    <div id="cancel-modal-sheet"
         class="w-full sm:max-w-[412px] bg-clinic-card rounded-t-3xl border-t border-x border-clinic-border p-5 space-y-4 text-start transform translate-y-full transition-transform duration-300 shadow-2xl">
        <!-- Top Drag Handle -->
        <div class="w-12 h-1.5 bg-clinic-muted/30 rounded-full mx-auto"></div>

        <!-- Header -->
        <div class="flex items-center gap-3 border-b border-clinic-border/50 pb-3">
            <div class="w-10 h-10 rounded-2xl bg-rose-500/15 text-rose-600 flex items-center justify-center shrink-0 border border-rose-500/25">
                <span class="material-symbols-outlined text-[22px]">warning</span>
            </div>
            <div class="min-w-0">
                <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.booking.appointment_details.cancel_modal_title') }}</h3>
                <span class="text-[10px] text-clinic-muted font-bold block mt-0.5">{{ __('mobile.booking.appointment_details.ticket_number_label', ['id' => $bookingId]) }}</span>
            </div>
        </div>

        <p class="text-xs text-clinic-muted leading-relaxed font-medium">
            {{ __('mobile.booking.appointment_details.cancel_confirm_question') }}
        </p>

        <!-- Reason Selection -->
        <div class="space-y-2">
            <label class="text-[11px] font-bold text-clinic-text block">{{ __('mobile.booking.appointment_details.cancel_reason_label') }}</label>
            <div class="space-y-1.5 text-xs max-h-48 overflow-y-auto">
                <label class="flex items-center gap-2 p-2.5 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40 transition-colors">
                    <input type="radio" name="cancel_reason" data-category="emergency" value="{{ __('mobile.booking.appointment_details.cancel_reasons.emergency') }}" checked class="text-clinic-primary focus:ring-clinic-primary"/>
                    <span class="text-clinic-text font-medium text-[11px]">{{ __('mobile.booking.appointment_details.cancel_reasons.emergency') }}</span>
                </label>
                <label class="flex items-center gap-2 p-2.5 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40 transition-colors">
                    <input type="radio" name="cancel_reason" data-category="schedule_conflict" value="{{ __('mobile.booking.appointment_details.cancel_reasons.schedule_conflict') }}" class="text-clinic-primary focus:ring-clinic-primary"/>
                    <span class="text-clinic-text font-medium text-[11px]">{{ __('mobile.booking.appointment_details.cancel_reasons.schedule_conflict') }}</span>
                </label>
                <label class="flex items-center gap-2 p-2.5 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40 transition-colors">
                    <input type="radio" name="cancel_reason" data-category="health_improved" value="{{ __('mobile.booking.appointment_details.cancel_reasons.health_improved') }}" class="text-clinic-primary focus:ring-clinic-primary"/>
                    <span class="text-clinic-text font-medium text-[11px]">{{ __('mobile.booking.appointment_details.cancel_reasons.health_improved') }}</span>
                </label>
                <label class="flex items-center gap-2 p-2.5 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40 transition-colors">
                    <input type="radio" name="cancel_reason" data-category="financial" value="{{ __('mobile.booking.appointment_details.cancel_reasons.financial') }}" class="text-clinic-primary focus:ring-clinic-primary"/>
                    <span class="text-clinic-text font-medium text-[11px]">{{ __('mobile.booking.appointment_details.cancel_reasons.financial') }}</span>
                </label>
                <label class="flex items-center gap-2 p-2.5 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40 transition-colors">
                    <input type="radio" name="cancel_reason" data-category="distance_traffic" value="{{ __('mobile.booking.appointment_details.cancel_reasons.distance_traffic') }}" class="text-clinic-primary focus:ring-clinic-primary"/>
                    <span class="text-clinic-text font-medium text-[11px]">{{ __('mobile.booking.appointment_details.cancel_reasons.distance_traffic') }}</span>
                </label>
                <label class="flex items-center gap-2 p-2.5 rounded-xl border border-clinic-border/70 bg-clinic-bg-subtle cursor-pointer hover:border-clinic-primary/40 transition-colors">
                    <input type="radio" name="cancel_reason" data-category="other" value="{{ __('mobile.booking.appointment_details.cancel_reasons.other') }}" class="text-clinic-primary focus:ring-clinic-primary"/>
                    <span class="text-clinic-text font-medium text-[11px]">{{ __('mobile.booking.appointment_details.cancel_reasons.other') }}</span>
                </label>
            </div>
            <!-- Custom Details Input -->
            <div class="pt-1">
                <input type="text"
                       id="cancel-custom-notes-input"
                       placeholder="{{ __('mobile.booking.appointment_details.cancel_notes_placeholder') }}"
                       maxlength="200"
                       class="w-full text-[11px] p-2.5 rounded-xl border border-clinic-border/80 bg-clinic-card text-clinic-text placeholder:text-clinic-muted focus:outline-none focus:border-clinic-primary">
            </div>
        </div>

        <!-- Refund notice: the clinic's own refund window, and what this booking gets back now -->
        @if (! empty($refund['policy']))
        @php
            $refundAmount = __('mobile.backend.common.egp_amount', ['amount' => number_format((float) ($refund['amount'] ?? 0), 0)]);
            $refundLine = null;
            if (! empty($refund['is_paid'])) {
                $refundLine = ! empty($refund['refundable_now'])
                    ? __(! empty($refund['is_online']) ? 'mobile.booking.appointment_details.refund_now_online' : 'mobile.booking.appointment_details.refund_now_cash', ['amount' => $refundAmount])
                    : __('mobile.booking.appointment_details.refund_now_none', ['amount' => $refundAmount]);
            }
            $noRefund = ! empty($refund['is_paid']) && empty($refund['refundable_now']);
        @endphp
        <div class="{{ $noRefund ? 'bg-rose-500/10 border-rose-500/25' : 'bg-amber-500/10 border-amber-500/20' }} border rounded-2xl p-2.5 text-start flex items-start gap-2">
            <span class="material-symbols-outlined text-[17px] {{ $noRefund ? 'text-rose-600' : 'text-amber-600' }} shrink-0 mt-0.5">account_balance_wallet</span>
            <div class="text-[10.5px] {{ $noRefund ? 'text-rose-700 dark:text-rose-300' : 'text-amber-900 dark:text-amber-300' }} leading-relaxed space-y-1">
                <span class="font-black block text-[11px]">{{ __('mobile.booking.appointment_details.refund_policy_title') }}</span>
                <span class="block">{{ $refund['policy'] }}</span>
                @if ($refundLine)
                    <span class="block font-black">{{ $refundLine }}</span>
                @endif
            </div>
        </div>
        @endif

        <div class="grid grid-cols-2 gap-2 pt-2">
            <button type="button"
                    id="close-cancel-modal-btn"
                    class="w-full bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-text border border-clinic-border text-xs font-bold py-3 rounded-2xl transition-colors flex items-center justify-center cursor-pointer active:scale-[0.98]">
                <span>{{ __('mobile.booking.appointment_details.go_back_btn') }}</span>
            </button>

            <button type="button"
                    id="confirm-cancel-api-btn"
                    class="w-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">check</span>
                <span>{{ __('mobile.booking.appointment_details.confirm_cancel_yes') }}</span>
            </button>
        </div>
    </div>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
    (function () {
        const openModalBtn = document.getElementById('open-cancel-modal-btn');
        const closeModalBtn = document.getElementById('close-cancel-modal-btn');
        const confirmCancelBtn = document.getElementById('confirm-cancel-api-btn');
        const cancelModal = document.getElementById('cancel-appointment-modal');
        const cancelSheet = document.getElementById('cancel-modal-sheet');
        const cancelModalLabels = @js(\Illuminate\Support\Facades\Lang::get('mobile.booking.appointment_details'));
        const cancelRefundedLine = @js(__('mobile.booking.appointment_details.refund_done_online', ['amount' => __('mobile.backend.common.egp_amount', ['amount' => number_format((float) ($refund['amount'] ?? 0), 0)])]));

        const cancelAppointmentId = {{ (int)$appointmentId }};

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
                const reason = checkedRadio ? checkedRadio.value : cancelModalLabels.default_cancel_reason;
                const category = checkedRadio ? (checkedRadio.getAttribute('data-category') || 'emergency') : 'emergency';
                const customNotes = document.getElementById('cancel-custom-notes-input')?.value?.trim() || '';

                confirmCancelBtn.disabled = true;
                confirmCancelBtn.innerHTML = `
                    <span class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                    <span>${cancelModalLabels.cancelling_text}</span>
                `;

                const api = window.api || window.clinicApi;
                const showToast = window.showToast || function (msg) {
                    window.appAlert(msg);
                };

                const payload = {
                    cancellation_category: category,
                    cancellation_reason: customNotes || reason,
                    reason: customNotes ? `${reason}: ${customNotes}` : reason,
                    custom_notes: customNotes
                };

                const requestPromise = (api && typeof api.post === 'function')
                    ? api.post(`/v1/appointments/${cancelAppointmentId}/cancel`, payload)
                    : fetch(`/api/v1/appointments/${cancelAppointmentId}/cancel`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        },
                        body: JSON.stringify(payload)
                    }).then(res => res.json());

                requestPromise
                    .then((res) => {
                        showToast(res.message || cancelModalLabels.cancelled_toast, 'success');
                        closeModal();

                        // Update Badge to cancelled
                        const badge = document.getElementById('appointment-status-badge');
                        if (badge) {
                            badge.className = 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20 text-[10px] font-black px-2.5 py-1 rounded-xl shadow-2xs shrink-0 flex items-center gap-1.5';
                            badge.innerHTML = `<span>${cancelModalLabels.cancelled_badge}</span>`;
                        }

                        const refundedNow = (res?.data?.payment_status ?? res?.data?.data?.payment_status) === 'refunded';

                        // Replace actions footer with clean alert & book new appointment
                        const actionsWrapper = document.getElementById('appointment-actions-wrapper');
                        if (actionsWrapper) {
                            actionsWrapper.innerHTML = `
                                <div class="bg-rose-500/10 border border-rose-500/20 rounded-2xl p-3 text-center space-y-1">
                                    <span class="text-xs font-black text-rose-600 dark:text-rose-400 block">${cancelModalLabels.cancelled_title}</span>
                                    <p class="text-[11px] text-clinic-muted font-medium">${cancelModalLabels.cancelled_desc}</p>
                                    ${refundedNow ? `<p class="text-[11px] text-emerald-600 dark:text-emerald-400 font-bold">${cancelRefundedLine}</p>` : ''}
                                </div>
                                <a href="/mobile/booking"
                                   class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white py-3.5 px-4 rounded-2xl font-black text-xs shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center cursor-pointer text-center">
                                    <span>${cancelModalLabels.book_new_btn}</span>
                                </a>
                            `;
                        }
                    })
                    .catch((err) => {
                        confirmCancelBtn.disabled = false;
                        confirmCancelBtn.innerHTML = `<span>${cancelModalLabels.confirm_cancel_yes}</span>`;
                        showToast(err.message || cancelModalLabels.cancel_failed_toast, 'error');
                    });
            });
        }
    })();
</script>
