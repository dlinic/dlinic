<x-mobile.layout :activeTab="'appointments'" :hideBottomNav="false">
    <x-slot:title>{{ !empty($data['appointment_id']) ? __('mobile.booking.success_title') : __('mobile.booking.no_appointment_selected') }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative bg-clinic-bg overflow-hidden" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="false"
                :title="__('mobile.booking.success_header_title')"
                :subtitle="!empty($data['awaiting_transfer']) ? __('mobile.booking.success_comp.awaiting_transfer_subtitle') : (!empty($data['awaiting_approval']) ? __('mobile.booking.success_comp.awaiting_subtitle') : __('mobile.booking.success_header_subtitle'))"
                :showMenu="false"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 2. Main Scrollable Content Body Component Tree -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 pt-2 space-y-3 pb-36 text-center">
            @if(!empty($data['appointment_id']))
                <x-mobile.booking.success.celebration-header
                    :bookingId="$data['booking_id']"
                    :title="!empty($data['awaiting_approval']) ? __('mobile.booking.success_comp.awaiting_title') : null"
                />

                <x-mobile.booking.success.ticket-card
                    :doctorName="$data['doctor_name']"
                    :service="$data['service']"
                    :date="$data['date']"
                    :time="$data['time']"
                    :branch="$data['branch']"
                    :paymentMethod="$data['payment_method']"
                    :qrCode="$data['qr_code_sample']"
                    :awaitingApproval="!empty($data['awaiting_approval'])"
                    :isOnline="!empty($data['is_online'])"
                />

                <x-mobile.booking.success.action-buttons
                    :appointmentId="$data['appointment_id']"
                    :bookingId="$data['booking_id']"
                    :doctorName="$data['doctor_name']"
                    :service="$data['service']"
                    :branch="$data['branch']"
                    :rawDate="$data['raw_date']"
                    :rawTime="$data['raw_time']"
                />
            @else
                <div class="flex min-h-[55vh] flex-col items-center justify-center gap-3 px-5 text-center">
                    <span class="material-symbols-outlined text-5xl text-clinic-muted">event_busy</span>
                    <h3 class="text-base font-black text-clinic-text">{{ __('mobile.booking.no_appointment_selected') }}</h3>
                    <p class="text-xs leading-6 text-clinic-muted">{{ __('mobile.booking.success_empty_desc') }}</p>
                    <a href="{{ route('mobile.booking') }}" class="rounded-2xl bg-clinic-primary px-5 py-3 text-xs font-black text-white">{{ __('mobile.booking.back_to_booking') }}</a>
                </div>
            @endif
        </div>
    </div>
</x-mobile.layout>
