<x-mobile.layout :activeTab="'dashboard'">
    @php
        // Secretaries and nurses only see the screens their role lets them open.
        $canOpen = fn (string $screen) => \App\Support\DoctorAdminAccess::canOpen($screen);
    @endphp
    <x-slot:title>{{ __('غرفة قيادة وتحكم الطبيب |') }} {{ $data['doctor_name'] }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg">
        <!-- 🔹 1. Unified Master Header (Identical to Section 2 Home with Doctor Avatar & Live Dot) -->
        <x-mobile.header
            :showBack="false"
            :title="$data['doctor_name']"
            :subtitle="(!empty($data['clinic_on_vacation']) ? __('العيادة في إجازة') : __('مفتوحة للكشوفات')) . ' • ' . ($data['specialty_name'] ?? __('الطب العام'))"
            :avatar="$data['doctor_avatar'] ?? '/images/default-doctor.svg'"
            :showMenu="true"
            :showNotifications="true"
        />

        <!-- 🔹 2. Main Scrollable Container -->
        <div class="p-4 space-y-4 pb-36 text-start">

            <!-- 🌟 1. Flagship Hero Cockpit (Mesh Gradient + ECG Pulse - Identical to Section 2 Patient Card) -->
            <section class="mesh-gradient text-white rounded-3xl p-5 relative overflow-hidden shadow-lg border border-white/15 space-y-4">
                <!-- خلفية زخرفية ناعمة لخط النبض -->
                <div class="absolute inset-0 opacity-10 bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDgwIDQwIj48cGF0aCBkPSJNMCAyMEgxNUwyMCA1TDI1IDM1TDMwIDE1TDM1IDI1TDQwIDIwSDgwIiBmaWxsPSJub25lIiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PC9zdmc+')] bg-[length:80px_40px] pointer-events-none"></div>

                <div class="relative z-10 space-y-3.5">
                    <div class="flex flex-wrap gap-2">
                        @if ($canOpen('analytics'))
                        <a href="{{ route('mobile.doctor-admin.analytics') }}" class="rounded-xl bg-white/15 border border-white/20 px-3 py-2 text-xs font-bold flex items-center gap-1.5 hover:bg-white/25 transition-all">
                            <span class="material-symbols-outlined text-[16px]">bar_chart</span>
                            <span>{{ __('التحليلات والذكاء الإداري') }}</span>
                        </a>
                        @endif
                        @if ($canOpen('lab-reports'))
                        <a href="{{ route('mobile.doctor-admin.lab-reports') }}" class="rounded-xl bg-white/15 border border-white/20 px-3 py-2 text-xs font-bold flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">science</span>
                            <span>{{ __('التحاليل الواردة') }}</span>
                        </a>
                        @endif
                        @if ($canOpen('vitals-monitor'))
                        <a href="{{ route('mobile.doctor-admin.vitals-monitor') }}" class="rounded-xl bg-white/15 border border-white/20 px-3 py-2 text-xs font-bold flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">vital_signs</span>
                            <span>{{ __('مراقبة القياسات') }}</span>
                        </a>
                        @endif
                    </div>
                    <!-- رأس الكارت: الترحيب والحالة السريرية -->
                    <div class="flex justify-between items-center">
                        <div class="space-y-1">
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-bold text-white/95 border border-white/20 shadow-2xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                <span>{{ __('جلسة الكشف نشطة') }}</span>
                            </div>
                            <h2 class="text-base font-black text-white tracking-tight">{{ __('أهلاً بك،') }} {{ $data['doctor_name'] }}</h2>
                        </div>
                        <button type="button" onclick="window.refreshDashboardQueue()" title="{{ __('تحديث البيانات المباشرة') }}" class="w-9 h-9 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 flex items-center justify-center text-white shrink-0 shadow-xs transition-transform active:scale-90 cursor-pointer">
                            <span class="material-symbols-outlined text-[19px]">sync</span>
                        </button>
                    </div>

                    <!-- ملخص الحالة الحالية في غرفة الكشف (Glassmorphic Strip) -->
                    <div class="bg-black/25 rounded-2xl p-3 border border-white/15 space-y-2 text-xs text-white/95">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/25 text-emerald-300 border border-emerald-400/30 text-[10.5px] font-black">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                <span>{{ __('داخل غرفة الكشف الآن') }}</span>
                                <span class="font-mono text-white bg-white/15 px-1 rounded mr-1">#{{ $data['live_queue']['current_ticket'] }}</span>
                            </span>
                            @if ($canOpen('chat-inbox'))
                            <a href="{{ route('mobile.doctor-admin.chat-inbox') }}" class="bg-white hover:bg-white/90 text-clinic-primary font-black px-3.5 py-1.5 rounded-xl text-[11px] flex items-center gap-1 shadow-sm active:scale-95 transition-all shrink-0">
                                <span>{{ __('محادثة فورية') }}</span>
                                <span class="material-symbols-outlined text-[14px]">arrow_back</span>
                            </a>
                            @endif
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
                            <span class="text-[10px] text-white/80 font-bold whitespace-nowrap">{{ __('كشوفات اليوم') }}</span>
                            <span class="text-sm font-black text-white tracking-tight font-mono whitespace-nowrap">{{ $data['live_queue']['total_today'] ?? 0 }} {{ __('كشف') }}</span>
                            <span class="text-[9px] text-emerald-300 font-bold px-2 py-0.5 rounded-full bg-emerald-500/25 whitespace-nowrap">{{ $data['live_queue']['completed_count'] ?? 0 }} {{ __('مكتمل') }}</span>
                        </div>

                        <!-- 2. قيد الانتظار -->
                        @if ($canOpen('queue-manager'))
                        <a href="{{ route('mobile.doctor-admin.queue-manager') }}" class="bg-white/10 hover:bg-white/20 transition-all rounded-2xl p-2.5 border border-white/15 text-center flex flex-col items-center justify-between gap-1 shadow-2xs cursor-pointer active:scale-95">
                            <div class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-amber-200">
                                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">hourglass_top</span>
                            </div>
                            <span class="text-[10px] text-white/80 font-bold whitespace-nowrap">{{ __('قيد الانتظار') }}</span>
                            <span class="text-sm font-black text-white tracking-tight font-mono whitespace-nowrap">{{ $data['live_queue']['waiting_count'] }} {{ $data['patient_label'] ?? (!empty($data['is_pediatric']) ? __('أطفال') : __('مرضى')) }}</span>
                            <span class="text-[9px] text-amber-200 font-bold px-2 py-0.5 rounded-full bg-amber-500/25 whitespace-nowrap">{{ __('التالي: #') }}{{ $data['live_queue']['next_ticket'] }}</span>
                        </a>
                        @endif

                        <!-- 3. استشارات الفيديو -->
                        @if ($canOpen('video-calls'))
                        <a href="{{ route('mobile.doctor-admin.video-calls') }}" class="bg-white/10 hover:bg-white/20 transition-all rounded-2xl p-2.5 border border-white/15 text-center flex flex-col items-center justify-between gap-1 shadow-2xs cursor-pointer active:scale-95">
                            <div class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center text-rose-200">
                                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">videocam</span>
                            </div>
                            <span class="text-[10px] text-white/80 font-bold whitespace-nowrap">{{ __('كشف فيديو') }}</span>
                            <span class="text-sm font-black text-white tracking-tight font-mono whitespace-nowrap">{{ $data['telehealth_summary']['today_video_calls'] ?? 2 }} {{ __('مواعيد') }}</span>
                            <span class="text-[9px] text-rose-200 font-bold px-2 py-0.5 rounded-full bg-rose-500/25 whitespace-nowrap">{{ __('جاهز للربط') }}</span>
                        </a>
                        @endif
                    </div>


                </div>
            </section>

            <!-- 🌟 تنبيه الحجوزات المعلقة إن وجدت -->
            @if (!empty($data['pending_approvals_count']) && $data['pending_approvals_count'] > 0)
                @if ($canOpen('pending-approvals'))
                <a href="{{ route('mobile.doctor-admin.pending-approvals') }}" class="bg-gradient-to-r from-amber-500/15 via-amber-500/10 to-orange-500/15 border border-amber-500/30 rounded-2xl p-3 flex items-center justify-between gap-3 shadow-xs active:scale-[0.99] transition-all">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0 shadow-2xs">
                            <span class="material-symbols-outlined text-[20px] animate-pulse">pending_actions</span>
                        </div>
                        <div class="min-w-0">
                            <span class="text-xs font-black text-clinic-text block">{{ __('يوجد') }} {{ $data['pending_approvals_count'] }} {{ __('طلب حجز جديد بانتظار الاعتماد!') }}</span>
                            <span class="text-[10px] text-clinic-muted font-bold block">{{ __('انقر لمراجعة وتأكيد أو رفض مواعيد المرضى') }}</span>
                        </div>
                    </div>
                    <span class="material-symbols-outlined text-amber-600 text-[18px] shrink-0">chevron_left</span>
                </a>
                @endif
            @endif

            <!-- 🌟 2. Spotlight: الحالة القادمة في الطابور (Matches Section 2 Upcoming Spotlight Pattern) -->
            <section class="space-y-2.5">
                <div class="flex justify-between items-center px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">calendar_clock</span>
                        <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">{{ __('الحالة القادمة في طابور الانتظار') }}</h2>
                    </div>
                    @if ($canOpen('queue-manager'))
                    <a href="{{ route('mobile.doctor-admin.queue-manager') }}" class="text-clinic-primary text-[11px] font-bold hover:underline flex items-center gap-0.5 cursor-pointer">
                        <span>{{ __('عرض الكل') }}</span>
                        <span class="material-symbols-outlined text-[13px]">arrow_back</span>
                    </a>
                    @endif
                </div>

                <div class="bg-clinic-card border border-clinic-primary/20 rounded-2xl p-4 shadow-sm space-y-3.5 relative overflow-hidden">
                    <div class="absolute top-0 right-0 bottom-0 w-1 bg-clinic-primary"></div>

                    @if (empty($data['live_queue']['has_next']))
                    <div class="flex items-center gap-2.5 pr-1">
                        <div class="w-12 h-12 bg-clinic-bg-subtle border border-clinic-border rounded-xl flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[22px] text-clinic-muted">event_available</span>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-xs text-clinic-text font-black leading-tight">{{ $data['live_queue']['next_patient'] }}</h3>
                            <span class="text-clinic-muted text-[10px] mt-1 block">{{ $data['live_queue']['current_service'] }}</span>
                        </div>
                    </div>
                    @else
                    <!-- تفاصيل التذكرة والمريض -->
                    <div class="flex items-start justify-between gap-2.5 pr-1">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <!-- كبسولة التذكرة -->
                            <div class="w-12 h-12 bg-clinic-primary-light border border-clinic-primary/20 rounded-xl flex flex-col items-center justify-center shrink-0 shadow-2xs">
                                <span class="text-[9px] font-bold text-clinic-primary uppercase leading-none">{{ __('تذكرة') }}</span>
                                <span class="text-clinic-primary font-black text-base leading-none mt-1 font-mono">#{{ $data['live_queue']['next_ticket'] }}</span>
                            </div>
                            <!-- اسم المريض والخدمة -->
                            <div class="min-w-0">
                                <h3 class="text-xs text-clinic-text font-black leading-tight truncate">{{ $data['live_queue']['next_patient'] }}</h3>
                                <div class="flex items-center gap-1.5 text-clinic-muted text-[10px] mt-1 flex-wrap">
                                    @if (!empty($data['live_queue']['next_service']))
                                    <span class="font-medium text-clinic-text/80">{{ $data['live_queue']['next_service'] }}</span>
                                    @endif
                                    @if (!empty($data['live_queue']['next_time']))
                                    <span class="px-2 py-0.5 rounded-md bg-clinic-bg-subtle text-clinic-muted font-bold text-[9.5px] border border-clinic-border font-mono" dir="ltr">{{ $data['live_queue']['next_time'] }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- شارة الانتظار -->
                        <span class="px-2 py-0.5 bg-amber-500/10 text-amber-600 dark:text-amber-400 font-bold rounded-full text-[9px] flex items-center gap-1 border border-amber-500/20 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                            <span>{{ __('بالانتظار الآن') }}</span>
                        </span>
                    </div>

                    <!-- أزرار الإجراء السريع -->
                    <div class="pt-2 flex items-center justify-between border-t border-clinic-border/40 gap-2">
                        @if ($canOpen('queue-manager'))
                        <a href="{{ route('mobile.doctor-admin.queue-manager') }}" class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-2.5 rounded-xl flex items-center justify-center gap-1.5 shadow-sm transition-all active:scale-95">
                            <span class="material-symbols-outlined text-[16px]">volume_up</span>
                            <span>{{ __('نداء الدور التالي') }}</span>
                        </a>
                        @endif

                        @if ($canOpen('chat-inbox'))
                        <a href="{{ route('mobile.doctor-admin.chat-inbox') }}" class="px-4 py-2.5 bg-clinic-card border border-clinic-border text-clinic-text hover:bg-clinic-bg-subtle rounded-xl text-xs font-bold transition-all flex items-center gap-1 shrink-0">
                            <span class="material-symbols-outlined text-[15px] text-clinic-primary">chat</span>
                            <span>{{ __('شات الحالة') }}</span>
                        </a>
                        @endif
                    </div>
                    @endif
                </div>
            </section>

            <!-- 🌟 3. Direct Clinical Services Grid (Matches Section 2 Quick Actions 2x2 Layout) -->
            <section class="space-y-3">
                <div class="flex justify-between items-center px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">medical_services</span>
                        <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">{{ __('خدمات وإجراءات العيادة الفورية') }}</h2>
                    </div>
                    <span class="text-[10px] text-clinic-muted font-bold">{{ __('مهام الطبيب السريرية') }}</span>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <!-- 1. استشارات الفيديو كول -->
                    @if ($canOpen('video-calls'))
                    <a href="{{ route('mobile.doctor-admin.video-calls') }}" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-clinic-primary/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-clinic-primary-light text-clinic-primary group-hover:bg-clinic-primary group-hover:text-white transition-all flex items-center justify-center border border-clinic-primary/15 shadow-2xs">
                                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">videocam</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-clinic-primary-light text-clinic-primary text-[9px] font-bold border border-clinic-primary/15">
                                {{ __('أونلاين') }}
                            </span>
                        </div>
                        <div>
                            <span class="text-xs text-clinic-text font-bold block group-hover:text-clinic-primary transition-colors">{{ __('استشارات الفيديو كول') }}</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">{{ __('الكشف والمتابعة الطبية أونلاين') }}</span>
                        </div>
                    </a>
                    @endif

                    <!-- 2. جدول ومواعيد العيادة -->
                    @if ($canOpen('schedules'))
                    <a href="{{ route('mobile.doctor-admin.schedules') }}" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-indigo-500/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 group-hover:bg-indigo-600 group-hover:text-white transition-all flex items-center justify-center border border-indigo-500/15 shadow-2xs">
                                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">calendar_month</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-indigo-500/10 text-indigo-600 dark:text-indigo-300 text-[9px] font-bold border border-indigo-500/15 font-mono">
                                {{ __('مواعيد اليوم') }}
                            </span>
                        </div>
                        <div>
                            <span class="text-xs text-clinic-text font-bold block group-hover:text-indigo-600 transition-colors">{{ __('جدول ومواعيد العيادة') }}</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">{{ __('ساعات العمل والفروع والحجوزات') }}</span>
                        </div>
                    </a>
                    @endif

                    <!-- 3. شات واستشارات المرضى -->
                    @if ($canOpen('chat-inbox'))
                    <a href="{{ route('mobile.doctor-admin.chat-inbox') }}" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-rose-500/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98 relative">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 group-hover:bg-rose-600 group-hover:text-white transition-all flex items-center justify-center border border-rose-500/15 shadow-2xs">
                                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">chat</span>
                            </div>
                            @if (!empty($data['unread_chat_messages_count']))
                            <span class="px-2 py-0.5 rounded-full bg-rose-500/10 text-rose-600 dark:text-rose-300 text-[9px] font-bold flex items-center gap-1 border border-rose-500/15">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                                {{ __(':count غير مقروء', ['count' => $data['unread_chat_messages_count']]) }}
                            </span>
                            @endif
                        </div>
                        <div>
                            <span class="text-xs text-clinic-text font-bold block group-hover:text-rose-600 transition-colors">{{ __('استشارات الشات الطبي') }}</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">{{ !empty($data['is_pediatric']) ? __('محادثات وصور تحاليل الأمهات') : __('محادثات وتقارير المراجعين') }}</span>
                        </div>
                    </a>
                    @endif

                    <!-- 4. بنك الأسئلة والاستشارات -->
                    @if ($canOpen('qa-management'))
                    <a href="{{ route('mobile.doctor-admin.qa-management') }}" class="bg-clinic-card rounded-2xl p-3.5 flex flex-col justify-between gap-3 border border-clinic-border hover:border-teal-500/40 hover:-translate-y-0.5 transition-all duration-200 shadow-2xs hover:shadow-sm group active:scale-98">
                        <div class="flex justify-between items-start">
                            <div class="w-10 h-10 rounded-xl bg-teal-500/10 text-teal-600 dark:text-teal-400 group-hover:bg-teal-600 group-hover:text-white transition-all flex items-center justify-center border border-teal-500/15 shadow-2xs">
                                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">quiz</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-teal-500/10 text-teal-600 dark:text-teal-300 text-[9px] font-bold border border-teal-500/15">
                                {{ __('استشارات') }}
                            </span>
                        </div>
                        <div>
                            <span class="text-xs text-clinic-text font-bold block group-hover:text-teal-600 transition-colors">{{ __('بنك الأسئلة والاستشارات') }}</span>
                            <span class="text-[10px] text-clinic-muted block mt-0.5">{{ __('إجابات وتوجيهات الحالات') }}</span>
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
                        <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">{{ __('مؤشرات الأداء والعيادة اليوم') }}</h2>
                    </div>
                    @if ($canOpen('finance'))
                    <a href="{{ route('mobile.doctor-admin.finance') }}" class="text-clinic-primary text-[11px] font-bold hover:underline flex items-center gap-0.5">
                        <span>{{ __('التقارير المالية') }}</span>
                        <span class="material-symbols-outlined text-[13px]">arrow_back</span>
                    </a>
                    @endif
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
                        <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">{{ __('إدارة وتشغيل أقسام العيادة') }}</h2>
                    </div>
                    @if ($canOpen('settings'))
                    <a href="{{ route('mobile.doctor-admin.settings') }}" class="text-clinic-primary text-[11px] font-bold hover:underline flex items-center gap-0.5">
                        <span>{{ __('كل الإعدادات') }}</span>
                        <span class="material-symbols-outlined text-[13px]">arrow_back</span>
                    </a>
                    @endif
                </div>

                <!-- موديول 1: التشغيل والخدمات الطبية -->
                <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/60 shadow-2xs overflow-hidden">
                    <div class="bg-clinic-bg-subtle/80 px-3.5 py-2 flex items-center justify-between">
                        <span class="text-[10px] font-black text-clinic-text flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">clinical_notes</span>
                            <span>{{ __('الخدمات الطبية والأدوات السريرية') }}</span>
                        </span>
                        <span class="text-[9px] text-clinic-muted font-bold">{{ __('5 أقسام') }}</span>
                    </div>

                    @if ($canOpen('patients'))
                    <a href="{{ route('mobile.doctor-admin.patients') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center border border-emerald-500/20 shrink-0 group-hover:bg-emerald-500 group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">folder_shared</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-emerald-600 transition-colors">{{ __('سجل وملفات كافة مرضى العيادة') }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ __('تصفح كافة المرضى المسجلين وبياناتهم دون انتظار حجز موعد') }}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-[10px] font-black whitespace-nowrap">
                                {{ $data['registered_patients_count'] ?? 0 }} {{ __('مريض') }}
                            </span>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </div>
                    </a>
                    @endif

                    @if ($canOpen('video-calls'))
                    <a href="{{ route('mobile.doctor-admin.video-calls') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center border border-emerald-500/20 shrink-0 group-hover:bg-emerald-500 group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">videocam</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-emerald-600 transition-colors">{{ __('استشارات الفيديو كول') }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ __('جلسات الكشف عن بعد والمكالمات المرئية للمرضى') }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                    @endif

                    @if ($canOpen('qa-management'))
                    <a href="{{ route('mobile.doctor-admin.qa-management') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center border border-indigo-500/20 shrink-0 group-hover:bg-indigo-500 group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">quiz</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-indigo-600 transition-colors">{{ !empty($data['is_pediatric']) ? __('بنك استشارات الأمهات (FAQ)') : __('بنك الأسئلة والاستشارات (FAQ)') }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ !empty($data['is_pediatric']) ? __('إجابات استفسارات الرضاعة والتغذية والأسئلة الشائعة') : __('الإجابات المعتمدة عن الأسئلة الطبية الشائعة') }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                    @endif

                    @if ($canOpen('prescriptions'))
                    <a href="{{ route('mobile.doctor-admin.prescriptions') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center border border-clinic-primary/15 shrink-0 group-hover:bg-clinic-primary group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">prescriptions</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-clinic-primary transition-colors">{{ __('الروشتات الطبية الإلكترونية') }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ __('كتابة وإصدار وتوثيق الروشتات الرقمية والجرعات') }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                    @endif

                    @if ($canOpen('refills'))
                    <a href="{{ route('mobile.doctor-admin.refills') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/20 shrink-0 group-hover:bg-amber-500 group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">autorenew</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-amber-600 transition-colors">{{ __('طلبات إعادة صرف الدواء') }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ __('مراجعة وتجديد الروشتات المخولة بالتكرار أو طلب كشف جديد') }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                    @endif
                </div>

                <!-- موديول 2: الفروع والإعدادات والهوية -->
                <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/60 shadow-2xs overflow-hidden">
                    <div class="bg-clinic-bg-subtle/80 px-3.5 py-2 flex items-center justify-between">
                        <span class="text-[10px] font-black text-clinic-text flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">settings_applications</span>
                            <span>{{ __('إعدادات الفروع والتحكم الإداري') }}</span>
                        </span>
                        <span class="text-[9px] text-clinic-muted font-bold">{{ __('7 أقسام') }}</span>
                    </div>

                    @if ($canOpen('pending-approvals'))
                    <a href="{{ route('mobile.doctor-admin.pending-approvals') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/20 shrink-0 group-hover:bg-amber-500 group-hover:text-white transition-colors relative">
                                <span class="material-symbols-outlined text-[17px]">pending_actions</span>
                                @if (!empty($data['pending_approvals_count']) && $data['pending_approvals_count'] > 0)
                                    <span class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-amber-500 rounded-full ring-2 ring-clinic-card animate-pulse"></span>
                                @endif
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-amber-600 transition-colors">{{ __('اعتمادات الحجوزات المعلقة') }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ __('مراجعة وتأكيد أو رفض مواعيد المرضى الجديدة') }}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            @if (!empty($data['pending_approvals_count']) && $data['pending_approvals_count'] > 0)
                                <span class="px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-400 text-[10px] font-black whitespace-nowrap">
                                    {{ $data['pending_approvals_count'] }} {{ __('معلق') }}
                                </span>
                            @endif
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </div>
                    </a>
                    @endif

                    @if ($canOpen('calendar'))
                    <a href="{{ route('mobile.doctor-admin.calendar') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center border border-indigo-500/20 shrink-0 group-hover:bg-indigo-600 group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">calendar_month</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-indigo-600 transition-colors">{{ __('رزنامة مواعيد العيادة المستقبلية') }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ __('جدول كشوفات الأيام القادمة والشهور') }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                    @endif

                    @if ($canOpen('schedules'))
                    <a href="{{ route('mobile.doctor-admin.schedules') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center border border-clinic-primary/15 shrink-0 group-hover:bg-clinic-primary group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">calendar_month</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-clinic-primary transition-colors">{{ __('مواعيد العمل وفروع العيادة') }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ __('المعادي والتجمع الخامس • إدارة ساعات الكشف') }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                    @endif

                    @if ($canOpen('services-pricing'))
                    <a href="{{ route('mobile.doctor-admin.services-pricing') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/20 shrink-0 group-hover:bg-amber-500 group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">sell</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-amber-600 transition-colors">{{ __('تسعير وإدارة الخدمات') }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ __('أسعار الكشف والاستشارة وباقات العلاج') }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                    @endif

                    @if ($canOpen('staff'))
                    <a href="{{ route('mobile.doctor-admin.staff') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center border border-indigo-500/20 shrink-0 group-hover:bg-indigo-600 group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">group</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-indigo-600 transition-colors">{{ __('طاقم عمل العيادة والمساعدين') }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ __('السكرتارية والتمريض وحسابات الدخول') }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                    @endif

                    @if ($canOpen('roles'))
                    <a href="{{ route('mobile.doctor-admin.roles') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center border border-purple-500/20 shrink-0 group-hover:bg-purple-600 group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">security</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-purple-600 transition-colors">{{ __('الأدوار والصلاحيات') }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ __('مجموعات الصلاحيات وباقات صلاحيات الموظفين') }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                    @endif

                    @if ($canOpen('settings'))
                    <a href="{{ route('mobile.doctor-admin.settings') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center border border-clinic-primary/15 shrink-0 group-hover:bg-clinic-primary group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">tune</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-clinic-primary transition-colors">{{ __('إعدادات وقواعد العيادة الشاملة') }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ __('حالة الكشف اللحظية والتنبيهات وسياسات الحجز') }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                    @endif
                </div>

                <!-- موديول 3: المالية والتسويق -->
                <div class="bg-clinic-card rounded-2xl border border-clinic-border divide-y divide-clinic-border/60 shadow-2xs overflow-hidden">
                    <div class="bg-clinic-bg-subtle/80 px-3.5 py-2 flex items-center justify-between">
                        <span class="text-[10px] font-black text-clinic-text flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[14px] text-clinic-primary">account_balance_wallet</span>
                            <span>{{ __('المالية والتسويق') }}</span>
                        </span>
                        <span class="text-[9px] text-clinic-muted font-bold">{{ __('5 أقسام') }}</span>
                    </div>

                    @php
                        $activeStaffUser = auth('staff')->user();
                        $canManageSubscriptions = ! $activeStaffUser
                            || $activeStaffUser->staff_type === 'doctor'
                            || $activeStaffUser->hasPermission('manage_subscriptions');
                    @endphp
                    @if ($canManageSubscriptions)
                        @if ($canOpen('subscription'))
                        <a href="{{ route('mobile.doctor-admin.subscription') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0 group-hover:bg-clinic-primary group-hover:text-white transition-colors">
                                    <span class="material-symbols-outlined text-[17px]">workspace_premium</span>
                                </div>
                                <div>
                                    <span class="text-xs font-bold text-clinic-text block group-hover:text-clinic-primary transition-colors">{{ __('باقتي والاشتراكات بالمنصة') }}</span>
                                    <span class="text-[9.5px] text-clinic-muted block">{{ __('عرض الباقة، التجديد أونلاين، والترقية أو إضافة ميزات') }}</span>
                                </div>
                            </div>
                            <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                        </a>
                        @endif
                    @endif

                    @if ($canOpen('payment-methods'))
                    <a href="{{ route('mobile.doctor-admin.payment-methods') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center border border-emerald-500/20 shrink-0 group-hover:bg-emerald-500 group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">account_balance_wallet</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-emerald-600 transition-colors">{{ __('وسائل الدفع ومستحقات العيادة') }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ __('الحسابات البنكية ومحافظ الكاش وبوابات الدفع الإلكتروني') }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                    @endif

                    @if ($canOpen('coupons'))
                    <a href="{{ route('mobile.doctor-admin.coupons') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/20 shrink-0 group-hover:bg-amber-500 group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">confirmation_number</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-amber-600 transition-colors">{{ __('كوبونات الخصم والعروض الترويجية') }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ __('إنشاء وتحديد نسب الخصم ومواعيد صلاحية الأكواد') }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                    @endif

                    @if ($canOpen('analytics'))
                    <a href="{{ route('mobile.doctor-admin.analytics') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center border border-purple-500/20 shrink-0 group-hover:bg-purple-600 group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">insights</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-purple-600 transition-colors">{{ __('لوحة التقارير والذكاء الإداري') }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ __('نسب الحضور والإلغاء، أوقات الذروة، ونمو المرضى') }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                    @endif

                    @if ($canOpen('finance'))
                    <a href="{{ route('mobile.doctor-admin.finance') }}" class="p-3.5 flex items-center justify-between hover:bg-clinic-bg-subtle transition-colors group">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center border border-blue-500/20 shrink-0 group-hover:bg-blue-500 group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[17px]">payments</span>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-clinic-text block group-hover:text-blue-600 transition-colors">{{ __('التقارير المالية والتحصيل') }}</span>
                                <span class="text-[9.5px] text-clinic-muted block">{{ __('إيرادات الكشوفات وخدمات العيادة وتحليل الدخل') }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-[16px] text-clinic-muted">chevron_left</span>
                    </a>
                    @endif
                </div>
            </section>

        </div>

    </div>


    <!-- 🔹 Scripts for Calculators & Dashboard Actions -->
    <script>
        window.refreshDashboardQueue = function () {
            if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('جاري تحديث بيانات الطابور والمؤشرات الحيوية...')) }}, 'info');
            setTimeout(() => {
                location.reload();
            }, 400);
        };
    </script>
</x-mobile.layout>
