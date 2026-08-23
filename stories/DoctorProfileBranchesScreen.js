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
            <div class="bg-gradient-to-b from-clinic-card via-clinic-card to-clinic-bg border border-clinic-border/70 rounded-3xl p-4.5 relative overflow-hidden shadow-sm space-y-3.5">
                <!-- خلفيات ضوئية ناعمة -->
                <div class="absolute -top-10 -right-10 w-36 h-36 bg-clinic-primary/10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-10 -left-10 w-32 h-32 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>

                <div class="relative z-10 flex flex-col items-center text-center space-y-2.5">
                    <!-- صورة الطبيب الدائرية الأنيقة بحجم منضبط ومثالي -->
                    <div class="relative group flex-shrink-0">
                        <div class="w-24 h-24 rounded-full p-1 bg-gradient-to-tr from-clinic-primary via-blue-500 to-indigo-500 shadow-md flex items-center justify-center">
                            <div class="w-full h-full rounded-full overflow-hidden border-2 border-clinic-card bg-clinic-bg">
                                <img src="${doctorAvatar}" alt="${doctorName}" class="w-full h-full object-cover rounded-full" />
                            </div>
                        </div>
                        <span class="absolute bottom-0 right-0 px-2 py-0.5 rounded-full bg-clinic-primary text-white text-[9px] font-black border-2 border-clinic-card shadow-xs flex items-center gap-0.5">
                            <span class="material-symbols-outlined text-[11px]">verified</span>
                            <span>موثق</span>
                        </span>
                    </div>

                    <!-- اسم وتخصص الطبيب -->
                    <div class="space-y-0.5">
                        <h2 class="text-lg font-black text-clinic-text tracking-tight">${doctorName}</h2>
                        <p class="text-xs font-bold text-clinic-primary">${doctorTitle}</p>
                    </div>

                    <!-- شارات البورد والاعتمادات الطبية الفاخرة -->
                    <div class="flex items-center gap-1.5 justify-center flex-wrap">
                        <span data-nav="credentials" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary text-[10px] font-extrabold border border-clinic-primary/20 shadow-2xs cursor-pointer hover:bg-clinic-primary hover:text-white transition-all">
                            <span class="material-symbols-outlined text-[12px]">workspace_premium</span>
                            البورد الأمريكي
                        </span>
                        <span data-nav="credentials" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary text-[10px] font-extrabold border border-clinic-primary/20 shadow-2xs cursor-pointer hover:bg-clinic-primary hover:text-white transition-all">
                            <span class="material-symbols-outlined text-[12px]">school</span>
                            زمالة طب القلب
                        </span>
                    </div>

                    <!-- شريط الإحصائيات السريعة -->
                    <div class="grid grid-cols-3 gap-2 w-full pt-2 border-t border-clinic-border/60">
                        <div class="bg-clinic-bg-subtle/80 rounded-xl p-2 border border-clinic-border/50 text-center flex flex-col items-center justify-center">
                            <span class="text-xs font-black text-clinic-text font-mono">${experience}</span>
                            <span class="text-[9px] font-bold text-clinic-muted mt-0.5">سنوات خبرة</span>
                        </div>
                        <div data-nav="credentials" class="bg-clinic-bg-subtle/80 rounded-xl p-2 border border-clinic-border/50 text-center flex flex-col items-center justify-center cursor-pointer hover:border-clinic-primary transition-all">
                            <div class="flex items-center gap-0.5 text-clinic-primary">
                                <span class="material-symbols-outlined text-[14px]">verified</span>
                                <span class="text-xs font-black font-mono">استشاري</span>
                            </div>
                            <span class="text-[9px] font-bold text-clinic-muted mt-0.5">بورد معتمد</span>
                        </div>
                        <div class="bg-clinic-bg-subtle/80 rounded-xl p-2 border border-clinic-border/50 text-center flex flex-col items-center justify-center">
                            <span class="text-xs font-black text-clinic-text font-mono">${cases}</span>
                            <span class="text-[9px] font-bold text-clinic-muted mt-0.5">حالة ناجحة</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 🔹 3. كارت النبذة الطبية الاحترافي (About Doctor Bio Card) -->
            <section class="bg-clinic-card border border-clinic-border rounded-3xl p-4 shadow-xs space-y-2.5 relative overflow-hidden">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                            <span class="material-symbols-outlined text-[16px]">medical_information</span>
                        </div>
                        <h3 class="text-xs font-black text-clinic-text">نبذة عن الطبيب</h3>
                    </div>
                    <span class="text-[9px] font-bold text-clinic-muted px-2 py-0.5 rounded-full bg-clinic-bg-subtle border border-clinic-border/50">سيرة مهنية</span>
                </div>

                <p class="text-[11px] text-clinic-muted leading-relaxed text-justify font-medium">
                    ${bio}
                </p>
            </section>

            <!-- 🔹 4. الخدمات التخصصية والفحوصات (Specialized Medical Services) -->
            <section class="space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                            <span class="material-symbols-outlined text-[16px]">stethoscope</span>
                        </div>
                        <h3 class="text-xs font-black text-clinic-text">الخدمات التخصصية والفحوصات</h3>
                    </div>
                    <button type="button" data-nav="services" class="text-[10px] font-bold text-clinic-primary hover:underline">عرض الكل</button>
                </div>

                <div class="space-y-2">
                    <!-- خدمة 1: رسم القلب -->
                    <div data-nav="services" class="bg-clinic-card hover:bg-clinic-bg-subtle border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3 flex items-center justify-between shadow-2xs transition-all group cursor-pointer active:scale-[0.99]">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                                <span class="material-symbols-outlined text-[18px]">ecg_heart</span>
                            </div>
                            <div class="text-right">
                                <h4 class="text-xs font-black text-clinic-text group-hover:text-clinic-primary transition-colors">تخطيط القلب الرقمي (ECG)</h4>
                                <p class="text-[10px] text-clinic-muted mt-0.5">فحص دقيق لكهرباء ونبضات القلب الفورية</p>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted group-hover:text-clinic-primary transition-colors">chevron_left</span>
                    </div>

                    <!-- خدمة 2: اختبار المجهود -->
                    <div data-nav="services" class="bg-clinic-card hover:bg-clinic-bg-subtle border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3 flex items-center justify-between shadow-2xs transition-all group cursor-pointer active:scale-[0.99]">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                                <span class="material-symbols-outlined text-[18px]">directions_run</span>
                            </div>
                            <div class="text-right">
                                <h4 class="text-xs font-black text-clinic-text group-hover:text-clinic-primary transition-colors">اختبار المجهود وسريان الشرايين</h4>
                                <p class="text-[10px] text-clinic-muted mt-0.5">تقييم أداء القلب والشرايين أثناء الجهد</p>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted group-hover:text-clinic-primary transition-colors">chevron_left</span>
                    </div>

                    <!-- خدمة 3: استشارة قلبية شاملة -->
                    <div data-nav="booking" class="bg-clinic-card hover:bg-clinic-bg-subtle border border-clinic-border hover:border-clinic-primary/40 rounded-2xl p-3 flex items-center justify-between shadow-2xs transition-all group cursor-pointer active:scale-[0.99]">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                                <span class="material-symbols-outlined text-[18px]">health_and_safety</span>
                            </div>
                            <div class="text-right">
                                <h4 class="text-xs font-black text-clinic-text group-hover:text-clinic-primary transition-colors">استشارة قلبية شاملة وفحص سريري</h4>
                                <p class="text-[10px] text-clinic-muted mt-0.5">تشخيص متكامل وخطة علاجية مخصصة</p>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted group-hover:text-clinic-primary transition-colors">chevron_left</span>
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
                    
                    <!-- 🏢 الفرع الأول: فرع العليا (Main Branch) -->
                    <div class="bg-clinic-card border border-clinic-border rounded-3xl p-4 shadow-xs space-y-3 relative overflow-hidden">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-clinic-success animate-pulse"></span>
                                <h4 class="text-xs font-black text-clinic-text">فرع المعادي (الرئيسي)</h4>
                            </div>
                            <span class="text-[9px] font-extrabold px-2 py-0.5 rounded-full bg-clinic-success-light text-clinic-success border border-clinic-success/20">مفتوح اليوم</span>
                        </div>

                        <!-- قائمة بيانات التواصل والعنوان -->
                        <div class="space-y-2 text-xs bg-clinic-bg-subtle/60 rounded-2xl p-2.5 border border-clinic-border/50">
                            <div class="flex items-center gap-2 justify-end">
                                <span class="text-[10px] text-clinic-muted font-medium">شارع النصر، المعادي، القاهرة</span>
                                <div class="w-5 h-5 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[13px]">location_on</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 justify-end">
                                <span class="text-[10px] text-clinic-text font-bold font-mono" dir="ltr">01012345678</span>
                                <div class="w-5 h-5 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[13px]">call</span>
                                </div>
                            </div>
                        </div>

                        <!-- أزرار الإجراء السريع للفرع -->
                        <div class="grid grid-cols-3 gap-1.5">
                            <button type="button" data-nav="branches" class="py-1.5 px-2 rounded-xl bg-clinic-card hover:bg-clinic-primary-soft border border-clinic-border hover:border-clinic-primary/30 text-clinic-text hover:text-clinic-primary text-[10px] font-bold flex items-center justify-center gap-1 transition-all shadow-2xs cursor-pointer">
                                <span class="material-symbols-outlined text-[14px] text-clinic-primary">map</span>
                                <span>الخريطة</span>
                            </button>
                            <button type="button" class="py-1.5 px-2 rounded-xl bg-clinic-card hover:bg-clinic-primary-soft border border-clinic-border hover:border-clinic-primary/30 text-clinic-text hover:text-clinic-primary text-[10px] font-bold flex items-center justify-center gap-1 transition-all shadow-2xs cursor-pointer">
                                <span class="material-symbols-outlined text-[14px] text-clinic-primary">call</span>
                                <span>اتصال</span>
                            </button>
                            <button type="button" class="py-1.5 px-2 rounded-xl bg-clinic-card hover:bg-clinic-success-light border border-clinic-border hover:border-clinic-success/30 text-clinic-text hover:text-clinic-success text-[10px] font-bold flex items-center justify-center gap-1 transition-all shadow-2xs cursor-pointer">
                                <span class="material-symbols-outlined text-[14px] text-clinic-success">chat</span>
                                <span>واتساب</span>
                            </button>
                        </div>

                        <!-- جدول المواعيد التفصيلي للفرع -->
                        <div class="border-t border-clinic-border/60 pt-2.5 space-y-1.5">
                            <div class="flex items-center justify-between text-[10px]">
                                <div class="flex items-center gap-1 font-bold text-clinic-primary">
                                    <span class="material-symbols-outlined text-[14px]">schedule</span>
                                    <span>أوقات العمل المتاحة</span>
                                </div>
                                <span class="text-[9px] text-clinic-muted font-medium">3 أيام أسبوعياً</span>
                            </div>

                            <div class="space-y-1">
                                <div class="bg-clinic-bg-subtle/80 rounded-xl px-2.5 py-1.5 flex items-center justify-between text-xs border border-clinic-border/40">
                                    <span class="px-2 py-0.5 rounded-lg bg-clinic-primary-soft text-clinic-primary font-bold text-[9px]" dir="ltr">09:00 ص - 03:00 م</span>
                                    <span class="font-bold text-clinic-text text-[10px]">السبت</span>
                                </div>
                                <div class="bg-clinic-bg-subtle/80 rounded-xl px-2.5 py-1.5 flex items-center justify-between text-xs border border-clinic-border/40">
                                    <span class="px-2 py-0.5 rounded-lg bg-clinic-primary-soft text-clinic-primary font-bold text-[9px]" dir="ltr">10:00 ص - 05:00 م</span>
                                    <span class="font-bold text-clinic-text text-[10px]">الثلاثاء</span>
                                </div>
                                <div class="bg-clinic-bg-subtle/80 rounded-xl px-2.5 py-1.5 flex items-center justify-between text-xs border border-clinic-border/40">
                                    <span class="px-2 py-0.5 rounded-lg bg-clinic-primary-soft text-clinic-primary font-bold text-[9px]" dir="ltr">05:00 م - 10:00 م</span>
                                    <span class="font-bold text-clinic-text text-[10px]">الخميس</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 🏢 الفرع الثاني: فرع التجمع الخامس -->
                    <div class="bg-clinic-card border border-clinic-border rounded-3xl p-4 shadow-xs space-y-3 relative overflow-hidden">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                <h4 class="text-xs font-black text-clinic-text">فرع التجمع الخامس</h4>
                            </div>
                            <span class="text-[9px] font-extrabold px-2 py-0.5 rounded-full bg-clinic-primary-soft text-clinic-primary border border-clinic-primary/20">فرع تخصصي</span>
                        </div>

                        <!-- بيانات التواصل -->
                        <div class="space-y-2 text-xs bg-clinic-bg-subtle/60 rounded-2xl p-2.5 border border-clinic-border/50">
                            <div class="flex items-center gap-2 justify-end">
                                <span class="text-[10px] text-clinic-muted font-medium">مجمع التسعين الطبي، التجمع الخامس</span>
                                <div class="w-5 h-5 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[13px]">location_on</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 justify-end">
                                <span class="text-[10px] text-clinic-text font-bold font-mono" dir="ltr">01098765432</span>
                                <div class="w-5 h-5 rounded-full bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[13px]">call</span>
                                </div>
                            </div>
                        </div>

                        <!-- جدول المواعيد -->
                        <div class="border-t border-clinic-border/60 pt-2.5 space-y-1.5">
                            <div class="flex items-center justify-between text-[10px]">
                                <div class="flex items-center gap-1 font-bold text-clinic-primary">
                                    <span class="material-symbols-outlined text-[14px]">schedule</span>
                                    <span>أوقات العمل المتاحة</span>
                                </div>
                                <span class="text-[9px] text-clinic-muted font-medium">3 أيام أسبوعياً</span>
                            </div>

                            <div class="space-y-1">
                                <div class="bg-clinic-bg-subtle/80 rounded-xl px-2.5 py-1.5 flex items-center justify-between text-xs border border-clinic-border/40">
                                    <span class="px-2 py-0.5 rounded-lg bg-clinic-primary-soft text-clinic-primary font-bold text-[9px]" dir="ltr">10:00 ص - 04:00 م</span>
                                    <span class="font-bold text-clinic-text text-[10px]">الأحد</span>
                                </div>
                                <div class="bg-clinic-bg-subtle/80 rounded-xl px-2.5 py-1.5 flex items-center justify-between text-xs border border-clinic-border/40">
                                    <span class="px-2 py-0.5 rounded-lg bg-clinic-primary-soft text-clinic-primary font-bold text-[9px]" dir="ltr">10:00 ص - 04:00 م</span>
                                    <span class="font-bold text-clinic-text text-[10px]">الأربعاء</span>
                                </div>
                                <div class="bg-clinic-bg-subtle/80 rounded-xl px-2.5 py-1.5 flex items-center justify-between text-xs border border-clinic-border/40">
                                    <span class="px-2 py-0.5 rounded-lg bg-clinic-primary-soft text-clinic-primary font-bold text-[9px]" dir="ltr">04:00 م - 09:00 م</span>
                                    <span class="font-bold text-clinic-text text-[10px]">الجمعة</span>
                                </div>
                            </div>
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

    </div>
    `;
};
