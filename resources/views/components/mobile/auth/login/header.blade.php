@props([
    'title' => null,
    'subtitle' => null,
    'backUrl' => '/mobile/workspaces',
])

@php
    $displayTitle = $title ?? __('mobile.login.header_title');
    $displaySubtitle = $subtitle ?? __('mobile.login.header_subtitle');
@endphp

{{--
    ==============================================================================
    🌟 Login Header Component
    Top bar with back button, page title, and circular theme toggle.
    ==============================================================================
--}}
<!-- 🔹 Seamless Floating Auth Top Bar -->
<div class="flex justify-between items-center w-full px-5 pt-4 pb-1 z-40 select-none">
    <!-- Back Action Button -->
    <a href="{{ $backUrl }}" 
       title="{{ __('mobile.common.back') }}"
       aria-label="{{ __('mobile.common.back') }}"
       class="w-9 h-9 rounded-xl bg-clinic-card border border-clinic-border text-clinic-text hover:text-clinic-primary hover:bg-clinic-primary-light flex items-center justify-center transition-all active:scale-90 cursor-pointer shadow-2xs">
        <span class="material-symbols-outlined text-[20px] rtl:rotate-0 ltr:rotate-180" aria-hidden="true">arrow_forward</span>
    </a>

</div>
