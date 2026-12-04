/**
 * 🎓 DoctorCertificatesAwardsScreen Component for Storybook
 * شاشة شهادات واعتمادات وخبرات الطبيب والجوائز (Screen 32)
 */
export const createDoctorCertificatesAwardsScreen = ({
    doctorName = 'د. أحمد خليل',
    doctorTitle = 'استشاري أمراض القلب والقسطرة التداخلية'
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

        <!-- 🔹 2. Header Bar -->
        <header class="bg-clinic-card/90 backdrop-blur-md border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <button type="button" data-nav-back class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">الاعتمادات والخبرات</h1>
                    <p class="text-[10px] text-clinic-muted">السيرة الذاتية والدرجات العلمية</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">verified</span>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-24 text-right">
            
            <!-- ملخص إحصائيات الطبيب -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm flex items-center gap-3">
                <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=150&auto=format&fit=crop&q=80" alt="${doctorName}" class="w-13 h-13 rounded-xl object-cover border border-clinic-primary/20 shrink-0" />
                <div class="flex-1 min-w-0 text-right">
                    <div class="flex items-center gap-1">
                        <h3 class="text-xs font-bold text-clinic-text">${doctorName}</h3>
                        <span class="material-symbols-outlined text-[14px] text-clinic-primary fill">verified</span>
                    </div>
                    <p class="text-[11px] text-clinic-muted mt-0.5">${doctorTitle}</p>
                </div>
            </div>

            <!-- إحصائيات الخبرة الإكلينيكية -->
            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="bg-clinic-card p-3 rounded-2xl border border-clinic-border shadow-sm">
                    <span class="text-base font-black text-clinic-primary font-mono block">+18</span>
                    <span class="text-[9px] text-clinic-muted font-bold">عاماً من الخبرة</span>
                </div>
                <div class="bg-clinic-card p-3 rounded-2xl border border-clinic-border shadow-sm">
                    <span class="text-base font-black text-clinic-accent font-mono block">+12K</span>
                    <span class="text-[9px] text-clinic-muted font-bold">كشفاً ناجحاً</span>
                </div>
                <div class="bg-clinic-card p-3 rounded-2xl border border-clinic-border shadow-sm">
                    <span class="text-base font-black text-emerald-600 font-mono block">+3.5K</span>
                    <span class="text-[9px] text-clinic-muted font-bold">قسطرة تداخلية</span>
                </div>
            </div>

            <!-- الزمالات والشهادات الدولية -->
            <div class="space-y-2">
                <h3 class="text-xs font-bold text-clinic-text px-1">الشهادات والزمالات الدولية</h3>

                <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/60 shadow-sm">
                    <div class="p-3.5 flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">school</span>
                        </div>
                        <div class="text-right flex-1">
                            <h4 class="text-xs font-bold text-clinic-text">دكتوراه أمراض القلب والأوعية الدموية</h4>
                            <p class="text-[10px] text-clinic-muted mt-0.5">كلية الطب - جامعة القاهرة (قصر العيني)</p>
                        </div>
                    </div>

                    <div class="p-3.5 flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-clinic-accent-soft text-clinic-accent flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">workspace_premium</span>
                        </div>
                        <div class="text-right flex-1">
                            <h4 class="text-xs font-bold text-clinic-text">زمالة الكلية الأمريكية لأمراض القلب (FACC)</h4>
                            <p class="text-[10px] text-clinic-muted mt-0.5">American College of Cardiology - الولايات المتحدة</p>
                        </div>
                    </div>

                    <div class="p-3.5 flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">military_tech</span>
                        </div>
                        <div class="text-right flex-1">
                            <h4 class="text-xs font-bold text-clinic-text">عضو الجمعية الأوروبية لأمراض القلب (ESC)</h4>
                            <p class="text-[10px] text-clinic-muted mt-0.5">European Society of Cardiology - فرنسا</p>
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
