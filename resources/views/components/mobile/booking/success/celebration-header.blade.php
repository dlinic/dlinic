@props([
    'bookingId' => 'APT-2026-908',
    'title' => 'تم حجز موعدك بنجاح!',
])

{{--
    ==============================================================================
    🌟 Booking Success Celebration Header Component
    Emerald glowing confirmation badge, celebratory title, and reference code.
    ==============================================================================
--}}
<div class="pt-1 flex flex-col items-center space-y-2 select-none">
    <!-- Animated Checkmark Badge -->
    <div
        class="w-14 h-14 rounded-3xl bg-emerald-500/10 dark:bg-emerald-500/15 text-emerald-500 border border-emerald-500/25 flex items-center justify-center shadow-sm shadow-emerald-500/10">
        <span class="material-symbols-outlined text-[32px] animate-bounce">check_circle</span>
    </div>

    <!-- Title & Subtitle -->
    <div class="space-y-0.5">
        <h3 class="text-sm font-black text-clinic-text tracking-tight">{{ $title }}</h3>
        <p class="text-xs text-clinic-muted font-medium flex items-center justify-center gap-1">
            <span>رقم الحجز المرجعي:</span>
            <span
                class="font-mono font-bold text-clinic-primary dir-ltr bg-clinic-primary-light px-2 py-0.5 rounded-lg border border-clinic-primary/20">{{ $bookingId }}</span>
        </p>
    </div>
</div>
