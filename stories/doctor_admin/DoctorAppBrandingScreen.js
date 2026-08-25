/**
 * 🎨 DoctorAppBrandingScreen Component for Storybook
 * شاشة التحكم في هوية وألوان وثيمات التطبيق (App Branding & Live Theme Engine)
 */
export const createDoctorAppBrandingScreen = ({
    appName = 'عيادة د. أحمد خليل',
    doctorTitle = 'استشاري أمراض القلب والقسطرة التداخلية',
    primaryColor = '#0D6EFD',
    accentColor = '#10B981'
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

        <!-- 🔹 2. Top Header Bar -->
        <header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <button type="button" data-nav="admin_dashboard" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
                <div>
                    <h1 class="text-sm font-extrabold text-clinic-text">ألوان وهوية التطبيق</h1>
                    <p class="text-[10px] text-clinic-muted">تخصيص اللوجو والثيم والألوان الحية</p>
                </div>
            </div>

            <button type="button" data-nav="admin_dashboard" class="px-3 py-1.5 rounded-xl bg-clinic-primary text-white text-xs font-bold shadow-xs cursor-pointer">
                حفظ
            </button>
        </header>

        <!-- 🔹 3. Scrollable Branding Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">
            
            <!-- 1. المعاينة المباشرة (Live Interactive Mini Preview) -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-text flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary">preview</span>
                        <span>معاينة حية لواجهة المريض</span>
                    </span>
                    <span class="text-[9px] px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-600 font-bold">مباشر</span>
                </div>

                <!-- مصغر كارت المريض التفاعلي -->
                <div class="rounded-2xl p-3.5 bg-gradient-to-l from-clinic-primary to-blue-900 text-white shadow-md space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-full bg-white/20 border border-white/30 flex items-center justify-center font-bold text-xs">
                                د.أ
                            </div>
                            <div>
                                <span class="text-xs font-black block">${appName}</span>
                                <span class="text-[9px] text-white/80 block">${doctorTitle}</span>
                            </div>
                        </div>
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    </div>

                    <div class="pt-2 border-t border-white/20 flex items-center justify-between text-[10px]">
                        <span>حجز كشف عيادة</span>
                        <span class="px-2 py-0.5 rounded-lg bg-white text-clinic-primary font-black">احجز الآن</span>
                    </div>
                </div>
            </div>

            <!-- 2. الاسم والشعار -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <span class="text-xs font-black text-clinic-primary block flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">edit_note</span>
                    <span>النصوص واللوجو</span>
                </span>

                <div class="space-y-2.5">
                    <div>
                        <label class="text-[11px] font-bold text-clinic-text block mb-1">اسم العيادة / التطبيق</label>
                        <input type="text" value="${appName}" class="w-full bg-clinic-bg border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary">
                    </div>

                    <div>
                        <label class="text-[11px] font-bold text-clinic-text block mb-1">المسمى والتخصص الفرعي</label>
                        <input type="text" value="${doctorTitle}" class="w-full bg-clinic-bg border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary">
                    </div>

                    <!-- رفع اللوجو -->
                    <div>
                        <label class="text-[11px] font-bold text-clinic-text block mb-1">لوجو وصورة الطبيب / العيادة</label>
                        <div class="flex items-center gap-3 p-2.5 rounded-xl bg-clinic-bg border border-dashed border-clinic-border">
                            <div class="w-12 h-12 rounded-xl overflow-hidden border border-clinic-border shrink-0">
                                <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=120&auto=format&fit=crop&q=80" alt="Logo" class="w-full h-full object-cover">
                            </div>
                            <div class="flex-1">
                                <button type="button" class="px-2.5 py-1 rounded-lg bg-clinic-primary-light text-clinic-primary text-[10px] font-bold border border-clinic-primary/20 hover:bg-clinic-primary hover:text-white transition-colors cursor-pointer">
                                    تغيير الصورة
                                </button>
                                <span class="text-[9px] text-clinic-muted block mt-1">PNG أو JPG (مربع 500x500)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. منتقي الألوان الأساسية (Primary Theme Color) -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-primary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">palette</span>
                        <span>اللون الرئيسي للتطبيق (Primary Color)</span>
                    </span>
                    <span class="text-[10px] font-mono text-clinic-muted">#0D6EFD</span>
                </div>

                <!-- خيارات باليت الألوان المعتمدة -->
                <div class="grid grid-cols-6 gap-2">
                    <button type="button" class="h-10 rounded-xl bg-[#0D6EFD] ring-2 ring-offset-2 ring-[#0D6EFD] flex items-center justify-center text-white cursor-pointer shadow-xs">
                        <span class="material-symbols-outlined text-[16px]">check</span>
                    </button>
                    <button type="button" class="h-10 rounded-xl bg-[#10B981] hover:scale-105 transition-transform cursor-pointer shadow-xs"></button>
                    <button type="button" class="h-10 rounded-xl bg-[#4F46E5] hover:scale-105 transition-transform cursor-pointer shadow-xs"></button>
                    <button type="button" class="h-10 rounded-xl bg-[#7C3AED] hover:scale-105 transition-transform cursor-pointer shadow-xs"></button>
                    <button type="button" class="h-10 rounded-xl bg-[#0891B2] hover:scale-105 transition-transform cursor-pointer shadow-xs"></button>
                    <button type="button" class="h-10 rounded-xl bg-[#E11D48] hover:scale-105 transition-transform cursor-pointer shadow-xs"></button>
                </div>

                <div class="pt-2 flex items-center gap-2">
                    <span class="text-[11px] text-clinic-muted font-bold shrink-0">أو كود Hex مخصص:</span>
                    <input type="text" value="#0D6EFD" class="flex-1 bg-clinic-bg border border-clinic-border rounded-xl px-3 py-1.5 text-xs text-clinic-text font-mono text-left" dir="ltr">
                </div>
            </div>

            <!-- 4. خيارات المظهر والوضع الليلي -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <span class="text-xs font-black text-clinic-primary block flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">dark_mode</span>
                    <span>خيارات المظهر والوضع الليلي</span>
                </span>

                <div class="space-y-2">
                    <label class="flex items-center justify-between p-2.5 rounded-xl bg-clinic-bg border border-clinic-border cursor-pointer">
                        <div>
                            <span class="text-xs font-bold text-clinic-text block">السماح للمرضى بتبديل الوضع الليلي</span>
                            <span class="text-[9px] text-clinic-muted block">ظهور زر القمر/الشمس في الصفحة الرئيسية</span>
                        </div>
                        <input type="checkbox" checked class="w-4 h-4 text-clinic-primary rounded">
                    </label>

                    <label class="flex items-center justify-between p-2.5 rounded-xl bg-clinic-bg border border-clinic-border cursor-pointer">
                        <div>
                            <span class="text-xs font-bold text-clinic-text block">التوافق مع خط Cairo الرسمي</span>
                            <span class="text-[9px] text-clinic-muted block">خط عربي احترافي ومحاذاة لليمين كاملة</span>
                        </div>
                        <input type="checkbox" checked disabled class="w-4 h-4 text-clinic-primary rounded">
                    </label>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Sticky Save Button -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3.5 z-40 shadow-lg">
            <button type="button" data-nav="admin_dashboard" class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                <span>تطبيق وحفظ الهوية لجميع المرضى</span>
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
            </button>
        </div>

    </div>
    `;
};
