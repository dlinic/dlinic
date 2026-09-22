@props([
    'doctorName' => 'د. أحمد خليل',
    'service' => 'كشف استشاري قلب وقسطرة',
    'bookingCode' => 'APT-2026-908',
    'date' => 'الخميس 19 أكتوبر 2026',
    'time' => '04:30 م',
])

{{--
    ==============================================================================
    🌟 Current Appointment Booking Summary Card (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-5 shadow-xs space-y-3.5 select-none text-right">
    <!-- Doctor Info & Booking Code Badge -->
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
            <h4 class="text-sm font-black text-clinic-text tracking-tight">{{ $doctorName }}</h4>
            <span class="text-xs text-clinic-muted font-bold block mt-0.5">{{ $service }}</span>
        </div>

        <span
            class="font-mono font-black text-[11px] text-clinic-primary bg-clinic-primary-soft/80 border border-clinic-primary/30 px-3 py-1.5 rounded-xl shadow-2xs shrink-0">
            {{ $bookingCode }}
        </span>
    </div>

    <!-- Appointment Date & Time Strip -->
    <div class="bg-clinic-bg-subtle/80 rounded-2xl p-3.5 border border-clinic-border/60 flex items-center justify-between text-xs">
        <span class="font-bold text-clinic-text text-xs">{{ $date }}</span>
        <span class="font-mono font-black text-clinic-primary text-xs" dir="ltr">{{ $time }}</span>
    </div>
</div>
