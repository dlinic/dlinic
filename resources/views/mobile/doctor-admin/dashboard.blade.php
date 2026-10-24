<x-mobile.layout :activeTab="'home'">
    <x-slot:title>غرفة قيادة وتحكم الطبيب | د. سارة أحمد حسن</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 1. Header -->
        <header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40">
            <div class="flex items-center gap-3">
                <a href="/mobile/home" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors" title="الرئيسية">
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </a>
                <div class="text-right">
                    <h1 class="text-sm font-black text-clinic-text">{{ $data['doctor_name'] }}</h1>
                    <p class="text-[10px] text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                        <span>{{ $data['clinic_status'] }}</span>
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-1.5">
                <a href="{{ route('mobile.doctor-admin.settings') }}" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-clinic-muted hover:text-clinic-primary flex items-center justify-center transition-colors" title="التحكم وإعدادات العيادة">
                    <span class="material-symbols-outlined text-[18px]">settings</span>
                </a>
                <a href="{{ route('mobile.doctor-admin.branding') }}" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-clinic-muted hover:text-clinic-primary flex items-center justify-center transition-colors" title="الهوية والبراند">
                    <span class="material-symbols-outlined text-[18px]">palette</span>
                </a>
            </div>
        </header>

        <!-- 🔹 2. Main Scrollable Container -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-28 text-right">

            <!-- 🌟 شريط تنبيه الاستشارات عن بُعد والمكالمات الواردة (Telehealth Ribbon) -->
            @if(isset($data['telehealth_summary']))
                <div class="bg-gradient-to-r from-sky-500/15 via-indigo-500/10 to-transparent border border-sky-500/30 rounded-2xl p-3 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-xl bg-sky-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                            <span class="material-symbols-outlined text-[18px]">video_call</span>
                        </span>
                        <div>
                            <span class="text-xs font-black text-clinic-text block">لديك {{ $data['telehealth_summary']['today_video_calls'] }} كشف فيديو اليوم</span>
                            <span class="text-[9px] text-clinic-muted font-bold">{{ $data['telehealth_summary']['unanswered_qa'] }} استشارات شات بانتظار رد الطبيبة</span>
                        </div>
                    </div>

                    <a href="{{ route('mobile.doctor-admin.video-calls') }}" class="bg-sky-600 hover:bg-sky-700 text-white text-[10px] font-black px-3 py-1.5 rounded-xl shadow-xs transition-transform active:scale-95 flex items-center gap-1">
                        <span>غرفة الفيديو</span>
                        <span class="material-symbols-outlined text-[12px]">chevron_left</span>
                    </a>
                </div>
            @endif

            <!-- 🌟 كارت غرفة الكشف وطابور الانتظار اللحظي (Live Clinic Room & Queue) -->
            <div class="bg-gradient-to-br from-clinic-card to-sky-500/5 rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <h4 class="text-xs font-black text-clinic-text">غرفة الكشف الآن</h4>
                    </div>
                    <span class="text-[9px] font-mono font-bold text-sky-600 dark:text-sky-400 bg-sky-500/10 px-2.5 py-0.5 rounded-full border border-sky-500/20">
                        تذكرة #{{ $data['live_queue']['current_ticket'] }}
                    </span>
                </div>

                <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/50 flex items-center justify-between">
                    <div class="space-y-0.5">
                        <h5 class="text-xs font-black text-clinic-text">{{ $data['live_queue']['current_patient'] }}</h5>
                        <p class="text-[10px] text-clinic-muted font-bold">{{ $data['live_queue']['current_service'] }}</p>
                    </div>

                    <a href="{{ route('mobile.doctor-admin.rx-builder') }}" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[10px] font-black px-3 py-1.5 rounded-xl shadow-xs transition-transform active:scale-95 flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px]">edit_document</span>
                        <span>فتح الروشتة</span>
                    </a>
                </div>

                <!-- شريط التالي في الطابور وأزرار التحكم بالدور -->
                <div class="flex items-center justify-between pt-1 text-[10px] text-clinic-muted font-bold border-t border-clinic-border/40">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[15px] text-amber-500">skip_next</span>
                        <span>التالي: <strong class="text-clinic-text">{{ $data['live_queue']['next_patient'] }}</strong></span>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" onclick="openLiveQueueDrawer()" class="text-sky-600 dark:text-sky-400 font-black hover:underline flex items-center gap-0.5">
                            <span>طابور اليوم ({{ $data['live_queue']['waiting_count'] }})</span>
                        </button>
                        <span>•</span>
                        <button type="button" onclick="callNextPatient()" class="text-emerald-600 dark:text-emerald-400 font-black flex items-center gap-0.5 hover:underline">
                            <span>نداء الدور</span>
                            <span class="material-symbols-outlined text-[13px]">volume_up</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- 🌟 أزرار العمل السريع: حاسبة الطوارئ ونداء الدور -->
            <div class="grid grid-cols-2 gap-2">
                <button type="button" onclick="openDoseCalcModal()" class="bg-clinic-card border border-clinic-border hover:border-clinic-primary/50 text-clinic-text p-3 rounded-2xl flex items-center justify-center gap-2 transition-all shadow-2xs">
                    <span class="material-symbols-outlined text-[18px] text-rose-500">calculate</span>
                    <span class="text-xs font-black">حاسبة طوارئ الأطفال</span>
                </button>

                <a href="{{ route('mobile.doctor-admin.rx-builder') }}" class="bg-clinic-card border border-clinic-border hover:border-clinic-primary/50 text-clinic-text p-3 rounded-2xl flex items-center justify-center gap-2 transition-all shadow-2xs">
                    <span class="material-symbols-outlined text-[18px] text-clinic-primary">receipt_long</span>
                    <span class="text-xs font-black">إصدار روشتة ذكية</span>
                </a>
            </div>

            <!-- 🌟 شبكة المؤشرات الحيوية اليومية (KPIs) -->
            <div class="grid grid-cols-2 gap-2.5">
                @foreach ($data['kpis'] as $kpi)
                    <div class="bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs space-y-2 hover:border-clinic-primary/30 transition-all">
                        <div class="flex items-center justify-between">
                            <div class="w-8 h-8 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">{{ $kpi['icon'] }}</span>
                            </div>
                            <span class="text-[9px] font-mono font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-md">{{ $kpi['trend'] }}</span>
                        </div>

                        <div>
                            <span class="text-base font-black text-clinic-text font-mono block leading-tight">{{ $kpi['value'] }} <small class="text-[10px] font-bold text-clinic-muted font-cairo">{{ $kpi['unit'] }}</small></span>
                            <span class="text-[10px] text-clinic-muted font-bold block mt-0.5">{{ $kpi['label'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- 🌟 السجلات والاستشارات الرقمية للأطفال (Clinical Records & Telehealth) -->
            <div class="space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <h5 class="text-xs font-black text-clinic-text">الملفات والاستشارات الطبية للأطفال</h5>
                    <span class="text-[9px] font-bold text-clinic-primary bg-clinic-primary-soft px-2 py-0.5 rounded-lg">تحديث لحظي</span>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <a href="{{ route('mobile.doctor-admin.patients') }}" class="p-3 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/50 shadow-2xs text-center space-y-1.5 transition-all group">
                        <div class="w-9 h-9 rounded-xl bg-sky-500/10 text-sky-600 dark:text-sky-400 flex items-center justify-center mx-auto group-hover:scale-105 transition-transform">
                            <span class="material-symbols-outlined text-[20px]">folder_shared</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-extrabold text-clinic-text block leading-tight">سجل الأطفال</span>
                            <span class="text-[8px] font-bold text-clinic-muted font-mono block mt-0.5">284 ملف</span>
                        </div>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.chat-inbox') }}" class="p-3 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/50 shadow-2xs text-center space-y-1.5 transition-all group relative">
                        <span class="absolute top-2 right-2 w-2 h-2 rounded-full bg-rose-500 animate-ping"></span>
                        <div class="w-9 h-9 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center mx-auto group-hover:scale-105 transition-transform">
                            <span class="material-symbols-outlined text-[20px]">chat</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-extrabold text-clinic-text block leading-tight">شات الأمهات</span>
                            <span class="text-[8px] font-bold text-rose-500 font-mono block mt-0.5">3 غير مقروء</span>
                        </div>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.refill-approvals') }}" class="p-3 rounded-2xl bg-clinic-card border border-clinic-border hover:border-clinic-primary/50 shadow-2xs text-center space-y-1.5 transition-all group">
                        <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center mx-auto group-hover:scale-105 transition-transform">
                            <span class="material-symbols-outlined text-[20px]">verified</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-extrabold text-clinic-text block leading-tight">إعادة الصرف</span>
                            <span class="text-[8px] font-bold text-amber-600 font-mono block mt-0.5">3 طلبات</span>
                        </div>
                    </a>
                </div>
            </div>

            <!-- 🌟 إجراءات إكلينيكية سريعة (Clinical Quick Actions) -->
            <div class="space-y-2.5">
                <h5 class="text-xs font-black text-clinic-text px-1">إجراءات إكلينيكية سريعة</h5>

                <div class="grid grid-cols-2 gap-2">
                    @foreach ($data['quick_actions'] as $action)
                        <a href="{{ $action['url'] }}" class="{{ $action['color'] }} p-3.5 rounded-2xl shadow-xs flex items-center gap-2.5 transition-transform active:scale-98">
                            <span class="material-symbols-outlined text-[20px] shrink-0">{{ $action['icon'] }}</span>
                            <span class="text-xs font-black leading-tight">{{ $action['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- 🌟 روابط إدارة وتشغيل أقسام العيادة الشاملة -->
            <div class="space-y-2.5">
                <h5 class="text-xs font-black text-clinic-text px-1">أدوات وتشغيل العيادة بالكامل</h5>

                <div class="bg-clinic-card rounded-3xl border border-clinic-border divide-y divide-clinic-border/50 shadow-2xs overflow-hidden">
                    <a href="{{ route('mobile.doctor-admin.settings') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors bg-sky-500/5">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-sky-600 dark:text-sky-400">tune</span>
                            <div>
                                <span class="text-xs font-black text-clinic-text block">التحكم وإعدادات العيادة الشاملة</span>
                                <span class="text-[9px] text-clinic-muted block">حالة الكشف، قواعد الانتظار، الاستشارات، والتنبيهات</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.patients') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-sky-600 dark:text-sky-400">folder_shared</span>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">دليل وسجلات ملفات الأطفال</span>
                                <span class="text-[9px] text-clinic-muted block">منحنيات النمو WHO، سجل التطعيمات، والروشتات السابقة</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.chat-inbox') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-rose-600 dark:text-rose-400">chat</span>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">استشارات الشات الطبي للأمهات</span>
                                <span class="text-[9px] text-clinic-muted block">معاينة صور الطفح الجلدي والتحاليل والتسجيلات الصوتية</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.refill-approvals') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-amber-600 dark:text-amber-400">verified</span>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">طلبات إعادة صرف الأدوية</span>
                                <span class="text-[9px] text-clinic-muted block">مراجعة وتجديد الوصفات الطبية وفحص الأمان السريري</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.medical-reports') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-sky-600 dark:text-sky-400">school</span>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">مُولّد التقارير والشهادات والإجازات المدرسية</span>
                                <span class="text-[9px] text-clinic-muted block">إصدار أعذار غياب المدرسة، لياقة النادي، وتصريح السفر الجوي</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.qa-management') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-indigo-600 dark:text-indigo-400">quiz</span>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">بنك الأسئلة واستشارات الأمهات (FAQ)</span>
                                <span class="text-[9px] text-clinic-muted block">الرد على استفسارات الرضاعة والتغذية ونشر الأسئلة الشائعة</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.vaccines-tracker') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-emerald-600 dark:text-emerald-400">vaccines</span>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">سجل التطعيمات ومخزون ثلاجة الأمصال</span>
                                <span class="text-[9px] text-clinic-muted block">متابعة الأطفال المستحقين للتطعيم وحرارة سلسلة التبريد</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.clinic-profile') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-clinic-primary">local_hospital</span>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">الملف التعريفي للعيادة</span>
                                <span class="text-[9px] text-clinic-muted block">الهوية، حالة الاشتراك، وميزات الباقة</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.staff') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-sky-600 dark:text-sky-400">group</span>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">إدارة الطاقم والمساعدين</span>
                                <span class="text-[9px] text-clinic-muted block">السكرتارية والتمريض وصلاحيات الوصول</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.schedules') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-emerald-600 dark:text-emerald-400">calendar_month</span>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">مواعيد العمل والفروع</span>
                                <span class="text-[9px] text-clinic-muted block">إدارة أيام وساعات الكشف ومدة الفترات</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.services-pricing') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-amber-600 dark:text-amber-400">sell</span>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">إدارة الخدمات والأسعار</span>
                                <span class="text-[9px] text-clinic-muted block">أسعار الكشوفات وباقات الأطفال والزيارات المنزلية</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.finance') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-indigo-600 dark:text-indigo-400">account_balance_wallet</span>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">التقارير المالية والأرباح</span>
                                <span class="text-[9px] text-clinic-muted block">صافي الإيرادات ومصادر الدخل الشهرية</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.coupons') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-rose-600 dark:text-rose-400">redeem</span>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">كوبونات الخصم والعروض</span>
                                <span class="text-[9px] text-clinic-muted block">إدارة أكواد الخصم الترويجية للحجوزات</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.audit-logs') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px] text-slate-500">security</span>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block">سجل النشاط وتدقيق الأمان</span>
                                <span class="text-[9px] text-clinic-muted block">سجل العمليات والوصول للنظام وعناوين IP</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                </div>
            </div>

        </div>

        <!-- 🔹 3. درج وقائمة طابور الانتظار اللحظي (Live Queue Bottom Sheet) -->
        <div id="live-queue-drawer" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 opacity-0 pointer-events-none transition-opacity duration-300 flex items-end justify-center">
            <div id="live-queue-sheet" class="w-full max-w-md bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 transform translate-y-full transition-transform duration-300 max-h-[85vh] overflow-y-auto text-right">
                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">format_list_numbered</span>
                        </span>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">طابور الانتظار اللحظي بالعيادة</h3>
                            <span class="text-[9px] text-clinic-muted font-bold block">{{ $data['live_queue']['waiting_count'] }} أطفال بانتظار الدخول</span>
                        </div>
                    </div>
                    <button type="button" onclick="closeLiveQueueDrawer()" class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center">
                        <span class="material-symbols-outlined text-[16px]">close</span>
                    </button>
                </div>

                <!-- بطاقات المرضى في الطابور -->
                <div class="space-y-2.5">
                    @foreach ($data['live_queue']['queue_patients'] as $qp)
                        <div class="bg-clinic-bg-subtle rounded-2xl p-3 border border-clinic-border/60 space-y-2 {{ $qp['status'] === 'inside' ? 'border-emerald-500/50 bg-emerald-500/5' : '' }}">
                            <div class="flex items-start justify-between">
                                <div class="space-y-0.5">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-mono font-black text-clinic-primary bg-clinic-card px-2 py-0.5 rounded-lg border border-clinic-border">
                                            #{{ $qp['ticket'] }}
                                        </span>
                                        <h4 class="text-xs font-black text-clinic-text">{{ $qp['name'] }}</h4>
                                    </div>
                                    <p class="text-[10px] text-clinic-muted font-bold">{{ $qp['service'] }} • <span class="font-mono text-sky-600 dark:text-sky-400">{{ $qp['age'] }}</span></p>
                                </div>

                                <span class="text-[9px] font-bold px-2 py-0.5 rounded-full {{ $qp['status'] === 'inside' ? 'bg-emerald-500/10 text-emerald-600' : 'bg-slate-500/10 text-slate-500' }}">
                                    {{ $qp['status_label'] }}
                                </span>
                            </div>

                            <div class="pt-1 flex items-center justify-between border-t border-clinic-border/40 text-[10px]">
                                <span class="text-clinic-muted font-mono">الوصول: {{ $qp['arrival_time'] }}</span>

                                <div class="flex items-center gap-1.5">
                                    <a href="{{ route('mobile.doctor-admin.rx-builder') }}" class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[9px] font-black px-2.5 py-1 rounded-xl shadow-xs transition-transform active:scale-95">
                                        روشتة
                                    </a>
                                    <a href="tel:{{ $qp['mother_phone'] }}" class="w-7 h-7 rounded-xl bg-clinic-card text-clinic-text border border-clinic-border flex items-center justify-center">
                                        <span class="material-symbols-outlined text-[13px]">call</span>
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

        <!-- 🔹 4. مودال حاسبة طوارئ الأطفال السريعة (Pediatric Emergency Dose Calculator) -->
        <div id="dose-calc-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 opacity-0 pointer-events-none transition-opacity duration-300 flex items-end justify-center">
            <div id="dose-calc-card" class="w-full max-w-md bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 transform translate-y-full transition-transform duration-300 text-right">
                <div class="flex items-center justify-between pb-2 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">calculate</span>
                        </span>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">حاسبة طوارئ الأطفال السريعة</h3>
                            <span class="text-[9px] text-clinic-muted font-bold block">حساب الجرعات فورياً حسب الوزن</span>
                        </div>
                    </div>
                    <button type="button" onclick="closeDoseCalcModal()" class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center">
                        <span class="material-symbols-outlined text-[16px]">close</span>
                    </button>
                </div>

                <!-- حقل وزن الطفل التفاعلي -->
                <div class="space-y-1">
                    <div class="flex items-center justify-between text-xs font-bold text-clinic-text">
                        <span>وزن الطفل بالكيلوجرام:</span>
                        <span id="calc-weight-display" class="font-mono text-sm text-sky-600 dark:text-sky-400 font-black">16.0 كجم</span>
                    </div>
                    <input type="range" id="calc-weight-slider" min="3" max="40" step="0.5" value="16" class="w-full accent-clinic-primary cursor-pointer" oninput="updateDoses(this.value)" />
                </div>

                <!-- جدول الجرعات المحسوبة تلقائياً -->
                <div class="space-y-2 text-xs">
                    <div class="bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border/50 flex items-center justify-between">
                        <div>
                            <span class="font-black text-clinic-text block">سيتال شراب (Paracetamol 250mg/5ml)</span>
                            <span class="text-[9px] text-clinic-muted">15 مجم / كجم عند الحرارة</span>
                        </div>
                        <span id="dose-cetal" class="font-mono font-black text-clinic-primary text-xs bg-clinic-card px-2.5 py-1 rounded-xl border border-clinic-border">
                            4.8 مل
                        </span>
                    </div>

                    <div class="bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border/50 flex items-center justify-between">
                        <div>
                            <span class="font-black text-clinic-text block">بروفين شراب (Ibuprofen 100mg/5ml)</span>
                            <span class="text-[9px] text-clinic-muted">10 مجم / كجم بعد الأكل</span>
                        </div>
                        <span id="dose-brufen" class="font-mono font-black text-amber-600 dark:text-amber-400 text-xs bg-clinic-card px-2.5 py-1 rounded-xl border border-clinic-border">
                            8.0 مل
                        </span>
                    </div>

                    <div class="bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border/50 flex items-center justify-between">
                        <div>
                            <span class="font-black text-clinic-text block">أوجمنتين (Augmentin 457mg/5ml)</span>
                            <span class="text-[9px] text-clinic-muted">45 مجم / كجم / يوم مقسمة</span>
                        </div>
                        <span id="dose-augmentin" class="font-mono font-black text-emerald-600 dark:text-emerald-400 text-xs bg-clinic-card px-2.5 py-1 rounded-xl border border-clinic-border">
                            4.0 مل / 12 ساعة
                        </span>
                    </div>
                </div>

                <div class="pt-2">
                    <a href="{{ route('mobile.doctor-admin.rx-builder') }}" class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-3 rounded-2xl shadow-xs transition-transform active:scale-98 flex items-center justify-center gap-1.5">
                        <span>إدراج هذه الجرعات بالروشتة الحالية</span>
                        <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                    </a>
                </div>
            </div>
        </div>

    </div>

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
                window.showToast('تم إرسال نداء الدور للمريض التالي على شاشة الانتظار وهاتف ولي الأمر 🔔', 'success');
            } else {
                alert('تم إرسال نداء الدور للمريض التالي على شاشة الانتظار وهاتف ولي الأمر 🔔');
            }
        }
    </script>
</x-mobile.layout>