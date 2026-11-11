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
<div class="space-y-3 pt-1 select-none text-right"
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
                 if (window.showToast) window.showToast('تعذر الاتصال بخدمة إلغاء المواعيد. لم يتم تغيير الموعد.', 'error');
                 return;
             }

             const payload = {
                 cancellation_category: this.cancellationCategory,
                 cancellation_reason: this.cancellationReason,
                 reason: this.cancellationReason || 'إلغاء من شاشة إدارة الموعد'
             };

             api.post(`/v1/appointments/${rescheduleAppointmentId}/cancel`, payload)
                 .then((res) => {
                     if (window.showToast) window.showToast(res.message || 'تم إلغاء الموعد.', 'success');
                     setTimeout(() => { window.location.href = '/mobile/appointments'; }, 600);
                 })
                 .catch((err) => {
                     this.isCancelling = false;
                     if (window.showToast) window.showToast(err.message || 'تعذر إلغاء الموعد. لم يتم تغييره.', 'error');
                 });
         }
     }">

    <!-- 1. Primary Reschedule Action Button -->
    <a href="{{ $rescheduleUrl }}"
       class="w-full bg-clinic-primary text-white border border-clinic-primary py-3.5 px-4 rounded-2xl font-black text-xs flex items-center justify-center gap-2 cursor-pointer">
        <span class="material-symbols-outlined text-[19px]">calendar_month</span>
        <span>اختيار موعد جديد</span>
    </a>

    <!-- 2. Destructive Cancel Action Button -->
    <button type="button"
            @click="showCancelModal = true"
            class="w-full bg-rose-500/10 hover:bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/25 rounded-2xl py-3.5 px-4 text-center font-black text-xs transition-all cursor-pointer active:scale-[0.98] shadow-2xs flex items-center justify-center gap-2">
        <span class="material-symbols-outlined text-[19px]">cancel</span>
        <span>تأكيد إلغاء الموعد نهائياً</span>
    </button>

    <!-- 3. Cancel Confirmation Modal -->
    <x-mobile.booking.reschedule-cancel.cancel-modal
        :bookingCode="$bookingCode"
        :appointmentId="$appointmentId"
    />
</div>
