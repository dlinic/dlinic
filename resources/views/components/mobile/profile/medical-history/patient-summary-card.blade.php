@props(['patient'])

<div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <!-- أيقونة فصيلة الدم البارزة -->
            <div class="w-12 h-12 rounded-2xl bg-rose-500/10 border border-rose-500/25 flex flex-col items-center justify-center shrink-0 shadow-2xs">
                <span class="text-[9px] font-black text-rose-500 tracking-wider">{{ __('mobile.profile.components.mh_blood_type_badge') }}</span>
                <span class="text-base font-black font-mono text-rose-600 dark:text-rose-400 leading-none">{{ $patient['blood_type'] ?? '—' }}</span>
            </div>

            <div class="space-y-0.5">
                <div class="flex items-center gap-1.5">
                    <h3 class="text-xs font-black text-clinic-text">{{ $patient['name'] }}</h3>
                    <span class="material-symbols-outlined text-[15px] text-clinic-muted" title="{{ __('mobile.profile.components.mh_file_info_title') }}">medical_information</span>
                </div>
                <p class="text-[10px] text-clinic-muted font-medium">
                    {!! __('mobile.profile.medical_file_prefix', ['file' => '<span class="font-mono text-clinic-primary font-black">' . e($patient['file_number']) . '</span>']) !!} • {{ $patient['age'] ?? __('mobile.profile.components.age_unrecorded') }}
                </p>
                <span class="inline-flex items-center gap-1 text-[9px] font-bold text-clinic-muted">
                    <span class="material-symbols-outlined text-[11px] text-clinic-primary">update</span>
                    {{ __('mobile.profile.components.mh_last_updated', ['date' => $patient['last_updated']]) }}
                </span>
            </div>
        </div>

        <!-- زر إضافة سجل جديد -->
        <button type="button"
                data-on-click="window.openAddMedicalRecordModal && window.openAddMedicalRecordModal()"
                class="px-3 py-2 rounded-2xl bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 text-white text-xs font-black transition-all flex items-center gap-1 active:scale-95 shadow-md shadow-clinic-primary/20 cursor-pointer">
            <span class="material-symbols-outlined text-[16px]">add</span>
            <span>{{ __('mobile.profile.components.mh_add_short') }}</span>
        </button>
    </div>

    <!-- شريط الإحصائيات السريعة -->
    <div class="grid grid-cols-3 gap-2 pt-1 border-t border-clinic-border/60 text-center">
        <div class="bg-rose-500/5 p-2 rounded-xl border border-rose-500/15">
            <span class="text-[9px] font-bold text-rose-600 dark:text-rose-400 block">{{ __('mobile.profile.components.mh_critical_allergies') }}</span>
            <span class="text-xs font-black font-mono text-rose-600 dark:text-rose-400">{{ $patient['counts']['allergies'] ?? 0 }}</span>
        </div>
        <div class="bg-blue-500/5 p-2 rounded-xl border border-blue-500/15">
            <span class="text-[9px] font-bold text-blue-600 dark:text-blue-400 block">{{ __('mobile.profile.components.mh_chronic_short') }}</span>
            <span class="text-xs font-black font-mono text-blue-600 dark:text-blue-400">{{ $patient['counts']['chronic_diseases'] ?? 0 }}</span>
        </div>
        <div class="bg-purple-500/5 p-2 rounded-xl border border-purple-500/15">
            <span class="text-[9px] font-bold text-purple-600 dark:text-purple-400 block">{{ __('mobile.profile.components.mh_surgeries_short') }}</span>
            <span class="text-xs font-black font-mono text-purple-600 dark:text-purple-400">{{ $patient['counts']['surgeries'] ?? 0 }}</span>
        </div>
    </div>
</div>
