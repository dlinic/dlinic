<x-mobile.layout :activeTab="'dashboard'">
    <x-slot:title>الملف السريري للمريض (EMR) | {{ $data['patient']['name'] }}</x-slot:title>

    <div class="min-h-full flex flex-col justify-between select-none relative bg-clinic-bg" dir="rtl"
         x-data="{ activeTab: 'visits' }">
        <x-mobile.header 
            :showBack="true" 
            :backUrl="route('mobile.doctor-admin.patients')" 
            title="الملف السريري (EMR)" 
            subtitle="السجل الطبي الموحد للمريض والتاريخ السريري" 
            :showMenu="true" 
            :showThemeToggle="false" 
        />

        <div class="p-4 space-y-4 pb-28 text-right flex-1 overflow-y-auto hide-scrollbar">

            {{-- 1. بطاقة المريض الأساسية مع العلامات الحيوية وتنبيه الحساسية --}}
            <div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5 relative overflow-hidden">
                <div class="flex items-start justify-between border-b border-clinic-border/60 pb-3">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-clinic-primary/10 text-clinic-primary border border-clinic-primary/20 flex items-center justify-center font-black text-lg">
                            {{ mb_substr($data['patient']['name'], 0, 1, 'UTF-8') }}
                        </div>
                        <div class="space-y-0.5">
                            <h3 class="text-sm font-black text-clinic-text">{{ $data['patient']['name'] }}</h3>
                            <div class="flex items-center gap-2 text-[11px] text-clinic-muted font-mono font-medium">
                                <span>{{ $data['patient']['phone'] }}</span>
                                <span>•</span>
                                <span>{{ $data['patient']['age'] }}</span>
                                <span>•</span>
                                <span>{{ $data['patient']['gender_label'] }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="text-left shrink-0">
                        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-clinic-bg-subtle text-clinic-muted border border-clinic-border block">
                            فصيلة: <strong class="font-mono text-clinic-text font-black">{{ $data['patient']['blood_type'] }}</strong>
                        </span>
                    </div>
                </div>

                {{-- 🚨 تنبيه الحساسية السريرية الفوري (Allergies Banner) --}}
                @if ($data['patient']['has_allergies'])
                    <div class="bg-rose-500/10 border border-rose-500/30 rounded-2xl p-3 flex items-start gap-2.5 text-rose-700 dark:text-rose-400">
                        <span class="material-symbols-outlined text-[20px] shrink-0 text-rose-600 animate-pulse mt-0.5">warning</span>
                        <div class="space-y-0.5 text-xs">
                            <strong class="font-black block">تحذير سريري حرج - الحساسية الدوائية والغذائية:</strong>
                            <p class="text-[11px] font-bold leading-relaxed">{{ $data['patient']['allergies'] }}</p>
                        </div>
                    </div>
                @else
                    <div class="bg-emerald-500/10 border border-emerald-500/20 rounded-2xl p-2.5 flex items-center gap-2 text-emerald-700 dark:text-emerald-400 text-xs font-bold">
                        <span class="material-symbols-outlined text-[16px] text-emerald-600">verified</span>
                        <span>لا توجد حساسية مسجلة في ملف المريض حتى الآن.</span>
                    </div>
                @endif

                {{-- الأمراض المزمنة (Chronic Conditions) --}}
                @if ($data['patient']['has_chronic_conditions'])
                    <div class="space-y-1.5 pt-1">
                        <span class="text-[10px] font-black text-clinic-muted block">الأمراض والحالات المزمنة:</span>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($data['patient']['chronic_conditions'] as $condition)
                                <span class="px-2.5 py-1 rounded-xl bg-amber-500/10 text-amber-700 dark:text-amber-400 border border-amber-500/25 text-[10px] font-black">
                                    {{ $condition }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- رقم الطوارئ وجهة الاتصال --}}
                @if (!empty($data['patient']['emergency_contact']['phone']) && $data['patient']['emergency_contact']['phone'] !== 'غير مسجل')
                    <div class="bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border/50 flex items-center justify-between text-[11px]">
                        <span class="text-clinic-muted font-bold">جهة الاتصال في الطوارئ:</span>
                        <span class="font-mono font-bold text-clinic-text">{{ $data['patient']['emergency_contact']['relation'] ?? '' }} ({{ $data['patient']['emergency_contact']['phone'] }})</span>
                    </div>
                @endif

                {{-- أزرار الإجراء المباشر: كتابة روشتة جديدة أو تعليمات غذائية وطبية --}}
                <div class="pt-2 border-t border-clinic-border/40 grid grid-cols-2 gap-2">
                    <a href="{{ route('mobile.doctor-admin.prescriptions.create', ['patient_id' => $data['patient']['id']]) }}" 
                       class="bg-clinic-primary hover:bg-clinic-primary-hover text-white text-[11px] font-black py-2.5 px-3 rounded-xl shadow-xs transition-all flex items-center justify-center gap-1.5 active:scale-98">
                        <span class="material-symbols-outlined text-[15px]">prescriptions</span>
                        <span>إصدار روشتة</span>
                    </a>

                    <a href="{{ route('mobile.doctor-admin.patients.diet-instructions', $data['patient']['id']) }}" 
                       class="bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-black py-2.5 px-3 rounded-xl shadow-xs transition-all flex items-center justify-center gap-1.5 active:scale-98">
                        <span class="material-symbols-outlined text-[15px]">restaurant</span>
                        <span>تعليمات غذائية</span>
                    </a>
                </div>
            </div>

            {{-- 2. إحصائيات سريعة للزيارات والروشتات --}}
            <div class="grid grid-cols-5 gap-1.5 text-center">
                <div class="bg-clinic-card rounded-2xl p-2 border border-clinic-border shadow-2xs space-y-0.5">
                    <span class="text-[8px] font-bold text-clinic-muted block">الزيارات</span>
                    <span class="text-xs font-black font-mono text-clinic-text">{{ $data['stats']['total_visits'] }}</span>
                </div>
                <div class="bg-clinic-card rounded-2xl p-2 border border-clinic-border shadow-2xs space-y-0.5">
                    <span class="text-[8px] font-bold text-clinic-muted block">المكتملة</span>
                    <span class="text-xs font-black font-mono text-emerald-600">{{ $data['stats']['completed_visits'] }}</span>
                </div>
                <div class="bg-clinic-card rounded-2xl p-2 border border-clinic-border shadow-2xs space-y-0.5">
                    <span class="text-[8px] font-bold text-clinic-muted block">الروشتات</span>
                    <span class="text-xs font-black font-mono text-clinic-primary">{{ $data['stats']['prescriptions_count'] }}</span>
                </div>
                <div class="bg-clinic-card rounded-2xl p-2 border border-clinic-border shadow-2xs space-y-0.5">
                    <span class="text-[8px] font-bold text-clinic-muted block">التحاليل</span>
                    <span class="text-xs font-black font-mono text-indigo-600">{{ $data['stats']['lab_reports_count'] }}</span>
                </div>
                <div class="bg-clinic-card rounded-2xl p-2 border border-clinic-border shadow-2xs space-y-0.5">
                    <span class="text-[8px] font-bold text-clinic-muted block">الإرشادات</span>
                    <span class="text-xs font-black font-mono text-emerald-600">{{ count($data['care_instructions'] ?? []) }}</span>
                </div>
                <div class="bg-clinic-card rounded-2xl p-2 border border-clinic-border shadow-2xs space-y-0.5">
                    <span class="text-[8px] font-bold text-clinic-muted block">العائلة</span>
                    <span class="text-xs font-black font-mono text-indigo-600">{{ count($data['family_members'] ?? []) }}</span>
                </div>
            </div>

            {{-- 3. تبويبات السجل السريري (Tabs) --}}
            <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1 text-[11px] font-bold border-b border-clinic-border/60">
                <button type="button" 
                        @click="activeTab = 'visits'"
                        :class="activeTab === 'visits' ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:bg-clinic-bg-subtle'"
                        class="px-3.5 py-1.5 rounded-xl border transition-all whitespace-nowrap cursor-pointer">
                    الزيارات السابقة ({{ $data['stats']['total_visits'] }})
                </button>
                <button type="button" 
                        @click="activeTab = 'prescriptions'"
                        :class="activeTab === 'prescriptions' ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:bg-clinic-bg-subtle'"
                        class="px-3.5 py-1.5 rounded-xl border transition-all whitespace-nowrap cursor-pointer">
                    الروشتات ({{ $data['stats']['prescriptions_count'] }})
                </button>
                <button type="button" 
                        @click="activeTab = 'care'"
                        :class="activeTab === 'care' ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:bg-clinic-bg-subtle'"
                        class="px-3.5 py-1.5 rounded-xl border transition-all whitespace-nowrap cursor-pointer">
                    التعليمات الغذائية ({{ count($data['care_instructions'] ?? []) }})
                </button>
                <button type="button" 
                        @click="activeTab = 'labs'"
                        :class="activeTab === 'labs' ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:bg-clinic-bg-subtle'"
                        class="px-3.5 py-1.5 rounded-xl border transition-all whitespace-nowrap cursor-pointer">
                    التحاليل ({{ $data['stats']['lab_reports_count'] }})
                </button>
                <button type="button" 
                        @click="activeTab = 'vitals'"
                        :class="activeTab === 'vitals' ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:bg-clinic-bg-subtle'"
                        class="px-3.5 py-1.5 rounded-xl border transition-all whitespace-nowrap cursor-pointer">
                    العلامات الحيوية
                </button>
                <button type="button" 
                        @click="activeTab = 'family'"
                        :class="activeTab === 'family' ? 'bg-clinic-primary text-white border-clinic-primary shadow-xs' : 'bg-clinic-card text-clinic-muted border-clinic-border hover:bg-clinic-bg-subtle'"
                        class="px-3.5 py-1.5 rounded-xl border transition-all whitespace-nowrap cursor-pointer">
                    ملف العائلة ({{ count($data['family_members'] ?? []) }})
                </button>
            </div>

            {{-- تبويب الزيارات --}}
            <div x-show="activeTab === 'visits'" x-transition class="space-y-2.5">
                @forelse ($data['appointments'] as $appt)
                    <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2 text-right">
                        <div class="flex items-center justify-between border-b border-clinic-border/50 pb-2">
                            <span class="text-[10px] font-mono font-bold text-clinic-primary">{{ $appt['code'] }}</span>
                            <span class="text-[9px] font-black px-2 py-0.5 rounded-full {{ $appt['status'] === 'completed' ? 'bg-emerald-500/10 text-emerald-600 border border-emerald-500/20' : 'bg-clinic-bg-subtle text-clinic-muted border border-clinic-border' }}">
                                {{ $appt['status_label'] }}
                            </span>
                        </div>
                        <div class="space-y-0.5">
                            <h5 class="text-xs font-black text-clinic-text">{{ $appt['date'] }} - {{ $appt['time'] }}</h5>
                            <p class="text-[10px] text-clinic-muted font-medium">{{ $appt['branch_name'] }} • د. {{ $appt['doctor_name'] }}</p>
                        </div>
                        @if (!empty($appt['notes']))
                            <div class="bg-clinic-bg-subtle p-2 rounded-xl border border-clinic-border/50 text-[11px] text-clinic-muted">
                                {{ $appt['notes'] }}
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="bg-clinic-card rounded-2xl p-6 border border-dashed border-clinic-border text-center text-xs text-clinic-muted">
                        لا توجد زيارات سابقة مسجلة لهذا المريض.
                    </div>
                @endforelse
            </div>

            {{-- تبويب الروشتات --}}
            <div x-show="activeTab === 'prescriptions'" x-transition class="space-y-2.5">
                @forelse ($data['prescriptions'] as $rx)
                    <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2 text-right">
                        <div class="flex items-center justify-between border-b border-clinic-border/50 pb-2">
                            <h5 class="text-xs font-black text-clinic-text">{{ $rx['title'] }}</h5>
                            <span class="text-[9px] font-mono text-clinic-muted">{{ $rx['date'] }}</span>
                        </div>
                        <div class="bg-clinic-bg-subtle p-2.5 rounded-xl border border-clinic-border/50 text-xs font-medium text-clinic-text leading-relaxed whitespace-pre-line">
                            {{ $rx['notes'] }}
                        </div>
                        <div class="flex items-center justify-between text-[10px] text-clinic-muted pt-1">
                            <span>الطبيب: {{ $rx['doctor_name'] }}</span>
                            @if ($rx['is_refillable'])
                                <span class="font-bold text-emerald-600">تكرار متاح (صرف {{ $rx['refills_used'] }} من {{ $rx['refills_allowed'] }})</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="bg-clinic-card rounded-2xl p-6 border border-dashed border-clinic-border text-center text-xs text-clinic-muted">
                        لا توجد روشتات سابقة صادرة لهذا المريض.
                    </div>
                @endforelse
            </div>

            {{-- تبويب التعليمات والإرشادات الغذائية --}}
            <div x-show="activeTab === 'care'" x-transition class="space-y-2.5">
                <div class="flex items-center justify-between pb-1">
                    <span class="text-[11px] font-black text-clinic-text">توجيهات الرعاية والتغذية</span>
                    <a href="{{ route('mobile.doctor-admin.patients.diet-instructions', $data['patient']['id']) }}" 
                       class="px-2.5 py-1 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-[10px] font-black flex items-center gap-1 border border-emerald-500/20 hover:bg-emerald-500/20 transition-colors">
                        <span class="material-symbols-outlined text-[14px]">add</span>
                        <span>إضافة أو تعديل التوجيهات</span>
                    </a>
                </div>

                @forelse ($data['care_instructions'] as $plan)
                    <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2 text-right">
                        <div class="flex items-center justify-between border-b border-clinic-border/50 pb-2">
                            <span class="text-[9px] font-black px-2 py-0.5 rounded-md bg-{{ $plan['color'] ?? 'emerald' }}-500/10 text-{{ $plan['color'] ?? 'emerald' }}-700 dark:text-{{ $plan['color'] ?? 'emerald' }}-400 border border-{{ $plan['color'] ?? 'emerald' }}-500/20">
                                {{ $plan['category'] ?? 'الحمية والتغذية' }}
                            </span>
                            <span class="text-[9px] font-mono text-clinic-muted">{{ $plan['created_date'] ?? '' }}</span>
                        </div>
                        <h5 class="text-xs font-black text-clinic-text">{{ $plan['title'] }}</h5>
                        @if (!empty($plan['summary']))
                            <p class="text-[11px] text-clinic-muted leading-relaxed">{{ $plan['summary'] }}</p>
                        @endif
                        @if (!empty($plan['tips']) && is_array($plan['tips']))
                            <div class="space-y-1 pt-1 border-t border-clinic-border/40">
                                @foreach ($plan['tips'] as $tip)
                                    <div class="flex items-center gap-1.5 text-[10px] font-bold text-clinic-text">
                                        <span class="material-symbols-outlined text-[13px] text-clinic-primary">check_circle</span>
                                        <span>{{ $tip }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="bg-clinic-card rounded-2xl p-6 border border-dashed border-clinic-border text-center text-xs text-clinic-muted space-y-2">
                        <span>لا توجد تعليمات غذائية أو نصائح دوائية مسجلة لهذا المريض.</span>
                        <div class="pt-1">
                            <a href="{{ route('mobile.doctor-admin.patients.diet-instructions', $data['patient']['id']) }}" 
                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-clinic-primary text-white text-[10px] font-black">
                                <span class="material-symbols-outlined text-[14px]">edit_note</span>
                                <span>كتابة أول توجيه غذائي للمريض</span>
                            </a>
                        </div>
                    </div>
                @endforelse
            </div>

            {{-- تبويب التحاليل والفحوصات --}}
            <div x-show="activeTab === 'labs'" x-transition class="space-y-2.5">
                @forelse ($data['lab_reports'] as $lab)
                    <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs flex items-center justify-between text-right">
                        <div class="space-y-0.5">
                            <h5 class="text-xs font-black text-clinic-text">{{ $lab['title'] }}</h5>
                            <span class="text-[10px] text-clinic-muted">{{ $lab['date'] }}</span>
                        </div>
                        @if (!empty($lab['file_url']))
                            <a href="{{ $lab['file_url'] }}" target="_blank" rel="noopener" class="text-xs font-black text-clinic-primary hover:underline flex items-center gap-1">
                                <span class="material-symbols-outlined text-[16px]">visibility</span>
                                <span>معاينة</span>
                            </a>
                        @endif
                    </div>
                @empty
                    <div class="bg-clinic-card rounded-2xl p-6 border border-dashed border-clinic-border text-center text-xs text-clinic-muted">
                        لا توجد تحاليل أو تقارير أشعة مرفقة بملف المريض.
                    </div>
                @endforelse
            </div>

            {{-- تبويب العلامات الحيوية وضغط الدم --}}
            <div x-show="activeTab === 'vitals'" x-transition class="space-y-2.5">
                @forelse ($data['blood_pressure_readings'] as $reading)
                    <div class="bg-clinic-card rounded-2xl p-3 border border-clinic-border shadow-2xs flex items-center justify-between text-right">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[18px] text-rose-500">favorite</span>
                            <div>
                                <span class="font-mono font-black text-xs text-clinic-text">{{ $reading['reading'] }} mmHg</span>
                                @if (!empty($reading['pulse']))
                                    <span class="text-[10px] text-clinic-muted font-mono block">نبض: {{ $reading['pulse'] }} bpm</span>
                                @endif
                            </div>
                        </div>
                        <span class="text-[10px] font-mono text-clinic-muted">{{ $reading['date'] }}</span>
                    </div>
                @empty
                    <div class="bg-clinic-card rounded-2xl p-6 border border-dashed border-clinic-border text-center text-xs text-clinic-muted">
                        لا توجد قراءات علامات حيوية مسجلة مؤخراً.
                    </div>
                @endforelse
            </div>

            {{-- تبويب ملف العائلة والتابعين --}}
            <div x-show="activeTab === 'family'" x-transition class="space-y-2.5">
                @forelse ($data['family_members'] ?? [] as $member)
                    <div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs space-y-2 text-right">
                        <div class="flex items-center justify-between border-b border-clinic-border/50 pb-2">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[18px] text-indigo-600">group</span>
                                <h4 class="text-xs font-black text-clinic-text">{{ $member['name'] }}</h4>
                            </div>
                            <span class="text-[9px] font-black px-2 py-0.5 rounded-md bg-indigo-500/10 text-indigo-700 dark:text-indigo-400 border border-indigo-500/20">
                                {{ $member['relationship'] }}
                            </span>
                        </div>
                        <div class="text-[10px] text-clinic-muted space-y-1">
                            <p>العمر: <strong class="text-clinic-text font-bold">{{ $member['age'] }}</strong> • فصيلة الدم: <strong class="text-clinic-text font-mono">{{ $member['blood_type'] ?: 'غير مسجلة' }}</strong></p>
                            @if(!empty($member['medical_notes']))
                                <p class="text-amber-600 dark:text-amber-400 font-bold">ملاحظات: {{ $member['medical_notes'] }}</p>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="bg-clinic-card rounded-3xl p-6 border border-dashed border-clinic-border text-center text-xs text-clinic-muted">
                        لا يوجد تابعون أو أفراد أسرة مسجلون تحت حساب هذا المريض.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-mobile.layout>
