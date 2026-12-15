<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>{{ __('mobile.booking.details_title_with_doctor', ['doctor' => $data['doctor_name']]) }}</x-slot:title>

    @php
        $detailsClinic = app(\App\Services\Tenancy\TenantManager::class)->getTenant();
        if (! $detailsClinic) {
            $detailsClinicId = request('clinic_id') ?? session('active_clinic_id') ?? auth('patient')->user()?->clinic_id;
            $detailsClinic = is_numeric($detailsClinicId) ? \App\Models\Clinic::find((int) $detailsClinicId) : null;
        }
        $detailsQueueEnabled = $detailsClinic ? $detailsClinic->hasFeature('smart-queue') : true;
        $detailsBookingEnabled = $detailsClinic ? $detailsClinic->hasFeature('online-booking') : true;
        $detailsVideoEnabled = $detailsClinic ? ($detailsClinic->hasFeature('video-consultations') || $detailsClinic->hasVideoConsultationsEnabled()) : true;
    @endphp

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                :backUrl="request('return_url', '/mobile/appointments')"
                :title="!empty($data['is_online']) ? __('mobile.booking.details_header_title_online') : __('mobile.booking.details_header_title')"
                :subtitle="!empty($data['is_online']) ? __('mobile.booking.details_header_subtitle_online') : __('mobile.booking.details_header_subtitle')"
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
                :timeLabel="$data['time_label'] ?? null"
                :queueNumber="$data['queue_number'] ?? null"
                :fee="$data['fee']"
                :paidStatus="$data['paid_status']"
                :qrCode="$data['qr_code']"
                :isOnline="!empty($data['is_online'])"
            />

            <!-- 🌟 2.2 كارت بيانات الفرع وخريطة الوصول (not for an online consultation) -->
            @unless (! empty($data['is_online']))
            <x-mobile.booking.appointment-details.branch-card
                :branchName="$data['branch_name']"
                :branchAddress="$data['branch_address']"
                :branchPhone="$data['branch_phone']"
                :mapUrl="$data['map_url']"
            />
            @endunless

            @php
                $videoCall = $data['video_call'] ?? [];
                $videoCallUrl = $videoCall['call_url'] ?? null;
                $videoCallReady = $detailsVideoEnabled
                    && $videoCallUrl
                    && in_array($data['status_key'] ?? null, ['confirmed', 'rescheduled'], true)
                    && ($videoCall['call_status'] ?? null) === 'confirmed'
                    && !in_array(($videoCall['status'] ?? null), ['ended', 'missed'], true)
                    // The room opens an hour before the consultation.
                    && (empty($videoCall['room_opens_at']) || now()->gte(\Illuminate\Support\Carbon::parse($videoCall['room_opens_at'])));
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

            @if (! empty($data['balance_due']))
                <!-- مبلغ متبقٍ على الحجز (عربون، أو تعديل لخدمة أعلى سعراً) -->
                <div class="bg-amber-500/10 border border-amber-500/25 rounded-2xl p-3.5 space-y-2.5 text-start" id="balance-due-card">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-amber-600 dark:text-amber-400">account_balance_wallet</span>
                        <span class="text-xs font-black text-clinic-text">{{ __('mobile.booking.appointment_details.balance_due_title') }}</span>
                    </div>
                    <p class="text-xs text-clinic-text font-black" id="balance-paid-line">{{ $data['balance_due']['paid_line'] }}</p>
                    <p class="text-[11px] text-clinic-muted font-medium leading-relaxed">
                        {{ __($data['balance_due']['online'] ? 'mobile.booking.appointment_details.balance_due_online' : 'mobile.booking.appointment_details.balance_due_cash', ['amount' => $data['balance_due']['label']]) }}
                    </p>
                    @if ($data['balance_due']['online'])
                        <button type="button" id="balance-pay-btn"
                                class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white py-3 rounded-2xl font-black text-xs shadow-md active:scale-[0.98] transition-all flex items-center justify-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">credit_card</span>
                            <span>{{ __('mobile.booking.appointment_details.balance_pay_btn', ['amount' => $data['balance_due']['label']]) }}</span>
                        </button>
                    @endif
                </div>
            @endif

            <!-- 🌟 2.4 أزرار التحكم وإدارة الموعد (طابور حي، إعادة جدولة، إلغاء) -->
            <x-mobile.booking.appointment-details.action-footer
                :appointmentId="$data['id'] ?? $data['appointment_id']"
                :bookingId="$data['booking_id']"
                :statusKey="$data['status_key'] ?? 'confirmed'"
                :refundedLine="$data['refunded_line'] ?? null"
                :isOnline="!empty($data['video_call']['is_video_call'])"
                :canChange="(bool) ($data['can_change'] ?? true)"
                :changeClosedMessage="$data['change_closed_message'] ?? null"
                :hasQueueEnabled="$detailsQueueEnabled"
                :hasBookingEnabled="$detailsBookingEnabled"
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

        @if (! empty($data['balance_due']['online']))
            <x-mobile.booking.payment.paymob-iframe-modal
                :total="(int) round($data['balance_due']['amount'])"
                :successUrl="route('mobile.booking.appointment-details', ['appointment_id' => $data['id'] ?? $data['appointment_id']])"
                :requireFullyPaid="true"
            />
            <script nonce="{{ $cspNonce ?? '' }}">
                document.getElementById('balance-pay-btn')?.addEventListener('click', function () {
                    window.dispatchEvent(new CustomEvent('paymob:open-iframe', {
                        detail: { method: @js($data['balance_due']['method']), total: @js((int) round($data['balance_due']['amount'])) }
                    }));
                });
            </script>
        @endif
    </div>
</x-mobile.layout>
