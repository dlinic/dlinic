@props([
    'title' => null,
    'subtitle' => null,
    'backUrl' => '/mobile/home',
    'scanUrl' => '/mobile/scan-qr',
])

@php
    $displayTitle = $title ?? __('mobile.workspaces.header_title');
    $displaySubtitle = $subtitle ?? __('mobile.workspaces.header_subtitle');
@endphp

{{--
    ==============================================================================
    🌟 Workspace Header Component
    Top bar for workspace selection with back navigation and QR scan button.
    ==============================================================================
--}}
<header class="bg-clinic-card border-b border-clinic-border px-4 py-3 flex items-center justify-between flex-shrink-0 z-40 select-none shadow-2xs">
    <!-- Back Action & Title -->
    <div class="flex items-center gap-3 min-w-0">
        <a href="{{ $backUrl }}"
           title="{{ __('mobile.common.back') }}"
           aria-label="{{ __('mobile.common.back') }}"
           class="w-9 h-9 rounded-xl bg-clinic-bg-subtle border border-clinic-border text-clinic-text hover:text-clinic-primary hover:bg-clinic-primary-light flex items-center justify-center transition-all active:scale-90 cursor-pointer shadow-2xs">
            <span class="material-symbols-outlined text-[20px] rtl:rotate-0 ltr:rotate-180" aria-hidden="true">arrow_forward</span>
        </a>
        <div class="flex flex-col items-start min-w-0">
            <h1 class="text-xs font-black text-clinic-text tracking-tight leading-tight truncate">{{ $displayTitle }}</h1>
            <span class="text-clinic-muted text-[10px] font-bold truncate block mt-0.5">{{ $displaySubtitle }}</span>
        </div>
    </div>

    <!-- Right Controls: Circular Theme Toggle + Circular Scan QR -->
    <div class="flex items-center gap-2 shrink-0">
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
