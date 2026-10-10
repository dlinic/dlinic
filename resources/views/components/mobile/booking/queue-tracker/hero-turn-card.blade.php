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
    <div class="inline-flex items-center gap-2 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 px-3.5 py-1.5 rounded-full text-xs font-black border border-emerald-500/20 shadow-2xs">
        <span class="relative flex h-2.5 w-2.5">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
        </span>
        <span>طابور الكشف نشط ومباشر</span>
    </div>

    <!-- Dual Turn Numbers Grid (High Contrast & Distinct Visual Hierarchy) -->
    <div class="grid grid-cols-2 gap-3 pt-1">
        <!-- الدور الحالي عند الطبيب (Emerald Live Theme) -->
        <div class="bg-gradient-to-b from-emerald-500/10 to-emerald-500/5 p-4 rounded-2xl border border-emerald-500/25 space-y-1 text-center transition-all shadow-2xs">
            <span class="text-[10px] text-emerald-700 dark:text-emerald-300 font-bold block">الدور الحالي بالعيادة</span>
            <span class="text-3xl font-black text-emerald-600 dark:text-emerald-400 font-mono block tracking-tight my-1" id="current-turn-num">#{{ $currentTurn }}</span>
            <span class="inline-flex items-center gap-1 text-[10px] font-black bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 px-2 py-0.5 rounded-full">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>داخل الغرفة الآن</span>
            </span>
        </div>

        <!-- دور المريض (Clinic Primary VIP Theme) -->
        <div class="bg-gradient-to-b from-clinic-primary/15 to-clinic-primary/5 p-4 rounded-2xl border-2 border-clinic-primary/40 space-y-1 text-center shadow-xs transition-all relative">
            <span class="text-[10px] text-clinic-primary font-black block">رقم دورك أنت</span>
            <span class="text-3xl font-black text-clinic-primary font-mono block tracking-tight my-1" id="my-turn-num">#{{ $myTurn }}</span>
            <span class="inline-flex items-center text-[10px] text-clinic-primary font-bold bg-clinic-primary/10 px-2 py-0.5 rounded-full truncate">
                @if ($remainingPatients <= 0)
                    حان دورك الآن!
                @elseif ($remainingPatients === 1)
                    متبقي مريض واحد
                @elseif ($remainingPatients === 2)
                    متبقي مريضان فقط
                @else
                    متبقي {{ $remainingPatients }} مرضى
                @endif
            </span>
        </div>
    </div>

    <!-- شريط الوقت المتوقع للانتظار المدمج مع مؤشر تقدم -->
    <div class="bg-clinic-bg-subtle/80 p-3 rounded-2xl border border-clinic-border/60 space-y-2 text-xs">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 text-clinic-muted font-bold text-[11px]">
                <span class="material-symbols-outlined text-[16px] text-clinic-primary shrink-0">timer</span>
                <span>الوقت التقديري لدخولك:</span>
            </div>
            <span class="font-mono font-black text-clinic-primary text-xs shrink-0" id="estimated-wait-time">
                {{ $estimatedWaitTime }}
            </span>
        </div>
        <!-- Progress Bar Indicator -->
        <div class="w-full bg-clinic-border/60 h-1.5 rounded-full overflow-hidden">
            <div class="bg-gradient-to-r from-emerald-500 to-clinic-primary h-full w-[70%] rounded-full transition-all duration-500"></div>
        </div>
    </div>
</div>
