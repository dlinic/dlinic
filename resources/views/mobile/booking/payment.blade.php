<x-mobile.layout :activeTab="'appointments'" :hideBottomNav="true">
    <x-slot:title>سداد وحجز الموعد - {{ $data['appointment']['doctor_name'] ?? 'العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative bg-clinic-bg overflow-hidden" dir="rtl">
        <!-- 🔹 1. Standard Unified In-App Header Component (ثابت بالأعلى لا يتحرك أبداً) -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                backUrl="/mobile/booking"
                title="سداد وحجز الموعد"
                subtitle="اختر طريقة الدفع المناسبة"
                :showMenu="false"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 2. Main Scrollable Content Body Component Tree (القسم الأوسط فقط الذي يتحرك مع الاسكرول) -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-8 text-right">
            <!-- 🌟 2.1 ملخص الموعد والخدمة وتفاصيل الفاتورة -->
            <x-mobile.booking.payment.summary-card
                :appointment="$data['appointment']"
                :pricing="$data['pricing']"
            />

            <!-- 🌟 2.2 كوبون الخصم أو كود التخفيض -->
            <x-mobile.booking.payment.coupon-box />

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

        <!-- 🔹 3. Fixed Bottom Action Bar Component (ثابت بالأسفل مع هامش الأمان) -->
        <div class="shrink-0 z-30 p-3.5 pb-safe-action bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border/60 shadow-lg">
            <x-mobile.booking.payment.action-button
                :total="$data['pricing']['total']"
                :url="route('mobile.booking.success')"
                buttonId="submit-payment-btn"
            />
        </div>

        <!-- 🔹 4. In-App Paymob iFrame Modal Component (نافذة السداد المضمنة) -->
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
    </div>
</x-mobile.layout>
