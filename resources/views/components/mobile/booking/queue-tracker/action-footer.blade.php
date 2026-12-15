@props([
    'appointmentId' => null,
    'bookingCode' => '',
    'clinicPhone' => null,
])

{{--
    ==============================================================================
    🌟 Queue Tracker Action Footer Component (Refresh & Ticket Links)
    ==============================================================================
--}}
<div class="space-y-2.5 pt-1 select-none text-start">
    <!-- 1. Primary Action: Manual Instant Refresh with Spin Animation -->
    <button type="button"
            id="refresh-queue-btn"
            class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white py-3.5 px-4 rounded-2xl font-black text-xs shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer">
        <span class="material-symbols-outlined text-[19px]" id="refresh-icon">refresh</span>
            <span id="refresh-text">{{ __('mobile.booking.queue_comp.refresh_btn') }}</span>
    </button>

    <!-- 2. Secondary Dual Action Grid -->
    <div class="grid grid-cols-2 gap-2 text-xs">
        <!-- Return to Appointment Ticket & QR -->
        <a href="{{ route('mobile.booking.appointment-details', ['appointment_id' => $appointmentId, 'booking_code' => $bookingCode]) }}"
           class="bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border rounded-2xl py-2.5 px-3 font-bold transition-all shadow-2xs active:scale-95 flex items-center justify-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[17px] text-clinic-primary">confirmation_number</span>
            <span>{{ __('mobile.booking.queue_comp.view_ticket_btn') }}</span>
        </a>

        @if ($clinicPhone)
        <a href="tel:{{ $clinicPhone }}"
           class="bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border rounded-2xl py-2.5 px-3 font-bold transition-all shadow-2xs active:scale-95 flex items-center justify-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[17px] text-emerald-600 dark:text-emerald-400">call</span>
            <span>{{ __('mobile.booking.queue_comp.call_clinic_btn') }}</span>
        </a>
        @endif
    </div>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
    (function () {
        const refreshBtn = document.getElementById('refresh-queue-btn');
        const refreshIcon = document.getElementById('refresh-icon');
        const refreshText = document.getElementById('refresh-text');
        const refreshLabel = @js(__('mobile.booking.queue_comp.refresh_btn'));
        const refreshingLabel = @js(__('mobile.booking.queue_comp.refreshing_btn'));

        if (!refreshBtn) return;

        refreshBtn.addEventListener('click', function () {
            if (refreshIcon) refreshIcon.classList.add('animate-spin');
            if (refreshText) refreshText.textContent = refreshingLabel;

            if (typeof window.refreshQueueTracker === 'function') {
                window.refreshQueueTracker().finally(() => {
                    setTimeout(() => {
                        if (refreshIcon) refreshIcon.classList.remove('animate-spin');
                        if (refreshText) refreshText.textContent = refreshLabel;
                    }, 400);
                });
            } else {
                setTimeout(() => {
                    window.location.reload();
                }, 300);
            }
        });
    })();
</script>
