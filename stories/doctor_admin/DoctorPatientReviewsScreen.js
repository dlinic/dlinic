/**
 * ⭐ DoctorPatientReviewsScreen Component for Storybook
 * شاشة مراجعة واعتماد تقييمات وآراء المرضى (Reviews & Feedback Moderation)
 */
export const createDoctorPatientReviewsScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">تقييمات وآراء المرضى</h1>
                    <p class="text-[10px] text-clinic-muted">المراجعة والرد والاعتماد في الصفحة الرئيسية</p>
                </div>
            </div>

            <div class="flex items-center gap-1 text-amber-500 font-black text-xs">
                <span class="material-symbols-outlined text-[18px]">star</span>
                <span>4.9 (128)</span>
            </div>
        </header>

        <!-- 🔹 3. Scrollable Reviews Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3 pb-24 text-right">
            
            <!-- تقييم 1: أحمد عبد الفتاح (5 نجوم - معتمد بالرئيسية) -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-full bg-clinic-primary-light text-clinic-primary font-bold flex items-center justify-center text-xs">
                            أ.ع
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">أحمد عبد الفتاح</h3>
                            <span class="text-[9px] text-clinic-muted">كشف عيادة فرع المعادي • أمس</span>
                        </div>
                    </div>

                    <div class="flex items-center text-amber-400 text-[14px]">
                        ★★★★★
                    </div>
                </div>

                <p class="text-xs leading-relaxed text-clinic-text bg-clinic-bg p-2.5 rounded-xl border border-clinic-border">
                    "دكتور ممتاز ومستمع جداً، شرح لي تفاصيل القسطرة بمنتهى الهدوء والوضوح. العيادة نظيفة جداً وتنظيم الاستقبال رائع."
                </p>

                <div class="flex items-center justify-between text-[10px] pt-1 border-t border-clinic-border/60">
                    <label class="flex items-center gap-1.5 cursor-pointer text-emerald-600 font-bold">
                        <input type="checkbox" checked class="w-4 h-4 text-emerald-600 rounded">
                        <span>معروض بالصفحة الرئيسية</span>
                    </label>
                    <button class="text-clinic-primary font-bold hover:underline">الرد كطبيب</button>
                </div>
            </div>

            <!-- تقييم 2: هدى إبراهيم (5 نجوم) -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-full bg-purple-500/10 text-purple-600 font-bold flex items-center justify-center text-xs">
                            هـ.إ
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">هدى إبراهيم سليم</h3>
                            <span class="text-[9px] text-clinic-muted">استشارة فيديو أونلاين • منذ 3 أيام</span>
                        </div>
                    </div>

                    <div class="flex items-center text-amber-400 text-[14px]">
                        ★★★★★
                    </div>
                </div>

                <p class="text-xs leading-relaxed text-clinic-text bg-clinic-bg p-2.5 rounded-xl border border-clinic-border">
                    "تجربة الاستشارة بالفيديو كانت ممتازة ووفرت عليا السفر من الإسكندرية للقاهرة. الروشتة نزلت في حسابي فور انتهاء المكالمة."
                </p>

                <div class="flex items-center justify-between text-[10px] pt-1 border-t border-clinic-border/60">
                    <label class="flex items-center gap-1.5 cursor-pointer text-emerald-600 font-bold">
                        <input type="checkbox" checked class="w-4 h-4 text-emerald-600 rounded">
                        <span>معروض بالصفحة الرئيسية</span>
                    </label>
                    <button class="text-clinic-primary font-bold hover:underline">الرد كطبيب</button>
                </div>
            </div>

            <!-- تقييم 3: طارق يحيى (ملاحظة انتظار) -->
            <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-full bg-amber-500/10 text-amber-600 font-bold flex items-center justify-center text-xs">
                            ط.ي
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">طارق يحيى</h3>
                            <span class="text-[9px] text-clinic-muted">كشف عيادة فرع التجمع • منذ أسبوع</span>
                        </div>
                    </div>

                    <div class="flex items-center text-amber-400 text-[14px]">
                        ★★★★☆
                    </div>
                </div>

                <p class="text-xs leading-relaxed text-clinic-text bg-clinic-bg p-2.5 rounded-xl border border-clinic-border">
                    "الدكتور قامة علمية كبيرة وعلاجه فعال جداً، لكن كان هناك تأخير حوالي 20 دقيقة عن ميعاد الحجز بسبب حالة طارئة قبلي."
                </p>

                <!-- رد الطبيب المسجل -->
                <div class="p-2 rounded-xl bg-clinic-primary-light/50 border border-clinic-primary/20 text-[10px] space-y-1">
                    <span class="text-clinic-primary font-bold block">رد د. أحمد خليل:</span>
                    <span class="text-clinic-text">"شكراً لثقتك أستاذ طارق، ونعتذر عن التأخير الناتج عن استقبال حالة جلطة حادة طارئة بالعيادة."</span>
                </div>

                <div class="flex items-center justify-between text-[10px] pt-1 border-t border-clinic-border/60">
                    <label class="flex items-center gap-1.5 cursor-pointer text-clinic-muted">
                        <input type="checkbox" class="w-4 h-4 text-clinic-primary rounded">
                        <span>إخفاء من الرئيسية</span>
                    </label>
                    <button class="text-clinic-primary font-bold hover:underline">تعديل الرد</button>
                </div>
            </div>

        </div>

        <!-- 🔹 4. Bottom Navigation Bar for Doctor Admin -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="admin_dashboard" class="flex flex-col items-center text-clinic-primary font-bold cursor-pointer">
                <span class="material-symbols-outlined text-[20px]">dashboard</span>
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
