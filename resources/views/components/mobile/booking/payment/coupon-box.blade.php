<div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border/80 shadow-xs space-y-3" id="coupon-box-wrapper">
    <div class="flex items-center justify-between">
        <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[16px] text-clinic-primary">sell</span>
            <span>{{ __('mobile.booking.payment_components.coupon_label') }}</span>
        </h4>
        <span id="coupon-status-badge" class="hidden text-[9px] text-emerald-600 font-bold">{{ __('mobile.booking.payment_components.coupon_active') }}</span>
    </div>
    @if (!empty($coupons))
        <div class="flex flex-wrap gap-2" aria-label="{{ __('mobile.booking.payment_components.available_coupons_aria') }}">
            @foreach ($coupons as $coupon)
                <button type="button" class="available-coupon rounded-xl border border-clinic-primary/30 bg-clinic-primary/5 px-3 py-2 text-[10px] font-bold text-clinic-primary" data-code="{{ $coupon['code'] }}">{{ $coupon['code'] }} · {{ $coupon['discount_type'] === 'percentage' ? number_format($coupon['discount_value'], 0).'%' : number_format($coupon['discount_value'], 2).' '.__('mobile.booking.summary_bar.currency_egp') }}</button>
            @endforeach
        </div>
    @endif
    <div class="flex items-center gap-2">
        <input type="text" id="coupon-input" placeholder="{{ __('mobile.booking.payment_components.coupon_placeholder') }}" class="w-full bg-clinic-bg-subtle/80 border border-clinic-border rounded-2xl py-2.5 px-3 text-xs font-bold font-mono uppercase" />
        <button type="button" id="apply-coupon-btn" class="px-4 py-2.5 bg-clinic-primary text-white text-xs font-black rounded-2xl">{{ __('mobile.booking.payment_components.apply_btn') }}</button>
    </div>
    <p id="coupon-error" class="hidden text-[10px] text-rose-600"></p>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
(function() {
    const input = document.getElementById('coupon-input');
    const button = document.getElementById('apply-coupon-btn');
    const badge = document.getElementById('coupon-status-badge');
    const errorEl = document.getElementById('coupon-error');
    const couponLabels = @js(\Illuminate\Support\Facades\Lang::get('mobile.booking.payment_components'));
    let applied = false;
    let appliedDiscount = 0;

    document.querySelectorAll('.available-coupon').forEach(option => option.addEventListener('click', () => { input.value = option.dataset.code || ''; applied = false; button?.click(); }));

    button?.addEventListener('click', async function() {
        if (applied) {
            applied = false;
            input.disabled = false;
            input.value = '';
            badge.classList.add('hidden');
            button.textContent = couponLabels.apply_btn;
            button.className = 'px-4 py-2.5 bg-clinic-primary text-white text-xs font-black rounded-2xl';
            window.dispatchEvent(new CustomEvent('payment:coupon-removed'));
            return;
        }
        const code = (input?.value || '').trim().toUpperCase();
        if (!code) { if (window.showToast) window.showToast(couponLabels.enter_coupon_first, 'warning'); return; }
        const params = new URLSearchParams(window.location.search);
        const clinicId = localStorage.getItem('myclinic_clinic_id') || '';
        button.disabled = true;
        errorEl.classList.add('hidden');
        try {
            const response = await fetch('/mobile/booking/payment/coupon', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', ...(clinicId ? { 'X-Clinic-ID': clinicId } : {}) },
                body: JSON.stringify({ booking_code: params.get('booking_code') || params.get('code'), appointment_id: params.get('appointment_id'), coupon_code: code })
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || couponLabels.invalid_coupon);
            applied = true;
            appliedDiscount = Number(result.data.discount_amount || 0);
            input.disabled = true;
            badge.classList.remove('hidden');
            button.textContent = couponLabels.cancel_coupon_btn;
            button.className = 'px-4 py-2.5 bg-rose-500 text-white text-xs font-black rounded-2xl';
            window.dispatchEvent(new CustomEvent('payment:coupon-applied', { detail: { code: result.data.code, discountAmount: appliedDiscount, total: result.data.total } }));
            if (window.showToast) window.showToast(couponLabels.coupon_applied_toast, 'success');
        } catch (error) {
            errorEl.textContent = error.message;
            errorEl.classList.remove('hidden');
            if (window.showToast) window.showToast(error.message, 'error');
        } finally { button.disabled = false; }
    });
})();
</script>
