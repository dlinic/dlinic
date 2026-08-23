/**
 * 👨‍👩‍👧 FamilyMembersScreen Component for Storybook
 * شاشة إدارة أفراد العائلة وملفات التابعين (Screen 21)
 */
export const createFamilyMembersScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">أفراد العائلة</h1>
                    <p class="text-[10px] text-clinic-muted">إدارة ملفات التابعين والحجز لهم</p>
                </div>
            </div>

            <button type="button" data-nav="edit_profile" class="bg-clinic-primary text-white text-xs font-bold px-3 py-1.5 rounded-xl flex items-center gap-1 shadow-xs hover:bg-clinic-primary-hover transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">person_add</span>
                <span>إضافة فرد</span>
            </button>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-right">
            
            <!-- صاحب الحساب الأساسي -->
            <div class="bg-clinic-card rounded-2xl p-4 border-2 border-clinic-primary/40 shadow-sm flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-full overflow-hidden border-2 border-clinic-primary p-0.5 shrink-0">
                        <img src="https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=150&auto=format&fit=crop&q=80" alt="Patient" class="w-full h-full object-cover rounded-full" />
                    </div>
                    <div class="text-right">
                        <div class="flex items-center gap-1">
                            <h3 class="text-xs font-bold text-clinic-text">محمد عبد الله</h3>
                            <span class="text-[9px] bg-clinic-primary text-white font-bold px-2 py-0.2 rounded-md">أنت (الحساب الأساسي)</span>
                        </div>
                        <p class="text-[10px] text-clinic-muted mt-0.5">ملف طبي: #8472 • 44 سنة</p>
                    </div>
                </div>
                <span class="material-symbols-outlined text-[20px] text-clinic-primary fill">radio_button_checked</span>
            </div>

            <!-- التابع 1: الوالد -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-3 transition-all hover:shadow-md">
                <div class="flex items-center justify-between pb-2.5 border-b border-clinic-border/60">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-full overflow-hidden border border-clinic-border p-0.5 shrink-0">
                            <img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=150&auto=format&fit=crop&q=80" alt="Father" class="w-full h-full object-cover rounded-full" />
                        </div>
                        <div class="text-right">
                            <h4 class="text-xs font-bold text-clinic-text">عبد الله محمود (الوالد)</h4>
                            <p class="text-[10px] text-clinic-muted">ملف طبي: #9102 • 72 سنة</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-accent-soft text-clinic-accent border border-clinic-accent/20">
                        متابع قلب منتظم
                    </span>
                </div>

                <div class="flex items-center gap-2 text-xs">
                    <button type="button" data-nav="booking" class="flex-1 py-2 px-3 bg-clinic-primary/10 hover:bg-clinic-primary/20 text-clinic-primary font-bold text-xs rounded-xl transition-colors flex items-center justify-center gap-1 cursor-pointer">
                        <span class="material-symbols-outlined text-[15px]">calendar_add_on</span>
                        حجز موعد للوالد
                    </button>
                    <button type="button" data-nav="history" class="py-2 px-3 bg-clinic-bg-subtle hover:bg-clinic-card border border-clinic-border text-clinic-muted font-bold text-xs rounded-xl transition-colors cursor-pointer">
                        الملف الطبي
                    </button>
                </div>
            </div>

            <!-- التابع 2: الزوجة -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm space-y-3 transition-all hover:shadow-md">
                <div class="flex items-center justify-between pb-2.5 border-b border-clinic-border/60">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-full overflow-hidden border border-clinic-border p-0.5 shrink-0">
                            <img src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=150&auto=format&fit=crop&q=80" alt="Wife" class="w-full h-full object-cover rounded-full" />
                        </div>
                        <div class="text-right">
                            <h4 class="text-xs font-bold text-clinic-text">سارة إبراهيم (الزوجة)</h4>
                            <p class="text-[10px] text-clinic-muted">ملف طبي: #9430 • 39 سنة</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-clinic-success-light text-clinic-success border border-clinic-success/20">
                        حساب مفعل
                    </span>
                </div>

                <div class="flex items-center gap-2 text-xs">
                    <button type="button" data-nav="booking" class="flex-1 py-2 px-3 bg-clinic-primary/10 hover:bg-clinic-primary/20 text-clinic-primary font-bold text-xs rounded-xl transition-colors flex items-center justify-center gap-1 cursor-pointer">
                        <span class="material-symbols-outlined text-[15px]">calendar_add_on</span>
                        حجز موعد للزوجة
                    </button>
                    <button type="button" data-nav="history" class="py-2 px-3 bg-clinic-bg-subtle hover:bg-clinic-card border border-clinic-border text-clinic-muted font-bold text-xs rounded-xl transition-colors cursor-pointer">
                        الملف الطبي
                    </button>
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
