<div class="w-full px-4 pt-3 pb-7 sm:pb-3.5 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border/80 shadow-lg flex items-center justify-between gap-3 select-none">
    <!-- Summary Left: Total Price & Live Selection Preview -->
    <div class="min-w-0 flex-1 text-right">
        <span class="text-[10px] text-clinic-muted block leading-tight font-bold">إجمالي تكلفة الكشف</span>
        <div class="flex items-baseline gap-1 mt-0.5">
            <span id="summary-price-value" class="text-xl font-black text-clinic-primary leading-none tracking-tight">450</span>
            <span class="text-[11px] font-black text-clinic-primary">ج.م</span>
        </div>
    </div>

    <!-- Confirm Booking Action CTA -->
    <button type="button"
            id="confirm-booking-btn"
            class="py-3 px-5 bg-gradient-to-r from-clinic-primary to-clinic-primary-hover hover:opacity-95 text-white font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/20 active:scale-95 transition-all shrink-0 cursor-pointer">
        <span id="confirm-booking-btn-text">المتابعة لاختيار الموعد</span>
        <span id="confirm-booking-icon" class="material-symbols-outlined text-[18px]">arrow_back</span>
    </button>
</div>
