/**
 * ⚙️ DoctorAppFeaturesToggleScreen Component for Storybook
 * شاشة التحكم في تفعيل وإيقاف ميزات ووحدات التطبيق (App Features & Module Toggles)
 */
export const createDoctorAppFeaturesToggleScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">التحكم في ميزات التطبيق</h1>
                    <p class="text-[10px] text-clinic-muted">تفعيل أو تعطيل الخدمات فوراً للمرضى</p>
                </div>
            </div>

            <span class="px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-600 text-[10px] font-bold">8 مفعلة</span>
        </header>

        <!-- 🔹 3. Scrollable Features Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-28 text-right">
            
            <div class="bg-clinic-primary-light/50 border border-clinic-primary/20 rounded-2xl p-3 flex items-start gap-2.5">
                <span class="material-symbols-outlined text-[18px] text-clinic-primary shrink-0 mt-0.5">info</span>
                <p class="text-[10px] text-clinic-text leading-relaxed">
                    إيقاف أي ميزة سيخفيها تلقائياً من الصفحة الرئيسية وقوائم الحجز في تطبيق المريض دون الحاجة لإعادة رفع التطبيق.
                </p>
            </div>

            <!-- 1. كشف العيادة والاستشارات -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-3">
                <span class="text-xs font-black text-clinic-primary block flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">stethoscope</span>
                    <span>خدمات الكشف والاستشارات</span>
                </span>

                <div class="space-y-2.5 divide-y divide-clinic-border/40">
                    
                    <!-- كشف العيادة الحضوري -->
                    <div class="flex items-center justify-between pt-1">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-clinic-primary flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]">calendar_month</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">حجز كشف عيادة حضوري</span>
                                <span class="text-[9px] text-clinic-muted block">اختيار الفرع والموعد</span>
                            </div>
                        </div>
                        <div class="w-[44px] h-[24px] bg-emerald-500 rounded-full p-[3px] flex items-center justify-end shrink-0 cursor-pointer shadow-xs">
                            <div class="w-[18px] h-[18px] rounded-full bg-white shadow-md"></div>
                        </div>
                    </div>

                    <!-- استشارة فيديو أونلاين -->
                    <div class="flex items-center justify-between pt-2.5">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]">videocam</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">استشارات الفيديو عن بُعد (Telehealth)</span>
                                <span class="text-[9px] text-clinic-muted block">مكالمات مشفرة وغرفة انتظار</span>
                            </div>
                        </div>
                        <div class="w-[44px] h-[24px] bg-emerald-500 rounded-full p-[3px] flex items-center justify-end shrink-0 cursor-pointer shadow-xs">
                            <div class="w-[18px] h-[18px] rounded-full bg-white shadow-md"></div>
                        </div>
                    </div>

                    <!-- كشف منزلي -->
                    <div class="flex items-center justify-between pt-2.5">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]">home_health</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">طلب الزيارات والكشف المنزلي</span>
                                <span class="text-[9px] text-clinic-muted block">زيارة الطبيب لمنزل المريض</span>
                            </div>
                        </div>
                        <div class="w-[44px] h-[24px] bg-emerald-500 rounded-full p-[3px] flex items-center justify-end shrink-0 cursor-pointer shadow-xs">
                            <div class="w-[18px] h-[18px] rounded-full bg-white shadow-md"></div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- 2. أدوات الانتظار والتدفق الذكي -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-3">
                <span class="text-xs font-black text-clinic-primary block flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">schedule</span>
                    <span>التدفق الذكي وقوائم الانتظار</span>
                </span>

                <div class="space-y-2.5 divide-y divide-clinic-border/40">
                    
                    <!-- طابور العيادة وتتبع الدور -->
                    <div class="flex items-center justify-between pt-1">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]">queue</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">طابور العيادة وتتبع الدور اللحظي</span>
                                <span class="text-[9px] text-clinic-muted block">رؤية كم مريض متبقي قبله بالعيادة</span>
                            </div>
                        </div>
                        <div class="w-[44px] h-[24px] bg-emerald-500 rounded-full p-[3px] flex items-center justify-end shrink-0 cursor-pointer shadow-xs">
                            <div class="w-[18px] h-[18px] rounded-full bg-white shadow-md"></div>
                        </div>
                    </div>

                    <!-- قائمة الانتظار الذكية -->
                    <div class="flex items-center justify-between pt-2.5">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]">hourglass_top</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">قائمة الانتظار (VIP Waitlist)</span>
                                <span class="text-[9px] text-clinic-muted block">إشعار تلقائي عند إلغاء مريض لموعده</span>
                            </div>
                        </div>
                        <div class="w-[44px] h-[24px] bg-emerald-500 rounded-full p-[3px] flex items-center justify-end shrink-0 cursor-pointer shadow-xs">
                            <div class="w-[18px] h-[18px] rounded-full bg-white shadow-md"></div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- 3. الرعاية السريرية والمتابعة -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-3">
                <span class="text-xs font-black text-clinic-primary block flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">monitor_heart</span>
                    <span>الرعاية المنزلية والمتابعة الطبية</span>
                </span>

                <div class="space-y-2.5 divide-y divide-clinic-border/40">
                    
                    <!-- متابعة الضغط والنبض -->
                    <div class="flex items-center justify-between pt-1">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-rose-500/10 text-rose-600 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]">ecg_heart</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">متتبع قياسات ضغط الدم والنبض</span>
                                <span class="text-[9px] text-clinic-muted block">تسجيل القياسات وعرض الرسم البياني</span>
                            </div>
                        </div>
                        <div class="w-[44px] h-[24px] bg-emerald-500 rounded-full p-[3px] flex items-center justify-end shrink-0 cursor-pointer shadow-xs">
                            <div class="w-[18px] h-[18px] rounded-full bg-white shadow-md"></div>
                        </div>
                    </div>

                    <!-- طلب تكرار الدواء -->
                    <div class="flex items-center justify-between pt-2.5">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-teal-500/10 text-teal-600 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]">pill</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">طلب تكرار وصرف الدواء أونلاين</span>
                                <span class="text-[9px] text-clinic-muted block">موافقة الطبيب وتوصيل الصيدلية</span>
                            </div>
                        </div>
                        <div class="w-[44px] h-[24px] bg-emerald-500 rounded-full p-[3px] flex items-center justify-end shrink-0 cursor-pointer shadow-xs">
                            <div class="w-[18px] h-[18px] rounded-full bg-white shadow-md"></div>
                        </div>
                    </div>

                    <!-- رفع التحاليل والأشعة -->
                    <div class="flex items-center justify-between pt-2.5">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-sky-500/10 text-sky-600 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]">lab_profile</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">إرسال تقارير الأشعة والتحاليل</span>
                                <span class="text-[9px] text-clinic-muted block">رفع ملفات PDF وصور الفحوصات</span>
                            </div>
                        </div>
                        <div class="w-[44px] h-[24px] bg-emerald-500 rounded-full p-[3px] flex items-center justify-end shrink-0 cursor-pointer shadow-xs">
                            <div class="w-[18px] h-[18px] rounded-full bg-white shadow-md"></div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- 4. الدفع والمكافآت -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-3">
                <span class="text-xs font-black text-clinic-primary block flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">credit_card</span>
                    <span>المدفوعات والمكافآت</span>
                </span>

                <div class="space-y-2.5 divide-y divide-clinic-border/40">
                    
                    <!-- الدفع الإلكتروني المسبق -->
                    <div class="flex items-center justify-between pt-1">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]">payments</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">الدفع الإلكتروني (فيزا / محافظ)</span>
                                <span class="text-[9px] text-clinic-muted block">السداد المسبق أثناء حجز الموعد</span>
                            </div>
                        </div>
                        <div class="w-[44px] h-[24px] bg-emerald-500 rounded-full p-[3px] flex items-center justify-end shrink-0 cursor-pointer shadow-xs">
                            <div class="w-[18px] h-[18px] rounded-full bg-white shadow-md"></div>
                        </div>
                    </div>

                    <!-- برنامج الإحالة والمكافآت -->
                    <div class="flex items-center justify-between pt-2.5">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[18px]">loyalty</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">برنامج مكافآت دعوة الأصدقاء</span>
                                <span class="text-[9px] text-clinic-muted block">خصومات عند دعوة مريض جديد</span>
                            </div>
                        </div>
                        <div class="w-[44px] h-[24px] bg-slate-300 dark:bg-slate-700 rounded-full p-[3px] flex items-center justify-start shrink-0 cursor-pointer shadow-xs">
                            <div class="w-[18px] h-[18px] rounded-full bg-white shadow-md"></div>
                        </div>
                    </div>

                </div>
            </div>

        </div>

        <!-- 🔹 4. Sticky Bottom Save -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3.5 z-40 shadow-lg">
            <button type="button" data-nav="admin_dashboard" class="w-full py-3.5 px-4 rounded-2xl bg-clinic-primary hover:bg-clinic-primary-hover active:scale-[0.98] text-white text-xs font-black flex items-center justify-center gap-2 shadow-lg shadow-clinic-primary/25 transition-all cursor-pointer">
                <span>حفظ وتحديث ميزات التطبيق</span>
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
            </button>
        </div>

    </div>
    `;
};
