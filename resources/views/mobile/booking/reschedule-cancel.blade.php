<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>{{ __('mobile.booking.reschedule_title') }}</x-slot:title>

    @php
        $appointment = $data['appointment'] ?? [];
        $hasAppointment = !empty($appointment['raw_id']);
    @endphp

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <!-- 🔹 1. Standard Unified In-App Header Component (ثابت بالأعلى مع زر الرجوع) -->
        <div class="shrink-0 z-30">
            <x-mobile.header 
                :showBack="true" 
                backUrl="/mobile/appointments" 
                :title="__('mobile.booking.reschedule_title')"
                :subtitle="__('mobile.booking.reschedule_subtitle')"
                :showMenu="true" 
                :showThemeToggle="false" 
            />
        </div>

        <!-- 🔹 2. Main Scrollable Content Body Component Tree -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-24 text-start" id="reschedule-cancel-container">
            
            @if (!$hasAppointment)
                <div class="flex min-h-[55vh] flex-col items-center justify-center gap-3 px-5 text-center">
                    <span class="material-symbols-outlined text-5xl text-clinic-muted">event_busy</span>
                    <h3 class="text-base font-black text-clinic-text">{{ __('mobile.booking.no_appointment_selected') }}</h3>
                    <p class="text-xs leading-6 text-clinic-muted">{{ __('mobile.booking.reschedule_empty_desc') }}</p>
                    <a href="{{ route('mobile.appointments') }}" class="rounded-2xl bg-clinic-primary px-5 py-3 text-xs font-black text-white">{{ __('mobile.booking.back_to_my_appointments') }}</a>
                </div>
            @else
                <x-mobile.booking.reschedule-cancel.summary-card
                    :doctorName="$appointment['doctor_name'] ?? __('mobile.booking.not_specified')"
                    :service="$appointment['service'] ?? __('mobile.booking.not_specified')"
                    :bookingCode="$appointment['id'] ?? ''"
                    :date="$appointment['date'] ?? __('mobile.booking.not_specified')"
                    :time="$appointment['time'] ?? '--'"
                />

                <x-mobile.booking.reschedule-cancel.policy-card
                    :policy="$data['policy'] ?? __('mobile.booking.default_policy')"
                />

                <!-- 🌟 2.3 أزرار الإجراء ومودال التأكيد التفاعلي -->
                <x-mobile.booking.reschedule-cancel.action-buttons
                    :rescheduleUrl="route('mobile.booking', ['reschedule_id' => $appointment['raw_id'], 'branch_id' => $appointment['branch_id'] ?? null])"
                    :bookingCode="$appointment['id'] ?? ''"
                    :appointmentId="$appointment['raw_id']"
                />
            @endif

        </div>
    </div>
</x-mobile.layout>
