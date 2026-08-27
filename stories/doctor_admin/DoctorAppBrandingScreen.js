/**
 * 🎨 DoctorAppBrandingScreen Component for Storybook
 * شاشة التحكم في هوية وألوان وثيمات وخطوط التطبيق (App Branding, Typography & Theme Engine)
 */
export const createDoctorAppBrandingScreen = ({
    appName = 'عيادة د. أحمد خليل',
    doctorTitle = 'استشاري أمراض القلب والقسطرة التداخلية',
    primaryColor = '#0D6EFD',
    accentColor = '#10B981',
    currentFont = 'Cairo',
    currentFontScale = 1.0,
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
                    <h1 class="text-sm font-extrabold text-clinic-text">ألوان وخطوط التطبيق</h1>
                    <p class="text-[10px] text-clinic-muted">تخصيص الهوية والخطوط والألوان الحية</p>
                </div>
            </div>

            <button type="button" id="save-branding-btn" data-save-branding class="px-3 py-1.5 rounded-xl bg-clinic-primary text-white text-xs font-bold shadow-xs hover:bg-clinic-primary-hover active:scale-95 transition-all cursor-pointer">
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
                <div id="live-mini-preview-card" class="rounded-2xl p-3.5 bg-gradient-to-l from-clinic-primary to-blue-900 text-white shadow-md space-y-2 transition-all">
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
                <span class="text-xs font-black text-clinic-primary flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">edit_note</span>
                    <span>النصوص واللوجو</span>
                </span>

                <div class="space-y-2.5">
                    <div>
                        <label class="text-[11px] font-bold text-clinic-text block mb-1">اسم العيادة / التطبيق</label>
                        <input type="text" id="branding-app-name" value="${appName}" class="w-full bg-clinic-bg border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary">
                    </div>

                    <div>
                        <label class="text-[11px] font-bold text-clinic-text block mb-1">المسمى والتخصص الفرعي</label>
                        <input type="text" id="branding-doctor-title" value="${doctorTitle}" class="w-full bg-clinic-bg border border-clinic-border rounded-xl px-3 py-2 text-xs text-clinic-text focus:outline-none focus:border-clinic-primary">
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

            <!-- 3. منتقي الخطوط العربية (Typography Engine) -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-primary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">font_download</span>
                        <span>نوع الخط العربي (Font Family)</span>
                    </span>
                    <span id="current-font-label" class="text-[10px] font-bold text-clinic-muted">Cairo (الافتراضي)</span>
                </div>

                <div class="grid grid-cols-2 gap-2" id="font-family-options">
                    <button type="button" data-theme-font="Cairo" class="p-2.5 rounded-xl border border-clinic-primary bg-clinic-primary-soft/40 text-clinic-primary text-right cursor-pointer transition-all">
                        <span class="text-xs font-bold block" style="font-family: 'Cairo', sans-serif;">خط Cairo</span>
                        <span class="text-[9px] opacity-75 block">الخط الطبي الرسمي</span>
                    </button>

                    <button type="button" data-theme-font="Tajawal" class="p-2.5 rounded-xl border border-clinic-border bg-clinic-bg text-clinic-text text-right cursor-pointer hover:border-clinic-primary/50 transition-all">
                        <span class="text-xs font-bold block" style="font-family: 'Tajawal', sans-serif;">خط Tajawal</span>
                        <span class="text-[9px] text-clinic-muted block">عصري ومقروء</span>
                    </button>

                    <button type="button" data-theme-font="Almarai" class="p-2.5 rounded-xl border border-clinic-border bg-clinic-bg text-clinic-text text-right cursor-pointer hover:border-clinic-primary/50 transition-all">
                        <span class="text-xs font-bold block" style="font-family: 'Almarai', sans-serif;">خط Almarai</span>
                        <span class="text-[9px] text-clinic-muted block">أنيق ومتوازن</span>
                    </button>

                    <button type="button" data-theme-font="Alexandria" class="p-2.5 rounded-xl border border-clinic-border bg-clinic-bg text-clinic-text text-right cursor-pointer hover:border-clinic-primary/50 transition-all">
                        <span class="text-xs font-bold block" style="font-family: 'Alexandria', sans-serif;">خط Alexandria</span>
                        <span class="text-[9px] text-clinic-muted block">هندسي حديث</span>
                    </button>

                    <button type="button" data-theme-font="Readex Pro" class="p-2.5 rounded-xl border border-clinic-border bg-clinic-bg text-clinic-text text-right cursor-pointer hover:border-clinic-primary/50 transition-all">
                        <span class="text-xs font-bold block" style="font-family: 'Readex Pro', sans-serif;">خط Readex Pro</span>
                        <span class="text-[9px] text-clinic-muted block">شاشات طبية دقيقة</span>
                    </button>

                    <button type="button" data-theme-font="IBM Plex Sans Arabic" class="p-2.5 rounded-xl border border-clinic-border bg-clinic-bg text-clinic-text text-right cursor-pointer hover:border-clinic-primary/50 transition-all">
                        <span class="text-xs font-bold block" style="font-family: 'IBM Plex Sans Arabic', sans-serif;">IBM Plex Arabic</span>
                        <span class="text-[9px] text-clinic-muted block">تقني واستشاري</span>
                    </button>
                </div>
            </div>

            <!-- 4. مقياس حجم الخط والتكبير (Font Scale & Accessibility) -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-primary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">format_size</span>
                        <span>مقياس حجم الخط والتكبير</span>
                    </span>
                    <span id="current-scale-label" class="text-[10px] font-mono text-clinic-muted">100%</span>
                </div>

                <div class="grid grid-cols-4 gap-1.5" id="font-scale-options">
                    <button type="button" data-theme-font-scale="0.9" class="py-2 px-1 rounded-xl border border-clinic-border bg-clinic-bg text-center cursor-pointer hover:border-clinic-primary transition-all">
                        <span class="text-[10px] font-bold block text-clinic-text">90%</span>
                        <span class="text-[8px] text-clinic-muted block">مدمج</span>
                    </button>

                    <button type="button" data-theme-font-scale="1.0" class="py-2 px-1 rounded-xl border-2 border-clinic-primary bg-clinic-primary-soft/40 text-center cursor-pointer transition-all">
                        <span class="text-[10px] font-bold block text-clinic-primary">100%</span>
                        <span class="text-[8px] text-clinic-primary block">افتراضي</span>
                    </button>

                    <button type="button" data-theme-font-scale="1.1" class="py-2 px-1 rounded-xl border border-clinic-border bg-clinic-bg text-center cursor-pointer hover:border-clinic-primary transition-all">
                        <span class="text-[10px] font-bold block text-clinic-text">110%</span>
                        <span class="text-[8px] text-clinic-muted block">مريح</span>
                    </button>

                    <button type="button" data-theme-font-scale="1.2" class="py-2 px-1 rounded-xl border border-clinic-border bg-clinic-bg text-center cursor-pointer hover:border-clinic-primary transition-all">
                        <span class="text-[10px] font-bold block text-clinic-text">120%</span>
                        <span class="text-[8px] text-clinic-muted block">كبير</span>
                    </button>
                </div>
            </div>

            <!-- 5. منتقي الألوان الأساسية (Primary Theme Color) -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-primary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">palette</span>
                        <span>اللون الرئيسي للتطبيق (Primary Color)</span>
                    </span>
                    <span id="current-hex-label" class="text-[10px] font-mono text-clinic-muted">${primaryColor}</span>
                </div>

                <!-- خيارات باليت الألوان المعتمدة -->
                <div class="grid grid-cols-6 gap-2" id="primary-color-palette">
                    <button type="button" data-theme-primary="#0D6EFD" class="h-10 rounded-xl bg-[#0D6EFD] ring-2 ring-offset-2 ring-[#0D6EFD] flex items-center justify-center text-white cursor-pointer shadow-xs">
                        <span class="material-symbols-outlined text-[16px]">check</span>
                    </button>
                    <button type="button" data-theme-primary="#1E6BFF" class="h-10 rounded-xl bg-[#1E6BFF] hover:scale-105 transition-transform cursor-pointer shadow-xs"></button>
                    <button type="button" data-theme-primary="#10B981" class="h-10 rounded-xl bg-[#10B981] hover:scale-105 transition-transform cursor-pointer shadow-xs"></button>
                    <button type="button" data-theme-primary="#4F46E5" class="h-10 rounded-xl bg-[#4F46E5] hover:scale-105 transition-transform cursor-pointer shadow-xs"></button>
                    <button type="button" data-theme-primary="#7C3AED" class="h-10 rounded-xl bg-[#7C3AED] hover:scale-105 transition-transform cursor-pointer shadow-xs"></button>
                    <button type="button" data-theme-primary="#E11D48" class="h-10 rounded-xl bg-[#E11D48] hover:scale-105 transition-transform cursor-pointer shadow-xs"></button>
                </div>

                <div class="pt-2 flex items-center gap-2">
                    <span class="text-[11px] text-clinic-muted font-bold shrink-0">أو كود Hex مخصص:</span>
                    <input type="text" id="custom-primary-hex" value="${primaryColor}" class="flex-1 bg-clinic-bg border border-clinic-border rounded-xl px-3 py-1.5 text-xs text-clinic-text font-mono text-left focus:outline-none focus:border-clinic-primary" dir="ltr">
                </div>
            </div>

            <!-- 6. اللون الثانوي والتأكيدي (Accent Color) -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-black text-clinic-primary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px]">colorize</span>
                        <span>اللون الثانوي والتمييزي (Accent Color)</span>
                    </span>
                    <span id="current-accent-hex-label" class="text-[10px] font-mono text-clinic-muted">${accentColor}</span>
                </div>

                <div class="grid grid-cols-6 gap-2" id="accent-color-palette">
                    <button type="button" data-theme-accent="#10B981" class="h-9 rounded-xl bg-[#10B981] ring-2 ring-offset-2 ring-[#10B981] flex items-center justify-center text-white cursor-pointer shadow-xs">
                        <span class="material-symbols-outlined text-[14px]">check</span>
                    </button>
                    <button type="button" data-theme-accent="#0D9488" class="h-9 rounded-xl bg-[#0D9488] hover:scale-105 transition-transform cursor-pointer shadow-xs"></button>
                    <button type="button" data-theme-accent="#06B6D4" class="h-9 rounded-xl bg-[#06B6D4] hover:scale-105 transition-transform cursor-pointer shadow-xs"></button>
                    <button type="button" data-theme-accent="#F59E0B" class="h-9 rounded-xl bg-[#F59E0B] hover:scale-105 transition-transform cursor-pointer shadow-xs"></button>
                    <button type="button" data-theme-accent="#EC4899" class="h-9 rounded-xl bg-[#EC4899] hover:scale-105 transition-transform cursor-pointer shadow-xs"></button>
                    <button type="button" data-theme-accent="#8B5CF6" class="h-9 rounded-xl bg-[#8B5CF6] hover:scale-105 transition-transform cursor-pointer shadow-xs"></button>
                </div>
            </div>

            <!-- 7. خيارات المظهر والوضع الليلي -->
            <div class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <span class="text-xs font-black text-clinic-primary flex items-center gap-1">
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
                            <span class="text-xs font-bold text-clinic-text block">دعم RTL والمحاذاة العربية الكاملة</span>
                            <span class="text-[9px] text-clinic-muted block">تنسيق مثالي من اليمين لليسار لكافة الواجهات</span>
                        </div>
                        <input type="checkbox" checked disabled class="w-4 h-4 text-clinic-primary rounded">
                    </label>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Sticky Save Button -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3.5 z-40 shadow-lg">
            <button type="button" id="save-branding-sticky-btn" data-save-branding class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                <span>تطبيق وحفظ الهوية والخطوط لجميع الواجهات</span>
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
            </button>
        </div>

    </div>
    `;
};

