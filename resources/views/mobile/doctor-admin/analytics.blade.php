<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>{{ __('لوحة التقارير والذكاء الإداري | إدارة العيادة') }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-start select-none relative bg-clinic-bg" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
        <x-mobile.header :showBack="true" backUrl="/mobile/doctor-admin/dashboard" :title="__('لوحة التقارير والذكاء الإداري')" :subtitle="$data['period']" :showMenu="true" :showThemeToggle="false" />

        <div class="p-4 space-y-4 pb-28 text-start">

            {{-- 1. فلاتر التقرير: الفترة الزمنية والفرع --}}
            <div class="bg-clinic-card rounded-3xl p-3.5 border border-clinic-border shadow-2xs space-y-2.5">
                <form method="GET" action="{{ route('mobile.doctor-admin.analytics') }}" id="analyticsFilterForm" class="space-y-2.5">
                    <div class="grid grid-cols-2 gap-2">
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-clinic-muted block">{{ __('الفترة الزمنية') }}</label>
                            <select name="period" onchange="document.getElementById('analyticsFilterForm').submit()"
                                    class="w-full text-xs font-bold bg-clinic-bg-subtle text-clinic-text border border-clinic-border rounded-xl px-2.5 py-2 focus:outline-none focus:border-clinic-primary">
                                <option value="this_month" {{ ($data['selected_period'] ?? '') === 'this_month' ? 'selected' : '' }}>{{ __('الشهر الحالي') }}</option>
                                <option value="last_month" {{ ($data['selected_period'] ?? '') === 'last_month' ? 'selected' : '' }}>{{ __('الشهر السابق') }}</option>
                                <option value="today" {{ ($data['selected_period'] ?? '') === 'today' ? 'selected' : '' }}>{{ __('اليوم') }}</option>
                                <option value="this_week" {{ ($data['selected_period'] ?? '') === 'this_week' ? 'selected' : '' }}>{{ __('الأسبوع الحالي') }}</option>
                                <option value="this_year" {{ ($data['selected_period'] ?? '') === 'this_year' ? 'selected' : '' }}>{{ __('العام الحالي') }}</option>
                                <option value="all" {{ ($data['selected_period'] ?? '') === 'all' ? 'selected' : '' }}>{{ __('كافة الفترات') }}</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-bold text-clinic-muted block">{{ __('الفرع') }}</label>
                            <select name="branch_id" onchange="document.getElementById('analyticsFilterForm').submit()"
                                    class="w-full text-xs font-bold bg-clinic-bg-subtle text-clinic-text border border-clinic-border rounded-xl px-2.5 py-2 focus:outline-none focus:border-clinic-primary">
                                <option value="">{{ __('جميع الفروع') }}</option>
                                @if(!empty($data['branches_list']))
                                    @foreach($data['branches_list'] as $br)
                                        <option value="{{ $br['id'] }}" {{ (string)($data['selected_branch_id'] ?? '') === (string)$br['id'] ? 'selected' : '' }}>
                                            {{ $br['name'] }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>
                </form>
            </div>

            {{-- 2. كارت الملخص التنفيذي الرئيسي (Mesh Gradient) --}}
            <div class="mesh-gradient text-white rounded-3xl p-5 shadow-lg border border-white/15 space-y-3 relative overflow-hidden">
                <div class="absolute inset-0 opacity-10 bg-[url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MCIgaGVpZ2h0PSI0MCIgdmlld0JveD0iMCAwIDgwIDQwIj48cGF0aCBkPSJNMCAyMEgxNUwyMCA1TDI1IDM1TDMwIDE1TDM1IDI1TDQwIDIwSDgwIiBmaWxsPSJub25lIiBzdHJva2U9IiNmZmZmZmYiIHN0cm9rZS13aWR0aD0iMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIi8+PC9zdmc+')] bg-[length:80px_40px] pointer-events-none"></div>
                <div class="relative z-10 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-bold text-white/95 border border-white/20 shadow-2xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span>{{ __('الملخص التشغيلي —') }} {{ $data['period'] }}</span>
                        </div>
                        <span class="material-symbols-outlined text-[20px] text-white/70">insights</span>
                    </div>

                    <div class="flex items-baseline justify-between">
                        <div>
                            <span class="text-3xl font-black font-mono block tracking-tight">{{ $data['kpis']['total_appointments'] }}</span>
                            <span class="text-[11px] text-white/80 font-medium">{{ __('إجمالي المواعيد المحجوزة') }}</span>
                        </div>
                        <div class="text-left">
                            <span class="text-2xl font-black font-mono text-emerald-300 block tracking-tight">{{ $data['revenue']['gross_total_fmt'] }}</span>
                            <span class="text-[11px] text-white/80 font-medium">{{ __('إجمالي الإيرادات المجمعة') }}</span>
                        </div>
                    </div>

                    {{-- شريط نسب الإنجاز السريع --}}
                    <div class="space-y-1 pt-2 border-t border-white/20">
                        <div class="flex items-center justify-between text-[10.5px]">
                            <span class="text-white/90">{{ __('معدل الإنجاز السريري') }}</span>
                            <span class="font-mono font-black text-emerald-300">{{ $data['kpis']['completion_rate'] }}%</span>
                        </div>
                        <div class="w-full bg-white/20 rounded-full h-2 overflow-hidden flex">
                            <div class="bg-emerald-400 h-2 transition-all duration-500" style="width: {{ min(100, $data['kpis']['completion_rate']) }}%"></div>
                            <div class="bg-amber-400 h-2 transition-all duration-500" style="width: {{ min(100 - $data['kpis']['completion_rate'], $data['kpis']['no_show_rate']) }}%"></div>
                            <div class="bg-rose-400 h-2 transition-all duration-500" style="width: {{ min(100 - $data['kpis']['completion_rate'] - $data['kpis']['no_show_rate'], $data['kpis']['cancellation_rate']) }}%"></div>
                        </div>
                        <div class="flex items-center justify-between text-[9px] text-white/75 pt-0.5">
                            <span class="flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> {{ __('مكتمل (') }}{{ $data['kpis']['completed_count'] }})</span>
                            <span class="flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span> {{ __('عدم حضور (') }}{{ $data['kpis']['no_show_count'] }})</span>
                            <span class="flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span> {{ __('ملغي (') }}{{ $data['kpis']['cancelled_count'] }})</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3. شبكة مؤشرات الأداء السريرية والتشغيلية (4 KPIs) --}}
            <div class="grid grid-cols-2 gap-2.5">
                {{-- 1. معدل الحضور والإنجاز --}}
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-clinic-muted">{{ __('نسبة الحضور والإنجاز') }}</span>
                        <div class="w-6 h-6 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[15px]">check_circle</span>
                        </div>
                    </div>
                    <span class="text-xl font-black font-mono text-emerald-600 dark:text-emerald-400 block">{{ $data['kpis']['completion_rate'] }}%</span>
                    <span class="text-[9.5px] text-clinic-muted block">{{ $data['kpis']['completed_count'] }} {{ __('حالة تم كشفها') }}</span>
                </div>

                {{-- 2. معدل عدم الحضور No-Show --}}
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-clinic-muted">{{ __('معدل عدم الحضور') }}</span>
                        <div class="w-6 h-6 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[15px]">person_off</span>
                        </div>
                    </div>
                    <span class="text-xl font-black font-mono text-amber-600 dark:text-amber-400 block">{{ $data['kpis']['no_show_rate'] }}%</span>
                    <span class="text-[9.5px] text-clinic-muted block">{{ $data['kpis']['no_show_count'] }} {{ __('مريض تغيبوا عن الموعد') }}</span>
                </div>

                {{-- 3. معدل الإلغاء Cancellation --}}
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-clinic-muted">{{ __('معدل الإلغاء والرفض') }}</span>
                        <div class="w-6 h-6 rounded-lg bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[15px]">cancel</span>
                        </div>
                    </div>
                    <span class="text-xl font-black font-mono text-rose-600 dark:text-rose-400 block">{{ $data['kpis']['cancellation_rate'] }}%</span>
                    <span class="text-[9.5px] text-clinic-muted block">{{ $data['kpis']['cancelled_count'] }} {{ __('موعد تم إلغاؤه') }}</span>
                </div>

                {{-- 4. الاستشارات الأونلاين والفيديو --}}
                <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-clinic-muted">{{ __('استشارات الفيديو') }}</span>
                        <div class="w-6 h-6 rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[15px]">videocam</span>
                        </div>
                    </div>
                    <span class="text-xl font-black font-mono text-indigo-600 dark:text-indigo-400 block">{{ $data['kpis']['telehealth_count'] }}</span>
                    <span class="text-[9.5px] text-clinic-muted block">{{ __('من أصل') }} {{ $data['kpis']['total_appointments'] }} {{ __('موعد كشف') }}</span>
                </div>
            </div>

            {{-- 4. توزيع الإيرادات متعددة القنوات (Multi-Channel Revenue) --}}
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <h5 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-emerald-500">payments</span>
                        <span>{{ __('توزيع الإيرادات متعددة القنوات') }}</span>
                    </h5>
                    <span class="text-[10.5px] font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ $data['revenue']['gross_total_fmt'] }}</span>
                </div>

                <div class="space-y-2.5 pt-1">
                    {{-- كشوفات العيادة الميدانية --}}
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-bold text-clinic-text flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-clinic-primary"></span>
                                <span>{{ __('كشوفات وزيارات العيادة') }}</span>
                            </span>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-clinic-muted text-[10px]">({{ $data['revenue']['in_clinic_percent'] }}%)</span>
                                <span class="font-mono font-bold text-clinic-text">{{ $data['revenue']['in_clinic_fmt'] }}</span>
                            </div>
                        </div>
                        <div class="w-full bg-clinic-bg-subtle rounded-full h-1.5 overflow-hidden">
                            <div class="bg-clinic-primary h-1.5 rounded-full transition-all" style="width: {{ $data['revenue']['in_clinic_percent'] }}%"></div>
                        </div>
                    </div>

                    {{-- استشارات الفيديو أونلاين --}}
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-bold text-clinic-text flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                                <span>{{ __('استشارات الفيديو والطب الاتصالي') }}</span>
                            </span>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-clinic-muted text-[10px]">({{ $data['revenue']['telehealth_percent'] }}%)</span>
                                <span class="font-mono font-bold text-clinic-text">{{ $data['revenue']['telehealth_fmt'] }}</span>
                            </div>
                        </div>
                        <div class="w-full bg-clinic-bg-subtle rounded-full h-1.5 overflow-hidden">
                            <div class="bg-indigo-500 h-1.5 rounded-full transition-all" style="width: {{ $data['revenue']['telehealth_percent'] }}%"></div>
                        </div>
                    </div>

                    {{-- مبيعات متجر العيادة والمنتجات الطبية --}}
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-bold text-clinic-text flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span>{{ __('متجر العيادة والمستلزمات (') }}{{ $data['revenue']['store_orders_count'] }} {{ __('طلب)') }}</span>
                            </span>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-clinic-muted text-[10px]">({{ $data['revenue']['store_percent'] }}%)</span>
                                <span class="font-mono font-bold text-clinic-text">{{ $data['revenue']['store_fmt'] }}</span>
                            </div>
                        </div>
                        <div class="w-full bg-clinic-bg-subtle rounded-full h-1.5 overflow-hidden">
                            <div class="bg-emerald-500 h-1.5 rounded-full transition-all" style="width: {{ $data['revenue']['store_percent'] }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 5. نمو واكتساب المرضى (New vs Returning Patients) --}}
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <h5 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-sky-500">group_add</span>
                        <span>{{ __('اكتساب وولاء المرضى (Retention & Growth)') }}</span>
                    </h5>
                    <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded-full bg-clinic-bg-subtle text-clinic-text whitespace-nowrap">
                        {{ $data['patient_retention']['unique_patients'] }} {{ __('مريض فريد') }}
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    {{-- مرضى جدد --}}
                    <div class="bg-clinic-bg-subtle/80 rounded-2xl p-3 border border-clinic-border/60 space-y-1">
                        <div class="flex items-center justify-between text-[10px] font-bold text-clinic-muted">
                            <span>{{ __('مرضى جدد') }}</span>
                            <span class="text-emerald-500 font-mono">{{ $data['patient_retention']['new_patients_rate'] }}%</span>
                        </div>
                        <span class="text-lg font-black font-mono text-clinic-text block">{{ $data['patient_retention']['new_patients_count'] }}</span>
                        <span class="text-[9px] text-clinic-muted block">{{ __('أول كشف لهم بالعيادة') }}</span>
                    </div>

                    {{-- مرضى مراجعين --}}
                    <div class="bg-clinic-bg-subtle/80 rounded-2xl p-3 border border-clinic-border/60 space-y-1">
                        <div class="flex items-center justify-between text-[10px] font-bold text-clinic-muted">
                            <span>{{ __('مرضى مراجعين') }}</span>
                            <span class="text-indigo-500 font-mono">{{ $data['patient_retention']['returning_patients_rate'] }}%</span>
                        </div>
                        <span class="text-lg font-black font-mono text-clinic-text block">{{ $data['patient_retention']['returning_patients_count'] }}</span>
                        <span class="text-[9px] text-clinic-muted block">{{ __('زيارات ومتابعات سابقة') }}</span>
                    </div>
                </div>
            </div>

            {{-- 6. تحليل أوقات الذروة اليومية (Peak Hours) --}}
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <h5 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-amber-500">schedule</span>
                        <span>{{ __('توزيع أوقات الذروة خلال اليوم') }}</span>
                    </h5>
                    <span class="text-[9.5px] font-bold px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20">
                        {{ __('الذروة:') }} {{ $data['peak_hours']['busiest_slot_label'] }}
                    </span>
                </div>

                <div class="space-y-2 pt-1">
                    @foreach($data['peak_hours']['slots'] as $slotKey => $slot)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-bold text-clinic-text flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[15px] text-{{ $slot['color'] }}-500">{{ $slot['icon'] }}</span>
                                    <span>{{ $slot['label'] }}</span>
                                </span>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-[10px] text-clinic-muted">{{ $slot['count'] }} {{ __('كشف') }}</span>
                                    <span class="font-mono font-bold text-clinic-text">{{ $slot['percentage'] }}%</span>
                                </div>
                            </div>
                            <div class="w-full bg-clinic-bg-subtle rounded-full h-1.5 overflow-hidden">
                                <div class="bg-{{ $slot['color'] }}-500 h-1.5 rounded-full transition-all" style="width: {{ $slot['percentage'] }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- 7. توزيع أيام الأسبوع الأكثر إقبالاً (Peak Days) --}}
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <h5 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-indigo-500">calendar_month</span>
                        <span>{{ __('توزيع الحجوزات على أيام الأسبوع') }}</span>
                    </h5>
                    <span class="text-[9.5px] font-bold px-2 py-0.5 rounded-full bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20">
                        {{ __('الأعلى: يوم') }} {{ $data['peak_days']['busiest_day_label'] }}
                    </span>
                </div>

                <div class="grid grid-cols-7 gap-1 pt-1 text-center">
                    @foreach($data['peak_days']['days'] as $dayKey => $day)
                        <div class="bg-clinic-bg-subtle/80 rounded-xl p-1.5 border border-clinic-border/50 flex flex-col items-center justify-between gap-1">
                            <span class="text-[9px] font-bold text-clinic-muted">{{ $day['label'] }}</span>
                            <span class="text-xs font-black font-mono text-clinic-text">{{ $day['count'] }}</span>
                            <div class="w-full bg-clinic-border/50 rounded-full h-1 overflow-hidden">
                                <div class="bg-indigo-500 h-1 rounded-full" style="width: {{ $day['percentage'] }}%"></div>
                            </div>
                            <span class="text-[8px] font-mono text-clinic-muted">{{ $day['percentage'] }}%</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- 8. أكثر الخدمات طلباً وإيراداً (Top Services) --}}
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                <h5 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[17px] text-purple-500">medical_services</span>
                    <span>{{ __('الخدمات الطبية الأكثر طلباً وإيراداً') }}</span>
                </h5>
                <div class="space-y-2">
                    @forelse ($data['top_services'] as $svc)
                        <div class="flex items-center justify-between text-[11px] py-1.5 border-b border-clinic-border/40 last:border-0">
                            <div class="space-y-0.5">
                                <span class="font-bold text-clinic-text block">{{ $svc['name'] }}</span>
                                <span class="text-[9px] text-clinic-muted">{{ $svc['count'] }} {{ __('حجز كشف') }}</span>
                            </div>
                            <span class="font-mono font-black text-clinic-text">{{ $svc['revenue_fmt'] }}</span>
                        </div>
                    @empty
                        <div class="p-3 text-center text-clinic-muted text-xs">
                            {{ __('لا توجد بيانات خدمات مسجلة في هذه الفترة.') }}
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- 9. أداء الفروع مقارنة (Branch Performance) --}}
            @if(!empty($data['branch_performance']) && count($data['branch_performance']) > 0)
                <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
                    <h5 class="text-xs font-black text-clinic-text flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-blue-500">apartment</span>
                        <span>{{ __('مقارنة أداء فروع العيادة') }}</span>
                    </h5>
                    <div class="space-y-2">
                        @foreach ($data['branch_performance'] as $branch)
                            <div class="bg-clinic-bg-subtle/80 rounded-2xl p-3 border border-clinic-border/60 space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-clinic-text">{{ $branch['name'] }}</span>
                                    <span class="text-xs font-mono font-black text-emerald-600 dark:text-emerald-400">{{ $branch['revenue_fmt'] }}</span>
                                </div>
                                <div class="flex items-center justify-between text-[10px] text-clinic-muted">
                                    <span>{{ $branch['total_count'] }} {{ __('حجز •') }} {{ $branch['completed_count'] }} {{ __('مكتمل') }}</span>
                                    <span class="font-mono text-emerald-500 font-bold">{{ $branch['completion_rate'] }}{{ __('% إنجاز') }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-mobile.layout>
