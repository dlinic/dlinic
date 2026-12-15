<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>{{ __('mobile.booking.queue_title_with_doctor', ['doctor' => $data['doctor_name'] ?? __('mobile.booking.not_specified')]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                backUrl="/mobile/appointments"
                :title="__('mobile.booking.queue_header_title')"
                :subtitle="__('mobile.booking.queue_header_subtitle')"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-36 text-start" id="queue-tracker-container">
            @if(empty($data['appointment_id']))
                <div class="flex min-h-[55vh] flex-col items-center justify-center gap-3 px-5 text-center">
                    <span class="material-symbols-outlined text-5xl text-clinic-muted">queue</span>
                    <h3 class="text-base font-black text-clinic-text">{{ __('mobile.booking.queue_no_account_appt') }}</h3>
                    <p class="text-xs leading-6 text-clinic-muted">{{ __('mobile.booking.queue_no_account_desc') }}</p>
                    <a href="{{ route('mobile.appointments') }}" class="rounded-2xl bg-clinic-primary px-5 py-3 text-xs font-black text-white">{{ __('mobile.booking.back_to_my_appointments') }}</a>
                </div>
            @else

            <div id="queue-live-parts" class="space-y-3.5">
            <div id="turn-arrived-banner" class="{{ (!empty($data['current_turn']) && !empty($data['my_turn']) && (int)$data['current_turn'] === (int)$data['my_turn']) ? '' : 'hidden' }} rounded-3xl bg-gradient-to-r from-emerald-600 via-teal-600 to-clinic-primary p-4 text-white shadow-lg animate-pulse select-none text-start">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-white/20 backdrop-blur-xs flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-2xl">door_front</span>
                    </div>
                    <div>
                        <h4 class="text-sm font-black">{{ __('mobile.booking.turn_arrived_title') }}</h4>
                        <p class="text-xs opacity-95">{{ __('mobile.booking.turn_arrived_desc') }}</p>
                    </div>
                </div>
            </div>

            <!-- 🌟 2.1 كارت رقم الطابور الحي والعد التنازلي -->
            <x-mobile.booking.queue-tracker.hero-turn-card
                :currentTurn="$data['current_turn']"
                :currentTurnDisplay="$data['current_turn_display'] ?? null"
                :currentTurnSubtitle="$data['current_turn_subtitle'] ?? null"
                :myTurn="$data['my_turn']"
                :remainingPatients="$data['remaining_patients'] ?? 0"
                :remainingLabel="$data['remaining_label'] ?? null"
                :estimatedWaitTime="$data['estimated_wait_time']"
                :isToday="$data['is_today'] ?? false"
                :isFuture="$data['is_future'] ?? false"
                :appointmentDateFormatted="$data['appointment_date_formatted'] ?? ''"
                :appointmentTimeFormatted="$data['appointment_time_formatted'] ?? ''"
            />

            <!-- 🌟 2.2 كارت مكان الكشف وتواجد الطبيب -->
            <x-mobile.booking.queue-tracker.room-info-card
                :clinicRoom="$data['clinic_room']"
                :doctorStatus="$data['doctor_status']"
                :doctorName="$data['doctor_name'] ?? __('mobile.booking.not_specified')"
            />

            <div class="rounded-2xl border border-clinic-border/80 bg-clinic-card p-3 text-[11px] leading-relaxed text-clinic-muted flex items-center gap-2">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0">info</span>
                <span>
                    @if ($data['is_future'] ?? false)
                        {{ __('mobile.booking.queue_future_note') }}
                    @else
                        {{ __('mobile.booking.queue_live_note') }}
                    @endif
                </span>
            </div>

            <!-- 🌟 2.4 سجل الحالات المباشرة في الطابور اليوم -->
            <x-mobile.booking.queue-tracker.live-timeline
                :recentHistory="$data['recent_history'] ?? []"
                :myTurn="$data['my_turn']"
                :currentTurn="$data['current_turn']"
            />

            </div>

            <!-- 🌟 2.5 أزرار الإجراءات والتحديث والاتصال بالاستقبال -->
            <x-mobile.booking.queue-tracker.action-footer
                :appointmentId="$data['id'] ?? $data['appointment_id']"
                :bookingCode="$data['booking_id']"
                :clinicPhone="$data['clinic_phone'] ?? null"
            />

            @endif
        </div>
    </div>

@push('scripts')
@if (!empty($data['is_today']) && empty($data['is_cancelled']))
<script nonce="{{ $cspNonce ?? '' }}">
document.addEventListener('DOMContentLoaded', function () {
    const appointmentId = @json($data['id'] ?? $data['appointment_id'] ?? null);
    const bookingCode = @json($data['booking_id'] ?? null);
    if (!appointmentId && !bookingCode) return;

    let pollInterval = 8000;
    let isPolling = false;

    async function pollQueueData() {
        if (isPolling) return;
        isPolling = true;

        try {
            const params = new URLSearchParams();
            if (appointmentId) params.append('appointment_id', appointmentId);
            if (bookingCode) params.append('booking_code', bookingCode);

            const response = await fetch(`{{ route('mobile.booking.queue-tracker') }}?${params.toString()}`, {
                headers: {
                    'Accept': 'text/html'
                }
            });

            if (!response.ok) return;

            // Swap in the freshly rendered cards so every part (turn, people ahead, doctor status, history) updates together.
            const html = await response.text();
            const fresh = new DOMParser().parseFromString(html, "text/html").getElementById("queue-live-parts");
            const live = document.getElementById("queue-live-parts");
            if (!fresh || !live) return;

            const wasMyTurn = !document.getElementById("turn-arrived-banner")?.classList.contains("hidden");
            live.innerHTML = fresh.innerHTML;
            const isMyTurn = !document.getElementById("turn-arrived-banner")?.classList.contains("hidden");
            if (isMyTurn && !wasMyTurn && navigator.vibrate) {
                try { navigator.vibrate([200, 100, 200]); } catch (e) {}
            }
        } catch (err) {
            console.warn('Queue polling error:', err);
        } finally {
            isPolling = false;
        }
    }

    // Expose for manual instant refresh
    window.refreshQueueTracker = pollQueueData;

    // Auto-poll periodically
    setInterval(pollQueueData, pollInterval);

    // Refresh immediately when returning to tab
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            pollQueueData();
        }
    });
});
</script>
@endif
@endpush
</x-mobile.layout>
