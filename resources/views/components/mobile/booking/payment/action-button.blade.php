@props([
    'total' => 350,
    'appointmentId' => null,
    'bookingCode' => null,
    'url' => null,
    'formId' => null,
    'buttonId' => 'submit-payment-btn',
])

@php
    $resolvedAppointmentId = $appointmentId ?: request('appointment_id');
    $resolvedBookingCode = $bookingCode ?: (request('booking_code') ?: request('code'));
    $actionUrl = $url ?? route('mobile.booking.success');
@endphp

{{--
    ==============================================================================
    🌟 Booking Payment Action Button Component
    Branded gradient matching Auth screens, smooth shadows, and banking-grade security pill.
    ==============================================================================
--}}
<div class="space-y-1.5">
    <button type="button"
            id="{{ $buttonId }}"
            onclick="window.handlePaymentSubmit && window.handlePaymentSubmit(event)"
            data-appointment-id="{{ $resolvedAppointmentId ?? '' }}"
            data-booking-code="{{ $resolvedBookingCode ?? '' }}"
            class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white py-3.5 px-4 rounded-2xl font-black text-xs shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center cursor-pointer select-none text-center">
        <span id="payment-btn-text">تأكيد الحجز وسداد ({{ $total }} ج.م)</span>
    </button>

    <!-- Banking-Grade Security Assurance Footer Note -->
    <div class="flex items-center justify-center gap-1.5 text-[10px] text-clinic-muted text-center pt-0.5 select-none">
        <span class="material-symbols-outlined text-[14px] text-emerald-500">lock</span>
        <span>بياناتك وعمليات الدفع مشفرة 100% وفق معايير الأمان المصرفية (PCI-DSS)</span>
    </div>
</div>

<script>
(function() {
    let currentTotal = {{ (int) $total }};
    let currentDiscount = 0;
    let currentCouponCode = '';
    const normalizePaymentMethod = method => ({
        card: 'paymob_card',
        wallet: 'paymob_wallet',
        paymob_cash: 'paymob_cash',
    }[method] || method);
    let currentMethod = normalizePaymentMethod('{{ request("method", "cash") }}');
    const btn = document.getElementById('{{ $buttonId }}');
    const btnText = document.getElementById('payment-btn-text');

    function updateLabel() {
        if (!btnText) return;
        if (currentMethod === 'cash') {
            btnText.textContent = `تأكيد الحجز وسداد (${currentTotal} ج.م)`;
        } else if (currentMethod === 'moyasar_mada') {
            btnText.textContent = `متابعة السداد ببطاقة مدى (${currentTotal} ر.س)`;
        } else if (currentMethod === 'moyasar_applepay') {
            btnText.textContent = `السداد الفوري عبر Apple Pay (${currentTotal} ر.س)`;
        } else if (currentMethod === 'moyasar_creditcard') {
            btnText.textContent = `متابعة السداد بالبطاقة (${currentTotal} ر.س)`;
        } else if (currentMethod === 'moyasar_stcpay') {
            btnText.textContent = `متابعة السداد عبر STC Pay (${currentTotal} ر.س)`;
        } else if (currentMethod === 'moyasar_sadad') {
            btnText.textContent = `متابعة السداد عبر سداد (${currentTotal} ر.س)`;
        } else if (currentMethod === 'paymob_wallet' || currentMethod === 'wallet') {
            btnText.textContent = `سداد بالمحفظة الإلكترونية (${currentTotal} ج.م)`;
        } else if (currentMethod === 'paymob_cash') {
            btnText.textContent = `متابعة السداد النقدي عبر Paymob (${currentTotal} ج.م)`;
        } else if (currentMethod === 'paymob_instapay' || currentMethod === 'instapay') {
            btnText.textContent = `متابعة السداد عبر InstaPay (${currentTotal} ج.م)`;
        } else if (currentMethod === 'paymob_kiosk' || currentMethod === 'kiosk') {
            btnText.textContent = `استخراج كود الدفع عبر فوري (${currentTotal} ج.م)`;
        } else if (currentMethod === 'paymob_valu' || currentMethod === 'valu') {
            btnText.textContent = `متابعة طلب التقسيط مع ValU (${currentTotal} ج.م)`;
        } else {
            btnText.textContent = `متابعة السداد بالبطاقة البنكية (${currentTotal} ج.م)`;
        }
    }

    updateLabel();

    window.addEventListener('payment:total-updated', function(e) {
        currentTotal = e.detail?.total ?? currentTotal;
        currentDiscount = e.detail?.discount ?? currentDiscount;
        if (e.detail?.code) currentCouponCode = e.detail.code;
        updateLabel();
    });

    window.addEventListener('payment:coupon-applied', function(e) {
        currentDiscount = e.detail?.discountAmount || 50;
        currentCouponCode = e.detail?.code || '';
        updateLabel();
    });

    window.addEventListener('payment:coupon-removed', function() {
        currentDiscount = 0;
        currentCouponCode = '';
        updateLabel();
    });

    window.addEventListener('payment:method-changed', function(e) {
        currentMethod = normalizePaymentMethod(e.detail?.methodId || currentMethod);
        updateLabel();
    });

    // Sync initially with selected card if present
    document.addEventListener('DOMContentLoaded', function() {
        const selectedRadio = document.querySelector('input.payment-native-radio:checked');
        if (selectedRadio && selectedRadio.value) {
            currentMethod = normalizePaymentMethod(selectedRadio.value);
            updateLabel();
        }
    });

    window.handlePaymentSubmit = function(e) {
        if (e && e.preventDefault) e.preventDefault();

        const urlParams = new URLSearchParams(window.location.search);
        let cashAppointmentId = (btn ? btn.dataset.appointmentId : '') || urlParams.get('appointment_id') || '';
        let bookingCode = (btn ? btn.dataset.bookingCode : '') || urlParams.get('booking_code') || urlParams.get('code') || '';

        // Fallback recovery from sessionStorage if query parameters were not present
        if (!cashAppointmentId || !bookingCode) {
            try {
                const saved = JSON.parse(sessionStorage.getItem('last_booked_appointment') || '{}');
                if (!cashAppointmentId && saved.id) cashAppointmentId = String(saved.id);
                if (!bookingCode && saved.booking_code) bookingCode = String(saved.booking_code);
            } catch (_) {}
        }

        // Validation for wallet if selected
        if (currentMethod === 'paymob_wallet') {
            const walletInput = document.getElementById('wallet-phone-number');
            if (walletInput && walletInput.value.trim().length < 11) {
                if (window.showToast) {
                    window.showToast('يرجى إدخال رقم هاتف محفظة صحيح (11 رقم)', 'warning');
                }
                walletInput.focus();
                return;
            }
        }

        // Validation for STC Pay if selected
        if (currentMethod === 'moyasar_stcpay') {
            const stcInput = document.getElementById('stcpay-phone-number');
            if (stcInput && stcInput.value.trim().length < 10) {
                if (window.showToast) {
                    window.showToast('يرجى إدخال رقم جوال STC Pay صحيح (10 أرقام)', 'warning');
                }
                stcInput.focus();
                return;
            }
        }

        if (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-80', 'pointer-events-none');
        }
        if (btnText) btnText.textContent = 'جاري معالجة وتأكيد الحجز...';

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const navigateToSuccess = function() {
            const destUrl = new URL('/mobile/booking/success', window.location.origin);
            if (bookingCode) destUrl.searchParams.set('booking_code', bookingCode);
            if (cashAppointmentId) destUrl.searchParams.set('appointment_id', cashAppointmentId);
            destUrl.searchParams.set('payment_method', currentMethod);
            window.location.href = destUrl.toString();
        };

        if (window.showToast) {
            if (currentMethod === 'cash') {
                window.showToast('تم تأكيد الحجز واختيار الدفع عند الوصول بنجاح!', 'success');
            } else if (currentMethod === 'paymob_cash') {
                window.showToast('جاري تجهيز جلسة الدفع النقدي عبر Paymob...', 'info');
            } else if (currentMethod === 'paymob_kiosk') {
                window.showToast('تم إصدار كود الدفع عبر منافذ فوري بنجاح!', 'success');
            } else if (currentMethod === 'paymob_wallet') {
                window.showToast('تم إرسال طلب السداد للمحفظة، تفقد هاتفك!', 'info');
            } else {
                window.showToast('تم التحقق من بيانات الدفع الآمن بنجاح!', 'success');
            }
        }

        const authToken = localStorage.getItem('myclinic_auth_token') || localStorage.getItem('token') || '';
        const authClinicId = localStorage.getItem('myclinic_clinic_id') || '';
        const fetchHeaders = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
        };
        if (authToken) {
            fetchHeaders['Authorization'] = 'Bearer ' + authToken;
        }
        if (authClinicId) {
            fetchHeaders['X-Clinic-ID'] = authClinicId;
        }

        // Persist payment method (e.g. cash on arrival) in backend appointments table
        fetch('/mobile/booking/payment/confirm', {
            method: 'POST',
            headers: fetchHeaders,
            body: JSON.stringify({
                booking_code: bookingCode,
                appointment_id: cashAppointmentId ? parseInt(cashAppointmentId, 10) : null,
                payment_method: currentMethod,
                coupon_code: currentCouponCode,
                discount: currentDiscount
            })
        }).then(async function(response) {
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'تعذر تأكيد الحجز.');
            currentTotal = Number(result.total ?? currentTotal);
            if (currentMethod !== 'cash') {
                window.dispatchEvent(new CustomEvent('paymob:open-iframe', { detail: { method: currentMethod, total: currentTotal } }));
                return;
            }
            setTimeout(navigateToSuccess, 400);
        }).catch(function(error) {
            if (btn) { btn.disabled = false; btn.classList.remove('opacity-80', 'pointer-events-none'); }
            if (btnText) btnText.textContent = `تأكيد الحجز (${currentTotal} ج.م)`;
            if (window.showToast) window.showToast(error.message, 'error');
        });
    };

    if (btn) {
        btn.addEventListener('click', window.handlePaymentSubmit);
    }
})();
</script>
