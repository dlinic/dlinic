@props([
    'clinicRoom' => 'غرفة الكشف 1 (الدور الثاني)',
    'doctorStatus' => 'الطبيب متواجد حالياً ويقوم بالكشف',
    'doctorName' => 'د. سارة أحمد حسن',
])

{{--
    ==============================================================================
    🌟 Queue Tracker Clinic Room & Doctor Status Card (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-4 shadow-xs space-y-2.5 select-none text-right">
    <!-- مكان الكشف والغرفة -->
    <div class="flex items-center justify-between text-xs gap-3">
        <span class="text-clinic-muted font-bold shrink-0">مكان الكشف:</span>
        <span class="font-bold text-clinic-text text-left">{{ $clinicRoom }}</span>
    </div>

    <!-- حالة تواجد الطبيب -->
    <div class="pt-2 border-t border-clinic-border/50 flex items-center justify-between text-xs gap-3">
        <span class="text-clinic-muted font-bold shrink-0">حالة الطبيب:</span>
        <span class="font-bold text-emerald-600 dark:text-emerald-400 text-left">{{ $doctorStatus }}</span>
    </div>
</div>
