@props([
    'title',
    'subtitle' => null,
    'icon' => null,
    'actionLabel' => null,
    'actionHref' => null,
])

<div {{ $attributes->merge(['class' => 'flex items-center justify-between gap-3 mb-3']) }}>
    <div class="flex items-center gap-2">
        @if($icon)
            <div class="w-8 h-8 rounded-xl bg-clinic-primary-light text-clinic-primary flex items-center justify-center shrink-0 border border-clinic-primary/15 shadow-2xs">
                <span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>
            </div>
        @endif
        <div>
            <h3 class="text-xs font-extrabold text-clinic-text tracking-tight leading-tight">{{ $title }}</h3>
            @if($subtitle)
                <p class="text-[10px] text-clinic-muted mt-0.5">{{ $subtitle }}</p>
            @endif
        </div>
    </div>

    @if($actionLabel || isset($action))
        @if(isset($action))
            {{ $action }}
        @elseif($actionHref)
            <a href="{{ $actionHref }}" class="text-xs font-bold text-clinic-primary hover:text-clinic-primary-hover flex items-center gap-0.5 group">
                <span>{{ $actionLabel }}</span>
                <span class="material-symbols-outlined text-[15px] group-hover:-translate-x-0.5 transition-transform">chevron_left</span>
            </a>
        @else
            <span class="text-xs font-bold text-clinic-primary flex items-center gap-0.5">
                <span>{{ $actionLabel }}</span>
                <span class="material-symbols-outlined text-[15px]">chevron_left</span>
            </span>
        @endif
    @endif
</div>
