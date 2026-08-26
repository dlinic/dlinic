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
            
            <div class="space-y-1">
                <h2 class="text-lg font-black text-clinic-text">بيانات الملف الشخصي 🩺</h2>
                <p class="text-xs text-clinic-muted">أدخل بياناتك بدقة لربطها بملفك الصحي وكشوفات العيادة.</p>
            </div>

            <div class="space-y-3.5">
                
                <!-- Full Name -->
                <div class="space-y-1">
                    <label class="text-xs font-bold text-clinic-text">الاسم بالكامل (ثلاثي أو رباعي) *</label>
                    <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-1 focus-within:ring-clinic-primary shadow-xs">
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">person</span>
                        <input type="text" 
                            placeholder="مثال: محمد عبد الله محمود" 
                            value="محمد عبد الله"
                            class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:ring-0 p-0">
                    </div>
                </div>

                <!-- Phone -->
                <div class="space-y-1">
                    <label class="text-xs font-bold text-clinic-text">رقم الهاتف المحمول (لتلقي الـ OTP) *</label>
                    <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-1 focus-within:ring-clinic-primary shadow-xs">
                        <span class="text-xs font-bold text-clinic-muted pl-2 border-l border-clinic-border" dir="ltr">🇪🇬 +20</span>
                        <input type="tel" 
                            placeholder="010 1234 5678" 
                            value="01012345678"
                            class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:ring-0 p-0" dir="ltr">
                    </div>
                </div>

                <!-- Gender & Age -->
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="space-y-1">
                        <label class="text-xs font-bold text-clinic-text">النوع *</label>
                        <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3">
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">wc</span>
                            <select class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:ring-0 p-0">
                                <option selected>ذكر</option>
                                <option>أنثى</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-bold text-clinic-text">العمر *</label>
                        <div class="flex items-center gap-2 bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3">
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">calendar_month</span>
                            <input type="number" value="45" placeholder="العمر بالسنين" class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:ring-0 p-0">
                        </div>
                    </div>
                </div>

                <!-- Password -->
                <div class="space-y-1">
                    <label class="text-xs font-bold text-clinic-text">كلمة المرور *</label>
                    <div class="flex items-center justify-between bg-clinic-card border border-clinic-border rounded-2xl p-2.5 px-3.5 focus-within:border-clinic-primary focus-within:ring-1 focus-within:ring-clinic-primary shadow-xs">
                        <span class="material-symbols-outlined text-[18px] text-clinic-muted">lock</span>
                        <input type="password" 
                            placeholder="8 أحرف على الأقل تحتوي أرقام ورموز" 
                            value="SecretPass2026!"
                            class="w-full bg-transparent border-0 text-xs font-bold text-clinic-text focus:ring-0 p-0 text-right pr-2">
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

        <!-- 🔹 4. نافذة الشروط والأحكام التفاعلية (Terms & Conditions Modal) -->
        <div id="terms-modal-container" class="absolute inset-0 z-50 pointer-events-none transition-all duration-300">
            <!-- خلفية معتمة -->
            <div id="terms-modal-backdrop" class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs opacity-0 transition-opacity duration-300"></div>

            <!-- محتوى المودال المنبثق من الأسفل -->
            <div id="terms-modal-card" class="absolute bottom-0 inset-x-0 bg-clinic-card rounded-t-3xl border-t border-clinic-border shadow-2xl p-5 flex flex-col max-h-[85%] translate-y-full transition-transform duration-300 ease-out z-10 text-right">
                
                <!-- رأس المودال -->
                <div class="flex items-center justify-between pb-3 border-b border-clinic-border">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">gavel</span>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">الشروط والأحكام والموافقة الطبية</h3>
                            <p class="text-[9px] text-clinic-muted">عيادة د. أحمد خليل - استشاري القلب</p>
                        </div>
                    </div>
                    <button type="button" id="close-terms-modal-btn" class="w-7 h-7 rounded-full bg-clinic-bg-subtle hover:bg-rose-50 hover:text-rose-500 text-clinic-muted flex items-center justify-center transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">close</span>
                    </button>
                </div>

                <!-- نص الشروط القابل للتمرير -->
                <div class="flex-1 overflow-y-auto p-1 py-3 space-y-3 text-[11px] text-clinic-muted leading-relaxed font-medium">
                    <div class="space-y-1">
                        <h4 class="text-xs font-bold text-clinic-text flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">shield</span>
                            <span>1. سرية وخصوصية البيانات الطبية</span>
                        </h4>
                        <p class="text-[10px] text-justify">
                            تلتزم العيادة بحماية وتشفير كافة بيانات ملفك الصحي، التحاليل المخبرية، رسم القلب، والروشتات الطبية وفق أعلى معايير الخصوصية والأمان الطبي. لا يتم مشاركة سجلاتك مع أي طرف خارجي إلا بموافقتك الصريحة أو لشركات التأمين المعتمدة لطلب الموافقة.
                        </p>
                    </div>

                    <div class="space-y-1">
                        <h4 class="text-xs font-bold text-clinic-text flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">event_available</span>
                            <span>2. سياسة الحجز والمواعيد</span>
                        </h4>
                        <p class="text-[10px] text-justify">
                            يُرجى الحضور قبل موعد الكشف بـ 15 دقيقة لقياس العلامات الحيوية. في حال الرغبة بإعادة الجدولة أو الإلغاء، يرجى تقديم الطلب عبر التطبيق قبل الموعد بـ 3 ساعات على الأقل لإتاحة الفرصة للمرضى في قائمة الانتظار.
                        </p>
                    </div>

                    <div class="space-y-1">
                        <h4 class="text-xs font-bold text-clinic-text flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">video_camera_front</span>
                            <span>3. الاستشارات الطبية عن بُعد (Telehealth)</span>
                        </h4>
                        <p class="text-[10px] text-justify">
                            استشارات الفيديو مخصصة للمتابعات الدورية ومراجعة التحاليل وليست بديلاً عن التوجه لأقرب طوارئ أو الاتصال بالإسعاف (123) في حالات الأزمات القلبية الحادة أو ضيق التنفس المفاجئ.
                        </p>
                    </div>

                    <div class="space-y-1">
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
                <div class="pt-3 border-t border-clinic-border">
                    <button type="button" id="accept-terms-btn" class="w-full py-2.5 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold rounded-xl flex items-center justify-center gap-1.5 shadow-xs transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">check_circle</span>
                        <span>أوافق على كافة الشروط والمتابعة</span>
                    </button>
                </div>

            </div>
        </div>

        <!-- 🔹 كود تشغيل المودال التفاعلي -->
        <script>
            (() => {
                setTimeout(() => {
                    const openTermsBtn = document.getElementById('open-terms-btn');
                    const openConsentBtn = document.getElementById('open-consent-btn');
                    const closeTermsBtn = document.getElementById('close-terms-modal-btn');
                    const acceptTermsBtn = document.getElementById('accept-terms-btn');
                    const termsContainer = document.getElementById('terms-modal-container');
                    const termsBackdrop = document.getElementById('terms-modal-backdrop');
                    const termsCard = document.getElementById('terms-modal-card');
                    const checkbox = document.getElementById('terms-checkbox');

                    const openModal = () => {
                        if (termsContainer && termsCard && termsBackdrop) {
                            termsContainer.classList.remove('pointer-events-none');
                            termsBackdrop.classList.remove('opacity-0');
                            termsBackdrop.classList.add('opacity-100');
                            termsCard.classList.remove('translate-y-full');
                            termsCard.classList.add('translate-y-0');
                        }
                    };

                    const closeModal = () => {
                        if (termsContainer && termsCard && termsBackdrop) {
                            termsContainer.classList.add('pointer-events-none');
                            termsBackdrop.classList.add('opacity-0');
                            termsBackdrop.classList.remove('opacity-100');
                            termsCard.classList.add('translate-y-full');
                            termsCard.classList.remove('translate-y-0');
                        }
                    };

                    if (openTermsBtn) openTermsBtn.onclick = openModal;
                    if (openConsentBtn) openConsentBtn.onclick = openModal;
                    if (closeTermsBtn) closeTermsBtn.onclick = closeModal;
                    if (termsBackdrop) termsBackdrop.onclick = closeModal;
                    if (acceptTermsBtn) {
                        acceptTermsBtn.onclick = () => {
                            if (checkbox) checkbox.checked = true;
                            closeModal();
                        };
                    }
                }, 100);
            })();
        </script>

    </div>
    `;
};
