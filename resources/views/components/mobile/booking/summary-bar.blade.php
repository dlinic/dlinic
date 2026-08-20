{{--
    ==============================================================================
    🌟 Booking Masterpiece Summary & Action Bar Component (Docked Footer)
    ==============================================================================
--}}
<div class="w-full px-4 py-3 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border shadow-[0_-12px_35px_rgba(0,0,0,0.12)] flex items-center justify-between gap-3 select-none">
    <!-- Summary Left: Total Price & Live Selection Preview -->
    <div class="min-w-0 flex-1">
        <span class="text-[10px] text-clinic-muted block leading-tight font-bold">إجمالي تكلفة الكشف</span>
        <div class="flex items-baseline gap-1 mt-0.5">
            <span id="summary-price-value" class="text-xl font-black text-clinic-primary leading-none tracking-tight">450</span>
            <span class="text-[11px] font-black text-clinic-primary">ج.م</span>
        </div>
    </div>

    <!-- Confirm Booking Action CTA (Single Icon) -->
    <button type="button"
            id="confirm-booking-btn"
            class="py-3 px-6 clinic-patient-gradient hover:opacity-95 text-white font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-[0_6px_20px_-3px_rgba(13,148,136,0.5)] active:scale-95 transition-all shrink-0 cursor-pointer border border-white/20">
        <span id="confirm-booking-btn-text">تأكيد الحجز الآن</span>
        <span id="confirm-booking-icon" class="material-symbols-outlined text-[18px]">check_circle</span>
    </button>
</div>
