/**
 * 🧾 DigitalInvoiceReceiptScreen Component for Storybook
 * شاشة إيصال السداد الرقمي والفاتورة الإلكترونية المعتمدة
 */
export const createDigitalInvoiceReceiptScreen = () => {
    return `
    <!-- 📱 Real Mobile Simulator Frame -->
    <div class="relative w-[390px] h-[844px] bg-clinic-bg rounded-[44px] shadow-[0_25px_70px_rgba(0,0,0,0.4)] border-[10px] border-slate-800 flex flex-col overflow-hidden text-clinic-text font-cairo select-none">
        
        <!-- 🔹 1. Phone Dynamic Island & Status Bar -->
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
        <header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <button type="button" data-nav="ticket" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">الفاتورة الإلكترونية وإيصال الدفع</h1>
                    <p class="text-[10px] text-clinic-muted">فاتورة ضريبية رسمية مبسطة</p>
                </div>
            </div>

            <!-- زر مشاركة الفاتورة -->
            <button type="button" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">share</span>
            </button>
        </header>

        <!-- 🔹 3. Scrollable Invoice Receipt Body -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-right">

            <!-- 🧾 كارت الفاتورة الورقي الأنيق -->
            <div class="bg-clinic-card rounded-3xl p-5 border border-clinic-border shadow-md space-y-4 relative overflow-hidden">
                
                <!-- رأس الفاتورة والختم الأخضر -->
                <div class="flex items-start justify-between border-b border-clinic-border/80 pb-3.5">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span class="text-[9px] font-black text-emerald-600 uppercase tracking-widest">فاتورة ضريبية مسددة</span>
                        </div>
                        <h2 class="text-sm font-black text-clinic-text mt-1">عيادات د. أحمد خليل التخصصية</h2>
                        <p class="text-[9px] text-clinic-muted">استشاري أمراض القلب وقسطرة الشرايين</p>
                        <span class="text-[9px] text-clinic-muted font-mono block mt-0.5" dir="ltr">Tax ID: 492-817-302</span>
                    </div>

                    <!-- بادج تم الدفع -->
                    <div class="px-2.5 py-1 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 text-[10px] font-black flex items-center gap-1 shrink-0">
                        <span class="material-symbols-outlined text-[14px]">verified</span>
                        <span>مدفوع أونلاين</span>
                    </div>
                </div>

                <!-- معلومات الفاتورة والعميل -->
                <div class="grid grid-cols-2 gap-3 bg-clinic-bg-subtle/70 rounded-2xl p-3 border border-clinic-border/60 text-[10px]">
                    <div>
                        <span class="text-clinic-muted block text-[9px]">رقم الفاتورة (Invoice #):</span>
                        <span class="font-mono font-black text-clinic-text block mt-0.5">INV-2026-0849</span>
                    </div>
                    <div>
                        <span class="text-clinic-muted block text-[9px]">تاريخ ووقت السداد:</span>
                        <span class="font-mono font-bold text-clinic-text block mt-0.5" dir="ltr">25 Aug 2026, 09:30 AM</span>
                    </div>
                    <div>
                        <span class="text-clinic-muted block text-[9px]">اسم المريض:</span>
                        <span class="font-bold text-clinic-text block mt-0.5">أحمد محمد الشناوي</span>
                    </div>
                    <div>
                        <span class="text-clinic-muted block text-[9px]">فرع العيادة:</span>
                        <span class="font-bold text-clinic-primary block mt-0.5">فرع المعادي الرئيسي</span>
                    </div>
                </div>

                <!-- جدول بنود ورسوم الخدمات -->
                <div class="space-y-2">
                    <span class="text-[11px] font-black text-clinic-text block">تفاصيل البنود والخدمات الطبية:</span>
                    
                    <div class="space-y-1.5 divide-y divide-clinic-border/50 text-[11px]">
                        <!-- بند 1 -->
                        <div class="flex items-center justify-between pt-1">
                            <div>
                                <span class="font-bold text-clinic-text block">كشف استشاري قلب وفحص سريري</span>
                                <span class="text-[9px] text-clinic-muted block">حجز مؤكد • كود الموعد #CK-402</span>
                            </div>
                            <span class="font-mono font-black text-clinic-text" dir="ltr">450.00 EGP</span>
                        </div>

                        <!-- بند 2 -->
                        <div class="flex items-center justify-between pt-2">
                            <div>
                                <span class="font-bold text-clinic-text block">رسم قلب إلكتروني قياسي (ECG)</span>
                                <span class="text-[9px] text-clinic-muted block">فحص تشخيصي فوري بالعيادة</span>
                            </div>
                            <span class="font-mono font-black text-clinic-text" dir="ltr">150.00 EGP</span>
                        </div>

                        <!-- خصم كوبون ترويجي -->
                        <div class="flex items-center justify-between pt-2 text-emerald-600">
                            <div class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">local_offer</span>
                                <span class="font-bold">خصم كود العيادة (HEART2026)</span>
                            </div>
                            <span class="font-mono font-black" dir="ltr">- 50.00 EGP</span>
                        </div>
                    </div>
                </div>

                <!-- الحساب الإجمالي والضريبة -->
                <div class="pt-3 border-t border-dashed border-clinic-border space-y-1.5 text-[11px]">
                    <div class="flex items-center justify-between text-clinic-muted">
                        <span>المجموع الفرعي:</span>
                        <span class="font-mono font-bold" dir="ltr">550.00 EGP</span>
                    </div>
                    <div class="flex items-center justify-between text-clinic-muted">
                        <span>ضريبة القيمة المضافة (14% VAT):</span>
                        <span class="font-mono font-bold" dir="ltr">77.00 EGP</span>
                    </div>
                    
                    <!-- الإجمالي الصافي -->
                    <div class="pt-2 border-t border-clinic-border flex items-center justify-between text-xs">
                        <span class="font-black text-clinic-text">إجمالي المبلغ المسدد:</span>
                        <span class="text-sm font-black text-clinic-primary font-mono" dir="ltr">627.00 EGP</span>
                    </div>
                </div>

                <!-- تفاصيل عملية الدفع الإلكترونية -->
                <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/60 flex items-center justify-between text-[10px]">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-blue-600 flex items-center justify-center font-black shrink-0">
                            <span class="material-symbols-outlined text-[18px]">credit_card</span>
                        </div>
                        <div>
                            <span class="font-bold text-clinic-text block">بطاقة بنكية (Visa / Mastercard)</span>
                            <span class="text-clinic-muted font-mono" dir="ltr">•••• •••• •••• 4242</span>
                        </div>
                    </div>
                    <div class="text-left font-mono text-[9px] text-clinic-muted" dir="ltr">
                        <span class="block text-emerald-600 font-bold">AUTH: OK-98231</span>
                        <span>Ref: TXN-554109</span>
                    </div>
                </div>

                <!-- رمز الـ QR الضريبي المشفر -->
                <div class="pt-3 border-t border-dashed border-clinic-border flex flex-col items-center justify-center gap-2 text-center">
                    <div class="w-28 h-28 bg-white p-2 rounded-2xl border border-slate-300 shadow-xs flex items-center justify-center">
                        <div class="w-full h-full bg-slate-900 rounded-lg flex flex-col items-center justify-center text-white text-[8px] font-mono p-1 leading-tight text-center">
                            <span class="material-symbols-outlined text-[32px] text-white">qr_code_2</span>
                            <span class="text-[7px]">ZATCA / ETA COMPLIANT</span>
                        </div>
                    </div>
                    <p class="text-[8px] text-clinic-muted max-w-[240px]">هذه فاتورة إلكترونية ضريبية معتمدة صادرة من النظام السحابي لعيادات My Clinic</p>
                </div>

            </div>

            <!-- أزرار الإجراءات السريعة -->
            <div class="space-y-2 pt-1">
                <button type="button" class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-98 text-white font-black text-xs flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">download</span>
                    <span>تحميل الفاتورة الرسمية (PDF)</span>
                </button>

                <button type="button" data-nav="ticket" class="w-full py-3 px-4 rounded-2xl bg-clinic-card hover:bg-clinic-primary-light border border-clinic-border text-clinic-text hover:text-clinic-primary font-bold text-xs flex items-center justify-center gap-2 transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">confirmation_number</span>
                    <span>عرض تذكرة الكشف والباركود</span>
                </button>
            </div>

        </div>

    </div>
    `;
};
