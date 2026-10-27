<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>غرفة قيادة وتحكم الطبيب | {{ $data['doctor_name'] }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg">
        <!-- 🔹 1. Unified Master Header (Identical to Section 2 Home with Doctor Avatar & Live Dot) -->
        <x-mobile.header
            :showBack="false"
            :title="$data['doctor_name']"
            :subtitle="'مفتوحة للكشوفات • ' . ($data['specialty_name'] ?? 'الطب العام')"
            :avatar="$data['doctor_avatar'] ?? '/images/default-doctor.svg'"
            :showMenu="true"
            :showNotifications="true"
        />

        <!-- 🔹 2. Main Scrollable Container -->
        <div class="p-4 space-y-4 pb-36 text-right">

            <!-- 🌟 1. Flagship Hero Cockpit (Mesh Gradient + ECG Pulse - Identical to Section 2 Patient Card) -->
            <section class="mesh-gradient text-white rounded-3xl p-5 relative overflow-hidden shadow-lg border border-white/15 space-y-4">
                <!-- خلفية زخرفية ناعمة لخط النبض -->
                <div class="absolute inset-0 opacity-10 bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDgwIDQwIj48cGF0aCBkPSJNMCAyMEgxNUwyMCA1TDI1IDM1TDMwIDE1TDM1IDI1TDQwIDIwSDgwIiBmaWxsPSJub25lIiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PC9zdmc+')] bg-[length:80px_40px] pointer-events-none"></div>

                <div class="relative z-10 space-y-3.5">
                    <!-- رأس الكارت: الترحيب والحالة السريرية -->
                    <div class="flex justify-between items-center">
                        <div class="space-y-1">
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-bold text-white/95 border border-white/20 shadow-2xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                <span>جلسة الكشف نشطة</span>
                            </div>
                            <h2 class="text-base font-black text-white tracking-tight">أهلاً بك، {{ $data['doctor_name'] }} 👋</h2>
                        </div>
                        <button type="button" onclick="window.refreshDashboardQueue()" title="تحديث البيانات المباشرة" class="w-9 h-9 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 flex items-center justify-center text-white shrink-0 shadow-xs transition-transform active:scale-90 cursor-pointer">
                            <span class="material-symbols-outlined text-[19px]">sync</span>
                        </button>
                    </div>

                    <!-- ملخص الحالة الحالية في غرفة الكشف (Glassmorphic Strip) -->
                    <div class="bg-black/25 rounded-2xl p-3 border border-white/15 space-y-2 text-xs text-white/95">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/25 text-emerald-300 border border-emerald-400/30 text-[10.5px] font-black">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                <span>داخل غرفة الكشف الآن</span>
                                <span class="font-mono text-white bg-white/15 px-1 rounded mr-1">#{{ $data['live_queue']['current_ticket'] }}</span>
                            </span>
                            <a href="{{ route('mobile.doctor-admin.rx-builder') }}" class="bg-white hover:bg-white/90 text-clinic-primary font-black px-3.5 py-1.5 rounded-xl text-[11px] flex items-center gap-1 shadow-sm active:scale-95 transition-all shrink-0">
                                <span>الروشتة</span>
                                <span class="material-symbols-outlined text-[14px]">arrow_back</span>
                            </a>
                        </div>
                        <div class="pr-0.5">
                            <h3 class="text-sm font-black text-white leading-tight">{{ $data['live_queue']['current_patient'] }}</h3>
                            <span class="text-[10px] text-white/80 block mt-0.5 font-medium">{{ $data['live_queue']['current_service'] }}</span>
                        </div>
                    </div>

                    <!-- المؤشرات الحيوية السريرية الثلاثة (3 Precision Vitals Chips) -->
                    <div class="grid grid-cols-3 gap-2.5 pt-0.5">
                        <!-- 1. كشوفات اليوم -->
                        <div class="bg-white/10 rounded-2xl p-2.5 border border-white/15 text-center flex flex-col items-center justify-between gap-1 shadow-2xs">
                            <div class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-sky-200">
                                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">groups</span>
                            </div>
                            <span class="text-[10px] text-white/80 font-bold whitespace-nowrap">كشوفات اليوم</span>
                            <span class="text-sm font-black text-white tracking-tight font-mono">{{ $data['live_queue']['total_today'] ?? 18 }} حالة</span>
                            <span class="text-[9px] text-emerald-300 font-bold px-2 py-0.5 rounded-full bg-emerald-500/25 whitespace-nowrap">{{ $data['live_queue']['completed_count'] ?? 15 }} مكتمل</span>
                        </div>

                        <!-- 2. قيد الانتظار -->
                        <button type="button" onclick="openLiveQueueDrawer()" class="bg-white/10 hover:bg-white/20 transition-all rounded-2xl p-2.5 border border-white/15 text-center flex flex-col items-center justify-between gap-1 shadow-2xs cursor-pointer active:scale-95">
                            <div class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-amber-200">
                                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">hourglass_top</span>
                            </div>
                            <span class="text-[10px] text-white/80 font-bold whitespace-nowrap">قيد الانتظار</span>
                            <span class="text-sm font-black text-white tracking-tight font-mono">{{ $data['live_queue']['waiting_count'] }} {{ $data['patient_label'] ?? (!empty($data['is_pediatric']) ? 'أطفال' : 'مرضى') }}</span>
                            <span class="text-[9px] text-amber-200 font-bold px-2 py-0.5 rounded-full bg-amber-500/25 whitespace-nowrap">التالي: #{{ $data['live_queue']['next_ticket'] }}</span>
                        </button>

                        <!-- 3. استشارات الفيديو -->
                        <a href="{{ route('mobile.doctor-admin.video-calls') }}" class="bg-white/10 hover:bg-white/20 transition-all rounded-2xl p-2.5 border border-white/15 text-center flex flex-col items-center justify-between gap-1 shadow-2xs cursor-pointer active:scale-95">
                            <div class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-rose-200">
                                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">videocam</span>
                            </div>
                            <span class="text-[10px] text-white/80 font-bold whitespace-nowrap">كشف فيديو</span>
                            <span class="text-sm font-black text-white tracking-tight font-mono">{{ $data['telehealth_summary']['today_video_calls'] ?? 2 }} مواعيد</span>
                            <span class="text-[9px] text-rose-200 font-bold px-2 py-0.5 rounded-full bg-rose-500/25 whitespace-nowrap">جاهز للربط</span>
                        </a>
                    </div>

                    <!-- أسفل الكارت: فتح قائمة الطابور وحاسبة الطوارئ -->
                    <div class="pt-2 flex items-center justify-between border-t border-white/15 gap-2">
                        <button type="button" onclick="openLiveQueueDrawer()" class="bg-white/15 hover:bg-white/25 text-white font-bold px-3 py-2 rounded-xl text-[11px] flex items-center gap-1.5 border border-white/20 shadow-2xs active:scale-95 transition-all whitespace-nowrap cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]">format_list_numbered</span>
                            <span>طابور اليوم ({{ $data['live_queue']['waiting_count'] }})</span>
                        </button>

                        <button type="button" onclick="openDoseCalcModal()" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-[11px] font-bold text-white border border-white/20 transition-colors cursor-pointer">
                            <span class="material-symbols-outlined text-[15px] {{ !empty($data['capabilities']['has_weight_dosing']) ? 'text-amber-300' : 'text-sky-300' }}">{{ !empty($data['capabilities']['has_weight_dosing']) ? 'calculate' : 'medication' }}</span>
                            <span>{{ !empty($data['capabilities']['has_weight_dosing']) ? 'حاسبة جرعات الأطفال' : 'البروتوكولات السريعة' }}</span>
                        </button>
                    </div>
                </div>
            </section>

            <!-- 🌟 2. Spotlight: الحالة القادمة في الطابور (Matches Section 2 Upcoming Spotlight Pattern) -->
            <section class="space-y-2.5">
                <div class="flex justify-between items-center px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">calendar_clock</span>
                        <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">الحالة القادمة في طابور الانتظار</h2>
                    </div>
                    <button type="button" onclick="openLiveQueueDrawer()" class="text-clinic-primary text-[11px] font-bold hover:underline flex items-center gap-0.5 cursor-pointer">
                        <span>عرض الكل</span>
                        <span class="material-symbols-outlined text-[13px]">arrow_back</span>
                    </button>
                </div>

                <div class="bg-clinic-card border border-clinic-primary/20 rounded-2xl p-4 shadow-sm space-y-3.5 relative overflow-hidden">
                    <div class="absolute top-0 right-0 bottom-0 w-1 bg-clinic-primary"></div>

                    <!-- تفاصيل التذكرة والمريض -->
                    <div class="flex items-start justify-between gap-2.5 pr-1">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <!-- كبسولة التذكرة -->
                            <div class="w-12 h-12 bg-clinic-primary-light border border-clinic-primary/20 rounded-xl flex flex-col items-center justify-center shrink-0 shadow-2xs">
                                <span class="text-[9px] font-bold text-clinic-primary uppercase leading-none">تذكرة</span>
                                <span class="text-clinic-primary font-black text-base leading-none mt-1 font-mono">#{{ $data['live_queue']['next_ticket'] }}</span>
                            </div>
                            <!-- اسم المريض والخدمة -->
                            <div class="min-w-0">
                                <h3 class="text-xs text-clinic-text font-black leading-tight truncate">{{ $data['live_queue']['next_patient'] }}</h3>
                                <div class="flex items-center gap-1.5 text-clinic-muted text-[10px] mt-1 flex-wrap">
                                    <span class="font-medium text-clinic-text/80">{{ $data['live_queue']['next_service'] ?? $data['live_queue']['current_service'] ?? 'كشف واستشارة طبية' }}</span>
                                    <span class="px-2 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-muted font-bold text-[9.5px] border border-clinic-border">انتظار <span class="font-mono text-clinic-primary font-black">10</span> دقائق</span>
                                </div>
                            </div>
                        </div>

                        <!-- شارة الانتظار -->
                        <span class="px-2 py-0.5 bg-amber-500/10 text-amber-600 dark:text-amber-400 font-bold rounded-full text-[9px] flex items-center gap-1 border border-amber-500/20 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                            <span>بالانتظار الآن</span>
                        </span>
                    </div>

                    <!-- إشعار المساعد السريري -->
                    <div class="bg-clinic-bg-subtle rounded-xl p-2.5 border border-clinic-border/40 text-[10.5px] text-clinic-muted flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[15px] text-clinic-primary shrink-0">info</span>
                        <span>{{ $data['is_pediatric'] ? 'تم قياس الحرارة والوزن بالاستقبال، والملف جاهز للاطلاع السريري.' : 'تم تسجيل الحضور وتوثيق المؤشرات الحيوية بالاستقبال، والملف جاهز للاطلاع.' }}</span>
                    </div>

                    <!-- أزرار الإجراء السريع -->
                    <div class="pt-2 flex items-center justify-between border-t border-clinic-border/40 gap-2">
                        <button type="button" onclick="callNextPatient()" class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-2.5 rounded-xl flex items-center justify-center gap-1.5 shadow-sm transition-all active:scale-95 cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]">volume_up</span>
                            <span>نداء لدخول غرفة الكشف</span>
                        </button>

                        <a href="{{ route('mobile.doctor-admin.rx-builder') }}" class="px-4 py-2.5 bg-clinic-card border border-clinic-border text-clinic-text hover:bg-clinic-bg-subtle rounded-xl text-xs font-bold transition-all flex items-center gap-1 shrink-0">
                            <span class="material-symbols-outlined text-[15px] text-clinic-primary">receipt_long</span>
                            <span>تجهيز الروشتة</span>
                        </a>
                    </div>
                </div>
            </section>

            <!-- 🌟 3. Direct Clinical Services Grid (Matches Section 2 Quick Actions 2x2 Layout) -->
            <section class="space-y-3">
                <div class="flex justify-between items-center px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">medical_services</span>
                        <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">خدمات وإجراءات العيادة الفورية</h2>
                    </div>
                    <span class="text-[10px] text-clinic-muted font-bold">مهام الطبيب السريرية</span>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <!-- 1. الروشتة الذكية -->
                    <a href="{{ route('mobile.doctor-admin.rx-builder') }}" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-clinic-primary/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-clinic-primary-light text-clinic-primary group-hover:bg-clinic-primary group-hover:text-white transition-all flex items-center justify-center border border-clinic-primary/15 shadow-2xs">
                                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">receipt_long</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-clinic-primary-light text-clinic-primary text-[9px] font-bold border border-clinic-primary/15">
                                {{ !empty($data['capabilities']['has_weight_dosing']) ? 'حساب بالوزن' : 'بروتوكول معتمد' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-xs text-clinic-text font-bold block group-hover:text-clinic-primary transition-colors">{{ !empty($data['is_pediatric']) ? 'الروشتة الذكية للأطفال' : 'الروشتة الطبية الذكية' }}</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">{{ !empty($data['is_pediatric']) ? 'جرعات دقيقة وطباعة A5 فورية' : 'وصفات طبية وطباعة فورية' }}</span>
                        </div>
                    </a>

                    <!-- 2. سجل ملفات المرضى -->
                    <a href="{{ route('mobile.doctor-admin.patients') }}" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-indigo-500/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 group-hover:bg-indigo-600 group-hover:text-white transition-all flex items-center justify-center border border-indigo-500/15 shadow-2xs">
                                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">folder_shared</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-indigo-500/10 text-indigo-600 dark:text-indigo-300 text-[9px] font-bold border border-indigo-500/15 font-mono">
                                284 ملف
                            </span>
                        </div>
                        <div>
                            <span class="text-xs text-clinic-text font-bold block group-hover:text-indigo-600 transition-colors">{{ !empty($data['is_pediatric']) ? 'سجل ملفات الأطفال' : 'سجل ملفات المرضى' }}</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">{{ !empty($data['is_pediatric']) ? 'منحنيات نمو وسجلات تطعيم' : 'ملفات طبية وسجل الزيارات' }}</span>
                        </div>
                    </a>

                    <!-- 3. شات واستشارات المرضى -->
                    <a href="{{ route('mobile.doctor-admin.chat-inbox') }}" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-rose-500/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98 relative">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 group-hover:bg-rose-600 group-hover:text-white transition-all flex items-center justify-center border border-rose-500/15 shadow-2xs">
                                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">chat</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-rose-500/10 text-rose-600 dark:text-rose-300 text-[9px] font-bold flex items-center gap-1 border border-rose-500/15">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                                3 غير مقروء
                            </span>
                        </div>
                        <div>
                            <span class="text-xs text-clinic-text font-bold block group-hover:text-rose-600 transition-colors">استشارات الشات الطبي</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">{{ !empty($data['is_pediatric']) ? 'محادثات وصور تحاليل الأمهات' : 'محادثات وتقارير المراجعين' }}</span>
                        </div>
                    </a>

                    <!-- 4. التطعيمات أو بنك الأدوية حسب التخصص -->
                    @if(!empty($data['capabilities']['has_vaccines']))
                    <a href="{{ route('mobile.doctor-admin.vaccines-tracker') }}" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-emerald-500/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 group-hover:bg-emerald-500 group-hover:text-white transition-all flex items-center justify-center border border-emerald-500/15 shadow-2xs">
                                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">vaccines</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-300 text-[9px] font-bold border border-emerald-500/15">
                                حرارة 4°C ✔
                            </span>
                        </div>
                        <div>
                            <span class="text-xs text-clinic-text font-bold block group-hover:text-emerald-600 transition-colors">مخزون وجدول التطعيمات</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">أمصال الأطفال وسلسلة التبريد</span>
                        </div>
                    </a>
                    @else
                    <a href="{{ route('mobile.doctor-admin.medicines-bank') }}" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-teal-500/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-teal-500/10 text-teal-600 dark:text-teal-400 group-hover:bg-teal-600 group-hover:text-white transition-all flex items-center justify-center border border-teal-500/15 shadow-2xs">
                                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">medication</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-teal-500/10 text-teal-600 dark:text-teal-300 text-[9px] font-bold border border-teal-500/15">
                                بروتوكولات معتمدة
                            </span>
                        </div>
                        <div>
                            <span class="text-xs text-clinic-text font-bold block group-hover:text-teal-600 transition-colors">بنك الأدوية والبروتوكولات</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">الأدوية المعتمدة والجرعات التخصصية</span>
                        </div>
                    </a>
                    @endif
                </div>
            </section>

            <!-- 🌟 4. Clinic Performance & KPIs (Matches Section 2 Metrics Styling) -->
            <section class="space-y-2.5">
                <div class="flex justify-between items-center px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">monitoring</span>
                        <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">مؤشرات الأداء والعيادة اليوم</h2>
                    </div>
                    <a href="{{ route('mobile.doctor-admin.finance') }}" class="text-clinic-primary text-[11px] font-bold hover:underline flex items-center gap-0.5">
                        <span>التقارير المالية</span>
                        <span class="material-symbols-outlined text-[13px]">arrow_back</span>
                    </a>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    @foreach ($data['kpis'] as $kpi)
                        <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2 hover:border-clinic-primary/30 transition-all">
                            <div class="flex items-center justify-between">
                                <div class="w-8 h-8 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center border border-clinic-primary/15 shadow-2xs">
                                    <span class="material-symbols-outlined text-[18px]">{{ $kpi['icon'] }}</span>
                                </div>
                                <span class="text-[9px] font-mono font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-md border border-emerald-500/20">{{ $kpi['trend'] }}</span>
                            </div>

                            <div>
                                <span class="text-base font-black text-clinic-text font-mono block leading-tight">{{ $kpi['value'] }} <small class="text-[10px] font-bold text-clinic-muted font-cairo">{{ $kpi['unit'] }}</small></span>
                                <span class="text-[10px] text-clinic-muted font-bold block mt-0.5">{{ $kpi['label'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- 🌟 5. Clinic Operations & Administration Hub (Structured Section 2 Module Cards) -->
            <section class="space-y-3">
                <div class="flex justify-between items-center px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">tune</span>
                        <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">إدارة وتشغيل أقسام العيادة</h2>
                    </div>
                    <a href="{{ route('mobile.doctor-admin.settings') }}" class="text-clinic-primary text-[11px] font-bold hover:underline flex items-center gap-0.5">
                        <span>كل الإعدادات</span>
                        <span class="material-symbols-outlined text-[13px]">arrow_back</span>
                    </a>
                </div>

                <!-- موديول 1: التشغيل والخدمات الطبية -->
                <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/60 shadow-2xs overflow-hidden">
                    <div class="bg-clinic-bg-subtle/80 px-3.5 py-2 flex items-center justify-between">
                        <span class="text-[10px] font-black text-clinic-text flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">clinical_notes</span>
                            <span>الخدمات الطبية والأدوات السريرية</span>
                        </span>
                        <span class="text-[9px] text-clinic-muted font-bold">4 أقسام</span>
                    </div>

                    <a href="{{ route('mobile.doctor-admin.medical-reports') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center border border-clinic-primary/15 shrink-0 group-hover:bg-clinic-primary group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">{{ !empty($data['is_pediatric']) ? 'school' : 'description' }}</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-clinic-primary transition-colors">مُولّد التقارير والشهادات الطبية</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ !empty($data['is_pediatric']) ? 'أعذار غياب المدرسة، لياقة النادي، وتصريح السفر الجوي' : 'إجازات مرضية معتمدة، تقارير طبية وتصاريح لياقة' }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.refill-approvals') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/20 shrink-0 group-hover:bg-amber-500 group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">verified</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-amber-600 transition-colors">طلبات إعادة صرف الأدوية</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ !empty($data['is_pediatric']) ? 'مراجعة وتجديد الوصفات الطبية للأمهات' : 'مراجعة وتجديد الوصفات الطبية للمرضى' }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.medicines-bank') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center border border-emerald-500/20 shrink-0 group-hover:bg-emerald-500 group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">medication</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-emerald-600 transition-colors">{{ !empty($data['capabilities']['has_weight_dosing']) ? 'بنك الأدوية وجرعات الأطفال' : 'بنك الأدوية والبروتوكولات' }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ !empty($data['capabilities']['has_weight_dosing']) ? 'حساب الجرعات الدوائية حسب الوزن والسن' : 'الأدوية المعتمدة وبروتوكولات الجرعات' }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.qa-management') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center border border-indigo-500/20 shrink-0 group-hover:bg-indigo-500 group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">quiz</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-indigo-600 transition-colors">{{ !empty($data['is_pediatric']) ? 'بنك استشارات الأمهات (FAQ)' : 'بنك الأسئلة والاستشارات (FAQ)' }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ !empty($data['is_pediatric']) ? 'إجابات استفسارات الرضاعة والتغذية والأسئلة الشائعة' : 'الإجابات المعتمدة عن الأسئلة الطبية الشائعة' }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                </div>

                <!-- موديول 2: الفروع والإعدادات والهوية -->
                <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/60 shadow-2xs overflow-hidden">
                    <div class="bg-clinic-bg-subtle/80 px-3.5 py-2 flex items-center justify-between">
                        <span class="text-[10px] font-black text-clinic-text flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">settings_applications</span>
                            <span>إعدادات الفروع والتحكم الإداري</span>
                        </span>
                        <span class="text-[9px] text-clinic-muted font-bold">4 أقسام</span>
                    </div>

                    <a href="{{ route('mobile.doctor-admin.schedules') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center border border-clinic-primary/15 shrink-0 group-hover:bg-clinic-primary group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">calendar_month</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-clinic-primary transition-colors">مواعيد العمل وفروع العيادة</span>
                                <span class="text-[9.5px] text-clinic-muted block">المعادي والتجمع الخامس • إدارة ساعات الكشف</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.services-pricing') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/20 shrink-0 group-hover:bg-amber-500 group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">sell</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-amber-600 transition-colors">تسعير وإدارة الخدمات</span>
                                <span class="text-[9.5px] text-clinic-muted block">أسعار الكشف والاستشارة وباقات العلاج</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.staff') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center border border-indigo-500/20 shrink-0 group-hover:bg-indigo-600 group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">group</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-indigo-600 transition-colors">طاقم عمل العيادة والمساعدين</span>
                                <span class="text-[9.5px] text-clinic-muted block">السكرتارية والتمريض والصلاحيات</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.settings') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center border border-clinic-primary/15 shrink-0 group-hover:bg-clinic-primary group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">tune</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-clinic-primary transition-colors">إعدادات وقواعد العيادة الشاملة</span>
                                <span class="text-[9.5px] text-clinic-muted block">حالة الكشف اللحظية والتنبيهات وسياسات الحجز</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                </div>
            </section>

        </div>

    </div>

    <!-- 🔹 Modals Slot: Contained Strictly Inside Phone Shell -->
    <x-slot:modals>
        <!-- 🔹 3. درج وقائمة طابور الانتظار اللحظي (Live Queue Bottom Sheet) -->
        <div id="live-queue-drawer" class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs z-[70] opacity-0 pointer-events-none transition-opacity duration-300 flex items-end justify-center">
            <div id="live-queue-sheet" class="w-full bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 transform translate-y-full transition-transform duration-300 max-h-[85vh] overflow-y-auto text-right">
                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">format_list_numbered</span>
                        </span>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">طابور الانتظار اللحظي بالعيادة</h3>
                            <span class="text-[9px] text-clinic-muted font-bold block">{{ $data['live_queue']['waiting_count'] }} {{ !empty($data['is_pediatric']) ? 'أطفال' : 'مرضى' }} بانتظار الدخول</span>
                        </div>
                    </div>
                    <button type="button" onclick="closeLiveQueueDrawer()" class="w-9 h-9 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center transition-transform active:scale-90">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <!-- بطاقات المرضى في الطابور -->
                <div class="space-y-2.5">
                    @foreach ($data['live_queue']['queue_patients'] as $qp)
                        <div class="bg-clinic-bg-subtle rounded-2xl p-3.5 border border-clinic-border/60 space-y-2.5 {{ $qp['status'] === 'inside' ? 'border-emerald-500/50 bg-emerald-500/5' : '' }}">
                            <div class="flex items-start justify-between">
                                <div class="space-y-0.5">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-mono font-black text-clinic-primary bg-clinic-card px-2 py-0.5 rounded-lg border border-clinic-border">
                                            #{{ $qp['ticket'] }}
                                        </span>
                                        <h4 class="text-xs font-black text-clinic-text">{{ $qp['name'] }}</h4>
                                    </div>
                                    <p class="text-[10px] text-clinic-muted font-bold">{{ $qp['service'] }} • <span class="font-mono text-clinic-primary">{{ $qp['age'] }}</span></p>
                                </div>

                                <span class="text-[9px] font-bold px-2 py-0.5 rounded-full {{ $qp['status'] === 'inside' ? 'bg-emerald-500/10 text-emerald-600' : 'bg-slate-500/10 text-slate-500' }}">
                                    {{ $qp['status_label'] }}
                                </span>
                            </div>

                            <div class="pt-1.5 flex items-center justify-between border-t border-clinic-border/40 text-[10px]">
                                <span class="text-clinic-muted font-mono">الوصول: {{ $qp['arrival_time'] }}</span>

                                <div class="flex items-center gap-2">
                                    <a href="{{ route('mobile.doctor-admin.rx-builder') }}" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[10px] font-black px-3 py-1.5 rounded-xl shadow-xs transition-transform active:scale-95">
                                        روشتة
                                    </a>
                                    <a href="tel:{{ $qp['mother_phone'] }}" class="w-9 h-9 rounded-xl bg-clinic-card text-clinic-text border border-clinic-border flex items-center justify-center transition-transform active:scale-95" title="اتصال">
                                        <span class="material-symbols-outlined text-[16px]">call</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-2">
                    <button type="button" onclick="callNextPatient(); closeLiveQueueDrawer();" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-transform active:scale-98 flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">volume_up</span>
                        <span>نداء الدور للمريض التالي (تذكرة #{{ $data['live_queue']['next_ticket'] }})</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- 🔹 4. مودال حاسبة الجرعات / البروتوكولات السريعة -->
        <div id="dose-calc-modal" class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs z-[70] opacity-0 pointer-events-none transition-opacity duration-300 flex items-end justify-center">
            <div id="dose-calc-card" class="w-full bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 transform translate-y-full transition-transform duration-300 text-right">
                <!-- مقبض سحب علوي -->
                <div class="w-12 h-1.5 bg-slate-300 dark:bg-slate-700 rounded-full mx-auto -mt-1 mb-1"></div>

                <div class="flex items-center justify-between pb-2.5 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl {{ !empty($data['capabilities']['has_weight_dosing']) ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20' : 'bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20' }} flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">{{ !empty($data['capabilities']['has_weight_dosing']) ? 'calculate' : 'medication' }}</span>
                        </span>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">{{ !empty($data['capabilities']['has_weight_dosing']) ? 'حاسبة طوارئ جرعات الأطفال' : 'البروتوكولات الدوائية السريعة' }}</h3>
                            <span class="text-[9.5px] text-clinic-muted font-bold block">{{ !empty($data['capabilities']['has_weight_dosing']) ? 'حساب الجرعات فورياً حسب وزن الرضيع والطفل' : 'الجرعات القياسية المعتمدة للأدوية الأكثر وصفاً' }}</span>
                        </div>
                    </div>
                    <button type="button" onclick="closeDoseCalcModal()" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center transition-transform active:scale-90 cursor-pointer">
                        <span class="material-symbols-outlined text-[17px]">close</span>
                    </button>
                </div>

                @if(!empty($data['capabilities']['has_weight_dosing']))
                <!-- حقل وزن أو معيار الجرعة التفاعلي للأطفال -->
                <div class="bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/60 space-y-2">
                    <div class="flex items-center justify-between text-xs font-bold text-clinic-text">
                        <span>وزن الطفل بالكيلوجرام:</span>
                        <span id="calc-weight-display" class="font-mono text-sm text-clinic-primary font-black bg-clinic-card px-2.5 py-0.5 rounded-lg border border-clinic-border">16.0 كجم</span>
                    </div>
                    <input type="range" id="calc-weight-slider" min="3" max="40" step="0.5" value="16" class="w-full accent-clinic-primary cursor-pointer" oninput="updateDoses(this.value)" />
                </div>

                <!-- جدول الجرعات المحسوبة تلقائياً للأطفال -->
                <div class="space-y-2 text-xs">
                    <div class="bg-clinic-bg-subtle/80 hover:bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/60 flex items-center justify-between gap-2.5 transition-colors">
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <span class="font-black text-clinic-text block text-xs">سيتال شراب • Cetal</span>
                            <span class="text-[9.5px] text-clinic-muted block font-medium">Paracetamol 250mg/5ml • خافض حرارة</span>
                        </div>
                        <span id="dose-cetal" class="font-mono font-black text-clinic-primary text-xs bg-clinic-card px-2.5 py-1.5 rounded-xl border border-clinic-border shrink-0 whitespace-nowrap shadow-2xs">
                            4.8 مل
                        </span>
                    </div>

                    <div class="bg-clinic-bg-subtle/80 hover:bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/60 flex items-center justify-between gap-2.5 transition-colors">
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <span class="font-black text-clinic-text block text-xs">بروفين شراب • Brufen</span>
                            <span class="text-[9.5px] text-clinic-muted block font-medium">Ibuprofen 100mg/5ml • مسكن ومضاد التهاب</span>
                        </div>
                        <span id="dose-brufen" class="font-mono font-black text-amber-600 dark:text-amber-400 text-xs bg-clinic-card px-2.5 py-1.5 rounded-xl border border-clinic-border shrink-0 whitespace-nowrap shadow-2xs">
                            8.0 مل
                        </span>
                    </div>

                    <div class="bg-clinic-bg-subtle/80 hover:bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/60 flex items-center justify-between gap-2.5 transition-colors">
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <span class="font-black text-clinic-text block text-xs">أوجمنتين شراب • Augmentin</span>
                            <span class="text-[9.5px] text-clinic-muted block font-medium">Augmentin 457mg/5ml • مضاد حيوي</span>
                        </div>
                        <span id="dose-augmentin" class="font-mono font-black text-emerald-600 dark:text-emerald-400 text-xs bg-clinic-card px-2.5 py-1.5 rounded-xl border border-clinic-border shrink-0 whitespace-nowrap shadow-2xs">
                            4.0 مل / 12 ساعة
                        </span>
                    </div>
                </div>
                @else
                <!-- البروتوكولات والجرعات السريرية المعتمدة للبالغين -->
                <div class="space-y-2 text-xs">
                    <div class="bg-clinic-bg-subtle/80 hover:bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/60 flex items-center justify-between gap-2.5 transition-colors">
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-black text-clinic-text text-xs">باراسيتامول</span>
                                <span class="text-[10px] font-mono font-bold text-slate-500 bg-slate-200/70 dark:bg-slate-800 px-1.5 py-0.5 rounded">1000 mg</span>
                            </div>
                            <span class="text-[9.5px] text-clinic-muted block font-medium">مسكن آمن وخافض للحرارة عند اللزوم</span>
                        </div>
                        <span class="font-black text-clinic-primary text-[10.5px] bg-clinic-card px-2.5 py-1.5 rounded-xl border border-clinic-border shrink-0 whitespace-nowrap shadow-2xs">
                            قرص كل 8 ساعات
                        </span>
                    </div>

                    <div class="bg-clinic-bg-subtle/80 hover:bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/60 flex items-center justify-between gap-2.5 transition-colors">
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-black text-clinic-text text-xs">إيبوبروفين</span>
                                <span class="text-[10px] font-mono font-bold text-amber-700 dark:text-amber-400 bg-amber-500/15 px-1.5 py-0.5 rounded">600 mg</span>
                            </div>
                            <span class="text-[9.5px] text-clinic-muted block font-medium">مضاد للالتهاب ومسكن بعد الوجبات</span>
                        </div>
                        <span class="font-black text-amber-600 dark:text-amber-400 text-[10.5px] bg-clinic-card px-2.5 py-1.5 rounded-xl border border-clinic-border shrink-0 whitespace-nowrap shadow-2xs">
                            قرص بعد الأكل
                        </span>
                    </div>

                    <div class="bg-clinic-bg-subtle/80 hover:bg-clinic-bg-subtle p-3 rounded-2xl border border-clinic-border/60 flex items-center justify-between gap-2.5 transition-colors">
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-black text-clinic-text text-xs">أوجمنتين</span>
                                <span class="text-[10px] font-mono font-bold text-emerald-700 dark:text-emerald-400 bg-emerald-500/15 px-1.5 py-0.5 rounded">1 g</span>
                            </div>
                            <span class="text-[9.5px] text-clinic-muted block font-medium">مضاد حيوي واسع المجال بعد الطعام</span>
                        </div>
                        <span class="font-black text-emerald-600 dark:text-emerald-400 text-[10.5px] bg-clinic-card px-2.5 py-1.5 rounded-xl border border-clinic-border shrink-0 whitespace-nowrap shadow-2xs">
                            قرص / 12 ساعة
                        </span>
                    </div>
                </div>
                @endif

                <div class="pt-1.5">
                    <a href="{{ route('mobile.doctor-admin.rx-builder') }}" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-sm transition-transform active:scale-98 flex items-center justify-center gap-2">
                        <span>إدراج هذه الجرعات بالروشتة الحالية</span>
                        <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                    </a>
                </div>
            </div>
        </div>
    </x-slot:modals>

    <!-- 🔹 Scripts for Drawers & Interactive Calculators -->
    <script>
        function openLiveQueueDrawer() {
            const drawer = document.getElementById('live-queue-drawer');
            const sheet = document.getElementById('live-queue-sheet');
            if (!drawer || !sheet) return;
            drawer.classList.remove('opacity-0', 'pointer-events-none');
            drawer.classList.add('opacity-100', 'pointer-events-auto');
            setTimeout(() => {
                sheet.classList.remove('translate-y-full');
                sheet.classList.add('translate-y-0');
            }, 10);
        }

        function closeLiveQueueDrawer() {
            const drawer = document.getElementById('live-queue-drawer');
            const sheet = document.getElementById('live-queue-sheet');
            if (!drawer || !sheet) return;
            sheet.classList.remove('translate-y-0');
            sheet.classList.add('translate-y-full');
            setTimeout(() => {
                drawer.classList.remove('opacity-100', 'pointer-events-auto');
                drawer.classList.add('opacity-0', 'pointer-events-none');
            }, 300);
        }

        function openDoseCalcModal() {
            const modal = document.getElementById('dose-calc-modal');
            const card = document.getElementById('dose-calc-card');
            if (!modal || !card) return;
            modal.classList.remove('opacity-0', 'pointer-events-none');
            modal.classList.add('opacity-100', 'pointer-events-auto');
            setTimeout(() => {
                card.classList.remove('translate-y-full');
                card.classList.add('translate-y-0');
            }, 10);
        }

        function closeDoseCalcModal() {
            const modal = document.getElementById('dose-calc-modal');
            const card = document.getElementById('dose-calc-card');
            if (!modal || !card) return;
            card.classList.remove('translate-y-0');
            card.classList.add('translate-y-full');
            setTimeout(() => {
                modal.classList.remove('opacity-100', 'pointer-events-auto');
                modal.classList.add('opacity-0', 'pointer-events-none');
            }, 300);
        }

        function updateDoses(weight) {
            const w = parseFloat(weight);
            document.getElementById('calc-weight-display').textContent = w.toFixed(1) + ' كجم';

            // Paracetamol (Cetal 250/5ml): 15mg/kg => ml = (15 * w) / (250/5) = (15 * w) / 50 = 0.3 * w
            const cetalMl = (0.3 * w).toFixed(1);
            document.getElementById('dose-cetal').textContent = cetalMl + ' مل';

            // Ibuprofen (Brufen 100/5ml): 10mg/kg => ml = (10 * w) / 20 = 0.5 * w
            const brufenMl = (0.5 * w).toFixed(1);
            document.getElementById('dose-brufen').textContent = brufenMl + ' مل';

            // Augmentin 457/5ml: 45mg/kg/day divided in 2 => per dose = (22.5 * w) / (457/5) ~ (22.5 * w) / 91.4 = 0.246 * w
            const augMl = (0.25 * w).toFixed(1);
            document.getElementById('dose-augmentin').textContent = augMl + ' مل / 12 ساعة';
        }

        function callNextPatient() {
            if (window.showToast) {
                window.showToast('تم إرسال نداء الدور للمريض التالي على شاشة الانتظار وهاتفه 🔔', 'success');
            } else {
                alert('تم إرسال نداء الدور للمريض التالي على شاشة الانتظار وهاتفه 🔔');
            }
        }

        window.refreshDashboardQueue = function () {
            if (window.showToast) window.showToast('جاري تحديث بيانات الطابور والمؤشرات الحيوية... 🔄', 'info');
            setTimeout(() => {
                location.reload();
            }, 400);
        };
    </script>
</x-mobile.layout>