@props([
    'registeredCount' => 0,
    'title' => null,
    'description' => null,
])

@php
    $displayTitle = $title ?? __('mobile.workspaces.title');
    $displayDescription = $description ?? __('mobile.workspaces.banner_desc');
@endphp

{{--
    ==============================================================================
    🌟 Workspace Welcome Banner Component
    Displays workspace count badge, main header title, and explanation copy.
    ==============================================================================
--}}
<div class="space-y-1.5 text-start select-none">
    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-clinic-primary-light text-clinic-primary text-[10px] font-black border border-clinic-primary/20 shadow-2xs">
        <span class="w-1.5 h-1.5 rounded-full bg-clinic-primary animate-pulse"></span>
        <span>{{ __('mobile.workspaces.registered_count', ['count' => $registeredCount]) }}</span>
    </div>

    <h2 class="text-sm font-black text-clinic-text leading-tight">{{ $displayTitle }}</h2>

    <p class="text-[11px] text-clinic-muted leading-relaxed font-bold">
        {{ $displayDescription }}
    </p>
</div>
