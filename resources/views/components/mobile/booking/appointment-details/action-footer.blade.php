@props([
    'appointmentId' => null,
    'bookingId' => '',
    'statusKey' => 'unknown',
    'isConfirmedByPatient' => false,
    'refundedLine' => null,
])

{{--
    ==============================================================================
    🌟 Appointment Details Action Footer Component
    Live queue tracker, attendance confirmation, reschedule navigation, and cancel modal trigger.
    ==============================================================================
--}}
<div class="space-y-2.5 pt-1 select-none text-start" id="appointment-actions-wrapper">
    @if (in_array($statusKey, ['cancelled', 'rejected']))
        <!-- Alert Banner for Cancelled Appointment -->
        <div class="bg-rose-500/10 border border-rose-500/20 rounded-2xl p-3 text-center space-y-1">
            <span class="text-xs font-black text-rose-600 dark:text-rose-400 block">{{ __('mobile.booking.appointment_details.cancelled_title') }}</span>
            <p class="text-[11px] text-clinic-muted font-medium">{{ __('mobile.booking.appointment_details.cancelled_desc') }}</p>
            @if ($refundedLine)
                <p class="text-[11px] text-emerald-600 dark:text-emerald-400 font-bold">{{ $refundedLine }}</p>
            @endif
        </div>

        <a href="{{ route('mobile.booking') }}"
           class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white py-3.5 px-4 rounded-2xl font-black text-xs shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center cursor-pointer text-center">
            <span>{{ __('mobile.booking.appointment_details.book_new_btn') }}</span>
        </a>
    @else
        <!-- Attendance Confirmation Quick Action -->
        @if ($statusKey === 'confirmed')
            @if ($isConfirmedByPatient)
                <div class="bg-emerald-500/10 border border-emerald-500/25 rounded-2xl p-2.5 flex items-center justify-center gap-2 text-emerald-600 dark:text-emerald-400 text-xs font-bold shadow-2xs">
                    <span class="material-symbols-outlined text-[18px]">verified</span>
                    <span>{{ __('mobile.booking.appointment_details.attendance_already_confirmed') }}</span>
                </div>
            @else
                <button type="button"
                        id="confirm-attendance-btn"
                        class="w-full bg-emerald-600 hover:bg-emerald-700 text-white py-3 px-4 rounded-2xl font-black text-xs shadow-md shadow-emerald-600/20 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[19px]">event_available</span>
                    <span id="confirm-attendance-btn-text">{{ __('mobile.booking.appointment_details.attendance_confirm_btn') }}</span>
                </button>
            @endif
        @endif

        <!-- 1. Primary Action: Live Queue Tracker Button -->
        <a href="{{ route('mobile.booking.queue-tracker', ['appointment_id' => $appointmentId]) }}"
           class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white py-3.5 px-4 rounded-2xl font-black text-xs shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center cursor-pointer text-center">
            <span>{{ __('mobile.booking.appointment_details.track_live_queue_btn') }}</span>
        </a>

        <!-- 2. Secondary Actions Grid (Reschedule & Cancel) -->
        @if (!in_array($statusKey, ['cancelled', 'rejected', 'completed']))
            <div class="grid grid-cols-2 gap-2 text-xs" id="manage-appointment-buttons">
                <!-- Reschedule Appointment -->
                <a href="{{ route('mobile.booking.reschedule-cancel', ['appointment_id' => $appointmentId, 'booking_code' => $bookingId, 'action' => 'reschedule']) }}"
                   class="bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border rounded-2xl py-2.5 px-3 font-bold transition-all shadow-2xs active:scale-95 flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[17px] text-clinic-primary">edit_calendar</span>
                    <span>{{ __('mobile.booking.appointment_details.reschedule_btn') }}</span>
                </a>

                <!-- Cancel Appointment (Opens Bottom Sheet Modal) -->
                <button type="button"
                        id="open-cancel-modal-btn"
                        class="bg-rose-500/10 hover:bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/25 rounded-2xl py-2.5 px-3 font-bold transition-all shadow-2xs active:scale-95 flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[17px]">cancel</span>
                    <span>{{ __('mobile.booking.appointment_details.cancel_btn') }}</span>
                </button>
            </div>
        @endif
    @endif
</div>

<script>
    (function () {
        const confirmAttendanceBtn = document.getElementById('confirm-attendance-btn');
        if (!confirmAttendanceBtn) return;
        const apptActionLabels = @js(\Illuminate\Support\Facades\Lang::get('mobile.booking.appointment_details'));

        confirmAttendanceBtn.addEventListener('click', function () {
            confirmAttendanceBtn.disabled = true;
            const btnText = document.getElementById('confirm-attendance-btn-text');
            if (btnText) btnText.textContent = apptActionLabels.confirming_attendance;

            const api = window.api || window.clinicApi;
            const aptId = {{ (int) $appointmentId }};
            const showToast = window.showToast || function (m) { alert(m); };

            const req = (api && typeof api.post === 'function')
                ? api.post(`/v1/appointments/${aptId}/confirm-attendance`, {})
                : fetch(`/api/v1/appointments/${aptId}/confirm-attendance`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    }
                }).then(r => r.json());

            req.then((res) => {
                showToast(res.message || apptActionLabels.attendance_confirmed_toast, 'success');
                confirmAttendanceBtn.outerHTML = `
                    <div class="bg-emerald-500/10 border border-emerald-500/25 rounded-2xl p-2.5 flex items-center justify-center gap-2 text-emerald-600 dark:text-emerald-400 text-xs font-bold shadow-2xs animate-fadeIn">
                        <span class="material-symbols-outlined text-[18px]">verified</span>
                        <span>${apptActionLabels.attendance_confirmed_live}</span>
                    </div>
                `;
            }).catch((err) => {
                confirmAttendanceBtn.disabled = false;
                if (btnText) btnText.textContent = apptActionLabels.attendance_confirm_btn;
                showToast(err.message || apptActionLabels.attendance_failed_toast, 'error');
            });
        });
    })();
</script>
