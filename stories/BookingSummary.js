/**
 * 💳 BookingSummary Component for Storybook
 * شريط ملخص الحجز وزر تأكيد الحجز الثابت
 */
export const createBookingSummary = ({
    selectedDate = 'الثلاثاء 20 أكتوبر',
    selectedTime = '10:30 صباحاً',
    price = '450 ج.م',
    isLoading = false
} = {}) => {
    return `
    <div class="w-full max-w-sm bg-clinic-card/90 backdrop-blur-md p-4 border-t border-clinic-border shadow-lg rounded-t-3xl">
        <div class="flex items-center justify-between gap-3 mb-3">
            <div class="flex flex-col text-right">
                <span class="text-[11px] text-clinic-muted font-medium">الموعد المحدد:</span>
                <div class="flex items-center gap-1.5 text-xs font-bold text-clinic-text mt-0.5">
                    <span class="material-symbols-outlined text-[15px] text-clinic-primary">event_available</span>
                    <span>${selectedDate}</span>
                    <span class="text-clinic-muted">•</span>
                    <span>${selectedTime}</span>
                </div>
            </div>

            <div class="text-left">
                <span class="text-[10px] text-clinic-muted block">الإجمالي:</span>
                <span class="text-base font-extrabold text-clinic-primary">${price}</span>
            </div>
        </div>

        <!-- زر تأكيد الحجز -->
        <button type="button" 
            id="confirm-booking-btn" 
            data-nav="payment"
            ${isLoading ? 'disabled' : ''}
            class="w-full py-3.5 px-4 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white font-bold text-sm rounded-2xl flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all duration-200 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
            ${isLoading ? `
                <span class="w-5 h-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                <span>جاري إرسال طلب الحجز...</span>
            ` : `
                <span>تأكيد الموعد والمتابعة للدفع</span>
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            `}
        </button>
    </div>
    `;
};
