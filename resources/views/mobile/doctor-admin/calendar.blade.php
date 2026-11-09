<x-mobile.layout :activeTab="'schedules'">
    <x-slot:title>رزنامة مواعيد العيادة - {{ $data['clinic_name'] ?? 'العيادة' }}</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg" dir="rtl">
        <!-- 🔹 1. رأس الصفحة القياسي -->
        <div class="shrink-0 z-30">
            <x-mobile.header
                :showBack="true"
                :backUrl="route('mobile.doctor-admin.dashboard')"
                title="رزنامة مواعيد العيادة"
                subtitle="استعراض وجدولة الحجوزات المستقبلية"
                :showMenu="true"
                :showThemeToggle="false"
            />
        </div>

        <!-- 🔹 2. المحتوى القابل للتمرير -->
        <div class="flex-1 min-h-0 w-full overflow-y-auto hide-scrollbar p-4 space-y-3.5 pb-8 text-right" id="calendar-container">

            <!-- 🌟 2.1 شريط التنقل بين الشهور وزر اليوم -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border/80 p-3 flex items-center justify-between gap-2 shadow-2xs">
                <!-- الشهر السابق -->
                <a href="{{ route('mobile.doctor-admin.calendar', ['month' => $data['prev_month'], 'year' => $data['prev_year']]) }}"
                   class="w-9 h-9 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text hover:text-clinic-primary border border-clinic-border/60 flex items-center justify-center transition-colors shrink-0"
                   title="الشهر السابق">
                    <span class="material-symbols-outlined text-[19px]">chevron_right</span>
                </a>

                <!-- عنوان الشهر والسنة الحاليين -->
                <div class="text-center min-w-0">
                    <h3 class="text-xs font-black text-clinic-text flex items-center justify-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-clinic-primary">calendar_month</span>
                        <span>{{ $data['month_name_ar'] }} {{ $data['current_year'] }}</span>
                    </h3>
                    <span class="text-[9.5px] text-clinic-muted font-bold block mt-0.5">
                        إجمالي الشهر: <span class="text-clinic-primary font-mono">{{ $data['month_summary']['total'] }}</span> موعد
                    </span>
                </div>

                <!-- زر الانتقال لليوم والشهر القادم -->
                <div class="flex items-center gap-1.5 shrink-0">
                    <a href="{{ route('mobile.doctor-admin.calendar', ['date' => now()->toDateString(), 'month' => now()->month, 'year' => now()->year]) }}"
                       class="px-2.5 py-1.5 rounded-xl bg-clinic-primary/10 hover:bg-clinic-primary/15 text-clinic-primary text-[10px] font-black border border-clinic-primary/20 transition-colors">
                        اليوم
                    </a>
                    <a href="{{ route('mobile.doctor-admin.calendar', ['month' => $data['next_month'], 'year' => $data['next_year']]) }}"
                       class="w-9 h-9 rounded-xl bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text hover:text-clinic-primary border border-clinic-border/60 flex items-center justify-center transition-colors"
                       title="الشهر القادم">
                        <span class="material-symbols-outlined text-[19px]">chevron_left</span>
                    </a>
                </div>
            </div>

            <!-- 🌟 2.2 ملخص مواعيد الشهر الحالي -->
            <div class="grid grid-cols-4 gap-2 text-center text-[10px]">
                <div class="bg-clinic-card rounded-2xl p-2 border border-clinic-border/70 space-y-0.5">
                    <span class="text-clinic-muted font-bold block">إجمالي</span>
                    <span class="text-xs font-black text-clinic-text font-mono block">{{ $data['month_summary']['total'] }}</span>
                </div>
                <div class="bg-clinic-card rounded-2xl p-2 border border-emerald-500/20 bg-emerald-500/5 space-y-0.5">
                    <span class="text-emerald-600 dark:text-emerald-400 font-bold block">مؤكد</span>
                    <span class="text-xs font-black text-emerald-600 dark:text-emerald-400 font-mono block">{{ $data['month_summary']['confirmed'] }}</span>
                </div>
                <a href="{{ route('mobile.doctor-admin.pending-approvals') }}" class="bg-clinic-card rounded-2xl p-2 border border-amber-500/20 bg-amber-500/5 space-y-0.5 hover:border-amber-500/50 transition-colors">
                    <span class="text-amber-600 dark:text-amber-400 font-bold block">معلق</span>
                    <span class="text-xs font-black text-amber-600 dark:text-amber-400 font-mono block">{{ $data['month_summary']['pending'] }}</span>
                </a>
                <div class="bg-clinic-card rounded-2xl p-2 border border-blue-500/20 bg-blue-500/5 space-y-0.5">
                    <span class="text-blue-600 dark:text-blue-400 font-bold block">مكتمل</span>
                    <span class="text-xs font-black text-blue-600 dark:text-blue-400 font-mono block">{{ $data['month_summary']['completed'] }}</span>
                </div>
            </div>

            <!-- 🌟 2.3 شبكة الرزنامة الشهرية (Calendar Grid) -->
            <div class="bg-clinic-card rounded-2xl border border-clinic-border/80 p-3 space-y-2.5 shadow-2xs">
                <!-- أيام الأسبوع -->
                <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-black text-clinic-muted border-b border-clinic-border/60 pb-2">
                    <div>السبت</div>
                    <div>الأحد</div>
                    <div>الإثنين</div>
                    <div>الثلاثاء</div>
                    <div>الأربعاء</div>
                    <div>الخميس</div>
                    <div>الجمعة</div>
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
                                onclick="selectCalendarDate('{{ $day['date'] }}', this)"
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
                <!-- عنوان اليوم المحدد مع العداد -->
                <div class="flex items-center justify-between px-1">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-clinic-primary"></span>
                        <h4 class="text-xs font-black text-clinic-text" id="selected-date-heading">
                            مواعيد: {{ $data['selected_date_formatted'] }}
                        </h4>
                    </div>
                    <span class="text-[10px] text-clinic-muted font-bold font-mono" id="selected-date-count">
                        {{ count($data['selected_appointments']) }} موعد
                    </span>
                </div>

                <!-- قائمة المواعيد المجدولة لليوم -->
                <div id="appointments-timeline-list" class="space-y-2.5">
                    @forelse ($data['selected_appointments'] as $apt)
                        <div class="bg-clinic-card rounded-2xl border border-clinic-border/80 p-3 space-y-2.5 shadow-2xs hover:border-clinic-primary/40 transition-all text-right">
                            
                            <!-- رأس كارت الموعد: الوقت + الحالة + نوع الاستشارة -->
                            <div class="flex items-center justify-between gap-2 border-b border-clinic-border/50 pb-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 text-[10px] font-black px-2 py-0.5 rounded-lg font-mono flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[13px]">schedule</span>
                                        <span>{{ $apt['time_formatted'] ?: 'محدد' }}</span>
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
                                        <p class="text-[10px] text-clinic-muted font-bold truncate mt-0.5">
                                            {{ $apt['service_name'] }} • <span class="font-mono text-clinic-primary">{{ $apt['booking_code'] }}</span>
                                        </p>
                                    </div>
                                </div>

                                <!-- التواصل المباشر مع المريض -->
                                @if (!empty($apt['patient_phone']))
                                    <div class="flex items-center gap-1 shrink-0">
                                        <a href="tel:{{ $apt['patient_phone'] }}"
                                           title="اتصال هاتفي"
                                           class="w-7 h-7 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text hover:text-clinic-primary border border-clinic-border/60 flex items-center justify-center transition-colors">
                                            <span class="material-symbols-outlined text-[15px]">call</span>
                                        </a>
                                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $apt['patient_phone']) }}"
                                           target="_blank"
                                           rel="noopener"
                                           title="مراسلة واتساب"
                                           class="w-7 h-7 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 border border-emerald-500/20 flex items-center justify-center transition-colors">
                                            <span class="material-symbols-outlined text-[15px]">chat</span>
                                        </a>
                                    </div>
                                @endif
                            </div>

                            <!-- فرع العيادة والمعالج -->
                            <div class="flex items-center justify-between text-[10px] text-clinic-muted font-medium pt-1 border-t border-clinic-border/40">
                                <span>{{ $apt['branch_name'] }} • د. {{ $apt['doctor_name'] }}</span>
                                @if ($apt['is_video'] && !empty($apt['video_url']))
                                    <a href="{{ $apt['video_url'] }}"
                                       class="text-sky-600 font-bold flex items-center gap-0.5 hover:underline">
                                        <span class="material-symbols-outlined text-[13px]">videocam</span>
                                        <span>غرفة الفيديو</span>
                                    </a>
                                @elseif ($apt['status'] === 'pending')
                                    <a href="{{ route('mobile.doctor-admin.pending-approvals') }}"
                                       class="text-amber-600 font-bold flex items-center gap-0.5 hover:underline">
                                        <span class="material-symbols-outlined text-[13px]">pending_actions</span>
                                        <span>اعتماد الحجز</span>
                                    </a>
                                @endif
                            </div>

                        </div>
                    @empty
                        <!-- 🌟 حالة عدم وجود مواعيد في اليوم المحدد -->
                        <div class="bg-clinic-card rounded-2xl border border-clinic-border p-6 text-center space-y-2">
                            <div class="w-12 h-12 rounded-2xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border flex items-center justify-center mx-auto">
                                <span class="material-symbols-outlined text-[24px]">event_busy</span>
                            </div>
                            <h5 class="text-xs font-black text-clinic-text">لا توجد مواعيد محجوزة في هذا اليوم</h5>
                            <p class="text-[10.5px] text-clinic-muted max-w-xs mx-auto leading-relaxed">
                                اليوم متاح لحجز كشوفات جديدة بناءً على ساعات العمل الرسمية للعيادة.
                            </p>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

        <!-- 🔹 3. شريط التنقل السفلي الخاص بالطبيب -->
        <div class="shrink-0 z-30">
            <x-mobile.doctor-bottom-nav active="schedules" />
        </div>
    </div>

    <script>
        async function selectCalendarDate(dateStr, cellEl) {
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

            if (listContainer) {
                listContainer.innerHTML = `
                    <div class="p-6 text-center space-y-2">
                        <span class="material-symbols-outlined text-clinic-primary text-[28px] animate-spin">progress_activity</span>
                        <p class="text-xs text-clinic-muted font-bold">جارٍ جلب مواعيد اليوم...</p>
                    </div>
                `;
            }

            try {
                const response = await fetch(`/mobile/doctor-admin/calendar/events?date=${encodeURIComponent(dateStr)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const res = await response.json();

                if (res.success) {
                    if (headingEl) headingEl.textContent = `مواعيد: ${res.date_formatted}`;
                    if (countEl) countEl.textContent = `${res.count} موعد`;

                    if (listContainer) {
                        if (!res.appointments || res.appointments.length === 0) {
                            listContainer.innerHTML = `
                                <div class="bg-clinic-card rounded-2xl border border-clinic-border p-6 text-center space-y-2">
                                    <div class="w-12 h-12 rounded-2xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border flex items-center justify-center mx-auto">
                                        <span class="material-symbols-outlined text-[24px]">event_busy</span>
                                    </div>
                                    <h5 class="text-xs font-black text-clinic-text">لا توجد مواعيد محجوزة في هذا اليوم</h5>
                                    <p class="text-[10.5px] text-clinic-muted max-w-xs mx-auto leading-relaxed">
                                        اليوم متاح لحجز كشوفات جديدة بناءً على ساعات العمل الرسمية للعيادة.
                                    </p>
                                </div>
                            `;
                        } else {
                            listContainer.innerHTML = res.appointments.map(apt => {
                                const badgeColor = 
                                    apt.status === 'confirmed' ? 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20' :
                                    apt.status === 'pending' ? 'bg-amber-500/10 text-amber-600 border-amber-500/20' :
                                    apt.status === 'completed' ? 'bg-blue-500/10 text-blue-600 border-blue-500/20' :
                                    'bg-rose-500/10 text-rose-600 border-rose-500/20';

                                const actionLink = apt.is_video && apt.video_url
                                    ? `<a href="${apt.video_url}" class="text-sky-600 font-bold flex items-center gap-0.5 hover:underline"><span class="material-symbols-outlined text-[13px]">videocam</span><span>غرفة الفيديو</span></a>`
                                    : (apt.status === 'pending'
                                        ? `<a href="/mobile/doctor-admin/pending-approvals" class="text-amber-600 font-bold flex items-center gap-0.5 hover:underline"><span class="material-symbols-outlined text-[13px]">pending_actions</span><span>اعتماد الحجز</span></a>`
                                        : '');

                                const phoneActions = apt.patient_phone
                                    ? `<div class="flex items-center gap-1 shrink-0">
                                           <a href="tel:${apt.patient_phone}" class="w-7 h-7 rounded-lg bg-clinic-bg-subtle hover:bg-clinic-primary/10 text-clinic-text border border-clinic-border/60 flex items-center justify-center"><span class="material-symbols-outlined text-[15px]">call</span></a>
                                           <a href="https://wa.me/${apt.patient_phone.replace(/[^0-9]/g, '')}" target="_blank" rel="noopener" class="w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 flex items-center justify-center"><span class="material-symbols-outlined text-[15px]">chat</span></a>
                                       </div>`
                                    : '';

                                return `
                                    <div class="bg-clinic-card rounded-2xl border border-clinic-border/80 p-3 space-y-2.5 shadow-2xs text-right">
                                        <div class="flex items-center justify-between gap-2 border-b border-clinic-border/50 pb-2">
                                            <div class="flex items-center gap-1.5">
                                                <span class="bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 text-[10px] font-black px-2 py-0.5 rounded-lg font-mono flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-[13px]">schedule</span>
                                                    <span>${apt.time_formatted || 'محدد'}</span>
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
                                                    ${apt.patient_name.charAt(0)}
                                                </div>
                                                <div class="min-w-0">
                                                    <h5 class="text-xs font-black text-clinic-text truncate">${apt.patient_name}</h5>
                                                    <p class="text-[10px] text-clinic-muted font-bold truncate mt-0.5">${apt.service_name} • <span class="font-mono text-clinic-primary">${apt.booking_code}</span></p>
                                                </div>
                                            </div>
                                            ${phoneActions}
                                        </div>
                                        <div class="flex items-center justify-between text-[10px] text-clinic-muted font-medium pt-1 border-t border-clinic-border/40">
                                            <span>${apt.branch_name} • د. ${apt.doctor_name}</span>
                                            ${actionLink}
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
                            تعذر تحديث المواعيد، يرجى المحاولة مرة أخرى.
                        </div>
                    `;
                }
            }
        }
    </script>
</x-mobile.layout>
