@php
    // The quick medical record needs the medical-records permission (the doctor always has it).
    $emrViewer = auth('staff')->user() ?? \Modules\Clinic\Models\ClinicStaff::find(session('active_staff_id') ?? session('active_doctor_id'));
    $canOpenEmr = \App\Support\DoctorAdminAccess::allows($emrViewer, 'mobile.doctor-admin.patients.emr.quick');
@endphp
<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>{{ __('إدارة وتنظيم طابور العيادة -') }} {{ $data['clinic_name'] ?? __('العيادة') }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <!-- 🔹 1. رأس الصفحة القياسي (مع زر الرجوع للوحة التحكم) -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                :backUrl="route('mobile.doctor-admin.dashboard')"
                :title="__('إدارة وتنظيم طابور العيادة')"
                :subtitle="__('متابعة وترتيب دخول الكشوفات لحظياً')"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 2. المحتوى القابل للتمرير -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-6 text-start" id="queue-manager-container">

            <!-- 🌟 2.1 شريط ملخص الطابور والتحكم السريع -->
            <div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-4 shadow-xs space-y-3">
                <div class="grid grid-cols-3 gap-2 text-center">
                    <div class="bg-clinic-bg-subtle/80 rounded-2xl p-2.5 border border-clinic-border/50 space-y-0.5">
                        <span class="text-[10px] text-clinic-muted font-bold block">{{ __('إجمالي اليوم') }}</span>
                        <span class="text-sm font-black text-clinic-text font-mono block">{{ $data['live_queue']['total_today'] ?? 0 }}</span>
                        <span class="text-[9px] text-emerald-600 font-bold block">{{ $data['live_queue']['completed_count'] ?? 0 }} {{ __('مكتمل') }}</span>
                    </div>
                    <div class="bg-clinic-primary/5 rounded-2xl p-2.5 border border-clinic-primary/20 space-y-0.5">
                        <span class="text-[10px] text-clinic-primary font-bold block">{{ __('بالانتظار الآن') }}</span>
                        <span class="text-sm font-black text-clinic-primary font-mono block" id="summary-waiting-count">{{ $data['live_queue']['waiting_count'] ?? 0 }}</span>
                        <span class="text-[9px] text-clinic-muted font-bold block">{{ __('التالي: #') }}{{ $data['live_queue']['next_ticket'] ?? '—' }}</span>
                    </div>
                    <div class="bg-emerald-500/5 rounded-2xl p-2.5 border border-emerald-500/20 space-y-0.5">
                        <span class="text-[10px] text-emerald-600 font-bold block">{{ __('داخل الغرفة') }}</span>
                        <span class="text-sm font-black text-emerald-600 font-mono block">#{{ $data['live_queue']['current_ticket'] ?? '—' }}</span>
                        <span class="text-[9px] text-emerald-500 font-bold block flex items-center justify-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>{{ __('نشط الآن') }}</span>
                        </span>
                    </div>
                </div>

                <!-- زر فتح مودال الحجز المباشر (Walk-in) -->
                <button type="button" data-on-click="openWalkInModal()" class="w-full bg-gradient-to-r from-clinic-primary/15 via-clinic-primary/10 to-clinic-accent/15 hover:from-clinic-primary/20 hover:to-clinic-accent/20 text-clinic-primary border border-clinic-primary/30 rounded-2xl py-3 px-4 text-xs font-black flex items-center justify-center gap-2 transition-all active:scale-[0.98] shadow-xs cursor-pointer">
                    <span class="material-symbols-outlined text-[19px]">person_add</span>
                    <span>{!! str_replace('(Walk-in)', '<bdi class="whitespace-nowrap">(Walk-in)</bdi>', e(__('+ تسجيل حجز مباشر بالعيادة (Walk-in)'))) !!}</span>
                </button>

                @php
                    $queueStaff = auth('staff')->user();
                    $canScanCheckIn = $queueStaff && (strtolower((string) $queueStaff->staff_type) === 'doctor'
                        || $queueStaff->hasPermission('check_in_patient')
                        || $queueStaff->hasPermission('manage_appointments'));
                @endphp
                @if ($canScanCheckIn)
                    <!-- Scan the patient's ticket: checks them in (works with no internet too) -->
                    <button type="button" data-on-click="window.scanPatientForCheckIn && window.scanPatientForCheckIn()" class="w-full mt-2 bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border rounded-2xl py-3 px-4 text-xs font-black flex items-center justify-center gap-2 transition-all active:scale-[0.98] cursor-pointer">
                        <span class="material-symbols-outlined text-[19px] text-clinic-primary">qr_code_scanner</span>
                        <span>{{ __('mobile.offline.scan_button') }}</span>
                    </button>
                @endif
            </div>

            <!-- 🌟 2.2 تعليمات ترتيب الطابور -->
            <div class="flex items-center justify-between px-1">
                <h4 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-clinic-primary"></span>
                    <span>{{ __('كشوفات وحالات الطابور اللحظي') }}</span>
                </h4>
                <span class="text-[10px] text-clinic-muted font-bold flex items-center gap-1">
                    <span class="material-symbols-outlined text-[13px]">drag_indicator</span>
                    <span>{{ __('اسحب لإعادة الترتيب') }}</span>
                </span>
            </div>

            <!-- 🌟 2.3 قائمة بطاقات المرضى بالطابور -->
            @php
                // A secretary or nurse without the prescription permission gets no "write prescription" button (the screen answers 403).
                $canWritePrescriptions = \App\Support\DoctorAdminAccess::canOpen('prescriptions.create');
                // Chat with the patient: only for staff whose chat inbox opens (the nurse gets 403 there).
                $canOpenChat = \App\Support\DoctorAdminAccess::canOpen('chat-inbox');
                // "Cash received": the doctor or anyone with the appointments permission.
                $queueStaff = auth('staff')->user();
                $canCollectCash = $queueStaff && ($queueStaff->staff_type === 'doctor' || $queueStaff->hasPermission('manage_appointments'));
            @endphp
            <div id="live-queue-patient-list" class="space-y-3">
                @php
                    // Patients who arrived first (in queue order), then the bookings not here yet.
                    $queuePatients = collect($data['live_queue']['queue_patients'] ?? [])
                        ->sortBy(fn ($p) => ($p['status'] ?? '') === 'not_arrived' ? 1 : 0)->values()->all();
                    $notArrivedCount = collect($queuePatients)->where('status', 'not_arrived')->count();
                    $notArrivedHeadingShown = false;
                @endphp
                @forelse ($queuePatients as $index => $qp)
                    @if (($qp['status'] ?? '') === 'not_arrived' && ! $notArrivedHeadingShown)
                        @php $notArrivedHeadingShown = true; @endphp
                        <div class="not-arrived-heading flex items-center gap-2 pt-2 text-[11px] font-black text-clinic-muted">
                            <span class="material-symbols-outlined text-[16px]">schedule</span>
                            <span>{{ __('لم يصلوا بعد') }} ({{ $notArrivedCount }})</span>
                            <span class="flex-1 h-px bg-clinic-border/70"></span>
                        </div>
                    @endif
                    @php
                        $notArrived = ($qp['status'] ?? '') === 'not_arrived';
                        $isInside = ($qp['status'] === 'inside');
                        // A finished or no-show visit gets no queue actions (admit, notify, no-show).
                        $isDone = in_array($qp['status'], ['completed', 'served', 'no_show'], true);
                        $owesAfterVisit = !empty($qp['unpaid_after_visit']);
                        $isNext = str_contains($qp['status_label'] ?? '', __('التالي'));
                    @endphp
                    <div id="patient-row-{{ $qp['ticket'] }}" data-ticket="{{ $qp['ticket'] }}" data-status="{{ $qp['status'] }}" class="patient-queue-card bg-clinic-card rounded-2xl border p-3.5 space-y-3 shadow-xs hover:border-clinic-primary/40 transition-all text-start {{ $isInside ? 'border-emerald-500/40 bg-emerald-500/5 ring-1 ring-emerald-500/20' : ($owesAfterVisit ? 'border-rose-500/60 bg-rose-500/5 ring-1 ring-rose-500/30' : 'border-clinic-border/80') }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="ticket-badge w-10 h-10 rounded-2xl {{ $isInside ? 'bg-emerald-500 text-white shadow-xs' : 'bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 shadow-2xs' }} font-mono font-black flex items-center justify-center text-xs shrink-0">
                                    #{{ $qp['ticket'] }}
                                </span>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <h4 class="text-xs font-black text-clinic-text truncate">{{ $qp['name'] }}</h4>
                                        @if (!empty($qp['family_label']))
                                            <span class="inline-flex items-center gap-0.5 text-[9.5px] font-black text-clinic-primary bg-clinic-primary-light border border-clinic-primary/15 rounded-md px-1.5 py-0.5"><span class="material-symbols-outlined text-[12px]">family_restroom</span>{{ $qp['family_label'] }}</span>
                                        @endif
                                        @if (!empty($qp['is_walkin']))
                                            <span class="bg-amber-500/10 text-amber-600 border border-amber-500/20 text-[9px] font-bold px-1.5 py-0.2 rounded-md">{{ __('حجز عيادة') }}</span>
                                        @endif
                                    </div>
                                    <p class="text-[10px] text-clinic-muted font-bold truncate mt-0.5">{{ $qp['service'] }} • <span class="font-mono text-clinic-primary">{{ $qp['age'] }}</span></p>
                                    @if (!empty($qp['family_confirm_pending']) && !empty($qp['patient_id']))
                                        <div class="mt-1.5 rounded-xl border border-amber-500/30 bg-amber-500/10 p-2 space-y-1.5" data-family-confirm="{{ $qp['patient_id'] }}">
                                            <p class="text-[10px] font-black text-amber-800 dark:text-amber-300">{{ __('عيلة على التطبيق حجزتله بالرقم القومي، وله ملف قديم هنا. هو نفس الشخص؟') }}</p>
                                            <div class="flex gap-1.5">
                                                <button type="button" data-on-click="confirmFamilyFile({{ $qp['patient_id'] }}, true)" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[10px] font-black cursor-pointer">{{ __('أيوه، نفس الشخص') }}</button>
                                                <button type="button" data-on-click="confirmFamilyFile({{ $qp['patient_id'] }}, false)" class="px-2.5 py-1 rounded-lg bg-clinic-bg-subtle border border-clinic-border text-clinic-text text-[10px] font-black cursor-pointer">{{ __('لا، شخص تاني') }}</button>
                                            </div>
                                        </div>
                                    @endif
                                    @if (!empty($qp['payment_line']))
                                        <span class="staff-payment-line inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-lg text-[10px] font-black border {{ $owesAfterVisit ? 'bg-rose-500/10 text-rose-600 dark:text-rose-300 border-rose-500/30' : 'bg-amber-500/10 text-amber-700 dark:text-amber-300 border-amber-500/25' }}">
                                            <span class="material-symbols-outlined text-[12px]">payments</span>{{ $qp['payment_line'] }}
                                        </span>
                                        @if ($owesAfterVisit)
                                            <span class="block mt-1 text-[10px] font-black text-rose-600 dark:text-rose-300">{{ __('انتهى الكشف ولم يتم تحصيل المبلغ') }}</span>
                                        @endif
                                    @endif
                                </div>
                            </div>

                            <div class="status-badge-container shrink-0">
                                @if ($isInside)
                                    <span class="inline-flex items-center gap-1.5 text-[10px] font-black bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 px-2.5 py-1 rounded-xl shadow-2xs">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        <span>{{ __('داخل غرفة الكشف الآن') }}</span>
                                    </span>
                                @elseif ($isNext)
                                    <span class="inline-flex items-center gap-1.5 text-[10px] font-black bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 px-2.5 py-1 rounded-xl shadow-2xs">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        <span>{{ $qp['status_label'] }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold bg-slate-500/10 text-slate-500 dark:text-slate-400 border border-slate-500/20 px-2.5 py-1 rounded-xl">
                                        {{ $qp['status_label'] }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- شريط العمليات التشغيلية (أيقونات فقط للأدوات والسحب) -->
                        <div class="pt-2 border-t border-clinic-border/50 flex items-center justify-between text-xs gap-2">
                            <div class="flex items-center gap-1 text-[11px] text-clinic-muted font-mono font-bold shrink-0">
                                <span class="material-symbols-outlined text-[14px] text-clinic-primary">schedule</span>
                                <span>{{ __('الوصول:') }} {{ $qp['arrival_time'] }}</span>
                            </div>

                            <div class="action-buttons-container flex items-center gap-1.5 flex-wrap">
                                @if ($isInside)
                                    @if (!empty($qp['patient_id']) && $canOpenEmr)
                                        <button type="button" data-on-click="openEmrModal(@js($qp['patient_id']), @js($qp['name']))" class="h-8 px-2 rounded-xl bg-indigo-500/10 hover:bg-indigo-500 text-indigo-600 hover:text-white border border-indigo-500/25 flex items-center gap-1 text-[11px] font-bold shadow-2xs transition-all active:scale-95 cursor-pointer" title="{{ __('الملف السريري EMR') }}">
                                            <span class="material-symbols-outlined text-[15px]">clinical_notes</span>
                                            <span>EMR</span>
                                        </button>

@if ($canWritePrescriptions)
                                        <a href="{{ route('mobile.doctor-admin.prescriptions.create', ['patient_id' => $qp['patient_id']]) }}" class="h-8 px-2 rounded-xl bg-clinic-primary-soft hover:bg-clinic-primary text-clinic-primary hover:text-white border border-clinic-primary/25 flex items-center gap-1 text-[11px] font-bold shadow-2xs transition-all active:scale-95" title="{{ __('كتابة روشتة إلكترونية') }}">
                                            <span class="material-symbols-outlined text-[15px]">prescriptions</span>
                                            <span>{{ __('روشتة') }}</span>
                                        </a>
                                        @endif
                                    @endif

                                    @if ($canOpenChat)
                                    <a href="{{ route('mobile.doctor-admin.chat-inbox') }}" class="h-8 px-2 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white flex items-center gap-1 text-[11px] font-bold shadow-2xs transition-all active:scale-95" title="{{ __('محادثة المريض') }}">
                                        <span class="material-symbols-outlined text-[15px]">chat</span>
                                        <span>{{ __('محادثة') }}</span>
                                    </a>
                                    @endif

                                    <button type="button" data-on-click="finishExamination({{ Js::from((string) $qp['ticket']) }}, {{ Js::from((string) $qp['name']) }}, {{ Js::from((string) ($qp['id'] ?? '')) }})" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-rose-500/10 dark:bg-slate-800 text-slate-700 hover:text-rose-600 border border-clinic-border/70 flex items-center justify-center transition-all active:scale-90 shadow-2xs cursor-pointer" title="{{ __('إنهاء الكشف والخروج') }}">
                                        <span class="material-symbols-outlined text-[16px] text-emerald-600 hover:text-rose-600">check_circle</span>
                                    </button>
                                @elseif (! $isDone)
                                    @if (!empty($qp['patient_id']) && $canOpenEmr)
                                        <button type="button" data-on-click="openEmrModal(@js($qp['patient_id']), @js($qp['name']))" class="w-8 h-8 rounded-xl bg-indigo-500/10 hover:bg-indigo-500 text-indigo-600 hover:text-white border border-indigo-500/25 flex items-center justify-center transition-all active:scale-90 shadow-2xs cursor-pointer" title="{{ __('الملف السريري EMR') }}">
                                            <span class="material-symbols-outlined text-[16px]">clinical_notes</span>
                                        </button>
                                    @endif

                                    @if ($notArrived)
                                    <!-- وصل: تسجيل حضور المريض يدوياً (بدون مسح الرمز) -->
                                    <button type="button" data-on-click="checkInQueuePatient(this, @js($qp['id'] ?? ''), @js($qp['name']))" class="h-8 px-2.5 rounded-xl bg-emerald-500/10 hover:bg-emerald-500 text-emerald-700 dark:text-emerald-300 hover:text-white border border-emerald-500/25 flex items-center gap-1 text-[11px] font-black transition-all active:scale-95 shadow-2xs cursor-pointer" title="{{ __('تسجيل وصول المريض') }}">
                                        <span class="material-symbols-outlined text-[16px]">how_to_reg</span>
                                        <span>{{ __('وصل') }}</span>
                                    </button>
                                    @else
                                    <!-- زر إدخال المريض (أيقونة فقط) -->
                                    <button type="button" data-on-click="admitPatientToRoom(@js((string) $qp['ticket']), @js((string) $qp['name']), @js((string) ($qp['id'] ?? '')))" class="w-8 h-8 rounded-xl bg-emerald-500/10 hover:bg-emerald-500 text-emerald-600 hover:text-white border border-emerald-500/25 flex items-center justify-center transition-all active:scale-90 shadow-2xs cursor-pointer" title="{{ __('دخول غرفة الكشف') }}">
                                        <span class="material-symbols-outlined text-[17px]">meeting_room</span>
                                    </button>
                                    @endif

                                    <!-- زر إرسال إشعار فوري (أيقونة فقط) -->
                                    <button type="button" data-on-click="sendPatientNotification(this, @js($qp['id'] ?? ''))" class="w-8 h-8 rounded-xl bg-clinic-primary/10 hover:bg-clinic-primary text-clinic-primary hover:text-white border border-clinic-primary/25 flex items-center justify-center transition-all active:scale-90 shadow-2xs cursor-pointer" title="{{ __('إرسال إشعار واهتزاز لهاتف المريض') }}">
                                        <span class="material-symbols-outlined text-[17px]">notifications_active</span>
                                    </button>

                                    <!-- زر تسجيل عدم حضور (No-Show) -->
                                    @if (!empty($qp['appointment_id']) || !empty($qp['id']))
                                        <button type="button" data-on-click="markQueueNoShow({{ Js::from((string) ($qp['appointment_id'] ?? $qp['id'])) }}, {{ Js::from((string) ($qp['name'])) }})" class="w-8 h-8 rounded-xl bg-amber-500/10 hover:bg-amber-500 text-amber-600 hover:text-white border border-amber-500/25 flex items-center justify-center transition-all active:scale-90 shadow-2xs cursor-pointer" title="{{ __('تسجيل عدم حضور (No-Show)') }}">
                                            <span class="material-symbols-outlined text-[16px]">person_off</span>
                                        </button>
                                    @endif

                                    <!-- أيقونة السحب لترتيب الأدوار (Drag Handle) -->
                                    <div class="drag-handle w-8 h-8 rounded-xl bg-clinic-bg-subtle/80 hover:bg-clinic-card text-clinic-muted hover:text-clinic-text border border-clinic-border/50 flex items-center justify-center cursor-grab active:cursor-grabbing transition-all shadow-2xs select-none" title="{{ __('اسحب لإعادة ترتيب الدور') }}">
                                        <span class="material-symbols-outlined text-[18px]">drag_indicator</span>
                                    </div>
                                @endif

                                @if ($canCollectCash && (float) ($qp['cash_due'] ?? 0) > 0)
                                    <button type="button" data-on-click="markCashReceived(@js($qp['id']), @js($qp['name']), this)" class="cash-received-btn h-8 px-2 rounded-xl {{ $owesAfterVisit ? 'bg-rose-500 hover:bg-rose-600 text-white border-rose-500' : 'bg-amber-500/10 hover:bg-amber-500 text-amber-700 dark:text-amber-300 hover:text-white border-amber-500/30' }} border flex items-center gap-1 text-[11px] font-black shadow-2xs transition-all active:scale-95 cursor-pointer" title="{{ __('تم استلام المبلغ') }}">
                                        <span class="material-symbols-outlined text-[15px]">price_check</span>
                                        <span>{{ __('تم استلام المبلغ') }}</span>
                                    </button>
                                @endif

                                <!-- زر الاتصال السريع (أيقونة) -->
                                <a href="tel:{{ $qp['mother_phone'] }}" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-card text-clinic-text border border-clinic-border/60 flex items-center justify-center transition-all active:scale-90 shadow-2xs shrink-0" title="{{ __('اتصال') }}">
                                    <span class="material-symbols-outlined text-[15px] text-emerald-600 dark:text-emerald-400">call</span>
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="bg-clinic-card rounded-2xl border border-clinic-border p-5 text-center text-sm text-clinic-muted" role="status">
                        {{ __('لا يوجد مرضى مسجلون في طابور هذا اليوم.') }}
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- 🔹 3. شريط النداء السفلي الثابت (مساحة الفوتر الحصرية للشاشة) -->
    <x-slot:footer>
        <div class="p-3 sm:p-4 bg-clinic-card border-t border-clinic-border/60">
            <button type="button" data-on-click="callNextPatient()" class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white text-xs font-black py-3.5 px-4 rounded-2xl shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-[19px]">campaign</span>
                <span id="call-next-btn-text">{{ __('نداء الدور للمريض التالي (تذكرة #') }}{{ $data['live_queue']['next_ticket'] ?? '—' }})</span>
            </button>
        </div>
    </x-slot:footer>

    <!-- 🔹 Modals Slot: مودال الحجز المباشر بالعيادة (Walk-in Modal) -->
    <x-slot:modals>
        <div id="walkin-modal" class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs z-[70] {{ request()->has('open_walkin') ? 'opacity-100 pointer-events-auto' : 'opacity-0 pointer-events-none' }} transition-opacity duration-300 flex items-end justify-center">
            <div id="walkin-modal-card" class="w-full bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 transform {{ request()->has('open_walkin') ? 'translate-y-0' : 'translate-y-full' }} transition-transform duration-300 text-start select-none max-h-[85%] overflow-y-auto hide-scrollbar">
                <!-- مقبض سحب علوي -->
                <div class="w-12 h-1.5 bg-clinic-border/80 rounded-full mx-auto -mt-1 mb-1"></div>

                <!-- رأس المودال -->
                <div class="flex items-center justify-between pb-2.5 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2.5">
                        <span class="w-10 h-10 rounded-2xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shrink-0 shadow-2xs">
                            <span class="material-symbols-outlined text-[20px]">person_add</span>
                        </span>
                        <div>
                            <h3 class="text-xs font-black text-clinic-text">{!! str_replace('(Walk-in)', '<bdi class="whitespace-nowrap">(Walk-in)</bdi>', e(__('تسجيل حجز مباشر بالعيادة (Walk-in)'))) !!}</h3>
                            <span class="text-[9.5px] text-clinic-muted font-bold block">{{ __('تسجيل مريض حاضر بالاستقبال فورياً ومنحه دوراً بالطابور') }}</span>
                        </div>
                    </div>
                    <button type="button" data-on-click="closeWalkInModal()" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center transition-transform active:scale-90 cursor-pointer shadow-2xs">
                        <span class="material-symbols-outlined text-[17px]">close</span>
                    </button>
                </div>

                <!-- حقول الحجز المباشر -->
                <div class="space-y-3 pt-1">
                    <x-mobile.doctor-admin.walkin-patient-picker prefix="walkin">
                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-text block">{{ __('اسم المريض بالكامل') }} <span class="text-rose-500">*</span></label>
                        <input type="text" id="walkin-name" placeholder="{{ __('مثال: ياسمين أحمد محمود') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden" />
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="space-y-1">
                            <label class="text-[11px] font-bold text-clinic-text block">{{ __('رقم الهاتف') }}</label>
                            <input type="tel" id="walkin-phone" placeholder="01xxxxxxxxx" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:border-clinic-primary outline-hidden dir-ltr text-start" />
                        </div>
                        <div class="space-y-1">
                            <label class="text-[11px] font-bold text-clinic-text block">{{ __('السن') }}</label>
                            <input type="text" id="walkin-age" data-walkin-age placeholder="{{ __('مثال: 29 سنة') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden" />
                        </div>
                    </div>
                    </x-mobile.doctor-admin.walkin-patient-picker>

                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-text block">{{ __('الفرع') }} <span class="text-rose-500">*</span></label>
                        <select id="walkin-branch" required data-on-change="filterWalkInServices()" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden">
                            <option value="">{{ __('اختر الفرع') }}</option>
                            @foreach (($data['walk_in']['branches'] ?? collect()) as $branch)
                                <option value="{{ $branch['id'] }}">{{ $branch['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-text block">{{ __('الطبيب المسؤول') }} <span class="text-rose-500">*</span></label>
                        <select id="walkin-doctor" required class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden">
                            <option value="">{{ __('اختر الطبيب') }}</option>
                            @foreach (($data['walk_in']['doctors'] ?? collect()) as $doctor)
                                <option value="{{ $doctor['id'] }}">{{ $doctor['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-text block">{{ __('الخدمة الطبية') }} <span class="text-rose-500">*</span></label>
                        <select id="walkin-service" required class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden">
                            <option value="">{{ __('اختر الخدمة') }}</option>
                            @foreach (($data['walk_in']['services'] ?? collect()) as $service)
                                <option value="{{ $service['id'] }}" data-branch-id="{{ $service['branch_id'] ?? '' }}">{{ $service['title'] }} - {{ number_format((float) $service['price'], 0) }} {{ __('ج.م') }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- زر الإدراج الفوري -->
                <div class="pt-2">
                    <button type="button" data-on-click="submitWalkInPatient()" class="w-full bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white text-xs font-black py-3 px-4 rounded-2xl shadow-md shadow-clinic-primary/25 hover:shadow-lg active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer">
                        <span class="material-symbols-outlined text-[18px]">add_task</span>
                        <span>{{ __('إدراج المريض فوراً في طابور اليوم ⚡') }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- مودال الملف السريري السريع (Quick EMR Modal) -->
        <div id="emr-modal" class="absolute inset-0 bg-slate-900/60 backdrop-blur-xs z-[70] opacity-0 pointer-events-none transition-opacity duration-300 flex items-end justify-center">
            <div id="emr-modal-card" class="w-full bg-clinic-card border-t border-clinic-border rounded-t-[32px] p-5 space-y-4 transform translate-y-full transition-transform duration-300 text-start select-none max-h-[85%] overflow-y-auto hide-scrollbar">
                <!-- مقبض سحب علوي -->
                <div class="w-12 h-1.5 bg-clinic-border/80 rounded-full mx-auto -mt-1 mb-1"></div>

                <!-- رأس المودال -->
                <div class="flex items-center justify-between pb-2.5 border-b border-clinic-border/60">
                    <div class="flex items-center gap-2.5">
                        <span class="w-10 h-10 rounded-2xl bg-indigo-500/10 text-indigo-600 border border-indigo-500/20 flex items-center justify-center shrink-0 shadow-2xs">
                            <span class="material-symbols-outlined text-[20px]">clinical_notes</span>
                        </span>
                        <div>
                            <h3 id="emr-patient-title" class="text-xs font-black text-clinic-text">{{ __('الملف السريري للمريض') }}</h3>
                            <span id="emr-patient-subtitle" class="text-[9.5px] text-clinic-muted font-bold block">{{ __('مراجعة فورية للحساسية والتاريخ المرضي') }}</span>
                        </div>
                    </div>
                    <button type="button" data-on-click="closeEmrModal()" class="w-8 h-8 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center transition-transform active:scale-90 cursor-pointer shadow-2xs">
                        <span class="material-symbols-outlined text-[17px]">close</span>
                    </button>
                </div>

                <!-- محتوى الـ EMR -->
                <div id="emr-content-area" class="space-y-3">
                    <div class="py-8 text-center text-clinic-muted text-xs font-bold flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-[20px] animate-spin">progress_activity</span>
                        <span>{{ __('جاري تحميل الملف السريري...') }}</span>
                    </div>
                </div>

                <!-- أزرار الإجراء السريع -->
                <div id="emr-footer-actions" class="pt-2 flex items-center gap-2">
@if ($canWritePrescriptions)
                    <a id="emr-write-rx-link" href="#" class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-2.5 px-3 rounded-xl shadow-xs transition-all flex items-center justify-center gap-1.5 active:scale-95">
                        <span class="material-symbols-outlined text-[16px]">prescriptions</span>
                        <span>{{ __('كتابة روشتة جديدة') }}</span>
                    </a>
                    @endif
                    <a id="emr-full-link" href="#" class="px-3.5 py-2.5 bg-clinic-card border border-clinic-border text-clinic-text hover:bg-clinic-bg-subtle text-xs font-bold rounded-xl transition-all flex items-center gap-1 shadow-2xs active:scale-95">
                        <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                        <span>{{ __('الملف الكامل') }}</span>
                    </a>
                </div>
            </div>
        </div>
    </x-slot:modals>

    <!-- 🔹 Scripts for Queue Operations, Modal & Drag & Drop -->
    <script nonce="{{ $cspNonce ?? '' }}">
        async function confirmFamilyFile(patientId, same) {
            try {
                const res = await fetch(`/mobile/doctor-admin/patients/${patientId}/family-confirm`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                    body: JSON.stringify({ same }),
                });
                const data = await res.json().catch(() => ({}));
                if (window.showToast) window.showToast({ type: res.ok ? 'success' : 'error', message: data.message || '' });
                if (res.ok) document.querySelectorAll(`[data-family-confirm="${patientId}"]`).forEach((el) => el.remove());
            } catch (_) {}
        }
        function openWalkInModal() {
            const modal = document.getElementById('walkin-modal');
            const card = document.getElementById('walkin-modal-card');
            if (!modal || !card) return;
            modal.classList.remove('opacity-0', 'pointer-events-none');
            modal.classList.add('opacity-100', 'pointer-events-auto');
            setTimeout(() => {
                card.classList.remove('translate-y-full');
                card.classList.add('translate-y-0');
                walkinPickerReset('walkin', true);
            }, 10);
        }

        function closeWalkInModal() {
            const modal = document.getElementById('walkin-modal');
            const card = document.getElementById('walkin-modal-card');
            if (!modal || !card) return;
            card.classList.remove('translate-y-0');
            card.classList.add('translate-y-full');
            setTimeout(() => {
                modal.classList.remove('opacity-100', 'pointer-events-auto');
                modal.classList.add('opacity-0', 'pointer-events-none');
            }, 300);
        }

        function filterWalkInServices() {
            const branchId = document.getElementById('walkin-branch')?.value || '';
            const serviceSelect = document.getElementById('walkin-service');
            if (!serviceSelect) return;

            serviceSelect.value = '';
            for (const option of serviceSelect.options) {
                if (!option.value) continue;
                const serviceBranchId = option.dataset.branchId || '';
                option.hidden = serviceBranchId !== '' && serviceBranchId !== branchId;
            }
        }

        // Patients write their own name, allergies and notes: never put them in HTML unescaped.
        function qmEsc(value) {
            return String(value ?? '').replace(/[&<>"'`]/g, (ch) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", "\"": "&quot;", "'": "&#39;", "`": "&#96;" }[ch]));
        }

        async function openEmrModal(patientId, patientName) {
            const modal = document.getElementById('emr-modal');
            const card = document.getElementById('emr-modal-card');
            const content = document.getElementById('emr-content-area');
            const rxLink = document.getElementById('emr-write-rx-link');
            const fullLink = document.getElementById('emr-full-link');
            if (!modal || !card || !content) return;

            document.getElementById('emr-patient-title').textContent = patientName || {{ \Illuminate\Support\Js::from(__('الملف السريري للمريض')) }};
            if (rxLink) rxLink.href = `/mobile/doctor-admin/prescriptions/create?patient_id=${patientId}`;
            fullLink.href = `/mobile/doctor-admin/patients/${patientId}/emr`;

            content.innerHTML = `
                <div class="py-8 text-center text-clinic-muted text-xs font-bold flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-[20px] animate-spin">progress_activity</span>
                    <span>${ {{ \Illuminate\Support\Js::from(__('جاري تحميل الملف السريري...')) }} }</span>
                </div>
            `;

            modal.classList.remove('opacity-0', 'pointer-events-none');
            modal.classList.add('opacity-100', 'pointer-events-auto');
            setTimeout(() => {
                card.classList.remove('translate-y-full');
                card.classList.add('translate-y-0');
            }, 10);

            try {
                const res = await fetch(`/mobile/doctor-admin/patients/${patientId}/emr/quick`);
                const json = await res.json();
                if (!json.success || !json.patient) {
                    content.innerHTML = `<div class="p-4 text-center text-rose-500 text-xs font-bold">${qmEsc(json.message) || {{ \Illuminate\Support\Js::from(__('تعذر تحميل الملف السريري.')) }}}</div>`;
                    return;
                }

                const p = json.patient;
                let allergiesHtml = p.has_allergies
                    ? `<div class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 flex items-start gap-2 text-rose-700 dark:text-rose-400 text-xs">
                         <span class="material-symbols-outlined text-[18px] text-rose-600 shrink-0">warning</span>
                         <div>
                            <strong class="font-black block">${ {{ \Illuminate\Support\Js::from(__('تحذير الحساسية الدوائية والغذائية:')) }} }</strong>
                            <p class="font-bold">${qmEsc(p.allergies)}</p>
                         </div>
                       </div>`
                    : `<div class="bg-emerald-500/10 border border-emerald-500/20 rounded-xl p-2 flex items-center gap-1.5 text-emerald-700 dark:text-emerald-400 text-[11px] font-bold">
                         <span class="material-symbols-outlined text-[15px] text-emerald-600">verified</span>
                         <span>${ {{ \Illuminate\Support\Js::from(__('لا توجد حساسية دوائية مسجلة.')) }} }</span>
                       </div>`;

                let chronicHtml = '';
                if (p.chronic_conditions && p.chronic_conditions.length) {
                    chronicHtml = `<div class="space-y-1">
                        <span class="text-[10px] font-bold text-clinic-muted block">${ {{ \Illuminate\Support\Js::from(__('الأمراض والحالات المزمنة:')) }} }</span>
                        <div class="flex flex-wrap gap-1">
                            ${p.chronic_conditions.map(c => `<span class="px-2 py-0.5 rounded-lg bg-amber-500/10 text-amber-700 border border-amber-500/20 text-[10px] font-bold">${qmEsc(c)}</span>`).join('')}
                        </div>
                    </div>`;
                }

                let historyHtml = '';
                if (json.appointments && json.appointments.length) {
                    historyHtml = `<div class="space-y-1">
                        <span class="text-[10px] font-bold text-clinic-muted block">${ {{ \Illuminate\Support\Js::from(__('آخر الزيارات:')) }} }</span>
                        <div class="space-y-1.5 max-h-32 overflow-y-auto">
                            ${json.appointments.slice(0, 3).map(a => `
                                <div class="bg-clinic-bg-subtle p-2 rounded-xl border border-clinic-border/60 text-[11px] flex items-center justify-between">
                                    <span class="font-bold text-clinic-text">${qmEsc(a.date)}</span>
                                    <span class="text-[10px] text-clinic-muted">${qmEsc(a.status_label)}</span>
                                </div>
                            `).join('')}
                        </div>
                    </div>`;
                }

                content.innerHTML = `
                    <div class="space-y-3">
                        <div class="flex items-center justify-between text-xs font-bold text-clinic-muted border-b border-clinic-border/50 pb-2">
                            <span>${ {{ \Illuminate\Support\Js::from(__('السن:')) }} } <strong class="text-clinic-text">${qmEsc(p.age)}</strong></span>
                            <span>${ {{ \Illuminate\Support\Js::from(__('الفصيلة:')) }} } <strong class="text-clinic-text">${qmEsc(p.blood_type)}</strong></span>
                            <span>${ {{ \Illuminate\Support\Js::from(__('الهاتف:')) }} } <strong class="text-clinic-text">${qmEsc(p.phone)}</strong></span>
                        </div>
                        ${allergiesHtml}
                        ${chronicHtml}
                        ${historyHtml}
                    </div>
                `;
            } catch (err) {
                content.innerHTML = `<div class="p-4 text-center text-rose-500 text-xs font-bold">${ {{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء جلب الملف الطبي.')) }} }</div>`;
            }
        }

        function closeEmrModal() {
            const modal = document.getElementById('emr-modal');
            const card = document.getElementById('emr-modal-card');
            if (!modal || !card) return;
            card.classList.remove('translate-y-0');
            card.classList.add('translate-y-full');
            setTimeout(() => {
                modal.classList.remove('opacity-100', 'pointer-events-auto');
                modal.classList.add('opacity-0', 'pointer-events-none');
            }, 300);
        }

        async function submitWalkInPatient() {
            // A registered patient picked from the search, or a new patient typed in by hand.
            const picked = walkinPickedPatient('walkin');
            const isNew = walkinPickerIsNew('walkin');
            const name = picked ? picked.name : document.getElementById('walkin-name')?.value?.trim();
            const phone = picked ? picked.phone : document.getElementById('walkin-phone')?.value?.trim();
            const age = picked ? (picked.age || '') : (document.getElementById('walkin-age')?.value?.trim() || '');

            if (!picked && !isNew) {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('ابحث عن المريض واختره، أو سجّله كمريض جديد.')) }}, 'warning');
                return;
            }
            const branchId = document.getElementById('walkin-branch')?.value;
            const doctorId = document.getElementById('walkin-doctor')?.value;
            const serviceId = document.getElementById('walkin-service')?.value;
            const service = document.getElementById('walkin-service')?.selectedOptions?.[0]?.textContent?.trim() || '';

            if (!name || !branchId || !doctorId || !serviceId) {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('أكمل بيانات المريض والفرع والطبيب والخدمة قبل التسجيل.')) }}, 'warning');
                return;
            }

            const btn = document.querySelector('button[data-on-click="submitWalkInPatient()"]');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `<span class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span><span>${ {{ \Illuminate\Support\Js::from(__('جارٍ إدراج المريض...')) }} }</span>`;
            }

            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            try {
                const response = await fetch('/mobile/doctor-admin/appointments/walk-in', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        ...(picked ? {} : walkinPickerPayload('walkin')),
                        patient_id: picked ? picked.id : null,
                        patient_name: name,
                        patient_phone: phone || null,
                        branch_id: Number(branchId),
                        clinic_staff_id: Number(doctorId),
                        service_id: Number(serviceId),
                        notes: `${ {{ \Illuminate\Support\Js::from(__('حجز مباشر بالاستقبال (Walk-in) - الخدمة:')) }} } ${service} ${ {{ \Illuminate\Support\Js::from(__('| السن:')) }} } ${age}`
                    })
                });

                const res = await response.json();

                // Reception must say who this is (number has patients / ID exists / number has an app account).
                if (walkinPickerHandleConflict('walkin', res, () => submitWalkInPatient())) {
                    if (window.showToast) window.showToast(res.message, 'warning');
                    return;
                }

                if (res.success) {
                    if (window.showToast) window.showToast(`${ {{ \Illuminate\Support\Js::from(__('تم تسجيل حجز Walk-in للمريض (')) }} }${name}${ {{ \Illuminate\Support\Js::from(__(') بنجاح ⚡')) }} }`, 'success');
                    closeWalkInModal();
                    setTimeout(() => window.location.reload(), 600);
                } else {
                    if (window.showToast) window.showToast(res.message || {{ \Illuminate\Support\Js::from(__('تعذر إدراج المريض')) }}, 'error');
                }
            } catch (err) {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء حفظ الحجز المباشر.')) }}, 'error');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = `<span class="material-symbols-outlined text-[18px]">add_task</span><span>${ {{ \Illuminate\Support\Js::from(__('إدراج المريض فوراً في طابور اليوم ⚡')) }} }</span>`;
                }
            }
        }

        async function checkInQueuePatient(button, id, name) {
            if (!id || button.disabled) return;
            button.disabled = true;
            try {
                const response = await fetch(`/mobile/doctor-admin/queue/${id}/check-in`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    }
                });
                const data = await response.json().catch(() => null);
                if (!response.ok || !data || data.success === false) {
                    if (window.showToast) window.showToast(data?.message || {{ \Illuminate\Support\Js::from(__('تعذر تسجيل وصول المريض.')) }}, 'error');
                    button.disabled = false;
                    return;
                }
                if (window.showToast) window.showToast(`${name} — ${ {{ \Illuminate\Support\Js::from(__('تم تسجيل وصوله')) }} }`, 'success');
                setTimeout(() => window.location.reload(), 600);
            } catch (e) {
                button.disabled = false;
            }
        }
        async function markQueueNoShow(appointmentId, patientName) {
            if (!await window.appConfirm(`${ {{ \Illuminate\Support\Js::from(__('هل أنت متأكد من تسجيل المريض')) }} } "${patientName}" ${ {{ \Illuminate\Support\Js::from(__('كغائب لم يحضر (No-Show)؟')) }} }`)) return;

            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            try {
                const response = await fetch(`/mobile/doctor-admin/appointments/${appointmentId}/no-show`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json'
                    }
                });

                const res = await response.json();

                if (res.success) {
                    if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('تم تسجيل عدم حضور المريض بنجاح')) }}, 'info');
                    setTimeout(() => window.location.reload(), 500);
                } else {
                    if (window.showToast) window.showToast(res.message || {{ \Illuminate\Support\Js::from(__('تعذر تسجيل عدم الحضور')) }}, 'error');
                }
            } catch (e) {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء تسجيل عدم الحضور.')) }}, 'error');
            }
        }

        async function admitPatientToRoom(ticket, name, id) {
            const list = document.getElementById('live-queue-patient-list');
            const targetId = id || ticket;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            // Wait for the server, like finishing a visit: the card and the counters change only once it is saved.
            try {
                const response = await fetch(`/mobile/doctor-admin/queue/${targetId}/call`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf || ''
                    }
                });
                const data = await response.json().catch(() => null);
                if (!response.ok || !data || data.success === false) {
                    if (window.showToast) window.showToast(data?.message || {{ \Illuminate\Support\Js::from(__('تعذر الاتصال بالخادم، يرجى المحاولة لاحقاً.')) }}, 'error');
                    return;
                }
            } catch (e) {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('تعذر الاتصال بالخادم، يرجى المحاولة لاحقاً.')) }}, 'error');
                return;
            }

            if (!list) return;

            const allCards = list.querySelectorAll('.patient-queue-card');
            allCards.forEach(card => {
                if (card.classList.contains('border-emerald-500/40')) {
                    card.classList.remove('border-emerald-500/40', 'bg-emerald-500/5', 'ring-1', 'ring-emerald-500/20');
                    card.classList.add('border-clinic-border/80');
                    const badge = card.querySelector('.ticket-badge');
                    if (badge) {
                        badge.className = 'ticket-badge w-10 h-10 rounded-2xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 shadow-2xs font-mono font-black flex items-center justify-center text-xs shrink-0';
                    }
                    const statusContainer = card.querySelector('.status-badge-container');
                    if (statusContainer) {
                        statusContainer.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="inline-flex items-center gap-1 text-[10px] font-bold bg-slate-500/10 text-slate-500 dark:text-slate-400 border border-slate-500/20 px-2.5 py-1 rounded-xl">تم الانتهاء</span>')) }};
                    }
                }
            });

            const currentCard = document.getElementById(`patient-row-${ticket}`);
            if (currentCard) {
                currentCard.classList.remove('border-clinic-border/80');
                currentCard.classList.add('border-emerald-500/40', 'bg-emerald-500/5', 'ring-1', 'ring-emerald-500/20');
                const badge = currentCard.querySelector('.ticket-badge');
                if (badge) {
                    badge.className = 'ticket-badge w-10 h-10 rounded-2xl bg-emerald-500 text-white shadow-xs font-mono font-black flex items-center justify-center text-xs shrink-0';
                }
                const statusContainer = currentCard.querySelector('.status-badge-container');
                if (statusContainer) {
                    statusContainer.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="inline-flex items-center gap-1.5 text-[10px] font-black bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 px-2.5 py-1 rounded-xl shadow-2xs"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span><span>داخل غرفة الكشف الآن</span></span>')) }};
                }
                const actionsContainer = currentCard.querySelector('.action-buttons-container');
                if (actionsContainer) {
                    actionsContainer.innerHTML = `
                        ${ {{ $canOpenChat ? 'true' : 'false' }} ? `<a href="/mobile/doctor-admin/chat-inbox" class="h-8 px-2.5 rounded-xl bg-clinic-primary hover:bg-clinic-primary-hover text-white flex items-center gap-1 text-[11px] font-bold shadow-2xs transition-all active:scale-95" title="${ {{ \Illuminate\Support\Js::from(__('محادثة المريض')) }} }">
                            <span class="material-symbols-outlined text-[15px]">chat</span>
                            <span>${ {{ \Illuminate\Support\Js::from(__('المحادثة')) }} }</span>
                        </a>` : ''}
                        <button type="button" data-on-click="finishExamination(${qmEsc(JSON.stringify(String(ticket ?? '')))}, ${qmEsc(JSON.stringify(String(name ?? '')))}, ${qmEsc(JSON.stringify(String(id || '')))})" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-rose-500/10 dark:bg-slate-800 text-slate-700 hover:text-rose-600 border border-clinic-border/70 flex items-center justify-center transition-all active:scale-90 shadow-2xs cursor-pointer" title="${ {{ \Illuminate\Support\Js::from(__('إنهاء الكشف والخروج')) }} }">
                            <span class="material-symbols-outlined text-[16px] text-emerald-600 hover:text-rose-600">check_circle</span>
                        </button>
                    `;
                }
            }

            if (window.showToast) {
                window.showToast(`${ {{ \Illuminate\Support\Js::from(__('تم إدخال المريض (')) }} }${name}${ {{ \Illuminate\Support\Js::from(__(') تذكرة #')) }} }${ticket} ${ {{ \Illuminate\Support\Js::from(__('لغرفة الكشف وتنبيهه على هاتفه')) }} }`, 'success');
            }
            // Refresh the counters (inside the room / waiting / next), like the other queue actions.
            setTimeout(() => window.location.reload(), 800);
        }

        // The bell: the server sends a real push that rings and vibrates the patient's phone.
        async function sendPatientNotification(button, id) {
            if (!id || button.disabled) return;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            button.disabled = true;
            try {
                const response = await fetch(`/mobile/doctor-admin/queue/${id}/alert`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf || ''
                    }
                });
                const data = await response.json().catch(() => null);
                const ok = response.ok && data && data.success !== false;
                if (window.showToast) {
                    window.showToast(data?.message || {{ \Illuminate\Support\Js::from(__('تعذر الاتصال بالخادم، يرجى المحاولة لاحقاً.')) }}, ok ? 'success' : 'error');
                }
            } catch (e) {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('تعذر الاتصال بالخادم، يرجى المحاولة لاحقاً.')) }}, 'error');
            } finally {
                button.disabled = false;
            }
        }

        // Reception received the booking's cash: the server works out the amount from the booking.
        async function markCashReceived(id, name, btn) {
            const ok = window.appConfirm
                ? await window.appConfirm({{ \Illuminate\Support\Js::from(__('تأكيد استلام المبلغ نقداً من المريض؟')) }})
                : true;
            if (!ok) return;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (btn) btn.disabled = true;
            try {
                const response = await fetch(`/mobile/doctor-admin/queue/${id}/cash-received`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf || '' }
                });
                const data = await response.json().catch(() => null);
                if (!response.ok || !data || data.success === false) {
                    if (window.showToast) window.showToast(data?.message || {{ \Illuminate\Support\Js::from(__('تعذر الاتصال بالخادم، يرجى المحاولة لاحقاً.')) }}, 'error');
                    if (btn) btn.disabled = false;
                    return;
                }
                if (window.showToast) window.showToast(data.message || {{ \Illuminate\Support\Js::from(__('تم تسجيل التحصيل نقداً بنجاح.')) }}, 'success');
                setTimeout(() => window.location.reload(), 700);
            } catch (e) {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('تعذر الاتصال بالخادم، يرجى المحاولة لاحقاً.')) }}, 'error');
                if (btn) btn.disabled = false;
            }
        }

        async function finishExamination(ticket, name, id) {
            const targetId = id || ticket;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            // Wait for the server: the card and the counters change only once the visit is really closed.
            let data = null;
            try {
                const response = await fetch(`/mobile/doctor-admin/queue/${targetId}/finish`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf || ''
                    }
                });
                data = await response.json().catch(() => null);
                if (!response.ok || !data || data.success === false) {
                    if (window.showToast) window.showToast(data?.message || {{ \Illuminate\Support\Js::from(__('تعذر الاتصال بالخادم، يرجى المحاولة لاحقاً.')) }}, 'error');
                    return;
                }
            } catch (e) {
                if (window.showToast) window.showToast({{ \Illuminate\Support\Js::from(__('تعذر الاتصال بالخادم، يرجى المحاولة لاحقاً.')) }}, 'error');
                return;
            }

            const currentCard = document.getElementById(`patient-row-${ticket}`);
            if (currentCard) {
                currentCard.classList.remove('border-emerald-500/40', 'bg-emerald-500/5', 'ring-1', 'ring-emerald-500/20');
                currentCard.classList.add('border-clinic-border/60', 'opacity-60');
                const statusContainer = currentCard.querySelector('.status-badge-container');
                if (statusContainer) {
                    statusContainer.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="inline-flex items-center gap-1 text-[10px] font-bold bg-slate-500/10 text-slate-500 border border-slate-500/20 px-2 py-0.5 rounded-xl">مكتمل ✅</span>')) }};
                }
                const actionsContainer = currentCard.querySelector('.action-buttons-container');
                if (actionsContainer) {
                    actionsContainer.innerHTML = {{ \Illuminate\Support\Js::from(__('<span class="text-[10px] text-clinic-muted font-bold">تم خروج المريض</span>')) }};
                }
            }

            if (window.showToast) {
                window.showToast(`${ {{ \Illuminate\Support\Js::from(__('تم إنهاء كشف المريض (')) }} }${name}${ {{ \Illuminate\Support\Js::from(__(') بنجاح ✅')) }} }`, 'success');
            }
            // Refresh the counters (inside the room / waiting / completed), like the other queue actions.
            setTimeout(() => window.location.reload(), 800);
        }

        async function callNextPatient() {
            const btn = document.getElementById('call-next-btn-text');
            const originalText = btn ? btn.textContent : '';
            if (btn) btn.textContent = {{ \Illuminate\Support\Js::from(__('جاري نداء المريض التالي...')) }};

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const res = await fetch('{{ route("mobile.doctor-admin.queue.next") }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf || ''
                    }
                });
                const data = await res.json();
                if (data.success && data.current_patient) {
                    if (window.showToast) {
                        window.showToast(data.message || `${ {{ \Illuminate\Support\Js::from(__('تم نداء المريض رقم #')) }} }${data.current_patient.queue_number} ${ {{ \Illuminate\Support\Js::from(__('وتنبيهه على هاتفه')) }} }`, 'success');
                    }
                    setTimeout(() => window.location.reload(), 800);
                } else {
                    if (window.showToast) {
                        window.showToast(data.message || {{ \Illuminate\Support\Js::from(__('لا توجد حالات إضافية بالانتظار اليوم')) }}, 'info');
                    }
                }
            } catch (e) {
                if (window.showToast) {
                    window.showToast({{ \Illuminate\Support\Js::from(__('تعذر الاتصال بالخادم، يرجى المحاولة لاحقاً.')) }}, 'error');
                }
            } finally {
                if (btn) btn.textContent = originalText;
            }
        }

        // 🔹 سحب وإفلات لإعادة ترتيب أدوار الطابور باللمس أو الماوس (Drag & Drop Reordering)
        var draggedCard = null;
        function initQueueDragAndDrop() {
            const list = document.getElementById('live-queue-patient-list');
            if (!list) return;

            const cards = list.querySelectorAll('.patient-queue-card');
            cards.forEach(card => {
                const handle = card.querySelector('.drag-handle');
                if (!handle) return;

                handle.onmousedown = () => {
                    card.setAttribute('draggable', 'true');
                };

                card.ondragstart = (e) => {
                    draggedCard = card;
                    card.classList.add('opacity-40', 'scale-[0.98]', 'border-clinic-primary');
                    if (e.dataTransfer) {
                        e.dataTransfer.effectAllowed = 'move';
                    }
                };

                card.ondragend = () => {
                    card.classList.remove('opacity-40', 'scale-[0.98]', 'border-clinic-primary');
                    card.removeAttribute('draggable');
                    draggedCard = null;
                };

                card.ondragover = (e) => {
                    e.preventDefault();
                    if (draggedCard && draggedCard !== card) {
                        const rect = card.getBoundingClientRect();
                        const next = (e.clientY - rect.top) / (rect.bottom - rect.top) > 0.5;
                        list.insertBefore(draggedCard, next ? card.nextSibling : card);
                    }
                };

                card.ondrop = (e) => {
                    e.preventDefault();
                    if (window.showToast) {
                        window.showToast({{ \Illuminate\Support\Js::from(__('تم إعادة ترتيب أدوار الطابور بالسحب بنجاح')) }}, 'info');
                    }
                };

                // Touch drag support for mobile screens
                let touchStartY = 0;
                handle.ontouchstart = (e) => {
                    draggedCard = card;
                    touchStartY = e.touches[0].clientY;
                    card.classList.add('opacity-50', 'ring-2', 'ring-clinic-primary');
                };

                handle.ontouchmove = (e) => {
                    e.preventDefault();
                    const touchY = e.touches[0].clientY;
                    const elem = document.elementFromPoint(e.touches[0].clientX, touchY);
                    const targetCard = elem ? elem.closest('.patient-queue-card') : null;
                    if (targetCard && targetCard !== draggedCard && targetCard.parentNode === list) {
                        if (touchY > touchStartY) {
                            list.insertBefore(draggedCard, targetCard.nextSibling);
                        } else {
                            list.insertBefore(draggedCard, targetCard);
                        }
                        touchStartY = touchY;
                    }
                };

                handle.ontouchend = () => {
                    if (draggedCard) {
                        draggedCard.classList.remove('opacity-50', 'ring-2', 'ring-clinic-primary');
                        draggedCard = null;
                        if (window.showToast) {
                            window.showToast({{ \Illuminate\Support\Js::from(__('تم حفظ الترتيب الجديد لأدوار الطابور')) }}, 'info');
                        }
                    }
                };
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            initQueueDragAndDrop();
        });
    </script>
</x-mobile.layout>
