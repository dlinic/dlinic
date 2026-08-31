/**
 * 🏥 DoctorProfileBranchesScreen Component
 * شاشة بروفايل الطبيب وفروع العيادة ومواعيد العمل بتصميم عصري فائق الجودة والنعومة
 */
export const createDoctorProfileBranchesScreen = ({
    doctorName = 'د. أحمد خليل',
    doctorTitle = 'استشاري أمراض القلب والأوعية الدموية والقسطرة',
    doctorAvatar = 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=300&auto=format&fit=crop&q=80',
    rating = '4.9',
    reviewsCount = '120+ تقييم',
    experience = '15+',
    cases = '10k+',
    bio = 'د. أحمد خليل استشاري رائد في أمراض القلب والأوعية الدموية بخبرة تتجاوز 15 عاماً. متخصص في التشخيص المبكر وعلاج أمراض الشرايين التاجية، قصور عضلة القلب، وارتفاع ضغط الدم المزمن. حاصل على البورد الأمريكي والزمالة الكندية، ويسعى دائماً لتقديم رعاية طبية متكاملة وفق أحدث البروتوكولات الإكلينيكية العالمية لضمان سلامة مرضاه.'
} = {}) => {
    return `
    <!-- 📱 Real Mobile Simulator Frame -->
    <div class="relative w-[390px] h-[844px] bg-clinic-bg rounded-[44px] shadow-[0_25px_70px_rgba(0,0,0,0.4)] border-[10px] border-slate-800 flex flex-col overflow-hidden text-clinic-text font-cairo select-none">
        
        <!-- 🔹 1. Header Bar (هيدر العيادة الشفاف والأنيق) -->
        <header class="bg-clinic-card/90 backdrop-blur-md sticky top-0 z-40 border-b border-clinic-border/60 px-4 py-3 flex items-center justify-between shadow-2xs flex-shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="relative w-9 h-9 rounded-full overflow-hidden border-2 border-clinic-primary/30 p-0.5 bg-clinic-bg shrink-0 shadow-2xs">
                    <img src="${doctorAvatar}" alt="${doctorName}" class="w-full h-full object-cover rounded-full" />
                    <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-clinic-success ring-2 ring-clinic-card"></span>
                </div>
                <div class="text-right min-w-0">
                    <h1 class="text-xs font-black text-clinic-text truncate">عيادة ${doctorName}</h1>
                    <p class="text-[9px] text-clinic-muted truncate mt-0.5">${doctorTitle}</p>
                </div>
            </div>

            <!-- زر القائمة الجانبية / الرجوع -->
            <button type="button" data-nav-back class="w-8 h-8 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary-soft hover:text-clinic-primary text-clinic-text border border-clinic-border/60 flex items-center justify-center transition-all active:scale-95 shadow-2xs cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </button>
        </header>

        <!-- 🔹 2. محتوى الصفحة القابل للتمرير -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-4 text-right">
            
            <!-- 🌟 كارت بروفايل الطبيب الفاخر (Doctor Hero Card) -->
            <div class="bg-clinic-card border border-clinic-border rounded-2xl p-4 shadow-sm space-y-3.5 relative overflow-hidden transition-all">
                <div class="flex flex-col items-center text-center space-y-3">
                    <!-- صورة الطبيب الدائرية مع شارة التواجد الحي المتطابقة مع شاشة اختيار الطبيب -->
                    <div class="relative shrink-0">
                        <div class="w-20 h-20 rounded-full overflow-hidden border-2 border-clinic-primary shadow-xs bg-clinic-bg">
                            <img src="${doctorAvatar}" alt="${doctorName}" class="w-full h-full object-cover rounded-full" />
                        </div>
                        <span class="absolute bottom-0.5 right-0.5 w-4 h-4 rounded-full bg-clinic-success ring-2 ring-clinic-card" title="متواجد بالعيادة"></span>
                    </div>

                    <!-- اسم وتخصص الطبيب مع علامة التوثيق المعتمدة -->
                    <div class="space-y-0.5">
                        <div class="flex items-center justify-center gap-1.5">
                            <h2 class="text-base font-black text-clinic-text tracking-tight">${doctorName}</h2>
                            <span class="material-symbols-outlined text-[18px] text-clinic-primary fill shrink-0" aria-hidden="true">verified</span>
                        </div>
                        <p class="text-xs font-bold text-clinic-primary">${doctorTitle}</p>
                    </div>

                    <!-- بادجات الاعتمادات والفروع المطابقة لستايل الكروت في المشروع -->
                    <div class="flex items-center gap-1.5 justify-center flex-wrap">
                        <span class="px-2 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-muted font-mono font-bold border border-clinic-border/60 text-[10px]">
                            #8472
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-text font-bold border border-clinic-border/60 text-[10px]">
                            عيادة المعادي والتجمع
                        </span>
                        <span data-nav="credentials" class="px-2 py-0.5 rounded-md bg-clinic-primary-soft text-clinic-primary font-bold border border-clinic-primary/20 text-[10px] flex items-center gap-1 hover:bg-clinic-primary hover:text-white transition-colors cursor-pointer">
                            <span class="material-symbols-outlined text-[12px]">workspace_premium</span>
                            <span>البورد الأمريكي</span>
                        </span>
                        <span data-nav="credentials" class="px-2 py-0.5 rounded-md bg-clinic-primary-soft text-clinic-primary font-bold border border-clinic-primary/20 text-[10px] flex items-center gap-1 hover:bg-clinic-primary hover:text-white transition-colors cursor-pointer">
                            <span class="material-symbols-outlined text-[12px]">school</span>
                            <span>زمالة طب القلب</span>
                        </span>
                    </div>

                    <!-- شريط البيانات الثلاثي الموحد -->
                    <div class="grid grid-cols-3 gap-2 w-full pt-3 px-0.5 border-t border-clinic-border/60">
                        <div class="bg-clinic-bg-subtle rounded-xl py-2 px-1 border border-clinic-border/60 text-center flex flex-col items-center justify-center shadow-2xs">
                            <span class="text-xs font-black text-clinic-primary font-mono">15+ سنة</span>
                            <span class="text-[9px] font-bold text-clinic-muted mt-0.5">الخبرة الطبية</span>
                        </div>
                        <div class="bg-clinic-bg-subtle rounded-xl py-2 px-1 border border-clinic-border/60 text-center flex flex-col items-center justify-center shadow-2xs">
                            <span class="text-xs font-black text-clinic-primary font-mono">استشاري</span>
                            <span class="text-[9px] font-bold text-clinic-muted mt-0.5">الدرجة العلمية</span>
                        </div>
                        <div class="bg-clinic-bg-subtle rounded-xl py-2 px-1 border border-clinic-border/60 text-center flex flex-col items-center justify-center shadow-2xs">
                            <span class="text-xs font-black text-clinic-primary font-mono">2 فرع</span>
                            <span class="text-[9px] font-bold text-clinic-muted mt-0.5">فروع العيادة</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 🔹 3. كارت النبذة الطبية الاحترافي (About Doctor Bio Card) -->
            <section class="bg-clinic-card border border-clinic-border rounded-2xl p-4 shadow-sm space-y-3 relative overflow-hidden">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary" aria-hidden="true">medical_information</span>
                        <h3 class="text-xs font-extrabold text-clinic-text tracking-tight">نبذة عن الطبيب</h3>
                    </div>
                    <span class="text-[9px] font-bold text-clinic-muted px-2 py-0.5 rounded-full bg-clinic-bg-subtle border border-clinic-border/50">سيرة مهنية</span>
                </div>

                <p class="text-[11px] text-clinic-muted leading-relaxed text-justify font-medium">
                    ${bio}
                </p>

                <!-- مجالات التميز الإكلينيكي الدقيقة بتصميم كروت متناسقة -->
                <div class="pt-3 border-t border-clinic-border/60 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-black text-clinic-text flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">verified</span>
                            <span>مجالات التميز الدقيقة</span>
                        </span>
                        <span class="text-[9px] font-bold text-clinic-muted">تخصصات إكلينيكية</span>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <!-- 1. قسطرة الشرايين -->
                        <div class="bg-clinic-bg-subtle/80 hover:bg-clinic-primary-soft/40 border border-clinic-border/70 rounded-xl p-2 flex items-center gap-2 transition-all">
                            <div class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                                <span class="material-symbols-outlined text-[13px]">ecg</span>
                            </div>
                            <span class="text-[10px] font-extrabold text-clinic-text truncate">قسطرة الشرايين</span>
                        </div>

                        <!-- 2. قصور عضلة القلب -->
                        <div class="bg-clinic-bg-subtle/80 hover:bg-clinic-primary-soft/40 border border-clinic-border/70 rounded-xl p-2 flex items-center gap-2 transition-all">
                            <div class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                                <span class="material-symbols-outlined text-[13px]">cardiology</span>
                            </div>
                            <span class="text-[10px] font-extrabold text-clinic-text truncate">قصور عضلة القلب</span>
                        </div>

                        <!-- 3. اضطراب النبض -->
                        <div class="bg-clinic-bg-subtle/80 hover:bg-clinic-primary-soft/40 border border-clinic-border/70 rounded-xl p-2 flex items-center gap-2 transition-all">
                            <div class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                                <span class="material-symbols-outlined text-[13px]">monitor_heart</span>
                            </div>
                            <span class="text-[10px] font-extrabold text-clinic-text truncate">اضطراب النبض</span>
                        </div>

                        <!-- 4. إيكو القلب المتطور -->
                        <div class="bg-clinic-bg-subtle/80 hover:bg-clinic-primary-soft/40 border border-clinic-border/70 rounded-xl p-2 flex items-center gap-2 transition-all">
                            <div class="w-6 h-6 rounded-lg bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                                <span class="material-symbols-outlined text-[13px]">vital_signs</span>
                            </div>
                            <span class="text-[10px] font-extrabold text-clinic-text truncate">إيكو القلب المتطور</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 🔹 4. الخدمات التخصصية والفحوصات (Specialized Medical Services) -->
            <section class="space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary" aria-hidden="true">stethoscope</span>
                        <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">الخدمات التخصصية والفحوصات</h2>
                    </div>
                    <button type="button" data-nav="services" class="text-clinic-primary text-[11px] font-bold hover:underline transition-colors">
                        عرض الكل
                    </button>
                </div>

                <div class="space-y-3">
                    <!-- خدمة 1: رسم القلب -->
                    <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-3 transition-all hover:shadow-md">
                        <div class="flex justify-between items-start gap-3">
                            <div class="text-right flex-1 min-w-0">
                                <h3 class="text-xs font-bold text-clinic-text hover:text-clinic-primary transition-colors">تخطيط القلب الرقمي (ECG)</h3>
                                <p class="text-[11px] text-clinic-muted mt-0.5 leading-relaxed">فحص دقيق لكهرباء ونبضات القلب الفورية</p>
                            </div>
                            <div class="text-left shrink-0">
                                <span class="text-sm font-black text-clinic-primary font-mono block">350 ج.م</span>
                                <span class="text-[9px] text-clinic-muted font-bold block mt-0.5">15 دقيقة</span>
                            </div>
                        </div>
                        <div class="bg-clinic-bg-subtle p-2.5 rounded-xl flex items-center justify-between text-xs">
                            <span class="text-clinic-muted flex items-center gap-1.5 text-[11px] font-medium">
                                <span class="material-symbols-outlined text-[15px] text-clinic-primary">check_circle</span>
                                <span>يشمل تقرير طبي فوري ومتابعة</span>
                            </span>
                            <button type="button" data-nav="booking" class="px-3 py-1.5 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold rounded-xl shadow-xs transition-colors active:scale-95 cursor-pointer">
                                حجز موعد
                            </button>
                        </div>
                    </div>

                    <!-- خدمة 2: اختبار المجهود -->
                    <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-3 transition-all hover:shadow-md">
                        <div class="flex justify-between items-start gap-3">
                            <div class="text-right flex-1 min-w-0">
                                <h3 class="text-xs font-bold text-clinic-text hover:text-clinic-primary transition-colors">اختبار المجهود وسريان الشرايين</h3>
                                <p class="text-[11px] text-clinic-muted mt-0.5 leading-relaxed">تقييم أداء القلب والشرايين أثناء الجهد</p>
                            </div>
                            <div class="text-left shrink-0">
                                <span class="text-sm font-black text-clinic-primary font-mono block">750 ج.م</span>
                                <span class="text-[9px] text-clinic-muted font-bold block mt-0.5">30 دقيقة</span>
                            </div>
                        </div>
                        <div class="bg-clinic-bg-subtle p-2.5 rounded-xl flex items-center justify-between text-xs">
                            <span class="text-clinic-muted flex items-center gap-1.5 text-[11px] font-medium">
                                <span class="material-symbols-outlined text-[15px] text-clinic-primary">check_circle</span>
                                <span>يشمل تقرير طبي فوري ومتابعة</span>
                            </span>
                            <button type="button" data-nav="booking" class="px-3 py-1.5 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold rounded-xl shadow-xs transition-colors active:scale-95 cursor-pointer">
                                حجز موعد
                            </button>
                        </div>
                    </div>

                    <!-- خدمة 3: استشارة قلبية شاملة -->
                    <div class="bg-clinic-card rounded-2xl border border-clinic-border p-4 shadow-sm space-y-3 transition-all hover:shadow-md">
                        <div class="flex justify-between items-start gap-3">
                            <div class="text-right flex-1 min-w-0">
                                <h3 class="text-xs font-bold text-clinic-text hover:text-clinic-primary transition-colors">استشارة قلبية شاملة وفحص سريري</h3>
                                <p class="text-[11px] text-clinic-muted mt-0.5 leading-relaxed">تشخيص متكامل وخطة علاجية مخصصة</p>
                            </div>
                            <div class="text-left shrink-0">
                                <span class="text-sm font-black text-clinic-primary font-mono block">450 ج.م</span>
                                <span class="text-[9px] text-clinic-muted font-bold block mt-0.5">25 دقيقة</span>
                            </div>
                        </div>
                        <div class="bg-clinic-bg-subtle p-2.5 rounded-xl flex items-center justify-between text-xs">
                            <span class="text-clinic-muted flex items-center gap-1.5 text-[11px] font-medium">
                                <span class="material-symbols-outlined text-[15px] text-clinic-primary">check_circle</span>
                                <span>يشمل تقرير طبي فوري ومتابعة</span>
                            </span>
                            <button type="button" data-nav="booking" class="px-3 py-1.5 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-bold rounded-xl shadow-xs transition-colors active:scale-95 cursor-pointer">
                                حجز موعد
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 🔹 5. فروع العيادة ومواعيد العمل (Clinic Branches & Detailed Working Hours) -->
            <section class="space-y-3">
                <div class="flex items-center justify-between px-1">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                            <span class="material-symbols-outlined text-[16px]">domain</span>
                        </div>
                        <h3 class="text-xs font-black text-clinic-text">فروع العيادة ومواعيد العمل</h3>
                    </div>
                    <button type="button" data-nav="branches" class="text-[10px] font-bold text-clinic-muted hover:text-clinic-primary">عرض الخريطة</button>
                </div>

                <div class="space-y-3.5">
                    
                    <!-- 🏢 الفرع الأول: فرع المعادي (الرئيسي) -->
                    <div class="bg-clinic-card border border-clinic-border rounded-2xl p-4 shadow-sm space-y-3.5 relative overflow-hidden">
                        <!-- Branch Header -->
                        <div class="flex items-center justify-between border-b border-clinic-border pb-2.5">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                                    <span class="material-symbols-outlined text-[18px]">apartment</span>
                                </div>
                                <div class="text-right">
                                    <h3 class="text-xs font-black text-clinic-text">فرع المعادي (الرئيسي)</h3>
                                    <span class="text-[10px] text-clinic-muted">الفرع الرئيسي • القاهرة</span>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400 text-[9px] font-bold border border-emerald-200 dark:border-emerald-800 flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                مفتوح اليوم
                            </span>
                        </div>

                        <!-- Address Strip (Interactive to open In-App Map) -->
                        <button type="button"
                                data-nav="branches"
                                title="عرض موقع الفرع على الخريطة"
                                class="w-full flex items-center justify-between gap-2.5 bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft/30 hover:border-clinic-primary/40 p-2.5 rounded-xl border border-clinic-border transition-all active:scale-[0.99] group cursor-pointer text-right shadow-2xs">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-clinic-primary-soft text-clinic-primary group-hover:scale-105 flex items-center justify-center shrink-0 border border-clinic-border transition-transform">
                                    <span class="material-symbols-outlined text-[16px]">location_on</span>
                                </div>
                                <div class="min-w-0 text-right">
                                    <span class="text-xs font-bold text-clinic-text group-hover:text-clinic-primary transition-colors block truncate">شارع النصر، المعادي، القاهرة</span>
                                    <span class="text-[10px] text-clinic-muted block mt-0.5">اضغط لعرض الموقع المباشر والمسار</span>
                                </div>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted group-hover:text-clinic-primary transition-colors shrink-0">chevron_left</span>
                        </button>

                        <!-- Balanced Quick-Contact Hub (Centered) -->
                        <div class="flex items-stretch justify-center gap-2 text-center">
                            <a href="tel:01012345678"
                               title="اتصال بالرقم الموحد"
                               class="flex-1 min-w-[95px] max-w-[135px] flex flex-col items-center justify-center p-2 rounded-xl bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft/30 hover:border-clinic-primary/40 border border-clinic-border transition-all active:scale-95 group cursor-pointer shadow-2xs">
                                <div class="w-7 h-7 rounded-lg bg-clinic-primary-soft text-clinic-primary group-hover:scale-105 flex items-center justify-center border border-clinic-border transition-transform mb-1">
                                    <span class="material-symbols-outlined text-[15px]">call</span>
                                </div>
                                <span class="text-[9px] font-bold text-clinic-muted block">الرقم الموحد</span>
                                <span class="text-[10px] font-extrabold text-clinic-text block truncate font-mono mt-0.5" dir="ltr">01012345678</span>
                            </a>

                            <a href="tel:0225190000"
                               title="اتصال بالهاتف الثابت"
                               class="flex-1 min-w-[95px] max-w-[135px] flex flex-col items-center justify-center p-2 rounded-xl bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft/30 hover:border-clinic-primary/40 border border-clinic-border transition-all active:scale-95 group cursor-pointer shadow-2xs">
                                <div class="w-7 h-7 rounded-lg bg-clinic-primary-soft text-clinic-primary group-hover:scale-105 flex items-center justify-center border border-clinic-border transition-transform mb-1">
                                    <span class="material-symbols-outlined text-[15px]">deskphone</span>
                                </div>
                                <span class="text-[9px] font-bold text-clinic-muted block">الهاتف الثابت</span>
                                <span class="text-[10px] font-extrabold text-clinic-text block truncate font-mono mt-0.5" dir="ltr">0225190000</span>
                            </a>

                            <a href="https://wa.me/201012345678"
                               target="_blank"
                               title="مراسلة عبر واتساب"
                               class="flex-1 min-w-[95px] max-w-[135px] flex flex-col items-center justify-center p-2 rounded-xl bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft/30 hover:border-clinic-primary/40 border border-clinic-border transition-all active:scale-95 group cursor-pointer shadow-2xs">
                                <div class="w-7 h-7 rounded-lg bg-clinic-primary-soft text-clinic-primary group-hover:scale-105 flex items-center justify-center border border-clinic-border transition-transform mb-1">
                                    <span class="material-symbols-outlined text-[15px]">chat</span>
                                </div>
                                <span class="text-[9px] font-bold text-clinic-muted block">واتساب العيادة</span>
                                <span class="text-[10px] font-extrabold text-clinic-text block truncate font-mono mt-0.5" dir="ltr">01012345678</span>
                            </a>
                        </div>

                        <!-- Unified Schedule Panel (Luxury Medical Table) -->
                        <div class="bg-clinic-bg-subtle/70 rounded-xl p-3 border border-clinic-border/60 space-y-2">
                            <div class="flex items-center justify-between text-xs pb-1.5 border-b border-clinic-border/60">
                                <span class="font-black text-clinic-text flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">schedule</span>
                                    <span>مواعيد وساعات العمل المتاحة</span>
                                </span>
                                <span class="text-[10px] font-bold text-clinic-muted">3 أيام أسبوعياً</span>
                            </div>
                            <div class="space-y-1.5 text-xs">
                                <div class="flex items-center justify-between py-1 px-1">
                                    <div class="flex items-center gap-2">
                                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary"></span>
                                        <span class="font-bold text-clinic-text text-xs">السبت</span>
                                    </div>
                                    <span class="font-bold text-xs text-clinic-primary font-mono bg-white dark:bg-clinic-card px-2.5 py-1 rounded-lg border border-clinic-border shadow-2xs" dir="ltr">09:00 ص - 03:00 م</span>
                                </div>
                                <div class="flex items-center justify-between py-1 px-1">
                                    <div class="flex items-center gap-2">
                                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary"></span>
                                        <span class="font-bold text-clinic-text text-xs">الثلاثاء</span>
                                    </div>
                                    <span class="font-bold text-xs text-clinic-primary font-mono bg-white dark:bg-clinic-card px-2.5 py-1 rounded-lg border border-clinic-border shadow-2xs" dir="ltr">10:00 ص - 05:00 م</span>
                                </div>
                                <div class="flex items-center justify-between py-1 px-1">
                                    <div class="flex items-center gap-2">
                                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary"></span>
                                        <span class="font-bold text-clinic-text text-xs">الخميس</span>
                                    </div>
                                    <span class="font-bold text-xs text-clinic-primary font-mono bg-white dark:bg-clinic-card px-2.5 py-1 rounded-lg border border-clinic-border shadow-2xs" dir="ltr">05:00 م - 10:00 م</span>
                                </div>
                            </div>
                        </div>

                        <!-- Branch Actions Grid (Map & Direct Booking) -->
                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <button type="button"
                                    data-nav="branches"
                                    class="py-2.5 bg-clinic-primary-soft hover:bg-clinic-primary hover:text-white text-clinic-primary font-bold text-xs rounded-xl flex items-center justify-center gap-1.5 border border-clinic-primary/25 transition-all active:scale-[0.98] cursor-pointer shadow-2xs">
                                <span class="material-symbols-outlined text-[16px]">map</span>
                                <span>الخريطة والمسار</span>
                            </button>
                            <button type="button" data-nav="booking" class="py-2.5 bg-clinic-primary hover:bg-clinic-primary-hover text-white font-bold text-xs rounded-xl flex items-center justify-center gap-1.5 shadow-xs transition-all active:scale-[0.98] cursor-pointer">
                                <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
                                <span>حجز بهذا الفرع</span>
                            </button>
                        </div>
                    </div>

                    <!-- 🏢 الفرع الثاني: فرع التجمع الخامس -->
                    <div class="bg-clinic-card border border-clinic-border rounded-2xl p-4 shadow-sm space-y-3.5 relative overflow-hidden">
                        <div class="flex items-center justify-between border-b border-clinic-border pb-2.5">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-blue-600 flex items-center justify-center shrink-0 border border-blue-500/20">
                                    <span class="material-symbols-outlined text-[18px]">domain</span>
                                </div>
                                <div class="text-right">
                                    <h3 class="text-xs font-black text-clinic-text">فرع التجمع الخامس</h3>
                                    <span class="text-[10px] text-clinic-muted">فرع القاهرة الجديدة التخصصي</span>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-600 dark:bg-blue-950/40 dark:text-blue-400 text-[9px] font-bold border border-blue-200 dark:border-blue-800">
                                فرع تخصصي
                            </span>
                        </div>

                        <!-- Address Strip -->
                        <button type="button"
                                data-nav="branches"
                                title="عرض موقع الفرع على الخريطة"
                                class="w-full flex items-center justify-between gap-2.5 bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft/30 hover:border-clinic-primary/40 p-2.5 rounded-xl border border-clinic-border transition-all active:scale-[0.99] group cursor-pointer text-right shadow-2xs">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-clinic-primary-soft text-clinic-primary group-hover:scale-105 flex items-center justify-center shrink-0 border border-clinic-border transition-transform">
                                    <span class="material-symbols-outlined text-[16px]">location_on</span>
                                </div>
                                <div class="min-w-0 text-right">
                                    <span class="text-xs font-bold text-clinic-text group-hover:text-clinic-primary transition-colors block truncate">مجمع التسعين الطبي، التجمع الخامس</span>
                                    <span class="text-[10px] text-clinic-muted block mt-0.5">اضغط لعرض الموقع المباشر والمسار</span>
                                </div>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted group-hover:text-clinic-primary transition-colors shrink-0">chevron_left</span>
                        </button>

                        <!-- Contact Hub (2 Contacts - Grid 50/50) -->
                        <div class="grid grid-cols-2 gap-2 text-center">
                            <a href="tel:01098765432"
                               title="اتصال بالفرع"
                               class="flex flex-col items-center justify-center p-2 rounded-xl bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft/30 hover:border-clinic-primary/40 border border-clinic-border transition-all active:scale-95 group cursor-pointer shadow-2xs">
                                <div class="w-7 h-7 rounded-lg bg-clinic-primary-soft text-clinic-primary group-hover:scale-105 flex items-center justify-center border border-clinic-border transition-transform mb-1">
                                    <span class="material-symbols-outlined text-[15px]">deskphone</span>
                                </div>
                                <span class="text-[9px] font-bold text-clinic-muted block">الهاتف الثابت</span>
                                <span class="text-[10px] font-extrabold text-clinic-text block truncate font-mono mt-0.5" dir="ltr">0228120000</span>
                            </a>

                            <a href="https://wa.me/201098765432"
                               target="_blank"
                               title="مراسلة عبر واتساب"
                               class="flex flex-col items-center justify-center p-2 rounded-xl bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft/30 hover:border-clinic-primary/40 border border-clinic-border transition-all active:scale-95 group cursor-pointer shadow-2xs">
                                <div class="w-7 h-7 rounded-lg bg-clinic-primary-soft text-clinic-primary group-hover:scale-105 flex items-center justify-center border border-clinic-border transition-transform mb-1">
                                    <span class="material-symbols-outlined text-[15px]">chat</span>
                                </div>
                                <span class="text-[9px] font-bold text-clinic-muted block">واتساب العيادة</span>
                                <span class="text-[10px] font-extrabold text-clinic-text block truncate font-mono mt-0.5" dir="ltr">201098765432</span>
                            </a>
                        </div>

                        <!-- Schedule Panel -->
                        <div class="bg-clinic-bg-subtle/70 rounded-xl p-3 border border-clinic-border/60 space-y-2">
                            <div class="flex items-center justify-between text-xs pb-1.5 border-b border-clinic-border/60">
                                <span class="font-black text-clinic-text flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">schedule</span>
                                    <span>مواعيد وساعات العمل المتاحة</span>
                                </span>
                                <span class="text-[10px] font-bold text-clinic-muted">3 أيام أسبوعياً</span>
                            </div>
                            <div class="space-y-1.5 text-xs">
                                <div class="flex items-center justify-between py-1 px-1">
                                    <div class="flex items-center gap-2">
                                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary"></span>
                                        <span class="font-bold text-clinic-text text-xs">الأحد</span>
                                    </div>
                                    <span class="font-bold text-xs text-clinic-primary font-mono bg-white dark:bg-clinic-card px-2.5 py-1 rounded-lg border border-clinic-border shadow-2xs" dir="ltr">10:00 ص - 04:00 م</span>
                                </div>
                                <div class="flex items-center justify-between py-1 px-1">
                                    <div class="flex items-center gap-2">
                                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary"></span>
                                        <span class="font-bold text-clinic-text text-xs">الأربعاء</span>
                                    </div>
                                    <span class="font-bold text-xs text-clinic-primary font-mono bg-white dark:bg-clinic-card px-2.5 py-1 rounded-lg border border-clinic-border shadow-2xs" dir="ltr">10:00 ص - 04:00 م</span>
                                </div>
                                <div class="flex items-center justify-between py-1 px-1">
                                    <div class="flex items-center gap-2">
                                        <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary"></span>
                                        <span class="font-bold text-clinic-text text-xs">الجمعة</span>
                                    </div>
                                    <span class="font-bold text-xs text-clinic-primary font-mono bg-white dark:bg-clinic-card px-2.5 py-1 rounded-lg border border-clinic-border shadow-2xs" dir="ltr">04:00 م - 09:00 م</span>
                                </div>
                            </div>
                        </div>

                        <!-- Actions Grid -->
                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <button type="button"
                                    data-nav="branches"
                                    class="py-2.5 bg-clinic-primary-soft hover:bg-clinic-primary hover:text-white text-clinic-primary font-bold text-xs rounded-xl flex items-center justify-center gap-1.5 border border-clinic-primary/25 transition-all active:scale-[0.98] cursor-pointer shadow-2xs">
                                <span class="material-symbols-outlined text-[16px]">map</span>
                                <span>الخريطة والمسار</span>
                            </button>
                            <button type="button" data-nav="booking" class="py-2.5 bg-clinic-primary hover:bg-clinic-primary-hover text-white font-bold text-xs rounded-xl flex items-center justify-center gap-1.5 shadow-xs transition-all active:scale-[0.98] cursor-pointer">
                                <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
                                <span>حجز بهذا الفرع</span>
                            </button>
                        </div>
                    </div>

                    <!-- 🏢 الفرع الثالث: فرع المهندسين (4 أرقام تواصل - شبكة 2x2) -->
                    <div class="bg-clinic-card border border-clinic-border rounded-2xl p-4 shadow-sm space-y-3.5 relative overflow-hidden">
                        <div class="flex items-center justify-between border-b border-clinic-border pb-2.5">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                                    <span class="material-symbols-outlined text-[18px]">medical_services</span>
                                </div>
                                <div class="text-right">
                                    <h3 class="text-xs font-black text-clinic-text">فرع المهندسين (4 أرقام تواصل)</h3>
                                    <span class="text-[10px] text-clinic-muted">مركز القلب والقسطرة • الجيزة</span>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary text-[9px] font-bold border border-clinic-primary/20">
                                متاح للحجز
                            </span>
                        </div>

                        <!-- Address Strip -->
                        <button type="button"
                                data-nav="branches"
                                title="عرض موقع الفرع على الخريطة"
                                class="w-full flex items-center justify-between gap-2.5 bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft/30 hover:border-clinic-primary/40 p-2.5 rounded-xl border border-clinic-border transition-all active:scale-[0.99] group cursor-pointer text-right shadow-2xs">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-clinic-primary-soft text-clinic-primary group-hover:scale-105 flex items-center justify-center shrink-0 border border-clinic-border transition-transform">
                                    <span class="material-symbols-outlined text-[16px]">location_on</span>
                                </div>
                                <div class="min-w-0 text-right">
                                    <span class="text-xs font-bold text-clinic-text group-hover:text-clinic-primary transition-colors block truncate">شارع جامعة الدول العربية، المهندسين</span>
                                    <span class="text-[10px] text-clinic-muted block mt-0.5">اضغط لعرض الموقع المباشر والمسار</span>
                                </div>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted group-hover:text-clinic-primary transition-colors shrink-0">chevron_left</span>
                        </button>

                        <!-- Contact Hub (4 Contacts - 2x2 Grid) -->
                        <div class="flex flex-wrap items-stretch justify-center gap-2 text-center">
                            <a href="tel:01011122334"
                               title="اتصال: الرقم الموحد"
                               class="flex-1 min-w-[130px] max-w-[170px] flex flex-col items-center justify-center p-2 rounded-xl bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft/30 hover:border-clinic-primary/40 border border-clinic-border transition-all active:scale-95 group cursor-pointer shadow-2xs">
                                <div class="w-7 h-7 rounded-lg bg-clinic-primary-soft text-clinic-primary group-hover:scale-105 flex items-center justify-center border border-clinic-border transition-transform mb-1">
                                    <span class="material-symbols-outlined text-[15px]">call</span>
                                </div>
                                <span class="text-[9px] font-bold text-clinic-muted block">الرقم الموحد</span>
                                <span class="text-[10px] font-extrabold text-clinic-text block truncate font-mono mt-0.5" dir="ltr">01011122334</span>
                            </a>

                            <a href="tel:01244455667"
                               title="اتصال: موبايل إضافي"
                               class="flex-1 min-w-[130px] max-w-[170px] flex flex-col items-center justify-center p-2 rounded-xl bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft/30 hover:border-clinic-primary/40 border border-clinic-border transition-all active:scale-95 group cursor-pointer shadow-2xs">
                                <div class="w-7 h-7 rounded-lg bg-clinic-primary-soft text-clinic-primary group-hover:scale-105 flex items-center justify-center border border-clinic-border transition-transform mb-1">
                                    <span class="material-symbols-outlined text-[15px]">smartphone</span>
                                </div>
                                <span class="text-[9px] font-bold text-clinic-muted block">موبايل إضافي</span>
                                <span class="text-[10px] font-extrabold text-clinic-text block truncate font-mono mt-0.5" dir="ltr">01244455667</span>
                            </a>

                            <a href="tel:0237610000"
                               title="اتصال: الهاتف الثابت"
                               class="flex-1 min-w-[130px] max-w-[170px] flex flex-col items-center justify-center p-2 rounded-xl bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft/30 hover:border-clinic-primary/40 border border-clinic-border transition-all active:scale-95 group cursor-pointer shadow-2xs">
                                <div class="w-7 h-7 rounded-lg bg-clinic-primary-soft text-clinic-primary group-hover:scale-105 flex items-center justify-center border border-clinic-border transition-transform mb-1">
                                    <span class="material-symbols-outlined text-[15px]">deskphone</span>
                                </div>
                                <span class="text-[9px] font-bold text-clinic-muted block">الهاتف الثابت</span>
                                <span class="text-[10px] font-extrabold text-clinic-text block truncate font-mono mt-0.5" dir="ltr">0237610000</span>
                            </a>

                            <a href="https://wa.me/201011122334"
                               target="_blank"
                               title="مراسلة عبر واتساب"
                               class="flex-1 min-w-[130px] max-w-[170px] flex flex-col items-center justify-center p-2 rounded-xl bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft/30 hover:border-clinic-primary/40 border border-clinic-border transition-all active:scale-95 group cursor-pointer shadow-2xs">
                                <div class="w-7 h-7 rounded-lg bg-clinic-primary-soft text-clinic-primary group-hover:scale-105 flex items-center justify-center border border-clinic-border transition-transform mb-1">
                                    <span class="material-symbols-outlined text-[15px]">chat</span>
                                </div>
                                <span class="text-[9px] font-bold text-clinic-muted block">واتساب العيادة</span>
                                <span class="text-[10px] font-extrabold text-clinic-text block truncate font-mono mt-0.5" dir="ltr">201011122334</span>
                            </a>
                        </div>

                        <!-- Actions Grid -->
                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <button type="button"
                                    data-nav="branches"
                                    class="py-2.5 bg-clinic-primary-soft hover:bg-clinic-primary hover:text-white text-clinic-primary font-bold text-xs rounded-xl flex items-center justify-center gap-1.5 border border-clinic-primary/25 transition-all active:scale-[0.98] cursor-pointer shadow-2xs">
                                <span class="material-symbols-outlined text-[16px]">map</span>
                                <span>الخريطة والمسار</span>
                            </button>
                            <button type="button" data-nav="booking" class="py-2.5 bg-clinic-primary hover:bg-clinic-primary-hover text-white font-bold text-xs rounded-xl flex items-center justify-center gap-1.5 shadow-xs transition-all active:scale-[0.98] cursor-pointer">
                                <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
                                <span>حجز بهذا الفرع</span>
                            </button>
                        </div>
                    </div>

                    <!-- 🏢 الفرع الرابع: فرع الشيخ زايد (رقم واحد فقط) -->
                    <div class="bg-clinic-card border border-clinic-border rounded-2xl p-4 shadow-sm space-y-3.5 relative overflow-hidden">
                        <div class="flex items-center justify-between border-b border-clinic-border pb-2.5">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/20">
                                    <span class="material-symbols-outlined text-[18px]">local_hospital</span>
                                </div>
                                <div class="text-right">
                                    <h3 class="text-xs font-black text-clinic-text">فرع الشيخ زايد (رقم واحد فقط)</h3>
                                    <span class="text-[10px] text-clinic-muted">عيادات بيفرلي هيلز • زايد</span>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400 text-[9px] font-bold border border-emerald-200 dark:border-emerald-800">
                                مفتوح غداً
                            </span>
                        </div>

                        <!-- Address Strip -->
                        <button type="button"
                                data-nav="branches"
                                title="عرض موقع الفرع على الخريطة"
                                class="w-full flex items-center justify-between gap-2.5 bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft/30 hover:border-clinic-primary/40 p-2.5 rounded-xl border border-clinic-border transition-all active:scale-[0.99] group cursor-pointer text-right shadow-2xs">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-clinic-primary-soft text-clinic-primary group-hover:scale-105 flex items-center justify-center shrink-0 border border-clinic-border transition-transform">
                                    <span class="material-symbols-outlined text-[16px]">location_on</span>
                                </div>
                                <div class="min-w-0 text-right">
                                    <span class="text-xs font-bold text-clinic-text group-hover:text-clinic-primary transition-colors block truncate">مول النواة، بيفرلي هيلز، الشيخ زايد</span>
                                    <span class="text-[10px] text-clinic-muted block mt-0.5">اضغط لعرض الموقع المباشر والمسار</span>
                                </div>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted group-hover:text-clinic-primary transition-colors shrink-0">chevron_left</span>
                        </button>

                        <!-- Contact Hub (1 Contact Only - Centered) -->
                        <div class="flex items-stretch justify-center">
                            <a href="https://wa.me/201199887766"
                               target="_blank"
                               title="مراسلة عبر واتساب"
                               class="w-full max-w-[260px] flex flex-col items-center justify-center p-2.5 rounded-xl bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft/30 hover:border-clinic-primary/40 border border-clinic-border transition-all active:scale-95 group cursor-pointer shadow-2xs text-center">
                                <div class="w-7 h-7 rounded-lg bg-clinic-primary-soft text-clinic-primary group-hover:scale-105 flex items-center justify-center border border-clinic-border transition-transform mb-1">
                                    <span class="material-symbols-outlined text-[15px]">chat</span>
                                </div>
                                <span class="text-[9px] font-bold text-clinic-muted block">واتساب العيادة</span>
                                <span class="text-[10px] font-extrabold text-clinic-text block truncate font-mono mt-0.5" dir="ltr">201199887766</span>
                            </a>
                        </div>

                        <!-- Actions Grid -->
                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <button type="button"
                                    data-nav="branches"
                                    class="py-2.5 bg-clinic-primary-soft hover:bg-clinic-primary hover:text-white text-clinic-primary font-bold text-xs rounded-xl flex items-center justify-center gap-1.5 border border-clinic-primary/25 transition-all active:scale-[0.98] cursor-pointer shadow-2xs">
                                <span class="material-symbols-outlined text-[16px]">map</span>
                                <span>الخريطة والمسار</span>
                            </button>
                            <button type="button" data-nav="booking" class="py-2.5 bg-clinic-primary hover:bg-clinic-primary-hover text-white font-bold text-xs rounded-xl flex items-center justify-center gap-1.5 shadow-xs transition-all active:scale-[0.98] cursor-pointer">
                                <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
                                <span>حجز بهذا الفرع</span>
                            </button>
                        </div>
                    </div>

                </div>
            </section>

            <!-- 🔹 6. قنوات التواصل والاستشارات (Official Social Channels Card) -->
            <section class="bg-clinic-card border border-clinic-border rounded-3xl p-4 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                            <span class="material-symbols-outlined text-[16px]">share</span>
                        </div>
                        <h3 class="text-xs font-black text-clinic-text">قنوات التواصل والمنصات الطبية</h3>
                    </div>
                    <span class="text-[9px] font-bold text-clinic-muted">تواصل مباشر</span>
                </div>

                <div class="flex flex-col items-center gap-2.5 pt-1">
                    <!-- شبكة الأيقونات الاجتماعية الفاخرة بالألوان الرسمية -->
                    <div class="flex items-center justify-center gap-2 flex-wrap">
                        <!-- LinkedIn -->
                        <a href="javascript:void(0)" class="w-8 h-8 rounded-2xl flex items-center justify-center transition-all hover:scale-110 shadow-xs active:scale-95" style="background-color: #0A66C2;" title="LinkedIn">
                            <svg width="14" height="14" fill="#ffffff" viewBox="0 0 24 24"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/></svg>
                        </a>
                        <!-- YouTube -->
                        <a href="javascript:void(0)" class="w-8 h-8 rounded-2xl flex items-center justify-center transition-all hover:scale-110 shadow-xs active:scale-95" style="background-color: #FF0000;" title="YouTube">
                            <svg width="14" height="14" fill="#ffffff" viewBox="0 0 24 24"><path d="M10 15l5.19-3L10 9v6m11.56-7.83c.13.47.22 1.1.28 1.9.07.8.1 1.49.1 2.09L22 12c0 2.19-.16 3.8-.44 4.83-.25.9-.83 1.48-1.73 1.73-.47.13-1.33.22-2.65.28-1.3.07-2.49.1-3.59.1L12 19c-4.19 0-6.8-.16-7.83-.44-.9-.25-1.48-.83-1.73-1.73-.13-.47-.22-1.1-.28-1.9-.07-.8-.1-1.49-.1-2.09L22 12c0-2.19.16-3.8.44-4.83.25-.9.83-1.48 1.73-1.73.47-.13 1.33-.22 2.65-.28 1.3-.07 2.49-.1 3.59-.1L12 5c4.19 0 6.8.16 7.83.44.9.25 1.48.83 1.73 1.73z"/></svg>
                        </a>
                        <!-- TikTok -->
                        <a href="javascript:void(0)" class="w-8 h-8 rounded-2xl flex items-center justify-center transition-all hover:scale-110 shadow-xs active:scale-95" style="background-color: #000000;" title="TikTok">
                            <svg width="14" height="14" fill="#ffffff" viewBox="0 0 24 24"><path d="M12.53 2c.08 1.48.74 2.87 1.83 3.84A6.16 6.16 0 0 0 18.2 7.1v2.9a8.94 8.94 0 0 1-3.67-.84v6.86a6.02 6.02 0 1 1-6.02-6.02c.4 0 .78.04 1.15.12v3.08a3.02 3.02 0 1 0 1.87 2.82V2h3z"/></svg>
                        </a>
                        <!-- Instagram -->
                        <a href="javascript:void(0)" class="w-8 h-8 rounded-2xl flex items-center justify-center transition-all hover:scale-110 shadow-xs active:scale-95" style="background: linear-gradient(45deg, #F58529, #DD2A7B, #8134AF);" title="Instagram">
                            <svg width="14" height="14" fill="#ffffff" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                        </a>
                        <!-- X / Twitter -->
                        <a href="javascript:void(0)" class="w-8 h-8 rounded-2xl flex items-center justify-center transition-all hover:scale-110 shadow-xs active:scale-95" style="background-color: #000000;" title="X">
                            <svg width="12" height="12" fill="#ffffff" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        </a>
                        <!-- Facebook -->
                        <a href="javascript:void(0)" class="w-8 h-8 rounded-2xl flex items-center justify-center transition-all hover:scale-110 shadow-xs active:scale-95" style="background-color: #1877F2;" title="Facebook">
                            <svg width="14" height="14" fill="#ffffff" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        </a>
                    </div>

                    <!-- زر الموقع الإلكتروني الرسمي -->
                    <a href="javascript:void(0)" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-clinic-primary-soft text-clinic-primary hover:bg-clinic-primary hover:text-white transition-all text-[11px] font-bold border border-clinic-primary/20 shadow-2xs active:scale-95">
                        <span class="material-symbols-outlined text-[16px]">language</span>
                        <span>زيارة الموقع الإلكتروني للعيادة</span>
                    </a>
                </div>
            </section>

        </div>

        <!-- 🔹 7. الزر السفلي الثابت لحجز الموعد (Sticky Action Bar) -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border p-3 z-40 flex flex-col gap-1 shadow-lg flex-shrink-0">
            <button type="button" data-nav="booking" class="w-full bg-gradient-to-r from-clinic-primary to-blue-600 hover:from-clinic-primary-hover hover:to-blue-700 text-white text-xs font-black py-3 px-4 rounded-2xl flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/25 active:scale-95 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-[18px]">calendar_month</span>
                <span>حجز موعد كشف أو استشارة</span>
            </button>
            <p class="text-[9px] text-clinic-muted text-center font-medium">أقرب موعد متاح: <span class="font-bold text-clinic-primary">غداً 09:00 ص</span></p>
        </div>

        <!-- 🔹 8. شريط التنقل السفلي الثابت (Bottom Navigation Bar) -->
        <div class="w-full bg-clinic-card border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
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

        <!-- 🔹 9. نافذة تفاصيل الخدمة التخصصية (Spacious & Expandable Service Modal) -->
        <div id="service-modal" 
             class="absolute inset-0 z-50 flex items-end justify-center pointer-events-none opacity-0 overflow-hidden transition-opacity duration-300"
             role="dialog"
             aria-modal="true">
            <div id="service-modal-backdrop" class="absolute inset-0 bg-slate-950/70 backdrop-blur-xs transition-opacity duration-300 cursor-pointer"></div>
            <div id="service-modal-sheet" 
                 class="relative w-full bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 shadow-[0_-15px_40px_rgba(0,0,0,0.35)] transform transition-all duration-300 ease-out translate-y-full max-h-[90%] overflow-y-auto pointer-events-auto space-y-4 hide-scrollbar">
                <div class="w-14 h-1.5 bg-clinic-border/80 hover:bg-clinic-primary rounded-full mx-auto mb-2 cursor-pointer transition-colors" id="service-modal-handle"></div>
                <div class="flex items-start justify-between gap-3 border-b border-clinic-border pb-3.5">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-12 h-12 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/25 shrink-0 shadow-2xs">
                            <span class="material-symbols-outlined text-[24px]">monitor_heart</span>
                        </div>
                        <div class="min-w-0 text-right">
                            <h3 class="text-sm font-black text-clinic-text leading-snug">استشارة قلبية شاملة وفحص سريري</h3>
                            <span class="text-xs text-clinic-muted font-medium block mt-0.5">تشخيص متكامل وخطة علاجية مخصصة</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button id="service-modal-expand-btn" 
                                type="button" 
                                title="تكبير / توسيع النافذة" 
                                class="w-8 h-8 rounded-full bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft text-clinic-muted hover:text-clinic-primary flex items-center justify-center border border-clinic-border shadow-2xs transition-all active:scale-95 cursor-pointer">
                            <span id="service-modal-expand-icon" class="material-symbols-outlined text-[16px]">open_in_full</span>
                        </button>
                        <button id="service-modal-close-btn" 
                                type="button" 
                                aria-label="إغلاق" 
                                class="w-8 h-8 rounded-full bg-white dark:bg-clinic-card hover:bg-clinic-primary-soft text-clinic-muted hover:text-clinic-primary flex items-center justify-center border border-clinic-border shadow-2xs transition-all active:scale-95 cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">close</span>
                        </button>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="flex items-center gap-3 bg-white dark:bg-clinic-card p-3 rounded-2xl border border-clinic-border shadow-2xs">
                        <div class="w-9 h-9 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-border">
                            <span class="material-symbols-outlined text-[18px]">timer</span>
                        </div>
                        <div class="min-w-0 text-right">
                            <span class="text-[10px] text-clinic-muted block leading-tight font-medium">المدة التقديرية</span>
                            <span class="font-black text-xs text-clinic-text block mt-0.5">25 دقيقة</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 bg-white dark:bg-clinic-card p-3 rounded-2xl border border-clinic-border shadow-2xs">
                        <div class="w-9 h-9 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-border">
                            <span class="material-symbols-outlined text-[18px]">payments</span>
                        </div>
                        <div class="min-w-0 text-right">
                            <span class="text-[10px] text-clinic-muted block leading-tight font-medium">التكلفة المتوقعة</span>
                            <span class="font-black text-xs text-clinic-primary block font-mono mt-0.5">450 ج.م</span>
                        </div>
                    </div>
                </div>
                <div class="space-y-1.5 text-right">
                    <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary">info</span>
                        <span>عن الفحص والإجراء الطبي</span>
                    </h4>
                    <p class="text-xs text-clinic-text/80 leading-relaxed font-medium bg-white dark:bg-clinic-card p-3.5 rounded-2xl border border-clinic-border shadow-2xs text-right">
                        جلسة استشارية إكلينيكية متكاملة تشمل الفحص السريري الدقيق للقلب وسماع الأصوات الصمامية وقياس الضغط، مع مراجعة شاملة للتاريخ المرضي والتحاليل وبناء خطة علاجية مخصصة.
                    </p>
                </div>
                <div class="space-y-1.5 text-right">
                    <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-amber-500">assignment_turned_in</span>
                        <span>تعليمات وتحضيرات ما قبل الفحص</span>
                    </h4>
                    <div class="bg-amber-500/5 dark:bg-amber-950/20 border border-amber-500/20 rounded-2xl p-3.5 space-y-2">
                        <ul class="space-y-2 text-xs text-clinic-text/90 font-medium">
                            <li class="flex items-start gap-2 leading-relaxed text-xs text-clinic-text/90 font-medium text-right">
                                <span class="material-symbols-outlined text-[16px] text-amber-500 shrink-0 mt-0.5">check_circle</span>
                                <span>إحضار كافة الفحوصات والتحاليل الطبية والتقارير السابقة إن وجدت.</span>
                            </li>
                            <li class="flex items-start gap-2 leading-relaxed text-xs text-clinic-text/90 font-medium text-right">
                                <span class="material-symbols-outlined text-[16px] text-amber-500 shrink-0 mt-0.5">check_circle</span>
                                <span>إحضار قائمة بجميع الأدوية الحالية مع جرعاتها اليومية.</span>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="pt-1">
                    <button type="button" data-nav="booking" class="w-full bg-gradient-to-r from-clinic-primary to-blue-600 hover:from-clinic-primary-hover hover:to-blue-700 text-white font-black py-3.5 px-4 rounded-2xl flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/20 active:scale-[0.98] transition-all text-xs cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">calendar_add_on</span>
                        <span>حجز موعد لهذه الخدمة الآن</span>
                    </button>
                    <p class="text-[9px] text-clinic-muted text-center font-medium mt-1">تأكيد فوري للحجز المباشر بالعيادة</p>
                </div>
            </div>
        </div>

    </div>
    `;
};
