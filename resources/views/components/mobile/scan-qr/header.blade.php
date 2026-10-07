@props([
    'title' => null,
    'subtitle' => null,
    'backUrl' => '/mobile/workspaces',
])

@php
    $displayTitle = $title ?? __('mobile.scan_qr.header_title');
    $displaySubtitle = $subtitle ?? __('mobile.scan_qr.header_subtitle');
@endphp

{{--
    ==============================================================================
    🌟 Scan QR Header Component
    Top bar with back button, page title, and circular theme toggle.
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

    <!-- Right Controls: Circular Theme Toggle -->
    <div class="flex items-center gap-2 shrink-0">
        <button id="theme-toggle-btn"
                type="button"
                title="{{ __('mobile.common.switch_theme') }}"
                aria-label="{{ __('mobile.common.switch_theme') }}"
                class="w-8 h-8 rounded-full bg-clinic-primary-light hover:bg-clinic-primary text-clinic-primary hover:text-white dark:hover:text-[#0B132B] border border-clinic-primary/20 transition-all active:scale-90 flex items-center justify-center shadow-xs cursor-pointer">
            <span class="material-symbols-outlined text-[16px]" id="theme-icon">dark_mode</span>
        </button>

        <div class="w-8 h-8 rounded-full bg-clinic-primary-light text-clinic-primary border border-clinic-primary/20 flex items-center justify-center shadow-xs">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">qr_code</span>
        </div>
    </div>
</header>
