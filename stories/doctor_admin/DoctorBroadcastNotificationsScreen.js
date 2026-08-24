/**
 * 📢 DoctorBroadcastNotificationsScreen Component for Storybook
 * شاشة إرسال التنبيهات والإشعارات الجماعية للمرضى (Broadcast Push Notifications Hub)
 */
export const createDoctorBroadcastNotificationsScreen = () => {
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

        <!-- 🔹 2. Top Header Bar -->
        <header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <button type="button" data-nav="admin_dashboard" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">إرسال إشعارات وتنبيهات</h1>
                    <p class="text-[10px] text-clinic-muted">إشعار فوري على هواتف مرضى العيادة</p>
                </div>
            </div>

            <span class="material-symbols-outlined text-clinic-primary text-[22px]">campaign</span>
        </header>

        <!-- 🔹 3. Scrollable Broadcast Form Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- 1. تحديد الفئة المستهدفة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <span class="text-xs font-black text-clinic-primary block flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">group</span>
                    <span>الشريحة المستهدفة بالإشعار</span>
                </span>

                <div class="grid grid-cols-2 gap-2">
                    <label class="p-2.5 rounded-xl border-2 border-clinic-primary bg-clinic-primary-soft/30 flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="target_audience" checked class="w-4 h-4 text-clinic-primary">
                        <div>
                            <span class="text-xs font-black text-clinic-text block">جميع المرضى</span>
                            <span class="text-[9px] text-clinic-muted block">1,840 مريض مسجل</span>
                        </div>
                    </label>

                    <label class="p-2.5 rounded-xl border border-clinic-border bg-clinic-bg hover:bg-clinic-primary-soft/10 flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="target_audience" class="w-4 h-4 text-clinic-primary">
                        <div>
                            <span class="text-xs font-black text-clinic-text block">مرضى اليوم فقط</span>
                            <span class="text-[9px] text-clinic-muted block">18 مريض بالانتظار</span>
                        </div>
                    </label>

                    <label class="p-2.5 rounded-xl border border-clinic-border bg-clinic-bg hover:bg-clinic-primary-soft/10 flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="target_audience" class="w-4 h-4 text-clinic-primary">
                        <div>
                            <span class="text-xs font-black text-clinic-text block">فرع المعادي فقط</span>
                            <span class="text-[9px] text-clinic-muted block">1,120 مريض</span>
                        </div>
                    </label>

                    <label class="p-2.5 rounded-xl border border-clinic-border bg-clinic-bg hover:bg-clinic-primary-soft/10 flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="target_audience" class="w-4 h-4 text-clinic-primary">
                        <div>
                            <span class="text-xs font-black text-clinic-text block">فرع التجمع فقط</span>
                            <span class="text-[9px] text-clinic-muted block">720 مريض</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 2. قوالب جاهزة سريعة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <span class="text-xs font-black text-clinic-primary flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[17px]">auto_awesome</span>
                    <span>قوالب رسائل سريعة</span>
                </span>

                <div class="flex items-center gap-2 overflow-x-auto hide-scrollbar pb-1 text-xs">
                    <button class="px-3 py-1.5 rounded-xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/20 font-bold shrink-0 hover:bg-clinic-primary hover:text-white transition-colors">
                        تأخير مواعيد العيادة ⏰
                    </button>
                    <button class="px-3 py-1.5 rounded-xl bg-clinic-bg border border-clinic-border text-clinic-text font-bold shrink-0 hover:bg-clinic-primary-light hover:text-clinic-primary transition-colors">
                        إجازة رسمية 🏖️
                    </button>
                    <button class="px-3 py-1.5 rounded-xl bg-clinic-bg border border-clinic-border text-clinic-text font-bold shrink-0 hover:bg-clinic-primary-light hover:text-clinic-primary transition-colors">
                        افتتاح فرع جديد 🏥
                    </button>
                </div>
            </div>

            <!-- 3. كتابة عنوان ومحتوى الإشعار -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <span class="text-xs font-black text-clinic-primary block flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">edit_notifications</span>
                    <span>نص الإشعار</span>
                </span>

                <div class="space-y-2.5">
                    <div>
                        <label class="text-[11px] font-bold text-clinic-text block mb-1">عنوان الإشعار *</label>
                        <input type="text" value="تنويه هام بشأن مواعيد كشوفات اليوم" class="w-full bg-clinic-bg border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary">
                    </div>

                    <div>
                        <label class="text-[11px] font-bold text-clinic-text block mb-1">نص الرسالة والتفاصيل *</label>
                        <textarea rows="3" class="w-full bg-clinic-bg border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary leading-relaxed">نظراً لظرف طارئ بمستشفى العمليات، سيبدأ استقبال كشوفات فرع المعادي اليوم في تمام الساعة 05:30 مساءً بدلاً من 04:00 مساءً. شكراً لتفهمكم.</textarea>
                    </div>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Sticky Send Button -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3.5 z-40 shadow-lg">
            <button type="button" data-nav="admin_dashboard" class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                <span>إرسال الإشعار الفوري للمرضى الآن</span>
                <span class="material-symbols-outlined text-[18px]">send</span>
            </button>
        </div>

    </div>
    `;
};
