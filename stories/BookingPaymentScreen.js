/**
 * 💳 BookingPaymentScreen Component for Storybook
 * شاشة ملخص الحجز والدفع المعتمدة بدقة من مواصفات Stitch (Screen 1)
 */
export const createBookingPaymentScreen = ({
    doctorName = 'د. أحمد خليل',
    doctorSpecialty = 'استشاري أمراض القلب والأوعية الدموية',
    dateFormatted = 'الخميس 19 أكتوبر 2026',
    timeFormatted = '04:30 مساءً',
    branchName = 'الفرع الرئيسي - المعادي (شارع النصر)',
    patientName = 'محمد عبد الله',
    patientPhone = '01012345678',
    consultationFee = 400,
    serviceFee = 20,
    selectedPayment = 'cash', // 'cash' | 'electronic'
} = {}) => {
    const totalAmount = consultationFee + serviceFee;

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

        <!-- 🔹 2. Header Bar -->
        <header class="bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <button type="button" data-nav-back class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">تأكيد الحجز والدفع</h1>
                    <p class="text-[10px] text-clinic-muted">خطوة 2 من 2 • مراجعة التفاصيل</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-clinic-primary/10 text-clinic-primary flex items-center justify-center font-bold text-xs">
                <span class="material-symbols-outlined text-[18px]">verified_user</span>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32">

            <!-- 1. بطاقة ملخص الموعد والطبيب (Stitch Booking Summary Card) -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-3">
                <div class="flex items-center gap-3 pb-3 border-b border-clinic-border/60">
                    <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80" 
                         alt="Doctor" 
                         class="w-13 h-13 rounded-xl object-cover border border-clinic-primary/20" />
                    <div class="flex-1 min-w-0 text-right">
                        <div class="flex items-center gap-1">
                            <h3 class="text-sm font-bold text-clinic-text">${doctorName}</h3>
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary fill">verified</span>
                        </div>
                        <p class="text-[11px] text-clinic-muted truncate">${doctorSpecialty}</p>
                    </div>
                </div>

                <!-- تفاصيل الوقت والفرع والمريض -->
                <div class="space-y-2 text-xs">
                    <div class="flex items-center gap-2 text-clinic-text bg-clinic-bg-subtle p-2.5 rounded-xl">
                        <span class="material-symbols-outlined text-[18px] text-clinic-primary">event_available</span>
                        <div class="flex-1 flex items-center justify-between">
                            <span class="font-bold">${dateFormatted}</span>
                            <span class="bg-clinic-card px-2 py-0.5 rounded-md text-[11px] font-bold text-clinic-primary border border-clinic-border">${timeFormatted}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 text-clinic-muted px-1">
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary">location_on</span>
                        <span class="text-[11px] truncate">${branchName}</span>
                    </div>

                    <div class="flex items-center gap-2 text-clinic-muted px-1">
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary">person</span>
                        <span class="text-[11px]">${patientName} • <span dir="ltr" class="font-mono">${patientPhone}</span></span>
                    </div>
                </div>
            </div>

            <!-- 2. تفصيل الرسوم والتكلفة (Price Breakdown) -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-2.5">
                <h4 class="text-xs font-bold text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">receipt_long</span>
                    تفاصيل الرسوم
                </h4>

                <div class="space-y-2 text-xs text-clinic-muted border-t border-clinic-border/60 pt-2.5">
                    <div class="flex justify-between items-center">
                        <span>قيمة الكشف الطبي</span>
                        <span class="font-bold text-clinic-text">${consultationFee} ج.م</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span>رسوم الخدمة والتأكيد</span>
                        <span class="font-bold text-clinic-text">${serviceFee} ج.م</span>
                    </div>
                    <div class="flex justify-between items-center pt-2 border-t border-dashed border-clinic-border text-sm font-extrabold text-clinic-text">
                        <span class="text-clinic-primary">الإجمالي المطلوب</span>
                        <span class="text-clinic-primary text-base font-black">${totalAmount} ج.م</span>
                    </div>
                </div>
            </div>

            <!-- 3. اختيار وسيلة الدفع (Payment Methods Selection) -->
            <div>
                <h4 class="text-xs font-bold text-clinic-text mb-2 px-1 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">payments</span>
                    اختر طريقة الدفع
                </h4>

                <div class="space-y-2">
                    <!-- خيار أ: الدفع بالعيادة نقداً أو فيزا -->
                    <label class="flex items-start gap-3 p-3.5 bg-clinic-card rounded-2xl border transition-all cursor-pointer ${
                        selectedPayment === 'cash' 
                        ? 'border-clinic-primary ring-1 ring-clinic-primary bg-clinic-primary/5' 
                        : 'border-clinic-border hover:bg-clinic-bg-subtle'
                    }">
                        <input type="radio" name="payment_method" value="cash" ${selectedPayment === 'cash' ? 'checked' : ''} class="mt-1 text-clinic-primary focus:ring-clinic-primary">
                        <div class="flex-1 text-right">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-clinic-text">الدفع في العيادة عند الحضور</span>
                                <span class="material-symbols-outlined text-[18px] text-clinic-primary">point_of_sale</span>
                            </div>
                            <p class="text-[10px] text-clinic-muted mt-0.5">نقداً أو ببطاقة الفيزا/ميزة في الاستقبال</p>
                        </div>
                    </label>

                    <!-- خيار ب: الدفع الإلكتروني الفوري -->
                    <label class="flex items-start gap-3 p-3.5 bg-clinic-card rounded-2xl border transition-all cursor-pointer ${
                        selectedPayment === 'electronic' 
                        ? 'border-clinic-primary ring-1 ring-clinic-primary bg-clinic-primary/5' 
                        : 'border-clinic-border hover:bg-clinic-bg-subtle'
                    }">
                        <input type="radio" name="payment_method" value="electronic" ${selectedPayment === 'electronic' ? 'checked' : ''} class="mt-1 text-clinic-primary focus:ring-clinic-primary">
                        <div class="flex-1 text-right">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs font-bold text-clinic-text">دفع إلكتروني فوري</span>
                                    <span class="text-[9px] font-bold bg-clinic-success-light text-clinic-success px-1.5 py-0.2 rounded-md">تأكيد فوري</span>
                                </div>
                                <span class="material-symbols-outlined text-[18px] text-clinic-primary">credit_card</span>
                            </div>
                            <p class="text-[10px] text-clinic-muted mt-0.5">فيزا / ماستركارد / محفظة فودافون كاش / إنستاباي</p>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 4. حقل الملاحظات الإضافية للطبيب أو السكرتيرة -->
            <div class="space-y-1.5">
                <label class="text-[11px] font-bold text-clinic-muted px-1 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px]">notes</span>
                    ملاحظات إضافية للطبيب (اختياري)
                </label>
                <textarea rows="2" 
                    placeholder="اكتب أي شكوى أو ملاحظة خاصة تود إبلاغ الطبيب بها مسبقاً..." 
                    class="w-full bg-clinic-card border border-clinic-border rounded-xl p-3 text-xs text-clinic-text placeholder:text-clinic-muted/50 focus:border-clinic-primary focus:ring-1 focus:ring-clinic-primary resize-none"></textarea>
            </div>

        </div>

        <!-- 🔹 4. Sticky Bottom Action Bar (Stitch Specification) -->
        <div class="absolute bottom-0 inset-x-0 z-50 bg-clinic-card/95 backdrop-blur-md p-4 border-t border-clinic-border shadow-[0_-10px_25px_rgba(0,0,0,0.05)] rounded-t-3xl space-y-2">
            <button type="button" 
                id="final-confirm-btn"
                data-nav="success"
                class="w-full py-3.5 px-4 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white font-bold text-sm rounded-2xl flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all duration-200 cursor-pointer">
                <span>تأكيد طلب الحجز النهائي (${totalAmount} ج.م)</span>
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            </button>
            <p class="text-[10px] text-clinic-muted text-center leading-tight">
                سيتم مراجعة وتأكيد موعدك يدوياً من إدارة العيادة وإشعارك عبر واتساب.
            </p>
        </div>

    </div>
    `;
};
