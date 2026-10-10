@props([
    'total' => 400,
    'url' => null,
    'formId' => null,
    'buttonId' => 'submit-payment-btn',
])

@php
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
            class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white py-3.5 px-4 rounded-2xl font-black text-xs shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer select-none">
        <span class="material-symbols-outlined text-[19px]" id="payment-btn-icon">verified_user</span>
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
    let currentMethod = '{{ request("method", "cash") }}';
    const btn = document.getElementById('{{ $buttonId }}');
    const btnText = document.getElementById('payment-btn-text');
    const btnIcon = document.getElementById('payment-btn-icon');
    const targetUrl = '{{ $actionUrl }}';

    function updateLabel() {
        if (!btnText) return;
        if (currentMethod === 'cash') {
            btnText.textContent = `تأكيد الحجز والدفع عند الوصول (${currentTotal} ج.م)`;
            if (btnIcon) btnIcon.textContent = 'payments';
        } else if (currentMethod === 'paymob_wallet' || currentMethod === 'wallet') {
            btnText.textContent = `سداد بالمحفظة الإلكترونية (${currentTotal} ج.م)`;
            if (btnIcon) btnIcon.textContent = 'account_balance_wallet';
        } else if (currentMethod === 'paymob_instapay' || currentMethod === 'instapay') {
            btnText.textContent = `متابعة السداد عبر InstaPay (${currentTotal} ج.م)`;
            if (btnIcon) btnIcon.textContent = 'bolt';
        } else if (currentMethod === 'paymob_kiosk' || currentMethod === 'kiosk') {
            btnText.textContent = `استخراج كود الدفع عبر فوري (${currentTotal} ج.م)`;
            if (btnIcon) btnIcon.textContent = 'storefront';
        } else if (currentMethod === 'paymob_valu' || currentMethod === 'valu') {
            btnText.textContent = `متابعة طلب التقسيط مع ValU (${currentTotal} ج.م)`;
            if (btnIcon) btnIcon.textContent = 'calendar_month';
        } else {
            btnText.textContent = `متابعة السداد بالبطاقة البنكية (${currentTotal} ج.م)`;
            if (btnIcon) btnIcon.textContent = 'credit_card';
        }
    }

    updateLabel();

    window.addEventListener('payment:total-updated', function(e) {
        currentTotal = e.detail?.total ?? currentTotal;
        updateLabel();
    });

    window.addEventListener('payment:method-changed', function(e) {
        currentMethod = e.detail?.methodId || currentMethod;
        updateLabel();
    });

    if (btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();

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

            // For Paymob channels: open in-app Paymob iFrame modal
            if (currentMethod !== 'cash') {
                window.dispatchEvent(new CustomEvent('paymob:open-iframe', {
                    detail: {
                        method: currentMethod,
                        total: currentTotal,
                    }
                }));
                return;
            }

            btn.disabled = true;
            btn.classList.add('opacity-80', 'pointer-events-none');
            if (btnText) btnText.textContent = 'جاري معالجة وتأكيد الحجز...';

            if (window.showToast) {
                if (currentMethod === 'cash') {
                    window.showToast('تم تأكيد الحجز واختيار الدفع عند الوصول بنجاح!', 'success');
                } else if (currentMethod === 'paymob_kiosk') {
                    window.showToast('تم إصدار كود الدفع عبر منافذ فوري بنجاح!', 'success');
                } else if (currentMethod === 'paymob_wallet') {
                    window.showToast('تم إرسال طلب السداد للمحفظة، تفقد هاتفك!', 'info');
                } else {
                    window.showToast('تم التحقق من بيانات الدفع الآمن عبر Paymob بنجاح!', 'success');
                }
            }

            setTimeout(function() {
                const urlParams = new URLSearchParams(window.location.search);
                const destUrl = new URL(targetUrl, window.location.origin);
                if (urlParams.has('booking_code')) destUrl.searchParams.set('booking_code', urlParams.get('booking_code'));
                if (urlParams.has('appointment_id')) destUrl.searchParams.set('appointment_id', urlParams.get('appointment_id'));
                destUrl.searchParams.set('payment_method', currentMethod);

                window.location.href = destUrl.toString();
            }, 700);
        });
    }
})();
</script>
