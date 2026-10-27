@props([
    'doctorName' => 'طبيب العيادة المعالج',
    'phone' => '01234567890'
])

{{--
    ==============================================================================
    👨‍⚕️ Doctor Direct Emergency Hotline Card Component
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-2xl p-3.5 border border-clinic-border shadow-2xs flex items-center justify-between select-none hover:border-clinic-primary/30 transition-colors">
    <div class="flex items-center gap-3 min-w-0">
        <div class="w-10 h-10 rounded-2xl bg-clinic-primary-soft text-clinic-primary flex items-center justify-center border border-clinic-primary/20 shrink-0">
            <span class="material-symbols-outlined text-[20px]">stethoscope</span>
        </div>
        <div class="min-w-0">
            <h5 class="text-xs font-black text-clinic-text leading-tight whitespace-nowrap">الخط المباشر للطبيب المعالج</h5>
            <p class="text-[10px] text-clinic-muted font-medium mt-0.5 truncate">{{ $doctorName }} • استشاري القلب</p>
        </div>
    </div>

    <a href="tel:{{ $phone }}"
       title="اتصال مباشر بالطبيب"
       class="w-10 h-10 rounded-2xl bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent text-white flex items-center justify-center shadow-xs shadow-clinic-primary/25 transition-all active:scale-95 cursor-pointer shrink-0">
        <span class="material-symbols-outlined text-[19px]">call</span>
    </a>
</div>
