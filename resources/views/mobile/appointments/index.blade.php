<x-mobile.layout :activeTab="'appointments'">
    <x-slot:title>مواعيدي وكشوفاتي - عيادة د. أحمد خليل</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        <!-- 🔹 1. Header with Direct Action -->
        <x-mobile.header
            :showBack="true"
            backUrl="/mobile/home"
            title="مواعيدي وكشوفاتي"
            subtitle="سجل الزيارات والمواعيد الطبية"
            :showMenu="true"
            :showThemeToggle="true"
        />

        <!-- 🔹 2. Scrollable Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-4 space-y-4 pb-32 text-right">

            <!-- 1. شريط التبويبات الفاخر والأزرار السريعة -->
            <div class="space-y-2.5">
                <!-- Segmented Control Tabs -->
                <div class="bg-clinic-card p-1 rounded-2xl border border-clinic-border shadow-2xs flex items-center justify-between text-xs font-bold">
                    <button type="button"
                            data-tab-target="upcoming"
                            id="tab-btn-upcoming"
                            class="tab-btn flex-1 py-2 rounded-xl transition-all duration-200 text-center cursor-pointer bg-clinic-primary text-white shadow-xs font-black">
                        القادمة (<span id="count-upcoming">{{ $data['counts']['upcoming'] }}</span>)
                    </button>
                    <button type="button"
                            data-tab-target="past"
                            id="tab-btn-past"
                            class="tab-btn flex-1 py-2 rounded-xl transition-all duration-200 text-center cursor-pointer text-clinic-muted hover:text-clinic-text font-bold">
                        السابقة (<span id="count-past">{{ $data['counts']['past'] }}</span>)
                    </button>
                    <button type="button"
                            data-tab-target="cancelled"
                            id="tab-btn-cancelled"
                            class="tab-btn flex-1 py-2 rounded-xl transition-all duration-200 text-center cursor-pointer text-clinic-muted hover:text-clinic-text font-bold">
                        الملغاة (<span id="count-cancelled">{{ $data['counts']['cancelled'] }}</span>)
                    </button>
                </div>
            </div>

            <!-- 2. التبويب 1: المواعيد القادمة والنشطة -->
            <div id="tab-upcoming" class="tab-pane space-y-3.5">
                @forelse ($data['upcoming'] as $apt)
                    <div
                        class="bg-clinic-card rounded-3xl border border-clinic-border p-4 shadow-xs space-y-3 relative overflow-hidden transition-all hover:border-clinic-primary/40">

                        <!-- الرأس: بيانات الطبيب والحالة -->
                        <div class="flex items-center justify-between gap-2 border-b border-clinic-border/50 pb-3">
                            <div class="flex items-center gap-3">
                                <div class="relative shrink-0">
                                    <img src="{{ $apt['avatar'] }}" alt="{{ $apt['doctor_name'] }}"
                                         class="w-11 h-11 rounded-2xl object-cover border border-clinic-border shadow-2xs"/>
                                    @if (($apt['status_key'] ?? '') === 'checked_in')
                                        <span
                                            class="absolute -top-0.5 -right-0.5 w-3.5 h-3.5 bg-emerald-500 rounded-full ring-2 ring-clinic-card animate-pulse"></span>
                                    @endif
                                </div>
                                <div class="space-y-0.5">
                                    <h4 class="text-xs font-black text-clinic-text">{{ $apt['doctor_name'] }}</h4>
                                    <p class="text-[10px] text-clinic-muted font-medium">{{ $apt['doctor_specialty'] }}</p>
                                </div>
                            </div>

                            <span
                                class="inline-flex items-center gap-1 text-[9px] font-black px-2.5 py-1 rounded-full {{ $apt['badge_class'] ?? 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20' }} border shrink-0 whitespace-nowrap">
                                <span class="material-symbols-outlined text-[13px]">{{ $apt['badge_icon'] ?? 'check_circle' }}</span>
                                <span>{{ $apt['status'] }}</span>
                            </span>
                        </div>

                        <!-- شريط الطابور اللحظي في حال وصول المريض -->
                        @if (isset($apt['queue_note']) || ($apt['status_key'] ?? '') === 'checked_in')
                            <div class="bg-clinic-primary-soft border border-clinic-primary/30 p-3 rounded-2xl flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="relative flex h-3 w-3 shrink-0">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                        <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500"></span>
                                    </span>
                                    <div class="space-y-0.5">
                                        <span class="text-xs font-black text-clinic-primary block">دورك القادم في الكشف: <span
                                                class="font-mono text-sm">#{{ $apt['queue_number'] ?? 3 }}</span></span>
                                        <span class="text-[9px] text-clinic-muted font-medium block">أنت بالاستراحة - يُرجى الاستعداد للدخول</span>
                                    </div>
                                </div>
                                <span
                                    class="text-[9px] font-black text-emerald-700 dark:text-emerald-300 bg-emerald-500/10 px-2.5 py-1 rounded-lg border border-emerald-500/20 shrink-0 whitespace-nowrap">
                                    طابور حي
                                </span>
                            </div>
                        @endif

                        <!-- كارت الموعد والمكان الموحد (قابل للنقر) -->
                        <a href="{{ route('mobile.booking.appointment-details', ['appointment_id' => $apt['appointment_id'] ?? $apt['id'], 'booking_code' => $apt['booking_code'] ?? $apt['id']]) }}"
                           class="block bg-clinic-bg-subtle hover:bg-clinic-bg-subtle/80 rounded-2xl p-3 border border-clinic-border/50 space-y-2 transition-colors cursor-pointer">
                            <!-- التاريخ والتوقيت والسعر -->
                            <div class="flex items-center justify-between text-xs">
                                <div class="flex items-center gap-1.5 text-clinic-text font-black">
                                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">event_available</span>
                                    <span>{{ $apt['date'] }}</span>
                                </div>
                                <span
                                    class="font-mono font-black text-clinic-primary bg-clinic-card px-2 py-0.5 rounded-lg border border-clinic-border shadow-2xs">
                                    {{ $apt['time_display'] ?? $apt['time'] ?? $apt['start_time'] ?? '' }}
                                </span>
                            </div>

                            <!-- تفاصيل الفرع والخدمة -->
                            <div class="pt-1.5 border-t border-clinic-border/40 flex items-center justify-between text-[10px] text-clinic-muted font-medium">
                                <div class="flex items-center gap-1 truncate">
                                    <span class="material-symbols-outlined text-[14px] text-clinic-primary shrink-0">near_me</span>
                                    <span class="truncate">{{ $apt['branch_name'] ?? $apt['branch'] ?? '' }}</span>
                                </div>
                                <span class="font-bold text-clinic-text shrink-0 font-mono">{{ $apt['cost'] ?? '450 ج.م' }}</span>
                            </div>
                        </a>

                        <!-- أزرار الإجراءات المتناسقة -->
                        <div class="flex items-center gap-2 pt-1">
                            @if (($apt['status_key'] ?? '') === 'checked_in')
                                <a href="{{ route('mobile.booking.queue-tracker', ['appointment_id' => $apt['appointment_id'] ?? $apt['id']]) }}"
                                   class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[11px] font-black py-2.5 rounded-xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                                    <span class="material-symbols-outlined text-[16px]">hourglass_top</span>
                                    <span>متابعة شاشة الطابور اللحظي</span>
                                </a>
                            @else
                                <a href="{{ route('mobile.booking.appointment-details', ['appointment_id' => $apt['appointment_id'] ?? $apt['id'], 'booking_code' => $apt['booking_code'] ?? $apt['id']]) }}"
                                   class="flex-1 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[11px] font-black py-2.5 rounded-xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                                    <span class="material-symbols-outlined text-[16px]">confirmation_number</span>
                                    <span>عرض التذكرة والباركود</span>
                                </a>

                                <a href="{{ route('mobile.booking.reschedule-cancel', ['appointment_id' => $apt['appointment_id'] ?? $apt['id'], 'booking_code' => $apt['booking_code'] ?? $apt['id'], 'action' => 'reschedule']) }}"
                                   class="bg-clinic-primary-soft hover:bg-clinic-primary/20 text-clinic-primary border border-clinic-primary/30 text-[11px] font-black py-2.5 px-3 rounded-xl transition-all active:scale-[0.98] flex items-center justify-center gap-1 cursor-pointer">
                                    <span class="material-symbols-outlined text-[15px]">edit_calendar</span>
                                    <span>تعديل</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <!-- 🔹 كارت Empty State أنيق للمواعيد القادمة -->
                    <div class="bg-clinic-card rounded-3xl border border-clinic-border p-8 text-center space-y-4 shadow-xs my-4">
                        <div
                            class="w-16 h-16 rounded-3xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center mx-auto border border-clinic-primary/20 shadow-2xs">
                            <span class="material-symbols-outlined text-[32px]">calendar_today</span>
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-sm font-black text-clinic-text">لا توجد مواعيد قادمة</h4>
                            <p class="text-xs text-clinic-muted leading-relaxed">ليس لديك أي كشوفات أو مواعيد مجدولة حالياً. احجز موعدك الطبي الآن بكل
                                سهولة.</p>
                        </div>
                        <a href="{{ route('mobile.booking') }}"
                           class="inline-flex items-center justify-center gap-1.5 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black px-6 py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">add_circle</span>
                            <span>احجز موعدك الآن</span>
                        </a>
                    </div>
                @endforelse
            </div>

            <!-- 3. التبويب 2: الكشوفات السابقة والمكتملة -->
            <div id="tab-past" class="tab-pane space-y-3.5 hidden">
                @forelse ($data['past'] as $pastApt)
                    <div class="bg-clinic-card rounded-3xl border border-clinic-border p-4 shadow-xs space-y-3 transition-all hover:border-clinic-primary/40">

                        <!-- الرأس: اسم الخدمة والحالة -->
                        <div class="flex items-center justify-between gap-2 border-b border-clinic-border/50 pb-2.5">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[18px]">medical_services</span>
                                </div>
                                <div>
                                    <h5 class="text-xs font-black text-clinic-text">{{ $pastApt['service_name'] ?? (is_array($pastApt['service'] ?? null) ? $pastApt['service']['title'] : ($pastApt['service'] ?? 'كشف واستشارة طبية')) }}</h5>
                                    <span
                                        class="text-[10px] text-clinic-muted font-medium">{{ $pastApt['branch_name'] ?? $pastApt['branch'] ?? 'الفرع الرئيسي' }}</span>
                                </div>
                            </div>

                            <span
                                class="inline-flex items-center gap-1 text-[9px] font-black px-2.5 py-1 rounded-full {{ $pastApt['badge_class'] ?? 'bg-emerald-500/10 text-emerald-600 border-emerald-500/20' }} border shrink-0 whitespace-nowrap">
                                <span class="material-symbols-outlined text-[13px]">{{ $pastApt['badge_icon'] ?? 'task_alt' }}</span>
                                <span>{{ $pastApt['status'] }}</span>
                            </span>
                        </div>

                        <!-- تاريخ الزيارة والتوقيت (قابل للنقر) -->
                        <a href="{{ route('mobile.booking.appointment-details', ['appointment_id' => $pastApt['appointment_id'] ?? $pastApt['id'], 'booking_code' => $pastApt['booking_code'] ?? $pastApt['id']]) }}"
                           class="block bg-clinic-bg-subtle hover:bg-clinic-bg-subtle/80 rounded-2xl p-2.5 border border-clinic-border/40 transition-colors">
                            <div class="flex items-center justify-between text-xs font-bold text-clinic-text">
                                <div class="flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[16px] text-clinic-primary">event_available</span>
                                    <span>{{ $pastApt['date'] }}</span>
                                </div>
                                <span
                                    class="text-[10px] text-clinic-muted font-mono font-bold">{{ $pastApt['time_display'] ?? $pastApt['time'] ?? $pastApt['start_time'] ?? '' }}</span>
                            </div>
                        </a>

                        <!-- التشخيص والتوصية الطبية -->
                        @if (!empty($pastApt['diagnosis']))
                            <div class="bg-clinic-bg-subtle p-3 rounded-2xl text-[10px] border border-clinic-border/40 space-y-1">
                                <span class="text-[9px] text-clinic-muted font-black block">التشخيص والتوصية الطبية:</span>
                                <p class="font-bold text-clinic-text leading-relaxed">{{ $pastApt['diagnosis'] }}</p>
                            </div>
                        @endif

                        <!-- الإجراءات -->
                        <div class="flex items-center justify-between pt-1 text-[10px]">
                            @if (!empty($pastApt['prescription_id']))
                                <a href="{{ route('mobile.profile.prescriptions') }}"
                                   class="font-black text-clinic-primary hover:underline flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[15px]">prescriptions</span>
                                    <span>الروشتة الصادرة ({{ $pastApt['prescription_id'] }})</span>
                                </a>
                            @else
                                <a href="{{ route('mobile.booking.appointment-details', ['appointment_id' => $pastApt['appointment_id'] ?? $pastApt['id'], 'booking_code' => $pastApt['booking_code'] ?? $pastApt['id']]) }}"
                                   class="text-[10px] font-bold text-clinic-muted hover:text-clinic-primary flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]">info</span>
                                    <span>عرض تفاصيل الزيارة</span>
                                </a>
                            @endif

                            <a href="{{ route('mobile.booking') }}"
                               class="font-black text-clinic-primary bg-clinic-primary-soft hover:bg-clinic-primary hover:text-white px-3 py-1.5 rounded-xl border border-clinic-primary/20 transition-all cursor-pointer flex items-center gap-1">
                                <span class="material-symbols-outlined text-[13px]">add</span>
                                <span>كشف جديد</span>
                            </a>
                        </div>
                    </div>
                @empty
                    <!-- 🔹 كارت Empty State أنيق للمواعيد السابقة -->
                    <div class="bg-clinic-card rounded-3xl border border-clinic-border p-8 text-center space-y-4 shadow-xs my-4">
                        <div
                            class="w-16 h-16 rounded-3xl bg-slate-500/10 text-slate-500 flex items-center justify-center mx-auto border border-slate-500/20 shadow-2xs">
                            <span class="material-symbols-outlined text-[32px]">history</span>
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-sm font-black text-clinic-text">لا توجد زيارات سابقة</h4>
                            <p class="text-xs text-clinic-muted leading-relaxed">سجل زياراتك واستشاراتك السابقة سيكون متاحاً هنا بعد إتمام كشفك الأول
                                بالعيادة.</p>
                        </div>
                        <a href="{{ route('mobile.booking') }}"
                           class="inline-flex items-center justify-center gap-1.5 bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black px-6 py-3 rounded-2xl shadow-xs transition-all active:scale-[0.98] cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">add_circle</span>
                            <span>احجز موعدك الآن</span>
                        </a>
                    </div>
                @endforelse
            </div>

            <!-- 4. التبويب 3: المواعيد الملغاة والاعتذارات -->
            <div id="tab-cancelled" class="tab-pane space-y-3.5 hidden">
                @forelse ($data['cancelled'] as $cnl)
                    <div class="bg-clinic-card rounded-3xl border border-clinic-border p-4 shadow-xs space-y-3">

                        <!-- الرأس: اسم الخدمة والحالة -->
                        <div class="flex items-center justify-between gap-2 border-b border-clinic-border/50 pb-2.5">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-rose-500/10 text-rose-500 flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[18px]">event_busy</span>
                                </div>
                                <div>
                                    <h5 class="text-xs font-black text-clinic-text">{{ $cnl['service_name'] ?? (is_array($cnl['service'] ?? null) ? $cnl['service']['title'] : ($cnl['service'] ?? 'كشف واستشارة طبية')) }}</h5>
                                    <span
                                        class="text-[10px] text-clinic-muted font-medium">{{ $cnl['branch_name'] ?? $cnl['branch'] ?? 'الفرع الرئيسي' }}</span>
                                </div>
                            </div>

                            <span
                                class="inline-flex items-center gap-1 text-[9px] font-black px-2.5 py-1 rounded-full {{ $cnl['badge_class'] ?? 'bg-rose-500/10 text-rose-600 border-rose-500/20' }} border shrink-0 whitespace-nowrap">
                                <span class="material-symbols-outlined text-[13px]">{{ $cnl['badge_icon'] ?? 'cancel' }}</span>
                                <span>{{ $cnl['status'] }}</span>
                            </span>
                        </div>

                        <!-- تاريخ الموعد الملغي (قابل للنقر) -->
                        <a href="{{ route('mobile.booking.appointment-details', ['appointment_id' => $cnl['appointment_id'] ?? $cnl['id'], 'booking_code' => $cnl['booking_code'] ?? $cnl['id']]) }}"
                           class="block bg-clinic-bg-subtle hover:bg-clinic-bg-subtle/80 rounded-2xl p-2.5 border border-clinic-border/40 transition-colors">
                            <div class="flex items-center justify-between text-xs font-bold text-clinic-text">
                                <div class="flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[16px] text-clinic-muted">schedule</span>
                                    <span>{{ $cnl['date'] }}</span>
                                </div>
                                <span
                                    class="text-[10px] text-clinic-muted font-mono font-bold">{{ $cnl['time_display'] ?? $cnl['time'] ?? $cnl['start_time'] ?? '' }}</span>
                            </div>
                        </a>

                        <!-- سبب الإلغاء أو الاعتذار -->
                        <div class="bg-clinic-bg-subtle p-3 rounded-2xl text-[10px] border border-clinic-border/40 space-y-1">
                            <span class="text-[9px] text-clinic-muted font-black block">ملاحظة وتفاصيل الإلغاء:</span>
                            <p class="font-medium text-clinic-text leading-relaxed">{{ $cnl['cancel_reason'] ?? 'تم إلغاء الموعد بناءً على رغبة المريض' }}</p>
                        </div>

                        <!-- إجراءات الإلغاء -->
                        <div class="flex items-center justify-between pt-1">
                            @if (!empty($cnl['can_instant_reschedule']))
                                <a href="{{ route('mobile.booking') }}"
                                   class="w-full bg-clinic-primary hover:bg-clinic-primary-hover text-white text-xs font-black py-2.5 rounded-xl shadow-xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
                                    <span class="material-symbols-outlined text-[16px]">event_repeat</span>
                                    <span>اختيار موعد بديل فوري</span>
                                </a>
                            @else
                                <span class="text-[9px] text-clinic-muted font-mono font-bold">{{ $cnl['booking_code'] ?? $cnl['id'] }}</span>
                                <a href="{{ route('mobile.booking') }}"
                                   class="text-[10px] font-black text-clinic-primary bg-clinic-primary-soft hover:bg-clinic-primary hover:text-white px-3 py-1.5 rounded-xl border border-clinic-primary/20 transition-all cursor-pointer">
                                    حجز كشف جديد
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <!-- 🔹 كارت Empty State أنيق للمواعيد الملغاة -->
                    <div class="bg-clinic-card rounded-3xl border border-clinic-border p-8 text-center space-y-3 shadow-xs my-4">
                        <div
                            class="w-16 h-16 rounded-3xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mx-auto border border-emerald-500/20 shadow-2xs">
                            <span class="material-symbols-outlined text-[32px]">check_circle</span>
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-sm font-black text-clinic-text">سجل نظيف</h4>
                            <p class="text-xs text-clinic-muted leading-relaxed">لا توجد أي مواعيد ملغاة أو معتذر عنها في سجلك الطبي.</p>
                        </div>
                    </div>
                @endforelse
            </div>

        </div>
    </div>

    <!-- 🔹 Vanilla JS Tab Switcher -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const buttons = document.querySelectorAll('.tab-btn');
            const panes = document.querySelectorAll('.tab-pane');

            buttons.forEach(btn => {
                btn.addEventListener('click', () => {
                    const target = btn.getAttribute('data-tab-target');

                    // Hide all panes
                    panes.forEach(pane => pane.classList.add('hidden'));

                    // Show selected pane
                    const activePane = document.getElementById('tab-' + target);
                    if (activePane) {
                        activePane.classList.remove('hidden');
                    }

                    // Reset all button styles
                    buttons.forEach(b => {
                        b.className = 'tab-btn flex-1 py-2 rounded-xl transition-all duration-200 text-center cursor-pointer text-clinic-muted hover:text-clinic-text font-bold';
                    });

                    // Set active button style
                    btn.className = 'tab-btn flex-1 py-2 rounded-xl transition-all duration-200 text-center cursor-pointer bg-clinic-primary text-white shadow-xs font-black';
                });
            });
        });
    </script>
</x-mobile.layout>
