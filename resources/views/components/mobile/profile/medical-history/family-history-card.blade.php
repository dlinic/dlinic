@props(['familyHistory'])

<div class="medical-history-card bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3" data-section="family">
    <!-- رأس القسم -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/20">
                <span class="material-symbols-outlined text-[18px]">family_history</span>
            </div>
            <div>
                <h4 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.mh_family_title') }}</h4>
                <p class="text-[9px] text-clinic-muted font-bold">{{ __('mobile.profile.components.mh_family_subtitle') }}</p>
            </div>
        </div>
        <span class="text-[9px] font-black px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-700 dark:text-amber-300 border border-amber-500/20">
            {{ __('mobile.profile.components.mh_cases_count', ['count' => count($familyHistory)]) }}
        </span>
    </div>

    <!-- قائمة التاريخ العائلي -->
    <div class="space-y-2">
        @foreach ($familyHistory as $item)
            <div class="p-2.5 rounded-2xl bg-clinic-bg-subtle/80 border border-clinic-border/70 flex items-center justify-between gap-3 text-start">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div
                        class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 border border-amber-500/20 shadow-2xs">
                        <span class="material-symbols-outlined text-[17px]">{{ $item['icon'] ?? 'cardiology' }}</span>
                    </div>
                    <span class="text-xs font-black text-clinic-text truncate">{{ $item['condition'] }}</span>
                </div>
                <span class="text-[10px] font-bold bg-clinic-card text-clinic-muted px-2.5 py-1 rounded-xl border border-clinic-border shrink-0">
                    {{ $item['relation'] }}
                </span>
            </div>
        @endforeach
    </div>
</div>
