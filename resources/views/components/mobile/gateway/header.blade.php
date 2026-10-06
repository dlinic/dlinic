@props([
    'title' => null,
    'subtitle' => null,
    'scanUrl' => '/mobile/scan-qr',
])

@php
    $displayTitle = $title ?? __('mobile.workspaces.header_title');
    $displaySubtitle = $subtitle ?? __('mobile.workspaces.header_subtitle');
@endphp

{{--
    ==============================================================================
    🌟 Gateway Header Component
    Top bar for doctor gateway with clinic hub icon and quick QR scan button.
    ==============================================================================
--}}
<!-- 🔹 Gateway Unified Header with Border -->
<header class="bg-clinic-card border-b border-clinic-border px-5 py-3.5 flex items-center justify-between flex-shrink-0 z-40 select-none shadow-2xs">
    <!-- Brand / Gateway Identity -->
    <div class="flex items-center gap-2.5 min-w-0">
        <div class="relative shrink-0">
            <div class="w-10 h-10 rounded-full bg-clinic-primary-light text-clinic-primary flex items-center justify-center border-2 border-clinic-primary shadow-xs">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">hub</span>
            </div>
            <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-clinic-success ring-2 ring-clinic-card flex items-center justify-center shadow-xs" title="{{ __('mobile.common.available_now') }}">
                <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
            </span>
        </div>
        <div class="flex flex-col items-start min-w-0">
            <h1 class="text-xs font-black text-clinic-text tracking-tight leading-tight truncate">{{ $displayTitle }}</h1>
            <span class="text-clinic-muted text-[10px] font-bold truncate block mt-0.5">{{ $displaySubtitle }}</span>
        </div>
    </div>

    <!-- Right Controls: Circular Theme Toggle + Circular Scan QR -->
    <div class="flex items-center gap-2">
        <button id="theme-toggle-btn" 
                type="button" 
                title="{{ __('mobile.common.switch_theme') }}"
                aria-label="{{ __('mobile.common.switch_theme') }}"
                class="w-8 h-8 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-xs cursor-pointer">
            <span class="material-symbols-outlined text-[16px]" id="theme-icon">dark_mode</span>
        </button>

        <a href="{{ $scanUrl }}"
           title="{{ __('mobile.workspaces.scan_new') }}"
           aria-label="{{ __('mobile.workspaces.scan_new') }}"
           class="w-8 h-8 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-xs cursor-pointer">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">qr_code</span>
        </a>
    </div>
</header>
