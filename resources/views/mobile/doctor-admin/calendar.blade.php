<x-mobile.layout :activeTab="'schedules'">
    <x-slot:title>{{ __('رزنامة مواعيد العيادة -') }} {{ $data['clinic_name'] ?? __('العيادة') }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <!-- 🔹 1. رأس الصفحة القياسي -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                :backUrl="route('mobile.doctor-admin.dashboard')"
                :title="__('رزنامة مواعيد العيادة')"
                :subtitle="__('استعراض وجدولة الحجوزات المستقبلية')"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 2. المحتوى القابل للتمرير -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-8 text-start" id="calendar-container">

            <!-- 🌟 2.1 شريط التنقل بين الشهور وزر اليوم -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border/80 p-3 flex items-center justify-between gap-2 shadow-2xs">
                <!-- الشهر السابق -->
                <a href="{{ route('mobile.doctor-admin.calendar', ['month' => $data['prev_month'], 'year' => $data['prev_year']]) }}"
                   class="w-9 h-9 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text hover:text-clinic-primary border border-clinic-border/60 flex items-center justify-center transition-colors shrink-0"
                   title="{{ __('الشهر السابق') }}">
                    <span class="material-symbols-outlined text-[19px]">chevron_right</span>
                </a>

                <!-- عنوان الشهر والسنة الحاليين -->
                <div class="text-center min-w-0">
                    <h3 class="text-xs font-black text-clinic-text flex items-center justify-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">calendar_month</span>
                        <span>{{ $data['month_name_ar'] }} {{ $data['current_year'] }}</span>
                    </h3>
                    <span class="text-[9.5px] text-clinic-muted font-bold block mt-0.5">
                        {{ __('إجمالي الشهر:') }} <span class="text-clinic-primary font-mono">{{ $data['month_summary']['total'] }}</span> {{ __('موعد') }}
                    </span>
                </div>

                <!-- زر الانتقال لليوم والشهر القادم -->
                <div class="flex items-center gap-1.5 shrink-0">
                    <a href="{{ route('mobile.doctor-admin.calendar', ['date' => now()->toDateString(), 'month' => now()->month, 'year' => now()->year]) }}"
                       class="px-2.5 py-1.5 rounded-xl bg-clinic-primary/10 hover:bg-clinic-primary/15 text-clinic-primary text-[10px] font-black border border-clinic-primary/20 transition-colors">
                        {{ __('اليوم') }}
                    </a>
                    <a href="{{ route('mobile.doctor-admin.calendar', ['month' => $data['next_month'], 'year' => $data['next_year']]) }}"
                       class="w-9 h-9 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text hover:text-clinic-primary border border-clinic-border/60 flex items-center justify-center transition-colors"
                       title="{{ __('الشهر القادم') }}">
                        <span class="material-symbols-outlined text-[19px]">chevron_left</span>
                    </a>
                </div>
            </div>

            <!-- 🌟 2.2 ملخص مواعيد الشهر الحالي -->
            <div class="grid grid-cols-4 gap-2 text-center text-[10px]">
                <div class="bg-clinic-card rounded-2xl p-2 border border-clinic-border/70 space-y-0.5">
                    <span class="text-clinic-muted font-bold block">{{ __('إجمالي') }}</span>
                    <span class="text-xs font-black text-clinic-text font-mono block">{{ $data['month_summary']['total'] }}</span>
                </div>
                <div class="bg-clinic-card rounded-2xl p-2 border border-emerald-500/20 bg-emerald-500/5 space-y-0.5">
                    <span class="text-emerald-600 dark:text-emerald-400 font-bold block">{{ __('مؤكد') }}</span>
                    <span class="text-xs font-black text-emerald-600 dark:text-emerald-400 font-mono block">{{ $data['month_summary']['confirmed'] }}</span>
                </div>
                <a href="{{ route('mobile.doctor-admin.pending-approvals') }}" class="bg-clinic-card rounded-2xl p-2 border border-amber-500/20 bg-amber-500/5 space-y-0.5 hover:border-amber-500/50 transition-colors">
                    <span class="text-amber-600 dark:text-amber-400 font-bold block">{{ __('معلق') }}</span>
                    <span class="text-xs font-black text-amber-600 dark:text-amber-400 font-mono block">{{ $data['month_summary']['pending'] }}</span>
                </a>
                <div class="bg-clinic-card rounded-2xl p-2 border border-blue-500/20 bg-blue-500/5 space-y-0.5">
                    <span class="text-blue-600 dark:text-blue-400 font-bold block">{{ __('مكتمل') }}</span>
                    <span class="text-xs font-black text-blue-600 dark:text-blue-400 font-mono block">{{ $data['month_summary']['completed'] }}</span>
                </div>
            </div>

            <!-- 🌟 2.3 شبكة الرزنامة الشهرية (Calendar Grid) -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border/80 p-3 space-y-2.5 shadow-2xs">
                <!-- أيام الأسبوع -->
                <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-black text-clinic-muted border-b border-clinic-border/60 pb-2">
                    <div>{{ __('السبت') }}</div>
                    <div>{{ __('الأحد') }}</div>
                    <div>{{ __('الإثنين') }}</div>
                    <div>{{ __('الثلاثاء') }}</div>
                    <div>{{ __('الأربعاء') }}</div>
                    <div>{{ __('الخميس') }}</div>
                    <div>{{ __('الجمعة') }}</div>
                </div>

                <!-- خانات أيام الشهر -->
                <div class="grid grid-cols-7 gap-1 text-center" id="calendar-days-grid">
                    @php
                        // First day alignment for Arabic week starting Saturday:
                        // Sunday = 0, Monday = 1, Tuesday = 2, Wednesday = 3, Thursday = 4, Friday = 5, Saturday = 6
                        $firstDayOfWeek = $data['calendar_days'][0]['day_of_week'] ?? 0;
                        $offset = ($firstDayOfWeek + 1) % 7; // Saturday offset is 0, Sunday is 1, etc.
                    @endphp

                    @for ($i = 0; $i < $offset; $i++)
                        <div class="h-11 rounded-xl opacity-0 pointer-events-none"></div>
                    @endfor

                    @foreach ($data['calendar_days'] as $day)
                        @php
                            $isSelected = $day['is_selected'];
                            $isToday = $day['is_today'];
                            $hasAppts = $day['has_appointments'];
                        @endphp
                        <button type="button"
                                data-on-click="selectCalendarDate({{ Js::from((string) ($day['date'])) }}, this)"
                                data-date="{{ $day['date'] }}"
                                class="calendar-day-cell h-11 rounded-xl p-1 flex flex-col items-center justify-between transition-all active:scale-95 cursor-pointer relative {{ $isSelected ? 'bg-clinic-primary text-white font-black shadow-xs ring-2 ring-clinic-primary/30' : ($isToday ? 'bg-clinic-primary/10 text-clinic-primary font-black border border-clinic-primary/30' : 'bg-clinic-bg-subtle/70 text-clinic-text hover:bg-clinic-bg-subtle') }}">
                            <span class="text-[11px] leading-tight font-mono {{ $isSelected ? 'text-white' : ($isToday ? 'text-clinic-primary' : 'text-clinic-text') }}">
                                {{ $day['day'] }}
                            </span>

                            @if ($hasAppts)
                                <div class="flex items-center gap-0.5">
                                    <span class="inline-block px-1 py-0.2 rounded-full text-[8px] font-bold font-mono leading-none {{ $isSelected ? 'bg-white text-clinic-primary' : ($day['pending'] > 0 ? 'bg-amber-500 text-white' : 'bg-clinic-primary text-white') }}">
                                        {{ $day['total'] }}
                                    </span>
                                </div>
                            @else
                                <span class="w-1 h-1 rounded-full opacity-0"></span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- 🌟 2.4 جدول مواعيد اليوم المحدد (Selected Date Agenda) -->
            <div class="space-y-2.5">
                <!-- عنوان اليوم المحدد مع العداد وأزرار الإجراءات السريعة -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-1">
                    <div class="flex items-center justify-between sm:justify-start gap-2">
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-clinic-primary"></span>
                            <h4 class="text-xs font-black text-clinic-text" id="selected-date-heading">
                                {{ __('مواعيد:') }} {{ $data['selected_date_formatted'] }}
                            </h4>
                        </div>
                        <span class="text-[10px] text-clinic-muted font-bold font-mono" id="selected-date-count">
                            {{ count($data['selected_appointments']) }} {{ __('موعد') }}
                        </span>
                    </div>

                    <div class="flex items-center gap-1.5 self-end sm:self-auto">
                        <!-- زر حجز كشف مباشر للمريض -->
                        <button type="button" data-on-click="openWalkInModal()" class="px-2.5 py-1.5 rounded-xl bg-clinic-primary/10 hover:bg-clinic-primary text-clinic-primary hover:text-white border border-clinic-primary/20 text-[11px] font-bold flex items-center gap-1 transition-all active:scale-95 shadow-2xs cursor-pointer" title="{{ __('حجز مباشر لمريض بالعيادة (Walk-in)') }}">
                            <span class="material-symbols-outlined text-[15px]">person_add</span>
                            <span>{{ __('+ حجز مباشر') }}</span>
                        </button>

                        <!-- زر إلغاء مواعيد اليوم لظرف طارئ -->
                        <button type="button" id="cancel-day-btn" data-on-click="openCancelDayModal()" class="px-2.5 py-1.5 rounded-xl bg-rose-500/10 hover:bg-rose-500 text-rose-600 hover:text-white border border-rose-500/20 text-[11px] font-bold flex items-center gap-1 transition-all active:scale-95 shadow-2xs cursor-pointer {{ count($data['selected_appointments']) > 0 ? '' : 'hidden' }}" title="{{ __('إلغاء جميع مواعيد اليوم لظرف طارئ') }}">
                            <span class="material-symbols-outlined text-[15px]">event_busy</span>
                            <span>{{ __('إلغاء اليوم') }}</span>
                        </button>
                    </div>
                </div>

                <!-- قائمة المواعيد المجدولة لليوم -->
                <div id="appointments-timeline-list" class="space-y-2.5">
                    @forelse ($data['selected_appointments'] as $apt)
                        <div class="bg-clinic-card rounded-2xl border border-clinic-border/80 p-3 space-y-2.5 shadow-2xs hover:border-clinic-primary/40 transition-all text-start">
                            
                            <!-- رأس كارت الموعد: الوقت + الحالة + نوع الاستشارة -->
                            <div class="flex items-center justify-between gap-2 border-b border-clinic-border/50 pb-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 text-[10px] font-black px-2 py-0.5 rounded-lg font-mono flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[13px]">schedule</span>
                                        <span>{{ $apt['time_formatted'] ?: __('محدد') }}</span>
                                    </span>

                                    <!-- شارة الحالة -->
                                    @php
                                        $badgeColor = match($apt['status']) {
                                            'confirmed' => 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20',
                                            'pending' => 'bg-amber-500/10 text-amber-600 border-amber-500/20',
                                            'completed' => 'bg-blue-500/10 text-blue-600 border-blue-500/20',
                                            'cancelled', 'rejected' => 'bg-rose-500/10 text-rose-600 border-rose-500/20',
                                            default => 'bg-slate-500/10 text-slate-600 border-slate-500/20',
                                        };
                                    @endphp
                                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-md border {{ $badgeColor }}">
                                        {{ $apt['status_label'] }}
                                    </span>
                                </div>

                                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-clinic-muted">
                                    <span class="material-symbols-outlined text-[13px]">{{ $apt['consultation_type_icon'] }}</span>
                                    <span>{{ $apt['consultation_type_label'] }}</span>
                                </span>
                            </div>

                            <!-- بيانات المريض والخدمة -->
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-9 h-9 rounded-xl bg-clinic-bg-subtle text-clinic-primary flex items-center justify-center font-black text-xs shrink-0 border border-clinic-border">
                                        {{ mb_substr($apt['patient_name'], 0, 1) }}
                                    </div>
                                    <div class="min-w-0">
                                        <h5 class="text-xs font-black text-clinic-text truncate">{{ $apt['patient_name'] }}</h5>
@if (!empty($apt['patient_family_label']))<span class="inline-flex items-center gap-0.5 text-[9.5px] font-black text-clinic-primary bg-clinic-primary-light border border-clinic-primary/15 rounded-md px-1.5 py-0.5 mt-0.5"><span class="material-symbols-outlined text-[12px]">family_restroom</span>{{ $apt['patient_family_label'] }}</span>@endif
                                        <p class="text-[10px] text-clinic-muted font-bold truncate mt-0.5">
                                            {{ $apt['service_name'] }} • <span class="font-mono text-clinic-primary">{{ $apt['booking_code'] }}</span>
                                        </p>
                                        @if (!empty($apt['payment_line']))
                                            <span class="staff-payment-line inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-lg text-[10px] font-black border {{ $apt['payment_tone'] === 'emerald' ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20' : 'bg-amber-500/10 text-amber-700 dark:text-amber-300 border-amber-500/25' }}">
                                                <span class="material-symbols-outlined text-[12px]">payments</span>{{ $apt['payment_line'] }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <!-- التواصل المباشر مع المريض -->
                                @if (!empty($apt['patient_phone']))
                                    <div class="flex items-center gap-1 shrink-0">
                                        <a href="tel:{{ $apt['patient_phone'] }}"
                                           title="{{ __('اتصال هاتفي') }}"
                                           class="w-7 h-7 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text hover:text-clinic-primary border border-clinic-border/60 flex items-center justify-center transition-colors">
                                            <span class="material-symbols-outlined text-[15px]">call</span>
                                        </a>
                                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $apt['patient_phone']) }}"
                                           target="_blank"
                                           rel="noopener"
                                           title="{{ __('مراسلة واتساب') }}"
                                           class="w-7 h-7 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 border border-emerald-500/20 flex items-center justify-center transition-colors">
                                            <span class="material-symbols-outlined text-[15px]">chat</span>
                                        </a>
                                    </div>
                                @endif
                            </div>

                            <!-- فرع العيادة والمعالج والإجراءات السريعة -->
                            <div class="flex flex-col gap-2 pt-2 border-t border-clinic-border/40">
                                <div class="flex items-center justify-between text-[10px] text-clinic-muted font-medium">
                                    <span>{{ $apt['branch_name'] }} {{ __('• د.') }} {{ $apt['doctor_name'] }}</span>
                                    @if ($apt['is_video'] && !empty($apt['video_url']))
                                        <a href="{{ $apt['video_url'] }}"
                                           class="text-sky-600 font-bold flex items-center gap-0.5 hover:underline">
                                            <span class="material-symbols-outlined text-[13px]">videocam</span>
                                            <span>{{ __('غرفة الفيديو') }}</span>
                                        </a>
                                    @elseif ($apt['status'] === 'pending')
                                        <a href="{{ route('mobile.doctor-admin.pending-approvals') }}"
                                           class="text-amber-600 font-bold flex items-center gap-0.5 hover:underline">
                                            <span class="material-symbols-outlined text-[13px]">pending_actions</span>
                                            <span>{{ __('اعتماد الحجز') }}</span>
                                        </a>
                                    @endif
                                </div>

                                <!-- شريط الإجراءات: تغيير الميعاد، عدم حضور، إلغاء طارئ -->
                                @if (!in_array($apt['status'], ['completed', 'cancelled', 'rejected', 'no_show']))
                                    <div class="flex items-center justify-end gap-1.5 pt-1.5 border-t border-dashed border-clinic-border/50">
                                        @if (!empty($apt['can_no_show']))
                                            <button type="button"
                                                    data-on-click="markAppointmentNoShow({{ $apt['id'] }}, {{ Js::from((string) ($apt['patient_name'])) }})"
                                                    class="px-2 py-1 rounded-lg text-[10.5px] font-bold text-amber-600 dark:text-amber-400 bg-amber-500/10 hover:bg-amber-500/20 border border-amber-500/20 transition-all flex items-center gap-1 active:scale-95 cursor-pointer"
                                                    title="{{ __('تسجيل المريض كغائب لم يحضر') }}">
                                                <span class="material-symbols-outlined text-[13px]">person_off</span>
                                                <span>{{ __('عدم حضور') }}</span>
                                            </button>
                                        @endif

                                        @if (!empty($apt['can_reschedule']))
                                            <button type="button"
                                                    data-on-click="openRescheduleModal({{ $apt['id'] }}, {{ Js::from((string) ($apt['appointment_date'])) }}, {{ Js::from((string) ($apt['start_time'])) }}, {{ Js::from((string) ($apt['patient_name'])) }})"
                                                    class="px-2 py-1 rounded-lg text-[10.5px] font-bold text-clinic-primary bg-clinic-primary/10 hover:bg-clinic-primary/20 border border-clinic-primary/20 transition-all flex items-center gap-1 active:scale-95 cursor-pointer"
                                                    title="{{ __('تغيير موعد الكشف') }}">
                                                <span class="material-symbols-outlined text-[13px]">edit_calendar</span>
                                                <span>{{ __('تغيير الميعاد') }}</span>
                                            </button>
                                        @endif

                                        @if (!empty($apt['can_cancel']))
                                            <button type="button"
                                                    data-on-click="openCancelModal({{ $apt['id'] }}, {{ Js::from((string) ($apt['patient_name'])) }}, {{ Js::from((string) ($apt['booking_code'])) }}, {{ !empty($apt['is_paid']) ? 'true' : 'false' }}, {{ $apt['paid_amount'] ?? 0 }})"
                                                    class="px-2 py-1 rounded-lg text-[10.5px] font-bold text-rose-600 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/20 transition-all flex items-center gap-1 active:scale-95 cursor-pointer"
                                                    title="{{ __('إلغاء الموعد لظرف طارئ مع استرداد المبلغ') }}">
                                                <span class="material-symbols-outlined text-[13px]">close</span>
                                                <span>{{ __('إلغاء الموعد') }}</span>
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </div>

                        </div>
                    @empty
                        <!-- 🌟 حالة عدم وجود مواعيد في اليوم المحدد -->
                        <div class="bg-clinic-card rounded-2xl border border-clinic-border p-6 text-center space-y-2">
                            <div class="w-12 h-12 rounded-2xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border flex items-center justify-center mx-auto">
                                <span class="material-symbols-outlined text-[24px]">event_busy</span>
                            </div>
                            <h5 class="text-xs font-black text-clinic-text">{{ __('لا توجد مواعيد محجوزة في هذا اليوم') }}</h5>
                            <p class="text-[10.5px] text-clinic-muted max-w-xs mx-auto leading-relaxed">
                                {{ __('اليوم متاح لحجز كشوفات جديدة بناءً على ساعات العمل الرسمية للعيادة.') }}
                            </p>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

        {{-- The layout already renders the doctor bottom bar. --}}
    </div>

    <!-- 🌟 4. مودال تسجيل كشف مباشر بالعيادة (Walk-in Booking Modal) -->
    <div id="walkin-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 transition-opacity" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="bg-clinic-card w-full sm:max-w-md rounded-t-3xl sm:rounded-3xl border border-clinic-border p-5 pb-[max(1.25rem,calc(env(safe-area-inset-bottom)+1rem))] sm:pb-5 space-y-4 shadow-xl max-h-[90vh] overflow-y-auto text-start animate-slide-up">
            <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                        <span class="material-symbols-outlined text-[18px]">person_add</span>
                    </div>
                    <div>
                        <h4 class="text-xs font-black text-clinic-text">{!! str_replace('(Walk-in)', '<bdi class="whitespace-nowrap">(Walk-in)</bdi>', e(__('حجز كشف مباشر (Walk-in)'))) !!}</h4>
                        <span class="text-[10px] text-clinic-muted block">{{ __('تسجيل مريض بدون تطبيق مباشرة بالاستقبال') }}</span>
                    </div>
                </div>
                <button type="button" data-on-click="closeWalkInModal()" class="w-7 h-7 rounded-lg text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>

            <form id="walkin-form" data-on-submit="event.preventDefault(); submitWalkInAppointment();" class="space-y-3">
                <x-mobile.doctor-admin.walkin-patient-picker prefix="walkin-cal">
                <div class="space-y-1">
                    <label class="text-[11px] font-bold text-clinic-text block">{{ __('اسم المريض') }} <span class="text-rose-500">*</span></label>
                    <input type="text" id="walkin-patient-name" placeholder="{{ __('اسم المريض ثلاثي...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden" />
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-text block">{{ __('رقم الهاتف') }}</label>
                        <input type="tel" id="walkin-patient-phone" placeholder="01xxxxxxxxx" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:border-clinic-primary outline-hidden text-start" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-text block">{{ __('السن (اختياري)') }}</label>
                        <input type="text" id="walkin-patient-age" data-walkin-age placeholder="{{ __('مثال: 32 سنة') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden" />
                    </div>
                </div>
                </x-mobile.doctor-admin.walkin-patient-picker>

                <div class="space-y-1">
                    <label class="text-[11px] font-bold text-clinic-text block">{{ __('الفرع') }} <span class="text-rose-500">*</span></label>
                    <select id="walkin-branch-id" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden">
                        @foreach ($data['branches'] ?? [] as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1">
                    <label class="text-[11px] font-bold text-clinic-text block">{{ __('الخدمة الطبية') }} <span class="text-rose-500">*</span></label>
                    <select id="walkin-service-id" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden">
                        @foreach ($data['services'] ?? [] as $s)
                            <option value="{{ $s->id }}">{{ $s->title }} - {{ number_format($s->price, 0) }} {{ __('ج.م') }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-text block">{{ __('تاريخ الكشف') }}</label>
                        <input type="date" id="walkin-date" value="{{ $data['selected_date'] }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-mono font-bold text-clinic-text focus:border-clinic-primary outline-hidden" />
                    </div>
                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-clinic-text block">{{ __('وقت الكشف') }}</label>
                        <input type="time" id="walkin-time" value="{{ now()->format('H:i') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-2.5 py-2 text-xs font-mono font-bold text-clinic-text focus:border-clinic-primary outline-hidden" />
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="text-[11px] font-bold text-clinic-text block">{{ __('ملاحظات إضافية') }}</label>
                    <textarea id="walkin-notes" rows="2" placeholder="{{ __('ملاحظات شكوى المريض أو سبب الحضور...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2 text-xs font-medium text-clinic-text focus:border-clinic-primary outline-hidden resize-none"></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-clinic-border/60">
                    <button type="button" data-on-click="closeWalkInModal()" class="px-3.5 py-2 rounded-xl text-xs font-bold text-clinic-muted hover:text-clinic-text bg-clinic-bg-subtle hover:bg-clinic-border/40 transition-colors cursor-pointer">
                        {{ __('إلغاء') }}
                    </button>
                    <button type="submit" id="submit-walkin-btn" class="px-4 py-2 rounded-xl text-xs font-black text-white bg-gradient-to-r from-clinic-primary to-clinic-primary-hover shadow-xs hover:shadow-sm transition-all active:scale-95 cursor-pointer flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px]">check_circle</span>
                        <span>{{ __('تأكيد الحجز المباشر ⚡') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 🌟 5. مودال تغيير موعد الكشف (Reschedule Modal) -->
    <div id="reschedule-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 transition-opacity" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="bg-clinic-card w-full sm:max-w-md rounded-t-3xl sm:rounded-3xl border border-clinic-border p-5 pb-[max(1.25rem,calc(env(safe-area-inset-bottom)+1rem))] sm:pb-5 space-y-4 shadow-xl text-start animate-slide-up">
            <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-clinic-primary/10 text-clinic-primary flex items-center justify-center border border-clinic-primary/20">
                        <span class="material-symbols-outlined text-[18px]">edit_calendar</span>
                    </div>
                    <div>
                        <h4 class="text-xs font-black text-clinic-text">{{ __('تغيير موعد الكشف') }}</h4>
                        <span id="reschedule-patient-name" class="text-[10px] text-clinic-muted block font-bold"></span>
                    </div>
                </div>
                <button type="button" data-on-click="closeRescheduleModal()" class="w-7 h-7 rounded-lg text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>

            <form id="reschedule-form" data-on-submit="event.preventDefault(); submitReschedule();" class="space-y-3">
                <div class="space-y-1">
                    <label class="text-[11px] font-bold text-clinic-text block">{{ __('تاريخ الموعد الجديد') }} <span class="text-rose-500">*</span></label>
                    <input type="date" id="reschedule-date" required min="{{ date('Y-m-d') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:border-clinic-primary outline-hidden" />
                </div>

                <div class="space-y-1">
                    <label class="text-[11px] font-bold text-clinic-text block">{{ __('وقت الموعد الجديد') }} <span class="text-rose-500">*</span></label>
                    <input type="time" id="reschedule-time" required class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-mono font-bold text-clinic-text focus:border-clinic-primary outline-hidden" />
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-clinic-border/60">
                    <button type="button" data-on-click="closeRescheduleModal()" class="px-3.5 py-2 rounded-xl text-xs font-bold text-clinic-muted hover:text-clinic-text bg-clinic-bg-subtle hover:bg-clinic-border/40 transition-colors cursor-pointer">
                        {{ __('إلغاء') }}
                    </button>
                    <button type="submit" id="submit-reschedule-btn" class="px-4 py-2 rounded-xl text-xs font-black text-white bg-gradient-to-r from-clinic-primary to-clinic-primary-hover shadow-xs hover:shadow-sm transition-all active:scale-95 cursor-pointer flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px]">save</span>
                        <span>{{ __('حفظ الموعد الجديد') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 🌟 6. مودال إلغاء موعد معين لظرف طارئ (Cancel Appointment Modal with Refund) -->
    <div id="cancel-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 transition-opacity" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="bg-clinic-card w-full sm:max-w-md rounded-t-3xl sm:rounded-3xl border border-clinic-border p-5 pb-[max(1.25rem,calc(env(safe-area-inset-bottom)+1rem))] sm:pb-5 space-y-4 shadow-xl text-start animate-slide-up">
            <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-rose-500/10 text-rose-600 flex items-center justify-center border border-rose-500/20">
                        <span class="material-symbols-outlined text-[18px]">event_busy</span>
                    </div>
                    <div>
                        <h4 class="text-xs font-black text-clinic-text">{{ __('إلغاء موعد لظرف طارئ') }}</h4>
                        <span id="cancel-modal-patient" class="text-[10px] text-clinic-muted block font-bold"></span>
                    </div>
                </div>
                <button type="button" data-on-click="closeCancelModal()" class="w-7 h-7 rounded-lg text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>

            <!-- تنبيه الاسترداد المالي والإشعار -->
            <div id="cancel-refund-notice" class="bg-amber-500/10 border border-amber-500/20 rounded-xl p-3 text-[11px] text-amber-700 dark:text-amber-400 font-medium space-y-1">
                <div class="flex items-center gap-1 font-bold">
                    <span class="material-symbols-outlined text-[16px]">notifications_active</span>
                    <span>{{ __('سيتم إرسال إشعار فوري لهاتف المريض') }}</span>
                </div>
                <p id="cancel-refund-text" class="text-[10px] text-clinic-muted">{{ __('سيتم تحرير الخانة للمرضى الآخرين وتنفيذ الاسترداد المالي بناءً على وسيلة السداد المستخدمة.') }}</p>
            </div>

            <!-- أسباب سريعة جاهزة -->
            <div class="space-y-1.5">
                <label class="text-[11px] font-bold text-clinic-text block">{{ __('أسباب سريعة شائعة للإلغاء:') }}</label>
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" data-on-click="selectCancelReason({{ json_encode(__('اعتذار طارئ من الطبيب المعالج'), JSON_UNESCAPED_UNICODE) }})" class="text-[10px] font-bold px-2 py-1 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-border/50 text-clinic-text border border-clinic-border transition-colors cursor-pointer">
                        {{ __('اعتذار طارئ للطبيب') }}
                    </button>
                    <button type="button" data-on-click="selectCancelReason({{ json_encode(__('ظرف عائلي مفاجئ للطبيب'), JSON_UNESCAPED_UNICODE) }})" class="text-[10px] font-bold px-2 py-1 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-border/50 text-clinic-text border border-clinic-border transition-colors cursor-pointer">
                        {{ __('ظرف عائلي مفاجئ') }}
                    </button>
                    <button type="button" data-on-click="selectCancelReason({{ json_encode(__('عطل فني في أجهزة وأدوات العيادة'), JSON_UNESCAPED_UNICODE) }})" class="text-[10px] font-bold px-2 py-1 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-border/50 text-clinic-text border border-clinic-border transition-colors cursor-pointer">
                        {{ __('عطل فني بالعيادة') }}
                    </button>
                    <button type="button" data-on-click="selectCancelReason({{ json_encode(__('إلغاء الحجز بناءً على اتصال وطلب المريض'), JSON_UNESCAPED_UNICODE) }})" class="text-[10px] font-bold px-2 py-1 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-border/50 text-clinic-text border border-clinic-border transition-colors cursor-pointer">
                        {{ __('بناءً على طلب المريض') }}
                    </button>
                </div>
            </div>

            <div class="space-y-1">
                <label class="text-[11px] font-bold text-clinic-text block">{{ __('سبب الإلغاء بالتفصيل') }}</label>
                <textarea id="cancel-reason-input" rows="2" placeholder="{{ __('اكتب سبب الإلغاء ليتم إرساله للمريض...') }}" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl p-2.5 text-xs font-medium text-clinic-text focus:border-rose-500 outline-hidden resize-none"></textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-clinic-border/60">
                <button type="button" data-on-click="closeCancelModal()" class="px-3.5 py-2 rounded-xl text-xs font-bold text-clinic-muted hover:text-clinic-text bg-clinic-bg-subtle hover:bg-clinic-border/40 transition-colors cursor-pointer">
                    {{ __('تراجع') }}
                </button>
                <button type="button" id="submit-cancel-btn" data-on-click="submitCancelAppointment()" class="px-4 py-2 rounded-xl text-xs font-black text-white bg-rose-600 hover:bg-rose-700 shadow-xs hover:shadow-sm transition-all active:scale-95 cursor-pointer flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">event_busy</span>
                    <span>{{ __('تأكيد إلغاء الموعد') }}</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 🌟 7. مودال إلغاء يوم كامل لظرف طارئ (Cancel Day Modal) -->
    <div id="cancel-day-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 transition-opacity" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <div class="bg-clinic-card w-full sm:max-w-md rounded-t-3xl sm:rounded-3xl border border-rose-500/30 p-5 pb-[max(1.25rem,calc(env(safe-area-inset-bottom)+1rem))] sm:pb-5 space-y-4 shadow-2xl text-start animate-slide-up">
            <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-xl bg-rose-500/10 text-rose-600 flex items-center justify-center border border-rose-500/20">
                        <span class="material-symbols-outlined text-[20px]">warning</span>
                    </div>
                    <div>
                        <h4 class="text-xs font-black text-rose-600">{{ __('إلغاء جميع مواعيد اليوم') }}</h4>
                        <span id="cancel-day-target-date" class="text-[10.5px] text-clinic-muted font-bold block"></span>
                    </div>
                </div>
                <button type="button" data-on-click="closeCancelDayModal()" class="w-7 h-7 rounded-lg text-clinic-muted hover:text-clinic-text flex items-center justify-center cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            </div>

            <div class="bg-rose-500/10 border border-rose-500/20 rounded-2xl p-3.5 space-y-2 text-rose-700 dark:text-rose-400">
                <div class="flex items-center gap-1.5 font-black text-xs">
                    <span class="material-symbols-outlined text-[17px]">emergency_home</span>
                    <span>{{ __('تحذير إجراء جماعي طارئ') }}</span>
                </div>
                <p class="text-[11px] leading-relaxed">
                    {{ __('هذا الإجراء سيقوم بإلغاء') }} <strong id="cancel-day-count-preview" class="text-rose-800 dark:text-rose-300 underline">{{ __('جميع المواعيد القائمة') }}</strong> {{ __('في هذا اليوم، ورد المدفوعات الإلكترونية تلقائياً للمرضى، وإرسال إشعار فوري جماعي لهواتفهم.') }}
                </p>
            </div>

            <div class="space-y-1">
                <label class="text-[11px] font-bold text-clinic-text block">{{ __('الفرع المستهدف:') }}</label>
                <select id="cancel-day-branch-id" class="w-full bg-clinic-bg-subtle border border-clinic-border rounded-xl px-3 py-2 text-xs font-bold text-clinic-text focus:border-clinic-primary outline-hidden">
                    @foreach ($data['branches'] ?? [] as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-clinic-border/60">
                <button type="button" data-on-click="closeCancelDayModal()" class="px-3.5 py-2 rounded-xl text-xs font-bold text-clinic-muted hover:text-clinic-text bg-clinic-bg-subtle hover:bg-clinic-border/40 transition-colors cursor-pointer">
                    {{ __('تراجع') }}
                </button>
                <button type="button" id="confirm-cancel-day-btn" data-on-click="submitCancelDay()" class="px-4 py-2.5 rounded-xl text-xs font-black text-white bg-rose-600 hover:bg-rose-700 shadow-sm transition-all active:scale-95 cursor-pointer flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">dangerous</span>
                    <span>{{ __('نعم، إلغاء مواعيد هذا اليوم بالكامل') }}</span>
                </button>
            </div>
        </div>
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        var currentSelectedDate = '{{ $data['selected_date'] }}';
        var targetAppointmentId = null;
        var targetAppointmentHasRefund = false;

        function showAppToast(msg, type = 'info') {
            if (window.showToast) {
                window.showToast(msg, type);
                return;
            }
            window.appAlert(msg);
        }

        // 🌟 1. Walk-in Modal Functions
        function openWalkInModal() {
            document.getElementById('walkin-date').value = currentSelectedDate;
            document.getElementById('walkin-modal').classList.remove('hidden');
            walkinPickerReset('walkin-cal');
        }

        function closeWalkInModal() {
            document.getElementById('walkin-modal').classList.add('hidden');
            document.getElementById('walkin-form')?.reset();
            walkinPickerReset('walkin-cal');
        }

        async function submitWalkInAppointment() {
            // A registered patient picked from the search, or a new patient typed in by hand.
            const picked = walkinPickedPatient('walkin-cal');
            const isNew = walkinPickerIsNew('walkin-cal');
            const name = picked ? picked.name : document.getElementById('walkin-patient-name')?.value?.trim();
            const phone = picked ? picked.phone : document.getElementById('walkin-patient-phone')?.value?.trim();
            const age = picked ? (picked.age || '') : document.getElementById('walkin-patient-age')?.value?.trim();

            if (!picked && !isNew) {
                showAppToast({{ \Illuminate\Support\Js::from(__('ابحث عن المريض واختره، أو سجّله كمريض جديد.')) }}, 'warning');
                return;
            }
            const branchId = document.getElementById('walkin-branch-id')?.value;
            const serviceId = document.getElementById('walkin-service-id')?.value;
            const date = document.getElementById('walkin-date')?.value || currentSelectedDate;
            const time = document.getElementById('walkin-time')?.value;
            const notes = document.getElementById('walkin-notes')?.value?.trim();

            if (!name) {
                showAppToast({{ \Illuminate\Support\Js::from(__('يرجى إدخال اسم المريض')) }}, 'warning');
                return;
            }

            const btn = document.getElementById('submit-walkin-btn');
            btn.disabled = true;
            btn.innerHTML = `<span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span><span>${ {{ \Illuminate\Support\Js::from(__('جارٍ الحجز...')) }} }</span>`;

            try {
                const response = await fetch('/mobile/doctor-admin/appointments/walk-in', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        ...(picked ? {} : walkinPickerPayload('walkin-cal')),
                        patient_id: picked ? picked.id : null,
                        patient_name: name,
                        patient_phone: phone || null,
                        branch_id: branchId ? parseInt(branchId) : null,
                        service_id: serviceId ? parseInt(serviceId) : null,
                        appointment_date: date,
                        start_time: time,
                        notes: (notes ? notes + ' | ' : '') + (age ? `${ {{ \Illuminate\Support\Js::from(__('السن:')) }} } ${age}` : '')
                    })
                });

                const res = await response.json();

                // Reception must say who this is (number has patients / ID exists / number has an app account).
                if (walkinPickerHandleConflict('walkin-cal', res, () => submitWalkInAppointment())) {
                    showAppToast(res.message, 'warning');
                    return;
                }

                if (res.success) {
                    showAppToast({{ \Illuminate\Support\Js::from(__('تم تسجيل المريض وحجز الموعد بنجاح ⚡')) }}, 'success');
                    closeWalkInModal();
                    await refreshCurrentDateEvents();
                } else {
                    showAppToast(res.message || {{ \Illuminate\Support\Js::from(__('تعذر إتمام الحجز المباشر')) }}, 'error');
                }
            } catch (err) {
                showAppToast({{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء معالجة الحجز المباشر.')) }}, 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = `<span class="material-symbols-outlined text-[16px]">check_circle</span><span>${ {{ \Illuminate\Support\Js::from(__('تأكيد الحجز المباشر ⚡')) }} }</span>`;
            }
        }

        // 🌟 2. Mark No-Show Function
        async function markAppointmentNoShow(id, patientName) {
            if (!await window.appConfirm(`${ {{ \Illuminate\Support\Js::from(__('هل أنت متأكد من تسجيل المريض')) }} } "${patientName}" ${ {{ \Illuminate\Support\Js::from(__('كغائب لم يحضر (No-Show)؟')) }} }`)) {
                return;
            }

            try {
                const response = await fetch(`/mobile/doctor-admin/appointments/${id}/no-show`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });

                const res = await response.json();

                if (res.success) {
                    showAppToast({{ \Illuminate\Support\Js::from(__('تم تسجيل المريض كغائب (لم يحضر) وتحرير الخانة بنجاح')) }}, 'info');
                    await refreshCurrentDateEvents();
                } else {
                    showAppToast(res.message || {{ \Illuminate\Support\Js::from(__('تعذر تسجيل عدم الحضور')) }}, 'error');
                }
            } catch (err) {
                showAppToast({{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء تسجيل عدم الحضور.')) }}, 'error');
            }
        }

        // 🌟 3. Reschedule Functions
        function openRescheduleModal(id, date, time, patientName) {
            targetAppointmentId = id;
            document.getElementById('reschedule-patient-name').textContent = patientName;
            document.getElementById('reschedule-date').value = date;
            document.getElementById('reschedule-time').value = time;
            document.getElementById('reschedule-modal').classList.remove('hidden');
        }

        function closeRescheduleModal() {
            document.getElementById('reschedule-modal').classList.add('hidden');
            targetAppointmentId = null;
        }

        async function submitReschedule() {
            if (!targetAppointmentId) return;

            const date = document.getElementById('reschedule-date')?.value;
            const time = document.getElementById('reschedule-time')?.value;

            if (!date || !time) {
                showAppToast({{ \Illuminate\Support\Js::from(__('يرجى تحديد التاريخ والوقت الجديدين')) }}, 'warning');
                return;
            }

            const btn = document.getElementById('submit-reschedule-btn');
            btn.disabled = true;
            btn.innerHTML = `<span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span><span>${ {{ \Illuminate\Support\Js::from(__('جارٍ التعديل...')) }} }</span>`;

            try {
                const response = await fetch(`/mobile/doctor-admin/appointments/${targetAppointmentId}/reschedule`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        appointment_date: date,
                        start_time: time
                    })
                });

                const res = await response.json();

                if (res.success) {
                    showAppToast({{ \Illuminate\Support\Js::from(__('تم تغيير موعد الكشف بنجاح')) }}, 'success');
                    closeRescheduleModal();
                    await refreshCurrentDateEvents();
                } else {
                    showAppToast(res.message || {{ \Illuminate\Support\Js::from(__('تعذر تغيير الموعد')) }}, 'error');
                }
            } catch (err) {
                showAppToast({{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء تعديل الموعد.')) }}, 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = `<span class="material-symbols-outlined text-[16px]">save</span><span>${ {{ \Illuminate\Support\Js::from(__('حفظ الموعد الجديد')) }} }</span>`;
            }
        }

        // 🌟 4. Emergency Cancel Functions
        function openCancelModal(id, patientName, bookingCode, isPaid, paidAmount) {
            targetAppointmentId = id;
            targetAppointmentHasRefund = Boolean(isPaid && paidAmount > 0);
            document.getElementById('cancel-modal-patient').textContent = `${patientName} (${bookingCode})`;
            const refundNotice = document.getElementById('cancel-refund-notice');
            const refundText = document.getElementById('cancel-refund-text');
            if (isPaid && paidAmount > 0) {
                refundNotice.classList.remove('hidden');
                refundText.textContent = `${ {{ \Illuminate\Support\Js::from(__('المريض مسدد مبلغ')) }} } ${paidAmount} ${ {{ \Illuminate\Support\Js::from(__('ج.م، سيتم تحويل العملية للاسترداد المالي وفق السياسات وإشعار المريض.')) }} }`;
            } else {
                refundText.textContent = {{ \Illuminate\Support\Js::from(__('لم يتم تسجيل دفع إلكتروني لهذا الموعد. سيتم فك حجز الخانة وإشعار المريض.')) }};
            }
            document.getElementById('cancel-reason-input').value = '';
            document.getElementById('cancel-modal').classList.remove('hidden');
        }

        function closeCancelModal() {
            document.getElementById('cancel-modal').classList.add('hidden');
            targetAppointmentId = null;
        }

        function selectCancelReason(reason) {
            document.getElementById('cancel-reason-input').value = reason;
        }

        async function submitCancelAppointment() {
            if (!targetAppointmentId) return;

            const reason = document.getElementById('cancel-reason-input')?.value?.trim();
            const btn = document.getElementById('submit-cancel-btn');
            // A paid booking waits for Paymob to confirm the refund, which can take several seconds.
            const busyLabel = targetAppointmentHasRefund
                ? {{ \Illuminate\Support\Js::from(__('جارٍ الإلغاء واسترداد المبلغ...')) }}
                : {{ \Illuminate\Support\Js::from(__('جارٍ الإلغاء...')) }};
            document.querySelectorAll('#cancel-modal button').forEach((el) => { el.disabled = true; });
            btn.innerHTML = `<span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span><span>${busyLabel}</span>`;

            try {
                const response = await fetch(`/mobile/doctor-admin/appointments/${targetAppointmentId}/cancel`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ reason: reason })
                });

                const res = await response.json();

                if (res.success) {
                    showAppToast({{ \Illuminate\Support\Js::from(__('تم إلغاء الموعد وإخطار المريض بنجاح')) }}, 'success');
                    closeCancelModal();
                    await refreshCurrentDateEvents();
                } else {
                    showAppToast(res.message || {{ \Illuminate\Support\Js::from(__('تعذر إلغاء الموعد')) }}, 'error');
                }
            } catch (err) {
                showAppToast({{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء إلغاء الموعد.')) }}, 'error');
            } finally {
                document.querySelectorAll('#cancel-modal button').forEach((el) => { el.disabled = false; });
                btn.innerHTML = `<span class="material-symbols-outlined text-[16px]">event_busy</span><span>${ {{ \Illuminate\Support\Js::from(__('تأكيد إلغاء الموعد')) }} }</span>`;
            }
        }

        // 🌟 5. Cancel Day Functions
        function openCancelDayModal() {
            document.getElementById('cancel-day-target-date').textContent = `${ {{ \Illuminate\Support\Js::from(__('تاريخ:')) }} } ${currentSelectedDate}`;
            document.getElementById('cancel-day-modal').classList.remove('hidden');
        }

        function closeCancelDayModal() {
            document.getElementById('cancel-day-modal').classList.add('hidden');
        }

        async function submitCancelDay() {
            const branchId = document.getElementById('cancel-day-branch-id')?.value;
            const btn = document.getElementById('confirm-cancel-day-btn');
            btn.disabled = true;
            btn.innerHTML = `<span class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span><span>${ {{ \Illuminate\Support\Js::from(__('جارٍ إلغاء اليوم...')) }} }</span>`;

            try {
                const response = await fetch('/mobile/doctor-admin/calendar/cancel-day', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        branch_id: branchId ? parseInt(branchId) : 1,
                        date: currentSelectedDate,
                        confirmed: true
                    })
                });

                const res = await response.json();

                if (res.success) {
                    showAppToast(res.message || {{ \Illuminate\Support\Js::from(__('تم إلغاء جميع مواعيد اليوم بنجاح')) }}, 'success');
                    closeCancelDayModal();
                    await refreshCurrentDateEvents();
                } else {
                    showAppToast(res.message || {{ \Illuminate\Support\Js::from(__('تعذر إلغاء مواعيد اليوم')) }}, 'error');
                }
            } catch (err) {
                showAppToast({{ \Illuminate\Support\Js::from(__('حدث خطأ أثناء إلغاء مواعيد اليوم.')) }}, 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = `<span class="material-symbols-outlined text-[16px]">dangerous</span><span>${ {{ \Illuminate\Support\Js::from(__('نعم، إلغاء مواعيد هذا اليوم بالكامل')) }} }</span>`;
            }
        }

        /** Keeps the count on a day of the month grid in step with that day's list (after a walk-in, a cancel...). */
        function updateCalendarDayBadge(dateStr, count, hasPending) {
            const cell = document.querySelector(`.calendar-day-cell[data-date="${dateStr}"]`);
            if (!cell) return;
            const selected = cell.classList.contains('bg-clinic-primary');
            const slot = cell.children[1];
            if (!count) {
                const empty = document.createElement('span');
                empty.className = 'w-1 h-1 rounded-full opacity-0';
                slot ? slot.replaceWith(empty) : cell.appendChild(empty);
                return;
            }
            const wrap = document.createElement('div');
            wrap.className = 'flex items-center gap-0.5';
            const badge = document.createElement('span');
            badge.className = `inline-block px-1 py-0.2 rounded-full text-[8px] font-bold font-mono leading-none ${selected ? 'bg-white text-clinic-primary' : (hasPending ? 'bg-amber-500 text-white' : 'bg-clinic-primary text-white')}`;
            badge.textContent = String(count);
            wrap.appendChild(badge);
            slot ? slot.replaceWith(wrap) : cell.appendChild(wrap);
        }

        async function refreshCurrentDateEvents() {
            await selectCalendarDate(currentSelectedDate, null);
        }

        function calEsc(value) {
            return String(value ?? '').replace(/[&<>"'`]/g, (ch) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", "\"": "&quot;", "'": "&#39;", "`": "&#96;" }[ch]));
        }

        // A copy of an appointment with every text value HTML-escaped (numbers and flags kept).
        function calSafe(apt) {
            const out = {};
            Object.keys(apt || {}).forEach((key) => { out[key] = typeof apt[key] === 'string' ? calEsc(apt[key]) : apt[key]; });
            return out;
        }

        async function selectCalendarDate(dateStr, cellEl) {
            currentSelectedDate = dateStr;

            // تحديث تصميم الخلية المحددة فوراً
            document.querySelectorAll('.calendar-day-cell').forEach(el => {
                el.classList.remove('bg-clinic-primary', 'text-white', 'font-black', 'shadow-xs', 'ring-2', 'ring-clinic-primary/30');
                el.classList.add('bg-clinic-bg-subtle/70', 'text-clinic-text');
                const textSpan = el.querySelector('span');
                if (textSpan && !el.classList.contains('border-clinic-primary/30')) {
                    textSpan.classList.remove('text-white');
                    textSpan.classList.add('text-clinic-text');
                }
            });

            if (cellEl) {
                cellEl.classList.remove('bg-clinic-bg-subtle/70', 'text-clinic-text');
                cellEl.classList.add('bg-clinic-primary', 'text-white', 'font-black', 'shadow-xs', 'ring-2', 'ring-clinic-primary/30');
                const textSpan = cellEl.querySelector('span');
                if (textSpan) {
                    textSpan.classList.remove('text-clinic-text');
                    textSpan.classList.add('text-white');
                }
            }

            const listContainer = document.getElementById('appointments-timeline-list');
            const headingEl = document.getElementById('selected-date-heading');
            const countEl = document.getElementById('selected-date-count');
            const cancelDayBtn = document.getElementById('cancel-day-btn');

            if (listContainer) {
                listContainer.innerHTML = `
                    <div class="p-6 text-center space-y-2">
                        <span class="material-symbols-outlined text-clinic-primary text-[28px] animate-spin">progress_activity</span>
                        <p class="text-xs text-clinic-muted font-bold">${ {{ \Illuminate\Support\Js::from(__('جارٍ جلب مواعيد اليوم...')) }} }</p>
                    </div>
                `;
            }

            try {
                const response = await fetch(`/mobile/doctor-admin/calendar/events?date=${encodeURIComponent(dateStr)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const res = await response.json();

                if (res.success) {
                    updateCalendarDayBadge(dateStr, res.count, (res.appointments || []).some(a => a.status === 'pending'));
                    if (headingEl) headingEl.textContent = `${ {{ \Illuminate\Support\Js::from(__('مواعيد:')) }} } ${res.date_formatted}`;
                    if (countEl) countEl.textContent = `${res.count} ${ {{ \Illuminate\Support\Js::from(__('موعد')) }} }`;

                    if (cancelDayBtn) {
                        if (res.count > 0) {
                            cancelDayBtn.classList.remove('hidden');
                        } else {
                            cancelDayBtn.classList.add('hidden');
                        }
                    }

                    if (listContainer) {
                        if (!res.appointments || res.appointments.length === 0) {
                            listContainer.innerHTML = `
                                <div class="bg-clinic-card rounded-2xl border border-clinic-border p-6 text-center space-y-2">
                                    <div class="w-12 h-12 rounded-2xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border flex items-center justify-center mx-auto">
                                        <span class="material-symbols-outlined text-[24px]">event_busy</span>
                                    </div>
                                    <h5 class="text-xs font-black text-clinic-text">${ {{ \Illuminate\Support\Js::from(__('لا توجد مواعيد محجوزة في هذا اليوم')) }} }</h5>
                                    <p class="text-[10.5px] text-clinic-muted max-w-xs mx-auto leading-relaxed">
                                        ${ {{ \Illuminate\Support\Js::from(__('اليوم متاح لحجز كشوفات جديدة بناءً على ساعات العمل الرسمية للعيادة.')) }} }
                                    </p>
                                </div>
                            `;
                        } else {
                            listContainer.innerHTML = res.appointments.map(rawApt => {
                                // Every text the patient can write is escaped before it goes into HTML;
                                // values passed to click handlers go in as JSON instead.
                                const apt = calSafe(rawApt);
                                const jsArg = (value) => calEsc(JSON.stringify(String(value ?? '')));
                                const badgeColor = 
                                    apt.status === 'confirmed' ? 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20' :
                                    apt.status === 'pending' ? 'bg-amber-500/10 text-amber-600 border-amber-500/20' :
                                    apt.status === 'completed' ? 'bg-blue-500/10 text-blue-600 border-blue-500/20' :
                                    'bg-rose-500/10 text-rose-600 border-rose-500/20';

                                const actionLink = apt.is_video && apt.video_url
                                    ? `<a href="${apt.video_url}" class="text-sky-600 font-bold flex items-center gap-0.5 hover:underline"><span class="material-symbols-outlined text-[13px]">videocam</span><span>${ {{ \Illuminate\Support\Js::from(__('غرفة الفيديو')) }} }</span></a>`
                                    : (apt.status === 'pending'
                                        ? `<a href="/mobile/doctor-admin/pending-approvals" class="text-amber-600 font-bold flex items-center gap-0.5 hover:underline"><span class="material-symbols-outlined text-[13px]">pending_actions</span><span>${ {{ \Illuminate\Support\Js::from(__('اعتماد الحجز')) }} }</span></a>`
                                        : '');

                                const phoneActions = apt.patient_phone
                                    ? `<div class="flex items-center gap-1 shrink-0">
                                           <a href="tel:${String(rawApt.patient_phone).replace(/[^0-9+]/g, '')}" class="w-7 h-7 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text border border-clinic-border/60 flex items-center justify-center"><span class="material-symbols-outlined text-[15px]">call</span></a>
                                           <a href="https://wa.me/${String(rawApt.patient_phone).replace(/[^0-9]/g, '')}" target="_blank" rel="noopener" class="w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 flex items-center justify-center"><span class="material-symbols-outlined text-[15px]">chat</span></a>
                                       </div>`
                                    : '';

                                const isInactive = ['completed', 'cancelled', 'rejected', 'no_show'].includes(apt.status);
                                let actionButtons = '';
                                if (!isInactive) {
                                    const safeName = jsArg(rawApt.patient_name);
                                    actionButtons = `
                                        <div class="flex items-center justify-end gap-1.5 pt-1.5 border-t border-dashed border-clinic-border/50">
                                            ${apt.can_no_show ? `
                                                <button type="button" data-on-click="markAppointmentNoShow(${Number(rawApt.id)}, ${safeName})" class="px-2 py-1 rounded-lg text-[10.5px] font-bold text-amber-600 bg-amber-500/10 hover:bg-amber-500/20 border border-amber-500/20 transition-all flex items-center gap-1 active:scale-95 cursor-pointer" title="${ {{ \Illuminate\Support\Js::from(__('تسجيل المريض كغائب لم يحضر')) }} }">
                                                    <span class="material-symbols-outlined text-[13px]">person_off</span>
                                                    <span>${ {{ \Illuminate\Support\Js::from(__('عدم حضور')) }} }</span>
                                                </button>
                                            ` : ''}
                                            ${apt.can_reschedule ? `
                                                <button type="button" data-on-click="openRescheduleModal(${Number(rawApt.id)}, ${jsArg(rawApt.appointment_date)}, ${jsArg(rawApt.start_time)}, ${safeName})" class="px-2 py-1 rounded-lg text-[10.5px] font-bold text-clinic-primary bg-clinic-primary/10 hover:bg-clinic-primary/20 border border-clinic-primary/20 transition-all flex items-center gap-1 active:scale-95 cursor-pointer" title="${ {{ \Illuminate\Support\Js::from(__('تغيير موعد الكشف')) }} }">
                                                    <span class="material-symbols-outlined text-[13px]">edit_calendar</span>
                                                    <span>${ {{ \Illuminate\Support\Js::from(__('تغيير الميعاد')) }} }</span>
                                                </button>
                                            ` : ''}
                                            ${apt.can_cancel ? `
                                                <button type="button" data-on-click="openCancelModal(${Number(rawApt.id)}, ${safeName}, ${jsArg(rawApt.booking_code)}, ${rawApt.is_paid ? 'true' : 'false'}, ${Number(rawApt.paid_amount) || 0})" class="px-2 py-1 rounded-lg text-[10.5px] font-bold text-rose-600 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/20 transition-all flex items-center gap-1 active:scale-95 cursor-pointer" title="${ {{ \Illuminate\Support\Js::from(__('إلغاء الموعد لظرف طارئ مع استرداد المبلغ')) }} }">
                                                    <span class="material-symbols-outlined text-[13px]">close</span>
                                                    <span>${ {{ \Illuminate\Support\Js::from(__('إلغاء الموعد')) }} }</span>
                                                </button>
                                            ` : ''}
                                        </div>
                                    `;
                                }

                                return `
                                    <div class="bg-clinic-card rounded-2xl border border-clinic-border/80 p-3 space-y-2.5 shadow-2xs text-start">
                                        <div class="flex items-center justify-between gap-2 border-b border-clinic-border/50 pb-2">
                                            <div class="flex items-center gap-1.5">
                                                <span class="bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 text-[10px] font-black px-2 py-0.5 rounded-lg font-mono flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-[13px]">schedule</span>
                                                    <span>${apt.time_formatted || {{ \Illuminate\Support\Js::from(__('محدد')) }}}</span>
                                                </span>
                                                <span class="text-[9px] font-bold px-2 py-0.5 rounded-md border ${badgeColor}">
                                                    ${apt.status_label}
                                                </span>
                                            </div>
                                            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-clinic-muted">
                                                <span class="material-symbols-outlined text-[13px]">${apt.consultation_type_icon}</span>
                                                <span>${apt.consultation_type_label}</span>
                                            </span>
                                        </div>
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <div class="w-9 h-9 rounded-xl bg-clinic-bg-subtle text-clinic-primary flex items-center justify-center font-black text-xs shrink-0 border border-clinic-border">
                                                    ${calEsc(String(rawApt.patient_name || '').charAt(0))}
                                                </div>
                                                <div class="min-w-0">
                                                    <h5 class="text-xs font-black text-clinic-text truncate">${apt.patient_name}</h5>
${apt.patient_family_label ? `<span class="inline-flex items-center gap-0.5 text-[9.5px] font-black text-clinic-primary bg-clinic-primary-light border border-clinic-primary/15 rounded-md px-1.5 py-0.5 mt-0.5"><span class="material-symbols-outlined text-[12px]">family_restroom</span>${apt.patient_family_label}</span>` : ''}
                                                    <p class="text-[10px] text-clinic-muted font-bold truncate mt-0.5">${apt.service_name} • <span class="font-mono text-clinic-primary">${apt.booking_code}</span></p>
                                                    ${apt.payment_line ? `<span class="staff-payment-line inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-lg text-[10px] font-black border ${apt.payment_tone === 'emerald' ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20' : 'bg-amber-500/10 text-amber-700 dark:text-amber-300 border-amber-500/25'}"><span class="material-symbols-outlined text-[12px]">payments</span>${apt.payment_line}</span>` : ''}
                                                </div>
                                            </div>
                                            ${phoneActions}
                                        </div>
                                        <div class="flex flex-col gap-2 pt-2 border-t border-clinic-border/40">
                                            <div class="flex items-center justify-between text-[10px] text-clinic-muted font-medium">
                                                <span>${apt.branch_name} ${ {{ \Illuminate\Support\Js::from(__('• د.')) }} } ${apt.doctor_name}</span>
                                                ${actionLink}
                                            </div>
                                            ${actionButtons}
                                        </div>
                                    </div>
                                `;
                            }).join('');
                        }
                    }
                }
            } catch (e) {
                if (listContainer) {
                    listContainer.innerHTML = `
                        <div class="p-4 text-center text-rose-500 text-xs font-bold">
                            ${ {{ \Illuminate\Support\Js::from(__('تعذر تحديث المواعيد، يرجى المحاولة مرة أخرى.')) }} }
                        </div>
                    `;
                }
            }
        }
    </script>
</x-mobile.layout>
