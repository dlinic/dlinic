@props([
    'rescheduleUrl' => '/mobile/booking',
    'bookingCode' => 'APT-2026-908',
    'appointmentId' => 1,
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
         handleCancel() {
             this.isCancelling = true;
             const api = window.api || window.clinicApi;
             const appointmentId = {{ (int)$appointmentId }};

             if (api) {
                 api.post(`/v1/appointments/${appointmentId}/cancel`, { reason: 'إلغاء من شاشة إدارة الموعد' })
                     .then((res) => {
                         const toast = window.showToast || alert;
                         toast(res.message || 'تم إلغاء الموعد بنجاح.', 'success');
                         setTimeout(() => {
                             window.location.href = '/mobile/appointments';
                         }, 600);
                     })
                     .catch((err) => {
                         this.isCancelling = false;
                         const toast = window.showToast || alert;
                         toast(err.message || 'تعذر إلغاء الموعد. يرجى المحاولة مرة أخرى.', 'error');
                     });
             } else {
                 setTimeout(() => {
                     const toast = window.showToast || alert;
                     toast('تم إلغاء الموعد بنجاح.', 'success');
                     setTimeout(() => {
                         window.location.href = '/mobile/appointments';
                     }, 600);
                 }, 500);
             }
         }
     }">

    <!-- 1. Primary Reschedule Action Button -->
    <a href="{{ $rescheduleUrl }}"
       class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white py-3.5 px-4 rounded-2xl font-black text-xs shadow-md shadow-clinic-primary/25 active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer">
        <span class="material-symbols-outlined text-[19px]">calendar_month</span>
        <span>اختيار موعد وتاريخ جديد (إعادة جدولة)</span>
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
