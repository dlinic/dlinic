/**
 * 📝 RegisterScreen Component for Storybook
 * شاشة تسجيل مريض جديد وإنشاء الملف الأولي (Screen 36 - Auth Suite)
 */
export const createRegisterScreen = () => {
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
                    <h1 class="text-sm font-extrabold text-clinic-text">إنشاء حساب مريض جديد</h1>
                    <p class="text-[10px] text-clinic-muted">فتح ملف طبي لدى د. أحمد خليل</p>
                </div>
            </div>

            <div class="w-8 h-8 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">person_add</span>
            </div>
        </header>

        <!-- 🔹 3. Registration Form -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-5 space-y-4 pb-28 text-right">
            
            <div class="space-y-1.5 text-center px-2 select-none">
                <h2 class="text-lg sm:text-xl font-black text-clinic-text leading-snug">بيانات الملف الشخصي 🩺</h2>
                <p class="text-xs text-clinic-muted font-medium leading-relaxed max-w-[92%] mx-auto">أدخل بياناتك بدقة لربطها بملفك الصحي وكشوفات العيادة.</p>
            </div>

            <div class="space-y-3.5">
                
                <!-- Full Name -->
                <div class="space-y-1">
                    <label class="text-xs font-bold text-clinic-text">الاسم بالكامل (ثلاثي أو رباعي) *</label>
                    <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-xs transition-all">
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">person</span>
                        <input type="text" 
                            placeholder="مثال: محمد عبد الله محمود" 
                            value="محمد عبد الله"
                            class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0">
                    </div>
                </div>

                <!-- Phone -->
                <div class="space-y-1">
                    <label class="text-xs font-bold text-clinic-text">رقم الهاتف المحمول (لتلقي الـ OTP) *</label>
                    <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-xs transition-all">
                        <div class="flex items-center gap-1.5 text-xs font-bold text-clinic-muted pl-2.5 border-l border-clinic-border shrink-0 select-none whitespace-nowrap">
                            <span class="text-sm">🇪🇬</span>
                            <span class="font-mono text-clinic-text font-bold" dir="ltr">+20</span>
                        </div>
                        <input type="tel" 
                            placeholder="010 1234 5678" 
                            value="01012345678"
                            class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0" dir="ltr">
                    </div>
                </div>

                <!-- Gender & Birth Date -->
                <div class="grid grid-cols-2 gap-2.5">
                    <!-- 🔹 Custom Gender Dropdown -->
                    <div class="space-y-1 relative" id="gender-dropdown-wrapper">
                        <label class="text-xs font-bold text-clinic-text block">الجنس *</label>
                        <input type="hidden" id="register-gender-input" value="male" />

                        <button type="button"
                                id="register-gender-trigger"
                                class="w-full flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3 focus:border-clinic-primary focus:ring-3 focus:ring-clinic-primary-ring shadow-xs transition-all cursor-pointer text-right">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="material-symbols-outlined text-[17px] text-clinic-muted shrink-0">wc</span>
                                <span id="register-gender-label" class="text-xs font-bold text-clinic-text truncate">ذكر</span>
                            </div>
                            <span class="material-symbols-outlined text-[18px] text-clinic-muted transition-transform duration-200 shrink-0" id="register-gender-chevron">expand_more</span>
                        </button>

                        <div id="register-gender-menu" 
                             class="hidden absolute right-0 left-0 top-full mt-1.5 bg-clinic-card border border-clinic-border rounded-2xl shadow-xl p-1.5 z-50 space-y-1 animate-fadeIn text-right select-none">
                            <div data-gender-val="male" class="gender-option-item flex items-center justify-between p-2 px-3 rounded-xl bg-clinic-primary-light text-clinic-primary cursor-pointer transition-colors text-xs font-bold">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[16px]">male</span>
                                    <span>ذكر</span>
                                </div>
                                <span class="material-symbols-outlined text-[16px] opacity-100 gender-check-icon">check</span>
                            </div>
                            <div data-gender-val="female" class="gender-option-item flex items-center justify-between p-2 px-3 rounded-xl hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-text cursor-pointer transition-colors text-xs font-bold">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[16px]">female</span>
                                    <span>أنثى</span>
                                </div>
                                <span class="material-symbols-outlined text-[16px] opacity-0 gender-check-icon">check</span>
                            </div>
                        </div>
                    </div>

                    <!-- 🔹 Custom Birth Date Picker -->
                    <div class="space-y-1 relative" id="birthdate-picker-wrapper">
                        <label class="text-xs font-bold text-clinic-text block">تاريخ الميلاد *</label>
                        <input type="hidden" id="register-birth-date-input" value="1995-05-15" />

                        <button type="button"
                                id="register-birthdate-trigger"
                                class="w-full flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3 focus:border-clinic-primary focus:ring-3 focus:ring-clinic-primary-ring shadow-xs transition-all cursor-pointer text-right">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="material-symbols-outlined text-[17px] text-clinic-muted shrink-0">calendar_month</span>
                                <span id="register-birthdate-label" class="text-xs font-bold text-clinic-text font-mono truncate" dir="ltr">1995-05-15</span>
                            </div>
                            <span class="material-symbols-outlined text-[18px] text-clinic-muted transition-transform duration-200 shrink-0" id="register-birthdate-chevron">expand_more</span>
                        </button>

                        <div id="register-birthdate-menu"
                             class="hidden absolute left-0 top-full mt-1.5 w-[300px] max-w-[calc(100vw-2.5rem)] bg-clinic-card border border-clinic-border rounded-2xl shadow-2xl p-3.5 z-50 animate-fadeIn select-none text-right">
                            
                            <!-- Header -->
                            <div class="flex items-center justify-between pb-2.5 border-b border-clinic-border">
                                <button type="button" id="cal-next-month-btn" title="الشهر القادم" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-muted flex items-center justify-center transition-colors cursor-pointer border border-clinic-border/60">
                                    <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                                </button>
                                
                                <button type="button" id="cal-toggle-view-btn" class="px-2.5 py-1 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-text text-xs font-bold flex items-center gap-1 transition-colors cursor-pointer border border-clinic-border/60">
                                    <span id="cal-header-title">مايو 1995</span>
                                    <span class="material-symbols-outlined text-[15px] text-clinic-muted" id="cal-toggle-icon">unfold_more</span>
                                </button>

                                <button type="button" id="cal-prev-month-btn" title="الشهر السابق" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-muted flex items-center justify-center transition-colors cursor-pointer border border-clinic-border/60">
                                    <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                                </button>
                            </div>

                            <!-- 1. Days Grid View -->
                            <div id="cal-days-view" class="space-y-2 pt-2">
                                <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-bold text-clinic-muted py-1 bg-clinic-bg-subtle/50 rounded-xl">
                                    <span>سبت</span>
                                    <span>أحد</span>
                                    <span>إثنين</span>
                                    <span>ثلاثاء</span>
                                    <span>أربعاء</span>
                                    <span>خميس</span>
                                    <span>جمعة</span>
                                </div>

                                <div id="cal-days-grid" class="grid grid-cols-7 gap-1 text-center text-xs font-bold">
                                    <!-- Days -->
                                </div>
                            </div>

                            <!-- 2. Fast Month & Year Selector View -->
                            <div id="cal-month-year-view" class="hidden pt-2 space-y-3">
                                <div class="flex items-center justify-between bg-clinic-bg-subtle p-1.5 rounded-xl border border-clinic-border">
                                    <button type="button" id="cal-year-next" class="w-7 h-7 rounded-lg hover:bg-clinic-card flex items-center justify-center text-clinic-muted hover:text-clinic-primary cursor-pointer">
                                        <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                                    </button>
                                    <span id="cal-view-year-label" class="text-xs font-black text-clinic-text font-mono">1995</span>
                                    <button type="button" id="cal-year-prev" class="w-7 h-7 rounded-lg hover:bg-clinic-card flex items-center justify-center text-clinic-muted hover:text-clinic-primary cursor-pointer">
                                        <span class="material-symbols-outlined text-[16px]">chevron_left</span>
                                    </button>
                                </div>

                                <div class="grid grid-cols-3 gap-1.5 text-center text-xs font-bold" id="cal-months-grid">
                                    <!-- Months -->
                                </div>
                            </div>

                            <!-- Footer Actions -->
                            <div class="pt-3 mt-2.5 border-t border-clinic-border flex items-center justify-between">
                                <button type="button" id="cal-today-btn" class="px-2.5 py-1 text-[11px] font-bold text-clinic-primary hover:bg-clinic-primary-light rounded-lg transition-colors cursor-pointer">
                                    اليوم
                                </button>
                                <button type="button" id="cal-confirm-btn" class="px-3.5 py-1.5 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold rounded-xl transition-colors cursor-pointer shadow-xs shadow-clinic-primary/25">
                                    تأكيد التاريخ
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Password -->
                <div class="space-y-1">
                    <label class="text-xs font-bold text-clinic-text">كلمة المرور *</label>
                    <div class="flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-xs transition-all">
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0">lock</span>
                        <input type="password" 
                            placeholder="8 أحرف على الأقل تحتوي أرقام ورموز" 
                            value="SecretPass2026!"
                            class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-right px-2">
                        <button type="button" class="text-clinic-muted hover:text-clinic-primary flex items-center justify-center transition-colors cursor-pointer p-0.5 shrink-0">
                            <span class="material-symbols-outlined text-[18px]">visibility</span>
                        </button>
                    </div>
                </div>

                <!-- Password Confirmation -->
                <div class="space-y-1">
                    <label class="text-xs font-bold text-clinic-text">تأكيد كلمة المرور *</label>
                    <div class="flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-3 focus-within:ring-clinic-primary-ring shadow-xs transition-all">
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted shrink-0">lock</span>
                        <input type="password" 
                            placeholder="أعد إدخال كلمة المرور للتأكيد" 
                            value="SecretPass2026!"
                            class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:outline-hidden outline-none focus:ring-0 p-0 text-right px-2">
                        <button type="button" class="text-clinic-muted hover:text-clinic-primary flex items-center justify-center transition-colors cursor-pointer p-0.5 shrink-0">
                            <span class="material-symbols-outlined text-[18px]">visibility</span>
                        </button>
                    </div>
                </div>

                <!-- Terms & Medical Consent Checkbox -->
                <div class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/70 space-y-1.5 text-xs">
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" id="terms-checkbox" checked class="w-4 h-4 rounded text-clinic-primary focus:ring-clinic-primary border-clinic-border mt-0.5">
                        <span class="text-[11px] text-clinic-text leading-relaxed">
                            أوافق على <button type="button" id="open-terms-btn" class="text-clinic-primary font-bold hover:underline cursor-pointer">الشروط والأحكام</button> و
                            <button type="button" id="open-consent-btn" class="text-clinic-primary font-bold hover:underline cursor-pointer">الموافقة الطبية المستنيرة</button> الخاصة بإدارة ملفي الصحي وسجلاتي بعيادة د. أحمد خليل.
                        </span>
                    </label>
                </div>

            </div>

            <!-- Login Prompt -->
            <div class="pt-2 text-center">
                <p class="text-xs text-clinic-muted">
                    لديك حساب بالفعل؟
                    <button type="button" data-nav="login" class="text-clinic-primary font-bold hover:underline mr-1 cursor-pointer">تسجيل الدخول</button>
                </p>
            </div>

        </div>

        <!-- 🔹 Sticky Register Button -->
        <div class="absolute bottom-0 inset-x-0 bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3 shadow-lg z-40">
            <button type="button" data-nav="otp" class="w-full py-3 px-4 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-xs transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">verified_user</span>
                <span>المتابعة والتحقق من الهاتف (OTP)</span>
            </button>
        </div>

        <!-- 🔹 4. نافذة الشروط والأحكام التفاعلية القابلة للسحب والتوسيع (Expandable & Draggable Bottom Sheet) -->
        <div id="terms-modal-container" class="absolute inset-0 z-50 pointer-events-none transition-all duration-300">
            <!-- خلفية معتمة -->
            <div id="terms-modal-backdrop" class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs opacity-0 transition-opacity duration-300"></div>

            <!-- محتوى المودال المنبثق القابل للتوسيع -->
            <div id="terms-modal-card" class="absolute bottom-0 inset-x-0 bg-clinic-card rounded-t-3xl border-t border-clinic-border shadow-2xl p-4 sm:p-5 flex flex-col h-[65%] max-h-[95%] translate-y-full transition-all duration-300 ease-out z-10 text-right">
                
                <!-- 🔹 Top Action & Drag Bar -->
                <div class="w-full flex items-center justify-between pt-1 pb-2 relative shrink-0">
                    <!-- Right Spacer for Balance in RTL -->
                    <div class="w-18 invisible z-0"></div>

                    <!-- Center Drag Handle -->
                    <div id="terms-modal-drag-area" class="absolute inset-0 flex flex-col items-center justify-center cursor-grab active:cursor-grabbing touch-none select-none group pointer-events-auto">
                        <div id="terms-modal-drag-handle" class="w-12 h-1.5 bg-slate-300 dark:bg-slate-700 rounded-full group-hover:w-16 group-hover:bg-clinic-primary transition-all"></div>
                        <span id="terms-modal-drag-hint" class="text-[9px] text-clinic-muted font-bold mt-1 opacity-70 group-hover:opacity-100 transition-opacity">اسحب للأعلى لتوسيع القراءة ⬆️</span>
                    </div>

                    <!-- Left Action Buttons (Placed at Left Side in RTL) -->
                    <div class="flex items-center gap-2 z-20">
                        <!-- زر التوسيع والتصغير -->
                        <button type="button" id="expand-terms-modal-btn" title="توسيع / تصغير النافذة" class="w-8 h-8 rounded-full bg-clinic-bg-subtle hover:bg-clinic-primary-light hover:text-clinic-primary text-clinic-muted flex items-center justify-center transition-colors cursor-pointer border border-clinic-border/60 shadow-2xs">
                            <span class="material-symbols-outlined text-[16px]" id="expand-terms-icon">open_in_full</span>
                        </button>

                        <!-- زر الإغلاق -->
                        <button type="button" id="close-terms-modal-btn" title="إغلاق" class="w-8 h-8 rounded-full bg-clinic-bg-subtle hover:bg-rose-500/10 hover:text-rose-500 text-clinic-muted flex items-center justify-center transition-colors cursor-pointer border border-clinic-border/60 shadow-2xs">
                            <span class="material-symbols-outlined text-[16px]">close</span>
                        </button>
                    </div>
                </div>

                <!-- 🔹 Header Title Section -->
                <div class="flex items-center gap-2.5 pb-3 border-b border-clinic-border shrink-0 pt-1">
                    <div class="w-9 h-9 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shadow-2xs shrink-0">
                        <span class="material-symbols-outlined text-[20px]">gavel</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-xs sm:text-sm font-black text-clinic-text">الشروط والأحكام والموافقة الطبية</h3>
                        <p class="text-[9px] text-clinic-muted font-bold mt-0.5">عيادة د. أحمد خليل - استشاري القلب</p>
                    </div>
                </div>

                <!-- نص الشروط القابل للتمرير -->
                <div class="flex-1 overflow-y-auto p-1 py-3 space-y-3 text-[11px] text-clinic-muted leading-relaxed font-medium hide-scrollbar">
                    <div class="p-3 bg-clinic-bg-subtle/60 rounded-2xl border border-clinic-border/60 space-y-1">
                        <h4 class="text-xs font-bold text-clinic-text flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">shield</span>
                            <span>1. سرية وخصوصية البيانات الطبية</span>
                        </h4>
                        <p class="text-[10px] text-justify">
                            تلتزم العيادة بحماية وتشفير كافة بيانات ملفك الصحي، التحاليل المخبرية، رسم القلب، والروشتات الطبية وفق أعلى معايير الخصوصية والأمان الطبي الدولية. لا يتم مشاركة سجلاتك مع أي طرف خارجي إلا بموافقتك الصريحة أو لشركات التأمين المعتمدة لطلب الموافقة.
                        </p>
                    </div>

                    <div class="p-3 bg-clinic-bg-subtle/60 rounded-2xl border border-clinic-border/60 space-y-1">
                        <h4 class="text-xs font-bold text-clinic-text flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">event_available</span>
                            <span>2. سياسة الحجز والمواعيد</span>
                        </h4>
                        <p class="text-[10px] text-justify">
                            يُرجى الحضور قبل موعد الكشف بـ 15 دقيقة لقياس العلامات الحيوية. في حال الرغبة بإعادة الجدولة أو الإلغاء، يرجى تقديم الطلب عبر التطبيق قبل الموعد بـ 3 ساعات على الأقل لإتاحة الفرصة للمرضى في قائمة الانتظار.
                        </p>
                    </div>

                    <div class="p-3 bg-clinic-bg-subtle/60 rounded-2xl border border-clinic-border/60 space-y-1">
                        <h4 class="text-xs font-bold text-clinic-text flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">video_camera_front</span>
                            <span>3. الاستشارات الطبية عن بُعد (Telehealth)</span>
                        </h4>
                        <p class="text-[10px] text-justify">
                            استشارات الفيديو مخصصة للمتابعات الدورية ومراجعة التحاليل وليست بديلاً عن التوجه لأقرب طوارئ أو الاتصال بالإسعاف (123) في حالات الأزمات القلبية الحادة أو ضيق التنفس المفاجئ.
                        </p>
                    </div>

                    <div class="p-3 bg-clinic-bg-subtle/60 rounded-2xl border border-clinic-border/60 space-y-1">
                        <h4 class="text-xs font-bold text-clinic-text flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">prescriptions</span>
                            <span>4. الروشتات الإلكترونية وصرف العلاج</span>
                        </h4>
                        <p class="text-[10px] text-justify">
                            تخضع الروشتات الرقمية والصرف الدوري للتقييم الإكلينيكي المباشر من الطبيب، ويتحمل المريض مسؤولية الالتزام بالجرعات الموصوفة وتدوين قياسات الضغط اليومية.
                        </p>
                    </div>
                </div>

                <!-- زر الموافقة والإغلاق -->
                <div class="pt-3 border-t border-clinic-border shrink-0">
                    <button type="button" id="accept-terms-btn" class="w-full py-3 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold rounded-xl flex items-center justify-center gap-1.5 shadow-md shadow-clinic-primary/25 transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">check_circle</span>
                        <span>أوافق على كافة الشروط والمتابعة</span>
                    </button>
                </div>

            </div>
        </div>

    </div>
    `;
};
