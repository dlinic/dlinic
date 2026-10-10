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
            <span>ملخص الموعد والخدمة</span>
        </h4>
        <span class="text-[9px] text-clinic-primary font-bold bg-clinic-primary-light px-2 py-0.5 rounded-full border border-clinic-primary/20">
            تأكيد فوري
        </span>
    </div>

    <!-- Inner Doctor & Appointment Details Pill -->
    <div class="bg-clinic-bg-subtle/80 p-3.5 rounded-2xl border border-clinic-border/60 space-y-2.5">
        <div class="flex items-center justify-between gap-2 font-bold">
            <span class="text-xs font-black text-clinic-text truncate">{{ $appointment['doctor_name'] ?? 'د. أحمد خليل' }}</span>
            <span class="text-xs font-black text-clinic-primary shrink-0">{{ $appointment['service'] ?? 'كشف استشاري قلب وأوعية دموية' }}</span>
        </div>

        <div class="pt-2 border-t border-clinic-border/40 flex items-center justify-between text-[11px]">
            <div class="flex items-center gap-1.5 text-clinic-text font-bold">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0">calendar_month</span>
                <span>{{ $appointment['date'] ?? 'الخميس 19 أكتوبر 2026' }}</span>
            </div>
            <span class="font-mono font-bold text-clinic-muted">{{ $appointment['time'] ?? '04:30 م' }}</span>
        </div>
    </div>

    <!-- Invoice Details & Discounts -->
    <div class="space-y-2 pt-1 text-xs select-none">
        <div class="flex justify-between items-center text-clinic-muted">
            <span class="font-medium">قيمة الكشف الأساسية:</span>
            <span class="font-mono font-bold text-clinic-text">{{ $pricing['consultation_fee'] ?? 450 }} ج.م</span>
        </div>

        @if(!empty($pricing['discount']))
            <div class="flex justify-between items-center text-emerald-600 dark:text-emerald-400 font-bold">
                <span class="flex items-center gap-1">
                    <span>خصم الحجز المسبق عبر التطبيق:</span>
                    <span class="text-[9px] bg-emerald-500/10 px-1.5 py-0.2 rounded border border-emerald-500/20">توفير</span>
                </span>
                <span class="font-mono font-bold">-{{ $pricing['discount'] }} ج.م</span>
            </div>
        @endif

        <div id="coupon-discount-row" class="hidden flex justify-between items-center text-emerald-600 dark:text-emerald-400 font-bold">
            <span class="flex items-center gap-1">
                <span>خصم الكوبون الإضافي:</span>
                <span class="text-[9px] bg-emerald-500/10 px-1.5 py-0.2 rounded border border-emerald-500/20">كوبون</span>
            </span>
            <span class="font-mono font-bold" id="coupon-discount-value">-50 ج.م</span>
        </div>

        <div class="flex justify-between items-center font-black text-clinic-text pt-2.5 border-t border-clinic-border/60">
            <span class="text-xs">الإجمالي المستحق للدفع:</span>
            <span class="font-mono text-clinic-primary text-base font-black" id="summary-total-price">{{ $pricing['total'] ?? 400 }} ج.م</span>
        </div>
    </div>
</div>

<script>
(function() {
    const baseTotal = {{ (int) ($pricing['total'] ?? 400) }};
    const totalEl = document.getElementById('summary-total-price');
    const couponRow = document.getElementById('coupon-discount-row');

    window.addEventListener('payment:coupon-applied', function(e) {
        const discount = e.detail?.discountAmount || 0;
        const newTotal = Math.max(0, baseTotal - discount);
        if (totalEl) totalEl.textContent = newTotal + ' ج.م';
        if (couponRow) couponRow.classList.remove('hidden');
        window.__currentTotal = newTotal;
        window.dispatchEvent(new CustomEvent('payment:total-updated', { detail: { total: newTotal } }));
    });

    window.addEventListener('payment:coupon-removed', function() {
        if (totalEl) totalEl.textContent = baseTotal + ' ج.م';
        if (couponRow) couponRow.classList.add('hidden');
        window.__currentTotal = baseTotal;
        window.dispatchEvent(new CustomEvent('payment:total-updated', { detail: { total: baseTotal } }));
    });
})();
</script>
