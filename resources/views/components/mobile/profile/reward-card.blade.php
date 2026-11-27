@props([
    'reward' => []
])

<div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs flex items-center justify-between">
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]">{{ $reward['icon'] ?? 'stars' }}</span>
        </div>
        <div>
            <h4 class="text-xs font-black text-clinic-text">{{ $reward['title'] }}</h4>
            <p class="text-[10px] text-clinic-muted font-bold mt-0.5">{{ __('mobile.profile.components.points_required', ['points' => $reward['points_required']]) }}</p>
        </div>
    </div>

    @if ($reward['can_redeem'] ?? false)
        <button type="button" class="bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-black px-3.5 py-1.5 rounded-xl shadow-xs transition-colors cursor-pointer active:scale-95">
            {{ __('mobile.profile.components.redeem_btn') }}
        </button>
    @else
        <span class="text-[10px] font-bold text-clinic-muted bg-clinic-bg-subtle px-2.5 py-1 rounded-lg border border-clinic-border">
            {{ __('mobile.profile.components.insufficient_points') }}
        </span>
    @endif
</div>
