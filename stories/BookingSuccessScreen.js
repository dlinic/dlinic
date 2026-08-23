/**
 * 🎟️ BookingSuccessScreen Component for Storybook
 * شاشة نجاح الحجز والتذكرة الطبية (Stitch Screen 2)
 */
export const createBookingSuccessScreen = ({
    bookingId = '#BK-9482',
    doctorName = 'د. أحمد خليل',
    doctorTitle = 'استشاري أمراض القلب والأوعية الدموية',
    dateFormatted = 'الخميس، 19 أكتوبر 2026',
    timeFormatted = '04:30 مساءً',
    branchName = 'فرع المعادي (24 شارع النصر)',
    patientName = 'محمد عبد الله',
    statusText = 'قيد التأكيد (Pending)',
    totalAmount = '420 ج.م'
} = {}) => {
    return `
    <!-- 📱 Real Mobile Simulator Frame -->
    <div class="relative w-[390px] h-[844px] bg-clinic-bg rounded-[44px] shadow-[0_25px_70px_rgba(0,0,0,0.4)] border-[10px] border-slate-800 flex flex-col overflow-hidden text-clinic-text font-cairo select-none">
        
        <!-- 🔹 1. Phone Dynamic Island -->
        <div class="flex items-center justify-between px-6 pt-3 pb-2 w-full bg-clinic-card border-b border-clinic-border/40 flex-shrink-0 z-50">
            <span class="text-xs font-bold text-clinic-text font-mono">09:41</span>
            <div class="w-24 h-5 bg-slate-900 rounded-full flex items-center justify-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-slate-800 border border-slate-700"></span>
                <span class="w-2 h-2 rounded-full bg-blue-950"></span>
            </div>
            <div class="flex items-center gap-1.5 text-clinic-text">
                <span class="material-symbols-outlined text-[14px]">signal_cellular_4_bar</span>
                <span class="material-symbols-outlined text-[14px]">wifi</span>
                <span class="material-symbols-outlined text-[16px]">battery_full</span>
            </div>
        </div>

        <!-- 🔹 2. Scrollable Ticket Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-5 space-y-5 text-center pb-28">

            <!-- 1. Centered Success Hero Badge -->
            <div class="pt-2 flex flex-col items-center space-y-3">
                <div class="w-18 h-18 rounded-full bg-clinic-success/15 border-2 border-clinic-success/30 flex items-center justify-center text-clinic-success glow-emerald animate-pulse-subtle">
                    <span class="material-symbols-outlined text-[40px] fill">check_circle</span>
                </div>
                <div>
                    <h2 class="text-xl font-extrabold text-clinic-text">تم إرسال طلب حجزك بنجاح!</h2>
                    <p class="text-xs text-clinic-muted mt-1 px-3 leading-relaxed">
                        طلبك الآن قيد المراجعة لدى سكرتارية العيادة، وسيتم إرسال رسالة تأكيد رسمية عبر واتساب فور اعتماده.
                    </p>
                </div>
            </div>

            <!-- 2. Booking Details Ticket Card (مع الفاصل المنقط والباركود الطبي) -->
            <div data-nav="ticket" class="bg-clinic-card rounded-3xl border border-clinic-border shadow-md overflow-hidden relative text-right cursor-pointer hover:border-clinic-primary/40 transition-all">
                
                <!-- القسم العلوي من التذكرة -->
                <div class="p-5 space-y-3 bg-gradient-to-b from-clinic-primary/5 to-transparent">
                    <div class="flex justify-between items-center">
                        <span class="text-xs font-mono font-bold text-clinic-primary bg-clinic-primary/10 px-2.5 py-1 rounded-lg">${bookingId}</span>
                        <!-- بادج الحالة المعلقة -->
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-400">
                            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                            ${statusText}
                        </span>
                    </div>

                    <div class="pt-1">
                        <h3 class="text-base font-extrabold text-clinic-text">${doctorName}</h3>
                        <p class="text-xs text-clinic-muted">${doctorTitle}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-clinic-border/50 text-xs">
                        <div>
                            <span class="text-[10px] text-clinic-muted block">التاريخ:</span>
                            <span class="font-bold text-clinic-text">${dateFormatted}</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-clinic-muted block">الوقت:</span>
                            <span class="font-bold text-clinic-primary">${timeFormatted}</span>
                        </div>
                    </div>
                </div>

                <!-- الفاصل المنقط والدوائر الجانبية للتذكرة (Ticket Cutouts) -->
                <div class="relative flex items-center justify-between px-3 py-1">
                    <div class="w-4 h-4 rounded-full bg-clinic-bg -mr-5 border-r border-clinic-border"></div>
                    <div class="flex-1 border-t-2 border-dashed border-clinic-border mx-2"></div>
                    <div class="w-4 h-4 rounded-full bg-clinic-bg -ml-5 border-l border-clinic-border"></div>
                </div>

                <!-- القسم السفلي من التذكرة -->
                <div class="p-5 space-y-2.5 text-xs">
                    <div class="flex justify-between items-center">
                        <span class="text-clinic-muted">اسم المريض:</span>
                        <span class="font-bold text-clinic-text">${patientName}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-clinic-muted">الفرع:</span>
                        <span class="font-bold text-clinic-text">${branchName}</span>
                    </div>
                    <div class="flex justify-between items-center pt-2 border-t border-clinic-border/50">
                        <span class="text-clinic-muted">المبلغ الإجمالي:</span>
                        <span class="text-sm font-extrabold text-clinic-primary">${totalAmount}</span>
                    </div>
                </div>

            </div>

            <!-- 3. Quick Action Buttons (إضافة للتقويم والخرائط) -->
            <div class="grid grid-cols-2 gap-2.5">
                <button type="button" class="bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3 flex items-center justify-center gap-1.5 text-xs font-bold text-clinic-text shadow-xs transition-all">
                    <span class="material-symbols-outlined text-[18px] text-clinic-primary">calendar_add_on</span>
                    <span>إضافة للتقويم</span>
                </button>
                <a href="https://maps.google.com" target="_blank" class="bg-clinic-card border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3 flex items-center justify-center gap-1.5 text-xs font-bold text-clinic-text shadow-xs transition-all">
                    <span class="material-symbols-outlined text-[18px] text-clinic-primary">map</span>
                    <span>موقع العيادة</span>
                </a>
            </div>

        </div>

        <!-- 🔹 4. Bottom Action Bar -->
        <div class="absolute bottom-0 inset-x-0 z-50 bg-clinic-card/95 backdrop-blur-md p-4 border-t border-clinic-border shadow-lg rounded-t-3xl space-y-2">
            <button type="button" data-nav="home" class="w-full py-3.5 px-4 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white font-bold text-sm rounded-2xl flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all">
                <span>العودة للرئيسية</span>
                <span class="material-symbols-outlined text-[18px]">home</span>
            </button>
            <button type="button" data-nav="appointments" class="w-full py-2.5 px-4 bg-transparent hover:bg-clinic-bg-subtle text-clinic-primary font-bold text-xs rounded-xl transition-all">
                عرض تفاصيل مواعيدي السابقة والقادمة
            </button>
        </div>

    </div>
    `;
};
