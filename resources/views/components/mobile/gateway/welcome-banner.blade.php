@props([
    'userName' => null,
    'doctorsCount' => null,
    'description' => null,
])

@php
    $displayName = $userName ?: __('mobile.workspaces.patient_default');
    $displayDescription = $description ?? __('mobile.workspaces.banner_desc');
@endphp

{{--
    ==============================================================================
    🌟 Gateway Welcome Banner Component
    Friendly greeting card showing patient name, registered count, and guidance.
    ==============================================================================
--}}
<div class="bg-gradient-to-l from-clinic-primary-light/70 via-clinic-card to-clinic-card p-3.5 rounded-2xl border border-clinic-primary/20 space-y-1.5 shadow-2xs">
    <div class="flex items-center justify-between">
        <span class="text-xs font-black text-clinic-text flex items-center gap-1">
            <span>{{ __('mobile.workspaces.welcome_user', ['name' => $displayName]) }}</span>
        </span>
        @if ($doctorsCount !== null)
            <span class="text-[10px] font-black px-2.5 py-0.5 rounded-full bg-clinic-primary text-white shadow-2xs">
                {{ __('mobile.workspaces.registered_count', ['count' => $doctorsCount]) }}
            </span>
        @endif
    </div>
    <p class="text-[11px] text-clinic-muted font-medium leading-relaxed">
        {{ $displayDescription }}
    </p>
</div>
