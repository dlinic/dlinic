@props([
    'member' => []
])

@php
    $relationshipColors = [
        'الزوجة' => 'bg-pink-500/10 text-pink-600 dark:text-pink-400 border-pink-500/20',
        'الزوج'  => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
        'الابن'  => 'bg-sky-500/10 text-sky-600 dark:text-sky-400 border-sky-500/20',
        'الابنة' => 'bg-purple-500/10 text-purple-600 dark:text-purple-400 border-purple-500/20',
        'الوالد' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
        'الوالدة'=> 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20',
    ];
    $relStyle = $relationshipColors[$member['relationship'] ?? ''] ?? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20';
@endphp

<div
    class="family-member-card bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5 relative overflow-hidden transition-all hover:border-clinic-primary/40"
    data-category="{{ $member['category'] ?? 'adult' }}"
    data-member-name="{{ $member['name'] }}">
    <!-- الرأس: الصورة والبيانات الأساسية -->
    <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <!-- الصورة الرمزية مع فصيلة الدم -->
            <div class="relative shrink-0">
                <div class="w-14 h-14 rounded-2xl overflow-hidden border border-clinic-border bg-clinic-bg shadow-2xs">
                    <img src="{{ $member['avatar'] }}" alt="{{ $member['name'] }}" class="w-full h-full object-cover"/>
                </div>
                <span
                    class="absolute -bottom-1 -right-1 px-1.5 py-0.5 rounded-md bg-rose-500 text-white font-mono text-[9px] font-black shadow-xs leading-none">
                    {{ $member['blood_type'] }}
                </span>
            </div>

            <!-- الاسم والمعلومات -->
            <div class="space-y-1 min-w-0">
                <div class="flex items-center gap-1.5 flex-wrap">
                    <h4 class="text-xs font-black text-clinic-text truncate">{{ $member['name'] }}</h4>
                    <span class="text-[9px] font-black px-2 py-0.5 rounded-full border {{ $relStyle }} shrink-0">
                        {{ $member['relationship'] }}
                    </span>
                </div>

                <p class="text-[10px] text-clinic-muted font-mono font-medium">
                    ملف طبي: <span class="text-clinic-primary font-black">{{ $member['file_number'] }}</span> • <span
                        class="font-sans">{{ $member['age'] }}</span>
                </p>

                @if(!empty($member['insurance_provider']))
                    <p class="text-[9px] text-clinic-muted font-medium flex items-center gap-1">
                        <span class="material-symbols-outlined text-[13px] text-emerald-500">health_and_safety</span>
                        <span>مشمول بالتأمين: {{ $member['insurance_provider'] }}</span>
                    </p>
                @endif
            </div>
        </div>

        <!-- زر خيارات إضافية (3 نقط) -->
        <button type="button"
                onclick='window.openMemberActionsModal && window.openMemberActionsModal(@json($member))'
                class="w-7 h-7 rounded-xl bg-clinic-bg-subtle text-clinic-muted hover:text-clinic-text flex items-center justify-center border border-clinic-border transition-colors cursor-pointer shrink-0 active:scale-95"
                title="خيارات وإدارة التابع">
            <span class="material-symbols-outlined text-[16px]">more_vert</span>
        </button>
    </div>

    <!-- تنبيه المواعيد والوصفات الطبية -->
    @if(!empty($member['upcoming_appointments']) && $member['upcoming_appointments'] > 0)
        <div class="bg-emerald-500/10 border border-emerald-500/25 rounded-2xl p-2.5 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <span class="material-symbols-outlined text-[17px] text-emerald-600 dark:text-emerald-400 shrink-0">event_available</span>
                <span class="text-[10px] font-bold text-emerald-700 dark:text-emerald-300 truncate">
                    {{ $member['upcoming_appointment_details'] ?? 'موعد كشف قادم مؤكد' }}
                </span>
            </div>
            <button type="button"
                    onclick='window.openFamilyAppointmentModal && window.openFamilyAppointmentModal(@json($member))'
                    class="text-[9px] font-black text-emerald-600 dark:text-emerald-400 underline shrink-0 hover:opacity-80 cursor-pointer">
                تفاصيل
            </button>
        </div>
    @endif

    @if(!empty($member['active_prescriptions']) && $member['active_prescriptions'] > 0)
        <div class="bg-blue-500/10 border border-blue-500/25 rounded-2xl p-2.5 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <span class="material-symbols-outlined text-[17px] text-blue-600 dark:text-blue-400 shrink-0">prescriptions</span>
                <span class="text-[10px] font-bold text-blue-700 dark:text-blue-300 truncate">
                    {{ $member['active_prescription_label'] ?? 'وصفة علاجية سارية' }}
                </span>
            </div>
            <button type="button"
                    onclick='window.openPrescriptionPreviewModal && window.openPrescriptionPreviewModal(@json($member))'
                    class="text-[9px] font-black text-clinic-primary underline shrink-0 hover:opacity-80 cursor-pointer">
                عرض الروشتة
            </button>
        </div>
    @endif

    <!-- بطاقات صحية موجزة (الحساسية / التطعيمات) -->
    <div class="flex items-center gap-1.5 flex-wrap pt-0.5">
        @if(!empty($member['allergies']) && str_contains($member['allergies'], 'حرج'))
            <span
                class="inline-flex items-center gap-1 text-[9px] font-black px-2 py-1 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20">
                <span class="material-symbols-outlined text-[13px]">warning</span>
                <span>{{ $member['allergies'] }}</span>
            </span>
        @else
            <span
                class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-1 rounded-xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border">
                <span class="material-symbols-outlined text-[13px] text-emerald-500">check_circle</span>
                <span>{{ $member['allergies'] ?? 'خالي من الحساسية' }}</span>
            </span>
        @endif

        @if(!empty($member['vaccinations_status']))
            <span
                class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-1 rounded-xl bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20">
                <span class="material-symbols-outlined text-[13px]">vaccines</span>
                <span>{{ $member['vaccinations_status'] }}</span>
            </span>
        @endif

        @if(!empty($member['chronic_condition']))
            <span
                class="inline-flex items-center gap-1 text-[9px] font-bold px-2 py-1 rounded-xl bg-clinic-bg-subtle text-clinic-muted border border-clinic-border">
                <span class="material-symbols-outlined text-[13px] text-clinic-primary">monitor_heart</span>
                <span>{{ $member['chronic_condition'] }}</span>
            </span>
        @endif
    </div>

    <!-- أزرار الإجراءات السريعة للفرد -->
    <div class="pt-2 border-t border-clinic-border/60 grid grid-cols-2 gap-2">
        <a href="{{ route('mobile.booking') }}"
           class="bg-clinic-primary-soft hover:bg-clinic-primary/20 text-clinic-primary border border-clinic-primary/30 text-xs font-black py-2.5 rounded-2xl transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer shadow-2xs">
            <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
            <span>حجز كشف للفرد</span>
        </a>

        <a href="{{ route('mobile.profile.medical-history') }}"
           class="bg-clinic-bg-subtle hover:bg-clinic-border/50 text-clinic-text border border-clinic-border text-xs font-bold py-2.5 rounded-2xl transition-colors flex items-center justify-center gap-1.5 cursor-pointer shadow-2xs">
            <span class="material-symbols-outlined text-[16px]">clinical_notes</span>
            <span>السجل الطبي</span>
        </a>
    </div>
</div>
