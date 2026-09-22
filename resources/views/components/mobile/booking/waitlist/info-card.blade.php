@props([
    'alertPolicy' => 'سيتم إشعارك فوراً عبر الـ SMS وواتساب في حال اعتذار أي مريض أو توفر موعد شاغر.',
])

{{--
    ==============================================================================
    🌟 Smart Waitlist Explanation & Policy Info Card (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-2xl border border-clinic-border/80 p-4 shadow-2xs space-y-2 select-none text-right">
    <div class="flex items-center justify-between text-clinic-primary">
        <h5 class="text-xs font-black">كيف تعمل قائمة الانتظار؟</h5>
        <span class="material-symbols-outlined text-[20px]">info</span>
    </div>
    <p class="text-[11px] text-clinic-muted leading-relaxed font-medium">
        {{ $alertPolicy }}
    </p>
</div>
