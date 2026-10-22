@props([
    'appointmentId' => 1,
    'bookingId' => 'APT-2026-908',
    'statusKey' => 'confirmed',
])

{{--
    ==============================================================================
    🌟 Appointment Details Action Footer Component
    Live queue tracker, reschedule navigation, and cancel modal trigger.
    ==============================================================================
--}}
<div class="space-y-2.5 pt-1 select-none text-right" id="appointment-actions-wrapper">
    @if (in_array($statusKey, ['cancelled', 'rejected']))
        <!-- Alert Banner for Cancelled Appointment -->
        <div class="bg-rose-500/10 border border-rose-500/20 rounded-2xl p-3 text-center space-y-1">
            <span class="text-xs font-black text-rose-600 dark:text-rose-400 block">تم إلغاء هذا الموعد بنجاح</span>
            <p class="text-[11px] text-clinic-muted font-medium">تم تحرير الموعد ويمكنك في أي وقت حجز موعد جديد يناسبك.</p>
        </div>

        <a href="{{ route('mobile.booking') }}"
           class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white py-3.5 px-4 rounded-2xl font-black text-xs shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center cursor-pointer text-center">
            <span>حجز موعد طبي جديد</span>
        </a>
    @else
        <!-- 1. Primary Action: Live Queue Tracker Button (Text-only) -->
        <a href="{{ route('mobile.booking.queue-tracker', ['appointment_id' => $appointmentId]) }}"
           class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white py-3.5 px-4 rounded-2xl font-black text-xs shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center cursor-pointer text-center">
            <span>متابعة طابور العيادة اللحظي</span>
        </a>

        <!-- 2. Secondary Actions Grid (Reschedule & Cancel) -->
        @if (!in_array($statusKey, ['cancelled', 'rejected', 'completed']))
            <div class="grid grid-cols-2 gap-2 text-xs" id="manage-appointment-buttons">
                <!-- Reschedule Appointment -->
                <a href="{{ route('mobile.booking.reschedule-cancel', ['appointment_id' => $appointmentId, 'booking_code' => $bookingId, 'action' => 'reschedule']) }}"
                   class="bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border rounded-2xl py-2.5 px-3 font-bold transition-all shadow-2xs active:scale-95 flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[17px] text-clinic-primary">edit_calendar</span>
                    <span>إعادة جدولة</span>
                </a>

                <!-- Cancel Appointment (Opens Bottom Sheet Modal) -->
                <button type="button"
                        id="open-cancel-modal-btn"
                        class="bg-rose-500/10 hover:bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/25 rounded-2xl py-2.5 px-3 font-bold transition-all shadow-2xs active:scale-95 flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[17px]">cancel</span>
                    <span>إلغاء الموعد</span>
                </button>
            </div>
        @endif
    @endif
</div>
