/**
 * 🏥 HomeScreen Component for Storybook (Exact Mirror of Project Codebase)
 * نسخة مطابقة تماماً لشاشة الهوم الموجودة في كود المشروع للبدء في التعديل خطوة بخطوة
 */
export const createHomeScreen = ({
    doctorName = 'د. أحمد خليل',
    doctorTitle = 'استشاري أمراض القلب والأوعية الدموية',
    doctorAvatar = 'https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=300&auto=format&fit=crop&q=80',
    patientName = 'محمد عبد الله',
    patientFileNo = '#8472',
    currentBranch = 'فرع المعادي حتى 9:00 م',
    bp = '120/80',
    hr = '74 bpm',
    prescriptionsCount = '2 علاج نشط',
    upcomingDate = '19',
    upcomingMonth = 'أكتوبر',
    upcomingType = 'كشف استشاري ومتابعة القلب',
    upcomingDoctor = 'كشف حضوري بالعيادة',
    upcomingTime = 'الخميس 04:30 م',
    upcomingBranch = 'فرع المعادي',
    upcomingPrep = 'يرجى إحضار شريط الدواء الحالي ورسم القلب الأخير للكشف',
    tipTitle = 'أهمية قياس الضغط في أوقات الراحة',
    tipText = 'يُفضل دائماً أخذ قراءة ضغط الدم في الصباح بعد الاستيقاظ بربع ساعة، وتدوينها في سجلك الطبي بالتطبيق لمراجعتها معاً في كشفك القادم.'
} = {}) => {
    return `
    <!-- 📱 Real Mobile Simulator Frame -->
    <div class="relative w-[390px] h-[844px] bg-clinic-bg rounded-[44px] shadow-[0_25px_70px_rgba(0,0,0,0.4)] border-[10px] border-slate-800 flex flex-col overflow-hidden text-clinic-text font-cairo select-none">
        
        <!-- 🔹 1. Clean Doctor Profile Top Header (الأزرق النيلي الملكي والثروة البصرية بدون أي رمادي باهت) -->
        <!-- 🔹 1. Clean Doctor Profile Top Header (مرتبط بنظام التوكنز والثيمات الديناميكية 100%) -->
        <header class="bg-clinic-card sticky top-0 z-40 border-b border-clinic-border transition-colors shadow-xs w-full flex-shrink-0 px-3 py-2.5">
            <div class="flex items-center justify-between gap-2 w-full">
                
                <!-- 🔹 الجهة اليمنى: كبسولة الطبيب مع زر التبديل الصريح (Doctor Card & Direct Switcher) -->
                <div data-nav="workspaces" role="button" title="اضغط لتبديل الطبيب أو العيادة" class="flex items-center gap-2 min-w-0 flex-1 hover:bg-clinic-bg-subtle p-1 rounded-2xl transition-all cursor-pointer group active:scale-95">
                    <!-- الصورة الدائرية للدكتور مع مؤشر الحالة -->
                    <div class="relative flex-shrink-0">
                        <div class="w-10 h-10 rounded-full overflow-hidden border-2 border-clinic-primary shadow-xs">
                            <img alt="${doctorName}" class="w-full h-full object-cover rounded-full" src="${doctorAvatar}" />
                        </div>
                        <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-clinic-success ring-2 ring-clinic-card flex items-center justify-center shadow-xs" title="متواجد بالعيادة">
                            <span class="w-1 h-1 rounded-full bg-white animate-ping"></span>
                        </span>
                    </div>

                    <!-- اسم الدكتور وتخصصه + زر التبديل الواضح -->
                    <div class="flex flex-col items-start min-w-0 flex-1">
                        <div class="flex items-center gap-1 max-w-full">
                            <h1 id="clinic-name" class="text-xs font-black text-clinic-text tracking-tight truncate">${doctorName}</h1>
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary group-hover:rotate-180 transition-transform duration-200 shrink-0">expand_more</span>
                        </div>
                        <span class="text-[9px] font-bold text-clinic-primary flex items-center gap-0.5 mt-0.5">
                            <span class="material-symbols-outlined text-[11px]">swap_horiz</span>
                            <span>تبديل الطبيب</span>
                        </span>
                    </div>
                </div>

                <!-- 🔹 الجهة اليسرى: أزرار الإجراءات السريعة المصغرة والمضبوطة (Fixed Dimensions) -->
                <div class="flex items-center gap-1 flex-shrink-0">
                    <!-- زر مسح QR كود لإضافة طبيب/عيادة جديدة (Scan Doctor QR Button) -->
                    <button type="button" data-nav="scan_workspace_qr" title="مسح كود عيادة/طبيب جديد (QR)" class="w-8 h-8 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-2xs cursor-pointer group">
                        <span class="material-symbols-outlined text-[17px] transition-transform group-hover:scale-110">qr_code_scanner</span>
                    </button>

                    <!-- زر تبديل الوضع الليلي (Dark Mode Button) -->
                    <button id="theme-toggle-btn" title="تبديل الوضع الليلي" class="w-8 h-8 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-2xs cursor-pointer">
                        <span class="material-symbols-outlined text-[17px] transition-transform duration-300" id="theme-icon">dark_mode</span>
                    </button>

                    <!-- زر الهامبرجر منيو الموحد المطابق لزر الدارك (Matching Hamburger Button) -->
                    <button id="hamburger-menu-btn" title="القائمة الرئيسية" class="w-8 h-8 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-2xs group cursor-pointer">
                        <span class="material-symbols-outlined text-[18px] transition-transform group-hover:scale-110">menu</span>
                    </button>
                </div>

            </div>
        </header>

        <!-- 🔹 محتوى الشاشة القابل للتمرير -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-20 text-right">

            <!-- 🔹 كبسولة التبديل السريع بين العيادات والأطباء (Quick Doctor Switcher Pill) -->
            <div data-nav="workspaces" role="button" class="w-full bg-clinic-card hover:bg-clinic-primary/[0.04] border border-clinic-border hover:border-clinic-primary/30 rounded-2xl p-2.5 px-3 flex items-center justify-between shadow-2xs cursor-pointer group transition-all">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-7 h-7 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[16px]">hub</span>
                    </span>
                    <div class="text-right min-w-0">
                        <div class="flex items-center gap-1">
                            <span class="text-[11px] font-bold text-clinic-text">العيادة الحالية:</span>
                            <span class="text-[11px] font-black text-clinic-primary truncate">${doctorName}</span>
                        </div>
                        <span class="text-[9px] text-clinic-muted">لديك 3 عيادات مسجلة • اضغط للتبديل</span>
                    </div>
                </div>
                <div class="flex items-center gap-1 text-[10px] font-black text-clinic-primary bg-clinic-primary-light px-2 py-1 rounded-lg shrink-0 group-hover:bg-clinic-primary group-hover:text-white transition-all">
                    <span>تبديل</span>
                    <span class="material-symbols-outlined text-[13px]">swap_horiz</span>
                </div>
            </div>

            <!-- 🔹 3. بطاقة ملف المريض الصحي الشخصي لدى د. أحمد (Patient Health Cockpit) -->
            <section class="mesh-gradient text-white rounded-3xl p-5 relative overflow-hidden shadow-lg border border-white/15 space-y-4">
                <!-- خلفية زخرفية ناعمة لخط النبض -->
                <div class="absolute inset-0 opacity-10 bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDgwIDQwIj48cGF0aCBkPSJNMCAyMEgxNUwyMCA1TDI1IDM1TDMwIDE1TDM1IDI1TDQwIDIwSDgwIiBmaWxsPSJub25lIiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PC9zdmc+')] bg-[length:80px_40px] pointer-events-none"></div>
                
                <div class="relative z-10 space-y-3.5">
                    <!-- رأس الكارت: الترحيب والملف الطبي -->
                    <div class="flex justify-between items-start">
                        <div class="space-y-1">
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-bold text-white/95 border border-white/20 shadow-2xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                <span>ملف طبي نشط • ${patientFileNo}</span>
                            </div>
                            <h2 id="patient-greeting" class="text-base font-black text-white tracking-tight">أهلاً بك، ${patientName} 👋</h2>
                        </div>
                        <div class="w-10 h-10 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center text-white shrink-0 shadow-xs">
                            <span class="material-symbols-outlined text-[22px] animate-pulse-subtle">ecg_heart</span>
                        </div>
                    </div>

                    <!-- الملخص الطبي المريح للمريض -->
                    <div class="bg-black/15 rounded-2xl p-2.5 border border-white/10 flex items-center gap-2.5 text-xs text-white/95">
                        <span class="material-symbols-outlined text-emerald-300 text-[20px] shrink-0">verified</span>
                        <p id="patient-status-summary" class="text-[11px] font-medium leading-relaxed">
                            خطة علاجك مستقرة وممتازة. موعد استشارتك القادم بعد 3 أيام في فرع المعادي.
                        </p>
                    </div>
                    
                    <!-- القياسات الحيوية الثلاثة (Spacious Precision Vitals Chips) -->
                    <div class="grid grid-cols-3 gap-2.5 pt-0.5">
                        <!-- 1. ضغط الدم -->
                        <div data-nav="tracker" role="button" class="bg-white/10 hover:bg-white/20 transition-all rounded-2xl p-2.5 border border-white/15 text-center flex flex-col items-center justify-between gap-1 shadow-2xs cursor-pointer active:scale-95">
                            <div class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-sky-200">
                                <span class="material-symbols-outlined text-[15px]">speed</span>
                            </div>
                            <span class="text-[10px] text-white/80 font-bold whitespace-nowrap">ضغط الدم</span>
                            <span id="vital-bp" class="text-sm font-black text-white tracking-tight" dir="ltr">${bp}</span>
                            <span class="text-[9px] text-emerald-300 font-bold px-2 py-0.5 rounded-full bg-emerald-500/25 whitespace-nowrap">طبيعي</span>
                        </div>

                        <!-- 2. النبض -->
                        <div data-nav="tracker" role="button" class="bg-white/10 hover:bg-white/20 transition-all rounded-2xl p-2.5 border border-white/15 text-center flex flex-col items-center justify-between gap-1 shadow-2xs cursor-pointer active:scale-95">
                            <div class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-rose-200">
                                <span class="material-symbols-outlined text-[15px]">favorite</span>
                            </div>
                            <span class="text-[10px] text-white/80 font-bold whitespace-nowrap">معدل النبض</span>
                            <span id="vital-hr" class="text-sm font-black text-white tracking-tight" dir="ltr">${hr}</span>
                            <span class="text-[9px] text-sky-200 font-bold px-2 py-0.5 rounded-full bg-sky-500/25 whitespace-nowrap">منتظم</span>
                        </div>

                        <!-- 3. الأدوية -->
                        <div data-nav="prescriptions" role="button" class="bg-white/10 hover:bg-white/20 transition-all rounded-2xl p-2.5 border border-white/15 text-center flex flex-col items-center justify-between gap-1 shadow-2xs cursor-pointer active:scale-95">
                            <div class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-amber-200">
                                <span class="material-symbols-outlined text-[15px]">prescriptions</span>
                            </div>
                            <span class="text-[10px] text-white/80 font-bold whitespace-nowrap">الأدوية</span>
                            <span id="vital-rx" class="text-sm font-black text-white tracking-tight">${prescriptionsCount}</span>
                            <span class="text-[9px] text-amber-200 font-bold px-2 py-0.5 rounded-full bg-amber-500/25 whitespace-nowrap">نشطة</span>
                        </div>
                    </div>

                    <!-- أسفل البطاقة: زر الإجراء السريع وحالة المتابعة -->
                    <div class="pt-2 flex items-center justify-between border-t border-white/15 gap-2">
                        <button type="button" data-nav="prescriptions" class="bg-white hover:bg-white/90 text-clinic-primary font-black px-4 py-2 rounded-xl text-xs flex items-center gap-1.5 shadow-sm active:scale-95 transition-all whitespace-nowrap shrink-0 cursor-pointer">
                            <span>الروشتات والتحاليل</span>
                            <span class="material-symbols-outlined text-[15px]">arrow_back</span>
                        </button>
                        <div class="flex items-center gap-1.5 text-[10px] text-white/95 font-bold whitespace-nowrap">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 shadow-[0_0_8px_#34d399] shrink-0"></span>
                            <span>متابعة مجانية سارية</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 🔹 4. الخدمات الطبية المباشرة لعيادة د. أحمد (Direct Clinical Services) -->
            <section class="space-y-3">
                <div class="flex justify-between items-center px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">medical_services</span>
                        <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">خدمات عيادة ${doctorName}</h2>
                    </div>
                    <span class="text-[10px] text-clinic-muted font-bold">حجز ومتابعة فورية</span>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <!-- 1. حجز كشف بالعيادة (In-Clinic Booking) -->
                    <a href="javascript:void(0)" data-nav="booking" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-clinic-primary/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-clinic-primary-light text-clinic-primary group-hover:bg-clinic-primary group-hover:text-white transition-all flex items-center justify-center border border-clinic-primary/15 shadow-2xs">
                                <span class="material-symbols-outlined text-[22px]">calendar_add_on</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-clinic-primary-light text-clinic-primary text-[9px] font-bold border border-clinic-primary/15">
                                متاح اليوم
                            </span>
                        </div>
                        <div>
                            <span class="text-xs text-clinic-text font-bold block group-hover:text-clinic-primary transition-colors">حجز كشف عيادة</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">المعادي • التجمع الخامس</span>
                        </div>
                    </a>

                    <!-- 2. استشارة فيديو عن بعد (Online Video Consultation) -->
                    <a href="javascript:void(0)" data-nav="video_waiting_room" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-emerald-500/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 group-hover:bg-emerald-500 group-hover:text-white transition-all flex items-center justify-center border border-emerald-500/15 shadow-2xs">
                                <span class="material-symbols-outlined text-[22px]">video_camera_front</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-300 text-[9px] font-bold flex items-center gap-1 border border-emerald-500/15">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                كشف أونلاين
                            </span>
                        </div>
                        <div>
                            <span class="text-xs text-clinic-text font-bold block group-hover:text-emerald-600 transition-colors">استشارة فيديو أونلاين</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">مكالمة مرئية مع الطبيب</span>
                        </div>
                    </a>

                    <!-- 3. روشتاتي الطبية (Prescriptions) -->
                    <a href="javascript:void(0)" data-nav="prescriptions" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-indigo-500/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 group-hover:bg-indigo-600 group-hover:text-white transition-all flex items-center justify-center border border-indigo-500/15 shadow-2xs">
                                <span class="material-symbols-outlined text-[22px]">prescriptions</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-indigo-500/10 text-indigo-600 dark:text-indigo-300 text-[9px] font-bold border border-indigo-500/15">
                                2 دواء نشط
                            </span>
                        </div>
                        <div>
                            <span class="text-xs text-clinic-text font-bold block group-hover:text-indigo-600 transition-colors">روشتاتي الطبية</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">مواعيد وتنبيهات الجرعات</span>
                        </div>
                    </a>

                    <!-- 4. إرسال الفحوصات والتحاليل (Send Tests & Reports) -->
                    <a href="javascript:void(0)" data-nav="reports" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-amber-500/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 group-hover:bg-amber-600 group-hover:text-white transition-all flex items-center justify-center border border-amber-500/15 shadow-2xs">
                                <span class="material-symbols-outlined text-[22px]">biotech</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-600 dark:text-amber-300 text-[9px] font-bold border border-amber-500/15">
                                مراجعة الطبيب
                            </span>
                        </div>
                        <div>
                            <span class="text-xs text-clinic-text font-bold block group-hover:text-amber-600 transition-colors">إرسال الفحوصات</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">رفع التحاليل لمراجعة العيادة</span>
                        </div>
                    </a>

                    <!-- 5. قائمة الانتظار الذكية (Smart VIP Waitlist - Full Width) -->
                    <a href="javascript:void(0)" data-nav="waitlist" class="bg-gradient-to-l from-amber-500/10 via-clinic-card to-clinic-card rounded-2xl p-3.5 flex items-center justify-between border border-amber-500/25 hover:border-amber-500/50 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm col-span-2 group active:scale-98">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-2xl bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-500/25 shadow-2xs group-hover:scale-105 transition-transform">
                                <span class="material-symbols-outlined text-[22px]">hourglass_top</span>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-clinic-text font-bold">قائمة الانتظار الذكية</span>
                                    <span class="px-1.5 py-0.2 rounded-md bg-amber-500/20 text-amber-700 dark:text-amber-300 text-[8px] font-bold uppercase tracking-wider">ميزة ذكية</span>
                                </div>
                                <p class="text-[10px] text-clinic-muted truncate mt-0.5">تنبيهك فور توفر موعد ملغي أو مبكر في جدول العيادة</p>
                            </div>
                        </div>
                        <div class="w-8 h-8 rounded-full bg-amber-500/10 text-amber-600 group-hover:bg-amber-500 group-hover:text-white flex items-center justify-center shrink-0 transition-all">
                            <span class="material-symbols-outlined text-[16px] group-hover:-translate-x-0.5 transition-transform">arrow_back</span>
                        </div>
                    </a>
                </div>
            </section>

            <!-- 🔹 5. موعدك القادم مع د. أحمد (Upcoming Appointment Spotlight) -->
            <section class="space-y-2.5">
                <div class="flex justify-between items-center px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">calendar_clock</span>
                        <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">موعدك القادم مع ${doctorName}</h2>
                    </div>
                    <a href="javascript:void(0)" data-nav="appointments" class="text-clinic-primary text-[11px] font-bold hover:underline flex items-center gap-0.5">
                        <span>سجل المواعيد</span>
                        <span class="material-symbols-outlined text-[13px]">arrow_back</span>
                    </a>
                </div>

                <div class="bg-clinic-card border border-clinic-primary/20 rounded-2xl p-3.5 shadow-sm space-y-3 relative overflow-hidden">
                    <div class="absolute top-0 right-0 bottom-0 w-1 bg-clinic-primary"></div>

                    <!-- Header Row: Date Capsule + Info + Status Badge -->
                    <div class="flex items-start justify-between gap-2.5 pr-1">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <!-- Date Capsule -->
                            <div class="w-12 h-12 bg-clinic-primary-light border border-clinic-primary/20 rounded-xl flex flex-col items-center justify-center shrink-0 shadow-2xs">
                                <span class="text-[9px] font-bold text-clinic-primary uppercase leading-none">${upcomingMonth}</span>
                                <span class="text-clinic-primary font-black text-base leading-none mt-1">${upcomingDate}</span>
                            </div>
                            <!-- Title & Modality -->
                            <div class="min-w-0">
                                <h3 id="apt-type" class="text-xs text-clinic-text font-bold leading-tight truncate">${upcomingType}</h3>
                                <div class="flex items-center gap-1 text-clinic-muted text-[10px] mt-1">
                                    <span class="material-symbols-outlined text-[13px] text-clinic-primary shrink-0">stethoscope</span>
                                    <span id="apt-doctor" class="font-medium truncate">${upcomingDoctor}</span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Confirmed Badge -->
                        <span id="apt-status" class="px-2 py-0.5 bg-clinic-success-light text-clinic-success font-bold rounded-full text-[9px] flex items-center gap-1 border border-clinic-success/30 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-clinic-success animate-pulse"></span>
                            <span>مؤكد</span>
                        </span>
                    </div>

                    <!-- Meta Chips Grid (Time & Branch) -->
                    <div class="grid grid-cols-2 gap-2 py-2 border-y border-clinic-primary/10 text-xs">
                        <div class="flex items-center gap-2 bg-clinic-primary/[0.04] p-2 rounded-xl border border-clinic-primary/10 min-w-0">
                            <div class="w-7 h-7 rounded-lg bg-clinic-primary-light text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/15">
                                <span class="material-symbols-outlined text-[16px]">schedule</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[8px] text-clinic-muted block leading-tight">الوقت المحدد</span>
                                <span id="apt-time" class="font-bold text-[11px] text-clinic-text truncate block mt-0.5">${upcomingTime}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 bg-clinic-primary/[0.04] p-2 rounded-xl border border-clinic-primary/10 min-w-0">
                            <div class="w-7 h-7 rounded-lg bg-clinic-primary-light text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/15">
                                <span class="material-symbols-outlined text-[16px]">location_on</span>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[8px] text-clinic-muted block leading-tight">الفرع</span>
                                <span id="apt-branch" class="font-bold text-[11px] text-clinic-text truncate block mt-0.5">${upcomingBranch}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Preparation / Instructions Box -->
                    <div class="bg-amber-500/10 border border-amber-500/25 rounded-xl p-2.5 flex items-center gap-2 text-[10px] text-amber-900 dark:text-amber-300">
                        <span class="material-symbols-outlined text-[16px] text-amber-600 shrink-0">info</span>
                        <span class="font-medium leading-relaxed">${upcomingPrep}</span>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex gap-2 pt-0.5">
                        <button type="button" data-nav="ticket" class="flex-1 py-2.5 bg-clinic-primary hover:bg-clinic-primary-hover active:scale-98 text-white font-bold text-xs rounded-xl text-center flex items-center justify-center gap-1.5 shadow-xs transition-all cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]">qr_code_2</span>
                            <span>عرض تذكرة الكشف</span>
                        </button>
                        <button type="button" data-nav="branches" class="w-10 h-10 bg-clinic-primary/[0.05] text-clinic-primary hover:bg-clinic-primary hover:text-white rounded-xl flex items-center justify-center border border-clinic-primary/15 active:scale-95 transition-all cursor-pointer" title="الاتجاهات وفروع العيادة على الخريطة">
                            <span class="material-symbols-outlined text-[18px]">directions</span>
                        </button>
                        <button type="button" data-nav="chat" class="w-10 h-10 bg-clinic-primary/[0.05] text-clinic-primary hover:bg-clinic-primary hover:text-white rounded-xl flex items-center justify-center border border-clinic-primary/15 active:scale-95 transition-all cursor-pointer" title="محادثة بخصوص الموعد">
                            <span class="material-symbols-outlined text-[18px]">chat</span>
                        </button>
                    </div>
                </div>
            </section>

            <!-- 🔹 6. نصيحة د. أحمد لليوم -->
            <section class="space-y-2.5">
                <div class="flex justify-between items-center px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">tips_and_updates</span>
                        <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">نصيحة ${doctorName} لليوم</h2>
                    </div>
                </div>

                <div class="bg-gradient-to-l from-amber-500/[0.08] via-clinic-card to-clinic-card border border-amber-500/25 rounded-2xl p-4 flex items-start gap-3 shadow-2xs">
                    <div class="w-10 h-10 rounded-2xl bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-500/20 shadow-2xs">
                        <span class="material-symbols-outlined text-[22px]">vital_signs</span>
                    </div>
                    <div class="space-y-1.5 min-w-0 flex-1">
                        <h3 id="tip-title" class="text-xs font-bold text-clinic-text leading-snug">${tipTitle}</h3>
                        <p id="tip-text" class="text-[11px] text-clinic-muted leading-relaxed">
                            "${tipText}"
                        </p>
                        <div class="flex items-center justify-between pt-1 border-t border-amber-500/15">
                            <span class="text-[9px] text-clinic-primary font-bold flex items-center gap-1">
                                <span class="material-symbols-outlined text-[13px]">verified</span>
                                <span>${doctorName}</span>
                            </span>
                            <button class="text-clinic-muted hover:text-clinic-primary text-[10px] font-medium flex items-center gap-1 transition-colors">
                                <span class="material-symbols-outlined text-[13px]">share</span>
                                <span>مشاركة</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 🔹 7. فروع ومواعيد عيادة د. أحمد -->
            <section class="space-y-2.5">
                <div class="flex justify-between items-center px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">domain</span>
                        <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">فروع ومواعيد عيادة ${doctorName}</h2>
                    </div>
                    <button type="button" data-nav="branches" class="text-clinic-primary text-[11px] font-bold hover:underline">عرض الخريطة</button>
                </div>

                <div class="space-y-2">
                    <!-- فرع المعادي الرئيسي -->
                    <div class="bg-clinic-card border border-clinic-primary/15 hover:border-clinic-primary/30 rounded-2xl p-3 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all group">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/15 group-hover:scale-105 transition-transform shadow-2xs">
                                <span class="material-symbols-outlined text-[20px]">apartment</span>
                            </div>
                            <div class="text-right min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs font-bold text-clinic-text truncate">الفرع الرئيسي - المعادي</span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-clinic-success animate-pulse shrink-0" title="مفتوح الآن"></span>
                                </div>
                                <span class="text-[10px] text-clinic-muted block mt-0.5 truncate">السبت إلى الأربعاء • 4م إلى 9م</span>
                            </div>
                        </div>
                        <button type="button" data-nav="booking" class="text-xs font-bold text-clinic-primary bg-clinic-primary-light hover:bg-clinic-primary hover:text-white px-3 py-1.5 rounded-xl transition-all shadow-2xs active:scale-95 shrink-0">
                            حجز بالمعادي
                        </button>
                    </div>

                    <!-- فرع التجمع الخامس -->
                    <div class="bg-clinic-card border border-clinic-primary/15 hover:border-clinic-primary/30 rounded-2xl p-3 flex items-center justify-between shadow-2xs hover:shadow-xs transition-all group">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/15 group-hover:scale-105 transition-transform shadow-2xs">
                                <span class="material-symbols-outlined text-[20px]">domain</span>
                            </div>
                            <div class="text-right min-w-0">
                                <span class="text-xs font-bold text-clinic-text block truncate">فرع التجمع الخامس</span>
                                <span class="text-[10px] text-clinic-muted block mt-0.5 truncate">الأحد والثلاثاء • 10ص إلى 2ظ</span>
                            </div>
                        </div>
                        <button type="button" data-nav="booking" class="text-xs font-bold text-clinic-primary bg-clinic-primary-light hover:bg-clinic-primary hover:text-white px-3 py-1.5 rounded-xl transition-all shadow-2xs active:scale-95 shrink-0">
                            حجز بالتجمع
                        </button>
                    </div>
                </div>
            </section>

        </div>

        <!-- 🔹 شريط التنقل السفلي الثابت (Bottom Navigation Bar) -->
        <div class="w-full bg-clinic-card/95 backdrop-blur-md border-t border-clinic-border flex items-center justify-around h-14 px-2 flex-shrink-0 z-40">
            <button type="button" data-nav="home" class="flex flex-col items-center text-clinic-primary font-bold">
                <span class="material-symbols-outlined text-[20px] fill">home</span>
                <span class="text-[9px]">الرئيسية</span>
            </button>
            <button type="button" data-nav="booking" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors">
                <span class="material-symbols-outlined text-[20px]">calendar_today</span>
                <span class="text-[9px]">حجز موعد</span>
            </button>
            <button type="button" data-nav="chat" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors">
                <span class="material-symbols-outlined text-[20px]">chat</span>
                <span class="text-[9px]">المحادثة</span>
            </button>
            <button type="button" data-nav="profile" class="flex flex-col items-center text-clinic-muted hover:text-clinic-primary transition-colors">
                <span class="material-symbols-outlined text-[20px]">person</span>
                <span class="text-[9px]">ملفي الطبي</span>
            </button>
        </div>

        <!-- 🔹 القائمة الجانبية المنزلقة التفاعلية (Interactive Side Drawer) -->
        <div id="side-drawer-container" class="absolute inset-0 z-50 pointer-events-none transition-all duration-300">
            <!-- خلفية معتمة عند الفتح -->
            <div id="drawer-backdrop" class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs opacity-0 transition-opacity duration-300"></div>

            <!-- لوحة القائمة المنزلقة من اليمين -->
            <aside id="drawer-panel" class="absolute top-0 right-0 bottom-0 w-[290px] bg-clinic-card text-clinic-text shadow-2xl border-l border-clinic-border flex flex-col translate-x-full transition-transform duration-300 ease-out z-10 overflow-hidden">
                
                <!-- رأس القائمة: كارت الطبيب وزر الإغلاق المصغر الأنيق -->
                <div class="p-3.5 border-b border-clinic-border bg-gradient-to-l from-clinic-bg-subtle to-clinic-card flex items-center justify-between">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-full overflow-hidden border-2 border-clinic-primary shadow-xs flex-shrink-0">
                            <img alt="${doctorName}" class="w-full h-full object-cover" src="${doctorAvatar}" />
                        </div>
                        <div class="text-right min-w-0">
                            <span class="text-xs font-black text-clinic-text block truncate">${doctorName}</span>
                            <span class="text-[10px] text-clinic-muted block truncate">عيادة القلب والأوعية الدموية</span>
                        </div>
                    </div>

                    <!-- زر الإغلاق المصغر الأنيق (Refined Small Close Button) -->
                    <button id="close-drawer-btn" title="إغلاق القائمة" class="w-7 h-7 rounded-full bg-clinic-bg-subtle hover:bg-rose-50 hover:text-rose-500 text-slate-400 border border-clinic-border flex items-center justify-center transition-all active:scale-90 flex-shrink-0 cursor-pointer">
                        <span class="material-symbols-outlined text-[14px]">close</span>
                    </button>
                </div>

                <!-- 🔹 قسم اختيار والتبديل بين الدكاترة (Doctor / Clinic Workspaces Switcher) -->
                <div class="p-3 bg-clinic-primary/[0.04] border-b border-clinic-border space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-black text-clinic-primary uppercase tracking-wider flex items-center gap-1">
                            <span class="material-symbols-outlined text-[13px]">hub</span>
                            <span>العيادات المضافة (Workspaces)</span>
                        </span>
                        <button type="button" data-nav="workspaces" class="text-[9px] font-bold text-clinic-primary hover:underline cursor-pointer">إدارة</button>
                    </div>

                    <!-- قائمة الاختيار السريعة للدكاترة -->
                    <div class="space-y-1.5">
                        <!-- دكتور 1 (النشط حالياً) -->
                        <div class="p-2 rounded-xl bg-clinic-card border-2 border-clinic-primary flex items-center justify-between shadow-2xs">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2 h-2 rounded-full bg-clinic-success animate-pulse shrink-0"></span>
                                <div class="text-right min-w-0">
                                    <span class="text-[11px] font-black text-clinic-text block truncate leading-tight">د. أحمد خليل</span>
                                    <span class="text-[9px] text-clinic-muted block truncate">استشاري القلب</span>
                                </div>
                            </div>
                            <span class="text-[8px] font-bold px-1.5 py-0.5 rounded-md bg-clinic-primary text-white shrink-0">النشط</span>
                        </div>

                        <!-- دكتور 2 (سريع التبديل) -->
                        <div data-nav="home" class="p-2 rounded-xl bg-clinic-card hover:bg-clinic-bg-subtle border border-clinic-border flex items-center justify-between shadow-2xs cursor-pointer group opacity-80 hover:opacity-100 transition-all">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2 h-2 rounded-full bg-teal-500 shrink-0"></span>
                                <div class="text-right min-w-0">
                                    <span class="text-[11px] font-bold text-clinic-text block truncate leading-tight group-hover:text-clinic-primary transition-colors">د. سارة عثمان</span>
                                    <span class="text-[9px] text-clinic-muted block truncate">استشاري الأطفال</span>
                                </div>
                            </div>
                            <span class="material-symbols-outlined text-[14px] text-clinic-muted group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all">swap_horiz</span>
                        </div>
                    </div>

                    <!-- زر مسح QR لإضافة دكتور جديد -->
                    <button type="button" data-nav="scan_workspace_qr" class="w-full py-1.5 px-2.5 rounded-xl bg-clinic-card hover:bg-clinic-primary-light border border-dashed border-clinic-primary/40 text-clinic-primary text-[10px] font-bold flex items-center justify-center gap-1.5 transition-all shadow-2xs active:scale-95 cursor-pointer">
                        <span class="material-symbols-outlined text-[15px]">qr_code_scanner</span>
                        <span>مسح QR لإضافة دكتور جديد</span>
                    </button>
                </div>

                <!-- قائمة الروابط والخدمات موحدة 100% بلون هوية العيادة الأساسي فقط (100% Theme-Unified) -->
                <div class="flex-1 overflow-y-auto p-3 space-y-1 text-right text-xs font-bold">
                    
                    <!-- 1. الرئيسية (العنصر النشط) -->
                    <a href="javascript:void(0)" data-nav="home" class="group flex items-center justify-between p-2.5 rounded-xl bg-clinic-primary-light text-clinic-primary border border-clinic-primary/20 transition-all">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7.5 h-7.5 rounded-lg bg-clinic-primary text-white flex items-center justify-center shadow-xs">
                                <span class="material-symbols-outlined text-[17px]">home</span>
                            </span>
                            <span>الرئيسية</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-primary opacity-60">chevron_left</span>
                    </a>

                    <!-- 2. ملفي الطبي -->
                    <a href="javascript:void(0)" data-nav="profile" class="group flex items-center justify-between p-2.5 rounded-xl hover:bg-clinic-primary-light/60 text-clinic-text transition-all">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7.5 h-7.5 rounded-lg bg-clinic-primary-light text-clinic-primary group-hover:bg-clinic-primary group-hover:text-white transition-colors flex items-center justify-center">
                                <span class="material-symbols-outlined text-[17px]">clinical_notes</span>
                            </span>
                            <span>ملفي الطبي والسجل الصحي</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all">chevron_left</span>
                    </a>

                    <!-- 3. حجز كشف -->
                    <a href="javascript:void(0)" data-nav="booking" class="group flex items-center justify-between p-2.5 rounded-xl hover:bg-clinic-primary-light/60 text-clinic-text transition-all">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7.5 h-7.5 rounded-lg bg-clinic-primary-light text-clinic-primary group-hover:bg-clinic-primary group-hover:text-white transition-colors flex items-center justify-center">
                                <span class="material-symbols-outlined text-[17px]">calendar_month</span>
                            </span>
                            <span>حجز كشف واستشارة</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all">chevron_left</span>
                    </a>

                    <!-- 4. روشتاتي -->
                    <a href="javascript:void(0)" data-nav="prescriptions" class="group flex items-center justify-between p-2.5 rounded-xl hover:bg-clinic-primary-light/60 text-clinic-text transition-all">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7.5 h-7.5 rounded-lg bg-clinic-primary-light text-clinic-primary group-hover:bg-clinic-primary group-hover:text-white transition-colors flex items-center justify-center">
                                <span class="material-symbols-outlined text-[17px]">prescriptions</span>
                            </span>
                            <span>روشتاتي والأدوية النشطة</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all">chevron_left</span>
                    </a>

                    <!-- 5. رسم القلب والتحاليل -->
                    <a href="javascript:void(0)" data-nav="reports" class="group flex items-center justify-between p-2.5 rounded-xl hover:bg-clinic-primary-light/60 text-clinic-text transition-all">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7.5 h-7.5 rounded-lg bg-clinic-primary-light text-clinic-primary group-hover:bg-clinic-primary group-hover:text-white transition-colors flex items-center justify-center">
                                <span class="material-symbols-outlined text-[17px]">ecg_heart</span>
                            </span>
                            <span>رسم القلب والتحاليل</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all">chevron_left</span>
                    </a>

                    <!-- 6. متابعة ضغط الدم -->
                    <a href="javascript:void(0)" data-nav="tracker" class="group flex items-center justify-between p-2.5 rounded-xl hover:bg-clinic-primary-light/60 text-clinic-text transition-all">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7.5 h-7.5 rounded-lg bg-clinic-primary-light text-clinic-primary group-hover:bg-clinic-primary group-hover:text-white transition-colors flex items-center justify-center">
                                <span class="material-symbols-outlined text-[17px]">vital_signs</span>
                            </span>
                            <span>متابعة ضغط الدم والنبض</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all">chevron_left</span>
                    </a>

                    <!-- 7. الحمية والتغذية -->
                    <a href="javascript:void(0)" data-nav="nutrition" class="group flex items-center justify-between p-2.5 rounded-xl hover:bg-clinic-primary-light/60 text-clinic-text transition-all">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7.5 h-7.5 rounded-lg bg-clinic-primary-light text-clinic-primary group-hover:bg-clinic-primary group-hover:text-white transition-colors flex items-center justify-center">
                                <span class="material-symbols-outlined text-[17px]">nutrition</span>
                            </span>
                            <span>إرشادات التغذية لمرضى القلب</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all">chevron_left</span>
                    </a>

                    <!-- 8. طوارئ القلب SOS -->
                    <a href="javascript:void(0)" data-nav="emergency" class="group flex items-center justify-between p-2.5 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20 transition-all">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7.5 h-7.5 rounded-lg bg-rose-500 text-white flex items-center justify-center shadow-xs">
                                <span class="material-symbols-outlined text-[17px]">e911_emergency</span>
                            </span>
                            <span>طوارئ القلب والدعم العاجل</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-rose-500 opacity-60">chevron_left</span>
                    </a>

                    <!-- 9. فروع ومواعيد العيادة -->
                    <a href="javascript:void(0)" data-nav="branches" class="group flex items-center justify-between p-2.5 rounded-xl hover:bg-clinic-primary-light/60 text-clinic-text transition-all">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7.5 h-7.5 rounded-lg bg-clinic-primary-light text-clinic-primary group-hover:bg-clinic-primary group-hover:text-white transition-colors flex items-center justify-center">
                                <span class="material-symbols-outlined text-[17px]">location_on</span>
                            </span>
                            <span>فروع ومواعيد العيادة</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all">chevron_left</span>
                    </a>

                    <!-- 10. بروفايل الطبيب -->
                    <a href="javascript:void(0)" data-nav="doctor_profile" class="group flex items-center justify-between p-2.5 rounded-xl hover:bg-clinic-primary-light/60 text-clinic-text transition-all">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7.5 h-7.5 rounded-lg bg-clinic-primary-light text-clinic-primary group-hover:bg-clinic-primary group-hover:text-white transition-colors flex items-center justify-center">
                                <span class="material-symbols-outlined text-[17px]">person</span>
                            </span>
                            <span>عن د. أحمد وسيرته المهنية</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all">chevron_left</span>
                    </a>

                    <!-- 11. باقات وخدمات العيادة -->
                    <a href="javascript:void(0)" data-nav="services" class="group flex items-center justify-between p-2.5 rounded-xl hover:bg-clinic-primary-light/60 text-clinic-text transition-all">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7.5 h-7.5 rounded-lg bg-clinic-primary-light text-clinic-primary group-hover:bg-clinic-primary group-hover:text-white transition-colors flex items-center justify-center">
                                <span class="material-symbols-outlined text-[17px]">medical_services</span>
                            </span>
                            <span>خدمات وفحوصات العيادة</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all">chevron_left</span>
                    </a>

                    <!-- 12. برنامج الإحالة والمكافآت -->
                    <a href="javascript:void(0)" data-nav="referral" class="group flex items-center justify-between p-2.5 rounded-xl hover:bg-clinic-primary-light/60 text-clinic-text transition-all">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7.5 h-7.5 rounded-lg bg-orange-500/10 text-orange-600 group-hover:bg-orange-500 group-hover:text-white transition-colors flex items-center justify-center">
                                <span class="material-symbols-outlined text-[17px]">card_giftcard</span>
                            </span>
                            <span>برنامج الإحالة والمكافآت</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all">chevron_left</span>
                    </a>

                    <!-- 13. عياداتي المشتركة (Workspaces) -->
                    <a href="javascript:void(0)" data-nav="workspaces" class="group flex items-center justify-between p-2.5 rounded-xl hover:bg-clinic-primary-light/60 text-clinic-text transition-all">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7.5 h-7.5 rounded-lg bg-clinic-primary-light text-clinic-primary group-hover:bg-clinic-primary group-hover:text-white transition-colors flex items-center justify-center">
                                <span class="material-symbols-outlined text-[17px]">hub</span>
                            </span>
                            <span>عياداتي (Workspaces)</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all">chevron_left</span>
                    </a>

                    <!-- 13. لوحة تحكم الطاقم الطبي -->
                    <a href="javascript:void(0)" data-nav="staff_dashboard" class="group flex items-center justify-between p-2.5 rounded-xl bg-slate-900/5 dark:bg-slate-800/60 hover:bg-clinic-primary-light text-clinic-text transition-all border border-slate-200 dark:border-slate-700">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7.5 h-7.5 rounded-lg bg-slate-800 text-white flex items-center justify-center">
                                <span class="material-symbols-outlined text-[17px]">badge</span>
                            </span>
                            <span>بوابة الطاقم الطبي (Doctor Portal)</span>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted/40 group-hover:text-clinic-primary group-hover:-translate-x-0.5 transition-all">chevron_left</span>
                    </a>

                </div>

                <!-- أسفل المنيو: واتساب وتفاصيل الحساب -->
                <div class="p-3 border-t border-clinic-border bg-clinic-bg-subtle/50 space-y-2">
                    <a href="https://wa.me/201012345678" target="_blank" class="w-full py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs flex items-center justify-center gap-1.5 shadow-sm active:scale-95 transition-all">
                        <span class="material-symbols-outlined text-[16px]">chat</span>
                        <span>واتساب العيادة المباشر</span>
                    </a>
                    <span class="text-[10px] text-clinic-muted text-center block">رقم ملفك: ${patientFileNo} • ${patientName}</span>
                </div>
            </aside>
        </div>

        <!-- 🔹 كود تشغيل التفاعلية الحية داخل Storybook -->
        <script>
            (() => {
                setTimeout(() => {
                    const hamburgerBtn = document.getElementById('hamburger-menu-btn');
                    const closeBtn = document.getElementById('close-drawer-btn');
                    const backdrop = document.getElementById('drawer-backdrop');
                    const drawerContainer = document.getElementById('side-drawer-container');
                    const drawerPanel = document.getElementById('drawer-panel');
                    const themeBtn = document.getElementById('theme-toggle-btn');
                    const themeIcon = document.getElementById('theme-icon');

                    // فتح القائمة الجانبية
                    const openDrawer = () => {
                        if (drawerContainer && drawerPanel && backdrop) {
                            drawerContainer.classList.remove('pointer-events-none');
                            backdrop.classList.remove('opacity-0');
                            backdrop.classList.add('opacity-100');
                            drawerPanel.classList.remove('translate-x-full');
                            drawerPanel.classList.add('translate-x-0');
                        }
                    };

                    // إغلاق القائمة الجانبية
                    const closeDrawer = () => {
                        if (drawerContainer && drawerPanel && backdrop) {
                            drawerContainer.classList.add('pointer-events-none');
                            backdrop.classList.add('opacity-0');
                            backdrop.classList.remove('opacity-100');
                            drawerPanel.classList.add('translate-x-full');
                            drawerPanel.classList.remove('translate-x-0');
                        }
                    };

                    if (hamburgerBtn) hamburgerBtn.onclick = openDrawer;
                    if (closeBtn) closeBtn.onclick = closeDrawer;
                    if (backdrop) backdrop.onclick = closeDrawer;

                    // تبديل الوضع الليلي حياً
                    if (themeBtn) {
                        themeBtn.onclick = () => {
                            const isDark = document.documentElement.classList.toggle('dark');
                            if (themeIcon) {
                                themeIcon.textContent = isDark ? 'light_mode' : 'dark_mode';
                            }
                        };
                    }
                }, 100);
            })();
        </script>

    </div>
    `;
};
