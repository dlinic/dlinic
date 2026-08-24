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

        <!-- 🔹 2. Top App Bar -->
        <header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <h1 class="text-base font-extrabold text-clinic-text">حسابي والملف الطبي</h1>
            <button type="button" data-nav="settings" class="w-8 h-8 rounded-lg bg-clinic-bg-subtle text-clinic-text border border-clinic-border flex items-center justify-center cursor-pointer hover:bg-clinic-primary/10 transition-colors">
                <span class="material-symbols-outlined text-[18px]">settings</span>
            </button>
        </header>

        <!-- 🔹 3. Scrollable Settings Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-24 text-right">
            
            <!-- 1. Top Profile Header Card (Stitch Spec) -->
            <div data-nav="edit_profile" class="bg-clinic-card rounded-2xl p-4 border border-clinic-border shadow-sm flex items-center gap-3.5 cursor-pointer hover:border-clinic-primary/40 transition-all">
                <!-- صورة المريض مع شارة التعديل -->
                <div class="relative flex-shrink-0">
                    <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150&auto=format&fit=crop&q=80" 
                         alt="Patient Avatar" 
                         class="w-16 h-16 rounded-2xl object-cover border-2 border-clinic-primary/20" />
                    <button type="button" data-nav="edit_profile" class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-clinic-primary text-white flex items-center justify-center shadow-xs cursor-pointer">
                        <span class="material-symbols-outlined text-[13px]">edit</span>
                    </button>
                </div>

                <!-- اسم ورقم الملف والبيانات -->
                <div class="flex-1 min-w-0">
                    <h2 class="text-base font-extrabold text-clinic-text truncate">${patientName}</h2>
                    <p class="text-xs text-clinic-muted mt-0.5" dir="ltr"><span class="font-mono">${phone}</span> • ملف: ${fileNumber}</p>
                    
                    <div class="inline-flex items-center gap-2 mt-2 px-2.5 py-0.5 rounded-full bg-clinic-bg-subtle border border-clinic-border text-[10px] font-bold text-clinic-primary">
                        <span>فصيلة الدم: <b>${bloodType}</b></span>
                        <span>•</span>
                        <span>${age}</span>
                    </div>
                </div>
            </div>

            <!-- 🔹 2. قسم التبديل بين الأطباء والعيادات (Doctor Workspaces Switcher) -->
            <div class="bg-gradient-to-br from-clinic-primary/[0.06] via-clinic-card to-clinic-card rounded-2xl p-3.5 border-2 border-clinic-primary/30 shadow-xs space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-black text-clinic-primary uppercase tracking-wider flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px]">hub</span>
                        <span>الطبيب والعيادة النشطة حالياً</span>
                    </span>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-clinic-primary text-white">3 أطباء</span>
                </div>

                <!-- كارت الطبيب النشط حالياً -->
                <div data-nav="workspaces" class="bg-clinic-card rounded-xl p-2.5 border border-clinic-primary flex items-center justify-between cursor-pointer hover:bg-clinic-bg-subtle transition-all">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-xl overflow-hidden border border-clinic-primary shrink-0">
                            <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=100&auto=format&fit=crop&q=80" alt="د. أحمد خليل" class="w-full h-full object-cover" />
                        </div>
                        <div class="text-right min-w-0">
                            <div class="flex items-center gap-1">
                                <span class="text-xs font-black text-clinic-text truncate">د. أحمد خليل</span>
                                <span class="material-symbols-outlined text-[13px] text-clinic-primary fill">verified</span>
                            </div>
                            <span class="text-[10px] text-clinic-muted block truncate">استشاري القلب والأوعية الدموية</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-1 text-[10px] font-bold text-clinic-primary bg-clinic-primary-light px-2 py-1 rounded-lg shrink-0">
                        <span>تبديل</span>
                        <span class="material-symbols-outlined text-[13px]">swap_horiz</span>
                    </div>
                </div>

                <!-- أزرار الإجراء السريع: إدارة العيادات + مسح QR كود دكتور جديد -->
                <div class="grid grid-cols-2 gap-2 pt-0.5">
                    <button type="button" data-nav="workspaces" class="py-2 px-2.5 rounded-xl bg-clinic-card hover:bg-clinic-primary-light border border-clinic-border text-clinic-text hover:text-clinic-primary text-[10px] font-bold flex items-center justify-center gap-1 transition-all cursor-pointer shadow-2xs">
                        <span class="material-symbols-outlined text-[14px]">view_list</span>
                        <span>قائمة الأطباء</span>
                    </button>

                    <button type="button" data-nav="scan_workspace_qr" class="py-2 px-2.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[10px] font-bold flex items-center justify-center gap-1 transition-all cursor-pointer shadow-2xs">
                        <span class="material-symbols-outlined text-[14px]">qr_code_scanner</span>
                        <span>مسح QR كود دكتور</span>
                    </button>
                </div>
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
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">chevron_left</span>
                    </button>

                    <button type="button" data-nav="reports" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors cursor-pointer text-right">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">description</span>
                            </div>
                            <span class="text-xs font-bold text-clinic-text">التقارير والتحاليل المرفوعة</span>
                        </div>
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">chevron_left</span>
                    </button>

                    <button type="button" data-nav="tracker" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors cursor-pointer text-right">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-rose-500/10 text-rose-600 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">favorite</span>
                            </div>
                            <span class="text-xs font-bold text-clinic-text">متابعة ضغط الدم ومعدل النبض</span>
                        </div>
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">chevron_left</span>
                    </button>
                </div>
            </div>

            <!-- 4. المجموعة 2: إعدادات التطبيق ومساحات العمل -->
            <div class="space-y-1.5">
                <span class="text-[11px] font-bold text-clinic-muted px-1">إعدادات الحساب والعيادات</span>
                <div class="bg-clinic-card rounded-2xl border border-clinic-border shadow-xs overflow-hidden divide-y divide-clinic-border/60">
                    
                    <!-- بند التبديل بين العيادات في القائمة -->
                    <button type="button" data-nav="workspaces" class="w-full p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors cursor-pointer text-right bg-clinic-primary/[0.02]">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">hub</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">عياداتي المشتركة (Workspaces)</span>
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
