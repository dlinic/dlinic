@props([
    'avatar' => '',
    'doctorName' => null,
    'statusText' => null,
    'backUrl' => route('mobile.home'),
])

@php
    $doctorName = $doctorName ?? __('mobile.booking.doctor_mini_hero.default_name');
    $statusText = $statusText ?? __('mobile.telehealth.chat.direct_status');
@endphp

{{--
    ==============================================================================
    💬 Live Chat Header Component (Clean with intelligent history back)
    ==============================================================================
--}}
<header class="bg-clinic-card border-b border-clinic-border px-4 pb-3 pt-safe-header flex items-center justify-between flex-shrink-0 z-40 select-none shadow-2xs sticky top-0" style="padding-top: max(2.75rem, calc(env(safe-area-inset-top, 0px) + 0.75rem));">
    <div class="flex items-center gap-3 min-w-0">
        <!-- زر الرجوع (يرجع للشاشة السابقة أو للهوم) -->
        <a href="{{ $backUrl }}"
           onclick="if (window.history.length > 1) { event.preventDefault(); window.history.back(); }"
           class="w-8 h-8 rounded-xl bg-clinic-bg-subtle border border-clinic-border flex items-center justify-center text-clinic-text hover:bg-clinic-primary/10 transition-colors shrink-0 cursor-pointer"
           title="{{ __('mobile.common.back') }}">
            <span class="material-symbols-outlined text-[18px] ltr:rotate-180">arrow_forward</span>
        </a>

        <!-- صورة الطبيب مع بادج الاتصال -->
        <div class="relative shrink-0 cursor-pointer" onclick="window.openClinicDetailsSheet && window.openClinicDetailsSheet()">
            <img src="{{ $avatar ?: asset('images/default-doctor.svg') }}"
                 alt="{{ $doctorName }}"
                 class="w-10 h-10 rounded-full object-cover border border-clinic-primary/25 shadow-2xs" />
            <span class="absolute bottom-0 -end-0.5 w-3 h-3 rounded-full bg-emerald-500 ring-2 ring-clinic-card animate-pulse" title="{{ __('mobile.telehealth.chat.online_now') }}"></span>
        </div>

        <!-- بيانات الطبيب وحالة الرد -->
        <div class="text-start min-w-0 cursor-pointer" onclick="window.openClinicDetailsSheet && window.openClinicDetailsSheet()">
            <h2 class="text-xs font-black text-clinic-text leading-tight truncate">{{ $doctorName }}</h2>
            <span class="text-[9px] text-emerald-600 dark:text-emerald-400 font-bold block truncate mt-0.5">{{ $statusText }}</span>
        </div>
    </div>
</header>
