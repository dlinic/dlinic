<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>سداد وحجز الموعد - {{ $data['appointment']['doctor_name'] ?? 'العيادة' }}</x-slot:title>

    <!-- 🔹 1. Standard Unified In-App Header Component -->
    <x-mobile.header
        :showBack="true"
        backUrl="/mobile/booking"
        title="سداد وحجز الموعد"
        subtitle="اختر طريقة الدفع المناسبة"
        :showMenu="false"
        :showThemeToggle="false"
    />

    <!-- 🔹 2. Main Scrollable Content Body Tree -->
    <div class="p-4 space-y-3.5 pb-28 text-right select-none bg-clinic-bg min-h-full" dir="rtl">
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
            :selectedMethodId="request('method', 'cash')"
        />
    </div>

    @if(request('scroll') === 'paymob')
        <script>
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
        <script>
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
                :appointmentId="$data['appointment_id'] ?? request('appointment_id')"
                :bookingCode="$data['booking_code'] ?? request('booking_code') ?? request('code')"
                :url="route('mobile.booking.success')"
                buttonId="submit-payment-btn"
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
            <script>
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
