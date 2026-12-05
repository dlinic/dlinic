/**
 * 📲 SecretaryQueueScannerScreen Component for Storybook
 * شاشة السكرتارية لمسح باركود التذاكر وتنظيم الطابور وتسجيل الحضور (SRS Section 2.4)
 */
export const createSecretaryQueueScannerScreen = () => {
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
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">support_agent</span>
                </div>
                <div>
                    <h1 class="text-xs font-black text-clinic-text">استقبال العيادة (السكرتارية)</h1>
                    <p class="text-[10px] text-clinic-muted">تسجيل الحضور ومسح الـ QR</p>
                </div>
            </div>

            <button type="button" data-nav="auth_welcome" class="w-8 h-8 rounded-full bg-rose-500/10 text-rose-600 flex items-center justify-center hover:bg-rose-500/20" title="خروج">
                <span class="material-symbols-outlined text-[18px]">logout</span>
            </button>
        </header>

        <!-- 🔹 3. Scanner & Queue Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-20 text-right">
            
            <!-- QR Camera Scanner Viewport -->
            <div class="relative h-44 w-full bg-slate-950 rounded-2xl overflow-hidden border-2 border-dashed border-clinic-primary/60 flex flex-col items-center justify-center text-center p-4">
                <!-- Laser Scan Line Animation -->
                <div class="absolute inset-x-8 h-0.5 bg-emerald-400 shadow-[0_0_12px_#34d399] animate-pulse"></div>
                <span class="material-symbols-outlined text-[40px] text-white/40 mb-1">qr_code_scanner</span>
                <p class="text-xs font-bold text-white">وجه الكاميرا نحو باركود تذكرة المريض</p>
                <span class="text-[10px] text-slate-400 mt-0.5">لتسجيل الحضور وتأكيد رقم الطابور فوراً</span>
            </div>

            <!-- Manual Search Input -->
            <div class="space-y-1.5">
                <label class="text-xs font-bold text-clinic-text">أو ابحث برقم الهاتف أو الملف</label>
                <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 shadow-xs">
                    <span class="material-symbols-outlined text-[18px] text-clinic-muted">search</span>
                    <input type="text" placeholder="رقم هاتف المريض أو #8472..." class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:ring-0 p-0">
                </div>
            </div>

            <!-- Scanned Patient Ticket Result (Card) -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border-2 border-emerald-500/40 shadow-sm space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600">تم التحقق من التذكرة بنجاح</span>
                    <span class="text-xs font-mono font-black text-clinic-primary">#CL-94218</span>
                </div>

                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-bold text-clinic-text">محمد عبد الله محمود</h3>
                        <p class="text-[10px] text-clinic-muted mt-0.5">كشف عيادة • الرسوم: 450 ج.م</p>
                    </div>
                    <span class="text-xs font-bold text-clinic-success bg-clinic-success-light px-2 py-1 rounded-xl">مسدد (Paid)</span>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <button type="button" class="py-2 px-3 rounded-xl bg-clinic-primary text-white text-xs font-bold flex items-center justify-center gap-1 shadow-xs">
                        <span class="material-symbols-outlined text-[15px]">how_to_reg</span>
                        <span>تسجيل الحضور</span>
                    </button>
                    <button type="button" class="py-2 px-3 rounded-xl bg-clinic-bg-subtle text-clinic-text border border-clinic-border text-xs font-bold flex items-center justify-center gap-1">
                        <span class="material-symbols-outlined text-[15px] text-clinic-primary">print</span>
                        <span>طباعة إيصال</span>
                    </button>
                </div>
            </div>

            <!-- Today's Attendance Counter -->
            <div class="grid grid-cols-2 gap-2 text-center text-xs font-bold">
                <div class="bg-clinic-card p-3 rounded-2xl border border-clinic-border">
                    <span class="text-sm font-black text-clinic-primary font-mono block">12</span>
                    <span class="text-[10px] text-clinic-muted">حضروا بالاستقبال</span>
                </div>
                <div class="bg-clinic-card p-3 rounded-2xl border border-clinic-border">
                    <span class="text-sm font-black text-amber-500 font-mono block">6</span>
                    <span class="text-[10px] text-clinic-muted">في الطريق</span>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Secretary Bottom Nav Bar -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <div class="flex flex-col items-center text-clinic-primary font-bold">
                <span class="material-symbols-outlined text-[20px] fill">qr_code_scanner</span>
                <span class="text-[9px]">الاستقبال</span>
            </div>
            <div data-nav="appointments" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">format_list_numbered</span>
                <span class="text-[9px]">الطابور</span>
            </div>
            <div data-nav="payment_methods" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">payments</span>
                <span class="text-[9px]">الخزينة</span>
            </div>
            <div data-nav="help" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">call</span>
                <span class="text-[9px]">الاتصالات</span>
            </div>
        </div>

    </div>
    `;
};
