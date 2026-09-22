@props([
    'policy' => 'يحق لك إعادة الجدولة أو الإلغاء مجاناً حتى ساعتين قبل موعد الكشف.',
])

{{--
    ==============================================================================
    🌟 Cancellation & Reschedule Guarantee Policy Card (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-2xl border border-clinic-border/80 p-4 shadow-2xs flex items-center gap-3 select-none text-right">
    <span class="material-symbols-outlined text-[24px] text-clinic-primary shrink-0">verified_user</span>

    <p class="text-[11px] text-clinic-muted font-medium leading-relaxed flex-1">
        {{ $policy }}
    </p>
</div>
