@props([
    'title' => '',
    'icon' => null,
    'actionText' => null,
    'actionHref' => null,
])

{{--
    ==============================================================================
    🌟 مكوّن عنوان الأقسام الموحد (Unified Section Title Component)
    ==============================================================================
--}}
<div {{ $attributes->merge(['class' => 'flex justify-between items-center px-1']) }}>
    <div class="flex items-center gap-1.5">
        @if ($icon)
            <span class="material-symbols-outlined text-[17px] text-clinic-primary">{{ $icon }}</span>
        @endif
        <h2 class="text-xs font-extrabold text-clinic-text tracking-tight">{{ $title }}</h2>
    </div>
    @if ($actionText && $actionHref)
        <a href="{{ $actionHref }}" class="text-clinic-primary text-[11px] font-bold hover:underline flex items-center gap-0.5 transition-colors">
            <span>{{ $actionText }}</span>
            <span class="material-symbols-outlined text-[13px]">arrow_back</span>
        </a>
    @endif
</div>
