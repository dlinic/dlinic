@props([
    'summary' => [],
    'membersCount' => 0,
])

<div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3.5">
    <!-- رأس القسم الإحصائي -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <div
                class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
                <span class="material-symbols-outlined text-[20px]">groups</span>
            </div>
            <div>
                <h3 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.family_summary_title') }}</h3>
                <p class="text-[10px] text-clinic-muted font-medium mt-0.5">{{ __('mobile.profile.components.family_summary_subtitle') }}</p>
            </div>
        </div>

        <button type="button"
                id="btn-add-family-member-top"
                onclick="window.openAddFamilyMemberModal && window.openAddFamilyMemberModal()"
                class="bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 text-white text-xs font-black px-3.5 py-2.5 rounded-2xl shadow-md shadow-clinic-primary/20 transition-all flex items-center gap-1.5 cursor-pointer active:scale-95 shrink-0">
            <span class="material-symbols-outlined text-[16px]">person_add</span>
            <span>{{ __('mobile.profile.components.family_add_short') }}</span>
        </button>
    </div>

    <!-- شريط الإحصائيات السريعة -->
    <div class="grid grid-cols-3 gap-2 pt-1 border-t border-clinic-border/60 text-center">
        <div class="bg-clinic-bg-subtle p-2.5 rounded-2xl border border-clinic-border">
            <span class="text-[9px] font-bold text-clinic-muted block">{{ __('mobile.profile.components.family_registered_count') }}</span>
            <span class="text-xs font-black font-mono text-clinic-primary mt-0.5 block">{{ $summary['total_members'] ?? $membersCount }}</span>
        </div>
        <div class="bg-emerald-500/5 p-2.5 rounded-2xl border border-emerald-500/20">
            <span class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 block">{{ __('mobile.profile.components.family_upcoming_count') }}</span>
            <span class="text-xs font-black font-mono text-emerald-600 dark:text-emerald-400 mt-0.5 block">{{ $summary['upcoming_appointments'] ?? 0 }}</span>
        </div>
        <div class="bg-blue-500/5 p-2.5 rounded-2xl border border-blue-500/20">
            <span class="text-[9px] font-bold text-blue-600 dark:text-blue-400 block">{{ __('mobile.profile.components.family_valid_rx_count') }}</span>
            <span class="text-xs font-black font-mono text-blue-600 dark:text-blue-400 mt-0.5 block">{{ $summary['active_prescriptions'] ?? 0 }}</span>
        </div>
    </div>
</div>
