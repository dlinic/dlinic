/**
 * 🖨️ DoctorPrintableRxScreen Component for Storybook
 * شاشة معاينة وطباعة الروشتة الطبية الورقية الرسمية (A5 Printable Rx Template)
 */
export const createDoctorPrintableRxScreen = () => {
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
                <button type="button" data-nav="admin_rx_medicines" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">معاينة وطباعة الروشتة</h1>
                    <p class="text-[10px] text-clinic-muted">نموذج الطباعة الرسمي A5 • طابعة العيادة</p>
                </div>
            </div>

            <!-- زر خيارات الطابعة -->
            <button type="button" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">print</span>
            </button>
        </header>

        <!-- 🔹 3. Scrollable Printable Rx Sheet Simulation -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-3 space-y-3 pb-24 text-right">

            <!-- 📄 ورقة الروشتة الرسمية البيضاء A5 -->
            <div class="bg-white text-slate-900 rounded-2xl p-4 shadow-lg border border-slate-200 space-y-3 relative overflow-hidden font-sans">
                
                <!-- رأس ورقة الروشتة (Letterhead) -->
                <div class="border-b-2 border-clinic-primary pb-3 flex items-start justify-between">
                    <div class="text-right">
                        <h2 class="text-xs font-black text-clinic-primary font-cairo">د. أحمد خليل إسماعيل</h2>
                        <p class="text-[8px] font-bold text-slate-700 font-cairo">استشاري أمراض القلب والأوعية الدموية والقسطرة</p>
                        <p class="text-[7px] text-slate-500 font-cairo">دكتوراه طب القلب - كلية الطب جامعة القاهرة (القصر العيني)</p>
                    </div>

                    <div class="text-left" dir="ltr">
                        <h2 class="text-[11px] font-extrabold text-clinic-primary">Dr. Ahmed Khalil</h2>
                        <p class="text-[7px] font-semibold text-slate-600">Consultant of Cardiology & Angioplasty</p>
                        <p class="text-[7px] text-slate-500 font-mono">M.D. Cairo University</p>
                    </div>
                </div>

                <!-- بيانات المريض وتاريخ الكشف -->
                <div class="grid grid-cols-2 gap-2 bg-slate-50 rounded-xl p-2.5 border border-slate-200 text-[9px] font-cairo">
                    <div>
                        <span class="text-slate-500">اسم المريض: </span>
                        <strong class="text-slate-900 font-bold">أحمد محمد الشناوي</strong>
                    </div>
                    <div>
                        <span class="text-slate-500">السن / النوع: </span>
                        <strong class="text-slate-900 font-bold">45 سنة • ذكر</strong>
                    </div>
                    <div>
                        <span class="text-slate-500">التشخيص: </span>
                        <strong class="text-clinic-primary font-bold">ارتفاع ضغط الدم (HTN)</strong>
                    </div>
                    <div>
                        <span class="text-slate-500">تاريخ الكشف: </span>
                        <strong class="text-slate-900 font-mono" dir="ltr">25/08/2026</strong>
                    </div>
                </div>

                <!-- رمز الروشتة الطبي ℞ وقائمة الأدوية الموصوفة -->
                <div class="space-y-3 pt-1 min-h-[220px]">
                    <div class="flex items-center gap-2">
                        <span class="text-2xl font-serif font-black text-clinic-primary leading-none">℞</span>
                        <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">Prescription & Dosage</span>
                    </div>

                    <!-- أدوية الروشتة -->
                    <div class="space-y-2.5 pl-2 font-mono text-[10px]" dir="ltr">
                        <!-- دواء 1 -->
                        <div class="border-b border-slate-100 pb-1.5">
                            <div class="flex items-center justify-between text-slate-950 font-bold text-[11px]">
                                <span>1. Concor 5 mg</span>
                                <span class="text-[9px] text-slate-500 font-normal">Box 1</span>
                            </div>
                            <p class="text-[9px] text-slate-600 font-cairo mt-0.5" dir="rtl">• قرص واحد يومياً صباحاً بعد الإفطار</p>
                        </div>

                        <!-- دواء 2 -->
                        <div class="border-b border-slate-100 pb-1.5">
                            <div class="flex items-center justify-between text-slate-950 font-bold text-[11px]">
                                <span>2. Lipitor 20 mg</span>
                                <span class="text-[9px] text-slate-500 font-normal">Box 1</span>
                            </div>
                            <p class="text-[9px] text-slate-600 font-cairo mt-0.5" dir="rtl">• قرص واحد يومياً مساءً قبل النوم</p>
                        </div>

                        <!-- دواء 3 -->
                        <div class="border-b border-slate-100 pb-1.5">
                            <div class="flex items-center justify-between text-slate-950 font-bold text-[11px]">
                                <span>3. Aspocid 75 mg (Chewable)</span>
                                <span class="text-[9px] text-slate-500 font-normal">Box 1</span>
                            </div>
                            <p class="text-[9px] text-slate-600 font-cairo mt-0.5" dir="rtl">• قرص واحد مضغ يومياً بعد الغداء</p>
                        </div>
                    </div>

                    <!-- ملاحظات وفحوصات مطلوبة -->
                    <div class="p-2 rounded-lg bg-blue-50/70 border border-blue-100 text-[8px] font-cairo space-y-0.5">
                        <strong class="text-blue-900 block font-bold">فحوصات مطلوبة قبل الاستشارة القادمة:</strong>
                        <p class="text-blue-800">• تحليل دهون كاملة في الدم (Lipid Profile) + وظائف كلى (Creatinine)</p>
                    </div>
                </div>

                <!-- توقيع وختم الطبيب وباركود الروشتة -->
                <div class="pt-3 border-t border-slate-200 flex items-end justify-between">
                    <!-- باركود الروشتة الرقمي -->
                    <div class="text-center">
                        <div class="w-16 h-16 bg-slate-900 rounded-lg p-1 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[28px] text-white">qr_code_2</span>
                        </div>
                        <span class="text-[7px] text-slate-500 font-mono mt-0.5 block" dir="ltr">RX-2026-901</span>
                    </div>

                    <!-- الختم والتوقيع -->
                    <div class="text-left font-cairo">
                        <div class="w-20 h-10 border-b border-dashed border-slate-400 flex items-center justify-center">
                            <span class="text-[12px] font-serif italic text-clinic-primary font-bold">Dr. A. Khalil</span>
                        </div>
                        <span class="text-[8px] font-bold text-slate-700 block mt-1">توقيع وختم الطبيب</span>
                    </div>
                </div>

                <!-- فوتر الروشتة وعناوين الفروع -->
                <div class="pt-2 border-t border-slate-100 text-[7px] text-slate-500 text-center font-cairo leading-tight space-y-0.5">
                    <p>فرع المعادي: شارع النصر، أمام جراند مول • فرع التجمع: CMC Mall عيادة 302</p>
                    <p class="font-mono" dir="ltr">Hotline: 01000000000 • WhatsApp: 01111111111</p>
                </div>

            </div>

            <!-- 🔹 خيارات الطابعة والأزرار التفاعلية -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between text-xs font-bold">
                    <span class="text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px] text-clinic-primary">devices</span>
                        <span>الطابعة المحددة:</span>
                    </span>
                    <span class="text-emerald-600 font-mono text-[10px] bg-emerald-500/10 px-2 py-0.5 rounded-md">HP LaserJet Pro (WiFi)</span>
                </div>

                <!-- أزرار الإجراء السريع -->
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" class="py-3 px-3 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-98 text-white font-black text-xs flex items-center justify-center gap-1.5 shadow-md shadow-clinic-primary/20 transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">print</span>
                        <span>طباعة فورية</span>
                    </button>
                    <button type="button" class="py-3 px-3 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-light border border-clinic-border text-clinic-text hover:text-clinic-primary font-bold text-xs flex items-center justify-center gap-1.5 transition-all cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">picture_as_pdf</span>
                        <span>تصدير PDF</span>
                    </button>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Bottom Navigation Bar for Doctor Admin -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="admin_dashboard" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">dashboard</span>
                <span class="text-[9px]">الرئيسية</span>
            </button>
            <button type="button" data-nav="admin_rx_medicines" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px] fill">medication</span>
                <span class="text-[9px]">الروشتات</span>
            </button>
            <button type="button" data-nav="admin_features" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">toggle_on</span>
                <span class="text-[9px]">الميزات</span>
            </button>
            <button type="button" data-nav="admin_branding" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">palette</span>
                <span class="text-[9px]">الهوية</span>
            </button>
            <button type="button" data-nav="admin_finance" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">account_balance_wallet</span>
                <span class="text-[9px]">الماليات</span>
            </button>
        </div>

    </div>
    `;
};
