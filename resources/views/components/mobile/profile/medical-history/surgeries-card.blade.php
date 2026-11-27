@props(['surgeries'])

<div class="medical-history-card bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3" data-section="surgeries">
    <!-- رأس القسم -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center border border-purple-500/20">
                <span class="material-symbols-outlined text-[18px]">medical_services</span>
            </div>
            <div>
                <h4 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.mh_surgeries_title') }}</h4>
                <p class="text-[9px] text-clinic-muted font-bold">{{ __('mobile.profile.components.mh_surgeries_subtitle') }}</p>
            </div>
        </div>
        <span class="text-[9px] font-black px-2 py-0.5 rounded-full bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20">
            {{ __('mobile.profile.components.recorded_count', ['count' => count($surgeries)]) }}
        </span>
    </div>

    <!-- قائمة العمليات -->
    <div class="space-y-2.5">
        @foreach ($surgeries as $surgery)
            <div class="p-3 rounded-2xl bg-clinic-bg-subtle/80 border border-clinic-border/70 flex items-center justify-between gap-3 text-start">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div
                        class="w-8 h-8 rounded-xl bg-clinic-card text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0 border border-clinic-border shadow-2xs">
                        <span class="material-symbols-outlined text-[17px]">{{ $surgery['icon'] ?? 'medical_services' }}</span>
                    </div>
                    <div class="space-y-0.5 min-w-0">
                        <span class="text-xs font-black text-clinic-text leading-snug block truncate">{{ $surgery['title'] }}</span>
                        <span class="text-[10px] text-clinic-muted font-medium block truncate">{{ $surgery['hospital'] }} • {{ $surgery['doctor'] }}</span>
                    </div>
                </div>
                <span
                    class="text-[10px] font-black font-mono text-purple-600 dark:text-purple-400 bg-purple-500/10 px-2.5 py-1 rounded-xl border border-purple-500/20 shrink-0">
                    {{ $surgery['year'] }}
                </span>
            </div>
        @endforeach
    </div>
</div>
