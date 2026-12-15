@props([
    'appointment' => [],
    'pricing' => [],
])

{{-- 
    ==============================================================================
    🌟 Booking Payment Summary Card Component (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border/80 shadow-xs space-y-3">
    <!-- Header of Summary -->
    <div class="flex items-center justify-between">
        <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[16px] text-clinic-primary">receipt_long</span>
            <span>{{ __('mobile.booking.payment_components.summary_title') }}</span>
        </h4>
        <span class="text-[9px] text-clinic-primary font-bold bg-clinic-primary-light px-2 py-0.5 rounded-full border border-clinic-primary/20">
            {{ __('mobile.booking.payment_components.instant_confirm') }}
        </span>
    </div>

    <!-- Inner Doctor & Appointment Details Pill -->
    <div class="bg-clinic-bg-subtle/80 p-3.5 rounded-2xl border border-clinic-border/60 space-y-2.5">
        <div class="flex items-center justify-between gap-2 font-bold">
            <span class="text-xs font-black text-clinic-text truncate">{{ $appointment['doctor_name'] ?? __('mobile.booking.not_specified') }}</span>
            <span class="text-xs font-black text-clinic-primary shrink-0">{{ $appointment['service'] ?? __('mobile.booking.not_specified') }}</span>
        </div>

        <div class="pt-2 border-t border-clinic-border/40 flex items-center justify-between text-[11px]">
            <div class="flex items-center gap-1.5 text-clinic-text font-bold">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0">calendar_month</span>
                <span>{{ $appointment['date'] ?? __('mobile.booking.not_specified') }}</span>
            </div>
            <span class="font-mono font-bold text-clinic-muted">{{ $appointment['time'] ?? '--' }}</span>
        </div>
    </div>

    <!-- Invoice Details & Discounts -->
    @php $currencyEgp = __('mobile.booking.summary_bar.currency_egp'); @endphp
    <div class="space-y-2 pt-1 text-xs select-none">
        <div class="flex justify-between items-center text-clinic-muted">
            <span class="font-medium">{{ __('mobile.booking.payment_components.base_fee_label') }}</span>
            <span class="font-mono font-bold text-clinic-text">{{ $pricing['consultation_fee'] ?? 0 }} {{ $currencyEgp }}</span>
        </div>

        <div id="coupon-discount-row" class="hidden flex justify-between items-center text-emerald-600 dark:text-emerald-400 font-bold">
            <span class="flex items-center gap-1">
                <span>{{ __('mobile.booking.payment_components.coupon_discount_label') }}</span>
                <span class="text-[9px] bg-emerald-500/10 px-1.5 py-0.2 rounded border border-emerald-500/20">{{ __('mobile.booking.payment_components.coupon_badge') }}</span>
            </span>
            <span class="font-mono font-bold" id="coupon-discount-value">-0 {{ $currencyEgp }}</span>
        </div>

        <div class="flex justify-between items-center font-black text-clinic-text pt-2.5 border-t border-clinic-border/60">
            <span class="text-xs">{{ __('mobile.booking.payment_components.total_due_label') }}</span>
            <span class="font-mono text-clinic-primary text-base font-black" id="summary-total-price">{{ $pricing['total'] ?? 0 }} {{ $currencyEgp }}</span>
        </div>

        @if (! empty($pricing['online_deposit']))
            <div class="flex items-start gap-2 p-2.5 rounded-xl bg-amber-500/10 border border-amber-500/25 text-[11px] font-bold text-amber-700 dark:text-amber-300" id="deposit-note">
                <span class="material-symbols-outlined text-[16px] shrink-0">payments</span>
                <span>{{ __('mobile.booking.payment_components.deposit_note', ['amount' => rtrim(rtrim(number_format((float) $pricing['online_deposit'], 2, '.', ''), '0'), '.').' '.$currencyEgp]) }}</span>
            </div>
        @endif
    </div>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
(function() {
    const baseTotal = {{ (int) ($pricing['total'] ?? 0) }};
    const totalEl = document.getElementById('summary-total-price');
    const couponRow = document.getElementById('coupon-discount-row');
    const currencyUnit = @js(__('mobile.booking.summary_bar.currency_egp'));

    window.addEventListener('payment:coupon-applied', function(e) {
        const discount = e.detail?.discountAmount || 0;
        const newTotal = Number.isFinite(Number(e.detail?.total)) ? Number(e.detail.total) : Math.max(0, baseTotal - discount);
        if (totalEl) totalEl.textContent = newTotal + ' ' + currencyUnit;
        if (couponRow) couponRow.classList.remove('hidden');
        const discountEl = document.getElementById('coupon-discount-value');
        if (discountEl) discountEl.textContent = '-' + discount + ' ' + currencyUnit;
        window.__currentTotal = newTotal;
        window.dispatchEvent(new CustomEvent('payment:total-updated', { detail: { total: newTotal, discount: discount, code: e.detail?.code } }));
    });

    window.addEventListener('payment:coupon-removed', function() {
        if (totalEl) totalEl.textContent = baseTotal + ' ' + currencyUnit;
        if (couponRow) couponRow.classList.add('hidden');
        window.__currentTotal = baseTotal;
        window.dispatchEvent(new CustomEvent('payment:total-updated', { detail: { total: baseTotal, discount: 0 } }));
    });
})();
</script>
