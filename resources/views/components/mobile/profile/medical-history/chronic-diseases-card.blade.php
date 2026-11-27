@props(['diseases'])

<div class="medical-history-card bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3" data-section="chronic">
    <!-- رأس القسم -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center border border-blue-500/20">
                <span class="material-symbols-outlined text-[18px]">cardiology</span>
            </div>
            <div>
                <h4 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.mh_chronic_title') }}</h4>
                <p class="text-[9px] text-clinic-muted font-bold">{{ __('mobile.profile.components.mh_chronic_subtitle') }}</p>
            </div>
        </div>
        <span class="text-[9px] font-black px-2 py-0.5 rounded-full bg-blue-500/10 text-blue-600 dark:text-blue-400 border border-blue-500/20">
            {{ __('mobile.profile.components.recorded_count', ['count' => count($diseases)]) }}
        </span>
    </div>

    <!-- قائمة الأمراض -->
    <div class="space-y-2.5">
        @foreach ($diseases as $disease)
            <div class="p-3 rounded-2xl bg-clinic-bg-subtle/80 border border-clinic-border/70 space-y-2 text-start">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-start gap-2.5 min-w-0">
                        <div
                            class="w-8 h-8 rounded-xl bg-clinic-card text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-border mt-0.5 shadow-2xs">
                            <span class="material-symbols-outlined text-[17px]">{{ $disease['icon'] ?? 'cardiology' }}</span>
                        </div>
                        <div class="space-y-0.5 min-w-0">
                            <span class="text-xs font-black text-clinic-text leading-snug block">{{ $disease['name'] }}</span>
                            <span class="text-[9px] text-clinic-muted font-bold block">{{ __('mobile.profile.components.mh_since_year', ['year' => $disease['since']]) }}</span>
                        </div>
                    </div>
                    <span
                        class="inline-flex items-center gap-1 text-[9px] font-black px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 shrink-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        {{ $disease['status'] }}
                    </span>
                </div>

                <p class="text-[10px] text-clinic-muted font-medium bg-clinic-card p-2 rounded-xl border border-clinic-border/50 leading-relaxed">
                    {{ $disease['treatment'] }}
                </p>

                @if (!empty($disease['tracker_url']))
                    <div class="pt-0.5 flex justify-end">
                        <a href="{{ $disease['tracker_url'] }}"
                           class="inline-flex items-center gap-1 text-[10px] font-black text-clinic-primary hover:underline">
                            <span>{{ $disease['tracker_label'] ?? __('mobile.profile.components.mh_view_tracker') }}</span>
                            <span class="material-symbols-outlined text-[13px] rtl:rotate-180">arrow_forward</span>
                        </a>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
