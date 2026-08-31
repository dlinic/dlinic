/**
 * 👤 PatientProfileScreen Component for Storybook
 * شاشة الملف الشخصي والإعدادات المعتمدة من مواصفات Stitch (Screen 8)
 */
export const createPatientProfileScreen = ({
    patientName = 'محمد عبد الله',
    phone = '01012345678',
    fileNumber = '#8472',
    bloodType = 'O+',
    age = '45 سنة',
    isDarkMode = false,
    notificationsEnabled = true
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

        <!-- 🔹 2. Top Standard Header -->
        <header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40 select-none">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" data-nav="home" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-clinic-text hover:text-clinic-primary hover:bg-clinic-primary-light flex items-center justify-center transition-all active:scale-90 shadow-2xs shrink-0 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </button>
                <div class="flex flex-col items-start min-w-0">
                    <h1 class="text-xs font-black text-clinic-text tracking-tight leading-tight truncate">حسابي والملف الطبي</h1>
                    <span class="text-clinic-muted text-[10px] font-bold truncate block mt-0.5">الملف الموحد • رقم ${fileNumber}</span>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" class="w-8 h-8 rounded-full bg-clinic-primary-light text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shadow-xs cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">dark_mode</span>
                </button>
                <button type="button" class="w-8 h-8 rounded-full bg-clinic-primary-light text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shadow-xs cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">menu</span>
                </button>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Settings Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-20 text-right">
            
            <!-- 1. Top Profile Hero Card -->
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3.5 relative overflow-hidden transition-all text-right">
                <div class="flex items-center gap-3.5">
                    <div class="relative shrink-0">
                        <div class="w-16 h-16 rounded-2xl overflow-hidden border-2 border-clinic-primary/25 shadow-xs bg-clinic-bg">
                            <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200&auto=format&fit=crop&q=80" 
                                 alt="${patientName}" 
                                 class="w-full h-full object-cover" />
                        </div>
                        <button type="button" class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-clinic-primary text-white flex items-center justify-center shadow-xs cursor-pointer active:scale-90 transition-transform">
                            <span class="material-symbols-outlined text-[13px]">edit</span>
                        </button>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-1.5 mb-0.5">
                            <h2 class="text-sm font-black text-clinic-text truncate">${patientName}</h2>
                            <span class="text-[10px] font-black px-2 py-0.5 rounded-lg bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20 font-mono shrink-0">
                                ${fileNumber}
                            </span>
                        </div>
                        <p class="text-[11px] text-clinic-muted font-mono font-medium line-clamp-1" dir="ltr">${phone}</p>

                        <div class="inline-flex items-center gap-1.5 mt-1.5 px-2.5 py-0.5 rounded-full bg-clinic-bg-subtle border border-clinic-border/60 text-[10px] font-bold text-clinic-text">
                            <span class="text-rose-500 font-black">🩸 ${bloodType}</span>
                            <span class="text-clinic-border">•</span>
                            <span>${age}</span>
                            <span class="text-clinic-border">•</span>
                            <span>82 كجم</span>
                        </div>
                    </div>
                </div>

                <div class="pt-2 border-t border-clinic-border/60 flex items-center justify-between">
                    <button type="button" data-nav="workspaces" class="w-full flex items-center justify-between p-2 rounded-xl bg-clinic-bg-subtle/70 hover:bg-clinic-primary-soft/40 border border-clinic-border/40 transition-colors group cursor-pointer text-right">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[14px]">hub</span>
                            </div>
                            <span class="text-[11px] font-bold text-clinic-text truncate">العيادة النشطة: د. أحمد خليل</span>
                        </div>
                        <div class="flex items-center gap-1 shrink-0 text-clinic-primary text-[10px] font-black">
                            <span>تغيير</span>
                            <span class="material-symbols-outlined text-[14px] group-hover:-translate-x-0.5 transition-transform">chevron_left</span>
                        </div>
                    </button>
                </div>
            </div>

            <!-- 2. 3 Separate Patient Summary Cards (Icon Top -> Number Below -> Label) -->
            <div class="grid grid-cols-3 gap-2.5 text-center">
                <button type="button" data-nav="appointments" class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs hover:border-clinic-primary/40 flex flex-col items-center justify-center space-y-1.5 transition-all group cursor-pointer">
                    <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center group-hover:scale-110 transition-transform">
                        <span class="material-symbols-outlined text-[18px]">calendar_month</span>
                    </div>
                    <div class="space-y-0.5">
                        <span class="text-base font-black text-clinic-text font-mono block leading-none">4</span>
                        <span class="text-[11px] font-black text-clinic-text block">الكشوفات</span>
                        <span class="text-[9px] text-clinic-muted font-medium block">زيارات مكتملة</span>
                    </div>
                </button>

                <button type="button" data-nav="prescriptions" class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs hover:border-clinic-primary/40 flex flex-col items-center justify-center space-y-1.5 transition-all group cursor-pointer">
                    <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center group-hover:scale-110 transition-transform">
                        <span class="material-symbols-outlined text-[18px]">prescriptions</span>
                    </div>
                    <div class="space-y-0.5">
                        <span class="text-base font-black text-clinic-text font-mono block leading-none">3</span>
                        <span class="text-[11px] font-black text-clinic-text block">الروشتات</span>
                        <span class="text-[9px] text-clinic-muted font-medium block">أدوية نشطة</span>
                    </div>
                </button>

                <button type="button" data-nav="reports" class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs hover:border-clinic-primary/40 flex flex-col items-center justify-center space-y-1.5 transition-all group cursor-pointer">
                    <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center group-hover:scale-110 transition-transform">
                        <span class="material-symbols-outlined text-[18px]">description</span>
                    </div>
                    <div class="space-y-0.5">
                        <span class="text-base font-black text-clinic-text font-mono block leading-none">5</span>
                        <span class="text-[11px] font-black text-clinic-text block">التقارير</span>
                        <span class="text-[9px] text-clinic-muted font-medium block">ملفات وأشعة</span>
                    </div>
                </button>
            </div>

            <!-- 3. المجموعة 1: البيانات الطبية والسجلات -->
            <div class="space-y-1.5">
                <span class="text-[11px] font-bold text-clinic-muted px-1">البيانات والسجلات الطبية</span>
                <div class="bg-clinic-card rounded-2xl border border-clinic-border shadow-xs overflow-hidden divide-y divide-clinic-border/60">
                    <button type="button" data-nav="history" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors cursor-pointer text-right">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-clinic-primary flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">medical_information</span>
                            </div>
                            <span class="text-xs font-bold text-clinic-text">سجلي الطبي والتاريخ العلاجي</span>
                        </div>
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">chevron_left</span>
                    </button>

                    <button type="button" data-nav="prescriptions" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors cursor-pointer text-right">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-clinic-success flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">prescriptions</span>
                            </div>
                            <span class="text-xs font-bold text-clinic-text">الروشتات وصرف الأدوية</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span class="text-[9px] font-black px-2 py-0.5 rounded-lg bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 font-mono">3 نشطة</span>
                            <span class="material-symbols-outlined text-[18px] text-clinic-muted">chevron_left</span>
                        </div>
                    </button>

                    <button type="button" data-nav="reports" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors cursor-pointer text-right">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">description</span>
                            </div>
                            <span class="text-xs font-bold text-clinic-text">التقارير والتحاليل المرفوعة</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span class="text-[9px] font-black px-2 py-0.5 rounded-lg bg-purple-500/10 text-purple-600 border border-purple-500/20 font-mono">5 ملفات</span>
                            <span class="material-symbols-outlined text-[18px] text-clinic-muted">chevron_left</span>
                        </div>
                    </button>

                    <button type="button" data-nav="instructions" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors cursor-pointer text-right">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-teal-500/10 text-teal-600 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">tips_and_updates</span>
                            </div>
                            <span class="text-xs font-bold text-clinic-text">التعليمات والإرشادات الطبية</span>
                        </div>
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">chevron_left</span>
                    </button>
                </div>
            </div>

            <!-- 4. المجموعة 2: إعدادات التطبيق ومساحات العمل -->
            <!-- 4. المجموعة 2: إعدادات التطبيق -->
            <div class="space-y-1.5">
                <span class="text-[11px] font-bold text-clinic-muted px-1">إعدادات الحساب والتطبيق</span>
                <div class="bg-clinic-card rounded-2xl border border-clinic-border shadow-xs overflow-hidden divide-y divide-clinic-border/60">
                    
                    <!-- بند قائمة الأطباء والتبديل في القائمة -->
                    <button type="button" data-nav="workspaces" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors cursor-pointer text-right bg-clinic-primary/[0.02]">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">group</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">قائمة الأطباء</span>
                                <span class="text-[10px] text-clinic-primary font-bold">التبديل بين الأطباء وإضافة عيادة</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-md bg-clinic-primary-soft text-clinic-primary">3 أطباء</span>
                            <span class="material-symbols-outlined text-[18px] text-clinic-muted">chevron_left</span>
                        </div>
                    </button>

                    <button type="button" data-nav="family" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors cursor-pointer text-right">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">family_restroom</span>
                            </div>
                            <span class="text-xs font-bold text-clinic-text">أفراد العائلة والتابعين</span>
                        </div>
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">chevron_left</span>
                    </button>

                    <button type="button" data-nav="payment_methods" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors cursor-pointer text-right">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">credit_card</span>
                            </div>
                            <span class="text-xs font-bold text-clinic-text">طرق الدفع والمحافظ الإلكترونية</span>
                        </div>
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">chevron_left</span>
                    </button>

                    <button type="button" data-nav="insurance" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors cursor-pointer text-right">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-teal-500/10 text-teal-600 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">health_and_safety</span>
                            </div>
                            <span class="text-xs font-bold text-clinic-text">شركات التأمين الطبي المعتمدة</span>
                        </div>
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">chevron_left</span>
                    </button>

                    <button type="button" data-nav="referral" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors cursor-pointer text-right">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-orange-500/10 text-orange-600 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">card_giftcard</span>
                            </div>
                            <span class="text-xs font-bold text-clinic-text">برنامج الإحالة والمكافآت</span>
                        </div>
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">chevron_left</span>
                    </button>
                </div>
            </div>

            <!-- 4. المجموعة 3: الدعم والعيادة والشروط -->
            <div class="space-y-1.5">
                <span class="text-[11px] font-bold text-clinic-muted px-1">عن العيادة والدعم</span>
                <div class="bg-clinic-card rounded-2xl border border-clinic-border shadow-xs overflow-hidden divide-y divide-clinic-border/60">
                    <button type="button" data-nav="doctor_profile" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors cursor-pointer text-right">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-clinic-primary flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">info</span>
                            </div>
                            <span class="text-xs font-bold text-clinic-text">عن عيادة د. أحمد ومواعيد العمل</span>
                        </div>
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">chevron_left</span>
                    </button>

                    <button type="button" data-nav="help" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors cursor-pointer text-right">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-slate-500/10 text-clinic-muted flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">help</span>
                            </div>
                            <span class="text-xs font-bold text-clinic-text">مركز المساعدة والأسئلة الشائعة</span>
                        </div>
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">chevron_left</span>
                    </button>
                </div>
            </div>

            <!-- 5. زر تسجيل الخروج (Outlined Red Button) -->
            <div class="pt-2">
                <button type="button" data-nav="auth_welcome" class="w-full py-3 px-4 rounded-2xl border border-red-500/30 bg-red-500/5 hover:bg-red-500/10 text-red-600 dark:text-red-400 font-bold text-xs flex items-center justify-center gap-2 transition-all cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">logout</span>
                    <span>تسجيل الخروج من الحساب</span>
                </button>
            </div>

        </div>

        <!-- 🔹 4. Bottom Navigation Bar (Active on Profile) -->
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
