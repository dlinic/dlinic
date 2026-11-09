<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>شاشة الطابور اللحظي - {{ $data['doctor_name'] ?? 'غير محدد' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">
        <!-- 🔹 1. Standard Unified In-App Header Component (ثابت بالأعلى مع زر الرجوع) -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                backUrl="/mobile/appointments"
                title="حالة الطابور"
                subtitle="آخر بيانات الدور المسجلة في العيادة"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 2. Main Scrollable Content Body Component Tree -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-36 text-right" id="queue-tracker-container">
            @if(empty($data['appointment_id']))
                <div class="flex min-h-[55vh] flex-col items-center justify-center gap-3 px-5 text-center">
                    <span class="material-symbols-outlined text-5xl text-clinic-muted">queue</span>
                    <h3 class="text-base font-black text-clinic-text">لا يوجد موعد مرتبط بهذا الحساب</h3>
                    <p class="text-xs leading-6 text-clinic-muted">سجّل الدخول وافتح موعداً مؤكداً لعرض حالة الطابور.</p>
                    <a href="{{ route('mobile.appointments') }}" class="rounded-2xl bg-clinic-primary px-5 py-3 text-xs font-black text-white">العودة إلى مواعيدي</a>
                </div>
            @else

            <!-- 🌟 2.0 تنبيه وصول الدور المباشر -->
            <div id="turn-arrived-banner" class="{{ (!empty($data['current_turn']) && !empty($data['my_turn']) && (int)$data['current_turn'] === (int)$data['my_turn']) ? '' : 'hidden' }} rounded-3xl bg-gradient-to-r from-emerald-600 via-teal-600 to-clinic-primary p-4 text-white shadow-lg animate-pulse select-none text-right">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-white/20 backdrop-blur-xs flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-2xl">door_front</span>
                    </div>
                    <div>
                        <h4 class="text-sm font-black">حان دورك الآن!</h4>
                        <p class="text-xs opacity-95">يرجى الدخول إلى غرفة الكشف فوراً، الطبيب بانتظارك.</p>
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
                :doctorName="$data['doctor_name'] ?? 'غير محدد'"
            />

            <div class="rounded-2xl border border-clinic-border/80 bg-clinic-card p-3 text-[11px] leading-relaxed text-clinic-muted flex items-center gap-2">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0">info</span>
                <span>
                    @if ($data['is_future'] ?? false)
                        سيتم تفعيل متابعة الطابور المباشر تلقائياً يوم موعدك بمجرد بدء الطبيب باستقبال الحالات.
                    @else
                        يتم تحديث حركة الدور لحظياً، ويمكنك الضغط على "إعادة تحميل بيانات الدور" للتحديث الفوري.
                    @endif
                </span>
            </div>

            <!-- 🌟 2.4 سجل الحالات المباشرة في الطابور اليوم -->
            <x-mobile.booking.queue-tracker.live-timeline
                :recentHistory="$data['recent_history'] ?? []"
                :myTurn="$data['my_turn']"
                :currentTurn="$data['current_turn']"
            />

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
<script>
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
            params.append('ajax', '1');

            const response = await fetch(`{{ route('mobile.booking.queue-tracker') }}?${params.toString()}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) return;

            const res = await response.json();
            if (!res.success || !res.data) return;

            const q = res.data;

            // 1. Update current turn
            const currentTurnEl = document.getElementById('current-turn-num');
            if (currentTurnEl) {
                if (q.current_turn && !isNaN(q.current_turn)) {
                    currentTurnEl.textContent = '#' + q.current_turn;
                    currentTurnEl.className = 'text-3xl font-black text-emerald-600 dark:text-emerald-400 font-mono tracking-tight';
                } else if (q.current_turn_display) {
                    currentTurnEl.textContent = q.current_turn_display;
                    currentTurnEl.className = 'text-sm font-black text-emerald-600 dark:text-emerald-400 font-sans tracking-normal leading-snug px-1';
                }
            }

            // 2. Update estimated wait time
            const waitTimeEl = document.getElementById('estimated-wait-time');
            if (waitTimeEl && q.estimated_wait_time) {
                waitTimeEl.textContent = q.estimated_wait_time;
            }

            // 3. Turn arrived alert banner
            const turnBanner = document.getElementById('turn-arrived-banner');
            if (turnBanner) {
                const isMyTurn = q.current_turn && q.my_turn && (parseInt(q.current_turn, 10) === parseInt(q.my_turn, 10));
                if (isMyTurn) {
                    turnBanner.classList.remove('hidden');
                    if (navigator.vibrate) {
                        try { navigator.vibrate([200, 100, 200]); } catch (e) {}
                    }
                } else {
                    turnBanner.classList.add('hidden');
                }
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
