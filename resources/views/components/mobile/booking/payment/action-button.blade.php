@props([
    'total' => 0,
    'deposit' => null,
    'appointmentId' => null,
    'bookingCode' => null,
    'url' => null,
    'formId' => null,
    'buttonId' => 'submit-payment-btn',
    'selectedMethod' => null,
    'onlineConsultation' => false,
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
            data-on-click="window.handlePaymentSubmit && window.handlePaymentSubmit(event)"
            data-appointment-id="{{ $resolvedAppointmentId ?? '' }}"
            data-booking-code="{{ $resolvedBookingCode ?? '' }}"
            class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white py-3.5 px-4 rounded-2xl font-black text-xs shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center cursor-pointer select-none text-center">
        <span id="payment-btn-text">{{ __('mobile.booking.payment_components.confirm_and_pay', ['total' => $total]) }}</span>
    </button>

    <!-- Banking-Grade Security Assurance Footer Note -->
    <div class="flex items-center justify-center gap-1.5 text-[10px] text-clinic-muted text-center pt-0.5 select-none">
        <span class="material-symbols-outlined text-[14px] text-emerald-500">lock</span>
        <span>{{ __('mobile.booking.payment_components.pci_encrypted') }}</span>
    </div>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
(function() {
    let currentTotal = {{ (int) $total }};
    let currentDiscount = 0;
    let currentCouponCode = '';
    const paymentLabels = @js(\Illuminate\Support\Facades\Lang::get('mobile.booking.payment_components'));
    const formatTotal = (template, total) => String(template || '').replace(':total', total);
    const normalizePaymentMethod = method => ({
        card: 'paymob_card',
        wallet: 'paymob_wallet',
        paymob_cash: 'paymob_cash',
    }[method] || method);
    let currentMethod = normalizePaymentMethod(@js($selectedMethod ?? request('method', 'cash')));
    const btn = document.getElementById('{{ $buttonId }}');
    const btnText = document.getElementById('payment-btn-text');

    // Online payments take only the clinic's deposit now (less any coupon); cash pays the full total at the clinic.
    const onlineDeposit = @js($deposit !== null ? (float) $deposit : null);
    function payNowTotal() {
        if (onlineDeposit === null || currentMethod === 'cash') return currentTotal;
        return Math.max(0, Math.round((onlineDeposit - Math.min(onlineDeposit, currentDiscount)) * 100) / 100);
    }

    function updateLabel() {
        if (!btnText) return;
        if (currentMethod === 'cash') {
            // An online consultation has no clinic visit: its "cash" is a transfer outside the app.
            btnText.textContent = formatTotal(@js((bool) $onlineConsultation) ? paymentLabels.btn_confirm_transfer : paymentLabels.btn_confirm_cash, payNowTotal());
        } else if (currentMethod === 'moyasar_mada') {
            btnText.textContent = formatTotal(paymentLabels.btn_pay_mada, payNowTotal());
        } else if (currentMethod === 'moyasar_applepay') {
            btnText.textContent = formatTotal(paymentLabels.btn_pay_apple_pay, payNowTotal());
        } else if (currentMethod === 'moyasar_creditcard') {
            btnText.textContent = formatTotal(paymentLabels.btn_pay_moyasar_card, payNowTotal());
        } else if (currentMethod === 'moyasar_stcpay') {
            btnText.textContent = formatTotal(paymentLabels.btn_pay_stc, payNowTotal());
        } else if (currentMethod === 'moyasar_sadad') {
            btnText.textContent = formatTotal(paymentLabels.btn_pay_sadad, payNowTotal());
        } else if (currentMethod === 'paymob_wallet' || currentMethod === 'wallet') {
            btnText.textContent = formatTotal(paymentLabels.btn_pay_wallet, payNowTotal());
        } else if (currentMethod === 'paymob_cash') {
            btnText.textContent = formatTotal(paymentLabels.btn_pay_paymob_cash, payNowTotal());
        } else if (currentMethod === 'paymob_instapay' || currentMethod === 'instapay') {
            btnText.textContent = formatTotal(paymentLabels.btn_pay_instapay, payNowTotal());
        } else if (currentMethod === 'paymob_kiosk' || currentMethod === 'kiosk') {
            btnText.textContent = formatTotal(paymentLabels.btn_pay_fawry, payNowTotal());
        } else if (currentMethod === 'paymob_valu' || currentMethod === 'valu') {
            btnText.textContent = formatTotal(paymentLabels.btn_pay_valu, payNowTotal());
        } else {
            btnText.textContent = formatTotal(paymentLabels.btn_pay_card, payNowTotal());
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

    let isSubmitting = false;

    window.handlePaymentSubmit = function(e) {
        if (e && e.preventDefault) e.preventDefault();
        // Two concurrent payment initiations hit the server's per-appointment lock and the
        // losing request shows "gateway unavailable", so only one submission runs at a time.
        if (isSubmitting) return;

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
                    window.showToast(paymentLabels.invalid_wallet_phone, 'warning');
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
                    window.showToast(paymentLabels.invalid_stc_phone, 'warning');
                }
                stcInput.focus();
                return;
            }
        }

        isSubmitting = true;
        if (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-80', 'pointer-events-none');
        }
        if (btnText) btnText.textContent = paymentLabels.processing_booking;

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
                window.showToast(paymentLabels.toast_cash_confirmed, 'success');
            } else if (currentMethod === 'paymob_cash') {
                window.showToast(paymentLabels.toast_paymob_cash, 'info');
            } else if (currentMethod === 'paymob_kiosk') {
                window.showToast(paymentLabels.toast_fawry_code, 'success');
            } else if (currentMethod === 'paymob_wallet') {
                window.showToast(paymentLabels.toast_wallet_sent, 'info');
            } else {
                window.showToast(paymentLabels.toast_card_verified, 'success');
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
            if (!response.ok || !result.success) throw new Error(result.message || paymentLabels.booking_failed);
            currentTotal = Number(result.total ?? currentTotal);
            if (currentMethod !== 'cash') {
                // Re-enable the button so the patient can reopen checkout after closing the sheet.
                isSubmitting = false;
                if (btn) { btn.disabled = false; btn.classList.remove('opacity-80', 'pointer-events-none'); }
                updateLabel();
                window.dispatchEvent(new CustomEvent('paymob:open-iframe', { detail: { method: currentMethod, total: currentTotal } }));
                return;
            }
            setTimeout(navigateToSuccess, 400);
        }).catch(function(error) {
            isSubmitting = false;
            if (btn) { btn.disabled = false; btn.classList.remove('opacity-80', 'pointer-events-none'); }
            if (btnText) btnText.textContent = formatTotal(paymentLabels.confirm_booking_fallback, currentTotal);
            if (window.showToast) window.showToast(error.message, 'error');
        });
    };

    // The button's onclick attribute already calls handlePaymentSubmit; binding it here too sent every payment twice.
})();
</script>
