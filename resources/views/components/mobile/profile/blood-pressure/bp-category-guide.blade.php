@props([
    'categories' => []
])

@php($items = is_array($categories) ? $categories : [])

<!-- 🌟 دليل إرشادي لتصنيف مستويات ضغط الدم (معايير منظمة الصحة وجمعية القلب) -->
<div class="bg-clinic-card rounded-3xl p-4 border border-clinic-border shadow-xs space-y-3 text-start select-none" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    
    <div class="flex items-center justify-between border-b border-clinic-border/60 pb-2.5">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-clinic-primary text-[18px]">verified_user</span>
            <h4 class="text-xs font-black text-clinic-text">{{ __('mobile.profile.components.bp_guide_title') }}</h4>
        </div>
    </div>

    @if (empty($items))
        <p class="text-[10px] leading-relaxed text-clinic-muted">
            {{ __('mobile.profile.components.bp_guide_empty') }}
        </p>
    @else
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
        @foreach ($items as $cat)
            @php
                $color = $cat['color'] ?? 'emerald';
                $pillColor = match($color) {
                    'blue' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20',
                    'amber' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20',
                    'rose' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20',
                    default => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20',
                };
            @endphp
            <div class="p-2.5 rounded-2xl bg-clinic-bg-subtle border border-clinic-border/60 space-y-1">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-black text-clinic-text">{{ $cat['label'] }}</span>
                    <span class="text-[9px] font-black font-mono px-2 py-0.5 rounded-md {{ $pillColor }} border" dir="ltr">
                        {{ $cat['range'] }}
                    </span>
                </div>
                <p class="text-[9px] text-clinic-muted font-medium leading-relaxed">{{ $cat['desc'] }}</p>
            </div>
        @endforeach
    </div>
    @endif

</div>
