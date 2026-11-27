@props(['allergies'])

<div class="medical-history-card bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-2xs space-y-3" data-section="allergies">
    <!-- رأس القسم -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center border border-rose-500/20">
                <span class="material-symbols-outlined text-[18px]">warning</span>
            </div>
            <div>
                <h4 class="text-xs font-black text-rose-600 dark:text-rose-400">{{ __('mobile.profile.components.mh_allergies_title') }}</h4>
                <p class="text-[9px] text-clinic-muted font-bold">{{ __('mobile.profile.components.mh_allergies_subtitle') }}</p>
            </div>
        </div>
        <span class="text-[9px] font-black px-2 py-0.5 rounded-full bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20">
            {{ __('mobile.profile.components.recorded_count', ['count' => count($allergies)]) }}
        </span>
    </div>

    <!-- قائمة الحساسية -->
    <div class="space-y-2.5">
        @foreach ($allergies as $allergy)
            @php
                $isCritical = ($allergy['severity_level'] ?? '') === 'critical';
            @endphp
            <div
                class="p-3 rounded-2xl {{ $isCritical ? 'bg-rose-500/5 border-rose-500/20' : 'bg-amber-500/5 border-amber-500/20' }} border flex items-start gap-3 transition-all text-start">
                <div
                    class="w-9 h-9 rounded-xl {{ $isCritical ? 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/25' : 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/25' }} flex items-center justify-center shrink-0 border mt-0.5">
                    <span class="material-symbols-outlined text-[18px]">{{ $allergy['icon'] ?? 'medication' }}</span>
                </div>
                <div class="flex-1 min-w-0 space-y-1">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <span class="text-xs font-black text-clinic-text leading-snug">{{ $allergy['name'] }}</span>
                        <span
                            class="inline-flex items-center gap-1 text-[9px] font-black px-2 py-0.5 rounded-full {{ $isCritical ? 'bg-rose-500 text-white' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30' }}">
                            @if ($isCritical)
                                <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                            @endif
                            {{ $allergy['severity'] }}
                        </span>
                    </div>
                    <p class="text-[10px] text-clinic-muted font-medium leading-relaxed">
                        {{ $allergy['notes'] }}
                    </p>
                </div>
            </div>
        @endforeach
    </div>
</div>
