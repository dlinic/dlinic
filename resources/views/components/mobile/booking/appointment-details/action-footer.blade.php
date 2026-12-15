@props([
    'appointmentId' => null,
    'bookingId' => '',
    'statusKey' => 'unknown',
    'refundedLine' => null,
    'isOnline' => false,
    'canChange' => true,
    'changeClosedMessage' => null,
    'hasQueueEnabled' => true,
    'hasBookingEnabled' => true,
])

{{--
    ==============================================================================
    🌟 Appointment Details Action Footer Component
    Live queue tracker, reschedule navigation, and cancel modal trigger.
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

        @if ($hasBookingEnabled)
        <a href="{{ route('mobile.booking') }}"
           class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white py-3.5 px-4 rounded-2xl font-black text-xs shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center cursor-pointer text-center">
            <span>{{ __('mobile.booking.appointment_details.book_new_btn') }}</span>
        </a>
        @endif
    @else
        <!-- 1. Primary Action: Live Queue Tracker Button (in-clinic visits; an online consultation has no clinic queue) -->
        @if (! $isOnline && $hasQueueEnabled)
        <a href="{{ route('mobile.booking.queue-tracker', ['appointment_id' => $appointmentId]) }}"
           class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white py-3.5 px-4 rounded-2xl font-black text-xs shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center cursor-pointer text-center">
            <span>{{ __('mobile.booking.appointment_details.track_live_queue_btn') }}</span>
        </a>
        @endif

        <!-- 2. Secondary Actions Grid (Reschedule & Cancel) -->
        @if (!in_array($statusKey, ['cancelled', 'rejected', 'completed']) && ! $canChange)
            <!-- Past the clinic's online change window: no move or cancel, contact the clinic -->
            <div class="bg-clinic-bg-subtle border border-clinic-border rounded-2xl p-3 flex items-start gap-2 text-[11px] text-clinic-muted font-medium leading-relaxed" id="change-window-closed">
                <span class="material-symbols-outlined text-[17px] text-clinic-primary shrink-0">info</span>
                <span>{{ $changeClosedMessage }}</span>
            </div>
        @elseif (!in_array($statusKey, ['cancelled', 'rejected', 'completed']))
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

