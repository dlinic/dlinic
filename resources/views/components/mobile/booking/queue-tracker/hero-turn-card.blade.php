@props([
    'currentTurn' => 12,
    'myTurn' => 15,
    'remainingPatients' => 2,
    'estimatedWaitTime' => '18 دقيقة',
])

{{--
    ==============================================================================
    🌟 Realtime Queue Tracker Hero Card Component (1px Border strictly)
    ==============================================================================
--}}
<div class="bg-clinic-card rounded-3xl border border-clinic-border/80 p-5 shadow-xs text-center space-y-4 relative overflow-hidden select-none">
    <!-- Live Tracker Status Chip -->
    <div
        class="inline-flex items-center gap-2 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 px-3.5 py-1.5 rounded-full text-xs font-black border border-emerald-500/25 shadow-2xs">
        <span class="relative flex h-2.5 w-2.5">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
        </span>
        <span>طابور الكشف نشط ومباشر</span>
    </div>

    <!-- Dual Turn Numbers Grid (Current vs Patient) -->
    <div class="grid grid-cols-2 gap-3 pt-1">
        <!-- الدور الحالي عند الطبيب -->
        <div class="bg-clinic-bg-subtle/80 p-4 rounded-2xl border border-clinic-border/60 space-y-1 text-center transition-all">
            <span class="text-[10px] text-clinic-muted font-bold block">الدور الحالي بالكشف:</span>
            <span class="text-3xl font-black text-clinic-text font-mono block tracking-tight" id="current-turn-num">#{{ $currentTurn }}</span>
            <span class="text-[10px] text-emerald-600 dark:text-emerald-400 font-black flex items-center justify-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>داخل الغرفة الآن</span>
            </span>
        </div>

        <!-- دور المريض -->
        <div class="bg-clinic-primary-soft/80 p-4 rounded-2xl border border-clinic-primary/30 space-y-1 text-center shadow-2xs transition-all">
            <span class="text-[10px] text-clinic-primary font-bold block">رقم دورك أنت:</span>
            <span class="text-3xl font-black text-clinic-primary font-mono block tracking-tight" id="my-turn-num">#{{ $myTurn }}</span>
            <span class="text-[10px] text-clinic-primary font-bold block">
                @if ($remainingPatients <= 0)
                    حان دورك الآن، تفضل بالدخول!
                @elseif ($remainingPatients === 1)
                    متبقي مريض واحد فقط
                @elseif ($remainingPatients === 2)
                    متبقي مريضان فقط
                @else
                    متبقي {{ $remainingPatients }} مرضى أمامك
                @endif
            </span>
        </div>
    </div>

    <!-- شريط الوقت المتوقع للانتظار -->
    <div class="bg-clinic-bg-subtle/80 px-3.5 py-2.5 rounded-2xl border border-clinic-border/60 flex items-center justify-between gap-3 text-xs">
        <div class="flex items-center gap-2 text-clinic-muted font-bold">
            <span class="material-symbols-outlined text-[18px] text-clinic-primary shrink-0">avg_time</span>
            <span class="text-xs">الوقت المتوقع لدخولك:</span>
        </div>
        <span class="font-mono font-black text-clinic-primary text-xs shrink-0" id="estimated-wait-time">
            {{ $estimatedWaitTime }}
        </span>
    </div>
</div>
