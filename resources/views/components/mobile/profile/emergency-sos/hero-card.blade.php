@props([
    'hotline' => null,
    'clinicPhone' => null,
])

{{--
    ==============================================================================
    🚨 Emergency SOS Hero Alert Card Component
    ==============================================================================
--}}
<div
    class="bg-gradient-to-b from-rose-500/10 via-rose-500/5 to-transparent border border-rose-500/30 rounded-3xl p-5 shadow-xs text-center space-y-3.5 select-none relative overflow-hidden">
    <!-- Background pulse aura -->
    <div class="absolute -top-12 -right-12 w-32 h-32 bg-rose-500/10 rounded-full blur-2xl pointer-events-none"></div>
    <div class="absolute -bottom-12 -left-12 w-32 h-32 bg-rose-500/10 rounded-full blur-2xl pointer-events-none"></div>

    <!-- Pulsing Siren Beacon -->
    <div class="relative w-16 h-16 mx-auto flex items-center justify-center">
        <span class="absolute inset-0 rounded-full bg-rose-500/25 animate-ping duration-1000"></span>
        <div
            class="relative w-14 h-14 rounded-full bg-gradient-to-tr from-rose-600 via-rose-500 to-red-500 text-white flex items-center justify-center shadow-lg shadow-rose-500/30">
            <span class="material-symbols-outlined text-[30px] animate-pulse">e911_emergency</span>
        </div>
    </div>

    <!-- Headline & Urgency Notice -->
    <div class="space-y-1 relative z-10">
        <h3 class="text-sm font-black text-rose-600 dark:text-rose-400">للحالات الطارئة</h3>
        <p class="text-[11px] text-clinic-muted font-bold leading-relaxed">اتصل بخدمات الطوارئ المحلية. أرقام التواصل المسجلة تظهر أدناه.</p>
    </div>

    <!-- Quick Call Buttons Grid -->
    <div class="grid grid-cols-1 gap-2 pt-1 relative z-10">
        <!-- 1. Ambulance Hotline -->
        @if (!empty($hotline))<a href="tel:{{ $hotline }}"
           class="bg-gradient-to-r from-rose-600 to-rose-500 hover:from-rose-700 hover:to-rose-600 text-white text-xs font-black py-3 px-3 rounded-2xl shadow-md shadow-rose-600/20 transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[18px]">call</span>
            <span>الإسعاف ({{ $hotline }})</span>
        </a>@endif

        <!-- 2. Clinic Emergency Hotline -->
        @if (!empty($clinicPhone))<a href="tel:{{ $clinicPhone }}"
           class="bg-clinic-card hover:bg-clinic-bg-subtle text-clinic-text border border-clinic-border text-xs font-black py-3 px-3 rounded-2xl shadow-2xs transition-all active:scale-[0.98] flex items-center justify-center gap-1.5 cursor-pointer">
            <span class="material-symbols-outlined text-[18px] text-clinic-primary">local_hospital</span>
            <span>طوارئ العيادة</span>
        </a>@endif
        @if (empty($hotline) && empty($clinicPhone))<p class="text-[11px] text-clinic-muted">لم تُسجل أرقام طوارئ في الملف.</p>@endif
    </div>
</div>
