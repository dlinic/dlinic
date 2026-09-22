@props([
    'myTurn' => 15,
])

@php
    $alertTurn = max(1, $myTurn - 1);
@endphp

{{--
    ==============================================================================
    🌟 Smart Audio & Vibration Alert Banner (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-4 shadow-xs flex items-start gap-3 select-none text-right">
    <div
        class="w-9 h-9 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0 mt-0.5 shadow-2xs">
        <span class="material-symbols-outlined text-[19px]">notifications_active</span>
    </div>
    <div class="min-w-0 space-y-1">
        <h5 class="text-xs font-black text-clinic-text">تنبيه ذكي واهتزاز صوتي</h5>
        <p class="text-[11px] text-clinic-muted leading-relaxed font-medium">
            سيتم إرسال تنبيه واهتزاز لهاتفك فور وصول الكشف للدور <span class="font-mono font-bold text-clinic-primary">#{{ $alertTurn }}</span> لتستعد للدخول
            مباشرةً دون الحاجة لمراقبة الشاشة باستمرار.
        </p>
    </div>
</div>
