@props([
    'rescheduleUrl' => '#',
    'bookingCode' => '',
    'appointmentId' => null,
])

{{--
    ==============================================================================
    🌟 Reschedule & Cancel Action Buttons Component matching media_1790036160266.png
    ==============================================================================
--}}
<div class="space-y-3 pt-1 select-none text-start"
     x-data="{
         showCancelModal: false,
         isCancelling: false,
         cancellationCategory: 'emergency',
         cancellationReason: '',
         handleCancel() {
             this.isCancelling = true;
             const api = window.api || window.clinicApi;
             const rescheduleAppointmentId = {{ (int)$appointmentId }};

             if (!api || !Number.isInteger(rescheduleAppointmentId) || rescheduleAppointmentId < 1) {
                 this.isCancelling = false;
                 if (window.showToast) window.showToast(@js(__('mobile.booking.reschedule_comp.conn_error')), 'error');
                 return;
             }

             const payload = {
                 cancellation_category: this.cancellationCategory,
                 cancellation_reason: this.cancellationReason,
                 reason: this.cancellationReason || @js(__('mobile.booking.reschedule_comp.default_reason'))
             };

             api.post(`/v1/appointments/${rescheduleAppointmentId}/cancel`, payload)
                 .then((res) => {
                     if (window.showToast) window.showToast(res.message || @js(__('mobile.booking.reschedule_comp.cancelled_toast')), 'success');
                     setTimeout(() => { window.location.href = '/mobile/appointments'; }, 600);
                 })
                 .catch((err) => {
                     this.isCancelling = false;
                     if (window.showToast) window.showToast(err.message || @js(__('mobile.booking.reschedule_comp.cancel_failed_toast')), 'error');
                 });
         }
     }">

    <!-- 1. Primary Reschedule Action Button -->
    <a href="{{ $rescheduleUrl }}"
       class="w-full bg-clinic-primary text-white border border-clinic-primary py-3.5 px-4 rounded-2xl font-black text-xs flex items-center justify-center gap-2 cursor-pointer">
        <span class="material-symbols-outlined text-[19px]">calendar_month</span>
        <span>{{ __('mobile.booking.reschedule_comp.choose_new_slot') }}</span>
    </a>

    <!-- 2. Destructive Cancel Action Button -->
    <button type="button"
            @click="showCancelModal = true"
            class="w-full bg-rose-500/10 hover:bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/25 rounded-2xl py-3.5 px-4 text-center font-black text-xs transition-all cursor-pointer active:scale-[0.98] shadow-2xs flex items-center justify-center gap-2">
        <span class="material-symbols-outlined text-[19px]">cancel</span>
        <span>{{ __('mobile.booking.reschedule_comp.confirm_cancel_final') }}</span>
    </button>

    <!-- 3. Cancel Confirmation Modal -->
    <x-mobile.booking.reschedule-cancel.cancel-modal
        :bookingCode="$bookingCode"
        :appointmentId="$appointmentId"
    />
</div>
