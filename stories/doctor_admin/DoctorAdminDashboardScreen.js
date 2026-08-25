/**
 * 🩺 DoctorAdminDashboardScreen Component for Storybook
 * لوحة التحكم الرئيسية والشاملة للطبيب مالك العيادة (Doctor Admin Control Hub)
 */
export const createDoctorAdminDashboardScreen = ({
    doctorName = 'د. أحمد خليل',
    clinicName = 'عيادة النخبة لأمراض القلب والقسطرة',
    isOpenToday = true,
    todayPatients = 18,
    completedPatients = 11,
    waitingPatients = 7,
    todayRevenue = '7,450 ج.م',
    activeStaffCount = 5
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

        <!-- 🔹 2. Top Header with Doctor Identity & Quick Live Toggle -->
        <header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="relative w-10 h-10 rounded-2xl overflow-hidden border-2 border-clinic-primary shadow-xs shrink-0">
                    <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=120&auto=format&fit=crop&q=80" alt="${doctorName}" class="w-full h-full object-cover" />
                    <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-clinic-success ring-2 ring-clinic-card"></span>
                </div>
                <div class="text-right min-w-0">
                    <div class="flex items-center gap-1">
                        <span class="text-xs font-black text-clinic-text truncate">${doctorName}</span>
                        <span class="px-1.5 py-0.2 rounded-md bg-amber-500/15 text-amber-600 text-[8px] font-black border border-amber-500/30">المدير العام</span>
                    </div>
                    <span class="text-[9px] text-clinic-muted block truncate">${clinicName}</span>
                </div>
            </div>

            <!-- أزرار الإجراءات السريعة بالهيدر -->
            <div class="flex items-center gap-1.5 shrink-0">
                <!-- زر تبديل وضع الليل/النهار -->
                <button id="theme-toggle-btn" title="تبديل الوضع الليلي" class="w-8 h-8 rounded-full bg-clinic-primary-light text-clinic-primary flex items-center justify-center border border-clinic-primary/20 cursor-pointer active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[17px]" id="theme-icon">dark_mode</span>
                </button>

                <!-- زر الإشعارات الإدارية -->
                <button type="button" data-nav="admin_notifications" class="relative w-8 h-8 rounded-full bg-clinic-primary-light text-clinic-primary flex items-center justify-center border border-clinic-primary/20 cursor-pointer active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[18px]">notifications</span>
                    <span class="absolute 1 top-0.5 right-0.5 w-2 h-2 rounded-full bg-rose-500"></span>
                </button>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Admin Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-24 text-right">
            
            <!-- كارت حالة العيادة اللحظي السريع (Live Clinic Status Banner) -->
            <div class="bg-gradient-to-l from-clinic-primary via-clinic-primary-hover to-blue-900 text-white rounded-3xl p-4.5 shadow-md relative overflow-hidden space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-emerald-400 animate-ping"></span>
                        <span class="text-xs font-black text-white">العيادة مفتوحة وتستقبل الكشوفات الآن</span>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white/20 text-white border border-white/25">فرع المعادي</span>
                </div>

                <!-- إحصائيات سريعة للوردية اليومية (Today's Live KPIs) -->
                <div class="grid grid-cols-3 gap-2 pt-1">
                    <div class="bg-white/10 rounded-2xl p-2.5 text-center border border-white/15">
                        <span class="text-[9px] text-white/80 block font-bold">إجمالي اليوم</span>
                        <span class="text-base font-black text-white">${todayPatients} مريض</span>
                    </div>
                    <div class="bg-white/10 rounded-2xl p-2.5 text-center border border-white/15">
                        <span class="text-[9px] text-white/80 block font-bold">تم الكشف</span>
                        <span class="text-base font-black text-emerald-300">${completedPatients}</span>
                    </div>
                    <div class="bg-white/10 rounded-2xl p-2.5 text-center border border-white/15">
                        <span class="text-[9px] text-white/80 block font-bold">في الانتظار</span>
                        <span class="text-base font-black text-amber-300">${waitingPatients}</span>
                    </div>
                </div>

                <!-- شريط الدخل السريع اليومي مع زر الخزينة -->
                <div class="pt-2 border-t border-white/15 flex items-center justify-between text-xs">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-emerald-300">payments</span>
                        <span class="text-[11px] text-white/90">دخل اليوم: <b class="text-white font-black">${todayRevenue}</b></span>
                    </div>
                    <button type="button" data-nav="admin_finance" class="text-[10px] font-black text-white bg-white/20 hover:bg-white/30 px-2.5 py-1 rounded-xl transition-all cursor-pointer flex items-center gap-1">
                        <span>تقرير الخزينة</span>
                        <span class="material-symbols-outlined text-[13px]">arrow_back</span>
                    </button>
                </div>
            </div>

            <!-- 🔹 4. شبكة أدوات تحكم الطبيب والعيادة (Doctor Control Center Matrix) -->
            <div class="space-y-2">
                <div class="flex items-center justify-between px-1">
                    <span class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">admin_panel_settings</span>
                        <span>مركز إدارة وتحكم العيادة</span>
                    </span>
                    <span class="text-[10px] text-clinic-muted font-bold">12 وحدة تحكم</span>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    
                    <!-- 1. إدارة الطاقم والموظفين -->
                    <button type="button" data-nav="admin_staff_list" class="bg-clinic-card hover:bg-clinic-primary/[0.03] border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3.5 flex flex-col justify-between gap-3 text-right shadow-2xs group cursor-pointer transition-all active:scale-98">
                        <div class="flex items-center justify-between">
                            <div class="w-10 h-10 rounded-2xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center border border-indigo-500/20 group-hover:scale-105 transition-transform">
                                <span class="material-symbols-outlined text-[22px]">badge</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-indigo-500/10 text-indigo-600 text-[9px] font-bold">${activeStaffCount} موظفين</span>
                        </div>
                        <div>
                            <span class="text-xs font-black text-clinic-text block group-hover:text-clinic-primary transition-colors">إدارة الطاقم والموظفين</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">سكرتارية • تمريض • صلاحيات</span>
                        </div>
                    </button>

                    <!-- 2. ألوان وهوية التطبيق -->
                    <button type="button" data-nav="admin_branding" class="bg-clinic-card hover:bg-clinic-primary/[0.03] border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3.5 flex flex-col justify-between gap-3 text-right shadow-2xs group cursor-pointer transition-all active:scale-98">
                        <div class="flex items-center justify-between">
                            <div class="w-10 h-10 rounded-2xl bg-rose-500/10 text-rose-600 flex items-center justify-center border border-rose-500/20 group-hover:scale-105 transition-transform">
                                <span class="material-symbols-outlined text-[22px]">palette</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-rose-500/10 text-rose-600 text-[9px] font-bold">هوية العيادة</span>
                        </div>
                        <div>
                            <span class="text-xs font-black text-clinic-text block group-hover:text-clinic-primary transition-colors">ألوان وهوية التطبيق</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">اللوجو • الثيم • الألوان الحية</span>
                        </div>
                    </button>

                    <!-- 3. تفعيل وإيقاف ميزات التطبيق -->
                    <button type="button" data-nav="admin_features" class="bg-clinic-card hover:bg-clinic-primary/[0.03] border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3.5 flex flex-col justify-between gap-3 text-right shadow-2xs group cursor-pointer transition-all active:scale-98">
                        <div class="flex items-center justify-between">
                            <div class="w-10 h-10 rounded-2xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center border border-emerald-500/20 group-hover:scale-105 transition-transform">
                                <span class="material-symbols-outlined text-[22px]">toggle_on</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 text-[9px] font-bold">9 ميزات</span>
                        </div>
                        <div>
                            <span class="text-xs font-black text-clinic-text block group-hover:text-clinic-primary transition-colors">التحكم في الميزات</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">أونلاين • منزلي • قائمة انتظار</span>
                        </div>
                    </button>

                    <!-- 4. الفروع ومواعيد العمل والاستثناءات -->
                    <button type="button" data-nav="admin_branches" class="bg-clinic-card hover:bg-clinic-primary/[0.03] border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3.5 flex flex-col justify-between gap-3 text-right shadow-2xs group cursor-pointer transition-all active:scale-98">
                        <div class="flex items-center justify-between">
                            <div class="w-10 h-10 rounded-2xl bg-blue-500/10 text-clinic-primary flex items-center justify-center border border-blue-500/20 group-hover:scale-105 transition-transform">
                                <span class="material-symbols-outlined text-[22px]">domain</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-blue-500/10 text-clinic-primary text-[9px] font-bold">فرعين</span>
                        </div>
                        <div>
                            <span class="text-xs font-black text-clinic-text block group-hover:text-clinic-primary transition-colors">الفروع ومواعيد العمل</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">الجدول الأسبوعي • الإجازات</span>
                        </div>
                    </button>

                    <!-- 5. الخدمات والأسعار والباقات -->
                    <button type="button" data-nav="admin_services" class="bg-clinic-card hover:bg-clinic-primary/[0.03] border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3.5 flex flex-col justify-between gap-3 text-right shadow-2xs group cursor-pointer transition-all active:scale-98">
                        <div class="flex items-center justify-between">
                            <div class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-600 flex items-center justify-center border border-amber-500/20 group-hover:scale-105 transition-transform">
                                <span class="material-symbols-outlined text-[22px]">price_change</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-600 text-[9px] font-bold">7 خدمات</span>
                        </div>
                        <div>
                            <span class="text-xs font-black text-clinic-text block group-hover:text-clinic-primary transition-colors">الخدمات والأسعار</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">كشوفات • رسم قلب • باقات</span>
                        </div>
                    </button>

                    <!-- 6. بنك الأدوية والروشتة الإلكترونية -->
                    <button type="button" data-nav="admin_rx_medicines" class="bg-clinic-card hover:bg-clinic-primary/[0.03] border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3.5 flex flex-col justify-between gap-3 text-right shadow-2xs group cursor-pointer transition-all active:scale-98">
                        <div class="flex items-center justify-between">
                            <div class="w-10 h-10 rounded-2xl bg-teal-500/10 text-teal-600 flex items-center justify-center border border-teal-500/20 group-hover:scale-105 transition-transform">
                                <span class="material-symbols-outlined text-[22px]">medication</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-teal-500/10 text-teal-600 text-[9px] font-bold">بنك الأدوية</span>
                        </div>
                        <div>
                            <span class="text-xs font-black text-clinic-text block group-hover:text-clinic-primary transition-colors">الروشتة وبنك الأدوية</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">الجرعات الافتراضية • الترويسة</span>
                        </div>
                    </button>

                    <!-- 7. إدارة المحتوى والمقالات والاستوري -->
                    <button type="button" data-nav="admin_content" class="bg-clinic-card hover:bg-clinic-primary/[0.03] border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3.5 flex flex-col justify-between gap-3 text-right shadow-2xs group cursor-pointer transition-all active:scale-98">
                        <div class="flex items-center justify-between">
                            <div class="w-10 h-10 rounded-2xl bg-purple-500/10 text-purple-600 flex items-center justify-center border border-purple-500/20 group-hover:scale-105 transition-transform">
                                <span class="material-symbols-outlined text-[22px]">video_library</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-purple-500/10 text-purple-600 text-[9px] font-bold">المحتوى</span>
                        </div>
                        <div>
                            <span class="text-xs font-black text-clinic-text block group-hover:text-clinic-primary transition-colors">محتوى التطبيق والميديا</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">فيديوهات • مقالات • نصيحة اليوم</span>
                        </div>
                    </button>

                    <!-- 8. تقارير الأرباح والتحصيلات -->
                    <button type="button" data-nav="admin_finance" class="bg-clinic-card hover:bg-clinic-primary/[0.03] border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3.5 flex flex-col justify-between gap-3 text-right shadow-2xs group cursor-pointer transition-all active:scale-98">
                        <div class="flex items-center justify-between">
                            <div class="w-10 h-10 rounded-2xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center border border-emerald-500/20 group-hover:scale-105 transition-transform">
                                <span class="material-symbols-outlined text-[22px]">account_balance_wallet</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 text-[9px] font-bold">الخزينة</span>
                        </div>
                        <div>
                            <span class="text-xs font-black text-clinic-text block group-hover:text-clinic-primary transition-colors">الماليات والتقارير</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">الإيرادات • طرق الدفع • المصاريف</span>
                        </div>
                    </button>

                    <!-- 9. تقييمات وملاحظات المرضى -->
                    <button type="button" data-nav="admin_reviews" class="bg-clinic-card hover:bg-clinic-primary/[0.03] border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3.5 flex flex-col justify-between gap-3 text-right shadow-2xs group cursor-pointer transition-all active:scale-98">
                        <div class="flex items-center justify-between">
                            <div class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-600 flex items-center justify-center border border-amber-500/20 group-hover:scale-105 transition-transform">
                                <span class="material-symbols-outlined text-[22px]">star</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-600 text-[9px] font-bold">4.9 ★</span>
                        </div>
                        <div>
                            <span class="text-xs font-black text-clinic-text block group-hover:text-clinic-primary transition-colors">تقييمات وآراء المرضى</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">مراجعة الآراء • اعتماد النشر</span>
                        </div>
                    </button>

                    <!-- 10. إرسال إشعارات وتنبيهات للمرضى -->
                    <button type="button" data-nav="admin_notifications" class="bg-clinic-card hover:bg-clinic-primary/[0.03] border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3.5 flex flex-col justify-between gap-3 text-right shadow-2xs group cursor-pointer transition-all active:scale-98">
                        <div class="flex items-center justify-between">
                            <div class="w-10 h-10 rounded-2xl bg-sky-500/10 text-sky-600 flex items-center justify-center border border-sky-500/20 group-hover:scale-105 transition-transform">
                                <span class="material-symbols-outlined text-[22px]">campaign</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-sky-500/10 text-sky-600 text-[9px] font-bold">إشعار فوري</span>
                        </div>
                        <div>
                            <span class="text-xs font-black text-clinic-text block group-hover:text-clinic-primary transition-colors">إشعارات المرضى</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">إرسال تنبيهات وتحديثات جماعية</span>
                        </div>
                    </button>

                    <!-- 11. إدارة متجر ومخزون العيادة -->
                    <button type="button" data-nav="admin_store_products" class="bg-clinic-card hover:bg-clinic-primary/[0.03] border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3.5 flex flex-col justify-between gap-3 text-right shadow-2xs group cursor-pointer transition-all active:scale-98">
                        <div class="flex items-center justify-between">
                            <div class="w-10 h-10 rounded-2xl bg-blue-500/10 text-blue-600 flex items-center justify-center border border-blue-500/20 group-hover:scale-105 transition-transform">
                                <span class="material-symbols-outlined text-[22px]">storefront</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-blue-500/10 text-blue-600 text-[9px] font-bold">18 منتج</span>
                        </div>
                        <div>
                            <span class="text-xs font-black text-clinic-text block group-hover:text-clinic-primary transition-colors">منتجات ومتجر العيادة</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">الأسعار • المخزون • التوصيات الطبية</span>
                        </div>
                    </button>

                    <!-- 12. طلبات المتجر والتوصيل السريع -->
                    <button type="button" data-nav="admin_store_orders" class="bg-clinic-card hover:bg-clinic-primary/[0.03] border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3.5 flex flex-col justify-between gap-3 text-right shadow-2xs group cursor-pointer transition-all active:scale-98">
                        <div class="flex items-center justify-between">
                            <div class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-600 flex items-center justify-center border border-amber-500/20 group-hover:scale-105 transition-transform">
                                <span class="material-symbols-outlined text-[22px]">local_shipping</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-600 text-[9px] font-bold">6 طلبات</span>
                        </div>
                        <div>
                            <span class="text-xs font-black text-clinic-text block group-hover:text-clinic-primary transition-colors">طلبات المتجر والتوصيل</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">إسناد المندوبين • شحن الصيدلية</span>
                        </div>
                    </button>

                </div>
            </div>

            <!-- زر العودة لواجهة المريض / أو تسجيل الخروج -->
            <div class="pt-2">
                <button type="button" data-nav="home" class="w-full py-3 px-4 rounded-2xl bg-clinic-card hover:bg-clinic-primary-light border border-clinic-border text-clinic-primary font-bold text-xs flex items-center justify-center gap-2 transition-all cursor-pointer shadow-2xs">
                    <span class="material-symbols-outlined text-[18px]">visibility</span>
                    <span>معاينة التطبيق كما يراه المريض (Patient App View)</span>
                </button>
            </div>

        </div>

        <!-- 🔹 5. Bottom Navigation Bar for Doctor Admin -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="admin_dashboard" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px] fill">dashboard</span>
                <span class="text-[9px]">الرئيسية</span>
            </button>
            <button type="button" data-nav="admin_staff_list" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">badge</span>
                <span class="text-[9px]">الموظفين</span>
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
