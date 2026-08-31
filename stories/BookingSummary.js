/**
 * 💳 BookingSummary Component for Storybook
 * شريط ملخص الحجز وزر تأكيد الحجز الثابت بتصميم وهوية التطبيق الفاخرة
 */
export const createBookingSummary = ({
    selectedDate = 'الثلاثاء 20 أكتوبر',
    selectedTime = '10:30 صباحاً',
    price = '450 ج.م',
    isLoading = false
} = {}) => {
    return `
    <div class="w-full bg-clinic-card px-4 py-3.5 border-t border-clinic-border rounded-t-3xl text-right">
        <div class="flex items-center justify-between gap-3 mb-3">
            <div class="flex flex-col">
                <span class="text-[10px] text-clinic-muted font-bold">الموعد المحدد:</span>
                <div class="flex items-center gap-1.5 text-xs font-black text-clinic-text mt-0.5">
                    <span class="material-symbols-outlined text-[15px] text-clinic-primary">event_available</span>
                    <span>${selectedDate}</span>
                    <span class="text-clinic-muted/60">•</span>
                    <span class="text-clinic-primary font-mono">${selectedTime}</span>
                </div>
            </div>

            <div class="text-left">
                <span class="text-[10px] text-clinic-muted block font-bold">إجمالي الكشف:</span>
                <span class="text-base font-black text-clinic-primary font-mono">${price}</span>
            </div>
        </div>

        <!-- زر تأكيد الحجز الفاخر -->
        <button type="button" 
            id="confirm-booking-btn" 
            data-nav="payment"
            ${isLoading ? 'disabled' : ''}
            class="w-full py-3.5 px-4 bg-gradient-to-r from-clinic-primary to-clinic-primary-hover hover:opacity-95 active:scale-[0.98] text-white font-black text-xs rounded-2xl flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/20 transition-all duration-200 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
            ${isLoading ? `
                <span class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                <span>جاري تأكيد حجز الموعد...</span>
            ` : `
                <span>تأكيد الموعد والمتابعة للدفع</span>
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            `}
        </button>
        <p class="text-[9px] text-clinic-muted text-center font-medium mt-1.5">تأكيد فوري دون أي رسوم إضافية</p>
    </div>
    `;
};
