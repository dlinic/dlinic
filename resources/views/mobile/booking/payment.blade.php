@php
    // Start on the method the patient asked for if the clinic offers it, otherwise the first one it offers.
    $offeredMethods = array_column($data['payment_methods'] ?? [], 'id');
    $defaultMethod = in_array(request('method'), $offeredMethods, true) ? request('method') : ($offeredMethods[0] ?? 'cash');
@endphp
<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>{{ __('mobile.booking.payment_title_with_clinic', ['clinic' => $data['appointment']['doctor_name'] ?? __('mobile.common.clinic_label')]) }}</x-slot:title>

    <x-mobile.header
        :showBack="true"
        backUrl="/mobile/booking"
        :title="__('mobile.booking.payment_header_title')"
        :subtitle="__('mobile.booking.payment_header_subtitle')"
        :showMenu="false"
        :showThemeToggle="false"
    />

    <div class="p-4 space-y-3.5 pb-28 text-start select-none bg-clinic-bg min-h-full" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <!-- 🌟 2.1 ملخص الموعد والخدمة وتفاصيل الفاتورة -->
        <x-mobile.booking.payment.summary-card
            :appointment="$data['appointment']"
            :pricing="$data['pricing']"
        />

        <!-- 🌟 2.2 كوبون الخصم أو كود التخفيض -->
        <x-mobile.booking.payment.coupon-box :coupons="$data['coupons'] ?? []" />

        <!-- 🌟 2.3 اختيار طريقة السداد -->
        <x-mobile.booking.payment.methods-selector
            :methods="$data['payment_methods']"
            :selectedMethodId="$defaultMethod"
            :onlineConsultation="(bool) ($data['is_online_consultation'] ?? false)"
        />
    </div>

    @if(request('scroll') === 'paymob')
        <script nonce="{{ $cspNonce ?? '' }}">
            document.addEventListener('DOMContentLoaded', function() {
                setTimeout(function() {
                    var target = document.getElementById('payment-methods-group');
                    if (target) {
                        target.scrollIntoView({ behavior: 'instant', block: 'start' });
                    }
                }, 150);
            });
        </script>
    @endif

    @if(request('open_paymob'))
        <script nonce="{{ $cspNonce ?? '' }}">
            document.addEventListener('DOMContentLoaded', function() {
                setTimeout(function() {
                    window.dispatchEvent(new CustomEvent('paymob:open-iframe', {
                        detail: {
                            method: '{{ request("open_paymob") }}',
                            total: {{ (int) $data['pricing']['total'] }}
                        }
                    }));
                }, 400);
            });
        </script>
    @endif

    <!-- 🔹 3. Fixed Bottom Action Bar Slot (مستقر ومثبت تماماً أسفل الشاشة بدون أي فراغ) -->
    <x-slot:footer>
        <div class="p-3.5 bg-clinic-card border-t border-clinic-border/60 shadow-lg">
            <x-mobile.booking.payment.action-button
                :total="$data['pricing']['total']"
                :deposit="$data['pricing']['online_deposit'] ?? null"
                :appointmentId="$data['appointment_id'] ?? request('appointment_id')"
                :bookingCode="$data['booking_code'] ?? request('booking_code') ?? request('code')"
                :url="route('mobile.booking.success')"
                buttonId="submit-payment-btn"
                :selectedMethod="$defaultMethod"
                :onlineConsultation="(bool) ($data['is_online_consultation'] ?? false)"
            />
        </div>
    </x-slot:footer>

    <!-- 🔹 4. In-App Paymob iFrame Modal Component -->
    <x-slot:modals>
        <x-mobile.booking.payment.paymob-iframe-modal
            :total="$data['pricing']['total']"
            :successUrl="route('mobile.booking.success')"
        />

        @if(request('open_iframe'))
            <script nonce="{{ $cspNonce ?? '' }}">
                document.addEventListener('DOMContentLoaded', function() {
                    setTimeout(function() {
                        window.dispatchEvent(new CustomEvent('paymob:open-iframe', {
                            detail: {
                                method: '{{ request("method", "paymob_card") }}',
                                total: {{ (int) $data['pricing']['total'] }}
                            }
                        }));
                    }, 300);
                });
            </script>
        @endif
    </x-slot:modals>
</x-mobile.layout>
