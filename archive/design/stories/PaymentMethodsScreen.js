/**
 * 💳 PaymentMethodsScreen Component for Storybook
 * شاشة إدارة البطاقات وطرق الدفع والمحافظ (Screen 17)
 */
export const createPaymentMethodsScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">طرق الدفع والمحافظ</h1>
                    <p class="text-[10px] text-clinic-muted">إدارة البطاقات وسجل المعاملات</p>
                </div>
            </div>

            <button type="button" class="bg-clinic-primary text-white text-xs font-bold px-3 py-1.5 rounded-xl flex items-center gap-1 shadow-xs hover:bg-clinic-primary-hover transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">add_card</span>
                <span>إضافة بطاقة</span>
            </button>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-right">
            
            <!-- بطاقة الفيزا البنكية المحفوظة (Visual Credit Card) -->
            <div class="w-full bg-gradient-to-tr from-slate-900 via-blue-950 to-clinic-primary rounded-3xl p-5 text-white shadow-md relative overflow-hidden space-y-4">
                <div class="flex justify-between items-center">
                    <span class="text-[11px] font-bold text-blue-200">البطاقة الافتراضية للحجز</span>
                    <span class="text-base font-black italic tracking-wider font-mono">VISA</span>
                </div>

                <div class="py-1">
                    <span class="text-xs text-blue-300 font-mono block mb-1">رقم البطاقة</span>
                    <span class="text-base font-bold font-mono tracking-widest" dir="ltr">**** **** **** 4921</span>
                </div>

                <div class="flex justify-between items-center text-xs text-blue-200 font-mono pt-1">
                    <span>محمد عبد الله</span>
                    <span>11/28</span>
                </div>
            </div>

            <!-- خيارات الدفع الإلكتروني السريع -->
            <div class="space-y-2">
                <h3 class="text-xs font-bold text-clinic-text px-1">طرق الدفع المربوطة</h3>

                <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/60 shadow-sm">
                    <!-- Vodafone Cash -->
                    <div class="p-3.5 flex items-center justify-between">
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-success-light text-clinic-success border border-clinic-success/20">
                            مربوط
                        </span>
                        <div class="flex items-center gap-3 text-right">
                            <div>
                                <h4 class="text-xs font-bold text-clinic-text">فودافون كاش (Vodafone Cash)</h4>
                                <span class="text-[10px] text-clinic-muted font-mono" dir="ltr">01012345678</span>
                            </div>
                            <div class="w-9 h-9 rounded-xl bg-red-500/10 text-red-600 flex items-center justify-center font-bold text-xs">
                                <span class="material-symbols-outlined text-[20px]">account_balance_wallet</span>
                            </div>
                        </div>
                    </div>

                    <!-- Instapay -->
                    <div class="p-3.5 flex items-center justify-between">
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-success-light text-clinic-success border border-clinic-success/20">
                            مربوط
                        </span>
                        <div class="flex items-center gap-3 text-right">
                            <div>
                                <h4 class="text-xs font-bold text-clinic-text">إنستاباي (InstaPay IPN)</h4>
                                <span class="text-[10px] text-clinic-muted font-mono" dir="ltr">patient@instapay</span>
                            </div>
                            <div class="w-9 h-9 rounded-xl bg-purple-500/10 text-purple-600 flex items-center justify-center font-bold text-xs">
                                <span class="material-symbols-outlined text-[20px]">flash_on</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- سجل المدفوعات والفواتير -->
            <div class="space-y-2">
                <h3 class="text-xs font-bold text-clinic-text px-1">سجل المعاملات والفواتير</h3>

                <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/60 shadow-sm">
                    <div class="p-3 flex items-center justify-between">
                        <div class="text-left">
                            <span class="text-xs font-bold text-clinic-text font-mono block">420 ج.م</span>
                            <span class="text-[9px] text-clinic-success font-bold">تم السداد بنجاح</span>
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-bold text-clinic-text block">كشف استشاري ومتابعة القلب</span>
                            <span class="text-[10px] text-clinic-muted">19 أكتوبر 2026 • فيزا **4921</span>
                        </div>
                    </div>

                    <div class="p-3 flex items-center justify-between">
                        <div class="text-left">
                            <span class="text-xs font-bold text-clinic-text font-mono block">650 ج.م</span>
                            <span class="text-[9px] text-clinic-success font-bold">تم السداد بنجاح</span>
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-bold text-clinic-text block">فحص إيكو موجات صوتية</span>
                            <span class="text-[10px] text-clinic-muted">15 سبتمبر 2026 • إنستاباي</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Bottom Navigation Bar -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="home" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">home</span>
                <span class="text-[9px]">الرئيسية</span>
            </button>
            <button type="button" data-nav="appointments" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">calendar_today</span>
                <span class="text-[9px]">المواعيد</span>
            </button>
            <button type="button" data-nav="chat" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">chat</span>
                <span class="text-[9px]">المحادثة</span>
            </button>
            <button type="button" data-nav="notifications" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">notifications</span>
                <span class="text-[9px]">التنبيهات</span>
            </button>
            <button type="button" data-nav="profile" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px] fill">person</span>
                <span class="text-[9px]">حسابي</span>
            </button>
        </div>

    </div>
    `;
};
