@props([
    'price' => null,
])

<div class="w-full px-4 pt-2.5 pb-2 sm:pb-2 bg-clinic-card/95 backdrop-blur-md flex items-center justify-between gap-3 select-none">
    <!-- Summary Left: Total Price & Live Selection Preview -->
    <div class="min-w-0 flex-1 text-right">
        <span class="text-[10px] text-clinic-muted block leading-tight font-bold">إجمالي تكلفة الكشف</span>
        <div class="flex items-baseline gap-1 mt-0.5">
            <span id="summary-price-value" class="text-xl font-black text-clinic-primary leading-none tracking-tight">{{ $price !== null ? (is_numeric($price) ? number_format((float) $price) : $price) : '--' }}</span>
            <span class="text-[11px] font-black text-clinic-primary">ج.م</span>
        </div>
    </div>

    <!-- Confirm Booking Action CTA -->
    <button type="button"
            id="confirm-booking-btn"
            class="py-3 px-5 bg-gradient-to-r from-clinic-primary to-clinic-primary-hover hover:opacity-95 text-white font-black text-xs rounded-2xl flex items-center justify-center shadow-md shadow-clinic-primary/20 active:scale-95 transition-all shrink-0 cursor-pointer">
        <span id="confirm-booking-btn-text">مراجعة وتأكيد الحجز</span>
    </button>
</div>
