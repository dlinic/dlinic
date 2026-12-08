<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>{{ __('mobile.booking.details_title_with_doctor', ['doctor' => $data['doctor_name']]) }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                :backUrl="request('return_url', '/mobile/appointments')"
                :title="__('mobile.booking.details_header_title')"
                :subtitle="__('mobile.booking.details_header_subtitle')"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-40 text-start" id="appointment-details-container">
            @if(empty($data['appointment_id']))
                <div class="flex min-h-[55vh] flex-col items-center justify-center gap-3 px-5 text-center">
                    <span class="material-symbols-outlined text-5xl text-clinic-muted">event_busy</span>
                    <h3 class="text-base font-black text-clinic-text">{{ __('mobile.booking.no_appointment_selected') }}</h3>
                    <p class="text-xs leading-6 text-clinic-muted">{{ __('mobile.booking.details_empty_desc') }}</p>
                    <a href="{{ route('mobile.booking') }}" class="rounded-2xl bg-clinic-primary px-5 py-3 text-xs font-black text-white">{{ __('mobile.booking.back_to_booking') }}</a>
                </div>
            @else
            <!-- 🌟 2.1 كارت التذكرة الرقمية الفاخرة والباركود QR -->
            <x-mobile.booking.appointment-details.ticket-pass
                :bookingId="$data['booking_id']"
                :status="$data['status']"
                :statusKey="$data['status_key'] ?? 'confirmed'"
                :doctorName="$data['doctor_name']"
                :doctorSpecialty="$data['doctor_specialty']"
                :avatar="$data['avatar']"
                :service="$data['service']"
                :patientName="$data['patient_name']"
                :patientPhone="$data['patient_phone']"
                :date="$data['date']"
                :time="$data['time']"
                :fee="$data['fee']"
                :paidStatus="$data['paid_status']"
                :qrCode="$data['qr_code']"
            />

            <!-- 🌟 2.2 كارت بيانات الفرع وخريطة الوصول -->
            <x-mobile.booking.appointment-details.branch-card
                :branchName="$data['branch_name']"
                :branchAddress="$data['branch_address']"
                :branchPhone="$data['branch_phone']"
                :mapUrl="$data['map_url']"
            />

            @php
                $videoCall = $data['video_call'] ?? [];
                $videoCallUrl = $videoCall['call_url'] ?? null;
                $videoCallReady = $videoCallUrl
                    && in_array($data['status_key'] ?? null, ['confirmed', 'rescheduled'], true)
                    && ($videoCall['call_status'] ?? null) === 'confirmed'
                    && !in_array(($videoCall['status'] ?? null), ['ended', 'missed'], true);
            @endphp
            @if ($videoCallReady)
                <a href="{{ $videoCallUrl }}" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-black py-3 rounded-2xl shadow-sm transition-all active:scale-[0.98] flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined">video_call</span>
                    <span>{{ __('mobile.booking.start_online_consultation') }}</span>
                </a>
            @endif

            <!-- 🌟 2.3 كارت إرشادات التحضير للكشف الطبي -->
            @if (! empty($data['instructions']))
                <x-mobile.booking.appointment-details.instructions-card
                    :instructions="$data['instructions']"
                />
            @endif

            <!-- 🌟 2.4 أزرار التحكم وإدارة الموعد (طابور حي، إعادة جدولة، إلغاء) -->
            <x-mobile.booking.appointment-details.action-footer
                :appointmentId="$data['id'] ?? $data['appointment_id']"
                :bookingId="$data['booking_id']"
                :statusKey="$data['status_key'] ?? 'confirmed'"
                :isConfirmedByPatient="$data['is_confirmed_by_patient'] ?? false"
                :refundedLine="$data['refunded_line'] ?? null"
            />
            @endif
        </div>

        <!-- 🌟 2.5 النافذة السفلية المنبثقة لتأكيد الإلغاء (Bottom Sheet Modal) -->
        @if(!empty($data['appointment_id']))
            <x-mobile.booking.appointment-details.cancel-modal
                :appointmentId="$data['id'] ?? $data['appointment_id']"
                :bookingId="$data['booking_id']"
                :refund="$data['cancellation_refund'] ?? []"
            />
        @endif
    </div>
</x-mobile.layout>
