/**
 * 💬 StaffChatConversationsScreen Component for Storybook
 * شاشة قائمة محادثات المرضى للطاقم الطبي والسكرتارية (SRS Section 2.6)
 */
export const createStaffChatConversationsScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">محادثات المرضى</h1>
                    <p class="text-[10px] text-clinic-muted">3 محادثات جديدة غير مقروءة (SRS 2.6)</p>
                </div>
            </div>

            <button type="button" class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">mark_chat_unread</span>
            </button>
        </header>

        <!-- 🔹 3. Chat List Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3 pb-28 text-right">
            
            <!-- حقل البحث -->
            <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 shadow-xs">
                <span class="material-symbols-outlined text-[18px] text-clinic-muted">search</span>
                <input type="text" placeholder="بحث في محادثات المرضى..." class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:ring-0 p-0">
            </div>

            <!-- قائمة المحادثات النشطة -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/60 overflow-hidden shadow-2xs">
                
                <!-- محادثة 1: غير مقروءة (Unread) -->
                <div data-nav="chat" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle cursor-pointer transition-colors">
                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <span class="w-10 h-10 rounded-xl bg-clinic-primary-soft text-clinic-primary font-bold text-xs flex items-center justify-center">م.ع</span>
                            <span class="absolute -top-1 -right-1 w-3 h-3 bg-emerald-500 rounded-full border-2 border-white"></span>
                        </div>
                        <div class="text-right">
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-xs font-black text-clinic-text">محمد عبد الله محمود</h3>
                                <span class="text-[9px] font-bold px-1.5 rounded-full bg-emerald-500/10 text-emerald-600">مريض بالعيادة</span>
                            </div>
                            <p class="text-[10px] text-clinic-primary font-bold mt-0.5 truncate max-w-[190px]">دكتور أرفقت لك صورة تحليل الدهون الأخير...</p>
                        </div>
                    </div>
                    <div class="text-left flex flex-col items-end gap-1">
                        <span class="text-[9px] text-clinic-muted">09:30 ص</span>
                        <span class="w-4 h-4 rounded-full bg-clinic-primary text-white text-[9px] font-bold flex items-center justify-center">1</span>
                    </div>
                </div>

                <!-- محادثة 2 -->
                <div data-nav="chat" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle cursor-pointer transition-colors">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-xl bg-purple-500/10 text-purple-600 font-bold text-xs flex items-center justify-center">ف.ح</span>
                        <div class="text-right">
                            <h3 class="text-xs font-bold text-clinic-text">فاطمة حسن إبراهيم</h3>
                            <p class="text-[10px] text-clinic-muted mt-0.5 truncate max-w-[190px]">شكراً جزيلاً دكتور تم استلام الروشتة</p>
                        </div>
                    </div>
                    <span class="text-[9px] text-clinic-muted">أمس</span>
                </div>

                <!-- محادثة 3 -->
                <div data-nav="chat" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle cursor-pointer transition-colors">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 font-bold text-xs flex items-center justify-center">م.ع</span>
                        <div class="text-right">
                            <h3 class="text-xs font-bold text-clinic-text">محمود عثمان السيد</h3>
                            <p class="text-[10px] text-clinic-muted mt-0.5 truncate max-w-[190px]">هل أحضر صائماً قبل موعد رسم القلب؟</p>
                        </div>
                    </div>
                    <span class="text-[9px] text-clinic-muted">الخميس</span>
                </div>

            </div>

        </div>

    </div>
    `;
};
